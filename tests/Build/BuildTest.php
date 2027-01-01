<?php

namespace Sprainocchio\Tests\Build;

class BuildTest extends BuildTestCase
{
    public function testBuildsBlog() : void
    {
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        foreach ([
            'index.html',
            'archive/index.html',
            '201906/faire-preise.html',
            '201901/fuer-alle.html',
            'tags/business/index.html',
            '201903/grace-hopper-the-most-dangerous-phrase.html',
            'tags/leben/index.html',
            '201904/worth-reading.html',
            'tags/internet/index.html',
            'tags/ueber-uns/index.html',
            'styles/styles.css',
            'media/image.png',
            'old/page.html',
            'ueber.html',
            'feed.xml',
            'sitemap.xml',
        ] as $file) {
            $this->assertFileExists($this->project . '/public/' . $file);
        }

        $this->assertStringContainsString(
            'url=https://example.com/blog/201906/faire-preise.html',
            file_get_contents($this->project . '/public/old/page.html')
        );

        $this->assertStringContainsString('<h1>Über diesen Blog</h1>', file_get_contents($this->project . '/public/ueber.html'));
        $this->assertStringContainsString('by Claude', file_get_contents($this->project . '/public/201901/fuer-alle.html'));
        $this->assertStringNotContainsString('by ', file_get_contents($this->project . '/public/201906/faire-preise.html'));

        $post = file_get_contents($this->project . '/public/201906/faire-preise.html');
        $this->assertStringStartsWith("<!DOCTYPE html>\n<html lang=\"de\">", $post);
        $this->assertStringContainsString('<main id="content">', $post);
        $this->assertStringContainsString('<aside id="sidebar" aria-label="About Susy McFitzgerald">', $post);

        $hash = substr(hash_file('xxh3', $this->project . '/public/styles/styles.css'), 0, 8);
        $this->assertStringContainsString(
            'href="https://example.com/blog/styles/styles.css?v=' . $hash . '"',
            file_get_contents($this->project . '/public/201906/faire-preise.html')
        );

        $feed = file_get_contents($this->project . '/public/feed.xml');
        $this->assertStringContainsString('<title>Testblog</title>', $feed);
        $this->assertStringContainsString('<id>https://example.com/blog/201906/faire-preise.html</id>', $feed);
        $this->assertStringContainsString('<name>Claude</name>', $feed);
        $this->assertStringContainsString('&lt;p&gt;&lt;em&gt;By Claude&lt;/em&gt;&lt;/p&gt;', $feed, 'sprainNineteen names the author above the content');
        $this->assertStringNotContainsString('Über diesen Blog', $feed, 'Pages are not posts');
        $this->assertStringContainsString(
            'href="https://example.com/blog/feed.xml"',
            file_get_contents($this->project . '/public/index.html')
        );

        $sitemap = file_get_contents($this->project . '/public/sitemap.xml');
        $this->assertStringContainsString('<loc>https://example.com/blog/</loc>', $sitemap);
        $this->assertStringContainsString('<loc>https://example.com/blog/201906/faire-preise.html</loc>', $sitemap);
        $this->assertStringContainsString('<lastmod>2019-06-17</lastmod>', $sitemap);
        $this->assertStringContainsString('<loc>https://example.com/blog/tags/ueber-uns/</loc>', $sitemap);
        $this->assertStringContainsString('<loc>https://example.com/blog/ueber.html</loc>', $sitemap);
        $this->assertStringNotContainsString('old/page.html', $sitemap, 'Redirects are not in the sitemap');

        $this->assertStringContainsString(
            'href="https://example.com/blog/tags/ueber-uns/"',
            file_get_contents($this->project . '/public/201901/fuer-alle.html')
        );
    }

