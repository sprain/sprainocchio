<?php

// Expects $projectRoot to be set by the caller (see builder.php and bin/sprainocchio)
// --drafts also builds drafts and posts dated after today, for a local preview
$includeDrafts = in_array('--drafts', $argv ?? [], true);

require __DIR__ . '/bootstrap.php';

// A mistake in a post or the config stops the build with one readable line instead of a stack trace;
// the exit code stays non-zero, so CI still fails
try {
    $container['themeDataCopier']->copyPublicData();
    $container['themeDataCopier']->copyStaticData($container['blogConfig']['staticPath']);
    $posts = $container['blogBuilder']->buildBlog();
    $container['pageBuilder']->buildPages();
    $container['redirectSaver']->save($container['blogConfig']['redirects']);
    // Last, so the sitemap sees every page of the build
    $container['sitemapSaver']?->save($posts, $container['blogConfig']['redirects']);
} catch (\RuntimeException $e) {
    fwrite(STDERR, 'sprainocchio: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
