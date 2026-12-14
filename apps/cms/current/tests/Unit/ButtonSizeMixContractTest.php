<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * DES-06: one action row, one button size class. Sizes come from ald1n-tokens.css: sm 36 (44 on touch), md 44 (the
 * default, no modifier), lg 48. A container is any element whose class ends in "actions" (a1-pagehead__actions,
 * a1-cat-actions__row, a1-table__actions ...), a1-dock or a1-actionbar__buttons. Each .a1-btn counts for its nearest
 * container. Mixed rows that already exist are listed in EXISTING_MIXES (debt, key = file|container|sizes => count);
 * a new mix fails, and a fixed one must be removed from the list. Buttons that live in an @include partial are not
 * seen. Author: Ald1n <https://ald1n.com>
 */
final class ButtonSizeMixContractTest extends TestCase
{
    /** @var array<string,int> */
    private const EXISTING_MIXES = [
        // Debt from the first scan (B2). Fix the view, then delete the line.
        'admin/after-sales/show.blade.php|a1-os-actions|md+sm' => 1,
        'admin/service-parts/index.blade.php|a1-table__actions|md+sm' => 1,
        'admin/service-parts/suppliers.blade.php|a1-table__actions|md+sm' => 1,
    ];

    private function viewsRoot(): string
    {
        return dirname(__DIR__, 2).'/resources/views';
    }

    /** @return array<string,int> "container|sizes" => number of rows that mix them */
    public static function scan(string $blade): array
    {
        $src = preg_replace(['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s', '#<(script|style)\b.*?</\1>#is'], '', $blade) ?? '';
        $src = str_replace(['->', '=>', '{{', '}}', '{!!', '!!}'], ['__', '__', ' ', ' ', ' ', ' '], $src);
        $void = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
        $found = [];
        $stack = [];
        $flush = static function (array $entry) use (&$found): void {
            if ($entry['container'] !== null && count($entry['sizes']) > 1) {
                $sizes = array_keys($entry['sizes']);
                sort($sizes);
                $key = $entry['container'].'|'.implode('+', $sizes);
                $found[$key] = ($found[$key] ?? 0) + 1;
            }
        };

        preg_match_all('/<(\/?)([a-zA-Z][\w:-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/s', $src, $m, PREG_SET_ORDER);
        foreach ($m as [, $close, $name, $attrs]) {
            $name = strtolower($name);
            if ($close === '/') {
                for ($i = count($stack) - 1; $i >= 0; $i--) {
                    if ($stack[$i]['name'] === $name) {
                        while (count($stack) > $i) {
                            $flush(array_pop($stack));
                        }
                        break;
                    }
                }
                continue;
            }

            $tokens = [];
            if (preg_match('/\bclass\s*=\s*"([^"]*)"/s', $attrs, $c)) {
                preg_match_all('/a1-[a-z0-9_-]+/', $c[1], $t);
                $tokens = $t[0];
            }
            $container = null;
            foreach ($tokens as $tok) {
                if (preg_match('/^a1-([a-z0-9_-]*actions(__row)?|dock|actionbar__buttons)$/', $tok)) {
                    $container = $tok;
                    break;
                }
            }
            if (in_array('a1-btn', $tokens, true)) {
                $size = in_array('a1-btn--sm', $tokens, true) ? 'sm' : (in_array('a1-btn--lg', $tokens, true) ? 'lg' : 'md');
                for ($i = count($stack) - 1; $i >= 0; $i--) {
                    if ($stack[$i]['container'] !== null) {
                        $stack[$i]['sizes'][$size] = true;
                        break;
                    }
                }
            }
            if (! in_array($name, $void, true) && ! str_ends_with(rtrim($attrs), '/')) {
                $stack[] = ['name' => $name, 'container' => $container, 'sizes' => []];
            }
        }
        while ($stack) {
            $flush(array_pop($stack));
        }

        return $found;
    }

    /** @return array{0:array<string,int>,1:int} [file|container|sizes => count, files scanned] */
    private function scanViews(): array
    {
        $out = [];
        $files = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->viewsRoot(), \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $files++;
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($this->viewsRoot()) + 1));
            foreach (self::scan((string) file_get_contents($file->getPathname())) as $key => $n) {
                $out[$rel.'|'.$key] = $n;
            }
        }
        ksort($out);

        return [$out, $files];
    }

    public function test_detector_flags_mixed_rows_only(): void
    {
        $mixed = '<div class="a1-pagehead__actions"><a class="a1-btn" href="/a">A</a><button class="a1-btn a1-btn--sm">B</button></div>';
        self::assertSame(['a1-pagehead__actions|md+sm' => 1], self::scan($mixed));

        $uniform = '<div class="a1-dock"><button class="a1-btn a1-btn--primary">A</button><button class="a1-btn a1-btn--quiet">B</button></div>';
        self::assertSame([], self::scan($uniform));

        // The nearest container wins: the outer wrapper must not inherit the inner row's size.
        $nested = '<div class="a1-cat-actions"><div class="a1-cat-actions__row"><button class="a1-btn a1-btn--sm">A</button></div>'
            .'<div class="a1-cat-actions__row"><button class="a1-btn">B</button></div></div>';
        self::assertSame([], self::scan($nested));

        // Blade expressions with "->" and a conditional size class must not derail the parser.
        $blade = '<div class="a1-actionbar__buttons"><button class="a1-btn" title="{{ $o->name }}">A</button>'
            .'<button class="a1-btn {{ $x ? \'a1-btn--lg\' : \'\' }}">B</button></div>';
        self::assertSame(['a1-actionbar__buttons|lg+md' => 1], self::scan($blade));
    }

    public function test_no_new_size_mixing_in_action_rows(): void
    {
        [$actual, $files] = $this->scanViews();
        self::assertGreaterThanOrEqual(100, $files, 'The scan found too few views; the path is wrong.');

        $new = [];
        foreach ($actual as $key => $n) {
            if ($n > (self::EXISTING_MIXES[$key] ?? 0)) {
                $new[] = $key.' x'.$n;
            }
        }
        self::assertSame([], $new, "New size mixing inside one action row (DES-06). Use one size per row:\n".implode("\n", $new));
    }

    public function test_exception_list_has_no_stale_entries(): void
    {
        [$actual] = $this->scanViews();
        $stale = [];
        foreach (self::EXISTING_MIXES as $key => $n) {
            if (($actual[$key] ?? 0) < $n) {
                $stale[] = $key.' listed x'.$n.', found x'.($actual[$key] ?? 0);
            }
        }
        self::assertSame([], $stale, "Fixed or moved mixes must be removed from EXISTING_MIXES:\n".implode("\n", $stale));
    }
}
