<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DeviceConnectivityService;
use Illuminate\Console\Command;

class CheckOfflineLampsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lamps:check-offline
        {--timeout= : Batas waktu timeout dalam menit (opsional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memperbarui status konektivitas perangkat lampu menjadi OFFLINE apabila melewati batas waktu tanpa data (KAN-47).';

    /**
     * Execute the console command.
     */
    public function handle(DeviceConnectivityService $deviceConnectivityService): int
    {
        $timeoutOption = $this->option('timeout');
        $timeoutMinutes = filled($timeoutOption) ? max(1, (int) $timeoutOption) : null;

        $marked = $deviceConnectivityService->markStaleLampsOffline($timeoutMinutes);

        $this->info(sprintf(
            'Pemeriksaan konektivitas selesai: %d perangkat ditandai OFFLINE (timeout %d menit).',
            $marked->count(),
            $timeoutMinutes ?? $deviceConnectivityService->offlineTimeoutMinutes(),
        ));

        return self::SUCCESS;
    }
}
