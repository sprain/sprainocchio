<?php

namespace Sprainocchio\Video;

// Recognises links to a YouTube video: youtube.com/watch?v=…, youtu.be/…, /shorts/…, /embed/…, /live/…
class YouTube
{
    /**
     * @return ?array{id: string, start: ?int, portrait: bool}
     */
    public static function parse(string $url) : ?array
    {
        $parts = parse_url($url);
        if (false === $parts || !isset($parts['host']) || !preg_match('~^https?$~i', $parts['scheme'] ?? '')) {
            return null;
        }

        $host = strtolower(preg_replace('~^(?:www|m)\.~i', '', $parts['host']));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $id = null;
        $portrait = false;
        if ('youtu.be' === $host && preg_match('~^/([A-Za-z0-9_-]{11})/?$~', $path, $match)) {
            $id = $match[1];
        } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            if ('/watch' === rtrim($path, '/') && is_string($query['v'] ?? null)) {
                $id = $query['v'];
            } elseif (preg_match('~^/(shorts|embed|live)/([A-Za-z0-9_-]{11})/?$~', $path, $match)) {
                $id = $match[2];
                $portrait = 'shorts' === $match[1];
            }
        }

        if (null === $id || !preg_match('~^[A-Za-z0-9_-]{11}$~', $id)) {
            return null;
        }

        return [
            'id' => $id,
            'start' => self::seconds($query['t'] ?? $query['start'] ?? null),
            'portrait' => $portrait,
        ];
    }

    // t=90, t=90s or t=1m30s
    protected static function seconds(mixed $time) : ?int
    {
        if (!is_string($time) || !preg_match('~^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$~', $time, $match) || '' === $time) {
            return null;
        }

        $seconds = (int) ($match[1] ?? 0) * 3600 + (int) ($match[2] ?? 0) * 60 + (int) ($match[3] ?? 0);

        return $seconds > 0 ? $seconds : null;
    }
}
