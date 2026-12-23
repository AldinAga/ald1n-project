<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PublicStatusService;
use App\Services\SettingsService;
use App\Services\SiteAssetUrlService;
use Illuminate\Http\Response;
use Throwable;

/**
 * GET /up. 200 while the application runs, 500 when a DiagnosingHealth listener fails.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class PublicStatusController extends Controller
{
    public function __invoke(PublicStatusService $status): Response
    {
        $states = $status->current();
        $days = $status->days();

        $today = array_map(static fn (array $list): string => (string) end($list), $days);
        $overall = match (true) {
            in_array('down', $states, true) => 'down',
            in_array('warn', $states, true) => 'warn',
            in_array('warn', $today, true), in_array('down', $today, true) => 'recovered',
            default => 'ok',
        };

        return response()->view('status', [
            'components' => PublicStatusService::COMPONENTS,
            'states' => $states,
            'days' => $days,
            'overall' => $overall,
            'brand' => $this->brand($states['database'] === 'ok'),
        ], $states['app'] === 'down' ? 500 : 200);
    }

    /** @return array{name:string,alt:string,light:?string,dark:?string,favicon:?string} */
    private function brand(bool $databaseUp): array
    {
        $brand = ['name' => 'Ald1n CMS', 'alt' => 'Ald1n CMS', 'light' => null, 'dark' => null, 'favicon' => null];
        if (!$databaseUp) {
            return $brand;
        }
        try {
            $settings = app(SettingsService::class)->all();
            $assets = app(SiteAssetUrlService::class);

            return [
                'name' => (string) $settings['site_name'],
                'alt' => (string) $settings['site_logo_alt'],
                'light' => $assets->url($settings['site_logo_light_path']),
                'dark' => $assets->url($settings['site_logo_dark_path']),
                'favicon' => $assets->url($settings['site_favicon_path']),
            ];
        } catch (Throwable) {
            return $brand;
        }
    }
}
