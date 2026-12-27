<?php

namespace Sprainocchio\Video;

/**
 * Turns a link to a video, alone in its paragraph, into an embedded video:
 *
 *     [Description](media/dive.mp4)
 *     *Optional caption*
 *
 * Own files (mp4, m4v, webm, mov) become a <video>; YouTube links become a preview that loads the player
 * from youtube-nocookie.com only after a click (the theme's script does that). A linked image gives the
 * preview: [![Description](media/dive.jpg)](media/dive.mp4).
 */
class Videos
{
    public const array FILE_TYPES = [
        'mp4' => 'video/mp4',
        'm4v' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => null, // browsers play many .mov files, but not all of them as video/quicktime
    ];

    /**
     * @param ?\Closure $size returns [width, height] of a local image URL, or null
     */
    public static function embed(string $html, ?\Closure $size = null) : string
    {
        return preg_replace_callback(
            '~<p><a href="([^"]*)"(?: title="[^"]*")?>((?:(?!</?a[\s>]).)*)</a>(?:\s*(?:<br\s*/?>)?\s*<em>((?:(?!</?em>).)+)</em>)?</p>~s',
            function (array $match) use ($size) : string {
                $url = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5);
                $inner = $match[2];
                $caption = $match[3] ?? '';

                $poster = null;
                $description = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5));
                if (preg_match('~^\s*<img\b[^>]*>\s*$~i', $inner)) {
                    $poster = self::attribute($inner, 'src');
                    $description = trim((string) self::attribute($inner, 'alt'));
                } elseif (str_contains($inner, '<img')) {
                    return $match[0];
                }

                $youTube = YouTube::parse($url);
                if (null !== $youTube) {
                    return self::youTube($url, $youTube, $description, $inner, $poster, $caption);
                }

                $extension = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                if (!array_key_exists($extension, self::FILE_TYPES)) {
                    return $match[0];
                }

                return self::file($url, self::FILE_TYPES[$extension], $description, $poster, $caption, $size);
            },
            $html
        );
    }

    // For feed readers, which drop <video> and scripts: a plain link to the video and its caption
    public static function toLinks(string $html) : string
    {
        return preg_replace_callback(
            '~<figure class="video[^"]*">.*?</figure>~s',
            function (array $match) : string {
                if (!preg_match('~<a class="video-(?:link|fallback)" href="([^"]*)"[^>]*>(.*?)</a>~s', $match[0], $link)) {
                    return $match[0];
                }

                $title = trim(strip_tags($link[2]));
                $html = sprintf('<p><a href="%s">Video: %s</a></p>', $link[1], '' === $title ? $link[1] : $title);
                if (preg_match('~<figcaption>(.*?)</figcaption>~s', $match[0], $caption)) {
                    $html .= '<p><em>' . $caption[1] . '</em></p>';
                }

                return $html;
            },
            $html
        );
    }

    protected static function file(string $url, ?string $type, string $description, ?string $poster, string $caption, ?\Closure $size) : string
    {
        $attributes = ' controls playsinline preload="metadata"';
        if ('' !== $description) {
            $attributes .= sprintf(' aria-label="%s"', self::escape($description));
        }
        if (null !== $poster) {
            $attributes .= sprintf(' poster="%s"', self::escape($poster));
            // The poster's size reserves the video's space, so the text doesn't jump while it loads
            $dimensions = null === $size ? null : $size($poster);
            if (null !== $dimensions) {
                $attributes .= sprintf(' width="%d" height="%d"', $dimensions[0], $dimensions[1]);
            }
        }

        $src = self::escape($url);
        $label = self::escape('' === $description ? basename((string) parse_url($url, PHP_URL_PATH)) : $description);

        return '<figure class="video">'
            . sprintf('<video%s><source src="%s"%s>', $attributes, $src, null === $type ? '' : sprintf(' type="%s"', $type))
            . sprintf('<a href="%s">%s</a></video>', $src, $label)
            . sprintf('<a class="video-fallback" href="%s">%s</a>', $src, $label)
            . ('' === $caption ? '' : '<figcaption>' . $caption . '</figcaption>')
            . '</figure>';
    }

    /**
     * @param array{id: string, start: ?int, portrait: bool} $video
     */
    protected static function youTube(string $url, array $video, string $description, string $inner, ?string $poster, string $caption) : string
    {
        $title = '' === $description ? 'YouTube' : $description;
        $image = '';
        if (null !== $poster) {
            // The title follows as text, so the image itself needs no alternative text
            $image = preg_replace('~\salt="[^"]*"~i', ' alt=""', $inner, 1);
        }

        return sprintf('<figure class="video video-youtube%s">', $video['portrait'] ? ' video-portrait' : '')
            . sprintf(
                '<a class="video-link" href="%s" data-youtube="%s"%s>%s<span class="video-title">%s</span></a>',
                self::escape($url),
                $video['id'],
                null === $video['start'] ? '' : sprintf(' data-start="%d"', $video['start']),
                $image,
                self::escape($title)
            )
            . ('' === $caption ? '' : '<figcaption>' . $caption . '</figcaption>')
            . '</figure>';
    }

    protected static function attribute(string $tag, string $name) : ?string
    {
        if (!preg_match('~\s' . $name . '\s*=\s*"([^"]*)"~i', $tag, $match)) {
            return null;
        }

        return html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5);
    }

    protected static function escape(string $text) : string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5);
    }
}
