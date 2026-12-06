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

    private function read(string $path): string
    {
        return (string) file_get_contents($path);
    }

    /** JPEG header only: getimagesize() reads the size from SOF0 without any pixel data. */
    private function fakeJpegHeader(int $width, int $height): string
    {
        return "\xFF\xD8\xFF\xC0".pack('n', 17)."\x08".pack('nn', $height, $width)."\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01\xFF\xD9";
    }

    public function test_dimension_cap_rejects_either_side_over_8000_and_accepts_the_limit(): void
    {
        self::assertSame(8000, ProductImageMetadataService::assertDimensions($this->file($this->plainJpeg(8000, 4)))[0]);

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

    public function test_memory_guard_refuses_a_decode_that_would_not_fit(): void
    {
        $previous = (string) ini_get('memory_limit');
        try {
            ini_set('memory_limit', (string) (memory_get_usage(true) + 230 * 1048576)); // headroom independent of what earlier tests hold
            $big = ProductImageMetadataService::assertDimensions($this->file($this->fakeJpegHeader(8000, 8000)));
            try {
                ProductImageMetadataService::assertMemoryFor($big);
                self::fail('8000x8000 cannot fit in 256M');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('prevelika', $e->getMessage());
            }
            ProductImageMetadataService::assertMemoryFor(ProductImageMetadataService::assertDimensions($this->file($this->fakeJpegHeader(1600, 1200))));
            ini_set('memory_limit', '-1');
            ProductImageMetadataService::assertMemoryFor($big, 2);
        } finally {
            ini_set('memory_limit', $previous);
        }
        $this->addToAssertionCount(1);
    }

    public function test_jpeg_exif_is_dropped_losslessly_when_orientation_is_normal(): void
    {
        $service = new ProductImageMetadataService();
        $path = $this->file($this->jpegWithExif(40, 20, 1));
        $original = $this->read($path);

        self::assertTrue($service->sanitize($path, false), 'dry run reports metadata');
        self::assertSame($original, $this->read($path), 'dry run does not write');
        self::assertTrue($service->sanitize($path));
        $app1Length = (int) unpack('n', substr($original, 22, 2))[1]; // APP1 follows the 18-byte JFIF APP0 (SOI + APP0 = 20 bytes)
        self::assertSame(substr($original, 0, 20).substr($original, 22 + $app1Length - 0), $this->read($path));
        self::assertStringNotContainsString('SECRETCAM', $this->read($path));
        self::assertFalse($service->sanitize($path), 'second pass finds nothing');
    }

    public function test_orientation_tag_survives_as_a_minimal_block_in_both_byte_orders(): void
    {
        $service = new ProductImageMetadataService();
        foreach ([false, true] as $bigEndian) {
            foreach ([3, 6, 8] as $orientation) {
                $original = $this->jpegWithExif(40, 20, $orientation, $bigEndian);
                $path = $this->file($original);
                self::assertTrue($service->sanitize($path));
                $bytes = $this->read($path);
                self::assertSame($orientation, $this->orientationOf($bytes));
                self::assertStringNotContainsString('SECRETCAM', $bytes);
                self::assertSame($this->scanData($original), $this->scanData($bytes), 'pixels untouched: no re-encode');
                self::assertSame([40, 20], array_slice(getimagesizefromstring($bytes), 0, 2));
                self::assertFalse($service->sanitize($path), 'idempotent');
            }
        }
    }

    public function test_icc_and_adobe_segments_survive_jpeg_stripping(): void
    {
        $original = $this->withColourSegments($this->jpegWithExif(30, 30, 6));
        $path = $this->file($original);
        self::assertTrue((new ProductImageMetadataService())->sanitize($path));
        $bytes = $this->read($path);

        self::assertStringContainsString("ICC_PROFILE\0\x01\x01".str_repeat('P', 40), $bytes);
        self::assertStringContainsString("Adobe\0\x64\x00\x00\x00\x00\x01", $bytes);
        self::assertStringNotContainsString('SECRETCAM', $bytes);
        self::assertSame(6, $this->orientationOf($bytes));
    }

    public function test_png_text_and_exif_are_removed_and_colour_chunks_stay(): void
    {
        $service = new ProductImageMetadataService();

        $path = $this->file($this->pngWithMeta(1));
        self::assertTrue($service->sanitize($path));
        $bytes = $this->read($path);
        self::assertStringNotContainsString('SECRETCAM', $bytes);
        self::assertStringNotContainsString('eXIf', $bytes);
        self::assertStringNotContainsString('tEXt', $bytes);
        self::assertStringContainsString('iCCP', $bytes);
        self::assertFalse($service->sanitize($path));

        $rotated = $this->file($this->pngWithMeta(6));
        self::assertTrue($service->sanitize($rotated));
        $kept = $this->read($rotated);
        self::assertStringContainsString('eXIf', $kept);
        self::assertStringNotContainsString('SECRETCAM', $kept);
        self::assertFalse($service->sanitize($rotated));
    }

    public function test_png_bytes_after_iend_are_copied_not_rejected(): void
    {
        $path = $this->file($this->pngWithMeta(1, 'TRAILER'));
        self::assertTrue((new ProductImageMetadataService())->sanitize($path));
        self::assertStringEndsWith('IEND'.pack('N', crc32('IEND')).'TRAILER', $this->read($path));
    }

    public function test_webp_exif_is_removed_and_iccp_stays(): void
    {
        $service = new ProductImageMetadataService();

        $path = $this->file($this->webpWithMeta(1));
        self::assertTrue($service->sanitize($path));
        $bytes = $this->read($path);
        self::assertStringNotContainsString('SECRETCAM', $bytes);
        self::assertStringNotContainsString('EXIF', $bytes);
        self::assertStringContainsString('ICCPROFILE', $bytes);
        self::assertSame(strlen($bytes) - 8, (int) unpack('V', substr($bytes, 4, 4))[1]);
        self::assertSame(0x20, ord($bytes[20]) & 0x28, 'EXIF flag cleared, ICC flag kept');
        self::assertNotFalse(@imagecreatefromwebp($path));
        self::assertFalse($service->sanitize($path));

        $rotated = $this->file($this->webpWithMeta(6));
        self::assertTrue($service->sanitize($rotated));
        $kept = $this->read($rotated);
        self::assertStringContainsString('EXIF', $kept);
        self::assertStringNotContainsString('SECRETCAM', $kept);
        self::assertSame(0x28, ord($kept[20]) & 0x28);
        self::assertFalse($service->sanitize($rotated));
    }

    public function test_unparsable_structure_leaves_the_file_untouched(): void
    {
        $service = new ProductImageMetadataService();
        $jpeg = $this->jpegWithExif(30, 30, 6);
        $sos = (int) strpos($jpeg, "\xFF\xDA");
        $stray = substr($jpeg, 0, $sos)."\x00\x00".substr($jpeg, $sos); // bytes no segment owns, before the scan

        $path = $this->file($stray);
        self::assertIsArray(@getimagesize($path), 'header readers accept it');
        self::assertFalse($service->sanitize($path));
        self::assertSame($stray, $this->read($path));

        $garbage = $this->file(substr($jpeg, 0, 30));
        try {
            $service->sanitize($garbage);
            self::fail('unreadable image must be refused');
        } catch (RuntimeException) {
            self::assertSame(substr($jpeg, 0, 30), $this->read($garbage));
        }
    }
    public function test_apply_keeps_file_mode_validates_and_writes_a_backup_first(): void
    {
        $path = $this->file($this->jpegWithExif(30, 30, 1));
        chmod($path, 0640);
        $original = $this->read($path);
        $backup = sys_get_temp_dir().'/imgbackup-'.bin2hex(random_bytes(4)).'/nested/photo.jpg';
        $this->files[] = $backup;

        self::assertTrue((new ProductImageMetadataService())->sanitize($path, true, $backup));
        self::assertSame($original, $this->read($backup), 'backup holds the untouched original');
        self::assertStringNotContainsString('SECRETCAM', $this->read($path));
        if (DIRECTORY_SEPARATOR === '/') {
            self::assertSame(0640, fileperms($path) & 0777);
        }
        self::assertSame([], glob($path.'.tmp-*') ?: [], 'no temporary file left behind');
    }

    public function test_file_without_metadata_is_left_byte_identical(): void
    {
        $path = $this->file($this->plainJpeg(30, 30));
        $before = $this->read($path);
        self::assertFalse((new ProductImageMetadataService())->sanitize($path));
        self::assertSame($before, $this->read($path));
    }

    public function test_png_and_webp_keep_the_orientation_value_from_either_byte_order_and_the_icc_bytes(): void
    {
        $service = new ProductImageMetadataService();
        foreach ([false, true] as $bigEndian) {
            foreach ([6, 8] as $orientation) {
                $png = $this->file($this->pngWithMeta($orientation, '', $bigEndian));
                self::assertTrue($service->sanitize($png));
                $bytes = $this->read($png);
                self::assertStringContainsString($this->orientationEntry($orientation), $bytes);
                self::assertStringContainsString($this->pngIccChunk(), $bytes, 'the whole iCCP chunk is byte-identical');
                self::assertStringNotContainsString('SECRETCAM', $bytes);

                $webp = $this->file($this->webpWithMeta($orientation, $bigEndian));
                self::assertTrue($service->sanitize($webp));
                $kept = $this->read($webp);
                self::assertStringContainsString($this->orientationEntry($orientation), $kept);
                self::assertStringContainsString('ICCP'.pack('V', 10).'ICCPROFILE', $kept);
                self::assertStringNotContainsString('SECRETCAM', $kept);
            }
        }
    }

    public function test_webp_without_metadata_but_with_an_inexact_riff_size_is_left_alone(): void
    {
        $bytes = $this->webpWithWrongRiffSize();
        $path = $this->file($bytes);
        self::assertFalse((new ProductImageMetadataService())->sanitize($path, false));
        self::assertFalse((new ProductImageMetadataService())->sanitize($path));
        self::assertSame($bytes, $this->read($path));
    }

    public function test_partial_backup_from_an_interrupted_run_is_replaced_before_the_original_is_touched(): void
    {
        $path = $this->file($this->jpegWithExif(30, 30, 1));
        $original = $this->read($path);
        $backup = sys_get_temp_dir().'/imgbackup-'.bin2hex(random_bytes(4)).'/photo.jpg';
        mkdir(dirname($backup), 0770, true);
        file_put_contents($backup, substr($original, 0, 50)); // truncated leftover
        $this->files[] = $backup;

        self::assertTrue((new ProductImageMetadataService())->sanitize($path, true, $backup));
        self::assertSame($original, $this->read($backup));
        self::assertStringNotContainsString('SECRETCAM', $this->read($path));
        self::assertSame([], glob($backup.'.tmp-*') ?: []);
    }

    public function test_unwritable_backup_location_aborts_and_leaves_the_original_untouched(): void
    {
        $path = $this->file($this->jpegWithExif(30, 30, 1));
        $original = $this->read($path);
        $blocker = $this->file('a file, not a directory');

        try {
            (new ProductImageMetadataService())->sanitize($path, true, $blocker.'/nested/photo.jpg');
            self::fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('Rezervna kopija', $e->getMessage());
        }
        self::assertSame($original, $this->read($path));
        self::assertSame([], glob($path.'.tmp-*') ?: []);
    }

    public function test_memory_guard_counts_the_second_bitmap_of_a_rotating_jpeg(): void
    {
        $previous = (string) ini_get('memory_limit');
        try {
            ini_set('memory_limit', (string) (memory_get_usage(true) + 230 * 1048576)); // headroom independent of what earlier tests hold
            $rotated = $this->file($this->afterSoi($this->fakeJpegHeader(7000, 6000), $this->exifApp1(6)));
            $info = ProductImageMetadataService::assertDimensions($rotated);
            try {
                ProductImageMetadataService::assertMemoryForDecode($rotated, $info);
                self::fail('7000x6000 rotated by orientation 6 does not fit in 256M');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('prevelika', $e->getMessage());
            }
            // The same size without a rotation needs one bitmap only and fits.
            $level = $this->file($this->fakeJpegHeader(7000, 6000));
            ProductImageMetadataService::assertMemoryForDecode($level, ProductImageMetadataService::assertDimensions($level));

            $phone = $this->file($this->afterSoi($this->fakeJpegHeader(4624, 3468), $this->exifApp1(6)));
            ProductImageMetadataService::assertMemoryForDecode($phone, ProductImageMetadataService::assertDimensions($phone));
        } finally {
            ini_set('memory_limit', $previous);
        }
        $this->addToAssertionCount(1);
    }

    private function exifApp1(int $orientation): string
    {
        $app1 = "Exif\0\0".$this->tiffWithGps($orientation);

        return "\xFF\xE1".pack('n', strlen($app1) + 2).$app1;
    }

    private function afterSoi(string $jpeg, string $segment): string
    {
        return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    }
}