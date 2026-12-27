<?php

namespace Sprainocchio\Tests\Video;

use PHPUnit\Framework\TestCase;
use Sprainocchio\Video\YouTube;

class YouTubeTest extends TestCase
{
    public function testRecognisesTheUsualAddresses() : void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtube.com/watch?v=dQw4w9WgXcQ&feature=share',
            'https://m.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/live/dQw4w9WgXcQ',
        ] as $url) {
            $this->assertSame(['id' => 'dQw4w9WgXcQ', 'start' => null, 'portrait' => false], YouTube::parse($url), $url);
        }
    }

    public function testShortsArePortrait() : void
    {
        $this->assertTrue(YouTube::parse('https://www.youtube.com/shorts/dQw4w9WgXcQ')['portrait']);
    }

    public function testReadsStartTime() : void
    {
        $this->assertSame(90, YouTube::parse('https://youtu.be/dQw4w9WgXcQ?t=90')['start']);
        $this->assertSame(90, YouTube::parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s')['start']);
        $this->assertNull(YouTube::parse('https://youtu.be/dQw4w9WgXcQ?t=abc')['start']);
    }

    public function testIgnoresOtherAddresses() : void
    {
        foreach ([
            'https://www.youtube.com/',
            'https://www.youtube.com/@channel',
            'https://www.youtube.com/watch?v=short',
            'https://www.youtube.com/playlist?list=PL123',
            'https://example.com/watch?v=dQw4w9WgXcQ',
            'https://notyoutube.com/watch?v=dQw4w9WgXcQ',
            'media/dive.mp4',
            'javascript:alert(1)',
        ] as $url) {
            $this->assertNull(YouTube::parse($url), $url);
        }
    }
}
