<?php

namespace Sprainocchio\Tests\Video;

use PHPUnit\Framework\TestCase;
use Sprainocchio\Video\Videos;

class VideosTest extends TestCase
{
    public function testOwnFileBecomesVideoWithCaption() : void
    {
        $html = Videos::embed("<p><a href=\"media/dive.mp4\">First dive</a>\n<em>In the lake</em></p>");

        $this->assertSame(
            '<figure class="video"><video controls playsinline preload="metadata" aria-label="First dive">'
            . '<source src="media/dive.mp4" type="video/mp4"><a href="media/dive.mp4">First dive</a></video>'
            . '<a class="video-fallback" href="media/dive.mp4">First dive</a>'
            . '<figcaption>In the lake</figcaption></figure>',
            $html
        );
    }

    public function testLinkedImageIsThePoster() : void
    {
        $html = Videos::embed(
            '<p><a href="media/dive.webm"><img src="media/dive.jpg" alt="First dive" /></a></p>',
            fn(string $url) => 'media/dive.jpg' === $url ? [1080, 1920] : null
        );

        $this->assertStringContainsString('<video controls playsinline preload="metadata" aria-label="First dive" poster="media/dive.jpg" width="1080" height="1920">', $html);
        $this->assertStringContainsString('<source src="media/dive.webm" type="video/webm">', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function testMovHasNoType() : void
    {
        $this->assertStringContainsString('<source src="media/a.mov">', Videos::embed('<p><a href="media/a.mov">A</a></p>'));
    }

    public function testYouTubeBecomesPreviewThatLoadsOnClick() : void
    {
        $html = Videos::embed("<p><a href=\"https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30\">The <em>robot</em> dives</a><br />\n<em>Lake Zurich</em></p>");

        $this->assertSame(
            '<figure class="video video-youtube">'
            . '<a class="video-link" href="https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30" data-youtube="dQw4w9WgXcQ" data-start="30">'
            . '<span class="video-title">The robot dives</span></a>'
            . '<figcaption>Lake Zurich</figcaption></figure>',
            $html
        );
    }

    public function testYouTubePreviewImageComesFromTheBlog() : void
    {
        $html = Videos::embed('<p><a href="https://youtube.com/shorts/dQw4w9WgXcQ"><img src="media/preview.jpg" alt="Robot" /></a></p>');

        $this->assertStringContainsString('<figure class="video video-youtube video-portrait">', $html);
        $this->assertStringContainsString('<img src="media/preview.jpg" alt="" /><span class="video-title">Robot</span>', $html);
        $this->assertStringNotContainsString('ytimg', $html);
    }

    public function testOtherLinksStayAsWritten() : void
    {
        foreach ([
            '<p><a href="https://example.com/">A page</a></p>',
            '<p>See <a href="media/dive.mp4">the video</a>.</p>',
            '<p><a href="media/dive.mp4">One</a> <a href="media/two.mp4">Two</a></p>',
            '<p><a href="https://www.youtube.com/@channel">Channel</a></p>',
            '<p><a href="media/dive.mp4"><img src="a.jpg" alt="A" /> and text</a></p>',
        ] as $html) {
            $this->assertSame($html, Videos::embed($html), $html);
        }
    }

    public function testEscapesDescription() : void
    {
        $html = Videos::embed('<p><a href="media/a.mp4">Tom &amp; &quot;Jerry&quot;</a></p>');

        $this->assertStringContainsString('aria-label="Tom &amp; &quot;Jerry&quot;"', $html);
    }

    public function testFeedGetsLinks() : void
    {
        $html = Videos::embed("<p>Intro</p>\n<p><a href=\"media/dive.mp4\">First dive</a>\n<em>In the lake</em></p>\n<p><a href=\"https://youtu.be/dQw4w9WgXcQ\"><img src=\"media/p.jpg\" alt=\"Robot\" /></a></p>");

        $this->assertSame(
            "<p>Intro</p>\n<p><a href=\"media/dive.mp4\">Video: First dive</a></p><p><em>In the lake</em></p>\n"
            . '<p><a href="https://youtu.be/dQw4w9WgXcQ">Video: Robot</a></p>',
            Videos::toLinks($html)
        );
    }
}
