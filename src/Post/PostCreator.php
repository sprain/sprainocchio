<?php

namespace Sprainocchio\Post;

use Dom\HTMLDocument;
use Sprainocchio\Image\ResponsiveImages;
use Sprainocchio\Util\Urlizer;
use Sprainocchio\Video\Videos;
use Symfony\Component\Finder\SplFileInfo;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

class PostCreator
{
    use Urlizer;

    protected ?string $rawContent = null;

    protected SplFileInfo $file;

    // With $staticPath, local images get their width and height (see addImageSizes); $baseUrl maps absolute URLs to it
    public function __construct(
        protected \Parsedown $mdParser,
        protected ?string $staticPath = null,
        protected ?string $baseUrl = null,
        protected ?ResponsiveImages $responsiveImages = null
    ) {
    }

    // Pages (see Page\PageBuilder) have no URL date, so they don't need one
    public function fromFile(SplFileInfo $file, bool $requireDate = true) : Post
    {
        $this->file = $file;
        $this->rawContent = null;

        $type = $this->getType();
        $source = $this->getSource($type);
        $url = $this->getUrl($type);

        return (new Post())
            ->setType($type)
            ->setSource($source)
            ->setSourceUrl($this->getStringMetaValue('source_url'))
            ->setUrl($url)
            ->setDescription($this->getDescription())
            ->setDate($date = $this->getDate($requireDate))
            ->setUpdated($this->getUpdated($date))
            ->setTitle($this->getTitle($type, $source, $url))
            ->setSlug($this->getSlug($type, $source))
            ->setAuthor($this->getMetaValue('author'))
            ->setMeta($this->parseMetaContent())
            ->setSummary($this->getSummary())
            ->setImage($this->getImage())
            ->setTags($this->getTags())
            ->setSeriesName($seriesName = $this->getSeriesName())
            ->setPart($this->getPart($seriesName))
            ->setSeriesContinues($this->getSeriesContinues($seriesName))
            ->setDraft($this->getDraft())
            ->setContent($this->getHtml());
    }

    protected function getType() : string
    {
        $type = $this->getMetaValue('type') ?? Post::TYPE_ARTICLE;

        if (!in_array($type, Post::TYPES, true)) {
            throw new \RuntimeException(sprintf(
                'Post %s has the unknown type "%s"; known types are: %s',
                $this->file->getRelativePathname(),
                is_scalar($type) ? $type : get_debug_type($type),
                implode(', ', Post::TYPES)
            ));
        }

        return $type;
    }

    protected function getSource(string $type) : ?string
    {
        $source = $this->getStringMetaValue('source');

        if (Post::TYPE_QUOTE === $type && null === $source) {
            throw new \RuntimeException(sprintf(
                'Quote %s needs a "source: …" in its header',
                $this->file->getRelativePathname()
            ));
        }

        return $source;
    }

    // Links need an absolute address to point to
    protected function getUrl(string $type) : ?string
    {
        $url = $this->getStringMetaValue('url');

        if (Post::TYPE_LINK === $type && (null === $url || !preg_match('~^https?://[^/\s]+~i', $url))) {
            throw new \RuntimeException(sprintf(
                'Link %s needs a "url: https://…" in its header',
                $this->file->getRelativePathname()
            ));
        }

        return $url;
    }

    // Short note in Markdown, rendered as HTML
    protected function getDescription() : ?string
    {
        $description = $this->getStringMetaValue('description');

        return null === $description ? null : $this->mdParser->text($description);
    }

    // Quotes usually have no heading, so their source serves as the title; links without a title use their host
    protected function getTitle(string $type = Post::TYPE_ARTICLE, ?string $source = null, ?string $url = null) : ?string
    {
        $title = $this->getMetaValue('title');

        if (null === $title && Post::TYPE_QUOTE === $type) {
            $title = $source;
        }

        if (null === $title && Post::TYPE_LINK === $type) {
            $title = (new Post())->setUrl($url)->getDomain();
        }

        if (null === $title) {
            $titles = $this->parseHtml()->getElementsByTagName('h1');
            if ($titles->length > 0) {
                $title = $titles->item(0)->textContent;
            }
        }

        return $title;
    }

