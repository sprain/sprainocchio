<?php

namespace Sprainocchio\Tests\Image;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Sprainocchio\Image\ResponsiveImages;
use Sprainocchio\Post\PostCreator;
use Symfony\Component\Finder\SplFileInfo;

#[RequiresPhpExtension('gd')]
class ResponsiveImagesTest extends TestCase
{
    protected string $dir;

    protected function setUp() : void
    {
        $this->dir = sys_get_temp_dir() . '/sprainocchio-images-' . uniqid();
        mkdir($this->dir . '/static/media', 0777, true);
        mkdir($this->dir . '/public');
    }

    protected function tearDown() : void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->dir);
    }

    public function testWritesSmallerCopies() : void
    {
        $file = $this->createPhoto('photo.jpg', 500, 250);

        $attributes = $this->getAttributes('https://example.com/media/photo.jpg?v=1.2', $file);

        $this->assertSame([
            'srcset' => 'https://example.com/media/photo-100w.jpg?v=1.2 100w, https://example.com/media/photo-200w.jpg?v=1.2 200w, https://example.com/media/photo.jpg?v=1.2 500w',
            'sizes' => '50vw',
        ], $attributes);
        $this->assertSame([100, 50], array_slice(getimagesize($this->dir . '/public/media/photo-100w.jpg'), 0, 2));
        $this->assertSame([200, 100], array_slice(getimagesize($this->dir . '/public/media/photo-200w.jpg'), 0, 2));
        $this->assertFileDoesNotExist($this->dir . '/public/media/photo-900w.jpg', 'Never enlarges');
    }

    public function testKeepsSpecialCharactersInAddresses() : void
    {
        $file = $this->createPhoto('a #1.jpg', 500, 250);

        $this->assertStringStartsWith('media/a%20%231-100w.jpg 100w,', $this->getAttributes('media/a%20%231.jpg', $file)['srcset']);
        $this->assertFileExists($this->dir . '/public/media/a #1-100w.jpg');
        $this->assertNull($this->getAttributes('media/a #1.jpg', $file), 'srcset has no place for spaces');
    }

    public function testKeepsColourProfile() : void
    {
        $profile = "ICC_PROFILE\0\x01\x01" . str_repeat('p', 300);
        $file = $this->createPhoto('photo.jpg', 500, 250, "\xFF\xE2" . pack('n', strlen($profile) + 2) . $profile);

        $this->assertNotNull($this->getAttributes('media/photo.jpg', $file));

        $copy = $this->dir . '/public/media/photo-200w.jpg';
        getimagesize($copy, $info);
        $this->assertSame($profile, $info['APP2']);
        $this->assertNotFalse(imagecreatefromjpeg($copy));
    }

    public function testLeavesSomeImagesAlone() : void
    {
        $small = $this->createPhoto('small.jpg', 90, 90);
        $this->assertNull($this->getAttributes('media/small.jpg', $small));

        $exif = "Exif\0\0MM\0*" . pack('N', 8) . pack('n', 1) . pack('nnNnn', 0x0112, 3, 1, 6, 0) . pack('N', 0);
        $rotated = $this->createPhoto('rotated.jpg', 500, 250, "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif);
        $this->assertNull($this->getAttributes('media/rotated.jpg', $rotated));

        $png = $this->dir . '/static/media/image.png';
        imagepng(imagecreatetruecolor(500, 250), $png);
        $this->assertNull($this->getAttributes('media/image.png', realpath($png)));

        $photo = $this->createPhoto('photo.jpg', 500, 250);
        $this->assertNull($this->getAttributes('media/link-to-photo.jpg', $photo), 'The copies have the name of the real file');

        $this->assertDirectoryDoesNotExist($this->dir . '/public/media');
    }

    public function testKeepsFilesOfTheBlog() : void
    {
        $file = $this->createPhoto('photo.jpg', 500, 250);
        $this->createPhoto('photo-100w.jpg', 60, 60);

        $this->assertSame('media/photo-200w.jpg 200w, media/photo.jpg 500w', $this->getAttributes('media/photo.jpg', $file)['srcset']);
    }

    public function testRenewsCopiesOfChangedPhotos() : void
    {
        $file = $this->createPhoto('photo.jpg', 500, 250);
        $this->getAttributes('media/photo.jpg', $file);
        $this->createPhoto('photo.jpg', 500, 500);
        touch($file, time() + 10);
        clearstatcache();

        $this->getAttributes('media/photo.jpg', $file);

        $this->assertSame(100, getimagesize($this->dir . '/public/media/photo-100w.jpg')[1]);
    }

    public function testPostsOfferTheCopies() : void
    {
        $this->createPhoto('photo.jpg', 500, 250);
        file_put_contents($this->dir . '/post.md', <<<MD
            date: 2026-12-17
            +++
            ![Photo](media/photo.jpg)

            <img src="media/photo.jpg" alt="Own" srcset="other.jpg 2x">
            MD);

        $post = (new PostCreator(new \Parsedown(), $this->dir . '/static', null, $this->createResponsiveImages()))
            ->fromFile(new SplFileInfo($this->dir . '/post.md', '', 'post.md'));

        $this->assertStringContainsString(
            '<img src="media/photo.jpg" alt="Photo" width="500" height="250"'
                . ' srcset="media/photo-100w.jpg 100w, media/photo-200w.jpg 200w, media/photo.jpg 500w" sizes="50vw" />',
            $post->getContent()
        );
        $this->assertStringContainsString('alt="Own" srcset="other.jpg 2x" width="500" height="250" loading', $post->getContent());
        $this->assertSame('media/photo.jpg', $post->getImage());
    }

    protected function getAttributes(string $src, string $file) : ?array
    {
        return $this->createResponsiveImages()->getAttributes($src, $file);
    }

    protected function createResponsiveImages() : ResponsiveImages
    {
        return new ResponsiveImages(
            $this->dir . '/static',
            $this->dir . '/public/',
            ['widths' => [200, 100, 900], 'sizes' => '50vw']
        );
    }

    // A photo with some detail, so smaller copies are smaller files; $segment is inserted at the start of the JPEG
    protected function createPhoto(string $name, int $width, int $height, string $segment = '') : string
    {
        $image = imagecreatetruecolor($width, $height);
        mt_srand(1);
        for ($i = 0; $i < 300; $i++) {
            imagefilledellipse($image, mt_rand(0, $width), mt_rand(0, $height), 40, 40, mt_rand(0, 0xFFFFFF));
        }
        $path = $this->dir . '/static/media/' . $name;
        imagejpeg($image, $path, 95);
        if ('' !== $segment) {
            file_put_contents($path, substr_replace(file_get_contents($path), $segment, 2, 0));
        }

        return realpath($path);
    }
}
