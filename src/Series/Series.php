<?php

namespace Sprainocchio\Series;

use Sprainocchio\Post\Post;

// The published parts of a series, in order of their part number
class Series
{
    public const string DEFAULT_TITLE = '{series}: {title} (Part {part})';

    /**
     * @param Post[] $posts ordered by part
     * @param bool $continues more parts are to follow (series_continues in the newest part)
     * @param string $titleFormat how a part's title reads where it stands alone
     */
    public function __construct(
        protected string $name,
        protected array $posts,
        protected bool $continues = false,
        protected string $titleFormat = self::DEFAULT_TITLE
    ) {
    }

    /**
     * Groups the posts by series, checks their parts and gives each post its series.
     *
     * @param Post[] $posts
     * @return Series[] by name
     */
    public static function assign(array $posts, string $titleFormat = self::DEFAULT_TITLE) : array
    {
        $parts = [];
        foreach ($posts as $post) {
            if (null === $post->getSeriesName()) {
                continue;
            }

            $name = $post->getSeriesName();
            $part = $post->getPart();
            if (isset($parts[$name][$part])) {
                throw new \RuntimeException(sprintf(
                    'The series "%s" has two posts as part %d: "%s" and "%s"',
                    $name,
                    $part,
                    $parts[$name][$part]->getTitle(),
                    $post->getTitle()
                ));
            }
            $parts[$name][$part] = $post;
        }

        $series = [];
        foreach ($parts as $name => $seriesPosts) {
            ksort($seriesPosts);
            $seriesPosts = array_values($seriesPosts);

            // Only the newest part says whether more will follow, so publishing the last one ends the note everywhere
            $newest = $seriesPosts[0];
            foreach ($seriesPosts as $post) {
                if ($post->getDate() >= $newest->getDate()) {
                    $newest = $post;
                }
            }

            $series[$name] = new self((string) $name, $seriesPosts, $newest->getSeriesContinues(), $titleFormat);
            foreach ($seriesPosts as $post) {
                $post->setSeries($series[$name]);
            }
        }

        return $series;
    }

    public function getName() : string
    {
        return $this->name;
    }

    /**
     * @return Post[] ordered by part
     */
    public function getPosts() : array
    {
        return $this->posts;
    }

    public function getContinues() : bool
    {
        return $this->continues;
    }

    public function getTitle(Post $post) : string
    {
        return strtr($this->titleFormat, [
            '{series}' => $this->name,
            '{title}' => $post->getTitle() ?? '',
            '{part}' => (string) $post->getPart(),
        ]);
    }
}
