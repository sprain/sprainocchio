<?php

namespace Sprainocchio\Tests\Series;

use PHPUnit\Framework\TestCase;
use Sprainocchio\Post\Post;
use Sprainocchio\Series\Series;

class SeriesTest extends TestCase
{
    public function testOrdersPartsAndGivesEachPostItsSeries() : void
    {
        $two = $this->post('2027-01-20', 'Motors', 'ROV', 2);
        $one = $this->post('2027-01-10', 'Frame', 'ROV', 1);
        $other = $this->post('2027-01-15', 'Something else');

        $series = Series::assign([$two, $other, $one]);

        $this->assertSame(['ROV'], array_keys($series));
        $this->assertSame([$one, $two], $series['ROV']->getPosts());
        $this->assertSame($series['ROV'], $one->getSeries());
        $this->assertNull($other->getSeries());
        $this->assertSame('ROV: Motors (Part 2)', $two->getFullTitle());
        $this->assertSame('Something else', $other->getFullTitle());
    }

    public function testThemeChoosesTheTitle() : void
    {
        $post = $this->post('2027-01-10', 'Frame', 'ROV', 1);
        Series::assign([$post], '{series} – Teil {part}: {title}');

        $this->assertSame('ROV – Teil 1: Frame', $post->getFullTitle());
        $this->assertSame('Frame', $post->getTitle());
    }

    public function testOnlyTheNewestPartSaysWhetherMoreFollow() : void
    {
        $one = $this->post('2027-01-10', 'Frame', 'ROV', 1)->setSeriesContinues(true);
        $two = $this->post('2027-01-20', 'Motors', 'ROV', 2);
        $this->assertFalse(Series::assign([$two, $one])['ROV']->getContinues());

        $two->setSeriesContinues(true);
        $this->assertTrue(Series::assign([$two, $one])['ROV']->getContinues());
    }

    public function testRejectsTheSamePartTwice() : void
    {
        $this->expectExceptionMessage('The series "ROV" has two posts as part 1: "Frame" and "Motors"');

        Series::assign([$this->post('2027-01-10', 'Frame', 'ROV', 1), $this->post('2027-01-20', 'Motors', 'ROV', 1)]);
    }

    protected function post(string $date, string $title, ?string $series = null, ?int $part = null) : Post
    {
        return (new Post())
            ->setDate(new \DateTime($date))
            ->setTitle($title)
            ->setSeriesName($series)
            ->setPart($part);
    }
}
