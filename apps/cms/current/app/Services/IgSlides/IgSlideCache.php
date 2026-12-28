<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use App\Models\Product;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Disk cache for drawn IG slides: {cache_dir}/{dir}/{n}-{fingerprint}.jpg.
 * The directory name comes from a SKU that was already found in the database
 * and is used as-is only when it is a plain [A-Za-z0-9._-] token; otherwise a
 * hash of it is used. Writes are atomic (temp file, then rename) and happen
 * under a per-(product, slide, fingerprint) lock; a request that cannot get
 * the lock in time draws the slide itself and does not touch the cache.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlideCache
{
    public function __construct(private readonly IgSlideRenderer $renderer) {}

    public function dirName(string $sku): string
    {
        return preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,99}\z/D', $sku) === 1 ? $sku : 'h-'.sha1($sku);
    }

    public function file(Product $product, int $n, string $fingerprint): string
    {
        return $this->root().DIRECTORY_SEPARATOR.$this->dirName((string) $product->sku).DIRECTORY_SEPARATOR.$n.'-'.$fingerprint.'.jpg';
    }

    public function lockKey(Product $product, int $n, string $fingerprint): string
    {
        return 'ig-slide:'.(int) $product->id.':'.$n.':'.$fingerprint;
    }

    /** JPEG bytes of slide $n: from disk, else drawn (and stored when this request holds the lock). */
    public function get(Product $product, int $n, string $fingerprint): string
    {
        $file = $this->file($product, $n, $fingerprint);
        if (($hit = $this->read($file)) !== null) {
            return $hit;
        }

        $lock = Cache::lock($this->lockKey($product, $n, $fingerprint), 60);
        $held = false;
        try {
            $lock->block(max(0, (int) config('ig_slides.lock_wait')));
            $held = true;
        } catch (LockTimeoutException) {
            // Draw without caching below.
        }

        try {
            if ($held && ($hit = $this->read($file)) !== null) {
                return $hit; // another request finished while this one waited
            }
            $bytes = $this->renderer->render($product, $n);
            if ($held) {
                $this->store($product, $n, $fingerprint, $bytes);
            }

            return $bytes;
        } finally {
            if ($held) {
                $lock->release();
            }
        }
    }

    /**
     * Draws a slide (even when cached, with $force) and stores it; used by ig:slides.
     * @return array{ms: float, bytes: int, cached: bool, driver: ?string}
     */
    public function warm(Product $product, int $n, string $fingerprint, bool $force = false): array
    {
        $file = $this->file($product, $n, $fingerprint);
        if (!$force && is_file($file)) {
            return ['ms' => 0.0, 'bytes' => (int) filesize($file), 'cached' => true, 'driver' => null];
        }
        $start = hrtime(true);
        $bytes = $this->renderer->render($product, $n);
        $ms = (hrtime(true) - $start) / 1e6;
        $this->store($product, $n, $fingerprint, $bytes);

        return ['ms' => $ms, 'bytes' => strlen($bytes), 'cached' => false, 'driver' => $this->renderer->lastDriver()];
    }

    /**
     * --clean only works on a real directory under storage/app: an empty setting, the storage/app
     * directory itself, a symlink or any other location is refused before anything is deleted.
     */
    public function assertCleanable(): void
    {
        $root = $this->root();
        $base = realpath(storage_path('app'));
        if ($root === '' || $base === false || is_link($root)) {
            throw new RuntimeException('ig_slides.cache_dir is empty, a symlink or storage/app is missing.');
        }
        $real = realpath($root);
        if ($real !== false && ($real === $base || !str_starts_with($real, $base.DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('ig_slides.cache_dir must be a directory inside storage/app.');
        }
    }

    /** Deletes every cached file of $product except the current fingerprints of slides 1..$slides (and stale temp files). */
    public function prune(Product $product, int $slides, string $fingerprint): int
    {
        $this->assertCleanable();
        $keep = [basename($this->file($product, IgSlideRenderer::SQUARE, $fingerprint)) => true];
        for ($n = 1; $n <= $slides; $n++) {
            $keep[basename($this->file($product, $n, $fingerprint))] = true;
        }

        return $this->deleteIn($this->productDir($product), static fn (string $name, string $path): bool => (str_ends_with($name, '.jpg') && !isset($keep[$name]))
            || self::isStaleTmp($name, $path));
    }

    /**
     * Removes cache directories whose name is not in $keepDirs (products that are
     * no longer eligible, renamed SKUs). Symbolic links are never followed.
     * @param list<string> $keepDirs
     */
    public function pruneUnknown(array $keepDirs): int
    {
        $this->assertCleanable();
        $removed = 0;
        foreach (glob($this->root().DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (!is_link($dir) && !in_array(basename($dir), $keepDirs, true)) {
                $removed += $this->deleteIn($dir, static fn (): bool => true);
                @rmdir($dir);
            }
        }

        return $removed;
    }

    private static function isStaleTmp(string $name, string $path): bool
    {
        return str_ends_with($name, '.tmp') && (int) @filemtime($path) < time() - 3600;
    }

    private function root(): string
    {
        return rtrim((string) config('ig_slides.cache_dir'), '/\\');
    }

    private function productDir(Product $product): string
    {
        return $this->root().DIRECTORY_SEPARATOR.$this->dirName((string) $product->sku);
    }

    private function read(string $file): ?string
    {
        $bytes = is_file($file) ? @file_get_contents($file) : false;

        return is_string($bytes) && $bytes !== '' ? $bytes : null;
    }

    private function store(Product $product, int $n, string $fingerprint, string $bytes): void
    {
        $file = $this->file($product, $n, $fingerprint);
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            // An unwritable cache must not break serving, but it must not stay silent either.
            Log::warning('IG slide cache: cannot create the directory.', ['dir' => $dir]);

            return;
        }
        $tmp = $dir.DIRECTORY_SEPARATOR.'.'.$n.'-'.bin2hex(random_bytes(6)).'.tmp';
        if (@file_put_contents($tmp, $bytes) === strlen($bytes) && @rename($tmp, $file)) {
            // Other fingerprints of this slide may still be current for a request that is in flight, so
            // only the ones nobody has written for 10 minutes go (ig:slides --clean removes the rest).
            $this->deleteIn($dir, static fn (string $name, string $path): bool => preg_match('/\A'.$n.'-[0-9a-f]+\.jpg\z/', $name) === 1
                && $name !== $n.'-'.$fingerprint.'.jpg' && (int) @filemtime($path) < time() - 600);
        } else {
            Log::warning('IG slide cache: cannot write the slide.', ['file' => $file]);
            @unlink($tmp);
        }
    }

    /** @param callable(string, string): bool $matches called with the file name and its full path */
    private function deleteIn(string $dir, callable $matches): int
    {
        $removed = 0;
        foreach (glob($dir.DIRECTORY_SEPARATOR.'{,.}*', GLOB_BRACE) ?: [] as $path) {
            $name = basename($path);
            if (is_file($path) && !is_link($path) && $name !== '.' && $name !== '..' && $matches($name, $path) && @unlink($path)) {
                $removed++;
            }
        }

        return $removed;
    }
}
