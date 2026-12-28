<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lamp;
use Illuminate\Database\Eloquent\Collection;

class DeviceConnectivityService
{
    public const DEFAULT_OFFLINE_TIMEOUT_MINUTES = 5;

    /**
     * Get the configured timeout in minutes before an inactive-reporting lamp is marked OFFLINE.
     */
    public function offlineTimeoutMinutes(): int
    {
        return max(
            1,
            (int) config('services.device_connectivity.offline_timeout_minutes', self::DEFAULT_OFFLINE_TIMEOUT_MINUTES),
        );
    }

    /**
     * Mark active lamps whose last_seen_at exceeded the timeout threshold as OFFLINE (KAN-47).
     *
     * @return Collection<int, Lamp>
     */
    public function markStaleLampsOffline(?int $timeoutMinutes = null): Collection
    {
        $minutes = max(1, $timeoutMinutes ?? $this->offlineTimeoutMinutes());
        $cutoff = now()->subMinutes($minutes);

        $staleLamps = Lamp::query()
            ->where('is_active', true)
            ->where('connectivity_status', '!=', 'OFFLINE')
            ->where(function ($query) use ($cutoff): void {
                $query->whereNull('last_seen_at')
                    ->orWhere('last_seen_at', '<=', $cutoff);
            })
            ->get();

        foreach ($staleLamps as $lamp) {
            $lamp->update(['connectivity_status' => 'OFFLINE']);
        }

        return $staleLamps;
    }
}
