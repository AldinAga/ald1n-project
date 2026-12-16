<?php

declare(strict_types=1);

namespace App\Services\AdSync;

/**
 * Outbound port for publishing catalog items as ads on a partner site.
 * The id is always our SKU (the partner's externalId), so repeating a call
 * must never create a second ad.
 *
 * @author Ald1n <https://ald1n.com>
 */
interface AdPublisher
{
    /** @param array<string,mixed> $payload @return array{status:string} */
    public function create(string $externalId, array $payload): array;

    /** @param array<string,mixed> $payload @return array{status:string} */
    public function update(string $externalId, array $payload): array;

    /** @return array{status:string} a missing remote ad counts as success */
    public function remove(string $externalId): array;
}