    protected function getSummary() : ?string
    {
        $summary = $this->getMetaValue('summary');

        if (null == $summary) {
            $summaries = $this->parseHtml()->getElementsByTagName('p');
            if ($summaries->length > 0) {
                $summary = $summaries->item(0)->textContent;
            }
        }

        return $summary;
    }

    // The first image of the text, unless it is the preview of a video
    protected function getImage() : ?string
    {
        $image = $this->getMetaValue('image');

        if (null == $image) {
            foreach ($this->parseHtml()->getElementsByTagName('img') as $img) {
                if (null === $img->closest('figure.video')) {
                    return $img->getAttribute('src');
                }
            }
        }

        return $image;
    }

    // A post can be one part of a series: series names it, part gives its number
    protected function getSeriesName() : ?string
    {
        $series = $this->getMetaValue('series');
        if (null !== $series && !is_string($series) && !is_int($series)) {
            throw new \RuntimeException(sprintf(
                'Post %s has a "series" that is not a name; write it as "series: Name of the series"',
                $this->file->getRelativePathname()
            ));
        }

        return $this->getStringMetaValue('series');
    }

    protected function getPart(?string $seriesName) : ?int
    {
        $part = $this->getMetaValue('part');

        if (null === $seriesName) {
            if (null !== $part) {
                throw new \RuntimeException(sprintf(
                    'Post %s has a "part" but no "series"; add "series: Name of the series" to its header',
                    $this->file->getRelativePathname()
                ));
            }

            return null;
        }

        if (!is_int($part) || $part < 1) {
            throw new \RuntimeException(sprintf(
                'Post %s belongs to the series "%s" and needs its number as "part: 1", "part: 2" …',
                $this->file->getRelativePathname(),
                $seriesName
            ));
        }

        return $part;
    }

    // Set in the newest part while more parts are to follow
    protected function getSeriesContinues(?string $seriesName) : bool
    {
        $continues = $this->getMetaValue('series_continues');

        if (null === $continues) {
            return false;
        }

        if (!is_bool($continues) || null === $seriesName) {
            throw new \RuntimeException(sprintf(
                'Post %s: write "series_continues: true" only in a part of a series, and only as true or false',
                $this->file->getRelativePathname()
            ));
        }

        return $continues;
    }

    // A post that is not ready yet stays in the folder without being published
    protected function getDraft() : bool
    {
        $draft = $this->getMetaValue('draft');

        if (null === $draft) {
            return false;
        }

        if (!is_bool($draft)) {
            throw new \RuntimeException(sprintf(
                'Post %s: write "draft: true" or "draft: false"',
                $this->file->getRelativePathname()
            ));
        }

        return $draft;
    }

    // Quotes without a slug: the source and the first words of the quote, e.g. grace-hopper-the-most-dangerous-phrase
    protected function getSlug(string $type = Post::TYPE_ARTICLE, ?string $source = null) : ?string
    {
        $slug = $this->getMetaValue('slug');

        if (null === $slug && Post::TYPE_QUOTE === $type) {
            $text = $this->parseHtml()->body?->textContent ?? '';
            $words = array_slice(preg_split('~\s+~u', trim($text), -1, PREG_SPLIT_NO_EMPTY), 0, 6);
            $slug = $this->urlize($source . ' ' . implode(' ', $words));
        }

        return $slug;
    }

    protected function getStringMetaValue(string $value) : ?string
    {
        $metaValue = $this->getMetaValue($value);

        if (null === $metaValue || '' === trim((string) $metaValue)) {
            return null;
        }

        return trim((string) $metaValue);
    }

    // Required, because the date is part of the post's URL and file dates change when files are copied
    protected function getDate(bool $required) : ?\DateTime
    {
        $unixTimestamp = $this->getMetaValue('date');

        if (null === $unixTimestamp && !$required) {
            return null;
        }

        if (!is_int($unixTimestamp)) {
            throw new \RuntimeException(sprintf(
                'Post %s needs a "date: YYYY-MM-DD" in its header',
                $this->file->getRelativePathname()
            ));
        }

        // YAML turns an impossible date such as 2026-02-30 into another day (2026-03-02), which would end up in the URL
        $this->assertRealDate('date');

        return (new \DateTime())->setTimestamp($unixTimestamp);
    }

