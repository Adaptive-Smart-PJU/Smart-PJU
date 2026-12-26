@extends('layouts.app', ['title' => 'Daftar Tiket Gangguan — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 border-b pb-5 md:flex-row md:items-end md:justify-between" style="border-color: var(--color-border);">
        <div>
            <span class="ds-badge ds-badge-warning mb-2">KAN-52 / KAN-53 · Tiket Gangguan</span>
            <h1 class="ds-headline-lg">Daftar tiket gangguan &amp; progres</h1>
            <p class="mt-1 ds-body-md ds-muted">Pantau status tiket gangguan, ringkasan catatan penanganan terbaru, dan detail perbaikan.</p>
        </div>
        <a href="{{ route('fault-notifications.index') }}" class="ds-btn-secondary">
            Lihat notifikasi masuk
        </a>
    </div>

    <!-- Ringkasan Status Tiket (Max 1 highlight card) -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="ds-stat flex flex-col gap-1.5">
            <span class="ds-label-sm ds-muted">Total tiket</span>
            <div id="ticket-stat-total" class="ds-metric-lg">{{ $summary['total'] ?? $tickets->count() }}</div>
            <div class="ds-label-sm ds-muted ds-tnum">{{ $summary['unresolved'] ?? 0 }} aktif ditangani</div>
        </div>
        <div class="ds-stat-highlight flex flex-col gap-1.5">
            <span class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Open</span>
            <div id="ticket-stat-open" class="ds-metric-lg" style="color: var(--color-on-accent);">{{ $summary['open'] ?? 0 }}</div>
            <div class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Menunggu pemeriksaan</div>
        </div>
        <div class="ds-stat flex flex-col gap-1.5">
            <span class="ds-label-sm" style="color: var(--color-warning);">In Progress</span>
            <div id="ticket-stat-in-progress" class="ds-metric-lg" style="color: var(--color-warning);">{{ $summary['in_progress'] ?? 0 }}</div>
            <div class="ds-label-sm ds-muted">Dalam perbaikan</div>
        </div>
        <div class="ds-stat flex flex-col gap-1.5">
            <span class="ds-label-sm" style="color: var(--color-success);">Resolved</span>
            <div id="ticket-stat-resolved" class="ds-metric-lg" style="color: var(--color-success);">{{ $summary['resolved'] ?? 0 }}</div>
            <div class="ds-label-sm ds-muted">Penanganan selesai</div>
        </div>
    </div>

    <!-- Filter Tiket Gangguan -->
    <form method="GET" action="{{ route('fault-tickets.index') }}" class="ds-card-muted">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label for="filter-ticket-search" class="ds-label">Cari kode tiket / lampu / lokasi</label>
                <input
                    id="filter-ticket-search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Contoh: TKT-202612 atau PJU-TELU-001"
                    class="ds-input"
                >
            </div>
            <div>
                <label for="filter-ticket-status" class="ds-label">Status tiket</label>
                <select id="filter-ticket-status" name="status" class="ds-select">
                    <option value="">Semua Status</option>
                    @foreach ($ticketStatuses as $ticketStatus)
                        <option value="{{ $ticketStatus->value }}" @selected(($filters['status'] ?? '') === $ticketStatus->value)>{{ $ticketStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-severity" class="ds-label">Prioritas</label>
                <select id="filter-ticket-severity" name="severity" class="ds-select">
                    <option value="">Semua Prioritas</option>
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $severity)
                        <option value="{{ $severity }}" @selected(($filters['severity'] ?? '') === $severity)>{{ $severity }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-fault-type" class="ds-label">Jenis gangguan</label>
                <select id="filter-ticket-fault-type" name="fault_type" class="ds-select">
                    <option value="">Semua Jenis</option>
                    @foreach ($faultTypes as $faultType)
                        <option value="{{ $faultType->value }}" @selected(($filters['fault_type'] ?? '') === $faultType->value)>{{ $faultType->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" id="btn-filter-tickets" class="ds-btn-primary flex-1">Terapkan</button>
                <a href="{{ route('fault-tickets.index') }}" class="ds-btn-secondary">Reset</a>
            </div>
        </div>
    </form>

    @php
        $severityColors = [
            'CRITICAL' => 'ds-badge-danger',
            'HIGH' => 'ds-badge-danger',
            'MEDIUM' => 'ds-badge-warning',
            'LOW' => 'ds-badge-neutral',
        ];
    @endphp

    <!-- Mobile Cards: Daftar Tiket Gangguan -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($tickets as $ticket)
            @php
                $faultTypeEnum = \App\Enums\FaultType::tryFrom((string) $ticket->fault_type);
                $latestFollowUp = $ticket->latestFollowUp;
                $followUpCount = (int) ($ticket->follow_ups_count ?? 0);
            @endphp
            <div class="ds-card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <span class="ds-data-md font-semibold">{{ $ticket->ticket_code }}</span>
                    <div class="flex items-center gap-1.5">
                        <span class="ds-badge {{ $severityColors[$ticket->severity] ?? 'ds-badge-warning' }}">
                            {{ $ticket->severity }}
                        </span>
                        @if ($ticket->status === \App\Enums\TicketStatus::Resolved)
                            <span class="ds-badge ds-badge-success"><span class="ds-dot"></span> Resolved</span>
                        @elseif ($ticket->status === \App\Enums\TicketStatus::InProgress)
                            <span class="ds-badge ds-badge-warning"><span class="ds-dot"></span> In Progress</span>
                        @else
                            <span class="ds-badge ds-badge-info"><span class="ds-dot"></span> Open</span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="ds-data-md">{{ $ticket->lamp?->lamp_code ?? '-' }}</div>
                    <div class="ds-label-md mt-0.5">{{ $faultTypeEnum?->label() ?? $ticket->fault_type }}</div>
                    <div class="ds-body-md ds-muted">{{ $ticket->title }}</div>
                    <div class="ds-label-sm ds-muted mt-0.5">{{ $ticket->lamp?->location ?? '-' }}</div>
                </div>

                <div class="border-y py-2.5 ds-body-md" style="border-color: var(--color-border);">
                    <div class="ds-label-sm font-semibold ds-tnum">{{ $followUpCount }} catatan</div>
                    @if ($latestFollowUp !== null)
                        <div class="ds-muted mt-0.5 line-clamp-2">{{ $latestFollowUp->inspection_result }}</div>
                        <div class="ds-label-sm ds-muted ds-tnum mt-0.5">{{ $latestFollowUp->technician?->name ?? 'Teknisi' }} · {{ $latestFollowUp->inspected_at?->format('d/m/Y H:i') }}</div>
                    @else
                        <div class="ds-muted mt-0.5">Belum ada catatan</div>
                    @endif
                </div>

                <div class="ds-label-sm ds-muted ds-tnum">Terdeteksi: {{ $ticket->detected_at?->format('d/m/Y H:i') ?? '-' }}</div>
                <a href="{{ route('fault-tickets.show', $ticket) }}" id="mobile-btn-view-ticket-{{ $ticket->id }}" class="ds-btn-secondary w-full">
                    Detail &amp; tindak lanjut
                </a>
            </div>
        @empty
            <div class="ds-card text-center ds-body-md ds-muted">Tidak ada tiket gangguan yang sesuai dengan filter.</div>
        @endforelse
    </div>

    <!-- Desktop Table: Daftar Tiket Gangguan -->
    <div class="hidden md:block ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Kode Tiket</th>
                    <th>Lampu &amp; Lokasi</th>
                    <th>Jenis Gangguan</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Progres Penanganan</th>
                    <th>Terdeteksi</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    @php
                        $faultTypeEnum = \App\Enums\FaultType::tryFrom((string) $ticket->fault_type);
                        $latestFollowUp = $ticket->latestFollowUp;
                        $followUpCount = (int) ($ticket->follow_ups_count ?? 0);
                    @endphp
                    <tr>
                        <td class="ds-data-md font-semibold whitespace-nowrap">{{ $ticket->ticket_code }}</td>
                        <td>
                            <div class="ds-data-md">{{ $ticket->lamp?->lamp_code ?? '-' }}</div>
                            <div class="ds-label-sm ds-muted">{{ $ticket->lamp?->location ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="ds-label-md">{{ $faultTypeEnum?->label() ?? $ticket->fault_type }}</div>
                            <div class="ds-label-sm ds-muted line-clamp-1">{{ $ticket->title }}</div>
                        </td>
                        <td>
                            <span class="ds-badge {{ $severityColors[$ticket->severity] ?? 'ds-badge-warning' }}">
                                {{ $ticket->severity }}
                            </span>
                        </td>
                        <td>
                            @if ($ticket->status === \App\Enums\TicketStatus::Resolved)
                                <span class="ds-badge ds-badge-success"><span class="ds-dot"></span> Resolved</span>
                            @elseif ($ticket->status === \App\Enums\TicketStatus::InProgress)
                                <span class="ds-badge ds-badge-warning"><span class="ds-dot"></span> In Progress</span>
                            @else
                                <span class="ds-badge ds-badge-info"><span class="ds-dot"></span> Open</span>
                            @endif
                        </td>
                        <td>
                            <div class="ds-label-sm font-semibold ds-tnum">{{ $followUpCount }} catatan</div>
                            @if ($latestFollowUp !== null)
                                <div class="ds-label-sm ds-muted line-clamp-1">{{ $latestFollowUp->inspection_result }}</div>
                                <div class="ds-label-sm ds-muted ds-tnum">{{ $latestFollowUp->technician?->name ?? 'Teknisi' }} · {{ $latestFollowUp->inspected_at?->format('d/m/Y H:i') }}</div>
                            @else
                                <div class="ds-label-sm ds-muted">Belum ada catatan</div>
                            @endif
                        </td>
                        <td class="ds-label-sm ds-muted ds-tnum whitespace-nowrap">
                            {{ $ticket->detected_at?->format('d/m/Y H:i') ?? '-' }}
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('fault-tickets.show', $ticket) }}" id="btn-view-ticket-{{ $ticket->id }}" class="ds-btn-secondary ds-btn-sm">
                                Detail &amp; tindak lanjut
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center ds-muted py-8">Tidak ada tiket gangguan yang sesuai dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
