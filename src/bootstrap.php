<?php

// Standalone checkout has its own vendor/, installed as a dependency it lives in vendor/sprain/sprainocchio
$autoloadFile = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoloadFile)) {
    $autoloadFile = __DIR__ . '/../../../autoload.php';
}
require $autoloadFile;

// The folder holding config.yml, posts/, themes/, static/ and public/; set by the caller
$projectRoot ??= dirname(__DIR__);

// Build drafts and posts dated after today too (bin/sprainocchio --drafts); set by the caller
$includeDrafts ??= false;

use Pimple\Container;
use Sprainocchio\Archive\Archive;
use Sprainocchio\Archive\ArchiveSaver;
use Sprainocchio\Blog\BlogBuilder;
use Sprainocchio\Feed\FeedSaver;
use Sprainocchio\Image\ResponsiveImages;
use Sprainocchio\Page\PageBuilder;
use Sprainocchio\Redirect\RedirectSaver;
use Sprainocchio\ShareImage\ShareImageRenderer;
use Sprainocchio\Series\Series;
use Sprainocchio\Sitemap\SitemapSaver;
use Sprainocchio\Post\PostFinder;
use Sprainocchio\Post\PostCreator;
use Sprainocchio\Post\PostSaver;
use Sprainocchio\Theme\DataCopier;
use Sprainocchio\Twig\AssetExtension;
use Sprainocchio\Twig\HtmlEscaper;
use Sprainocchio\Twig\UrlizerExtension;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;
use Twig\Environment;
use Twig\Runtime\EscaperRuntime;
use Twig\Loader\FilesystemLoader;

$container = new Container();

$container['blogConfig'] = function($c) use ($projectRoot) {
    $blogConfigFile = $projectRoot . '/config.yml';
    if (!file_exists($blogConfigFile)) {
        $blogConfigFile = $projectRoot . '/config.dist.yml';
    }
    $blogConfig = Yaml::parseFile($blogConfigFile);

    $blogConfig['themePath'] = $projectRoot . '/themes/' . $blogConfig['theme'];
    $blogConfig['publicPath'] = $projectRoot . '/public/';
    $blogConfig['staticPath'] = $projectRoot . '/static';
    $blogConfig['redirects'] ??= [];
    $blogConfig['title'] ??= 'Blog';
    $blogConfig['author'] ??= null;
    $blogConfig['language'] ??= 'en';
    $blogConfig['description'] ??= null;
    $blogConfig['icon'] ??= null;
    $blogConfig['feeds'] ??= [];

    if (!isset($blogConfig['baseUrl']) || null == $blogConfig['baseUrl']) {
        $blogConfig['baseUrl'] = $blogConfig['publicPath'];
    }

    return $blogConfig;
};

$container['themeConfig'] = function($c) {
    $themeConfigFile = $c['blogConfig']['themePath'] . DIRECTORY_SEPARATOR . 'config.yml';
    if (file_exists($themeConfigFile)) {
        return Yaml::parseFile($themeConfigFile);
    }

    return [];
};

$container['twig'] = function($c) {
    $loader = new FilesystemLoader($c['blogConfig']['themePath']);
    // Templates escape with HtmlEscaper instead of Twig's htmlspecialchars, which also turns ' and > into entities
    $twig = new Environment($loader, ['autoescape' => HtmlEscaper::STRATEGY]);
    $twig->getRuntime(EscaperRuntime::class)->setEscaper(HtmlEscaper::STRATEGY, HtmlEscaper::escape(...));
    $twig->addExtension(new UrlizerExtension());
    $twig->addExtension(new AssetExtension($c['blogConfig']['publicPath'], $c['blogConfig']['baseUrl']));
    $twig->addGlobal('baseUrl', $c['blogConfig']['baseUrl']);
    $twig->addGlobal('language', $c['blogConfig']['language']);
    // Further feeds from config.yml, so themes can link them: [{filename, title}]
    $twig->addGlobal('feeds', array_map(
        fn(array $feed) => ['filename' => $feed['filename'], 'title' => $feed['title']],
        $c['feedConfigs']
    ));

    $themeTemplateData = [];
    if (isset($c['themeConfig']['template'])) {
        $themeTemplateData = $c['themeConfig']['template'];
    }

    $twig->addGlobal('theme', $themeTemplateData);

    return $twig;
};

$container['postFinder'] = function($c) use ($projectRoot) {
    return new PostFinder(
        new Finder(),
        $projectRoot . '/posts'
    );
};

$container['postCreator'] = function($c) {
    return new PostCreator(
        new Parsedown(),
        $c['blogConfig']['staticPath'],
        $c['blogConfig']['baseUrl'],
        $c['responsiveImages']
    );
};

// Only when the theme configures responsive_images
$container['responsiveImages'] = function($c) {
    if (!isset($c['themeConfig']['responsive_images'])) {
        return null;
    }

    return new ResponsiveImages(
        $c['blogConfig']['staticPath'],
        $c['blogConfig']['publicPath'],
        $c['themeConfig']['responsive_images']
    );
};

$container['postSaver'] = function($c) {
    return new PostSaver(
        $c['twig'],
        $c['blogConfig']['publicPath']
    );
};

$container['archiveSaver'] = function($c) {
    return new ArchiveSaver(
        $c['twig'],
        $c['blogConfig']['publicPath']
    );
};

