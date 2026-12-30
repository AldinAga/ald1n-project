<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\IgSlides\IgSlideCache;
use App\Services\IgSlides\IgSlideRenderer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Warms the IG slide cache (storage/app/ig-slides) and prints how long each
 * slide took to draw, which is the figure to compare with the 2 second target
 * on the host. --clean deletes cached files that no longer match a product's
 * current fingerprint (and directories of products that are no longer eligible).
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlidesCommand extends Command
{
    protected $signature = 'ig:slides
        {sku? : SKU of one product}
        {--all : Every active product that has stock}
        {--force : Draw again even when the slide is cached (to measure)}
        {--clean : Delete outdated cached slides instead of drawing}';

    protected $description = 'Warm the Instagram slide cache and print the drawing time per slide (ms).';

    public function handle(IgSlideRenderer $renderer, IgSlideCache $cache): int
    {
        $sku = $this->argument('sku');
        if (($sku === null) === !$this->option('all')) { // neither or both
            $this->error('Give either a SKU or --all.');

            return self::FAILURE;
        }

        if ($sku !== null) {
            $product = Product::query()->where('sku', (string) $sku)->first();
            if (!$product instanceof Product) {
                $this->error('Unknown SKU.');

                return self::FAILURE;
            }
            $products = [$product];
        } else {
            $products = Product::query()->where('status', 'active')->whereNull('deleted_at')->where('stock_quantity', '>', 0)->orderBy('id')->cursor();
        }

        $clean = (bool) $this->option('clean');
        if ($clean) {
            try {
                $cache->assertCleanable();
            } catch (\RuntimeException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
        }
        $stats = ['products' => 0, 'slides' => 0, 'failed' => 0, 'removed' => 0, 'times' => []];
        $keepDirs = [];
        foreach ($products as $product) {
            try { // one broken product must not stop the rest
                // Web requests only read renditions, so the missing ones are made here, before drawing.
                foreach ($clean ? [] : $renderer->createMissingCopies($product) as $imageId => $why) {
                    Log::warning('IG slide: display copy not made.', ['sku' => (string) $product->sku, 'image' => $imageId, 'error' => $why]);
                    $this->warn($product->sku.': photo #'.$imageId.' has no display copy: '.$why);
                }
                $reason = $renderer->ineligibleReason($product);
                if ($reason !== null) {
                    $detail = $reason === 'no_usable_photo' && $renderer->photoRejections($product) !== []
                        ? ' ('.implode(', ', array_map(static fn (int $id, string $why): string => '#'.$id.' '.$why, array_keys($renderer->photoRejections($product)), $renderer->photoRejections($product))).')'
                        : '';
                    $this->line(($product->sku).': not eligible, reason '.$reason.$detail);
                    if ($sku !== null) { // an explicitly named product must be drawable
                        return self::FAILURE;
                    }
                    continue;
                }
                $stats['products']++;
                $count = $renderer->slideCount($product);
                $fingerprint = $renderer->fingerprint($product);
                $keepDirs[] = $cache->dirName((string) $product->sku);
                if ($clean) {
                    $stats['removed'] += $cache->prune($product, $count, $fingerprint);
                    continue;
                }
                $this->line($product->sku.': '.$count.' slides');
                for ($n = 1; $n <= $count; $n++) {
                    // An out-of-memory draw kills the process and cannot be caught: under --all an
                    // attempt that left no file is skipped for an hour, so the next run gets past it.
                    if ($sku === null && !$this->option('force') && !is_file($cache->file($product, $n, $fingerprint))
                        && !Cache::add($cache->lockKey($product, $n, $fingerprint).':try', 1, 3600)) {
                        continue;
                    }
                    try {
                        $r = $cache->warm($product, $n, $fingerprint, (bool) $this->option('force'));
                    } catch (Throwable $e) {
                        $stats['failed']++;
                        $this->warn('  '.$n.': FAILED '.$e->getMessage());
                        continue;
                    }
                    $stats['slides']++;
                    if (!$r['cached']) {
                        $stats['times'][] = $r['ms'];
                    }
                    $this->line(sprintf('  %d: %s, %d KB, driver %s', $n, $r['cached'] ? 'cached' : round($r['ms']).' ms', intdiv($r['bytes'], 1024), $r['cached'] ? 'cache' : ($r['driver'] ?? '-')));
                }
            } catch (Throwable $e) {
                $stats['failed']++;
                $this->warn($product->sku.': FAILED '.$e->getMessage());
            }
        }

        if ($clean && $this->option('all')) {
            $stats['removed'] += $cache->pruneUnknown($keepDirs);
        }
        if ($clean) {
            $this->line('IG_SLIDES_PRODUCTS='.$stats['products'].' IG_SLIDES_REMOVED='.$stats['removed']);

            return self::SUCCESS;
        }
        $t = $stats['times'];
        $this->line('IG_SLIDES_PRODUCTS='.$stats['products'].' IG_SLIDES_SLIDES='.$stats['slides'].' IG_SLIDES_FAILED='.$stats['failed']
            .($t === [] ? '' : sprintf(' IG_SLIDES_DRAWN=%d AVG_MS=%d MAX_MS=%d', count($t), array_sum($t) / count($t), max($t))));

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
