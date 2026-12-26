<?php

namespace Sprainocchio\Tests\Post;

use PHPUnit\Framework\TestCase;
use Sprainocchio\Post\PostCreator;
use Symfony\Component\Finder\SplFileInfo;

class PostCreatorTest extends TestCase
{
    protected string $dir;

    protected function setUp() : void
    {
        $this->dir = sys_get_temp_dir() . '/sprainocchio-test-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown() : void
    {
        array_map('unlink', glob($this->dir . '/*'));
        rmdir($this->dir);
    }

    public function testReadsMetadataFromHeader() : void
    {
        $post = $this->createPost(<<<MD
            tags: [Business, Internet]
            date: 2019-06-17
            title: Header title
            summary: Header summary
            image: https://example.com/header.jpg
            slug: custom-slug
            author: Claude
            coauthor: Someone
            +++
            # Body title

            Body text.
            MD);

        $this->assertSame('2019-06-17', $post->getDate()->format('Y-m-d'));
        $this->assertSame(['Business', 'Internet'], $post->getTags());
        $this->assertSame('Header title', $post->getTitle());
        $this->assertSame('Header summary', $post->getSummary());
        $this->assertSame('https://example.com/header.jpg', $post->getImage());
        $this->assertSame('201906' . DIRECTORY_SEPARATOR . 'custom-slug.html', $post->getFilename());
        $this->assertSame('Claude', $post->getAuthor());
        $this->assertSame('Someone', $post->getMeta()['coauthor']);
        $this->assertSame('custom-slug', $post->getMeta()['slug']);
    }

    public function testDateIsOptionalForPages() : void
    {
        file_put_contents($this->dir . '/page.md', "title: About\n+++\nText.");

        $page = (new PostCreator(new \Parsedown()))->fromFile(
            new SplFileInfo($this->dir . '/page.md', '', 'page.md'),
            false
        );

        $this->assertNull($page->getDate());
        $this->assertNull($page->getAuthor());
        $this->assertSame(['title' => 'About'], $page->getMeta());
        $this->assertSame('About', $page->getTitle());
    }

    public function testFallsBackToContent() : void
    {
        $post = $this->createPost(<<<MD
            date: 2019-01-13
            +++
            # iOS-Shortcut für die nächste öV-Verbindung

            First paragraph.

            ![Image](https://example.com/image.png)
            MD);

        $this->assertSame('iOS-Shortcut für die nächste öV-Verbindung', $post->getTitle());
        $this->assertSame('First paragraph.', $post->getSummary());
        $this->assertSame('https://example.com/image.png', $post->getImage());
        $this->assertSame([], $post->getTags());
        $this->assertSame('201901' . DIRECTORY_SEPARATOR . 'ios-shortcut-fuer-die-naechste-oev-verbindung.html', $post->getFilename());
    }

    public function testKeepsSeparatorInBody() : void
    {
        $post = $this->createPost(<<<MD
            date: 2019-01-13
            +++
            # Title

            C+++ is not a language.
            MD);

        $this->assertStringContainsString('C+++ is not a language.', $post->getContent());
    }

    public function testReadsUpdatedDate() : void
    {
        $post = $this->createPost("date: 2026-11-01\nupdated: 2026-12-10\n+++\n# Title\n\nText.");

        $this->assertSame('2026-11-01', $post->getDate()->format('Y-m-d'));
        $this->assertSame('2026-12-10', $post->getUpdated()->format('Y-m-d'));
        $this->assertSame('2026-12-10', $post->getLastModified()->format('Y-m-d'));
    }

    public function testUpdatedIsOptional() : void
    {
        $post = $this->createPost("date: 2026-11-01\n+++\n# Title\n\nText.");

        $this->assertNull($post->getUpdated());
        $this->assertSame('2026-11-01', $post->getLastModified()->format('Y-m-d'));
    }

    public function testRejectsUpdatedBeforeDate() : void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('post.md was updated (2026-10-01) before it was published (2026-11-01)');

        $this->createPost("date: 2026-11-01\nupdated: 2026-10-01\n+++\n# Title");
    }

    public function testRejectsUpdatedThatIsNoDate() : void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('post.md has an "updated" that is not a date');

        $this->createPost("date: 2026-11-01\nupdated: gestern\n+++\n# Title");
    }

    public function testRequiresDate() : void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('post.md needs a "date: YYYY-MM-DD"');

