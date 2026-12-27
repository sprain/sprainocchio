<?php

namespace Sprainocchio\Feed;

use Sprainocchio\Post\Post;
use Sprainocchio\Video\Videos;
use Twig\Environment;

// Writes an Atom feed of the newest posts, so readers can follow the blog in a feed reader
class FeedSaver
{
    public const FILENAME = 'feed.xml';
    public const INTRO_TEMPLATE = 'feed-entry-intro.html.twig';

    public function __construct(
        protected string $targetDir,
        protected string $baseUrl,
        protected string $title,
        protected ?string $author = null,
        protected int $limit = 20,
        protected ?Environment $twig = null,
        protected ?string $language = null,
        protected ?string $description = null,
        protected ?string $icon = null,
        protected string $filename = self::FILENAME,
        protected ?array $authors = null,
        protected array $excludeAuthors = []
    ) {
    }

    /**
     * @param Post[] $posts newest first
     */
    public function save(array $posts) : void
    {
        if (!is_dir($this->targetDir)) {
            mkdir($this->targetDir, 0777, true);
        }

        file_put_contents(
            $this->targetDir . DIRECTORY_SEPARATOR . $this->filename,
            $this->getXml(array_slice($this->filter($posts), 0, $this->limit))
        );
    }

    /**
     * A further feed can keep only some authors, so readers can follow just them.
     * A post's author is its own author, else the feed's default author; a coauthor doesn't count.
     *
     * @param Post[] $posts
     * @return Post[]
     */
    protected function filter(array $posts) : array
    {
        if (null === $this->authors && [] === $this->excludeAuthors) {
            return $posts;
        }

        return array_values(array_filter($posts, function (Post $post) {
            $author = $post->getAuthor() ?? $this->author;

            if (null !== $this->authors && !in_array($author, $this->authors, true)) {
                return false;
            }

            return !in_array($author, $this->excludeAuthors, true);
        }));
    }

    /**
     * @param Post[] $posts
     */
    protected function getXml(array $posts) : string
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $feed = $doc->appendChild($doc->createElementNS('http://www.w3.org/2005/Atom', 'feed'));
        // Relative links and images in post content resolve against the blog, as they do on its pages
        $feed->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:base', $this->baseUrl);
        // Feed readers otherwise guess the language, which affects hyphenation, translation and screen readers
        if (null !== $this->language && '' !== $this->language) {
            $feed->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:lang', $this->language);
        }

        // The main feed keeps its id from before further feeds existed; each further feed needs its own
        $this->addText($feed, 'id', self::FILENAME === $this->filename ? $this->baseUrl : $this->baseUrl . $this->filename);
        $this->addText($feed, 'title', $this->title);
        // Shown by feed readers when someone subscribes, next to the title
        if (null !== $this->description && '' !== $this->description) {
            $this->addText($feed, 'subtitle', $this->description);
        }
        // The newest change of any entry, which can be an older post with an addition
        $lastModified = $posts ? max(array_map(fn(Post $post) => $post->getLastModified(), $posts)) : new \DateTime();
        $this->addText($feed, 'updated', $lastModified->format(DATE_ATOM));
        $this->addLink($feed, $this->baseUrl, 'alternate', 'text/html');
        $this->addLink($feed, $this->baseUrl . $this->filename, 'self', 'application/atom+xml');
        // Makes the blog recognisable in a list of subscriptions
        if (null !== $this->icon) {
            $this->addText($feed, 'icon', $this->icon);
        }
        if (null !== $this->author) {
            $this->addText($this->addElement($feed, 'author'), 'name', $this->author);
        }

