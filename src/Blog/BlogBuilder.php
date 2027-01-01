<?php

namespace Sprainocchio\Blog;

use Sprainocchio\Archive\Archive;
use Sprainocchio\Archive\ArchiveSaver;
use Sprainocchio\Feed\FeedSaver;
use Sprainocchio\Post\Post;
use Sprainocchio\Post\PostCreator;
use Sprainocchio\Post\PostFinder;
use Sprainocchio\Post\PostSaver;
use Sprainocchio\Series\Series;
use Sprainocchio\ShareImage\ShareImageRenderer;

class BlogBuilder
{
    public function __construct(
        protected PostFinder $postFinder,
        protected PostCreator $postCreator,
        protected PostSaver $postSaver,
        protected ArchiveSaver $archiveSaver,
        protected Archive $mainArchive,
        protected Archive $tagArchive,
        protected Archive $startpage,
        protected ?FeedSaver $feedSaver = null,
        protected ?ShareImageRenderer $shareImageRenderer = null,
        /** @var FeedSaver[] further feeds, e.g. with only some authors */
        protected array $moreFeedSavers = [],
        // How a part of a series is titled where its title stands alone (series_title in the theme's config.yml)
        protected string $seriesTitle = Series::DEFAULT_TITLE,
        // With --drafts, drafts and posts dated after today are built too, e.g. for a local preview
        protected bool $includeDrafts = false
    ) {
    }

    /**
     * @return Post[] the built posts, newest first
     */
    public function buildBlog() : array
    {
        $posts = $this->getPosts();

        $this->buildPosts($posts);
        $this->buildMainArchive($posts);
        $this->buildTagArchives($posts);
        $this->buildStartpage($posts);
        $this->feedSaver?->save($posts);
        foreach ($this->moreFeedSavers as $feedSaver) {
            $feedSaver->save($posts);
        }

        return $posts;
    }

    /**
     * @param Post[] $posts newest first
     */
    protected function buildPosts(array $posts) : void
    {
        // All preview images first, so templates can also show those of the previous and next post
        foreach ($posts as $post) {
            // Posts with their own image keep it as preview
            if (null !== $this->shareImageRenderer && null === $post->getImage()) {
                $post->setShareImage($this->shareImageRenderer->render($post));
            }
        }

        foreach ($posts as $i => $post) {
            $this->postSaver->save($post, $posts[$i + 1] ?? null, $posts[$i - 1] ?? null);
        }
    }

    protected function buildStartpage(array $posts) : void
    {
        $this->startpage->setPosts($posts);

        $this->archiveSaver
            ->setArchive($this->startpage)
            ->save();
    }

    protected function buildMainArchive(array $posts) : void
    {
        $this->mainArchive
            ->setPosts($posts);

        $this->archiveSaver
            ->setArchive($this->mainArchive)
            ->save();
    }

    protected function buildTagArchives(array $posts) : void
    {
        $tagArchives = [];

        foreach ($posts as $post) {
            $tags = $post->getTags();
            foreach ($tags as $tag) {
                $tagArchives[$tag][] = $post;
            }
        }

        foreach ($tagArchives as $tag => $posts) {
            $this->buildTagArchive($tag, $posts);
        }
    }

    protected function buildTagArchive(string $tag, array $posts) : void
    {
        $this->tagArchive
            ->setPosts($posts)
            ->setName($tag);

        $this->archiveSaver
            ->setArchive($this->tagArchive)
            ->save();
    }

    protected function getPosts() : array
    {
        $posts = [];

        $sourceFiles = [];

        foreach ($this->postFinder->getPostFiles() as $file) {
            $post = $this->postCreator->fromFile($file);

            $filename = $post->getFilename();
            if (isset($sourceFiles[$filename])) {
                throw new \RuntimeException(sprintf(
                    'Posts %s and %s would both be saved as %s',
                    $sourceFiles[$filename],
                    $file->getRelativePathname(),
                    $filename
                ));
            }
            $sourceFiles[$filename] = $file->getRelativePathname();

            if (!$this->includeDrafts && null !== $reason = $this->getReasonToSkip($post)) {
                fwrite(STDERR, sprintf('Skipping %s: %s' . PHP_EOL, $file->getRelativePathname(), $reason));
                continue;
            }

            $posts[] = $post;
        }

        // Newest first. On the same day, a later part of a series is the newer post; the filename settles the rest,
        // so the order never depends on how the file system lists the posts.
        usort($posts, fn(Post $a, Post $b) => [$b->getDate(), $b->getPart() ?? 0, $a->getFilename()]
            <=> [$a->getDate(), $a->getPart() ?? 0, $b->getFilename()]);

        // Only built posts count, so a series doesn't link a part that isn't out yet
        Series::assign($posts, $this->seriesTitle);

        return $posts;
    }

    // A post dated after today appears with the first build on or after its date
    protected function getReasonToSkip(Post $post) : ?string
    {
        if ($post->isDraft()) {
            return 'draft';
        }

        $date = $post->getDate()?->format('Y-m-d');
        if (null !== $date && $date > (new \DateTime())->format('Y-m-d')) {
            return 'dated ' . $date;
        }

        return null;
    }
}