        $this->createPost(<<<MD
            tags: [Business]
            +++
            # Title
            MD);
    }

    public function testRequiresHeader() : void
    {
        $this->expectException(\RuntimeException::class);

        $this->createPost("# Title without header\n");
    }

    public function testPostsAreArticlesByDefault() : void
    {
        $post = $this->createPost("date: 2019-01-13\n+++\n# Title\n\nText.");

        $this->assertSame('article', $post->getType());
        $this->assertNull($post->getSource());
    }

    public function testReadsQuote() : void
    {
        $post = $this->createPost(<<<MD
            type: quote
            date: 2026-11-02
            tags: [Leben]
            source: Grace Hopper
            source_url: https://example.com/hopper
            description: Why I *like* this one
            +++
            The most dangerous phrase in the language is "We've always done it this way."
            MD);

        $this->assertSame('quote', $post->getType());
        $this->assertSame('Grace Hopper', $post->getSource());
        $this->assertSame('https://example.com/hopper', $post->getSourceUrl());
        $this->assertSame('<p>Why I <em>like</em> this one</p>', $post->getDescription());
        $this->assertSame('Grace Hopper', $post->getTitle());
        $this->assertStringContainsString('The most dangerous phrase', $post->getContent());
        $this->assertStringContainsString('The most dangerous phrase', $post->getSummary());
        $this->assertSame(
            '202611' . DIRECTORY_SEPARATOR . 'grace-hopper-the-most-dangerous-phrase-in-the.html',
            $post->getFilename()
        );
    }

    public function testQuoteKeepsTitleAndSlugFromHeader() : void
    {
        $post = $this->createPost("type: quote\ndate: 2026-11-02\nsource: Grace Hopper\ntitle: Gewohnheit\nslug: gewohnheit\n+++\nText.");

        $this->assertSame('Gewohnheit', $post->getTitle());
        $this->assertSame('202611' . DIRECTORY_SEPARATOR . 'gewohnheit.html', $post->getFilename());
        $this->assertNull($post->getSourceUrl());
        $this->assertNull($post->getDescription());
    }

    public function testQuoteRequiresSource() : void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Quote post.md needs a "source: …"');

        $this->createPost("type: quote\ndate: 2026-11-02\n+++\nText.");
    }

    public function testReadsLink() : void
    {
        $post = $this->createPost(<<<MD
            type: link
            date: 2026-11-21
            url: https://www.example.com/article?id=1
            title: Ein guter Artikel
            +++
            Warum ich das *lesenswert* finde.
            MD);

        $this->assertSame('link', $post->getType());
        $this->assertSame('https://www.example.com/article?id=1', $post->getUrl());
        $this->assertSame('example.com', $post->getDomain());
        $this->assertSame('Ein guter Artikel', $post->getTitle());
        $this->assertSame('Warum ich das lesenswert finde.', $post->getSummary());
        $this->assertSame('202611' . DIRECTORY_SEPARATOR . 'ein-guter-artikel.html', $post->getFilename());
    }

    public function testLinkWithoutTitleUsesDomain() : void
    {
        $post = $this->createPost("type: link\ndate: 2026-11-21\nurl: https://blog.example.org/x\n+++\nText.");

        $this->assertSame('blog.example.org', $post->getTitle());
        $this->assertSame('202611' . DIRECTORY_SEPARATOR . 'blog-example-org.html', $post->getFilename());
    }

    public function testArticleHasNoUrl() : void
    {
        $post = $this->createPost("date: 2019-01-13\n+++\n# Title\n\nText.");

        $this->assertNull($post->getUrl());
        $this->assertNull($post->getDomain());
    }

    public function testLinkRequiresUrl() : void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Link post.md needs a "url: https://…"');

        $this->createPost("type: link\ndate: 2026-11-21\ntitle: Ohne Ziel\n+++\nText.");
    }

    public function testLinkRequiresAbsoluteUrl() : void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('needs a "url: https://…"');

        $this->createPost("type: link\ndate: 2026-11-21\nurl: example.com/x\n+++\nText.");
    }

    public function testRejectsUnknownType() : void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('unknown type "video"');

        $this->createPost("type: video\ndate: 2026-11-02\n+++\nText.");
    }

    public function testItalicLineBelowImageBecomesCaption() : void
    {
        $post = $this->createPost(<<<MD
            date: 2026-11-18
            +++
            ![A house](house.jpg)
            *Ronda*

            [![A button](button.png)](https://example.com)
            *Linked*
            MD);

        $this->assertStringContainsString(
            '<figure><img src="house.jpg" alt="A house" /><figcaption>Ronda</figcaption></figure>',
            $post->getContent()
        );
        $this->assertStringContainsString(
            '<figure><a href="https://example.com"><img src="button.png" alt="A button" loading="lazy" decoding="async" /></a><figcaption>Linked</figcaption></figure>',
            $post->getContent()
        );
        $this->assertSame('house.jpg', $post->getImage());
    }

    public function testOtherImagesStayParagraphs() : void
    {
        $post = $this->createPost(<<<MD
            date: 2026-11-18
            +++
            ![Alone](a.jpg)

            ![Inline](b.jpg) and *some* text

            ![Two](c.jpg)
            *one* and *two*

            Text with *emphasis*
            MD);

        $this->assertStringNotContainsString('<figure>', $post->getContent());
        $this->assertStringContainsString('<p><img src="a.jpg" alt="Alone" /></p>', $post->getContent());
    }

    public function testAddsSizesToLocalImages() : void
    {
        $static = $this->dir . '-static';
        mkdir($static . '/media', 0777, true);
        // A GIF header is enough for getimagesize(), no GD needed
        file_put_contents($static . '/media/photo.png', 'GIF89a' . pack('vv', 30, 20) . "\x00\x00\x00;");
        file_put_contents($this->dir . '/post.md', <<<MD
            date: 2026-11-28
            +++
            ![Absolute](https://example.com/blog/media/photo.png)

            ![Root](/blog/media/photo.png?v=1)

            ![Relative](media/photo.png)
            *Caption*

            ![External](https://elsewhere.com/media/photo.png)

            ![Missing](https://example.com/blog/media/missing.png)

            ![Outside](https://example.com/blog/../post.md)

            <img src="https://example.com/blog/media/photo.png" alt="Sized" width="15" height="10">
            MD);

        try {
            $html = (new PostCreator(new \Parsedown(), $static, 'https://example.com/blog/'))->fromFile(
                new SplFileInfo($this->dir . '/post.md', '', 'post.md')
            )->getContent();
        } finally {
            unlink($static . '/media/photo.png');
            rmdir($static . '/media');
            rmdir($static);
        }

        $this->assertStringContainsString('<img src="https://example.com/blog/media/photo.png" alt="Absolute" width="30" height="20" />', $html);
        $this->assertStringContainsString('alt="Root" width="30" height="20" loading="lazy" decoding="async" />', $html);
        $this->assertStringContainsString('<figure><img src="media/photo.png" alt="Relative" width="30" height="20" loading="lazy" decoding="async" /><figcaption>Caption</figcaption></figure>', $html);
        $this->assertStringContainsString('<img src="https://elsewhere.com/media/photo.png" alt="External" loading="lazy" decoding="async" />', $html);
        $this->assertStringContainsString('alt="Missing" loading="lazy" decoding="async" />', $html);
        $this->assertStringContainsString('alt="Outside" loading="lazy" decoding="async" />', $html);
        $this->assertStringContainsString('alt="Sized" width="15" height="10" loading="lazy" decoding="async">', $html);
    }

    public function testLeavesImagesAloneWithoutStaticPath() : void
    {
        $post = $this->createPost("date: 2026-11-28\n+++\n![Photo](media/photo.png)");

        $this->assertStringContainsString('<img src="media/photo.png" alt="Photo" />', $post->getContent());
    }

    public function testLazyLoadsImagesAfterTheFirst() : void
    {
        $html = $this->createPost(<<<MD
            date: 2026-11-29
            +++
            ![First](a.jpg)

            ![Second](b.jpg)

            <img src="c.jpg" alt="Eager" loading="eager">

            <img src="d.jpg" alt="Sync" decoding="sync">
            MD)->getContent();

        $this->assertStringContainsString('<img src="a.jpg" alt="First" />', $html);
        $this->assertStringContainsString('<img src="b.jpg" alt="Second" loading="lazy" decoding="async" />', $html);
        $this->assertStringContainsString('<img src="c.jpg" alt="Eager" loading="eager">', $html);
        $this->assertStringContainsString('<img src="d.jpg" alt="Sync" decoding="sync" loading="lazy">', $html);
    }

    public function testReadsFrontMatterBetweenDashes() : void
    {
        $post = $this->createPost(<<<MD
            ---
            date: 2019-06-17
            title: Dashes
            ---
            Body text.

            ---

            After a rule, with +++ inside.
            MD);

        $this->assertSame('2019-06-17', $post->getDate()->format('Y-m-d'));
        $this->assertSame('Dashes', $post->getTitle());
        $this->assertStringContainsString('<p>Body text.</p>', $post->getContent());
        $this->assertStringContainsString('<hr', $post->getContent());
        $this->assertStringContainsString('with +++ inside.', $post->getContent());
        $this->assertStringNotContainsString('date:', $post->getContent());
    }

    public function testReadsFrontMatterWithWindowsLineEndingsAndBom() : void
    {
        $post = $this->createPost("\xEF\xBB\xBF---\r\ndate: 2019-06-17\r\ntitle: Windows\r\n---\r\nBody text.");

        $this->assertSame('2019-06-17', $post->getDate()->format('Y-m-d'));
        $this->assertSame('Windows', $post->getTitle());
        $this->assertStringContainsString('<p>Body text.</p>', $post->getContent());
    }

    public function testDashesLaterInThePlusFormatAreBody() : void
    {
        $post = $this->createPost(<<<MD
            date: 2019-06-17
            title: Plus
            +++
            Before.

            ---

            After.
            MD);

        $this->assertSame('Plus', $post->getTitle());
        $this->assertStringContainsString('<p>Before.</p>', $post->getContent());
        $this->assertStringContainsString('<p>After.</p>', $post->getContent());
    }

    protected function createPost(string $content) : \Sprainocchio\Post\Post
    {
        file_put_contents($this->dir . '/post.md', $content);

        return (new PostCreator(new \Parsedown()))->fromFile(
            new SplFileInfo($this->dir . '/post.md', '', 'post.md')
        );
    }
}