        foreach ($posts as $post) {
            $url = $this->baseUrl . str_replace(DIRECTORY_SEPARATOR, '/', $post->getFilename());

            $entry = $this->addElement($feed, 'entry');
            $this->addText($entry, 'id', $url);
            // Parts of a series name the series and their number, since an entry stands alone in a feed reader
            $this->addText($entry, 'title', $post->getFullTitle() ?? '');
            $this->addLink($entry, $url, 'alternate', 'text/html');
            $this->addText($entry, 'published', $post->getDate()->format(DATE_ATOM));
            $this->addText($entry, 'updated', $post->getLastModified()->format(DATE_ATOM));

            // Atom requires an author for every entry unless the feed has one
            $author = $post->getAuthor() ?? $this->author;
            if (null !== $author) {
                $this->addText($this->addElement($entry, 'author'), 'name', $author);
            }

            // Co-written posts name their second author in the header field coauthor
            $coauthor = $post->getMeta()['coauthor'] ?? null;
            if (is_string($coauthor) && '' !== $coauthor) {
                $this->addText($this->addElement($entry, 'contributor'), 'name', $coauthor);
            }

            foreach ($post->getTags() as $tag) {
                $this->addElement($entry, 'category')->setAttribute('term', $tag);
            }

            if (null !== $post->getSummary()) {
                $this->addText($entry, 'summary', $post->getSummary());
            }

            // Feed readers show the title themselves, so a leading <h1> would appear twice
            $content = preg_replace('~^\s*<h1>.*?</h1>\s*~s', '', $post->getContent() ?? '', 1);
            // Feed readers drop videos and scripts, so an embedded video becomes a link to it
            $content = Videos::toLinks($content);
            if (Post::TYPE_QUOTE === $post->getType()) {
                $content = $this->getQuoteHtml($post, $content);
            }
            if (Post::TYPE_LINK === $post->getType()) {
                $content = $this->getLinkHtml($post, $content);
            }
            $this->addText($entry, 'content', $this->getIntroHtml($post) . $content)->setAttribute('type', 'html');
        }

        return $doc->saveXML();
    }

    // What the theme wants to say above a post in the feed, such as who wrote it: many feed readers hide the author
    protected function getIntroHtml(Post $post) : string
    {
        if (null === $this->twig || !$this->twig->getLoader()->exists(self::INTRO_TEMPLATE)) {
            return '';
        }

        $html = trim($this->twig->render(self::INTRO_TEMPLATE, ['post' => $post]));

        return '' === $html ? '' : $html . "\n";
    }

    // Feed readers don't know the theme, so a quote carries its source and note in the content
    protected function getQuoteHtml(Post $post, string $content) : string
    {
        $source = htmlspecialchars($post->getSource() ?? '');
        if (null !== $post->getSourceUrl()) {
            $source = sprintf('<a href="%s">%s</a>', htmlspecialchars($post->getSourceUrl()), $source);
        }

        return '<blockquote>' . $content . '</blockquote>'
            . '<p>— ' . $source . '</p>'
            . ($post->getDescription() ?? '');
    }

    // A link's entry leads to the post's own page, so its content names the address it points to
    protected function getLinkHtml(Post $post, string $content) : string
    {
        return sprintf(
            '<p><a href="%s">%s</a> (%s)</p>',
            htmlspecialchars($post->getUrl() ?? ''),
            htmlspecialchars($post->getTitle() ?? ''),
            htmlspecialchars($post->getDomain() ?? '')
        ) . $content;
    }

    protected function addElement(\DOMElement $parent, string $name) : \DOMElement
    {
        return $parent->appendChild($parent->ownerDocument->createElementNS('http://www.w3.org/2005/Atom', $name));
    }

    protected function addText(\DOMElement $parent, string $name, string $text) : \DOMElement
    {
        $element = $this->addElement($parent, $name);
        $element->appendChild($parent->ownerDocument->createTextNode($text));

        return $element;
    }

    protected function addLink(\DOMElement $parent, string $href, string $rel, string $type) : void
    {
        $link = $this->addElement($parent, 'link');
        $link->setAttribute('rel', $rel);
        $link->setAttribute('type', $type);
        $link->setAttribute('href', $href);
    }
}
