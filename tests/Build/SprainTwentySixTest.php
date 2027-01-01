<?php

namespace Sprainocchio\Tests\Build;

class SprainTwentySixTest extends BuildTestCase
{
    protected const THEME = 'sprainTwentySix';

    protected function setUp() : void
    {
        parent::setUp();

        // 21 more posts: front page, archive and tag page "Serie" get a second page (20 posts per page)
        $this->writePost('photo.md', "date: 2017-05-01\nupdated: 2026-12-21\nslug: photo\n+++\n# Photo\n\n![A photo](media/image.png)");
        $this->writePost('summary.md', "date: 2019-02-01\nslug: summary\nsummary: From the header <b>\n+++\n# Summary\n\nFirst paragraph.");
        for ($i = 1; $i <= 21; $i++) {
            $this->writePost("serie-$i.md", sprintf("tags: [Serie]\ndate: 2018-01-%02d\nslug: serie-%d\n+++\n# Serie %d\n\nText.", $i, $i, $i));
        }

        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);
    }

    public function testEveryPageHasTitleAndCanonicalAddress() : void
    {
        foreach ([
            'index.html' => ['My blog', ''],
            '2.html' => ['My blog – Page 2', '2.html'],
            'archive/index.html' => ['Archive – My blog', 'archive/'],
            'archive/2.html' => ['Archive – Page 2 – My blog', 'archive/2.html'],
            'tags/serie/index.html' => ['Serie – My blog', 'tags/serie/'],
            '201906/faire-preise.html' => ['Faire Preise – My blog', '201906/faire-preise.html'],
            'ueber.html' => ['Über diesen Blog – My blog', 'ueber.html'],
        ] as $file => [$title, $path]) {
            $html = $this->read($file);
            $this->assertStringContainsString("<title>$title</title>", $html, $file);
            $this->assertStringContainsString('<link rel="canonical" href="https://example.com/blog/' . $path . '">', $html, $file);
            $this->assertStringContainsString('<a class="skip-link" href="https://example.com/blog/' . $path . '#content">', $html, $file);
            $this->assertSame(1, substr_count($html, '<h1>'), $file . ' has one main heading');
        }
    }

    public function testLoadsNothingFromOtherServers() : void
    {
        $html = $this->read('index.html');
        preg_match_all('~<(?:img|script|iframe)[^>]+src="([^"]+)"|<link rel="(?:stylesheet|preload|icon)"[^>]+href="([^"]+)"~', $html, $matches, PREG_SET_ORDER);
        $this->assertNotEmpty($matches);

        foreach ($matches as $match) {
            $url = $match[2] ?? $match[1];
            $this->assertStringStartsWith('https://example.com/blog/', $url);
            $this->assertFileExists($this->project . '/public/' . preg_replace('~^https://example\.com/blog/|\?.*$~', '', $url));
        }

        $this->assertDoesNotMatchRegularExpression('~url\([\'"]?(https?:)?//~', $this->read('styles/theme.css'));
    }

    public function testFrontPageShowsNewestArticleAndListsTheRest() : void
    {
        $first = $this->read('index.html');
        $this->assertStringContainsString('<h1><a class="permalink" href="https://example.com/blog/201906/faire-preise.html">Faire Preise</a></h1>', $first);
        $this->assertStringContainsString('<a href="https://example.com/blog/archive/">All posts in the archive →</a>', $first);

        // The second page is only a list
        $second = $this->read('2.html');
        $this->assertStringContainsString('<h1>Older posts</h1>', $second);
        $this->assertStringNotContainsString('<article', $second);
        $this->assertStringContainsString('201801/serie-1.html', $second);
    }

    public function testFrontPageListSaysWhatPostsAreAbout() : void
    {
        $front = $this->read('index.html');
        $this->assertStringContainsString('<span class="list-summary">From the header &lt;b></span>', $front, 'The summary, escaped');
        $this->assertStringContainsString('<span class="list-summary">A short note.</span>', $front, 'The note of a link');
        $this->assertStringNotContainsString('<span class="list-summary">The most dangerous phrase.', $front, 'Quotes already show their first words');
        $this->assertStringNotContainsString('list-summary', $this->read('archive/index.html'));
        $this->assertStringNotContainsString('<span class="list-summary"></span>', $front . $this->read('2.html'));
    }

    public function testArchiveGroupsByYearAndCanBeSearched() : void
    {
        $archive = $this->read('archive/index.html');
        $this->assertStringContainsString('<h2 id="year-2019">2019</h2>', $archive);
        $this->assertStringContainsString('<h2 id="year-2018">2018</h2>', $archive);
        $this->assertStringContainsString('aria-label="Page 2: 2018 to 2017">2018–2017</a>', $archive);

        $this->assertSame(27, substr_count($archive, 'data-search="'), 'Every post can be found, also those on later pages');
        $this->assertStringNotContainsString('data-search="', $this->read('archive/2.html'));
    }

    public function testLinkPreviewsHaveTheFullAddressOfTheImage() : void
    {
        $this->assertStringContainsString('<meta property="og:image" content="https://example.com/blog/media/image.png">', $this->read('201705/photo.html'));
    }

    public function testShowsLaterChange() : void
    {
        $html = $this->read('201705/photo.html');
        $this->assertStringContainsString('updated <time datetime="2026-12-21">21 December 2026</time>', $html);
        $this->assertStringContainsString('<meta property="article:modified_time" content="2026-12-21">', $html);
        $this->assertStringNotContainsString('updated', $this->read('201902/summary.html'));
    }

    public function testNamesOtherAuthors() : void
    {
        $this->assertStringContainsString('Written by Claude', $this->read('201901/fuer-alle.html'));
        $this->assertStringNotContainsString('Written by', $this->read('201906/faire-preise.html'));
        $this->assertStringContainsString('Written by Claude', $this->read('feed.xml'));
    }

    public function testPostsHaveStructuredData() : void
    {
        $data = $this->structuredData('201705/photo.html');
        $this->assertSame('BlogPosting', $data['@type']);
        $this->assertSame('Photo', $data['headline']);
        $this->assertSame('https://example.com/blog/201705/photo.html', $data['mainEntityOfPage']);
        $this->assertSame('2017-05-01', $data['datePublished']);
        $this->assertSame('2026-12-21', $data['dateModified']);
        $this->assertSame('de', $data['inLanguage']);
        $this->assertSame('https://example.com/blog/media/image.png', $data['image']);

        $this->assertSame('2019-06-17', $this->structuredData('201906/faire-preise.html')['dateModified']);
        $this->assertSame([['@type' => 'Person', 'name' => 'Claude']], $this->structuredData('201901/fuer-alle.html')['author']);
        $this->assertStringNotContainsString('application/ld+json', $this->read('ueber.html'));
    }

    public function testStructuredDataSurvivesAnyTitle() : void
    {
        $this->writePost('tricky.md', "date: 2020-01-01\nslug: tricky\ncoauthor: Claude\ntitle: 'Say \"hi\" & </script><b>'\n+++\nText.");
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        // structuredData() reads up to the first </script>: it only finds the whole title if the block escapes it
        $data = $this->structuredData('202001/tricky.html');
        $this->assertSame('Say "hi" & </script><b>', $data['headline']);
        $this->assertSame('Claude', end($data['author'])['name']);
        $this->assertCount(2, $data['author']);
    }

    public function testLinksFurtherFeedsInHead() : void
    {
        $this->assertStringNotContainsString('only-claude.xml', $this->read('index.html'));

        file_put_contents($this->project . '/config.yml', "\nfeeds:\n  only-claude.xml:\n    title: Only Claude\n    authors: [Claude]\n", FILE_APPEND);
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $this->assertStringContainsString(
            '<link rel="alternate" type="application/atom+xml" title="Only Claude" href="https://example.com/blog/only-claude.xml">',
            $this->read('201906/faire-preise.html')
        );
        $this->assertStringContainsString('fuer-alle', $this->read('only-claude.xml'));
    }

    protected function structuredData(string $file) : array
    {
        $this->assertSame(1, preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $this->read($file), $match), "$file has one block");

        return json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function testSeriesHaveLabelOverviewAndFullTitles() : void
    {
        $this->writePost('rov-1.md', "date: 2016-01-10\nseries: ROV\npart: 1\nseries_continues: true\nslug: rov-1\n+++\n# Frame\n\nText.");
        $this->writePost('rov-2.md', "date: 2016-01-20\nseries: ROV\npart: 2\nseries_continues: true\nslug: rov-2\n+++\n# Motors\n\n[Dive](https://youtu.be/dQw4w9WgXcQ)");
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $one = $this->read('201601/rov-1.html');
        $this->assertStringContainsString('<title>ROV: Frame (Part 1) – My blog</title>', $one);
        $this->assertStringContainsString('<p class="series-label">ROV · Part 1</p>' . "\n" . '<h1>Frame</h1>', $one);
        $this->assertStringContainsString('<li value="1"><a href="https://example.com/blog/201601/rov-1.html" aria-current="page">Frame</a></li>', $one);
        $this->assertStringContainsString('<li value="2"><a href="https://example.com/blog/201601/rov-2.html">Motors</a></li>', $one);
        $this->assertStringContainsString('<p>More parts to follow.</p>', $one);
        $this->assertStringNotContainsString('scripts/video.js', $one);
        $this->assertLessThan(strpos($one, 'id="more-to-read"'), strpos($one, 'class="series"'));

        $two = $this->read('201601/rov-2.html');
        $this->assertStringContainsString('scripts/video.js', $two);
        $this->assertStringContainsString('data-youtube="dQw4w9WgXcQ"', $two);
        $this->assertStringNotContainsString('<iframe', $two);
        $this->assertStringContainsString('>ROV: Motors (Part 2)</a>', $this->read('archive/2.html') . $this->read('archive/index.html'));

        $this->writePost('rov-2.md', "date: 2016-01-20\nseries: ROV\npart: 2\nslug: rov-2\n+++\n# Motors\n\nText.");
        $this->build();
        $this->assertStringNotContainsString('More parts to follow.', $this->read('201601/rov-1.html'));
    }

    public function testFrontPageListsPartsOfFeaturedSeries() : void
    {
        $this->writePost('rov-1.md', "date: 2025-01-10\nseries: ROV\npart: 1\nslug: rov-1\n+++\n# Frame\n\nText.");
        $this->writePost('rov-2.md', "date: 2025-01-20\nseries: ROV\npart: 2\nslug: rov-2\n+++\n# Motors\n\nText.");
        $this->build();

        $home = $this->read('index.html');
        $this->assertStringContainsString('202501/rov-2.html" aria-current="true">Motors</a>', $home);
        $this->assertStringContainsString('202501/rov-1.html">Frame</a></li>', $home);
    }

    public function testFrontPageLoadsVideoScriptForNewestPost() : void
    {
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringNotContainsString('scripts/video.js', $this->read('index.html'));

        $this->writePost('rov.md', "date: 2020-01-10\nslug: rov\n+++\n# Dive\n\n[Dive](https://youtu.be/dQw4w9WgXcQ)");
        [$exitCode, $output] = $this->build();
        $this->assertSame(0, $exitCode, $output);

        $index = $this->read('index.html');
        $this->assertStringContainsString('data-youtube="dQw4w9WgXcQ"', $index);
        $this->assertStringContainsString('scripts/video.js', $index);
    }

    public function testStopsOnPartUsedTwice() : void
    {
        $this->writePost('rov-1.md', "date: 2016-01-10\nseries: ROV\npart: 1\n+++\n# Frame");
        $this->writePost('rov-2.md', "date: 2016-01-20\nseries: ROV\npart: 1\n+++\n# Motors");
        [$exitCode, $output] = $this->build();

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('The series "ROV" has two posts as part 1', $output);
    }

    protected function read(string $file) : string
    {
        return file_get_contents($this->project . '/public/' . $file);
    }
}
