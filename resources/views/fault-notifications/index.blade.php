@extends('layouts.app', ['title' => 'Notifikasi Gangguan Masuk — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 border-b pb-5 md:flex-row md:items-end md:justify-between" style="border-color: var(--color-border);">
        <div>
            <span class="ds-badge ds-badge-warning mb-2">KAN-49 · Notifikasi Gangguan</span>
            <h1 class="ds-headline-lg">Daftar Notifikasi Gangguan Masuk</h1>
            <p class="mt-1 ds-body-md ds-muted">
                Pantau seluruh peringatan gangguan lampu PJU beserta lokasi, waktu kejadian, dan prioritas penanganan.
            </p>
        </div>
        <a href="{{ route('fault-tickets.index') }}" class="ds-btn-secondary">
            Lihat tiket gangguan aktif
        </a>
    </div>

    <!-- Ringkasan Notifikasi (Max 1 highlight card) -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="ds-stat flex flex-col gap-1.5">
            <span class="ds-label-sm ds-muted">Total notifikasi</span>
            <div id="notif-stat-total" class="ds-metric-lg">{{ $summary['total'] }}</div>
            <div class="ds-label-sm ds-muted ds-tnum">{{ $summary['sent'] }} terkirim, {{ $summary['failed'] }} gagal</div>
        </div>
        <div class="ds-stat-highlight flex flex-col gap-1.5">
            <span class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Prioritas tinggi</span>
            <div id="notif-stat-critical-high" class="ds-metric-lg" style="color: var(--color-on-accent);">{{ $summary['critical_high'] }}</div>
            <div class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Penanganan segera</div>
        </div>
        <div class="ds-stat flex flex-col gap-1.5">
            <span class="ds-label-sm ds-muted">Open</span>
            <div id="notif-stat-open" class="ds-metric-lg">{{ $summary['open'] }}</div>
            <div class="ds-label-sm ds-muted">Belum ditindaklanjuti</div>
        </div>
        <div class="ds-stat flex flex-col gap-1.5">
            <span class="ds-label-sm" style="color: var(--color-warning);">Sedang ditangani</span>
            <div id="notif-stat-in-progress" class="ds-metric-lg" style="color: var(--color-warning);">{{ $summary['in_progress'] }}</div>
            <div class="ds-label-sm ds-muted">Status In Progress</div>
        </div>
    </div>

    <!-- Filter Notifikasi -->
    <form method="GET" action="{{ route('fault-notifications.index') }}" class="ds-card-muted">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label for="filter-search" class="ds-label">Cari lampu / lokasi / tiket</label>
                <input
                    id="filter-search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Contoh: PJU-TELU-001 atau Buahbatu"
                    class="ds-input"
                >
            </div>
            <div>
                <label for="filter-severity" class="ds-label">Prioritas</label>
                <select id="filter-severity" name="severity" class="ds-select">
                    <option value="">Semua Prioritas</option>
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $severity)
                        <option value="{{ $severity }}" @selected($filters['severity'] === $severity)>{{ $severity }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-fault-type" class="ds-label">Jenis gangguan</label>
                <select id="filter-fault-type" name="fault_type" class="ds-select">
                    <option value="">Semua Jenis</option>
                    @foreach ($faultTypes as $faultType)
                        <option value="{{ $faultType->value }}" @selected($filters['fault_type'] === $faultType->value)>{{ $faultType->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-status" class="ds-label">Status tiket</label>
                <select id="filter-ticket-status" name="ticket_status" class="ds-select">
                    <option value="">Semua Status</option>
                    @foreach ($ticketStatuses as $ticketStatus)
                        <option value="{{ $ticketStatus->value }}" @selected($filters['ticket_status'] === $ticketStatus->value)>{{ $ticketStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" id="btn-filter-notifications" class="ds-btn-primary flex-1">Terapkan</button>
                <a href="{{ route('fault-notifications.index') }}" class="ds-btn-secondary">Reset</a>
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

    <!-- Mobile Cards -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($notifications as $notification)
            @php
                $ticket = $notification->faultTicket;
                $lamp = $ticket?->lamp;
                $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
            @endphp
            <div class="ds-card flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="ds-badge {{ $severityColors[$ticket?->severity ?? 'MEDIUM'] ?? 'ds-badge-warning' }}">
                        {{ $ticket?->severity ?? 'MEDIUM' }}
                    </span>
                    @if ($ticket?->status === \App\Enums\TicketStatus::Resolved)
                        <span class="ds-badge ds-badge-success"><span class="ds-dot"></span> Resolved</span>
                    @elseif ($ticket?->status === \App\Enums\TicketStatus::InProgress)
                        <span class="ds-badge ds-badge-warning"><span class="ds-dot"></span> In Progress</span>
                    @else
                        <span class="ds-badge ds-badge-info"><span class="ds-dot"></span> Open</span>
                    @endif
                </div>
                <div>
                    <div class="ds-data-md font-semibold">{{ $lamp?->lamp_code ?? '-' }} · {{ $ticket?->ticket_code ?? '-' }}</div>
                    <div class="ds-label-md mt-0.5">{{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}</div>
                    <div class="ds-body-md ds-muted">{{ $ticket?->title ?? '-' }}</div>
                    <div class="ds-label-sm ds-muted mt-0.5">{{ $lamp?->location ?? '-' }}</div>
                </div>
                <details class="border-t pt-2" style="border-color: var(--color-border);">
                    <summary class="cursor-pointer ds-label-sm" style="color: var(--color-accent-strong);">Lihat isi pesan notifikasi</summary>
                    <pre class="mt-2 whitespace-pre-wrap rounded-[8px] p-3 ds-label-sm" style="background-color: var(--color-surface-muted); border: 1px solid var(--color-border);">{{ $notification->message }}</pre>
                </details>
                <div class="flex items-center justify-between ds-label-sm ds-muted ds-tnum">
                    <span>{{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}</span>
                    <span>{{ $notification->channel->label() }} ({{ $notification->status->label() }})</span>
                </div>
                @if ($ticket !== null)
                    <a href="{{ route('fault-tickets.show', $ticket) }}" id="mobile-btn-open-ticket-{{ $ticket->id }}" class="ds-btn-secondary w-full">
                        Buka tiket
                    </a>
                @endif
            </div>
        @empty
            <div class="ds-card text-center ds-body-md ds-muted">Tidak ada notifikasi gangguan yang sesuai dengan filter.</div>
        @endforelse
    </div>

    <!-- Desktop Table -->
    <div class="hidden md:block ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Prioritas</th>
                    <th>Kode Lampu &amp; Lokasi</th>
                    <th>Jenis Gangguan &amp; Pesan</th>
                    <th>Tiket &amp; Status</th>
                    <th>Waktu &amp; Kanal</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notifications as $notification)
                    @php
                        $ticket = $notification->faultTicket;
                        $lamp = $ticket?->lamp;
                        $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                        $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
                    @endphp
                    <tr>
                        <td class="align-top">
                            <span class="ds-badge {{ $severityColors[$ticket?->severity ?? 'MEDIUM'] ?? 'ds-badge-warning' }}">
                                {{ $ticket?->severity ?? 'MEDIUM' }}
                            </span>
                        </td>
                        <td class="align-top">
                            <div class="ds-data-md font-semibold">{{ $lamp?->lamp_code ?? '-' }}</div>
                            <div class="ds-label-sm">{{ $lamp?->name ?? '-' }}</div>
                            <div class="ds-label-sm ds-muted">{{ $lamp?->location ?? '-' }}</div>
                            @if ($lamp !== null)
                                <div class="mt-1 ds-label-sm ds-muted ds-tnum">{{ $lamp->latitude }}, {{ $lamp->longitude }}</div>
                            @endif
                        </td>
                        <td class="align-top max-w-md">
                            <div class="ds-label-md">{{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}</div>
                            <div class="ds-body-md ds-muted mt-0.5">{{ $ticket?->title ?? '-' }}</div>
                            <details class="mt-1.5">
                                <summary class="cursor-pointer ds-label-sm hover:underline" style="color: var(--color-accent-strong);">Lihat isi pesan notifikasi</summary>
                                <pre class="mt-2 whitespace-pre-wrap rounded-[8px] p-3 ds-label-sm" style="background-color: var(--color-surface-muted); border: 1px solid var(--color-border);">{{ $notification->message }}</pre>
                            </details>
                        </td>
                        <td class="align-top">
                            <div class="ds-data-md font-semibold">{{ $ticket?->ticket_code ?? '-' }}</div>
                            <div class="mt-1">
                                @if ($ticket?->status === \App\Enums\TicketStatus::Resolved)
                                    <span class="ds-badge ds-badge-success"><span class="ds-dot"></span> Resolved</span>
                                @elseif ($ticket?->status === \App\Enums\TicketStatus::InProgress)
                                    <span class="ds-badge ds-badge-warning"><span class="ds-dot"></span> In Progress</span>
                                @else
                                    <span class="ds-badge ds-badge-info"><span class="ds-dot"></span> Open</span>
                                @endif
                            </div>
                        </td>
                        <td class="align-top whitespace-nowrap">
                            <div class="ds-data-md">{{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}</div>
                            <div class="ds-label-sm ds-muted mt-0.5">{{ $notification->channel->label() }}</div>
                            <span class="ds-badge mt-1 {{ $notification->wasSent() ? 'ds-badge-success' : 'ds-badge-danger' }}">
                                {{ $notification->status->label() }}
                            </span>
                        </td>
                        <td class="align-top text-right whitespace-nowrap">
                            @if ($ticket !== null)
                                <a href="{{ route('fault-tickets.show', $ticket) }}" id="btn-open-ticket-{{ $ticket->id }}" class="ds-btn-secondary ds-btn-sm">
                                    Buka tiket
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center ds-muted py-8">Tidak ada notifikasi gangguan yang sesuai dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