    public function testLeavesApostrophesAndGreaterThanInHeadTags() : void
    {
        $this->writePost('love.md', "date: 2019-05-01\nslug: love\n+++\n# It's Love > Money\n\nDon't \"quote\" 1 &lt; 2.");

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $page = file_get_contents($this->project . '/public/201905/love.html');
        $this->assertStringContainsString("<title>It's Love > Money</title>", $page);
        $this->assertStringContainsString("<meta property=\"og:title\" content=\"It's Love > Money\">", $page);
        $this->assertStringContainsString("content=\"Don't &quot;quote&quot; 1 &lt; 2.\"", $page);
    }

    public function testRendersQuotes() : void
    {
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $page = file_get_contents($this->project . '/public/201903/grace-hopper-the-most-dangerous-phrase.html');
        $this->assertStringContainsString('<blockquote', $page);
        $this->assertStringContainsString('The most dangerous phrase.', $page);
        $this->assertStringContainsString('<a href="https://example.com/hopper">Grace Hopper</a>', $page);

        $feed = file_get_contents($this->project . '/public/feed.xml');
        $this->assertStringContainsString('&lt;blockquote&gt;', $feed);
        $this->assertStringContainsString('Grace Hopper', $feed);
    }

    public function testRendersLinks() : void
    {
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $page = file_get_contents($this->project . '/public/201904/worth-reading.html');
        $this->assertStringContainsString('<a href="https://www.example.org/read">Worth reading</a>', $page);
        $this->assertStringContainsString('example.org', $page);
        $this->assertStringContainsString('A <em>short</em> note.', $page);

        $archive = file_get_contents($this->project . '/public/archive/index.html');
        $this->assertStringContainsString('<time datetime="2019-04-02">02.04.2019</time> <span class="post-type">Link</span><br>', $archive);
        $this->assertStringContainsString('<a href="https://example.com/blog/201904/worth-reading.html">Worth reading</a>', $archive);

        $feed = file_get_contents($this->project . '/public/feed.xml');
        $this->assertStringContainsString('&lt;a href="https://www.example.org/read"&gt;Worth reading&lt;/a&gt; (example.org)', $feed);
    }

    public function testLinksPagesOfArchiveAndTags() : void
    {
        // 21 more posts: archive and tag page "Serie" get a second page (20 posts per page)
        for ($i = 1; $i <= 21; $i++) {
            $this->writePost("serie-$i.md", sprintf("tags: [Serie]\ndate: 2018-01-%02d\nslug: serie-%d\n+++\n# Serie %d\n\nText.", $i, $i, $i));
        }

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $first = file_get_contents($this->project . '/public/archive/index.html');
        $this->assertStringContainsString('<nav class="pagination" aria-label="Pages">', $first);
        $this->assertStringContainsString('<span aria-current="page">1</span>', $first);
        $this->assertStringContainsString('<a href="https://example.com/blog/archive/2.html" aria-label="Page 2">2</a>', $first);
        $this->assertStringContainsString('<a href="https://example.com/blog/archive/2.html" rel="next">Older →</a>', $first);
        $this->assertStringNotContainsString('rel="prev"', $first);

        $second = file_get_contents($this->project . '/public/archive/2.html');
        $this->assertStringContainsString('<a href="https://example.com/blog/archive/" rel="prev">← Newer</a>', $second);
        $this->assertStringContainsString('<span aria-current="page">2</span>', $second);
        $this->assertStringNotContainsString('rel="next"', $second);

        $tag = file_get_contents($this->project . '/public/tags/serie/2.html');
        $this->assertStringContainsString('<a href="https://example.com/blog/tags/serie/" rel="prev">← Newer</a>', $tag);

        // Everything on one page: no page links
        $this->assertStringNotContainsString('class="pagination"', file_get_contents($this->project . '/public/tags/business/index.html'));
    }