$container['mainArchive'] = function($c) {
    return (new Archive(20))
        ->setPath('archive')
        ->setTemplateName('archive');
};

$container['tagsArchive'] = function($c) {
    return (new Archive(20))
        ->setPath('tags')
        ->setTemplateName('tag');
};

$container['startpage'] = function($c) {
    return (new Archive(20))
        ->setTemplateName('index');
};

$container['themeDataCopier'] = function($c) {
    return new DataCopier(
        $c['blogConfig']['themePath'],
        $c['blogConfig']['publicPath']
    );
};

$container['pageBuilder'] = function($c) use ($projectRoot) {
    return new PageBuilder(
        new PostFinder(new Finder(), $projectRoot . '/pages'),
        $c['postCreator'],
        $c['twig'],
        $c['blogConfig']['publicPath'],
        $c['shareImageRenderer']
    );
};

$container['redirectSaver'] = function($c) {
    return new RedirectSaver(
        $c['blogConfig']['publicPath'],
        $c['blogConfig']['baseUrl']
    );
};

$container['feedSaver'] = function($c) {
    return new FeedSaver(
        $c['blogConfig']['publicPath'],
        $c['blogConfig']['baseUrl'],
        $c['blogConfig']['title'],
        $c['blogConfig']['author'],
        twig: $c['twig'],
        language: $c['blogConfig']['language'],
        description: $c['blogConfig']['description'],
        icon: $c['feedIcon']
    );
};

// Further feeds under feeds: in config.yml, e.g. only some authors' posts; checked before anything is built
$container['feedConfigs'] = function($c) {
    $feeds = $c['blogConfig']['feeds'];
    if (!is_array($feeds)) {
        throw new \RuntimeException('feeds in config.yml must be a list of file names with their settings.');
    }

    $configs = [];
    foreach ($feeds as $filename => $settings) {
        $filename = (string) $filename;
        if (!preg_match('~^[a-z0-9][a-z0-9._-]*\.xml$~i', $filename) || FeedSaver::FILENAME === $filename) {
            throw new \RuntimeException(sprintf('The feed "%s" in config.yml needs a file name ending in .xml, without folders and other than %s.', $filename, FeedSaver::FILENAME));
        }

        $settings ??= [];
        $authors = $settings['authors'] ?? null;
        $excludeAuthors = $settings['exclude_authors'] ?? [];
        if ((null !== $authors && !is_array($authors)) || !is_array($excludeAuthors)) {
            throw new \RuntimeException(sprintf('authors and exclude_authors of the feed "%s" in config.yml must be lists.', $filename));
        }

        $configs[] = [
            'filename' => $filename,
            'title' => $settings['title'] ?? $c['blogConfig']['title'],
            'description' => $settings['description'] ?? $c['blogConfig']['description'],
            'authors' => null === $authors ? null : array_map('strval', $authors),
            'exclude_authors' => array_map('strval', $excludeAuthors),
        ];
    }

    return $configs;
};

$container['moreFeedSavers'] = function($c) {
    return array_map(fn(array $feed) => new FeedSaver(
        $c['blogConfig']['publicPath'],
        $c['blogConfig']['baseUrl'],
        $feed['title'],
        $c['blogConfig']['author'],
        twig: $c['twig'],
        language: $c['blogConfig']['language'],
        description: $feed['description'],
        icon: $c['feedIcon'],
        filename: $feed['filename'],
        authors: $feed['authors'],
        excludeAuthors: $feed['exclude_authors']
    ), $c['feedConfigs']);
};

// The feed's icon: a file below static/, as an absolute URL; a missing file stops the build, like a missing asset
$container['feedIcon'] = function($c) {
    $icon = $c['blogConfig']['icon'];
    if (!is_string($icon) || '' === $icon) {
        return null;
    }

    $icon = ltrim($icon, '/');
    if (!is_file($c['blogConfig']['staticPath'] . '/' . $icon)) {
        throw new \RuntimeException(sprintf('The icon "%s" in config.yml is not in static/.', $icon));
    }

    return $c['blogConfig']['baseUrl'] . $icon;
};

// A sitemap needs absolute URLs, so only when baseUrl is a web address
$container['sitemapSaver'] = function($c) {
    if (!preg_match('~^https?://~i', $c['blogConfig']['baseUrl'])) {
        return null;
    }

    return new SitemapSaver(
        $c['blogConfig']['publicPath'],
        $c['blogConfig']['baseUrl']
    );
};

// Only when the theme configures share_images
$container['shareImageRenderer'] = function($c) {
    if (!isset($c['themeConfig']['share_images'])) {
        return null;
    }

    return new ShareImageRenderer(
        $c['twig'],
        $c['blogConfig']['themePath'],
        $c['blogConfig']['publicPath'],
        $c['themeConfig']['share_images']
    );
};

$container['blogBuilder'] = function($c) use ($includeDrafts) {
    return new BlogBuilder(
        $c['postFinder'],
        $c['postCreator'],
        $c['postSaver'],
        $c['archiveSaver'],
        $c['mainArchive'],
        $c['tagsArchive'],
        $c['startpage'],
        $c['feedSaver'],
        $c['shareImageRenderer'],
        $c['moreFeedSavers'],
        $c['themeConfig']['series_title'] ?? Series::DEFAULT_TITLE,
        $includeDrafts
    );
};