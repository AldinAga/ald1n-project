<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ProductImageMetadataService;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\ImageFixtures;

final class ProductImageMetadataServiceTest extends TestCase
{
    use ImageFixtures;

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function file(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, $bytes);

        return $this->files[] = $path;
    }

    public function test_dimension_cap_rejects_either_side_over_8000_and_accepts_the_limit(): void
    {
        $edge = $this->file($this->plainJpeg(8000, 4));
        self::assertSame(8000, ProductImageMetadataService::assertDimensions($edge)[0]);

        foreach ([[8001, 4], [4, 8001]] as [$w, $h]) {
            try {
                ProductImageMetadataService::assertDimensions($this->file($this->plainJpeg($w, $h)));
                self::fail('Expected RuntimeException for '.$w.'x'.$h);
            } catch (RuntimeException $e) {
                self::assertStringContainsString('prevelika', $e->getMessage());
            }
        }
        $this->expectException(RuntimeException::class);
        ProductImageMetadataService::assertDimensions($this->file('not an image'));
    }

    public function test_jpeg_exif_is_removed_losslessly_and_orientation_is_baked_in(): void
    {
        $service = new ProductImageMetadataService();

        $level = $this->file($this->jpegWithExif(40, 20, 1));
        $original = (string) file_get_contents($level);
        self::assertTrue($service->sanitize($level, false), 'dry run reports metadata');
        self::assertSame($original, file_get_contents($level), 'dry run does not write');
        self::assertTrue($service->sanitize($level));
        $app1Length = (int) unpack('n', substr($original, 4, 2))[1];
        self::assertSame("\xFF\xD8".substr($original, 4 + $app1Length), file_get_contents($level));
        self::assertFalse($service->sanitize($level), 'second pass finds nothing');

        $rotated = $this->file($this->jpegWithExif(40, 20, 6));
        self::assertSame(6, $this->orientationOf((string) file_get_contents($rotated)));
        self::assertTrue($service->sanitize($rotated));
        $bytes = (string) file_get_contents($rotated);
        self::assertStringNotContainsString('SECRETCAM', $bytes);
        self::assertSame(1, $this->orientationOf($bytes));
        self::assertSame([20, 40], array_slice(getimagesizefromstring($bytes), 0, 2));
        self::assertFalse($service->sanitize($rotated));
    }

    public function test_png_text_chunks_and_webp_exif_are_removed_and_files_still_decode(): void
    {
        $service = new ProductImageMetadataService();

        $png = $this->file($this->pngWithTextChunk());
        self::assertTrue($service->sanitize($png));
        self::assertStringNotContainsString('SECRETCAM', (string) file_get_contents($png));
        self::assertNotFalse(@imagecreatefrompng($png));
        self::assertFalse($service->sanitize($png));

        $webp = $this->file($this->webpWithExif());
        self::assertTrue($service->sanitize($webp));
        $bytes = (string) file_get_contents($webp);
        self::assertStringNotContainsString('SECRETCAM', $bytes);
        self::assertStringNotContainsString('EXIF', $bytes);
        self::assertSame(strlen($bytes) - 8, (int) unpack('V', substr($bytes, 4, 4))[1]);
        self::assertNotFalse(@imagecreatefromwebp($webp));
        self::assertFalse($service->sanitize($webp));
    }

    public function test_file_without_metadata_is_left_byte_identical(): void
    {
        $jpeg = $this->file($this->plainJpeg(30, 30));
        $before = (string) file_get_contents($jpeg);
        self::assertFalse((new ProductImageMetadataService())->sanitize($jpeg));
        self::assertSame($before, file_get_contents($jpeg));
    }
}