    protected function assertRealDate(string $field) : void
    {
        if (!preg_match('~^' . preg_quote($field, '~') . ':\s*(\d{4}-\d{1,2}-\d{1,2})\s*(?:#.*)?$~m', (string) $this->getRawMetaContent(), $matches)) {
            return;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $matches[1]));
        if (!checkdate($month, $day, $year)) {
            throw new \RuntimeException(sprintf(
                'Post %s has the %s "%s", which does not exist; write it as "%s: YYYY-MM-DD"',
                $this->file->getRelativePathname(),
                $field,
                $matches[1],
                $field
            ));
        }
    }

    // Optional; only the publishing date goes into the URL, so a later change keeps the address
    protected function getUpdated(?\DateTime $date) : ?\DateTime
    {
        $unixTimestamp = $this->getMetaValue('updated');

        if (null === $unixTimestamp) {
            return null;
        }

        if (!is_int($unixTimestamp)) {
            throw new \RuntimeException(sprintf(
                'Post %s has an "updated" that is not a date; write it as "updated: YYYY-MM-DD"',
                $this->file->getRelativePathname()
            ));
        }

        $this->assertRealDate('updated');

        $updated = (new \DateTime())->setTimestamp($unixTimestamp);
        if (null !== $date && $updated < $date) {
            throw new \RuntimeException(sprintf(
                'Post %s was updated (%s) before it was published (%s)',
                $this->file->getRelativePathname(),
                $updated->format('Y-m-d'),
                $date->format('Y-m-d')
            ));
        }

        return $updated;
    }

    protected function getTags() : array
    {
        return $this->getMetaValue('tags') ?? [];
    }

    protected function parseHtml() : HTMLDocument
    {
        return HTMLDocument::createFromString(
            $this->getHtml(),
            LIBXML_NOERROR
        );
    }

    protected function getHtml() : string
    {
        $contentParts = $this->splitContent();

        return $this->addLazyLoading($this->addImageSizes($this->addFigures($this->addVideos($this->mdParser->text(end($contentParts))))));
    }

    // A link to a video file or to YouTube, alone in its paragraph, becomes an embedded video (see Video\Videos)
    protected function addVideos(string $html) : string
    {
        return Videos::embed($html, function (string $url) : ?array {
            $file = null === $this->staticPath ? null : $this->findStaticFile($url);
            $size = null === $file ? false : @getimagesize($file);

            return false === $size || $size[0] < 1 || $size[1] < 1 ? null : [$size[0], $size[1]];
        });
    }

    // Every image after the first loads only when the reader scrolls near it. The first one stays eager, since it is
    // often visible right away. Images with their own loading attribute stay as written
    protected function addLazyLoading(string $html) : string
    {
        $count = 0;

        return preg_replace_callback(
            '~<img\b[^>]*>~i',
            function (array $match) use (&$count) : string {
                $tag = $match[0];
                if (1 === ++$count || preg_match('~\sloading\s*=~i', $tag)) {
                    return $tag;
                }

                $attributes = ' loading="lazy"' . (preg_match('~\sdecoding\s*=~i', $tag) ? '' : ' decoding="async"');

                return preg_replace('~\s*/?>$~', $attributes . '$0', $tag, 1);
            },
            $html
        );
    }

    // Images from the static folder get width and height, so browsers reserve their space and the text doesn't jump
    // while they load, and smaller copies to choose from if the theme wants them. External images, images that already
    // have a size and files PHP can't measure stay as written
    protected function addImageSizes(string $html) : string
    {
        if (null === $this->staticPath) {
            return $html;
        }

        return preg_replace_callback(
            '~<img\b[^>]*>~i',
            function (array $match) : string {
                $tag = $match[0];
                if (preg_match('~\s(?:width|height)\s*=~i', $tag) || !preg_match('~\ssrc\s*=\s*"([^"]*)"~i', $tag, $src)) {
                    return $tag;
                }

                $url = html_entity_decode($src[1], ENT_QUOTES | ENT_HTML5);
                $file = $this->findStaticFile($url);
                $size = null === $file ? false : @getimagesize($file);
                if (false === $size || $size[0] < 1 || $size[1] < 1) {
                    return $tag;
                }

                $attributes = sprintf(' width="%d" height="%d"', $size[0], $size[1]);
                if (!preg_match('~\ssrcset\s*=~i', $tag)) {
                    foreach ($this->responsiveImages?->getAttributes($url, $file) ?? [] as $name => $value) {
                        $attributes .= sprintf(' %s="%s"', $name, htmlspecialchars($value));
                    }
                }

                return preg_replace_callback('~\s*/?>$~', fn(array $end) => $attributes . $end[0], $tag, 1);
            },
            $html
        );
    }

    // Accepts URLs below baseUrl, paths below its path (/blog/media/x.jpg) and relative paths (media/x.jpg)
    protected function findStaticFile(string $src) : ?string
    {
        $path = preg_replace('~[?#].*$~s', '', $src);
        $baseUrl = rtrim((string) $this->baseUrl, '/') . '/';
        $basePath = rtrim((string) parse_url($baseUrl, PHP_URL_PATH), '/') . '/';

        if (preg_match('~^https?://~i', $baseUrl) && 0 === stripos($path, $baseUrl)) {
            $path = substr($path, strlen($baseUrl));
        } elseif (str_starts_with($path, '/') && !str_starts_with($path, '//') && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        } elseif (preg_match('~^(?:[a-z][a-z0-9+.-]*:|/)~i', $path)) {
            return null;
        }

        $static = realpath($this->staticPath);
        $file = realpath($static . '/' . rawurldecode($path));
        if (false === $static || false === $file || !is_file($file) || !str_starts_with($file, $static . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $file;
    }

    // An image alone in its paragraph with an italic line right below it becomes a figure with a caption:
    // ![Alt text](image.jpg)
    // *Caption*
    // Linked images work too; anything else in the paragraph leaves it unchanged
    protected function addFigures(string $html) : string
    {
        return preg_replace(
            '~<p>((?:<a [^>]*>)?<img [^>]*>(?:</a>)?)\s*(?:<br\s*/?>)?\s*<em>((?:(?!</?em>).)+)</em></p>~s',
            '<figure>$1<figcaption>$2</figcaption></figure>',
            $html
        );
    }

    protected function getMetaValue(string $value) : mixed
    {
        $metaContent = $this->parseMetaContent();

        return $metaContent[$value] ?? null;
    }

    protected function parseMetaContent() : array
    {
        $metaContent = $this->getRawMetaContent();

        if (null === $metaContent) {
            return [];
        }

        try {
            return Yaml::parse($metaContent) ?? [];
        } catch (ParseException $e) {
            // Usually a colon in an unquoted value, e.g. "title: Ticketing: what changed"
            $hint = str_contains($e->getMessage(), 'colon')
                ? sprintf(' Put values containing a colon in quotes, e.g. %s', $this->quoteValue((string) $e->getSnippet()))
                : '';

            throw new \RuntimeException(sprintf(
                'Post %s: its header is not valid YAML (%s at line %d of the header).%s',
                $this->file->getRelativePathname(),
                rtrim(preg_replace('~ at line \d+.*$~s', '', $e->getMessage()), '.'),
                $e->getParsedLine(),
                $hint
            ), 0, $e);
        }
    }

    // title: Ticketing: what changed -> title: "Ticketing: what changed"
    protected function quoteValue(string $line) : string
    {
        if (!preg_match('~^(\s*[^:\s][^:]*):\s*(.+)$~', $line, $matches)) {
            return 'title: "Ticketing: what changed"';
        }

        return sprintf('%s: "%s"', $matches[1], str_replace('"', '\\"', trim($matches[2])));
    }

    protected function getRawMetaContent() : ?string
    {
        $contentParts = $this->splitContent();

        if (count($contentParts) > 1) {
            return $contentParts[0];
        }

        return null;
    }

    /**
     * Splits a post into header and body. The header is either front matter
     * between two lines of `---` at the very start of the file, or everything
     * before the first `+++` (the original format).
     */
    protected function splitContent() : array
    {
        $rawContent = $this->getRawContent();

        if (preg_match('/\A(?:\xEF\xBB\xBF)?---[ \t]*\R(.*?)^---[ \t]*(?:\R|\z)(.*)\z/sm', $rawContent, $matches)) {
            return [$matches[1], $matches[2]];
        }

        return explode('+++', $rawContent, 2);
    }

    protected function getRawContent() : string
    {
        return $this->rawContent ??= file_get_contents($this->file->getRealPath());
    }
}
