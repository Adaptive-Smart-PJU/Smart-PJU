@extends('layouts.app', ['title' => 'Daftar Data Lampu PJU — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-4 border-b pb-5 md:flex-row md:items-end md:justify-between" style="border-color: var(--color-border);">
        <div>
            <span class="ds-badge ds-badge-warning mb-2">KAN-35 · Inventaris Perangkat PJU</span>
            <h1 class="ds-headline-lg">Daftar data lampu PJU</h1>
            <p class="mt-1 ds-body-md ds-muted">Seluruh perangkat lampu terdaftar beserta lokasi koordinat dan status terkini.</p>
        </div>
        <form method="GET" action="{{ route('lamps.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="lamps-search" class="sr-only">Cari kode, nama, lokasi</label>
            <input
                id="lamps-search"
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari kode, nama, lokasi..."
                class="ds-input w-full sm:w-64"
            >
            <button type="submit" class="ds-btn-primary">Cari</button>
            @if ($search !== '')
                <a href="{{ route('lamps.index') }}" class="ds-btn-secondary">Reset</a>
            @endif
        </form>
    </div>

    <!-- Mobile Cards: Daftar Lampu -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($lamps as $lamp)
            <div class="ds-card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="ds-data-md font-semibold">{{ $lamp->lamp_code }}</div>
                        <div class="ds-label-sm ds-muted ds-tnum">ID: {{ $lamp->controller_device_id }}</div>
                    </div>
                    @if (! $lamp->is_active)
                        <span class="ds-badge ds-badge-danger"><span class="ds-dot"></span> Nonaktif</span>
                    @elseif ($lamp->power_status === 'ON')
                        <span class="ds-badge ds-badge-success"><span class="ds-dot"></span> ON ({{ $lamp->intensity_percent }}%)</span>
                    @else
                        <span class="ds-badge ds-badge-neutral"><span class="ds-dot"></span> OFF (0%)</span>
                    @endif
                </div>
                <div>
                    <div class="ds-label-md">{{ $lamp->name }}</div>
                    <div class="ds-body-md ds-muted">{{ $lamp->location }}</div>
                </div>
                <div class="grid grid-cols-2 gap-2 border-y py-2.5" style="border-color: var(--color-border);">
                    <div>
                        <span class="ds-label-sm ds-muted block">Cahaya (BH1750)</span>
                        <span class="ds-data-md">{{ $lamp->lux_value }} lx</span>
                    </div>
                    <div>
                        <span class="ds-label-sm ds-muted block">Daya / Arus</span>
                        <span class="ds-data-md">{{ $lamp->power_watt }} W ({{ $lamp->current_ampere }} A)</span>
                    </div>
                </div>
                <a href="{{ route('lamps.show', $lamp) }}" class="ds-btn-secondary w-full">
                    Lihat detail
                </a>
            </div>
        @empty
            <div class="ds-card text-center ds-body-md ds-muted">Tidak ada data lampu yang ditemukan.</div>
        @endforelse
    </div>

    <!-- Desktop Table: Daftar Lampu -->
    <div class="hidden md:block ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Kode Lampu</th>
                    <th>Nama &amp; Lokasi</th>
                    <th>ID Controller</th>
                    <th>Koordinat GIS</th>
                    <th>Status &amp; Intensitas</th>
                    <th class="text-right">Sensor Terkini</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lamps as $lamp)
                    <tr>
                        <td class="ds-data-md font-semibold">{{ $lamp->lamp_code }}</td>
                        <td>
                            <div class="ds-label-md">{{ $lamp->name }}</div>
                            <div class="ds-label-sm ds-muted">{{ $lamp->location }}</div>
                        </td>
                        <td class="ds-data-md">{{ $lamp->controller_device_id }}</td>
                        <td class="ds-label-sm ds-muted ds-tnum">
                            {{ number_format($lamp->latitude, 5) }}, {{ number_format($lamp->longitude, 5) }}
                        </td>
                        <td>
                            @if (! $lamp->is_active)
                                <span class="ds-badge ds-badge-danger"><span class="ds-dot"></span> NONAKTIF</span>
                            @elseif ($lamp->power_status === 'ON')
                                <span class="ds-badge ds-badge-success"><span class="ds-dot"></span> ON ({{ $lamp->intensity_percent }}%)</span>
                            @else
                                <span class="ds-badge ds-badge-neutral"><span class="ds-dot"></span> OFF (0%)</span>
                            @endif
                        </td>
                        <td class="text-right ds-tnum">
                            <div class="ds-label-sm">Lux (BH1750): <span class="font-semibold">{{ $lamp->lux_value }} lx</span></div>
                            <div class="ds-label-sm ds-muted">Daya: {{ $lamp->power_watt }} W ({{ $lamp->current_ampere }} A)</div>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('lamps.show', $lamp) }}" class="ds-btn-secondary ds-btn-sm">
                                Lihat detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center ds-muted py-8">Tidak ada data lampu yang ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
