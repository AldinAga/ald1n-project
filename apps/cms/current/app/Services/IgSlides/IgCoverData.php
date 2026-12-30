<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

/**
 * What the cover slide says, worked out from plain catalog text. A fact that is
 * not written in the product is left out, never guessed.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgCoverData
{
    private const CPU_IN_NAME = '/\b(i[3579])[- ]?(\d{4,5}[A-Z0-9]{0,3})\b/i';
    private const TITLE_STOP = '/^(intel|amd|core|ryzen|celeron|pentium|i[3579](-\d+\w*)?|\+|\d+\s?gb|\d+\s?tb)$/i';

    /**
     * @param array<string,string> $specs specification field name => text
     * @return array{title: string, os: ?string, cpu: ?array{vendor: string, small: string, big: string, badge: ?string}, gpu_badge: ?string, specs: list<array{string, string}>}
     */
    public static function from(string $name, string $brand, string $description, array $specs): array
    {
        $name = trim($name);
        [$cpu, $conflict] = self::cpu($name, $specs['Procesor'] ?? '');
        if ($cpu !== null) {
            $cpu['badge'] = self::badgeKey($cpu, $name, $specs['Procesor'] ?? '');
        }
        $computer = $cpu !== null || $conflict || isset($specs['Procesor']);

        return [
            'title' => $computer ? self::title($name, $brand) : $name,
            'os' => preg_match('/Windows\s?1[01](?:\s(?:Pro|Home))?(?:\s\d\dH\d)?/i', $specs['Operativni sistem'] ?? '', $m) === 1 ? $m[0] : null,
            'cpu' => $cpu,
            'gpu_badge' => $computer ? self::gpuBadgeKey($specs) : null,
            'specs' => $computer ? self::computerSpecs($name, $description, $specs, $conflict) : self::otherSpecs($name),
        ];
    }

    private static function title(string $name, string $brand): string
    {
        $words = [];
        foreach (preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if ($words !== [] && preg_match(self::TITLE_STOP, $word) === 1) {
                break;
            }
            $words[] = $word;
        }
        // One word ("Gamer") names nothing: keep the whole name then.
        $title = count($words) < 2 ? $name : implode(' ', $words);

        return $brand === '' || str_contains(mb_strtolower($title), mb_strtolower($brand)) ? $title : $brand.' '.$title;
    }

    /**
     * Badge file name for family AND generation; null when the generation is not written, so that
     * another generation's sticker is never drawn.
     */
    private static function badgeKey(array $cpu, string $name, string $spec): ?string
    {
        $found = array_unique(array_filter([self::generation($cpu, $name), self::generation($cpu, $spec)]));
        if (count($found) !== 1) {
            return null;
        }
        $gen = reset($found);
        // Intel Core generations that share one sticker design.
        $design = $cpu['small'] === 'CORE' ? match ($gen) {
            6, 7 => '6-7',
            8, 9 => '8-9',
            11, 12, 13 => '11-13',
            default => (string) $gen,
        } : (string) $gen;
        $family = implode(' ', array_filter([$cpu['vendor'], $cpu['small'], $cpu['big']]));

        return preg_replace('/[^a-z0-9]+/', '-', strtolower($family)).'-gen'.$design;
    }

    /** Intel Core: the generation. Ryzen and Core Ultra: the series (first digit of the model number). */
    private static function generation(array $cpu, string $text): ?int
    {
        if ($cpu['small'] === 'CORE') {
            if (preg_match(self::CPU_IN_NAME, $text, $m) === 1 && strtolower($m[1]) === $cpu['big']) {
                return self::coreGeneration($m[2]);
            }

            return preg_match('/\b'.$cpu['big'].'[- ](\d{1,2})(?:th)?\.?\s?gen\b|\b(\d{1,2})th\s?gen\b/i', $text, $m) === 1
                ? (int) ($m[2] ?? $m[1]) : null;
        }
        $model = $cpu['small'] === 'CORE ULTRA'
            ? '/Core\s+Ultra\s+\d[\s-]?(\d)\d{2}/i'
            : '/Ryzen\s?(?:AI\s)?\d\s(?:PRO\s)?(\d)\d{2,3}/i';

        return preg_match($model, $text, $m) === 1 ? (int) $m[1] : null;
    }

    /** 8350U is 8th, 10610U is 10th, 1145G7 is 11th. */
    private static function coreGeneration(string $model): int
    {
        return (int) (strlen((string) (int) $model) === 5 || $model[0] === '1' ? substr($model, 0, 2) : $model[0]);
    }

    /** @return array{?array{vendor: string, small: string, big: string}, bool} chip, and true when name and specification disagree */
    private static function cpu(string $name, string $spec): array
    {
        $inName = self::cpuIn($name);
        $inSpec = self::cpuIn($spec);
        if ($inName !== null && $inSpec !== null && [$inName['vendor'], $inName['big']] !== [$inSpec['vendor'], $inSpec['big']]) {
            return [null, true];
        }

        return [$inName ?? $inSpec, false];
    }

    /** @return array{vendor: string, small: string, big: string}|null */
    private static function cpuIn(string $text): ?array
    {
        $chip = static fn (string $vendor, string $small, string $big): array => ['vendor' => $vendor, 'small' => $small, 'big' => $big];

        return match (true) {
            preg_match('/Ryzen\s+AI\s+([579])/i', $text, $m) === 1 => $chip('amd', 'RYZEN AI', $m[1]),
            preg_match('/Core\s+Ultra\s+([579])/i', $text, $m) === 1 => $chip('intel', 'CORE ULTRA', $m[1]),
            preg_match('/\b(i[3579])\b/i', $text, $m) === 1 => $chip('intel', 'CORE', strtolower($m[1])),
            preg_match('/Ryzen\s+([3579])(\s+PRO)?/i', $text, $m) === 1 => $chip('amd', isset($m[2]) ? 'RYZEN PRO' : 'RYZEN', $m[1]),
            preg_match('/\b(Xeon|Pentium|Celeron)\b/i', $text, $m) === 1 => $chip('intel', '', $m[1]),
            preg_match('/\b(Threadripper|Athlon)\b/i', $text, $m) === 1 => $chip('amd', '', $m[1]),
            default => null,
        };
    }

    /** @return list<array{string, string}> */
    private static function computerSpecs(string $name, string $description, array $specs, bool $conflict): array
    {
        $out = [];
        if (!$conflict) {
            if (preg_match(self::CPU_IN_NAME, $name, $m) === 1) {
                $model = strtoupper($m[2]);
                $gen = self::coreGeneration($model);
                $out[] = ['Core '.strtolower($m[1]), $gen.'. gen · '.$model];
            } elseif (preg_match('/Ryzen\s?(\d)\s?(PRO\s)?(\d{4}\w*)/i', $name, $m) === 1) {
                $out[] = ['Ryzen '.$m[1], strtoupper(trim($m[2].$m[3]))];
            } elseif (preg_match('/Ryzen AI (\d) (PRO )?(\d{3})/i', $name.' '.$description, $m) === 1) {
                $out[] = ['Ryzen AI '.$m[1], $m[2].$m[3]];
            } elseif (($specs['Procesor'] ?? '') !== '') {
                $out[] = [str_replace('Intel ', '', $specs['Procesor']), 'procesor'];
            }
        }
        preg_match_all('/(\d+)\s?(GB|TB)\b/i', $name, $sizes, PREG_SET_ORDER);
        $ram = null;
        if (preg_match('/(\d+)\s?GB\s?RAM/i', $name, $m) === 1 || preg_match('/RAM\W{0,3}(?:Samsung\s)?(\d+)\s?GB/iu', $description, $m) === 1) {
            $ram = (int) $m[1];
        } else {
            foreach ($sizes as $size) {
                if (strtoupper($size[2]) === 'GB' && (int) $size[1] <= 64) {
                    $ram = (int) $size[1];
                    break;
                }
            }
        }
        if ($ram !== null) {
            $out[] = [$ram.' GB', trim(($specs['Tip RAM memorije'] ?? '').' RAM')];
        }
        $disks = []; // "NVMe SSD 256 GB + HDD 2048 GB" is two disks
        foreach (explode('+', $specs['Tip diska'] ?? '') as $part) {
            if (preg_match('/(\d+)\s?(GB|TB)/i', $part, $m) === 1) {
                [$size, $unit] = [(int) $m[1], strtoupper($m[2])];
                if ($unit === 'GB' && $size >= 1000) {
                    [$size, $unit] = [(int) round($size / 1024), 'TB'];
                }
                $disks[] = [$size.' '.$unit, trim((string) preg_replace('/\d+\s?(GB|TB)/i', '', $part)) ?: 'SSD'];
            }
        }
        if ($disks === []) {
            foreach ($sizes as $size) {
                if (strtoupper($size[2]) === 'TB' || (int) $size[1] >= 128) {
                    $disks[] = [$size[1].' '.strtoupper($size[2]), 'SSD'];
                    break;
                }
            }
        }
        $out = [...$out, ...array_slice($disks, 0, 2)];
        if (($gpu = self::discreteGpu($specs)) !== null) {
            $out[] = $gpu;
        }

        return array_slice($out, 0, 5);
    }

    /** Badge file name of a dedicated GPU by maker, family and series ("amd-rx-500"); integrated graphics have none. */
    private static function gpuBadgeKey(array $specs): ?string
    {
        $gpu = self::discreteGpu($specs);
        if ($gpu === null || preg_match('/^(RTX|GTX|RX|MX|T)\s?(\d{3,4})/', $gpu[0], $m) !== 1) {
            return null;
        }
        $step = strlen($m[2]) === 4 ? 1000 : 100;

        return strtolower($gpu[1].'-'.$m[1]).'-'.intdiv((int) $m[2], $step) * $step;
    }

    /** Only NVIDIA and discrete AMD graphics belong on the cover. @return array{string, string}|null */
    private static function discreteGpu(array $specs): ?array
    {
        $maker = strtoupper(trim($specs['Proizvođač grafike'] ?? ''));
        $series = trim($specs['Serija / iGPU grafike'] ?? '');
        $model = trim($specs['Tačan model grafike'] ?? '');
        if (!in_array($maker, ['NVIDIA', 'AMD'], true)
            || ($maker === 'AMD' && preg_match('/(?<!RX )\bVega\b|\b\d{3}M\b|Radeon Graphics|iGPU/i', $series.' '.$model) === 1)) {
            return null;
        }
        $pattern = '/\b(RTX|GTX|MX|RX|Quadro|T)\s?(\d{3,4})\s?(Ti|Super)?/i';
        $series = $series === 'T Series' ? 'T' : $series;
        if (preg_match($pattern, $model, $m) === 1 || preg_match($pattern, $series.' '.$model, $m) === 1) {
            $family = strtoupper($m[1]);
            $text = $family.(in_array($family, ['MX', 'T'], true) ? '' : ' ').$m[2].(isset($m[3]) ? ' '.ucfirst(strtolower($m[3])) : '');
        } else {
            $text = mb_substr($model ?: ($series ?: $maker), 0, 14);
        }

        return [$text, $maker];
    }

    /** Components, chargers and the rest: capacity, memory type, power and connector from the name. @return list<array{string, string}> */
    private static function otherSpecs(string $name): array
    {
        $out = [];
        if (preg_match('/(\d+)\s?(GB|TB)\b/i', $name, $m) === 1) {
            $out[] = [$m[1].' '.strtoupper($m[2]), 'kapacitet'];
        }
        if (preg_match('/DDR\d/i', $name, $m) === 1) {
            $out[] = [strtoupper($m[0]), 'memorija'];
        }
        if (preg_match('/(\d+)\s?W\b/', $name, $m) === 1) {
            $out[] = [$m[1].' W', 'snaga'];
        }
        if (stripos($name, 'USB-C') !== false) {
            $out[] = ['USB-C', 'priključak'];
        }

        return $out;
    }
}
