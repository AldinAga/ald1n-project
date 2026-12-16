<?php

declare(strict_types=1);

namespace App\Services\AdSync;

use App\Services\AdFeedService;

/**
 * Plans and runs ad sync. Source of truth is the partner feed (AdFeedService):
 * an item in the feed is published, a requested SKU missing from the feed is
 * removed. No sync state is stored yet, so "upsert" always goes through
 * update(), which the partner contract defines as create-or-update by externalId.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class AdSyncService
{
    public function __construct(private readonly AdFeedService $feed) {}

    /**
     * @return list<array{action:string,externalId:string,payload:?array<string,mixed>}>
     *   action is "upsert" or "remove"; --all yields upserts only (no state to know what else is live).
     */
    public function plan(?string $sku): array
    {
        $items = [];
        foreach ($this->feed->build()['artikli'] as $item) {
            $items[(string) $item['sku']] = $item;
        }

        if ($sku === null) {
            return array_values(array_map(
                fn (array $item): array => ['action' => 'upsert', 'externalId' => (string) $item['sku'], 'payload' => $this->payload($item)],
                $items,
            ));
        }

        return [isset($items[$sku])
            ? ['action' => 'upsert', 'externalId' => $sku, 'payload' => $this->payload($items[$sku])]
            : ['action' => 'remove', 'externalId' => $sku, 'payload' => null]];
    }

    /**
     * Runs a plan. Errors are counted per item so one bad ad does not stop the rest.
     *
     * @param list<array{action:string,externalId:string,payload:?array<string,mixed>}> $plan
     * @return array{done:int,failed:int,errors:list<string>}
     */
    public function run(array $plan, AdPublisher $publisher): array
    {
        $result = ['done' => 0, 'failed' => 0, 'errors' => []];
        foreach ($plan as $step) {
            try {
                $step['action'] === 'remove'
                    ? $publisher->remove($step['externalId'])
                    : $publisher->update($step['externalId'], (array) $step['payload']);
                $result['done']++;
            } catch (\Throwable $e) {
                $result['failed']++;
                $result['errors'][] = $step['externalId'].': '.$e->getMessage();
            }
        }

        return $result;
    }

    /** Publisher named by config('ad_sync.driver'); an unknown driver fails loudly. */
    public function publisher(): AdPublisher
    {
        $driver = (string) config('ad_sync.driver', 'fake');

        return match ($driver) {
            'fake' => new FakeAdPublisher(),
            default => throw new \RuntimeException('Unknown ad sync driver: '.$driver),
        };
    }

    /**
     * Maps one AdFeedService item to the proposed partner contract
     * (technical brief, section 5). Field names are an assumption until the partner answers.
     *
     * @param array<string,mixed> $item
     * @return array<string,mixed>
     */
    public function payload(array $item): array
    {
        $images = array_values((array) ($item['ig_slajdovi'] ?? []));
        if ($images === []) {
            $images = array_values((array) ($item['slike'] ?? []));
        }

        return [
            'externalId' => (string) $item['sku'],
            'title' => (string) $item['naziv'],
            'description' => (string) ($item['opis'] ?? ''),
            'categoryId' => null, // category mapping needs the partner's category list
            'condition' => $item['stanje'] ?? null,
            'price' => (float) $item['cena'],
            'currency' => (string) $item['valuta'],
            'quantity' => (int) ($item['kolicina'] ?? 0),
            'brand' => (string) ($item['brend'] ?? ''),
            'attributes' => (object) (array) ($item['specifikacije'] ?? []),
            'images' => $images,
            'sourceUrl' => (string) ($item['url'] ?? ''),
        ];
    }
}