    public function testLinksPreviousAndNextPost() : void
    {
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        // Newest to oldest: faire-preise, worth-reading, hopper, fuer-alle
        $newest = 'https://example.com/blog/201906/faire-preise.html';
        $link = 'https://example.com/blog/201904/worth-reading.html';
        $quote = 'https://example.com/blog/201903/grace-hopper-the-most-dangerous-phrase.html';
        $oldest = 'https://example.com/blog/201901/fuer-alle.html';

        $this->assertSame([$link], $this->moreToRead('201906/faire-preise.html'), 'The newest post links only to the older one');
        $this->assertSame([$newest, $quote], $this->moreToRead('201904/worth-reading.html'), 'Newer post first, then the older one');
        $this->assertSame([$link, $oldest], $this->moreToRead('201903/grace-hopper-the-most-dangerous-phrase.html'));
        $this->assertSame([$quote], $this->moreToRead('201901/fuer-alle.html'), 'The oldest post links only to the newer one');
        $this->assertSame([], $this->moreToRead('ueber.html'), 'Pages are not posts');
    }

    public function testOnlyPostHasNoMoreToRead() : void
    {
        foreach (['ueber.md', 'hopper.md', 'link.md'] as $file) {
            unlink($this->project . '/posts/' . $file);
        }

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $this->assertStringNotContainsString('More to read', file_get_contents($this->project . '/public/201906/faire-preise.html'));
    }

    public function testFailsOnLinkWithoutUrl() : void
    {
        $this->writePost('nowhere.md', "type: link\ndate: 2019-06-17\ntitle: Nowhere\n+++\nWhere to?");

        [$exitCode, $output] = $this->build();

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('needs a "url: https://…"', $output);
    }

    public function testFailsOnQuoteWithoutSource() : void
    {
        $this->writePost('anonymous.md', "type: quote\ndate: 2019-06-17\n+++\nWho said this?");

        [$exitCode, $output] = $this->build();

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('needs a "source: …"', $output);
    }

    public function testFailsOnDuplicateUrls() : void
    {
        $this->writePost('copy.md', "date: 2019-06-17\nslug: faire-preise\n+++\n# Copy\n");

        [$exitCode, $output] = $this->build();

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('would both be saved as 201906/faire-preise.html', $output);
    }

    public function testFeedHasLanguageDescriptionAndIcon() : void
    {
        file_put_contents($this->project . '/static/icon-192.png', 'png');
        file_put_contents($this->project . '/config.yml', "\ndescription: Ein Testblog\nicon: icon-192.png\n", FILE_APPEND);

        [$exitCode, $output] = $this->build();

        $this->assertSame(0, $exitCode, $output);
        $feed = file_get_contents($this->project . '/public/feed.xml');
        $this->assertStringContainsString('xml:lang="de"', $feed);
        $this->assertStringContainsString('<subtitle>Ein Testblog</subtitle>', $feed);
        $this->assertStringContainsString('<icon>https://example.com/blog/icon-192.png</icon>', $feed);
    }

    public function testBuildsFurtherFeeds() : void
    {
        file_put_contents($this->project . '/config.yml', "\nfeeds:\n  ohne-claude.xml:\n    title: Ohne Claude\n    exclude_authors: [Claude]\n", FILE_APPEND);

        [$exitCode, $output] = $this->build();

        $this->assertSame(0, $exitCode, $output);
        $feed = file_get_contents($this->project . '/public/ohne-claude.xml');
        $this->assertStringContainsString('<title>Ohne Claude</title>', $feed);
        $this->assertStringContainsString('<id>https://example.com/blog/201906/faire-preise.html</id>', $feed);
        $this->assertStringNotContainsString('fuer-alle', $feed);
        $this->assertStringContainsString('fuer-alle', file_get_contents($this->project . '/public/feed.xml'), 'The main feed keeps every post');
    }

    public function testFailsOnFeedWithoutXmlName() : void
    {
        file_put_contents($this->project . '/config.yml', "\nfeeds:\n  ../feed.html:\n    authors: [Claude]\n", FILE_APPEND);

        [$exitCode, $output] = $this->build();

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('The feed "../feed.html" in config.yml needs a file name ending in .xml', $output);
    }

    public function testFailsOnMissingIcon() : void
    {
        file_put_contents($this->project . '/config.yml', "\nicon: nowhere.png\n", FILE_APPEND);

        [$exitCode, $output] = $this->build();

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('The icon "nowhere.png" in config.yml is not in static/.', $output);
    }

