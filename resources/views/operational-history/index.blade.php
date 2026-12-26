@extends('layouts.app', ['title' => 'Riwayat Operasional — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b pb-5" style="border-color: var(--color-border);">
        <div>
            <span class="ds-badge ds-badge-warning mb-2">KAN-51 · Evaluasi Operasional</span>
            <h1 class="ds-headline-lg">Riwayat operasional lampu PJU</h1>
            <p class="mt-1 ds-body-md ds-muted">
                Evaluasi riwayat pembacaan sensor Gateway serta riwayat perubahan konfigurasi parameter operasi.
            </p>
        </div>
        <div class="ds-stat py-2.5 px-4 flex items-center gap-2 shrink-0">
            <span class="ds-label-sm ds-muted">Total catatan:</span>
            <span class="ds-data-md font-semibold">{{ $histories->total() }}</span>
        </div>
    </div>

    <!-- Date-Range Picker Filter (KAN-83) -->
    <div class="ds-card">
        <form method="GET" action="{{ route('operational-history.index') }}" class="flex flex-col gap-4 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="start_date" class="ds-label">Tanggal mulai</label>
                <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}" class="ds-input ds-tnum">
            </div>
            <div class="flex-1">
                <label for="end_date" class="ds-label">Tanggal selesai</label>
                <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}" class="ds-input ds-tnum">
            </div>
            <div class="flex items-center gap-2.5">
                <button type="submit" id="btn-filter-history" class="ds-btn-primary">Filter</button>
                <a href="{{ route('operational-history.index') }}" id="btn-reset-history" class="ds-btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    @php
        $actionLabels = [
            'created' => 'Profil Dibuat',
            'updated' => 'Konfigurasi Diperbarui',
            'reset_to_default' => 'Reset ke Default Aman',
        ];
    @endphp

    <!-- Mobile Cards: Riwayat Operasional -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($histories as $history)
            <div class="ds-card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="ds-data-md font-semibold">{{ $history->lamp_code ?? 'Semua / Tidak Terikat' }}</div>
                        <div class="ds-label-sm ds-muted ds-tnum">{{ \Carbon\Carbon::parse($history->recorded_at)->format('d/m/Y H:i:s') }}</div>
                    </div>
                    @if ($history->category === 'sensor_reading')
                        <span class="ds-badge ds-badge-info">Pembacaan Sensor</span>
                    @else
                        <span class="ds-badge ds-badge-warning">Perubahan Konfigurasi</span>
                    @endif
                </div>

                <div>
                    <div class="ds-label-md">{{ $history->lamp_name ?? '-' }}</div>
                    <div class="ds-body-md ds-muted">{{ $history->lamp_location ?? '-' }}</div>
                </div>

                @if ($history->category === 'sensor_reading')
                    <div class="grid grid-cols-2 gap-2 border-y py-2.5" style="border-color: var(--color-border);">
                        <div>
                            <span class="ds-label-sm ds-muted block">Cahaya &amp; Intensitas</span>
                            <span class="ds-data-md">{{ number_format((float) $history->lux_value, 2) }} lx ({{ (int) $history->intensity_percent }}%)</span>
                        </div>
                        <div>
                            <span class="ds-label-sm ds-muted block">Daya / Arus</span>
                            <span class="ds-data-md">{{ number_format((float) $history->power_watt, 2) }} W ({{ number_format((float) $history->current_ampere, 3) }} A)</span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between ds-label-sm">
                        <span class="ds-muted ds-tnum">{{ $history->gateway_id ?? '-' }}</span>
                        <span class="ds-badge {{ $history->power_status === 'ON' ? 'ds-badge-success' : 'ds-badge-neutral' }}">
                            <span class="ds-dot"></span>
                            {{ $history->power_status === 'ON' ? 'ON ('.(int) $history->intensity_percent.'%)' : 'OFF (0%)' }}
                        </span>
                    </div>
                @else
                    <div class="border-y py-2.5 ds-body-md" style="border-color: var(--color-border);">
                        <div class="ds-label-md">
                            {{ $actionLabels[$history->config_action] ?? ucfirst((string) $history->config_action) }} — {{ $history->config_profile_name }}
                        </div>
                        <div class="mt-1 ds-muted">{{ $history->config_summary }}</div>
                    </div>
                    <div class="flex items-center justify-between ds-label-sm">
                        <span class="font-semibold">{{ $history->actor_name ?? 'Sistem' }}</span>
                        <span style="color: var(--color-success);">Tersinkron ke Gateway</span>
                    </div>
                @endif
            </div>
        @empty
            <div class="ds-card p-8 text-center">
                <div class="ds-label-md">
                    @if ($hasFilter)
                        Tidak ada data riwayat operasional pada rentang waktu yang dipilih.
                    @else
                        Belum ada data riwayat operasional yang tercatat.
                    @endif
                </div>
                @if ($hasFilter)
                    <p class="mt-1 ds-body-md ds-muted">Coba ubah rentang tanggal atau klik Reset untuk menampilkan seluruh data.</p>
                @endif
            </div>
        @endforelse
    </div>

    <!-- Desktop Table: Riwayat Operasional -->
    <div class="hidden md:block ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Identitas &amp; Lokasi PJU</th>
                    <th>Kategori Log</th>
                    <th>Detail Nilai / Perubahan</th>
                    <th>Aktor / Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($histories as $history)
                    <tr>
                        <td class="whitespace-nowrap ds-label-sm ds-muted ds-tnum">
                            {{ \Carbon\Carbon::parse($history->recorded_at)->format('d/m/Y H:i:s') }}
                        </td>
                        <td>
                            <div class="ds-data-md font-semibold">{{ $history->lamp_code ?? 'Semua / Tidak Terikat' }}</div>
                            <div class="ds-label-sm">{{ $history->lamp_name ?? '-' }}</div>
                            <div class="ds-label-sm ds-muted">{{ $history->lamp_location ?? '-' }}</div>
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($history->category === 'sensor_reading')
                                <span class="ds-badge ds-badge-info">Pembacaan Sensor</span>
                            @else
                                <span class="ds-badge ds-badge-warning">Perubahan Konfigurasi</span>
                            @endif
                        </td>
                        <td>
                            @if ($history->category === 'sensor_reading')
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 ds-data-md">
                                    <span>Lux: <strong>{{ number_format((float) $history->lux_value, 2) }} lx</strong></span>
                                    <span>Daya: <strong>{{ number_format((float) $history->power_watt, 2) }} W</strong></span>
                                    <span>Tegangan: <strong>{{ number_format((float) $history->voltage_volt, 1) }} V</strong></span>
                                    <span>Arus: <strong>{{ number_format((float) $history->current_ampere, 3) }} A</strong></span>
                                </div>
                                <div class="mt-1 ds-label-sm ds-muted ds-tnum">
                                    Intensitas: {{ (int) $history->intensity_percent }}% · Aktivitas PIR: {{ $history->activity_detected ? 'Terdeteksi' : 'Tidak ada' }}
                                </div>
                            @else
                                <div class="ds-label-md">
                                    {{ $actionLabels[$history->config_action] ?? ucfirst((string) $history->config_action) }} — {{ $history->config_profile_name }}
                                </div>
                                <div class="mt-1 ds-body-md ds-muted">{{ $history->config_summary }}</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($history->category === 'sensor_reading')
                                <span class="ds-badge {{ $history->power_status === 'ON' ? 'ds-badge-success' : 'ds-badge-neutral' }}">
                                    <span class="ds-dot"></span>
                                    {{ $history->power_status === 'ON' ? 'ON ('.(int) $history->intensity_percent.'%)' : 'OFF (0%)' }}
                                </span>
                                <div class="mt-1 ds-label-sm ds-muted ds-tnum">{{ $history->gateway_id ?? '-' }}</div>
                            @else
                                <div class="ds-label-md">{{ $history->actor_name ?? 'Sistem' }}</div>
                                <div class="mt-0.5 ds-label-sm" style="color: var(--color-success);">Tersinkron ke Gateway</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center">
                            <div class="ds-label-md">
                                @if ($hasFilter)
                                    Tidak ada data riwayat operasional pada rentang waktu yang dipilih.
                                @else
                                    Belum ada data riwayat operasional yang tercatat.
                                @endif
                            </div>
                            @if ($hasFilter)
                                <p class="mt-1 ds-body-md ds-muted">Coba ubah rentang tanggal atau klik Reset untuk menampilkan seluruh data.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($histories->hasPages())
            <div class="border-t px-4 py-3.5" style="border-color: var(--color-border); background-color: var(--color-surface-muted);">
                {{ $histories->links() }}
            </div>
        @endif
    </div>

    @if ($histories->hasPages())
        <div class="md:hidden ds-card-muted">
            {{ $histories->links() }}
        </div>
    @endif
</div>
@endsection
