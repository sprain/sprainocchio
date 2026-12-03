<?php

// Expects $projectRoot to be set by the caller (see builder.php and bin/sprainocchio)
require __DIR__ . '/bootstrap.php';

$container['themeDataCopier']->copyPublicData();
$container['themeDataCopier']->copyStaticData($container['blogConfig']['staticPath']);
$posts = $container['blogBuilder']->buildBlog();
$container['pageBuilder']->buildPages();
$container['redirectSaver']->save($container['blogConfig']['redirects']);
// Last, so the sitemap sees every page of the build
$container['sitemapSaver']?->save($posts, $container['blogConfig']['redirects']);