    public function testBuildsWithoutPagesFolder() : void
    {
        $this->removeDirectory($this->project . '/pages');

        [$exitCode, $output] = $this->build();

        $this->assertSame(0, $exitCode, $output);
    }

    public function testFailsOnPageNamedIndex() : void
    {
        file_put_contents($this->project . '/pages/home.md', "slug: index\n+++\n# Home\n");

        [$exitCode, $output] = $this->build();

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('cannot be saved as index.html', $output);
    }

    #[\PHPUnit\Framework\Attributes\RequiresFunction('imagettftext')]
    public function testGeneratesShareImages() : void
    {
        $theme = $this->project . '/themes/sprainNineteen';
        copy(dirname(__DIR__) . '/ShareImage/fixtures/inter.ttf', $theme . '/inter.ttf');
        file_put_contents($theme . '/config.yml', "\nshare_images:\n  font: inter.ttf\n  label: '{{ post.author }}'\n", FILE_APPEND);
        $this->writePost('bild.md', "date: 2019-05-01\nimage: https://example.com/own.jpg\n+++\n# Mit Bild\n\nText.");
        file_put_contents($this->project . '/pages/foto.md', "image: https://example.com/page.jpg\n+++\n# Mit Foto\n\nText.");

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $this->assertSame([1200, 630], array_slice(getimagesize($this->project . '/public/share/201906/faire-preise.png'), 0, 2));
        $this->assertStringContainsString(
            '<meta property="og:image" content="https://example.com/blog/share/201906/faire-preise.png">',
            file_get_contents($this->project . '/public/201906/faire-preise.html')
        );

        // Pages get one too, without the date of the day in it; those with their own image keep it
        $this->assertSame([1200, 630], array_slice(getimagesize($this->project . '/public/share/ueber.png'), 0, 2));
        $page = file_get_contents($this->project . '/public/ueber.html');
        $this->assertStringContainsString('<meta property="og:image" content="https://example.com/blog/share/ueber.png">', $page);
        $this->assertStringContainsString('<meta property="og:url" content="https://example.com/blog/ueber.html">', $page);
        $this->assertFileDoesNotExist($this->project . '/public/share/mit-foto.png');
        $this->assertStringContainsString('content="https://example.com/page.jpg"', file_get_contents($this->project . '/public/mit-foto.html'));

        // A post with its own image keeps it
        $this->assertFileDoesNotExist($this->project . '/public/share/201905/mit-bild.png');
        $this->assertStringContainsString('content="https://example.com/own.jpg"', file_get_contents($this->project . '/public/201905/mit-bild.html'));
    }

    /**
     * @return string[] the addresses linked under "More to read"
     */
    protected function moreToRead(string $file) : array
    {
        $html = file_get_contents($this->project . '/public/' . $file);
        if (!preg_match('~<nav aria-labelledby="more-to-read">.*?</nav>~s', $html, $nav)) {
            return [];
        }
        preg_match_all('~href="([^"]+)"~', $nav[0], $links);

        return $links[1];
    }

    public function testBrokenHeaderStopsWithOneLineNamingTheFile() : void
    {
        $this->writePost('ticketing.md', "date: 2026-12-26\ntitle: Ticketing: what changed\n+++\nText.");

        [$exitCode, $output] = $this->build();

        $this->assertSame(1, $exitCode);
        $this->assertSame('sprainocchio: Post ticketing.md: its header is not valid YAML (A colon cannot be used in an unquoted mapping value at line 2 of the header). Put values containing a colon in quotes, e.g. title: "Ticketing: what changed"', $output);
    }

