<?php

namespace Sprainocchio\Post;

use Twig\Environment;

class PostSaver
{
    public function __construct(
        protected Environment $twig,
        protected string $targetDir
    ) {
    }

    /**
     * @param Post|null $previous the next older post, null for the oldest one
     * @param Post|null $next the next newer post, null for the newest one
     */
    public function save(Post $post, ?Post $previous = null, ?Post $next = null) : string
    {
        $targetFile = $this->targetDir
            . DIRECTORY_SEPARATOR
            . $post->getFilename();

        $dir = dirname($targetFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($targetFile, $this->twig->render('single.html.twig', [
            'post' => $post,
            'previous' => $previous,
            'next' => $next,
        ]));

        return $targetFile;
    }
}
