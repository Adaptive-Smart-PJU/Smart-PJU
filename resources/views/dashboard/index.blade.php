@extends('layouts.app', ['title' => 'Dashboard Monitoring Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <!-- Page Header -->
    <div class="flex flex-col gap-4 border-b pb-5 md:flex-row md:items-end md:justify-between" style="border-color: var(--color-border);">
        <div>
            <span class="ds-badge ds-badge-warning mb-2">Dashboard Operasional · Smart-PJU</span>
            <h1 class="ds-headline-lg">Pemantauan &amp; kendali Smart-PJU</h1>
            <p class="mt-1 ds-body-md ds-muted">
                Pemantauan kondisi lampu secara langsung, telemetri sensor Gateway, dan parameter operasi adaptif.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                id="btn-refresh-monitoring"
                onclick="refreshRealtimeMonitoring()"
                class="ds-btn-secondary"
            >
                <span class="ds-dot" style="color: var(--color-success);"></span>
                <span>Sinkronisasi langsung</span>
            </button>
            @if (auth()->user()->isPengelola())
                <a href="{{ route('energy-recaps.index') }}" class="ds-btn-secondary">
                    Rekap energi
                </a>
                <button
                    type="button"
                    id="btn-open-add-lamp"
                    onclick="document.getElementById('modal-add-lamp').classList.remove('hidden')"
                    class="ds-btn-primary"
                >
                    Tambah lampu
                </button>
            @endif
        </div>
    </div>

    <!-- Real-Time KPI Summary Cards (Max 1 highlight card per group) -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="ds-stat flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm ds-muted">Total lampu</span>
                <span class="ds-badge ds-badge-neutral">KAN-35</span>
            </div>
            <div id="stat-total-lamps" class="ds-metric-lg" style="color: var(--color-on-surface);">{{ $stats['total_lamps'] }}</div>
            <div class="ds-label-sm ds-muted">
                <span id="stat-active-lamps" class="ds-tnum font-semibold" style="color: var(--color-success);">{{ $stats['active_lamps'] }}</span> aktif beroperasi
            </div>
        </div>

        <div class="ds-stat-highlight flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Menyala (ON)</span>
                <span class="ds-badge" style="background-color: rgba(255,255,255,0.18); color: var(--color-on-accent);">KAN-44</span>
            </div>
            <div id="stat-lamps-on" class="ds-metric-lg" style="color: var(--color-on-accent);">{{ $stats['lamps_on'] }}</div>
            <div class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Otomatis histeresis</div>
        </div>

        <div class="ds-stat flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm ds-muted">Redup adaptif</span>
                <span class="ds-badge ds-badge-warning">KAN-45</span>
            </div>
            <div id="stat-lamps-dimmed" class="ds-metric-lg" style="color: var(--color-warning);">{{ $stats['lamps_dimmed'] }}</div>
            <div class="ds-label-sm ds-muted">Hemat energi saat sepi</div>
        </div>

        <div class="ds-stat flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm ds-muted">Beban daya</span>
                <span class="ds-badge ds-badge-info">KAN-39</span>
            </div>
            <div class="ds-metric-lg" style="color: var(--color-on-surface);">
                <span id="stat-total-watt">{{ number_format($stats['total_power_watt'], 1) }}</span>
                <span class="text-base font-medium ds-muted">W</span>
            </div>
            <div class="ds-label-sm ds-muted">
                <span class="ds-tnum font-semibold" style="color: var(--color-on-surface);">{{ $stats['lamps_online'] }}</span> node online
            </div>
        </div>
    </div>

    @if (auth()->user()->isTeknisi())
        <!-- Panel Notifikasi Gangguan Masuk untuk Teknisi (KAN-49 / KF-10) -->
        <section id="panel-technician-notifications" class="ds-card flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4" style="border-color: var(--color-border);">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="ds-badge ds-badge-danger">KAN-49 · Prioritas Teknisi</span>
                        @if (($faultNotificationSummary['critical_high'] ?? 0) > 0)
                            <span class="ds-badge ds-badge-danger">
                                {{ $faultNotificationSummary['critical_high'] }} prioritas tinggi/kritis
                            </span>
                        @endif
                    </div>
                    <h2 class="ds-headline-md">Notifikasi gangguan masuk</h2>
                    <p class="ds-body-md ds-muted">Peringatan gangguan terbaru diurutkan berdasarkan urgensi penanganan.</p>
                </div>
                <a href="{{ route('fault-notifications.index') }}" id="btn-view-all-notifications" class="ds-btn-secondary">
                    Lihat semua notifikasi ({{ $faultNotificationSummary['total'] ?? 0 }})
                </a>
            </div>

            @php
                $severityBadges = [
                    'CRITICAL' => 'ds-badge-danger',
                    'HIGH' => 'ds-badge-danger',
                    'MEDIUM' => 'ds-badge-warning',
                    'LOW' => 'ds-badge-neutral',
                ];
            @endphp

            <!-- Mobile Cards: Notifikasi Gangguan -->
            <div class="md:hidden flex flex-col gap-3">
                @forelse ($faultNotifications as $notification)
                    @php
                        $ticket = $notification->faultTicket;
                        $lamp = $ticket?->lamp;
                        $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                        $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
                    @endphp
                    <div class="ds-card-muted flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="ds-badge {{ $severityBadges[$ticket?->severity ?? 'MEDIUM'] ?? 'ds-badge-warning' }}">
                                {{ $ticket?->severity ?? 'MEDIUM' }}
                            </span>
                            <span class="ds-badge {{ $ticket?->status === \App\Enums\TicketStatus::Resolved ? 'ds-badge-success' : 'ds-badge-info' }}">
                                {{ $ticket?->status?->label() ?? '-' }}
                            </span>
                        </div>
                        <div>
                            <div class="ds-data-md">{{ $lamp?->lamp_code ?? '-' }} · {{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}</div>
                            <div class="ds-label-md mt-0.5">{{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}</div>
                            <div class="ds-body-md ds-muted">{{ $lamp?->location ?? '-' }}</div>
                        </div>
                        @if ($ticket !== null)
                            <a href="{{ route('fault-tickets.show', $ticket) }}" class="ds-btn-secondary w-full">
                                Tindak lanjut
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="ds-card-muted text-center ds-body-md ds-muted">Belum ada notifikasi gangguan yang masuk.</div>
                @endforelse
            </div>

            <!-- Desktop Table: Notifikasi Gangguan -->
            <div class="hidden md:block ds-table-wrap">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Prioritas</th>
                            <th>Kode Lampu &amp; Lokasi</th>
                            <th>Jenis Gangguan</th>
                            <th>Waktu</th>
                            <th>Status Tiket</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($faultNotifications as $notification)
                            @php
                                $ticket = $notification->faultTicket;
                                $lamp = $ticket?->lamp;
                                $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                                $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
                            @endphp
                            <tr>
                                <td>
                                    <span class="ds-badge {{ $severityBadges[$ticket?->severity ?? 'MEDIUM'] ?? 'ds-badge-warning' }}">
                                        {{ $ticket?->severity ?? 'MEDIUM' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="ds-data-md">{{ $lamp?->lamp_code ?? '-' }}</div>
                                    <div class="ds-label-sm ds-muted">{{ $lamp?->location ?? '-' }}</div>
                                </td>
                                <td>
                                    <div class="ds-label-md">{{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}</div>
                                    <div class="ds-label-sm ds-muted line-clamp-1">{{ $ticket?->title ?? '-' }}</div>
                                </td>
                                <td class="ds-data-md ds-muted whitespace-nowrap">
                                    {{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                                <td>
                                    <span class="ds-badge {{ $ticket?->status === \App\Enums\TicketStatus::Resolved ? 'ds-badge-success' : 'ds-badge-info' }}">
                                        <span class="ds-dot"></span>
                                        {{ $ticket?->status?->label() ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($ticket !== null)
                                        <a href="{{ route('fault-tickets.show', $ticket) }}" class="ds-btn-secondary ds-btn-sm">
                                            Tindak lanjut
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center ds-muted py-6">Belum ada notifikasi gangguan yang masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <!-- GIS Map & Live Telemetry Ingest (lg: 8 + 4 columns) -->
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <section class="lg:col-span-8 ds-card flex flex-col gap-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="ds-headline-md">Peta sebaran &amp; kondisi lampu (GIS)</h2>
                        <span class="ds-badge ds-badge-warning">KAN-98</span>
                    </div>
                    <p class="mt-1 ds-body-md ds-muted">Klik titik tiang lampu untuk melihat koordinat, status nyala, dan detail perangkat.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 ds-label-sm">
                    <span class="ds-badge ds-badge-success"><span class="ds-dot"></span> ON 100%</span>
                    <span class="ds-badge ds-badge-warning"><span class="ds-dot"></span> Redup adaptif</span>
                    <span class="ds-badge ds-badge-danger"><span class="ds-dot"></span> Gangguan</span>
                    <span class="ds-badge ds-badge-neutral"><span class="ds-dot"></span> OFF</span>
                </div>
            </div>
            <div class="overflow-hidden border rounded-[12px]" style="border-color: var(--color-border);">
                <div id="pju-gis-map" class="h-64 sm:h-80 w-full z-10"></div>
            </div>
        </section>

        <section class="lg:col-span-4 ds-card flex flex-col gap-4">
            <div class="border-b pb-3" style="border-color: var(--color-border);">
                <span class="ds-badge ds-badge-neutral mb-2">IoT Gateway · KAN-38</span>
                <h2 class="ds-headline-md">Ingest telemetri sensor</h2>
                <p class="mt-1 ds-body-md ds-muted">
                    Kirim pembacaan cahaya, PIR, dan listrik. Arus &lt; 0,05 A saat ON otomatis mencatat tiket gangguan.
                </p>
            </div>

            <form method="POST" action="{{ route('telemetry.simulate') }}" class="flex flex-col gap-3">
                @csrf
                <div>
                    <label for="sim_lamp_id" class="ds-label">Perangkat lampu / controller</label>
                    <select id="sim_lamp_id" name="lamp_id" required class="ds-select">
                        @foreach ($allLamps as $lampItem)
                            <option value="{{ $lampItem->id }}">
                                {{ $lampItem->lamp_code }} — {{ $lampItem->controller_device_id }} ({{ $lampItem->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="sim_lux_value" class="ds-label">Cahaya (Lux)</label>
                        <input id="sim_lux_value" type="number" step="0.1" name="lux_value" value="12.0" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label for="sim_activity" class="ds-label">Aktivitas (PIR)</label>
                        <select id="sim_activity" name="activity_detected" class="ds-select">
                            <option value="1">Ada aktivitas (100%)</option>
                            <option value="0">Sepi (Redup)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="sim_voltage" class="ds-label">Tegangan (V)</label>
                        <input id="sim_voltage" type="number" step="0.1" name="voltage_volt" value="220.0" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label for="sim_current" class="ds-label">Arus (A)</label>
                        <input id="sim_current" type="number" step="0.001" name="current_ampere" value="0.450" required class="ds-input ds-tnum">
                    </div>
                </div>

                <input type="hidden" name="gateway_id" value="GW-TELU-01">

                <button type="submit" id="btn-submit-telemetry" class="ds-btn-accent w-full mt-1">
                    Kirim telemetri gateway
                </button>
            </form>
        </section>
    </div>

    <!-- Lamp Master Data Table & Real-Time Sensor Conditions -->
    <section class="ds-card flex flex-col gap-4">
        <div class="flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-center sm:justify-between" style="border-color: var(--color-border);">
            <div>
                <h2 class="ds-headline-md">Manajemen data lampu &amp; kondisi terkini</h2>
                <p class="ds-body-md ds-muted">
                    Perangkat terdaftar, lokasi GIS, pembacaan sensor BH1750, kelistrikan, dan kendali cepat.
                </p>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <label for="dashboard-lamp-search" class="sr-only">Cari kode, nama, lokasi, ID controller</label>
                <input
                    id="dashboard-lamp-search"
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari kode, lokasi, ID..."
                    class="ds-input w-full sm:w-64"
                >
                <button type="submit" class="ds-btn-primary">Filter</button>
                @if ($search !== '')
                    <a href="{{ route('dashboard') }}" class="ds-btn-secondary">Reset</a>
                @endif
            </form>
        </div>

        <!-- Mobile Cards: Manajemen Data Lampu -->
        <div class="md:hidden flex flex-col gap-3">
            @forelse ($lamps as $lamp)
                <div class="ds-card-muted flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="ds-data-md font-semibold">{{ $lamp->lamp_code }}</div>
                            <div class="ds-label-sm ds-muted ds-tnum">ID: {{ $lamp->controller_device_id }}</div>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            @if (! $lamp->is_active)
                                <span class="ds-badge ds-badge-danger"><span class="ds-dot"></span> Nonaktif</span>
                            @elseif ($lamp->power_status === 'ON')
                                <span class="ds-badge {{ $lamp->intensity_percent < 100 ? 'ds-badge-warning' : 'ds-badge-success' }}">
                                    <span class="ds-dot"></span> ON · {{ $lamp->intensity_percent }}%
                                </span>
                            @else
                                <span class="ds-badge ds-badge-neutral"><span class="ds-dot"></span> OFF · 0%</span>
                            @endif
                            @if (($lamp->unresolved_fault_tickets_count ?? 0) > 0)
                                <span class="ds-badge ds-badge-danger">Gangguan ({{ $lamp->unresolved_fault_tickets_count }})</span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <div class="ds-label-md">{{ $lamp->name }}</div>
                        <div class="ds-body-md ds-muted">{{ $lamp->location }}</div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 border-y py-2.5" style="border-color: var(--color-border);">
                        <div>
                            <div class="ds-label-sm ds-muted">Cahaya (BH1750)</div>
                            <div class="ds-data-md">{{ $lamp->lux_value }} lx</div>
                        </div>
                        <div>
                            <div class="ds-label-sm ds-muted">Aktivitas</div>
                            <div class="ds-label-sm font-semibold" style="color: {{ $lamp->activity_detected ? 'var(--color-success)' : 'var(--color-warning)' }};">
                                {{ $lamp->activity_detected ? 'Aktif' : 'Sepi' }}
                            </div>
                        </div>
                        <div>
                            <div class="ds-label-sm ds-muted">Daya / Arus</div>
                            <div class="ds-data-md">{{ $lamp->power_watt }} W · {{ $lamp->current_ampere }} A</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('lamps.power-status', $lamp) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="lux_value" value="{{ $lamp->power_status === 'ON' ? '75' : '10' }}">
                            <button type="submit" class="ds-btn-secondary ds-btn-sm w-full">
                                {{ $lamp->power_status === 'ON' ? 'Set Terang (OFF)' : 'Set Gelap (ON)' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('lamps.intensity', $lamp) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="activity_detected" value="{{ $lamp->activity_detected ? '0' : '1' }}">
                            <button type="submit" class="ds-btn-secondary ds-btn-sm w-full">
                                {{ $lamp->activity_detected ? 'Redupkan (Sepi)' : 'Terangkan (Aktif)' }}
                            </button>
                        </form>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('lamps.show', $lamp) }}" class="ds-btn-secondary ds-btn-sm flex-1">Detail</a>
                        @if (auth()->user()->isPengelola())
                            <button type="button" onclick="openEditLampModal({{ Js::from($lamp) }})" class="ds-btn-secondary ds-btn-sm flex-1">Edit</button>
                            @if ($lamp->is_active)
                                <form method="POST" action="{{ route('lamps.deactivate', $lamp) }}" class="flex-1" onsubmit="return confirm('Nonaktifkan perangkat lampu {{ $lamp->lamp_code }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ds-btn-danger ds-btn-sm w-full">Nonaktif</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('lamps.destroy', $lamp) }}" class="flex-1" onsubmit="return confirm('Hapus permanen data lampu {{ $lamp->lamp_code }} dari sistem?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ds-btn-danger ds-btn-sm w-full">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="ds-card-muted text-center ds-body-md ds-muted">Belum ada perangkat lampu terdaftar.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Manajemen Data Lampu -->
        <div class="hidden md:block ds-table-wrap">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Perangkat</th>
                        <th>Lokasi &amp; Koordinat</th>
                        <th>Status &amp; Mode</th>
                        <th>Cahaya &amp; Aktivitas</th>
                        <th class="text-right">Kelistrikan</th>
                        <th>Kendali Cepat</th>
                        <th class="text-right">Manajemen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lamps as $lamp)
                        <tr>
                            <td>
                                <div class="ds-data-md font-semibold">{{ $lamp->lamp_code }}</div>
                                <div class="ds-label-sm">{{ $lamp->name }}</div>
                                <div class="ds-label-sm ds-muted ds-tnum">ID: {{ $lamp->controller_device_id }}</div>
                            </td>
                            <td>
                                <div class="ds-body-md">{{ $lamp->location }}</div>
                                <div class="ds-label-sm ds-muted ds-tnum">
                                    {{ number_format($lamp->latitude, 5) }}, {{ number_format($lamp->longitude, 5) }}
                                </div>
                            </td>
                            <td>
                                @if (! $lamp->is_active)
                                    <span class="ds-badge ds-badge-danger"><span class="ds-dot"></span> NONAKTIF</span>
                                @elseif ($lamp->power_status === 'ON')
                                    <span class="ds-badge {{ $lamp->intensity_percent < 100 ? 'ds-badge-warning' : 'ds-badge-success' }}">
                                        <span class="ds-dot"></span> ON ({{ $lamp->intensity_percent }}%)
                                    </span>
                                @else
                                    <span class="ds-badge ds-badge-neutral"><span class="ds-dot"></span> OFF (0%)</span>
                                @endif
                                @if (($lamp->unresolved_fault_tickets_count ?? 0) > 0)
                                    <div class="mt-1">
                                        <span class="ds-badge ds-badge-danger">Gangguan ({{ $lamp->unresolved_fault_tickets_count }})</span>
                                    </div>
                                @endif
                                <div class="mt-1 ds-label-sm ds-muted">Mode: {{ $lamp->operation_mode }}</div>
                            </td>
                            <td>
                                <div class="ds-label-sm">Cahaya (BH1750): <span class="ds-tnum font-semibold">{{ $lamp->lux_value }} Lux</span></div>
                                <div class="mt-0.5 ds-label-sm">
                                    Aktivitas:
                                    <span class="font-semibold" style="color: {{ $lamp->activity_detected ? 'var(--color-success)' : 'var(--color-warning)' }};">
                                        {{ $lamp->activity_detected ? 'Terdeteksi (100%)' : 'Sepi (Redup)' }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-right ds-tnum">
                                <div class="ds-data-md">{{ $lamp->power_watt }} W</div>
                                <div class="ds-label-sm ds-muted">{{ $lamp->voltage_volt }} V · {{ $lamp->current_ampere }} A</div>
                                <div class="ds-label-sm ds-muted">{{ $lamp->last_seen_at ? $lamp->last_seen_at->diffForHumans() : 'Belum ada' }}</div>
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    <form method="POST" action="{{ route('lamps.power-status', $lamp) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="lux_value" value="{{ $lamp->power_status === 'ON' ? '75' : '10' }}">
                                        <button type="submit" class="ds-btn-secondary ds-btn-sm" title="Simulasi perubahan ambang cahaya KAN-44">
                                            {{ $lamp->power_status === 'ON' ? 'Set Terang (OFF)' : 'Set Gelap (ON)' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('lamps.intensity', $lamp) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="activity_detected" value="{{ $lamp->activity_detected ? '0' : '1' }}">
                                        <button type="submit" class="ds-btn-secondary ds-btn-sm" title="Simulasi deteksi aktivitas adaptif KAN-45">
                                            {{ $lamp->activity_detected ? 'Redupkan (Sepi)' : 'Terangkan (Aktif)' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <a href="{{ route('lamps.show', $lamp) }}" class="ds-btn-secondary ds-btn-sm">Detail</a>
                                    @if (auth()->user()->isPengelola())
                                        <button type="button" onclick="openEditLampModal({{ Js::from($lamp) }})" class="ds-btn-secondary ds-btn-sm">Edit</button>
                                        @if ($lamp->is_active)
                                            <form method="POST" action="{{ route('lamps.deactivate', $lamp) }}" onsubmit="return confirm('Nonaktifkan perangkat lampu {{ $lamp->lamp_code }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="ds-btn-danger ds-btn-sm">Nonaktifkan</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('lamps.destroy', $lamp) }}" onsubmit="return confirm('Hapus permanen data lampu {{ $lamp->lamp_code }} dari sistem?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ds-btn-danger ds-btn-sm">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center ds-muted py-8">Belum ada perangkat lampu terdaftar. Tambahkan lampu baru untuk memulai pemantauan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Operation Parameter Profiles Section -->
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <section class="lg:col-span-8 ds-card flex flex-col gap-4">
            <div class="border-b pb-3" style="border-color: var(--color-border);">
                <h2 class="ds-headline-md">Profil parameter operasi aktif</h2>
                <p class="ds-body-md ds-muted">
                    Konfigurasi ambang cahaya (Lux), histeresis, setelan redup/terang, serta periode hemat energi.
                </p>
            </div>

            <!-- Mobile Cards: Parameter Operasi -->
            <div class="md:hidden flex flex-col gap-3">
                @forelse ($operationParameters as $param)
                    <div class="ds-card-muted flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="ds-data-md font-semibold">{{ $param->lamp?->lamp_code ?? 'GLOBAL' }}</div>
                                <div class="ds-label-md">{{ $param->profile_name }}</div>
                            </div>
                            <span class="ds-badge {{ $param->is_custom ? 'ds-badge-warning' : 'ds-badge-neutral' }}">
                                {{ $param->is_custom ? 'Profil kustom' : 'Default aman' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 border-y py-2 ds-label-sm" style="border-color: var(--color-border);">
                            <div>
                                <div class="ds-muted">Ambang Lux</div>
                                <div class="ds-tnum font-semibold">&lt;{{ $param->lux_threshold }} / &gt;{{ $param->lux_threshold + $param->hysteresis_lux }}</div>
                            </div>
                            <div>
                                <div class="ds-muted">Redup / Terang</div>
                                <div class="ds-tnum font-semibold">{{ $param->dim_intensity_percent }}% / {{ $param->bright_intensity_percent }}%</div>
                            </div>
                            <div>
                                <div class="ds-muted">Hemat</div>
                                <div class="ds-tnum font-semibold">{{ $param->energy_saving_start_time }}–{{ $param->energy_saving_end_time }}</div>
                            </div>
                        </div>
                        @if (auth()->user()->isPengelola())
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" onclick="openEditParamModal({{ Js::from($param) }})" class="ds-btn-secondary ds-btn-sm">
                                    Ubah (KAN-42)
                                </button>
                                <form method="POST" action="{{ route('operation-parameters.destroy', $param) }}" onsubmit="return confirm('Reset profil parameter operasi ini ke nilai bawaan yang aman (KAN-43)?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ds-btn-danger ds-btn-sm w-full">Reset default</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="ds-card-muted text-center ds-body-md ds-muted">Belum ada profil parameter operasi.</div>
                @endforelse
            </div>

            <!-- Desktop Table: Parameter Operasi -->
            <div class="hidden md:block ds-table-wrap">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Lampu &amp; Profil</th>
                            <th>Ambang Cahaya (Lux)</th>
                            <th>Redup / Terang</th>
                            <th>Periode Hemat</th>
                            <th>Sinkronisasi</th>
                            @if (auth()->user()->isPengelola())
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($operationParameters as $param)
                            <tr>
                                <td>
                                    <div class="ds-data-md font-semibold">{{ $param->lamp?->lamp_code ?? 'GLOBAL' }}</div>
                                    <div class="ds-label-sm">{{ $param->profile_name }}</div>
                                    <span class="ds-badge mt-1 {{ $param->is_custom ? 'ds-badge-warning' : 'ds-badge-neutral' }}">
                                        {{ $param->is_custom ? 'Profil kustom' : 'Default aman' }}
                                    </span>
                                </td>
                                <td class="ds-tnum">
                                    <div class="ds-label-sm">Nyala: &lt; {{ $param->lux_threshold }} lx</div>
                                    <div class="ds-label-sm ds-muted">Mati: &gt; {{ $param->lux_threshold + $param->hysteresis_lux }} lx (+{{ $param->hysteresis_lux }} lx)</div>
                                </td>
                                <td class="ds-data-md ds-tnum">
                                    <span style="color: var(--color-warning);">{{ $param->dim_intensity_percent }}%</span>
                                    <span class="ds-muted">/</span>
                                    <span style="color: var(--color-success);">{{ $param->bright_intensity_percent }}%</span>
                                </td>
                                <td class="ds-data-md ds-tnum">
                                    {{ $param->energy_saving_start_time }} – {{ $param->energy_saving_end_time }}
                                </td>
                                <td class="ds-label-sm ds-muted ds-tnum">
                                    {{ $param->synced_to_gateway_at ? $param->synced_to_gateway_at->format('H:i:s d/m/Y') : 'Belum sinkron' }}
                                </td>
                                @if (auth()->user()->isPengelola())
                                    <td class="text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick="openEditParamModal({{ Js::from($param) }})" class="ds-btn-secondary ds-btn-sm">
                                                Ubah (KAN-42)
                                            </button>
                                            <form method="POST" action="{{ route('operation-parameters.destroy', $param) }}" onsubmit="return confirm('Reset profil parameter operasi ini ke nilai bawaan yang aman (KAN-43)?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="ds-btn-danger ds-btn-sm">Reset default</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center ds-muted py-6">Belum ada profil parameter operasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Add Operation Parameter Profile Form (KAN-40) -->
        <section class="lg:col-span-4 ds-card flex flex-col gap-4">
            <div class="border-b pb-3" style="border-color: var(--color-border);">
                <span class="ds-badge ds-badge-warning mb-2">KAN-40 · Konfigurasi</span>
                <h2 class="ds-headline-md">Setel parameter operasi</h2>
                <p class="mt-1 ds-body-md ds-muted">Atur ambang cahaya, intensitas redup/terang, dan jam hemat energi.</p>
            </div>

            @if (auth()->user()->isPengelola())
                <form method="POST" action="{{ route('operation-parameters.store') }}" class="flex flex-col gap-3">
                    @csrf
                    <div>
                        <label for="param_lamp_id" class="ds-label">Target lampu PJU</label>
                        <select id="param_lamp_id" name="lamp_id" required class="ds-select">
                            @foreach ($allLamps as $lampItem)
                                <option value="{{ $lampItem->id }}">{{ $lampItem->lamp_code }} — {{ $lampItem->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="param_profile_name" class="ds-label">Nama profil operasi</label>
                        <input id="param_profile_name" type="text" name="profile_name" required placeholder="Contoh: Profil Malam Kampus" class="ds-input">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="param_lux_threshold" class="ds-label">Ambang gelap (Lux)</label>
                            <input id="param_lux_threshold" type="number" step="0.1" name="lux_threshold" value="25" required class="ds-input ds-tnum">
                        </div>
                        <div>
                            <label for="param_hysteresis" class="ds-label">Histeresis (+Lux)</label>
                            <input id="param_hysteresis" type="number" step="0.1" name="hysteresis_lux" value="15" required class="ds-input ds-tnum">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="param_dim" class="ds-label">Redup (%)</label>
                            <input id="param_dim" type="number" name="dim_intensity_percent" value="30" min="0" max="100" required class="ds-input ds-tnum">
                        </div>
                        <div>
                            <label for="param_bright" class="ds-label">Terang (%)</label>
                            <input id="param_bright" type="number" name="bright_intensity_percent" value="100" min="1" max="100" required class="ds-input ds-tnum">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="param_start" class="ds-label">Mulai hemat</label>
                            <input id="param_start" type="time" name="energy_saving_start_time" value="22:00" required class="ds-input ds-tnum">
                        </div>
                        <div>
                            <label for="param_end" class="ds-label">Akhir hemat</label>
                            <input id="param_end" type="time" name="energy_saving_end_time" value="05:00" required class="ds-input ds-tnum">
                        </div>
                    </div>

                    <button type="submit" id="btn-save-parameter" class="ds-btn-primary w-full mt-1">
                        Simpan parameter operasi
                    </button>
                </form>
            @else
                <div class="ds-card-muted ds-body-md ds-muted">
                    Anda masuk sebagai <strong style="color: var(--color-on-surface);">Teknisi</strong>. Pengaturan parameter operasi dikhususkan bagi <strong style="color: var(--color-on-surface);">Pengelola</strong>.
                </div>
            @endif
        </section>
    </div>
</div>

@if (auth()->user()->isPengelola())
    <!-- Modal Tambah Lampu Baru (KAN-34) -->
    <div id="modal-add-lamp" class="ds-modal-backdrop fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="modal-add-lamp-title" class="ds-modal w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--color-border);">
                <h3 id="modal-add-lamp-title" class="ds-headline-md">Tambah data lampu PJU (KAN-34)</h3>
                <button type="button" aria-label="Tutup dialog" onclick="document.getElementById('modal-add-lamp').classList.add('hidden')" class="ds-icon-btn">&times;</button>
            </div>

            <form method="POST" action="{{ route('lamps.store') }}" class="mt-4 flex flex-col gap-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ds-label">Kode lampu</label>
                        <input type="text" name="lamp_code" required placeholder="PJU-TELU-005" class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label class="ds-label">ID perangkat pengendali</label>
                        <input type="text" name="controller_device_id" required placeholder="CTRL-MESH-005" class="ds-input ds-tnum">
                    </div>
                </div>

                <div>
                    <label class="ds-label">Nama tiang / titik lampu</label>
                    <input type="text" name="name" required placeholder="Tiang PJU Fakultas Informatika" class="ds-input">
                </div>

                <div>
                    <label class="ds-label">Lokasi lengkap</label>
                    <input type="text" name="location" required placeholder="Jl. Telekomunikasi Gedung Panambulai, Bandung" class="ds-input">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ds-label">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" value="-6.9732000" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label class="ds-label">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" value="107.6305000" required class="ds-input ds-tnum">
                    </div>
                </div>

                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-add-lamp').classList.add('hidden')" class="ds-btn-secondary">Batal</button>
                    <button type="submit" class="ds-btn-primary">Simpan data lampu</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Data Lampu (KAN-36) -->
    <div id="modal-edit-lamp" class="ds-modal-backdrop fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="modal-edit-lamp-title" class="ds-modal w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--color-border);">
                <h3 id="modal-edit-lamp-title" class="ds-headline-md">Ubah data lampu (KAN-36)</h3>
                <button type="button" aria-label="Tutup dialog" onclick="document.getElementById('modal-edit-lamp').classList.add('hidden')" class="ds-icon-btn">&times;</button>
            </div>

            <form id="form-edit-lamp" method="POST" action="" class="mt-4 flex flex-col gap-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ds-label">Kode lampu</label>
                        <input id="edit_lamp_code" type="text" name="lamp_code" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label class="ds-label">ID perangkat pengendali</label>
                        <input id="edit_controller_id" type="text" name="controller_device_id" required class="ds-input ds-tnum">
                    </div>
                </div>

                <div>
                    <label class="ds-label">Nama tiang / titik lampu</label>
                    <input id="edit_name" type="text" name="name" required class="ds-input">
                </div>

                <div>
                    <label class="ds-label">Lokasi lengkap</label>
                    <input id="edit_location" type="text" name="location" required class="ds-input">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ds-label">Latitude</label>
                        <input id="edit_latitude" type="number" step="0.0000001" name="latitude" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label class="ds-label">Longitude</label>
                        <input id="edit_longitude" type="number" step="0.0000001" name="longitude" required class="ds-input ds-tnum">
                    </div>
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 ds-body-md cursor-pointer">
                        <input id="edit_is_active" type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded" style="accent-color: var(--color-accent-strong);">
                        <span class="font-medium">Perangkat lampu aktif beroperasi</span>
                    </label>
                </div>

                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-edit-lamp').classList.add('hidden')" class="ds-btn-secondary">Batal</button>
                    <button type="submit" class="ds-btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Parameter Operasi (KAN-42) -->
    <div id="modal-edit-param" class="ds-modal-backdrop fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="modal-edit-param-title" class="ds-modal w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--color-border);">
                <h3 id="modal-edit-param-title" class="ds-headline-md">Ubah parameter operasi (KAN-42)</h3>
                <button type="button" aria-label="Tutup dialog" onclick="document.getElementById('modal-edit-param').classList.add('hidden')" class="ds-icon-btn">&times;</button>
            </div>

            <form id="form-edit-param" method="POST" action="" class="mt-4 flex flex-col gap-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="ds-label">Nama profil operasi</label>
                    <input id="edit_param_profile_name" type="text" name="profile_name" required class="ds-input">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ds-label">Ambang cahaya gelap (Lux)</label>
                        <input id="edit_param_lux" type="number" step="0.1" name="lux_threshold" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label class="ds-label">Histeresis (+Lux)</label>
                        <input id="edit_param_hysteresis" type="number" step="0.1" name="hysteresis_lux" required class="ds-input ds-tnum">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ds-label">Intensitas redup (%)</label>
                        <input id="edit_param_dim" type="number" min="0" max="100" name="dim_intensity_percent" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label class="ds-label">Intensitas terang (%)</label>
                        <input id="edit_param_bright" type="number" min="1" max="100" name="bright_intensity_percent" required class="ds-input ds-tnum">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ds-label">Mulai hemat energi</label>
                        <input id="edit_param_start" type="time" name="energy_saving_start_time" required class="ds-input ds-tnum">
                    </div>
                    <div>
                        <label class="ds-label">Akhir hemat energi</label>
                        <input id="edit_param_end" type="time" name="energy_saving_end_time" required class="ds-input ds-tnum">
                    </div>
                </div>

                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-edit-param').classList.add('hidden')" class="ds-btn-secondary">Batal</button>
                    <button type="submit" class="ds-btn-primary">Perbarui &amp; sinkronkan</button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
    const initialLamps = {{ Js::from($allLamps) }};
    let mapInstance = null;
    let markerLayerGroup = null;

    function getDsToken(name, fallback) {
        const val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return val || fallback;
    }

    function initSmartPjuMap() {
        const mapContainer = document.getElementById('pju-gis-map');
        if (!mapContainer || typeof L === 'undefined') {
            return;
        }

        mapInstance = L.map('pju-gis-map').setView([-6.9730, 107.6308], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap Smart-PJU'
        }).addTo(mapInstance);

        markerLayerGroup = L.layerGroup().addTo(mapInstance);
        renderLampMarkers(initialLamps, true);
    }

    function renderLampMarkers(lamps, fitBounds = false) {
        if (!markerLayerGroup) {
            return;
        }
        markerLayerGroup.clearLayers();

        const bounds = [];
        const colorSuccess = getDsToken('--color-success', '#15803D');
        const colorAccent = getDsToken('--color-accent', '#F05A2C');
        const colorDanger = getDsToken('--color-danger', '#B91C1C');
        const colorMuted = getDsToken('--color-on-surface-muted', '#666660');
        const colorInk = getDsToken('--color-primary', '#1F1F17');

        lamps.forEach((lamp) => {
            const lat = Number(lamp.latitude);
            const lng = Number(lamp.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return;
            }
            bounds.push([lat, lng]);

            let color = colorMuted;
            let statusLabel = 'OFF / Nonaktif';
            const activeFaults = lamp.unresolved_fault_tickets_count ?? 0;
            if (lamp.has_active_fault || activeFaults > 0) {
                color = colorDanger;
                statusLabel = 'Gangguan';
            } else if (lamp.is_active && lamp.power_status === 'ON') {
                color = lamp.intensity_percent < 100 ? colorAccent : colorSuccess;
                statusLabel = lamp.intensity_percent < 100 ? 'Redup Adaptif' : 'Menyala (ON)';
            }

            const marker = L.circleMarker([lat, lng], {
                radius: 9,
                fillColor: color,
                color: colorInk,
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            });

            const faultBadge = activeFaults > 0
                ? `<div style="font-size:12px;color:${colorDanger};font-weight:600;margin-top:4px;">Indikasi Gangguan: ${activeFaults} tiket aktif</div>`
                : '';

            const detailUrl = lamp.detail_url || `/lamps/${lamp.id}`;

            marker.bindPopup(`
                <div style="min-width:210px;font-family:Inter,system-ui,sans-serif;">
                    <div style="font-weight:600;font-size:14px;">${lamp.lamp_code} — ${lamp.name}</div>
                    <div style="font-size:12px;opacity:0.75;margin-bottom:6px;">${lamp.location}</div>
                    <div style="font-size:12px;font-variant-numeric:tabular-nums;"><strong>Koordinat:</strong> ${lat.toFixed(5)}, ${lng.toFixed(5)}</div>
                    <div style="font-size:12px;font-variant-numeric:tabular-nums;"><strong>Controller:</strong> ${lamp.controller_device_id}</div>
                    <div style="font-size:12px;"><strong>Status:</strong> ${statusLabel} (${lamp.power_status}, ${lamp.intensity_percent}%)</div>
                    <div style="font-size:12px;font-variant-numeric:tabular-nums;"><strong>Cahaya (BH1750):</strong> ${lamp.lux_value} Lux</div>
                    <div style="font-size:12px;font-variant-numeric:tabular-nums;"><strong>Daya:</strong> ${lamp.power_watt} W (${lamp.current_ampere} A)</div>
                    ${faultBadge}
                    <div style="margin-top:8px;padding-top:6px;border-top:1px solid var(--color-border);">
                        <a href="${detailUrl}" style="display:inline-block;font-size:12px;font-weight:600;color:var(--color-accent-strong);text-decoration:none;">
                            Lihat detail perangkat &rarr;
                        </a>
                    </div>
                </div>
            `);

            marker.addTo(markerLayerGroup);
        });

        if (fitBounds && mapInstance && bounds.length > 0) {
            mapInstance.fitBounds(bounds, { padding: [30, 30], maxZoom: 17 });
        }
    }

    async function refreshRealtimeMonitoring() {
        try {
            const response = await fetch('{{ route("monitoring.status") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) {
                return;
            }
            const payload = await response.json();
            if (payload.meta) {
                document.getElementById('stat-total-lamps').textContent = payload.meta.total_lamps;
                document.getElementById('stat-active-lamps').textContent = payload.meta.active_lamps;
                document.getElementById('stat-lamps-on').textContent = payload.meta.lamps_on;
                document.getElementById('stat-total-watt').textContent = Number(payload.meta.total_power_watt).toFixed(1);
            }
            if (Array.isArray(payload.data)) {
                renderLampMarkers(payload.data);
            }
        } catch (error) {
            console.error('Failed to refresh monitoring data:', error);
        }
    }

    function openEditLampModal(lamp) {
        const form = document.getElementById('form-edit-lamp');
        form.action = `/lamps/${lamp.id}`;
        document.getElementById('edit_lamp_code').value = lamp.lamp_code;
        document.getElementById('edit_controller_id').value = lamp.controller_device_id;
        document.getElementById('edit_name').value = lamp.name;
        document.getElementById('edit_location').value = lamp.location;
        document.getElementById('edit_latitude').value = lamp.latitude;
        document.getElementById('edit_longitude').value = lamp.longitude;
        document.getElementById('edit_is_active').checked = Boolean(lamp.is_active);
        document.getElementById('modal-edit-lamp').classList.remove('hidden');
    }

    function openEditParamModal(param) {
        const form = document.getElementById('form-edit-param');
        form.action = `/operation-parameters/${param.id}`;
        document.getElementById('edit_param_profile_name').value = param.profile_name;
        document.getElementById('edit_param_lux').value = param.lux_threshold;
        document.getElementById('edit_param_hysteresis').value = param.hysteresis_lux;
        document.getElementById('edit_param_dim').value = param.dim_intensity_percent;
        document.getElementById('edit_param_bright').value = param.bright_intensity_percent;
        document.getElementById('edit_param_start').value = param.energy_saving_start_time;
        document.getElementById('edit_param_end').value = param.energy_saving_end_time;
        document.getElementById('modal-edit-param').classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', initSmartPjuMap);
</script>
@endpush
@endsection
