<?php

declare(strict_types=1);

namespace App\Services\AdSync;

use Illuminate\Support\Facades\Log;

/**
 * Placeholder driver: makes no network call, only writes the intended
 * action to the log. Replaced by a real driver once the partner API exists.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class FakeAdPublisher implements AdPublisher
{
    public function create(string $externalId, array $payload): array
    {
        return $this->record('create', $externalId, $payload);
    }

    public function update(string $externalId, array $payload): array
    {
        return $this->record('update', $externalId, $payload);
    }

    public function remove(string $externalId): array
    {
        return $this->record('remove', $externalId, []);
    }

    /** @param array<string,mixed> $payload @return array{status:string} */
    private function record(string $action, string $externalId, array $payload): array
    {
        Log::info('ad_sync.fake', ['action' => $action, 'externalId' => $externalId, 'payload' => $payload]);

        return ['status' => 'logged'];
    }
}
