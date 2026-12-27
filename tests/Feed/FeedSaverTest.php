<?php

namespace Sprainocchio\Tests\Feed;

use PHPUnit\Framework\TestCase;
use Sprainocchio\Feed\FeedSaver;
use Sprainocchio\Post\Post;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class FeedSaverTest extends TestCase
{
    protected string $dir;

    protected function setUp() : void
    {
        $this->dir = sys_get_temp_dir() . '/sprainocchio-feed-' . uniqid();
    }

    protected function tearDown() : void
    {
        foreach (glob($this->dir . '/*.xml') ?: [] as $file) {
            unlink($file);
        }
        @rmdir($this->dir);
    }

    public function testWritesAtomFeed() : void
    {
        (new FeedSaver($this->dir, 'https://example.com/blog/', 'Mein Blog', 'Manuel'))->save([
            $this->post('2026-10-23', 'Ein Blog & ein Experiment', 'Claude (KI)', ['Internet']),
            $this->post('2019-06-17', 'Faire Preise', null, [])->setMeta(['coauthor' => 'Claude (KI)']),
        ]);

        $xml = simplexml_load_file($this->dir . '/feed.xml');
        $xml->registerXPathNamespace('a', 'http://www.w3.org/2005/Atom');

        $this->assertSame('Mein Blog', (string) $xml->title);
        $this->assertSame('https://example.com/blog/', (string) $xml->id);
        $this->assertSame('2026-10-23T00:00:00+00:00', (string) $xml->updated);
        $this->assertSame('https://example.com/blog/feed.xml', (string) $xml->xpath('a:link[@rel="self"]')[0]['href']);
        $this->assertCount(2, $xml->entry);

        $first = $xml->entry[0];
        $this->assertSame('Ein Blog & ein Experiment', (string) $first->title);
        $this->assertSame('https://example.com/blog/202610/ein-blog-ein-experiment.html', (string) $first->id);
        $this->assertSame('Claude (KI)', (string) $first->author->name);
        $this->assertSame('Internet', (string) $first->category['term']);
        $this->assertSame('html', (string) $first->content['type']);
        $this->assertSame('<p>Text von Ein Blog & ein Experiment</p>', (string) $first->content);

        // Without its own author, an entry gets the feed's
        $this->assertSame('Manuel', (string) $xml->entry[1]->author->name);
        $this->assertSame('Claude (KI)', (string) $xml->entry[1]->contributor->name);
        $this->assertCount(0, $first->contributor);
    }

    public function testUsesUpdatedDate() : void
    {
        (new FeedSaver($this->dir, 'https://example.com/', 'Blog', 'Manuel'))->save([
            $this->post('2026-12-01', 'Neu', null, []),
            $this->post('2026-11-01', 'Mit Nachtrag', null, [])->setUpdated(new \DateTime('2026-12-10', new \DateTimeZone('UTC'))),
        ]);

        $xml = simplexml_load_file($this->dir . '/feed.xml');
        $this->assertSame('2026-12-10T00:00:00+00:00', (string) $xml->updated);
        $this->assertSame('2026-12-01T00:00:00+00:00', (string) $xml->entry[0]->updated);
        $this->assertSame('2026-11-01T00:00:00+00:00', (string) $xml->entry[1]->published);
        $this->assertSame('2026-12-10T00:00:00+00:00', (string) $xml->entry[1]->updated);
    }

    public function testKeepsOnlyNewestPosts() : void
    {
        $posts = [];
        for ($day = 25; $day > 0; $day--) {
            $posts[] = $this->post(sprintf('2026-01-%02d', $day), 'Post ' . $day, null, []);
        }

        (new FeedSaver($this->dir, 'https://example.com/', 'Blog', null, 20))->save($posts);

        $xml = simplexml_load_file($this->dir . '/feed.xml');
        $this->assertCount(20, $xml->entry);
        $this->assertSame('Post 25', (string) $xml->entry[0]->title);
    }

    public function testPutsIntroOfThemeAboveContent() : void
    {
        $this->saveWithTemplates(['feed-entry-intro.html.twig' => '{% if post.author %}<p>By {{ post.author }}</p>{% endif %}']);

        $xml = simplexml_load_file($this->dir . '/feed.xml');
        $this->assertSame("<p>By Claude (KI)</p>\n<p>Text von Experiment</p>", (string) $xml->entry[0]->content);
        $this->assertSame('<p>Text von Faire Preise</p>', (string) $xml->entry[1]->content, 'Nothing is added when the template renders nothing');
        $this->assertSame('Text von Experiment', (string) $xml->entry[0]->summary);
    }

    public function testDescribesFeedWithLanguageSubtitleAndIcon() : void
    {
        (new FeedSaver(
            $this->dir, 'https://example.com/', 'Blog', 'Manuel',
            language: 'de', description: 'Über das Internet & das Leben', icon: 'https://example.com/icon-192.png'
        ))->save([$this->post('2026-10-23', 'Experiment', null, [])]);

        $content = file_get_contents($this->dir . '/feed.xml');
        $this->assertStringContainsString('xml:lang="de"', $content);

        $xml = simplexml_load_string($content);
        $this->assertSame('Über das Internet & das Leben', (string) $xml->subtitle);
        $this->assertSame('https://example.com/icon-192.png', (string) $xml->icon);
    }

    public function testLeavesOutLanguageSubtitleAndIconWhenUnset() : void
    {
        (new FeedSaver($this->dir, 'https://example.com/', 'Blog', 'Manuel'))->save([$this->post('2026-10-23', 'Experiment', null, [])]);

        $content = file_get_contents($this->dir . '/feed.xml');
        $this->assertStringNotContainsString('xml:lang', $content);

        $xml = simplexml_load_string($content);
        $this->assertCount(0, $xml->subtitle);
        $this->assertCount(0, $xml->icon);
    }

    public function testFurtherFeedKeepsOnlyChosenAuthors() : void
    {
        $posts = [
            $this->post('2026-10-23', 'Experiment', 'Claude (KI)', []),
            $this->post('2026-10-01', 'Gemeinsam', null, [])->setMeta(['coauthor' => 'Claude (KI)']),
            $this->post('2019-06-17', 'Faire Preise', 'Manuel', []),
        ];

        (new FeedSaver($this->dir, 'https://example.com/', 'Nur Manuel', 'Manuel', filename: 'manuel.xml', authors: ['Manuel']))->save($posts);
        (new FeedSaver($this->dir, 'https://example.com/', 'Ohne KI', 'Manuel', filename: 'ohne-ki.xml', excludeAuthors: ['Claude (KI)']))->save($posts);

        foreach (['manuel.xml', 'ohne-ki.xml'] as $filename) {
            $xml = simplexml_load_file($this->dir . '/' . $filename);
            $xml->registerXPathNamespace('a', 'http://www.w3.org/2005/Atom');

            $this->assertSame('https://example.com/' . $filename, (string) $xml->id, 'Each feed has its own id');
            $this->assertSame('https://example.com/' . $filename, (string) $xml->xpath('a:link[@rel="self"]')[0]['href']);
            $this->assertSame('2026-10-01T00:00:00+00:00', (string) $xml->updated, 'Left-out posts don\'t count as changes');
            // A coauthor doesn't count: without its own author, the post is the default author's
            $this->assertSame(['Gemeinsam', 'Faire Preise'], array_map('strval', $xml->xpath('a:entry/a:title')), $filename);
        }

        $this->assertFileDoesNotExist($this->dir . '/feed.xml');
    }

    public function testThemeNeedsNoIntro() : void
    {
        $this->saveWithTemplates([]);

        $xml = simplexml_load_file($this->dir . '/feed.xml');
        $this->assertSame('<p>Text von Experiment</p>', (string) $xml->entry[0]->content);
    }

    protected function saveWithTemplates(array $templates) : void
    {
        (new FeedSaver($this->dir, 'https://example.com/', 'Blog', 'Manuel', twig: new Environment(new ArrayLoader($templates))))->save([
            $this->post('2026-10-23', 'Experiment', 'Claude (KI)', []),
            $this->post('2019-06-17', 'Faire Preise', null, []),
        ]);
    }

    public function testSeriesPartsHaveFullTitleAndVideosBecomeLinks() : void
    {
        $post = $this->post('2027-01-10', 'Motors', null, [])
            ->setSeriesName('ROV')
            ->setPart(2)
            ->setContent("<h1>Motors</h1>\n" . \Sprainocchio\Video\Videos::embed('<p><a href="media/dive.mp4">Dive</a></p>'));
        \Sprainocchio\Series\Series::assign([$post]);

        (new FeedSaver($this->dir, 'https://example.com/', 'Blog', 'Manuel'))->save([$post]);

        $xml = simplexml_load_file($this->dir . '/feed.xml');
        $this->assertSame('ROV: Motors (Part 2)', (string) $xml->entry[0]->title);
        $this->assertSame('<p><a href="media/dive.mp4">Video: Dive</a></p>', (string) $xml->entry[0]->content);
    }

    protected function post(string $date, string $title, ?string $author, array $tags) : Post
    {
        return (new Post())
            ->setDate(new \DateTime($date, new \DateTimeZone('UTC')))
            ->setTitle($title)
            ->setAuthor($author)
            ->setTags($tags)
            ->setSummary('Text von ' . $title)
            ->setContent("<h1>$title</h1>\n<p>Text von $title</p>");
    }
}