    public function testSortsPostsOfTheSameDay() : void
    {
        foreach ([2, 1, 3] as $part) {
            $this->writePost("teil-$part.md", "series: Boot\npart: $part\ndate: 2020-01-05\n+++\n# Teil $part\n\nText.");
        }
        $this->writePost('b.md', "date: 2020-01-05\n+++\n# Beta\n\nText.");
        $this->writePost('a.md', "date: 2020-01-05\n+++\n# Alpha\n\nText.");

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        preg_match_all('#<id>https://example.com/blog/202001/(.+)\.html</id>#', file_get_contents($this->project . '/public/feed.xml'), $matches);
        $this->assertSame(['teil-3', 'teil-2', 'teil-1', 'alpha', 'beta'], $matches[1]);
    }

    public function testFrontPageListsPartsOfFeaturedSeries() : void
    {
        $this->writePost('teil-1.md', "series: Boot\npart: 1\ndate: 2020-01-05\n+++\n# Teil 1\n\nText.");
        $this->writePost('teil-2.md', "series: Boot\npart: 2\ndate: 2020-01-06\n+++\n# Teil 2\n\nText.");
        $this->build();

        $home = file_get_contents($this->project . '/public/index.html');
        $this->assertSame(1, substr_count($home, 'class="series"'));
        $this->assertStringContainsString('202001/teil-2.html" aria-current="true">Teil 2</a>', $home);
        $this->assertStringContainsString('202001/teil-2.html" aria-current="page">Teil 2</a>', file_get_contents($this->project . '/public/202001/teil-2.html'));
    }

    public function testLeavesOutDraftsAndFuturePosts() : void
    {
        $today = date('Y-m-d');
        $this->writePost('heute.md', "date: $today\n+++\n# Heute\n\nText.");
        $this->writePost('entwurf.md', "draft: true\ndate: 2019-07-01\n+++\n# Entwurf\n\nText.");
        $this->writePost('spaeter.md', "date: 2099-01-05\n+++\n# Später\n\nText.");

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Skipping entwurf.md: draft', $output);
        $this->assertStringContainsString('Skipping spaeter.md: dated 2099-01-05', $output);

        $this->assertFileExists($this->project . '/public/' . date('Ym') . '/heute.html');
        $this->assertFileDoesNotExist($this->project . '/public/201907/entwurf.html');
        $this->assertFileDoesNotExist($this->project . '/public/209901/spaeter.html');
        $feed = file_get_contents($this->project . '/public/feed.xml');
        $this->assertStringNotContainsString('entwurf', $feed);
        $this->assertStringNotContainsString('spaeter', $feed);
        $this->assertStringNotContainsString('spaeter', file_get_contents($this->project . '/public/index.html'));
    }

    public function testBuildsDraftsAndFuturePostsWithDraftsFlag() : void
    {
        $this->writePost('entwurf.md', "draft: true\ndate: 2019-07-01\n+++\n# Entwurf\n\nText.");
        $this->writePost('spaeter.md', "date: 2099-01-05\n+++\n# Später\n\nText.");

        [$exitCode, $output] = $this->build('--drafts');
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringNotContainsString('Skipping', $output);
        $this->assertFileExists($this->project . '/public/201907/entwurf.html');
        $this->assertFileExists($this->project . '/public/209901/spaeter.html');
    }

    public function testSeriesLeavesOutPartsNotYetOut() : void
    {
        $this->writePost('teil-1.md', "series: Boot\npart: 1\nseries_continues: true\ndate: 2020-01-05\n+++\n# Teil 1\n\nText.");
        $this->writePost('teil-2.md', "series: Boot\npart: 2\ndate: 2099-01-06\n+++\n# Teil 2\n\nText.");

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $part1 = file_get_contents($this->project . '/public/202001/teil-1.html');
        $this->assertStringNotContainsString('teil-2', $part1);
        $this->assertStringContainsString('More parts to follow', $part1);
    }

    public function testFailsOnDraftThatIsNotTrueOrFalse() : void
    {
        $this->writePost('entwurf.md', "draft: ja\ndate: 2019-07-01\n+++\n# Entwurf\n\nText.");

        [$exitCode, $output] = $this->build();

        $this->assertSame(1, $exitCode);
        $this->assertSame('sprainocchio: Post entwurf.md: write "draft: true" or "draft: false"', $output);
    }
}
