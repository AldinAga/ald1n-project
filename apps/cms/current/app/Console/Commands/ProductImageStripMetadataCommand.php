<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProductImage;
use App\Services\ProductImageDerivativeService;
use App\Services\ProductImageMetadataService;
use Illuminate\Console\Command;
use Throwable;

final class ProductImageStripMetadataCommand extends Command
{
    protected $signature = 'app:product-image-strip-metadata
        {--apply : Rewrite the originals without metadata (default is a dry run)}
        {--chunk=50 : Number of ProductImage rows processed per chunk}';

    protected $description = 'Remove EXIF/XMP/IPTC metadata from stored product originals (dry run unless --apply). Safe to repeat.';

    public function handle(ProductImageDerivativeService $derivatives, ProductImageMetadataService $metadata): int
    {
        $apply = (bool) $this->option('apply');
        $chunk = max(1, min(500, (int) $this->option('chunk')));
        $stats = ['total' => 0, 'pending' => 0, 'stripped' => 0, 'clean' => 0, 'skipped' => 0, 'failed' => 0];

        ProductImage::query()->orderBy('id')->chunkById($chunk, function ($images) use ($derivatives, $metadata, $apply, &$stats): void {
            foreach ($images as $image) {
                $stats['total']++;
                if ($image->storage_disk !== 'public') {
                    $stats['skipped']++; // legacy originals are read-only
                    continue;
                }
                try {
                    $path = $derivatives->sourceAbsolutePath($image);
                    if (!$metadata->sanitize($path, $apply)) {
                        $stats['clean']++;
                        continue;
                    }
                    if ($apply) {
                        $stats['stripped']++;
                        // The hash doubles as the media cache version, so new bytes get a new URL/ETag.
                        $image->forceFill([
                            'file_size' => (int) filesize($path),
                            'file_hash' => hash_file('sha256', $path) ?: null,
                        ])->save();
                    } else {
                        $stats['pending']++;
                        $this->line('IMAGE_ID='.(int) $image->id.' HAS_METADATA');
                    }
                } catch (Throwable $exception) {
                    $stats['failed']++;
                    $this->warn('IMAGE_ID='.(int) $image->id.' ERROR='.$exception->getMessage());
                }
            }
        });

        $this->line('PRODUCT_IMAGE_STRIP_MODE='.($apply ? 'APPLY' : 'DRY_RUN'));
        $this->line('PRODUCT_IMAGE_STRIP_TOTAL='.$stats['total']);
        $this->line('PRODUCT_IMAGE_STRIP_PENDING='.$stats['pending']);
        $this->line('PRODUCT_IMAGE_STRIP_STRIPPED='.$stats['stripped']);
        $this->line('PRODUCT_IMAGE_STRIP_CLEAN='.$stats['clean']);
        $this->line('PRODUCT_IMAGE_STRIP_SKIPPED_LEGACY='.$stats['skipped']);
        $this->line('PRODUCT_IMAGE_STRIP_FAILED='.$stats['failed']);

        return $stats['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
