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
        {--backup-dir= : Where --apply copies each untouched original first (default: storage/app/private/backups/product-images-premetadata/<date>)}
        {--chunk=50 : Number of ProductImage rows processed per chunk}';

    protected $description = 'Remove EXIF/XMP/IPTC/text metadata from stored product originals without re-encoding; colour profiles stay and a non-normal orientation is kept as a minimal EXIF tag. Dry run unless --apply; --apply first copies each original to the backup directory. Safe to repeat.';

    public function handle(ProductImageDerivativeService $derivatives, ProductImageMetadataService $metadata): int
    {
        $apply = (bool) $this->option('apply');
        $chunk = max(1, min(500, (int) $this->option('chunk')));
        $backupDir = rtrim((string) ($this->option('backup-dir') ?: storage_path('app/private/backups/product-images-premetadata/'.date('Y-m-d'))), '/\\');
        $stats = ['total' => 0, 'pending' => 0, 'stripped' => 0, 'clean' => 0, 'skipped' => 0, 'unavailable' => 0, 'failed' => 0];

        ProductImage::query()->orderBy('id')->chunkById($chunk, function ($images) use ($derivatives, $metadata, $apply, $backupDir, &$stats): void {
            foreach ($images as $image) {
                $stats['total']++;
                if ($image->storage_disk !== 'public') {
                    $stats['skipped']++; // legacy originals are read-only
                    continue;
                }
                // A missing, unreadable or over-limit original is reported and skipped; only a failed write is an error.
                try {
                    $path = $derivatives->sourceAbsolutePath($image);
                    ProductImageMetadataService::assertDimensions($path);
                } catch (Throwable $exception) {
                    $stats['unavailable']++;
                    $this->warn('IMAGE_ID='.(int) $image->id.' SKIPPED='.$exception->getMessage());
                    continue;
                }
                try {
                    if (!$metadata->sanitize($path, $apply, $backupDir.'/'.ltrim((string) $image->file_path, '/'))) {
                        $stats['clean']++;
                        continue;
                    }
                    if ($apply) {
                        $stats['stripped']++;
                        // file_hash stays as received (duplicate detection); size and mtime drive the ETag.
                        $image->forceFill(['file_size' => (int) filesize($path)])->save();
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
        if ($apply) $this->line('PRODUCT_IMAGE_STRIP_BACKUP_DIR='.$backupDir);
        $this->line('PRODUCT_IMAGE_STRIP_TOTAL='.$stats['total']);
        $this->line('PRODUCT_IMAGE_STRIP_PENDING='.$stats['pending']);
        $this->line('PRODUCT_IMAGE_STRIP_STRIPPED='.$stats['stripped']);
        $this->line('PRODUCT_IMAGE_STRIP_CLEAN='.$stats['clean']);
        $this->line('PRODUCT_IMAGE_STRIP_SKIPPED_LEGACY='.$stats['skipped']);
        $this->line('PRODUCT_IMAGE_STRIP_SKIPPED_UNAVAILABLE='.$stats['unavailable']);
        $this->line('PRODUCT_IMAGE_STRIP_FAILED='.$stats['failed']);

        return $stats['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
