<?php

namespace Sprainocchio\Tests\Sitemap;

use PHPUnit\Framework\TestCase;
use Sprainocchio\Post\Post;
use Sprainocchio\Sitemap\SitemapSaver;

class SitemapSaverTest extends TestCase
{
    protected string $dir;

    protected function setUp() : void
    {
        $this->dir = sys_get_temp_dir() . '/sprainocchio-sitemap-' . uniqid();

        $this->write('index.html', '<p>Start</p>');
        $this->write('archive/index.html', '<p>Archiv</p>');
        $this->write('tags/über-uns/index.html', '<p>Tag</p>');
        $this->write('201906/faire-preise.html', '<p>Post</p>');
        $this->write('ueber.html', '<p>Page</p>');
        $this->write('404.html', '<meta content="noindex, follow" name="robots"><p>Nicht gefunden</p>');
        $this->write('old/page.html', '<meta http-equiv="refresh" content="0; url=https://example.com/blog/ueber.html">');
        $this->write('old/listed.html', '<p>Listed as redirect</p>');
        $this->write('styles/styles.css', 'body {}');
        $this->write('feed.xml', '<feed/>');
    }

    protected function tearDown() : void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->dir);
    }

    public function testListsIndexablePages() : void
    {
        $post = (new Post())
            ->setDate(new \DateTime('2019-06-17', new \DateTimeZone('UTC')))
            ->setTitle('Faire Preise');

        (new SitemapSaver($this->dir, 'https://example.com/blog/'))->save([$post], ['/old/listed.html' => 'ueber.html']);

        $xml = simplexml_load_file($this->dir . '/sitemap.xml');
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->getNamespaces()['']);

        $urls = [];
        foreach ($xml->url as $url) {
            $urls[(string) $url->loc] = isset($url->lastmod) ? (string) $url->lastmod : null;
        }

        $this->assertSame([
            'https://example.com/blog/' => null,
            'https://example.com/blog/201906/faire-preise.html' => '2019-06-17',
            'https://example.com/blog/archive/' => null,
            'https://example.com/blog/tags/%C3%BCber-uns/' => null,
            'https://example.com/blog/ueber.html' => null,
        ], $urls);
    }

    public function testUsesUpdatedDateAsLastmod() : void
    {
        $post = (new Post())
            ->setDate(new \DateTime('2019-06-17', new \DateTimeZone('UTC')))
            ->setUpdated(new \DateTime('2026-12-21', new \DateTimeZone('UTC')))
            ->setTitle('Faire Preise');

        (new SitemapSaver($this->dir, 'https://example.com/blog/'))->save([$post]);

        $this->assertStringContainsString(
            '<loc>https://example.com/blog/201906/faire-preise.html</loc><lastmod>2026-12-21</lastmod>',
            preg_replace('~>\s+<~', '><', file_get_contents($this->dir . '/sitemap.xml'))
        );
    }

    protected function write(string $path, string $content) : void
    {
        $file = $this->dir . '/' . $path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, $content);
    }
}
