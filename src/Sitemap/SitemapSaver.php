<?php

namespace Sprainocchio\Sitemap;

use Sprainocchio\Post\Post;

// Writes sitemap.xml with every HTML page in the build, so search engines find posts, pages and archives.
// Runs last and reads the public folder, so pages from themes and static/ are included as well.
class SitemapSaver
{
    public const FILENAME = 'sitemap.xml';

    public function __construct(
        protected string $targetDir,
        protected string $baseUrl
    ) {
    }

    /**
     * @param Post[] $posts give their last change (updated, else date) as lastmod
     * @param array<string, string> $redirects old path => new path; the old paths are left out
     */
    public function save(array $posts = [], array $redirects = []) : void
    {
        $dates = [];
        foreach ($posts as $post) {
            $dates[str_replace(DIRECTORY_SEPARATOR, '/', $post->getFilename())] = $post->getLastModified();
        }

        $skip = array_flip(array_map(fn($path) => ltrim($path, '/'), array_keys($redirects)));

        $urls = [];
        foreach ($this->findHtmlFiles() as $path) {
            if (isset($skip[$path]) || !$this->isIndexable($this->targetDir . DIRECTORY_SEPARATOR . $path)) {
                continue;
            }
            $urls[$this->getUrl($path)] = $dates[$path] ?? null;
        }
        ksort($urls);

        file_put_contents($this->targetDir . DIRECTORY_SEPARATOR . self::FILENAME, $this->getXml($urls));
    }

    /**
     * @return string[] paths relative to the target folder, with forward slashes
     */
    protected function findHtmlFiles() : array
    {
        $paths = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->targetDir, \FilesystemIterator::SKIP_DOTS)
        );

        $prefixLength = strlen(rtrim($this->targetDir, '/' . DIRECTORY_SEPARATOR)) + 1;
        foreach ($iterator as $file) {
            if ($file->isFile() && 'html' === strtolower($file->getExtension())) {
                $paths[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), $prefixLength));
            }
        }

        return $paths;
    }

    // Redirect pages and pages that ask search engines to stay away (e.g. a 404 page) don't belong in a sitemap
    protected function isIndexable(string $file) : bool
    {
        $html = file_get_contents($file);
        if (false === $html) {
            return false;
        }

        foreach ($this->getMetaTags($html) as $tag) {
            if (preg_match('~http-equiv\s*=\s*["\']?refresh~i', $tag)) {
                return false;
            }
            if (preg_match('~name\s*=\s*["\']?robots~i', $tag) && preg_match('~noindex~i', $tag)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return string[]
     */
    protected function getMetaTags(string $html) : array
    {
        preg_match_all('~<meta\b[^>]*>~i', $html, $matches);

        return $matches[0];
    }

    // index.html stands for its folder: archive/index.html is archive/, as the blog links it
    protected function getUrl(string $path) : string
    {
        if ('index.html' === $path) {
            return $this->baseUrl;
        }
        if (str_ends_with($path, '/index.html')) {
            $path = substr($path, 0, -strlen('index.html'));
        }

        return $this->baseUrl . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /**
     * @param array<string, ?\DateTimeInterface> $urls
     */
    protected function getXml(array $urls) : string
    {
        $namespace = 'http://www.sitemaps.org/schemas/sitemap/0.9';
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $urlset = $doc->appendChild($doc->createElementNS($namespace, 'urlset'));
        foreach ($urls as $loc => $date) {
            $url = $urlset->appendChild($doc->createElementNS($namespace, 'url'));
            $url->appendChild($doc->createElementNS($namespace, 'loc'))->appendChild($doc->createTextNode($loc));
            if (null !== $date) {
                $url->appendChild($doc->createElementNS($namespace, 'lastmod'))->appendChild($doc->createTextNode($date->format('Y-m-d')));
            }
        }

        return $doc->saveXML();
    }
}
