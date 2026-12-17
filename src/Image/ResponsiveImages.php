<?php

namespace Sprainocchio\Image;

// Writes smaller copies of large JPEGs into the public folder and offers them with srcset, so phones don't download
// more than they show. src keeps pointing to the original, for feeds, lightboxes and old browsers
class ResponsiveImages
{
    protected const QUALITY = 82;

    /** @var int[] */
    protected array $widths;

    protected string $sizes;

    /** @var array<string, int[]> widths of the copies by original, as the same image is asked for several times */
    protected array $copies = [];

    // $config is responsive_images from the theme's config.yml
    public function __construct(
        protected string $staticPath,
        protected string $publicPath,
        array $config = []
    ) {
        $this->widths = array_map(intval(...), $config['widths'] ?? [800, 1200, 1600]);
        sort($this->widths);
        if (!$this->widths || $this->widths[0] < 1) {
            throw new \RuntimeException('responsive_images: widths must be a list of widths in pixels, e.g. [800, 1200]');
        }

        $this->sizes = $config['sizes'] ?? '100vw';
    }

    /**
     * @param string $src  the image's address as written in the post
     * @param string $file the image in the static folder
     * @return array{srcset: string, sizes: string}|null null when the original is all there is
     */
    public function getAttributes(string $src, string $file) : ?array
    {
        // Whitespace separates the candidates in srcset. The copies lie next to the real file, so an address that
        // reaches it another way (a symlink, ../) can't name them
        $path = rawurldecode(preg_replace('~[?#].*$~s', '', $src));
        if (preg_match('~\s~', $src) || !str_ends_with('/' . $path, '/' . $this->getRelativePath($file))) {
            return null;
        }

        $widths = $this->copies[$file] ??= $this->createCopies($file);
        if (!$widths) {
            return null;
        }

        $candidates = array_map(fn(int $width) => $this->addWidthToUrl($src, $width) . ' ' . $width . 'w', $widths);
        $candidates[] = $src . ' ' . getimagesize($file)[0] . 'w';

        return ['srcset' => implode(', ', $candidates), 'sizes' => $this->sizes];
    }

    /**
     * @return int[] widths of the copies that exist now
     */
    protected function createCopies(string $file) : array
    {
        $size = @getimagesize($file, $info);
        // Three channels: CMYK and greyscale photos would come out with the wrong colour profile
        if (false === $size || IMAGETYPE_JPEG !== $size[2] || 3 !== ($size['channels'] ?? 3) || $size[0] <= $this->widths[0]) {
            return [];
        }

        // GD knows neither rotation nor colour profiles: rotated photos stay as they are, the profile is copied over.
        // Only the first part of a profile is readable here, so photos with a longer one stay as they are too
        $profile = str_starts_with($info['APP2'] ?? '', "ICC_PROFILE\0") ? $info['APP2'] : null;
        if ($this->isRotated($info['APP1'] ?? '') || (null !== $profile && "\x01" !== ($profile[13] ?? ''))) {
            return [];
        }

        if (!function_exists('imagecreatefromjpeg') || !$this->fitsIntoMemory($size[0], $size[1])) {
            return [];
        }

        $relativePath = $this->getRelativePath($file);
        $original = null;
        $widths = [];

        foreach ($this->widths as $width) {
            $copyPath = $this->addWidth($relativePath, $width);
            // A file of the blog's own with that name wins
            if ($width >= $size[0] || file_exists($this->staticPath . '/' . $copyPath)) {
                continue;
            }

            $copy = $this->publicPath . '/' . $copyPath;
            if (!is_file($copy) || filemtime($copy) < filemtime($file)) {
                $original ??= @imagecreatefromjpeg($file);
                if (false === $original) {
                    return [];
                }
                $this->saveCopy($original, $width, $copy, $profile);
            }

            // Strongly compressed originals can be smaller than their copy
            if (filesize($copy) < filesize($file)) {
                $widths[] = $width;
            } else {
                unlink($copy);
            }
        }

        return $widths;
    }

    protected function saveCopy(\GdImage $original, int $width, string $target, ?string $profile) : void
    {
        $height = max(1, (int) round(imagesy($original) * $width / imagesx($original)));
        $copy = imagecreatetruecolor($width, $height);
        imagecopyresampled($copy, $original, 0, 0, 0, 0, $width, $height, imagesx($original), imagesy($original));
        imageinterlace($copy, true);

        ob_start();
        imagejpeg($copy, null, self::QUALITY);
        $jpeg = ob_get_clean();

        if (null !== $profile) {
            // GD starts with the JFIF segment (marker FFE0 and its length); the profile follows it as APP2
            $position = str_starts_with(substr($jpeg, 2), "\xFF\xE0") ? 4 + unpack('n', $jpeg, 4)[1] : 2;
            $jpeg = substr_replace($jpeg, "\xFF\xE2" . pack('n', strlen($profile) + 2) . $profile, $position, 0);
        }

        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0777, true);
        }
        file_put_contents($target, $jpeg);
    }

    protected function getRelativePath(string $file) : string
    {
        return str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen(realpath($this->staticPath)) + 1));
    }

    // media/photo.jpg → media/photo-800w.jpg
    protected function addWidth(string $path, int $width) : string
    {
        return preg_replace('~(\.[^./]+)?$~D', '-' . $width . 'w$1', $path, 1);
    }

    // The same for an address, which may end with ?… or #…
    protected function addWidthToUrl(string $url, int $width) : string
    {
        $length = strcspn($url, '?#');

        return $this->addWidth(substr($url, 0, $length), $width) . substr($url, $length);
    }

    // Reads the orientation from the Exif data: 1 is upright, 2 to 8 are turned or mirrored
    protected function isRotated(string $exif) : bool
    {
        if (!str_starts_with($exif, "Exif\0\0") || strlen($exif) < 16) {
            return false;
        }

        $tiff = substr($exif, 6);
        [$short, $long] = str_starts_with($tiff, 'II') ? ['v', 'V'] : ['n', 'N'];
        $directory = unpack($long, $tiff, 4)[1];
        if ($directory + 2 > strlen($tiff)) {
            return false;
        }

        $entries = unpack($short, $tiff, $directory)[1];
        for ($i = 0; $i < $entries; $i++) {
            $entry = $directory + 2 + $i * 12;
            if ($entry + 12 > strlen($tiff)) {
                return false;
            }
            if (0x0112 === unpack($short, $tiff, $entry)[1]) {
                return unpack($short, $tiff, $entry + 8)[1] > 1;
            }
        }

        return false;
    }

    // Running out of memory would end the build, so huge photos keep only their original. GD needs about 5 bytes
    // per pixel for the photo, and less than that again for the copy
    protected function fitsIntoMemory(int $width, int $height) : bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || memory_get_usage() + $width * $height * 10 < $limit;
    }
}
