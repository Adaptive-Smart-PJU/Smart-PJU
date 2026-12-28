@extends('layouts.app', ['title' => 'Dashboard Monitoring Smart-PJU'])

@section('content')
<div class="flex flex-col gap-7">
    <!-- Header & Real-time Status Banner -->
    <div class="flex flex-col gap-4 border-b-[1.5px] border-[#0B192C] pb-5 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="pju-eyebrow-pill mb-2.5">
                DASHBOARD OPERASIONAL · SMART-PJU
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0B192C]">Dashboard Monitoring &amp; Kendali Smart-PJU</h1>
            <p class="mt-1 text-sm text-[#475569]">
                Pemantauan kondisi lampu real-time, telemetri sensor Gateway, dan manajemen parameter operasi adaptif
            </p>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full md:w-auto">
            <button
                type="button"
                id="btn-refresh-monitoring"
                onclick="refreshRealtimeMonitoring()"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 border-[1.5px] border-[#0B192C] bg-white px-3 sm:px-4 py-2.5 font-mono text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F8FAFC] transition cursor-pointer"
            >
                <span class="h-2 w-2 rounded-full bg-[#059669] animate-pulse"></span>
                <span id="realtime-sync-label">Sinkronisasi Real-Time</span>
            </button>
            @if (auth()->user()->isPengelola())
                <a
                    href="{{ route('energy-recaps.index') }}"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 border-[1.5px] border-[#0B192C] bg-[#FBBF24] px-3 sm:px-4 py-2.5 font-mono text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F59E0B] transition"
                >
                    Rekap Energi (KAN-57)
                </a>
                <button
                    type="button"
                    id="btn-open-add-lamp"
                    onclick="document.getElementById('modal-add-lamp').classList.remove('hidden')"
                    class="w-full sm:w-auto bg-[#C41E22] border-[1.5px] border-[#C41E22] px-3 sm:px-4 py-2.5 font-mono text-[11px] sm:text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                >
                    + Tambah Lampu (KAN-34)
                </button>
            @endif
        </div>
    </div>

    <!-- Real-Time KPI Summary Cards (KAN-39) -->
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#0B192C] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Total Lampu</span>
                <span class="bg-[#0B192C] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-white">KAN-35</span>
            </div>
            <div id="stat-total-lamps" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">{{ $stats['total_lamps'] }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">
                <span id="stat-active-lamps" class="font-bold text-[#059669]">{{ $stats['active_lamps'] }}</span> aktif beroperasi
            </div>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#059669] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Menyala (ON)</span>
                <span class="bg-[#ECFDF5] border border-[#059669] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-[#059669]">KAN-44</span>
            </div>
            <div id="stat-lamps-on" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#059669]">{{ $stats['lamps_on'] }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Otomatis histeresis</div>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#FBBF24] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Redup Adaptif</span>
                <span class="bg-[#FBBF24] border border-[#0B192C] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-[#0B192C]">KAN-45</span>
            </div>
            <div id="stat-lamps-dimmed" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#B45309]">{{ $stats['lamps_dimmed'] }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Hemat energi sepi</div>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#C41E22] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Beban Daya</span>
                <span class="bg-[#FEF2F2] border border-[#C41E22] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-[#C41E22]">KAN-39</span>
            </div>
            <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">
                <span id="stat-total-watt">{{ number_format($stats['total_power_watt'], 1) }}</span> <span class="text-sm sm:text-lg font-semibold text-[#64748B]">W</span>
            </div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">
                <span id="stat-lamps-online" class="font-bold text-[#0B192C]">{{ $stats['lamps_online'] }}</span> node online
                <span id="stat-lamps-offline-wrap" class="{{ ($stats['lamps_offline'] ?? 0) > 0 ? '' : 'hidden' }}">
                    · <span id="stat-lamps-offline" class="font-bold text-[#C41E22]">{{ $stats['lamps_offline'] ?? 0 }} offline</span>
                </span>
            </div>
        </div>
    </div>

    @if (auth()->user()->isTeknisi())
        <!-- Panel Notifikasi Gangguan Masuk untuk Teknisi (KAN-49 / KF-10) -->
        <section id="panel-technician-notifications" class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#C41E22] bg-white p-5 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-3.5">
                <div>
                    <div class="flex items-center gap-2 mb-1.5">
                        <span class="bg-[#C41E22] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-white">
                            KAN-49 • Prioritas Penanganan Teknisi
                        </span>
                        @if (($faultNotificationSummary['critical_high'] ?? 0) > 0)
                            <span class="inline-flex items-center border border-[#C41E22] bg-[#FEF2F2] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#C41E22]">
                                {{ $faultNotificationSummary['critical_high'] }} Prioritas Tinggi/Kritis
                            </span>
                        @endif
                    </div>
                    <h2 class="text-base font-extrabold text-[#0B192C]">Notifikasi Gangguan Masuk</h2>
                    <p class="text-xs text-[#475569]">Daftar peringatan gangguan terbaru diurutkan berdasarkan urgensi agar teknisi dapat memprioritaskan lokasi penanganan segera</p>
                </div>
                <a href="{{ route('fault-notifications.index') }}" id="btn-view-all-notifications" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-[#FBBF24] px-3.5 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F59E0B] transition">
                    Lihat Semua Notifikasi ({{ $faultNotificationSummary['total'] ?? 0 }})
                </a>
            </div>

            @php
                $severityBadges = [
                    'CRITICAL' => 'bg-[#C41E22] text-white border-[#C41E22]',
                    'HIGH' => 'bg-[#FEF2F2] text-[#C41E22] border-[#C41E22]',
                    'MEDIUM' => 'bg-[#FEF3C7] text-[#B45309] border-[#F59E0B]',
                    'LOW' => 'bg-[#F1F5F9] text-[#475569] border-[#94A3B8]',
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
                    <div class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-3.5 flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $severityBadges[$ticket?->severity ?? 'MEDIUM'] ?? $severityBadges['MEDIUM'] }}">
                                {{ $ticket?->severity ?? 'MEDIUM' }}
                            </span>
                            <span class="inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $ticket?->status === \App\Enums\TicketStatus::Resolved ? 'bg-[#ECFDF5] border-[#059669] text-[#059669]' : 'bg-[#EFF6FF] border-[#0B192C] text-[#0B192C]' }}">
                                {{ $ticket?->status?->label() ?? '-' }}
                            </span>
                        </div>
                        <div>
                            <div class="font-mono text-xs font-bold text-[#0B192C]">{{ $lamp?->lamp_code ?? '-' }} • {{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}</div>
                            <div class="text-xs font-bold text-[#0B192C] mt-0.5">{{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}</div>
                            <div class="text-xs text-[#475569]">{{ $lamp?->location ?? '-' }}</div>
                        </div>
                        @if ($ticket !== null)
                            <a href="{{ route('fault-tickets.show', $ticket) }}" class="mt-1 inline-flex w-full items-center justify-center border-[1.5px] border-[#0B192C] bg-white px-3 py-2 font-mono text-xs font-bold text-[#0B192C]">
                                Tindak Lanjut &rarr;
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="border border-[#CBD5E1] p-4 text-center text-xs text-[#64748B]">Belum ada notifikasi gangguan yang masuk.</div>
                @endforelse
            </div>

            <!-- Desktop Table: Notifikasi Gangguan -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                        <tr>
                            <th class="px-3 py-2.5">Prioritas</th>
                            <th class="px-3 py-2.5">Kode Lampu &amp; Lokasi</th>
                            <th class="px-3 py-2.5">Jenis Gangguan</th>
                            <th class="px-3 py-2.5">Waktu</th>
                            <th class="px-3 py-2.5">Status Tiket</th>
                            <th class="px-3 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($faultNotifications as $notification)
                            @php
                                $ticket = $notification->faultTicket;
                                $lamp = $ticket?->lamp;
                                $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                                $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
                            @endphp
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-3 py-3">
                                    <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $severityBadges[$ticket?->severity ?? 'MEDIUM'] ?? $severityBadges['MEDIUM'] }}">
                                        {{ $ticket?->severity ?? 'MEDIUM' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-mono font-bold text-[#0B192C]">{{ $lamp?->lamp_code ?? '-' }}</div>
                                    <div class="text-xs text-[#475569]">{{ $lamp?->location ?? '-' }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="text-xs font-bold text-[#0B192C]">{{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}</div>
                                    <div class="text-xs text-[#64748B] line-clamp-1">{{ $ticket?->title ?? '-' }}</div>
                                </td>
                                <td class="px-3 py-3 font-mono text-xs text-[#475569] whitespace-nowrap">
                                    {{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $ticket?->status === \App\Enums\TicketStatus::Resolved ? 'bg-[#ECFDF5] border-[#059669] text-[#059669]' : 'bg-[#EFF6FF] border-[#0B192C] text-[#0B192C]' }}">
                                        {{ $ticket?->status?->label() ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    @if ($ticket !== null)
                                        <a href="{{ route('fault-tickets.show', $ticket) }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-xs font-bold text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                                            Tindak Lanjut &rarr;
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-6 text-center text-xs text-[#64748B]">Belum ada notifikasi gangguan yang masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <!-- GIS Map & Live Telemetry Simulator (KAN-39, KAN-98, KAN-38, KAN-44, KAN-45, KAN-46) -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Interactive GIS Map (KAN-39, KAN-98) -->
        <div class="lg:col-span-2 relative border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-5 flex flex-col gap-3 pju-dot-grid">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-white border border-[#CBD5E1] p-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-extrabold text-[#0B192C]">Peta Sebaran &amp; Kondisi Lampu Real-Time (GIS)</h2>
                        <span class="bg-[#FEF3C7] border border-[#D97706] px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#B45309]">KAN-98</span>
                    </div>
                    <p class="text-xs text-[#475569]">Klik titik tiang lampu untuk melihat koordinat, status nyala, intensitas, serta tautan detail perangkat (KAN-39, KAN-98)</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 font-mono text-[11px] font-semibold">
                    <span class="inline-flex items-center gap-1.5 text-[#059669]"><span class="h-2.5 w-2.5 rounded-full bg-[#059669]"></span> ON (100%)</span>
                    <span class="inline-flex items-center gap-1.5 text-[#B45309]"><span class="h-2.5 w-2.5 rounded-full bg-[#F59E0B]"></span> Redup Adaptif</span>
                    <span class="inline-flex items-center gap-1.5 text-[#C41E22]"><span class="h-2.5 w-2.5 rounded-full bg-[#C41E22]"></span> Gangguan (KAN-46)</span>
                    <span class="inline-flex items-center gap-1.5 text-[#64748B]"><span class="h-2.5 w-2.5 rounded-full bg-[#64748B]"></span> OFF / Nonaktif</span>
                </div>
            </div>
            <div class="relative border-[1.5px] border-[#0B192C] bg-white">
                <div id="pju-gis-map" class="h-64 sm:h-80 w-full z-10"></div>
                <div class="pju-stamp absolute bottom-2 right-2 z-20 pointer-events-none">
                    GIS · LEAFLET LIVE
                </div>
            </div>
        </div>

        <!-- Gateway Telemetry & Adaptive Controller Panel (KAN-38, KAN-44, KAN-45, KAN-46) -->
        <div class="border-[1.5px] border-[#0B192C] bg-white p-5 flex flex-col gap-4">
            <div class="border-b border-[#E2E8F0] pb-3">
                <span class="inline-block bg-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-[#FBBF24] mb-1.5">
                    IoT Gateway &amp; Controller Node
                </span>
                <h2 class="text-base font-extrabold text-[#0B192C]">Ingest Telemetri Sensor &amp; Kendali Adaptif</h2>
                <p class="text-xs text-[#475569] mt-0.5">Kirim pembacaan sensor cahaya, aktivitas PIR, dan kelistrikan melalui Gateway. Arus &lt; 0.05 A saat ON otomatis mencatat tiket gangguan (KAN-38, KAN-44, KAN-45, KAN-46)</p>
            </div>

            <form method="POST" action="{{ route('telemetry.simulate') }}" class="flex flex-col gap-3">
                @csrf
                <div>
                    <label for="sim_lamp_id" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Pilih Perangkat Lampu / Controller</label>
                    <select id="sim_lamp_id" name="lamp_id" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        @foreach ($allLamps as $lampItem)
                            <option value="{{ $lampItem->id }}">
                                {{ $lampItem->lamp_code }} — {{ $lampItem->controller_device_id }} ({{ $lampItem->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="sim_lux_value" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Sensor Cahaya (Lux)</label>
                        <input id="sim_lux_value" type="number" step="0.1" name="lux_value" value="12.0" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label for="sim_activity" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Deteksi Aktivitas (PIR)</label>
                        <select id="sim_activity" name="activity_detected" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                            <option value="1">Ada Aktivitas (Terang 100%)</option>
                            <option value="0">Sepi / Tanpa Aktivitas (Redup)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="sim_voltage" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Tegangan (Volt)</label>
                        <input id="sim_voltage" type="number" step="0.1" name="voltage_volt" value="220.0" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label for="sim_current" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Arus Listrik (Ampere)</label>
                        <input id="sim_current" type="number" step="0.001" name="current_ampere" value="0.450" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <input type="hidden" name="gateway_id" value="GW-TELU-01">

                <button type="submit" id="btn-submit-telemetry" class="mt-1 w-full bg-[#C41E22] px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer">
                    Kirim Payload Telemetri via Gateway (KAN-38)
                </button>
            </form>
        </div>
    </div>

    <!-- Lamp Master Data Table & Real-Time Sensor Conditions (KAN-34, KAN-35, KAN-36, KAN-37, KAN-39, KAN-44, KAN-45) -->
    <div class="border-[1.5px] border-[#0B192C] bg-white p-6 flex flex-col gap-4">
        <div class="flex flex-col gap-3 border-b border-[#E2E8F0] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-extrabold text-[#0B192C]">Manajemen Data Lampu &amp; Monitoring Kondisi Terkini</h2>
                <p class="text-xs text-[#475569]">
                    Daftar perangkat lampu terdaftar beserta lokasi, ID perangkat pengendali, sensor cahaya/arus, serta aksi cepat (KAN-34 s/d KAN-39, KAN-44, KAN-45)
                </p>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari kode, nama, lokasi, ID controller..."
                    class="border-[1.5px] border-[#CBD5E1] bg-white px-3.5 py-2 text-xs text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                >
                <button type="submit" class="border-[1.5px] border-[#0B192C] bg-[#0B192C] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#1E293B] cursor-pointer">
                    Filter
                </button>
                @if ($search !== '')
                    <a href="{{ route('dashboard') }}" class="font-mono text-xs font-bold text-[#C41E22] hover:underline px-1">Reset</a>
                @endif
            </form>
        </div>

        <!-- Mobile Cards: Manajemen Data Lampu -->
        <div class="md:hidden flex flex-col gap-3">
            @forelse ($lamps as $lamp)
                <div data-lamp-card="{{ $lamp->id }}" class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-3.5 flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-mono text-sm font-extrabold text-[#0B192C]">{{ $lamp->lamp_code }}</div>
                            <div class="font-mono text-[11px] text-[#64748B]">ID: {{ $lamp->controller_device_id }}</div>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            @if (! $lamp->is_active)
                                <span data-field="power-badge" class="inline-flex border border-[#C41E22] bg-[#FEF2F2] px-2 py-0.5 font-mono text-[10px] font-bold text-[#C41E22]">NONAKTIF</span>
                            @elseif ($lamp->power_status === 'ON')
                                <span data-field="power-badge" class="inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $lamp->intensity_percent < 100 ? 'bg-[#FEF3C7] text-[#B45309] border-[#F59E0B]' : 'bg-[#ECFDF5] text-[#059669] border-[#059669]' }}">ON • {{ $lamp->intensity_percent }}%</span>
                            @else
                                <span data-field="power-badge" class="inline-flex border border-[#CBD5E1] bg-[#F1F5F9] px-2 py-0.5 font-mono text-[10px] font-bold text-[#475569]">OFF • 0%</span>
                            @endif
                            <span data-field="fault-badge" class="{{ ($lamp->unresolved_fault_tickets_count ?? 0) > 0 ? 'inline-flex' : 'hidden' }} bg-[#C41E22] px-2 py-0.5 font-mono text-[10px] font-bold text-white">GANGGUAN ({{ $lamp->unresolved_fault_tickets_count ?? 0 }})</span>
                            @if ($lamp->connectivity_status === 'OFFLINE')
                                <span data-field="connectivity-badge" class="inline-flex border border-[#C41E22] bg-[#FEF2F2] px-2 py-0.5 font-mono text-[10px] font-bold text-[#C41E22]">OFFLINE</span>
                            @else
                                <span data-field="connectivity-badge" class="inline-flex border border-[#059669] bg-[#ECFDF5] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]">ONLINE</span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-bold text-[#0B192C]">{{ $lamp->name }}</div>
                        <div class="text-xs text-[#475569]">{{ $lamp->location }}</div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 border-y border-[#CBD5E1] py-2 text-[11px]">
                        <div>
                            <div class="font-mono uppercase text-[#64748B]">Cahaya (BH1750)</div>
                            <div data-field="lux" class="font-mono font-bold text-[#0B192C]">{{ $lamp->lux_value }} lx</div>
                        </div>
                        <div>
                            <div class="font-mono uppercase text-[#64748B]">Aktivitas</div>
                            <div data-field="activity" class="font-bold {{ $lamp->activity_detected ? 'text-[#059669]' : 'text-[#B45309]' }}">{{ $lamp->activity_detected ? 'Aktif' : 'Sepi' }}</div>
                        </div>
                        <div>
                            <div class="font-mono uppercase text-[#64748B]">Daya / Arus</div>
                            <div data-field="electrical" class="font-mono font-bold text-[#C41E22]">{{ $lamp->power_watt }} W / {{ $lamp->current_ampere }} A</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('lamps.power-status', $lamp) }}">
                            @csrf
                            @method('PATCH')
                            <input data-field="toggle-power-input" type="hidden" name="lux_value" value="{{ $lamp->power_status === 'ON' ? '75' : '10' }}">
                            <button data-field="toggle-power-btn" type="submit" class="w-full border border-[#0B192C] bg-white px-2.5 py-2 font-mono text-[11px] font-bold text-[#0B192C] cursor-pointer">
                                {{ $lamp->power_status === 'ON' ? 'Set Terang (OFF)' : 'Set Gelap (ON)' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('lamps.intensity', $lamp) }}">
                            @csrf
                            @method('PATCH')
                            <input data-field="toggle-intensity-input" type="hidden" name="activity_detected" value="{{ $lamp->activity_detected ? '0' : '1' }}">
                            <button data-field="toggle-intensity-btn" type="submit" class="w-full border border-[#CBD5E1] bg-white px-2.5 py-2 font-mono text-[11px] font-bold text-[#0B192C] cursor-pointer">
                                {{ $lamp->activity_detected ? 'Redupkan (Sepi)' : 'Terangkan (Aktif)' }}
                            </button>
                        </form>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('lamps.show', $lamp) }}" class="flex-1 inline-flex items-center justify-center border border-[#0B192C] bg-white px-2.5 py-2 font-mono text-xs font-bold text-[#0B192C]">
                            Detail
                        </a>
                        @if (auth()->user()->isPengelola())
                            <button type="button" onclick="openEditLampModal({{ Js::from($lamp) }})" class="flex-1 border border-[#0B192C] bg-[#FBBF24] px-2.5 py-2 font-mono text-xs font-bold text-[#0B192C] cursor-pointer">
                                Edit
                            </button>
                            @if ($lamp->is_active)
                                <form method="POST" action="{{ route('lamps.deactivate', $lamp) }}" class="flex-1" onsubmit="return confirm('Nonaktifkan perangkat lampu {{ $lamp->lamp_code }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="w-full border border-[#C41E22] bg-white px-2.5 py-2 font-mono text-xs font-bold text-[#C41E22] cursor-pointer">
                                        Nonaktif
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('lamps.destroy', $lamp) }}" class="flex-1" onsubmit="return confirm('Hapus permanen data lampu {{ $lamp->lamp_code }} dari sistem?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full border border-[#C41E22] bg-[#C41E22] px-2.5 py-2 font-mono text-xs font-bold text-white cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="border border-[#CBD5E1] p-6 text-center text-xs text-[#64748B]">Belum ada perangkat lampu terdaftar.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Manajemen Data Lampu -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                    <tr>
                        <th class="px-3.5 py-3">Kode &amp; Perangkat</th>
                        <th class="px-3.5 py-3">Lokasi &amp; Koordinat</th>
                        <th class="px-3.5 py-3">Status &amp; Mode</th>
                        <th class="px-3.5 py-3">Sensor Cahaya &amp; Aktivitas</th>
                        <th class="px-3.5 py-3">Kelistrikan &amp; Update</th>
                        <th class="px-3.5 py-3">Kendali Cepat (KAN-44/45)</th>
                        <th class="px-3.5 py-3 text-right">Manajemen (KAN-35/36/37)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($lamps as $lamp)
                        <tr data-lamp-row="{{ $lamp->id }}" class="hover:bg-[#F8FAFC]">
                            <td class="px-3.5 py-3.5">
                                <div class="font-mono font-bold text-[#0B192C]">{{ $lamp->lamp_code }}</div>
                                <div class="font-semibold text-[#0B192C] text-xs">{{ $lamp->name }}</div>
                                <div class="mt-0.5 font-mono text-[11px] text-[#64748B]">ID: {{ $lamp->controller_device_id }}</div>
                            </td>
                            <td class="px-3.5 py-3.5">
                                <div class="text-xs text-[#0B192C]">{{ $lamp->location }}</div>
                                <div class="mt-0.5 font-mono text-[11px] text-[#64748B]">
                                    {{ number_format($lamp->latitude, 5) }}, {{ number_format($lamp->longitude, 5) }}
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5">
                                @if (! $lamp->is_active)
                                    <span data-field="power-badge" class="inline-flex items-center border border-[#C41E22] bg-[#FEF2F2] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#C41E22]">
                                        NONAKTIF
                                    </span>
                                @elseif ($lamp->power_status === 'ON')
                                    <span data-field="power-badge" class="inline-flex items-center border px-2.5 py-0.5 font-mono text-[11px] font-bold {{ $lamp->intensity_percent < 100 ? 'bg-[#FEF3C7] text-[#B45309] border-[#F59E0B]' : 'bg-[#ECFDF5] text-[#059669] border-[#059669]' }}">
                                        ON • {{ $lamp->intensity_percent }}%
                                    </span>
                                @else
                                    <span data-field="power-badge" class="inline-flex items-center border border-[#CBD5E1] bg-[#F1F5F9] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#475569]">
                                        OFF • 0%
                                    </span>
                                @endif
                                <div class="mt-1 {{ ($lamp->unresolved_fault_tickets_count ?? 0) > 0 ? '' : 'hidden' }}" data-field="fault-wrap">
                                    <span data-field="fault-badge" class="inline-flex items-center bg-[#C41E22] px-2 py-0.5 font-mono text-[10px] font-bold text-white">
                                        GANGGUAN ({{ $lamp->unresolved_fault_tickets_count ?? 0 }})
                                    </span>
                                </div>
                                <div class="mt-1">
                                    @if ($lamp->connectivity_status === 'OFFLINE')
                                        <span data-field="connectivity-badge" class="inline-flex items-center border border-[#C41E22] bg-[#FEF2F2] px-2 py-0.5 font-mono text-[10px] font-bold text-[#C41E22]">
                                            OFFLINE
                                        </span>
                                    @else
                                        <span data-field="connectivity-badge" class="inline-flex items-center border border-[#059669] bg-[#ECFDF5] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]">
                                            ONLINE
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1 font-mono text-[11px] text-[#64748B]">
                                    Mode: <span class="font-bold text-[#0B192C]">{{ $lamp->operation_mode }}</span>
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5 text-xs">
                                <div class="text-[#475569]">Cahaya (BH1750): <span data-field="lux" class="font-mono font-bold text-[#0B192C]">{{ $lamp->lux_value }} Lux</span></div>
                                <div class="mt-0.5 text-[#475569]">
                                    Aktivitas:
                                    <span data-field="activity" class="{{ $lamp->activity_detected ? 'text-[#059669] font-bold' : 'text-[#B45309] font-semibold' }}">
                                        {{ $lamp->activity_detected ? 'Terdeteksi (100%)' : 'Sepi (Redup)' }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5 text-xs">
                                <div data-field="electrical" class="font-mono text-[#0B192C]">{{ $lamp->voltage_volt }} V • {{ $lamp->current_ampere }} A</div>
                                <div data-field="power-watt" class="font-mono font-bold text-[#C41E22]">{{ $lamp->power_watt }} W</div>
                                <div data-field="last-seen" class="text-[11px] text-[#64748B]">
                                    Update: {{ $lamp->last_seen_at ? $lamp->last_seen_at->diffForHumans() : 'Belum ada' }}
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    <!-- KAN-44 Quick Hysteresis Lux Toggle -->
                                    <form method="POST" action="{{ route('lamps.power-status', $lamp) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input data-field="toggle-power-input" type="hidden" name="lux_value" value="{{ $lamp->power_status === 'ON' ? '75' : '10' }}">
                                        <button data-field="toggle-power-btn" type="submit" class="border border-[#0B192C] bg-white px-2.5 py-1 font-mono text-[11px] font-bold text-[#0B192C] hover:bg-[#FBBF24] transition cursor-pointer" title="Simulasi perubahan ambang cahaya KAN-44">
                                            {{ $lamp->power_status === 'ON' ? 'Set Terang (OFF)' : 'Set Gelap (ON)' }}
                                        </button>
                                    </form>

                                    <!-- KAN-45 Quick Adaptive Dimming Toggle -->
                                    <form method="POST" action="{{ route('lamps.intensity', $lamp) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input data-field="toggle-intensity-input" type="hidden" name="activity_detected" value="{{ $lamp->activity_detected ? '0' : '1' }}">
                                        <button data-field="toggle-intensity-btn" type="submit" class="border border-[#CBD5E1] bg-[#F8FAFC] px-2.5 py-1 font-mono text-[11px] font-bold text-[#0B192C] hover:border-[#0B192C] transition cursor-pointer" title="Simulasi deteksi aktivitas adaptif KAN-45">
                                            {{ $lamp->activity_detected ? 'Redupkan (Sepi)' : 'Terangkan (Aktif)' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <a href="{{ route('lamps.show', $lamp) }}" class="inline-flex items-center gap-1 whitespace-nowrap border border-[#0B192C] bg-white px-2.5 py-1 font-mono text-xs font-bold text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                                        Detail
                                    </a>
                                    @if (auth()->user()->isPengelola())
                                        <button
                                            type="button"
                                            onclick="openEditLampModal({{ Js::from($lamp) }})"
                                            class="border border-[#0B192C] bg-[#FBBF24] px-2.5 py-1 font-mono text-xs font-bold text-[#0B192C] hover:bg-[#F59E0B] cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        @if ($lamp->is_active)
                                            <form method="POST" action="{{ route('lamps.deactivate', $lamp) }}" onsubmit="return confirm('Nonaktifkan perangkat lampu {{ $lamp->lamp_code }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-[#C41E22] bg-white px-2.5 py-1 font-mono text-xs font-bold text-[#C41E22] hover:bg-[#FEF2F2] cursor-pointer">
                                                    Nonaktifkan
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('lamps.destroy', $lamp) }}" onsubmit="return confirm('Hapus permanen data lampu {{ $lamp->lamp_code }} dari sistem?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="border border-[#C41E22] bg-[#C41E22] px-2.5 py-1 font-mono text-xs font-bold text-white hover:bg-[#A3161A] cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-[#64748B]">Belum ada perangkat lampu terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Operation Parameter Profiles Section (KAN-40, KAN-41, KAN-42, KAN-43) -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Active Operation Parameters List & Details (KAN-41, KAN-42, KAN-43) -->
        <div class="lg:col-span-2 border-[1.5px] border-[#0B192C] bg-white p-6 flex flex-col gap-4">
            <div class="border-b border-[#E2E8F0] pb-3">
                <h2 class="text-lg font-extrabold text-[#0B192C]">Profil Parameter Operasi Lampu Aktif (KAN-41, KAN-42, KAN-43)</h2>
                <p class="text-xs text-[#475569]">
                    Konfigurasi ambang batas cahaya (Lux), margin histeresis, setelan intensitas redup/terang, serta periode hemat energi
                </p>
            </div>

            <!-- Mobile Cards: Parameter Operasi -->
            <div class="md:hidden flex flex-col gap-3">
                @forelse ($operationParameters as $param)
                    <div class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-3.5 flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-mono text-xs font-bold text-[#0B192C]">{{ $param->lamp?->lamp_code ?? 'GLOBAL' }}</div>
                                <div class="text-xs font-bold text-[#0B192C]">{{ $param->profile_name }}</div>
                            </div>
                            <span class="border px-1.5 py-0.5 font-mono text-[10px] font-bold {{ $param->is_custom ? 'bg-[#FEF3C7] border-[#F59E0B] text-[#B45309]' : 'bg-[#F1F5F9] border-[#CBD5E1] text-[#475569]' }}">
                                {{ $param->is_custom ? 'Profil Kustom' : 'Default Aman' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 border-y border-[#CBD5E1] py-2 text-[11px]">
                            <div>
                                <div class="font-mono uppercase text-[#64748B]">Ambang Lux</div>
                                <div class="font-mono font-bold text-[#0B192C]">&lt;{{ $param->lux_threshold }} / &gt;{{ $param->lux_threshold + $param->hysteresis_lux }}</div>
                            </div>
                            <div>
                                <div class="font-mono uppercase text-[#64748B]">Redup/Terang</div>
                                <div class="font-mono font-bold text-[#0B192C]">{{ $param->dim_intensity_percent }}% / {{ $param->bright_intensity_percent }}%</div>
                            </div>
                            <div>
                                <div class="font-mono uppercase text-[#64748B]">Hemat</div>
                                <div class="font-mono font-bold text-[#0B192C]">{{ $param->energy_saving_start_time }}-{{ $param->energy_saving_end_time }}</div>
                            </div>
                        </div>
                        @if (auth()->user()->isPengelola())
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" onclick="openEditParamModal({{ Js::from($param) }})" class="border border-[#0B192C] bg-[#FBBF24] px-2.5 py-2 font-mono text-xs font-bold text-[#0B192C] cursor-pointer">
                                    Ubah (KAN-42)
                                </button>
                                <form method="POST" action="{{ route('operation-parameters.destroy', $param) }}" onsubmit="return confirm('Reset profil parameter operasi ini ke nilai bawaan yang aman (KAN-43)?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full border border-[#C41E22] bg-white px-2.5 py-2 font-mono text-xs font-bold text-[#C41E22] cursor-pointer">
                                        Reset Default
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="border border-[#CBD5E1] p-4 text-center text-xs text-[#64748B]">Belum ada profil parameter operasi.</div>
                @endforelse
            </div>

            <!-- Desktop Table: Parameter Operasi -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                        <tr>
                            <th class="px-3.5 py-3">Lampu &amp; Nama Profil</th>
                            <th class="px-3.5 py-3">Ambang Cahaya (Lux)</th>
                            <th class="px-3.5 py-3">Redup / Terang</th>
                            <th class="px-3.5 py-3">Periode Hemat</th>
                            <th class="px-3.5 py-3">Sinkronisasi Gateway</th>
                            @if (auth()->user()->isPengelola())
                                <th class="px-3.5 py-3 text-right">Aksi (KAN-42/43)</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($operationParameters as $param)
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-3.5 py-3">
                                    <div class="font-mono text-xs font-bold text-[#0B192C]">
                                        {{ $param->lamp?->lamp_code ?? 'GLOBAL' }}
                                    </div>
                                    <div class="font-semibold text-[#0B192C] text-xs">{{ $param->profile_name }}</div>
                                    <span class="inline-block mt-1 border px-1.5 py-0.5 font-mono text-[10px] font-bold {{ $param->is_custom ? 'bg-[#FEF3C7] border-[#F59E0B] text-[#B45309]' : 'bg-[#F1F5F9] border-[#CBD5E1] text-[#475569]' }}">
                                        {{ $param->is_custom ? 'Profil Kustom' : 'Default Aman' }}
                                    </span>
                                </td>
                                <td class="px-3.5 py-3 text-xs text-[#0B192C]">
                                    <div>Nyala: <span class="font-mono font-bold">&lt; {{ $param->lux_threshold }} lx</span></div>
                                    <div class="text-[#64748B]">Mati: &gt; {{ $param->lux_threshold + $param->hysteresis_lux }} lx (Histeresis {{ $param->hysteresis_lux }} lx)</div>
                                </td>
                                <td class="px-3.5 py-3 font-mono text-xs">
                                    <span class="font-bold text-[#B45309]">{{ $param->dim_intensity_percent }}%</span>
                                    <span class="text-[#94A3B8]">/</span>
                                    <span class="font-bold text-[#059669]">{{ $param->bright_intensity_percent }}%</span>
                                </td>
                                <td class="px-3.5 py-3 font-mono text-xs text-[#0B192C]">
                                    {{ $param->energy_saving_start_time }} - {{ $param->energy_saving_end_time }}
                                </td>
                                <td class="px-3.5 py-3 font-mono text-xs text-[#64748B]">
                                    {{ $param->synced_to_gateway_at ? $param->synced_to_gateway_at->format('H:i:s d/m/Y') : 'Belum sinkron' }}
                                </td>
                                @if (auth()->user()->isPengelola())
                                    <td class="px-3.5 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                onclick="openEditParamModal({{ Js::from($param) }})"
                                                class="border border-[#0B192C] bg-[#FBBF24] px-2.5 py-1 font-mono text-xs font-bold text-[#0B192C] hover:bg-[#F59E0B] cursor-pointer"
                                            >
                                                Ubah (KAN-42)
                                            </button>
                                            <form method="POST" action="{{ route('operation-parameters.destroy', $param) }}" onsubmit="return confirm('Reset profil parameter operasi ini ke nilai bawaan yang aman (KAN-43)?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="border border-[#C41E22] bg-white px-2.5 py-1 font-mono text-xs font-bold text-[#C41E22] hover:bg-[#FEF2F2] cursor-pointer">
                                                    Reset Default
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-[#64748B]">Belum ada profil parameter operasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Operation Parameter Profile Form (KAN-40) -->
        <div class="border-[1.5px] border-[#0B192C] bg-white p-6 flex flex-col gap-4">
            <div class="border-b border-[#E2E8F0] pb-3">
                <span class="inline-block bg-[#FBBF24] border border-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">
                    KAN-40 • Konfigurasi Operasi
                </span>
                <h2 class="text-base font-extrabold text-[#0B192C]">Tambah / Setel Profil Parameter Operasi</h2>
                <p class="text-xs text-[#475569] mt-0.5">Atur ambang cahaya, intensitas redup/terang, dan jam hemat energi untuk lampu</p>
            </div>

            @if (auth()->user()->isPengelola())
                <form method="POST" action="{{ route('operation-parameters.store') }}" class="flex flex-col gap-3">
                    @csrf
                    <div>
                        <label for="param_lamp_id" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Target Lampu PJU</label>
                        <select id="param_lamp_id" name="lamp_id" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                            @foreach ($allLamps as $lampItem)
                                <option value="{{ $lampItem->id }}">{{ $lampItem->lamp_code }} — {{ $lampItem->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="param_profile_name" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Nama Profil Operasi</label>
                        <input id="param_profile_name" type="text" name="profile_name" required placeholder="Contoh: Profil Malam Kampus" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="param_lux_threshold" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Ambang Gelap (Lux)</label>
                            <input id="param_lux_threshold" type="number" step="0.1" name="lux_threshold" value="25" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        </div>
                        <div>
                            <label for="param_hysteresis" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Histeresis (+Lux)</label>
                            <input id="param_hysteresis" type="number" step="0.1" name="hysteresis_lux" value="15" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="param_dim" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Setelan Redup (%)</label>
                            <input id="param_dim" type="number" name="dim_intensity_percent" value="30" min="0" max="100" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        </div>
                        <div>
                            <label for="param_bright" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Setelan Terang (%)</label>
                            <input id="param_bright" type="number" name="bright_intensity_percent" value="100" min="1" max="100" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="param_start" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Mulai Hemat Energi</label>
                            <input id="param_start" type="time" name="energy_saving_start_time" value="22:00" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        </div>
                        <div>
                            <label for="param_end" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Akhir Hemat Energi</label>
                            <input id="param_end" type="time" name="energy_saving_end_time" value="05:00" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        </div>
                    </div>

                    <button type="submit" id="btn-save-parameter" class="mt-1 w-full bg-[#0B192C] px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#1E293B] transition cursor-pointer">
                        Simpan Profil Parameter Operasi (KAN-40)
                    </button>
                </form>
            @else
                <div class="border border-[#CBD5E1] bg-[#F8FAFC] p-4 text-xs text-[#475569]">
                    Anda masuk sebagai <strong class="text-[#0B192C]">Teknisi</strong>. Penambahan &amp; perubahan parameter operasi dikhususkan bagi <strong class="text-[#0B192C]">Pengelola</strong>.
                </div>
            @endif
        </div>
    </div>
</div>

@if (auth()->user()->isPengelola())
    <!-- Modal Tambah Lampu Baru (KAN-34) -->
    <div id="modal-add-lamp" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-[#0B192C]/60 p-0 sm:p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto border-[1.5px] border-[#0B192C] bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between border-b-[1.5px] border-[#0B192C] pb-3">
                <h3 class="text-lg font-extrabold text-[#0B192C]">Tambah Data Lampu PJU Baru (KAN-34)</h3>
                <button type="button" onclick="document.getElementById('modal-add-lamp').classList.add('hidden')" class="font-mono text-lg font-bold text-[#64748B] hover:text-[#0B192C] cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('lamps.store') }}" class="mt-4 flex flex-col gap-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Kode Lampu</label>
                        <input type="text" name="lamp_code" required placeholder="PJU-TELU-005" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">ID Perangkat Pengendali</label>
                        <input type="text" name="controller_device_id" required placeholder="CTRL-MESH-005" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Nama Tiang / Titik Lampu</label>
                    <input type="text" name="name" required placeholder="Tiang PJU Fakultas Informatika" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                </div>

                <div>
                    <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Lokasi Lengkap</label>
                    <input type="text" name="location" required placeholder="Jl. Telekomunikasi Gedung Panambulai, Bandung" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" value="-6.9732000" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" value="107.6305000" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-add-lamp').classList.add('hidden')" class="border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase text-[#0B192C] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="bg-[#C41E22] px-4 py-2 font-mono text-xs font-bold uppercase text-white hover:bg-[#A3161A] cursor-pointer">
                        Simpan Data Lampu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Data Lampu (KAN-36) -->
    <div id="modal-edit-lamp" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-[#0B192C]/60 p-0 sm:p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto border-[1.5px] border-[#0B192C] bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between border-b-[1.5px] border-[#0B192C] pb-3">
                <h3 class="text-lg font-extrabold text-[#0B192C]">Ubah Data Lampu Terdaftar (KAN-36)</h3>
                <button type="button" onclick="document.getElementById('modal-edit-lamp').classList.add('hidden')" class="font-mono text-lg font-bold text-[#64748B] hover:text-[#0B192C] cursor-pointer">&times;</button>
            </div>

            <form id="form-edit-lamp" method="POST" action="" class="mt-4 flex flex-col gap-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Kode Lampu</label>
                        <input id="edit_lamp_code" type="text" name="lamp_code" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">ID Perangkat Pengendali</label>
                        <input id="edit_controller_id" type="text" name="controller_device_id" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Nama Tiang / Titik Lampu</label>
                    <input id="edit_name" type="text" name="name" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                </div>

                <div>
                    <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Lokasi Lengkap</label>
                    <input id="edit_location" type="text" name="location" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Latitude</label>
                        <input id="edit_latitude" type="number" step="0.0000001" name="latitude" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Longitude</label>
                        <input id="edit_longitude" type="number" step="0.0000001" name="longitude" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#0B192C] cursor-pointer">
                        <input id="edit_is_active" type="checkbox" name="is_active" value="1" class="border-[#0B192C] text-[#C41E22]">
                        <span class="font-semibold">Perangkat Lampu Aktif Beroperasi</span>
                    </label>
                </div>

                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-edit-lamp').classList.add('hidden')" class="border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase text-[#0B192C] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="bg-[#C41E22] px-4 py-2 font-mono text-xs font-bold uppercase text-white hover:bg-[#A3161A] cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Parameter Operasi (KAN-42) -->
    <div id="modal-edit-param" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-[#0B192C]/60 p-0 sm:p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto border-[1.5px] border-[#0B192C] bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between border-b-[1.5px] border-[#0B192C] pb-3">
                <h3 class="text-lg font-extrabold text-[#0B192C]">Ubah Parameter Operasi &amp; Sinkronkan Gateway (KAN-42)</h3>
                <button type="button" onclick="document.getElementById('modal-edit-param').classList.add('hidden')" class="font-mono text-lg font-bold text-[#64748B] hover:text-[#0B192C] cursor-pointer">&times;</button>
            </div>

            <form id="form-edit-param" method="POST" action="" class="mt-4 flex flex-col gap-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Nama Profil Operasi</label>
                    <input id="edit_param_profile_name" type="text" name="profile_name" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Ambang Cahaya Gelap (Lux)</label>
                        <input id="edit_param_lux" type="number" step="0.1" name="lux_threshold" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Histeresis (+Lux)</label>
                        <input id="edit_param_hysteresis" type="number" step="0.1" name="hysteresis_lux" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Intensitas Redup (%)</label>
                        <input id="edit_param_dim" type="number" min="0" max="100" name="dim_intensity_percent" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Intensitas Terang (%)</label>
                        <input id="edit_param_bright" type="number" min="1" max="100" name="bright_intensity_percent" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Mulai Hemat Energi</label>
                        <input id="edit_param_start" type="time" name="energy_saving_start_time" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Akhir Hemat Energi</label>
                        <input id="edit_param_end" type="time" name="energy_saving_end_time" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    </div>
                </div>

                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-edit-param').classList.add('hidden')" class="border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase text-[#0B192C] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="bg-[#C41E22] px-4 py-2 font-mono text-xs font-bold uppercase text-white hover:bg-[#A3161A] cursor-pointer">
                        Perbarui &amp; Sinkronkan ke Gateway
                    </button>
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

        lamps.forEach((lamp) => {
            const lat = Number(lamp.latitude);
            const lng = Number(lamp.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return;
            }
            bounds.push([lat, lng]);

            let color = '#64748b';
            let statusLabel = 'OFF / Nonaktif';
            const activeFaults = lamp.unresolved_fault_tickets_count ?? 0;
            if (lamp.has_active_fault || activeFaults > 0) {
                color = '#C41E22';
                statusLabel = 'Gangguan';
            } else if (lamp.is_active && lamp.power_status === 'ON') {
                color = lamp.intensity_percent < 100 ? '#F59E0B' : '#059669';
                statusLabel = lamp.intensity_percent < 100 ? 'Redup Adaptif' : 'Menyala (ON)';
            }

            const marker = L.circleMarker([lat, lng], {
                radius: 9,
                fillColor: color,
                color: '#0B192C',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            });

            const faultBadge = activeFaults > 0
                ? `<div style="font-size:12px;color:#C41E22;font-weight:700;margin-top:4px;">Indikasi Gangguan: ${activeFaults} tiket aktif</div>`
                : '';

            const detailUrl = lamp.detail_url || `/lamps/${lamp.id}`;

            marker.bindPopup(`
                <div style="min-width:210px;font-family:sans-serif;color:#0B192C;">
                    <div style="font-weight:700;font-size:13px;">${lamp.lamp_code} — ${lamp.name}</div>
                    <div style="font-size:11px;color:#475569;margin-bottom:6px;">${lamp.location}</div>
                    <div style="font-size:12px;"><strong>Koordinat:</strong> ${lat.toFixed(5)}, ${lng.toFixed(5)}</div>
                    <div style="font-size:12px;"><strong>Controller:</strong> ${lamp.controller_device_id}</div>
                    <div style="font-size:12px;"><strong>Status:</strong> ${statusLabel} (${lamp.power_status}, ${lamp.intensity_percent}%)</div>
                    <div style="font-size:12px;"><strong>Cahaya (BH1750):</strong> ${lamp.lux_value} Lux</div>
                    <div style="font-size:12px;"><strong>Daya:</strong> ${lamp.power_watt} W (${lamp.current_ampere} A)</div>
                    ${faultBadge}
                    <div style="margin-top:8px;padding-top:6px;border-top:1px solid #E2E8F0;">
                        <a href="${detailUrl}" style="display:inline-block;font-size:11px;font-weight:700;color:#C41E22;text-decoration:none;">
                            Lihat Detail Perangkat &rarr;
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

    let isRefreshingMonitoring = false;
    let dashboardWs = null;
    let wsRefreshTimer = null;

    function updateLampDomInPlace(lamps) {
        lamps.forEach((lamp) => {
            const containers = document.querySelectorAll(`[data-lamp-row="${lamp.id}"], [data-lamp-card="${lamp.id}"]`);
            containers.forEach((el) => {
                const isCard = el.hasAttribute('data-lamp-card');
                const pad = isCard ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-0.5 text-[11px]';

                const powerBadge = el.querySelector('[data-field="power-badge"]');
                if (powerBadge) {
                    if (!lamp.is_active) {
                        powerBadge.className = `inline-flex items-center border border-[#C41E22] bg-[#FEF2F2] ${pad} font-mono font-bold text-[#C41E22]`;
                        powerBadge.textContent = 'NONAKTIF';
                    } else if (lamp.power_status === 'ON') {
                        const tone = lamp.intensity_percent < 100
                            ? 'bg-[#FEF3C7] text-[#B45309] border-[#F59E0B]'
                            : 'bg-[#ECFDF5] text-[#059669] border-[#059669]';
                        powerBadge.className = `inline-flex items-center border ${tone} ${pad} font-mono font-bold`;
                        powerBadge.textContent = `ON • ${lamp.intensity_percent}%`;
                    } else {
                        powerBadge.className = `inline-flex items-center border border-[#CBD5E1] bg-[#F1F5F9] ${pad} font-mono font-bold text-[#475569]`;
                        powerBadge.textContent = 'OFF • 0%';
                    }
                }

                const faults = Number(lamp.unresolved_fault_tickets_count ?? 0);
                const faultWrap = el.querySelector('[data-field="fault-wrap"]');
                const faultBadge = el.querySelector('[data-field="fault-badge"]');
                if (faultBadge) {
                    faultBadge.textContent = `GANGGUAN (${faults})`;
                    if (isCard) {
                        faultBadge.classList.toggle('hidden', faults <= 0);
                        faultBadge.classList.toggle('inline-flex', faults > 0);
                    }
                }
                if (faultWrap) {
                    faultWrap.classList.toggle('hidden', faults <= 0);
                }

                const connBadge = el.querySelector('[data-field="connectivity-badge"]');
                if (connBadge) {
                    const isOffline = lamp.connectivity_status === 'OFFLINE';
                    connBadge.className = isOffline
                        ? 'inline-flex items-center border border-[#C41E22] bg-[#FEF2F2] px-2 py-0.5 font-mono text-[10px] font-bold text-[#C41E22]'
                        : 'inline-flex items-center border border-[#059669] bg-[#ECFDF5] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]';
                    connBadge.textContent = isOffline ? 'OFFLINE' : 'ONLINE';
                }

                const luxEl = el.querySelector('[data-field="lux"]');
                if (luxEl) {
                    luxEl.textContent = `${lamp.lux_value} ${isCard ? 'lx' : 'Lux'}`;
                }

                const actEl = el.querySelector('[data-field="activity"]');
                if (actEl) {
                    const active = Boolean(lamp.activity_detected);
                    actEl.className = active ? 'text-[#059669] font-bold' : 'text-[#B45309] font-semibold';
                    actEl.textContent = isCard
                        ? (active ? 'Aktif' : 'Sepi')
                        : (active ? 'Terdeteksi (100%)' : 'Sepi (Redup)');
                }

                const elecEl = el.querySelector('[data-field="electrical"]');
                if (elecEl) {
                    elecEl.textContent = isCard
                        ? `${lamp.power_watt} W / ${lamp.current_ampere} A`
                        : `${lamp.voltage_volt} V • ${lamp.current_ampere} A`;
                }

                const wattEl = el.querySelector('[data-field="power-watt"]');
                if (wattEl) {
                    wattEl.textContent = `${lamp.power_watt} W`;
                }

                const seenEl = el.querySelector('[data-field="last-seen"]');
                if (seenEl) {
                    if (lamp.last_seen_at) {
                        const dt = new Date(lamp.last_seen_at);
                        seenEl.textContent = `Update: ${dt.toLocaleTimeString('id-ID')}`;
                    } else {
                        seenEl.textContent = 'Update: Belum ada';
                    }
                }

                const pwrInput = el.querySelector('[data-field="toggle-power-input"]');
                const pwrBtn = el.querySelector('[data-field="toggle-power-btn"]');
                if (pwrInput && pwrBtn) {
                    const isOn = lamp.power_status === 'ON';
                    pwrInput.value = isOn ? '75' : '10';
                    pwrBtn.textContent = isOn ? 'Set Terang (OFF)' : 'Set Gelap (ON)';
                }

                const intInput = el.querySelector('[data-field="toggle-intensity-input"]');
                const intBtn = el.querySelector('[data-field="toggle-intensity-btn"]');
                if (intInput && intBtn) {
                    const act = Boolean(lamp.activity_detected);
                    intInput.value = act ? '0' : '1';
                    intBtn.textContent = act ? 'Redupkan (Sepi)' : 'Terangkan (Aktif)';
                }
            });
        });
    }

    async function refreshRealtimeMonitoring() {
        if (isRefreshingMonitoring) {
            return;
        }
        isRefreshingMonitoring = true;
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
                if (payload.meta.lamps_dimmed !== undefined) {
                    document.getElementById('stat-lamps-dimmed').textContent = payload.meta.lamps_dimmed;
                }
                document.getElementById('stat-total-watt').textContent = Number(payload.meta.total_power_watt).toFixed(1);

                const onlineEl = document.getElementById('stat-lamps-online');
                const offlineWrap = document.getElementById('stat-lamps-offline-wrap');
                const offlineEl = document.getElementById('stat-lamps-offline');
                if (onlineEl && payload.meta.lamps_online !== undefined) {
                    onlineEl.textContent = payload.meta.lamps_online;
                }
                if (offlineWrap && offlineEl && payload.meta.lamps_offline !== undefined) {
                    const offCount = Number(payload.meta.lamps_offline);
                    offlineEl.textContent = `${offCount} offline`;
                    offlineWrap.classList.toggle('hidden', offCount <= 0);
                }
            }
            if (Array.isArray(payload.data)) {
                renderLampMarkers(payload.data);
                updateLampDomInPlace(payload.data);
            }
            const syncLabel = document.getElementById('realtime-sync-label');
            if (syncLabel) {
                const wsOk = dashboardWs && dashboardWs.readyState === WebSocket.OPEN;
                const hhmmss = new Date().toLocaleTimeString('id-ID');
                syncLabel.textContent = wsOk ? `Live WS · ${hhmmss}` : `Live · ${hhmmss}`;
            }
        } catch (error) {
            console.error('Failed to refresh monitoring data:', error);
        } finally {
            isRefreshingMonitoring = false;
        }
    }

    function scheduleMonitoringRefresh() {
        if (wsRefreshTimer) {
            return;
        }
        wsRefreshTimer = setTimeout(() => {
            wsRefreshTimer = null;
            refreshRealtimeMonitoring();
        }, 200);
    }

    function connectDashboardWebSocket() {
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const wsUrl = `${protocol}//${window.location.host}/ws?role=dashboard`;

        try {
            dashboardWs = new WebSocket(wsUrl);
        } catch (_) {
            setTimeout(connectDashboardWebSocket, 5000);
            return;
        }

        dashboardWs.addEventListener('open', () => {
            scheduleMonitoringRefresh();
        });

        dashboardWs.addEventListener('message', (event) => {
            try {
                const msg = JSON.parse(event.data);
                if (msg.type === 'monitoring_update' || msg.type === 'dashboard_connected') {
                    scheduleMonitoringRefresh();
                }
            } catch (_) {}
        });

        dashboardWs.addEventListener('close', () => {
            setTimeout(connectDashboardWebSocket, 3000);
        });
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

    document.addEventListener('DOMContentLoaded', () => {
        initSmartPjuMap();
        connectDashboardWebSocket();

        setInterval(() => {
            if (document.hidden) {
                return;
            }
            if (!dashboardWs || dashboardWs.readyState !== WebSocket.OPEN) {
                refreshRealtimeMonitoring();
            }
        }, 5000);

        setInterval(() => {
            if (!document.hidden) {
                refreshRealtimeMonitoring();
            }
        }, 15000);
    });
</script>
@endpush
@endsection
