<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * DES-31: buttons and button-links use the words from config/action_vocabulary.php. A label that equals an old variant
 * ("Reset", "Filtriraj" ...) fails unless the view is listed in EXISTING_VARIANTS (debt for the B5b word swap; fix the
 * view, then delete the line). Only whole labels are compared, so "Sačuvaj poruku" is not touched. Author: Ald1n <https://ald1n.com>
 */
final class ActionVocabularyContractTest extends TestCase
{
    /** @var array<string,int> key = file|label => number of buttons */
    private const EXISTING_VARIANTS = [
        // Debt from the first scan (B5b swaps the words, then deletes these lines).
        'admin/audit/index.blade.php|Reset' => 1,
        'admin/brands/index.blade.php|Očisti' => 1,
        'admin/brands/index.blade.php|Primeni filtere' => 1,
        'admin/commissions/index.blade.php|Filtriraj' => 1,
        'admin/customer-portal/index.blade.php|Filtriraj' => 1,
        'admin/customer-portal/index.blade.php|Reset' => 1,
        'admin/customer-portal/show.blade.php|Pretraži' => 1,
        'admin/field-operations/teams.blade.php|Pretraži' => 1,
        'admin/inventory/index.blade.php|Filtriraj' => 1,
        'admin/inventory/index.blade.php|Reset' => 1,
        'admin/orders/archived.blade.php|Pretraži' => 1,
        'admin/orders/archived.blade.php|Reset' => 1,
        'admin/orders/index.blade.php|Filtriraj' => 1,
        'admin/orders/index.blade.php|Reset' => 2,
        'admin/products/archived.blade.php|Pretraži' => 1,
        'admin/products/archived.blade.php|Reset' => 1,
        'admin/products/index.blade.php|Izmeni' => 1,
        'admin/products/index.blade.php|Reset' => 1,
        'admin/reports/index.blade.php|Filtriraj' => 1,
        'admin/reports/subagent-sales.blade.php|Poništi filtere' => 1,
        'admin/reports/subagent-sales.blade.php|Primeni filtere' => 1,
        'admin/service-parts/suppliers.blade.php|Pretraži' => 1,
        'admin/stock/index.blade.php|Filtriraj' => 1,
        'admin/stock/index.blade.php|Reset' => 1,
        'admin/users/index.blade.php|Primeni filtere' => 1,
        'catalog/index.blade.php|Izmeni' => 1,
        'catalog/index.blade.php|Primeni filtere' => 1,
        'catalog/index.blade.php|Resetuj filtere' => 1,
        'commissions/index.blade.php|Filtriraj' => 1,
    ];

    /** @return array{standard:array<string,string>,replace:array<string,string>} */
    private function vocabulary(): array
    {
        return require dirname(__DIR__, 2).'/config/action_vocabulary.php';
    }

    private function viewsRoot(): string
    {
        return dirname(__DIR__, 2).'/resources/views';
    }

    /** @return list<string> whole labels of <button>, a.a1-btn and input[type=submit|button] */
    public static function labels(string $blade): array
    {
        $src = preg_replace(['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s', '#<(script|style)\b.*?</\1>#is'], '', $blade) ?? '';
        $src = str_replace(['->', '=>'], '__', $src);
        $out = [];
        $re = [
            '#<button\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>(.*?)</button>#is',
            '#<a\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*\bclass\s*=\s*"[^"]*\ba1-btn\b[^"]*"(?:[^>"\']|"[^"]*"|\'[^\']*\')*>(.*?)</a>#is',
        ];
        foreach ($re as $r) {
            preg_match_all($r, $src, $m);
            foreach ($m[1] as $inner) {
                $out[] = trim((string) preg_replace('/\s+/u', ' ', strip_tags($inner)));
            }
        }
        preg_match_all('#<input\b[^>]*\btype\s*=\s*"(?:submit|button)"[^>]*\bvalue\s*=\s*"([^"{]*)"#i', $src, $m);
        foreach ($m[1] as $v) {
            $out[] = trim($v);
        }

        return $out;
    }

    /** @return array{0:array<string,int>,1:int} */
    private function scanViews(): array
    {
        $replace = $this->vocabulary()['replace'];
        $out = [];
        $files = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->viewsRoot(), \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $files++;
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($this->viewsRoot()) + 1));
            foreach (self::labels((string) file_get_contents($file->getPathname())) as $label) {
                if (isset($replace[$label])) {
                    $out[$rel.'|'.$label] = ($out[$rel.'|'.$label] ?? 0) + 1;
                }
            }
        }
        ksort($out);

        return [$out, $files];
    }

    public function test_vocabulary_is_consistent(): void
    {
        $v = $this->vocabulary();
        self::assertGreaterThanOrEqual(6, count($v['standard']));
        foreach ($v['replace'] as $old => $key) {
            self::assertArrayHasKey($key, $v['standard'], "'$old' points at a missing standard key '$key'.");
            self::assertTrue(! in_array($old, $v['standard'], true), "'$old' is both a standard label and a banned variant.");
        }
    }

    public function test_label_detector_reads_buttons_links_and_inputs(): void
    {
        $html = '<button class="a1-btn" title="{{ $a->b }}">  <x-icon name="x" /> Reset </button>'
            .'<a class="a1-btn a1-btn--quiet" href="/x">Filtriraj</a><a href="/y">Reset</a>'
            .'<input type="submit" value="Primijeni"><p>Reset</p>';
        self::assertSame(['Reset', 'Filtriraj', 'Primijeni'], self::labels($html));
    }

    public function test_views_use_only_standard_action_words(): void
    {
        [$actual, $files] = $this->scanViews();
        self::assertGreaterThanOrEqual(100, $files, 'The scan found too few views; the path is wrong.');

        $standard = $this->vocabulary()['standard'];
        $replace = $this->vocabulary()['replace'];
        $new = [];
        foreach ($actual as $key => $n) {
            if ($n > (self::EXISTING_VARIANTS[$key] ?? 0)) {
                $label = substr($key, (int) strrpos($key, '|') + 1);
                $new[] = $key.' x'.$n.' -> use "'.$standard[$replace[$label]].'"';
            }
        }
        self::assertSame([], $new, "Non-standard action words (DES-31, config/action_vocabulary.php):\n".implode("\n", $new));
    }

    public function test_exception_list_has_no_stale_entries(): void
    {
        [$actual] = $this->scanViews();
        $stale = [];
        foreach (self::EXISTING_VARIANTS as $key => $n) {
            if (($actual[$key] ?? 0) < $n) {
                $stale[] = $key.' listed x'.$n.', found x'.($actual[$key] ?? 0);
            }
        }
        self::assertSame([], $stale, "Fixed labels must be removed from EXISTING_VARIANTS:\n".implode("\n", $stale));
    }
}
