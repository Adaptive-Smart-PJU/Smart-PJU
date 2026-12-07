@extends('layouts.app', ['title' => 'Notifikasi Gangguan Masuk — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <span class="inline-block rounded-md bg-rose-500/15 px-2 py-0.5 text-[11px] font-mono font-semibold text-rose-300 mb-1">
                KAN-49 • KF-10 Notifikasi Gangguan
            </span>
            <h1 class="text-2xl font-bold text-white">Daftar Notifikasi Gangguan Masuk</h1>
            <p class="text-sm text-slate-400">
                Pantau seluruh peringatan gangguan lampu PJU beserta lokasi, waktu kejadian, dan prioritas penanganan segera
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('fault-tickets.index') }}" class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-200 hover:bg-slate-700 transition">
                Lihat Tiket Gangguan Aktif
            </a>
        </div>
    </div>

    <!-- Ringkasan Notifikasi -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Notifikasi</span>
            <div id="notif-stat-total" class="mt-2 text-3xl font-bold text-white">{{ $summary['total'] }}</div>
            <div class="mt-1 text-xs text-slate-400">{{ $summary['sent'] }} terkirim, {{ $summary['failed'] }} gagal kirim</div>
        </div>
        <div class="rounded-2xl border border-rose-500/30 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-rose-300">Prioritas Kritis / Tinggi</span>
            <div id="notif-stat-critical-high" class="mt-2 text-3xl font-bold text-rose-400">{{ $summary['critical_high'] }}</div>
            <div class="mt-1 text-xs text-slate-400">Memerlukan penanganan segera</div>
        </div>
        <div class="rounded-2xl border border-sky-500/30 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-sky-300">Menunggu Penanganan (Open)</span>
            <div id="notif-stat-open" class="mt-2 text-3xl font-bold text-sky-400">{{ $summary['open'] }}</div>
            <div class="mt-1 text-xs text-slate-400">Belum ada catatan tindak lanjut</div>
        </div>
        <div class="rounded-2xl border border-amber-500/30 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-amber-300">Sedang Ditangani</span>
            <div id="notif-stat-in-progress" class="mt-2 text-3xl font-bold text-amber-400">{{ $summary['in_progress'] }}</div>
            <div class="mt-1 text-xs text-slate-400">Tiket berstatus In Progress</div>
        </div>
    </div>

    <!-- Filter Notifikasi -->
    <form method="GET" action="{{ route('fault-notifications.index') }}" class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-6">
            <div class="md:col-span-2">
                <label for="filter-search" class="block text-xs font-semibold text-slate-300 mb-1">Cari Lampu / Lokasi / Tiket</label>
                <input
                    id="filter-search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Contoh: PJU-TELU-001 atau Buahbatu"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                >
            </div>
            <div>
                <label for="filter-severity" class="block text-xs font-semibold text-slate-300 mb-1">Prioritas</label>
                <select id="filter-severity" name="severity" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
                    <option value="">Semua Prioritas</option>
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $severity)
                        <option value="{{ $severity }}" @selected($filters['severity'] === $severity)>{{ $severity }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-fault-type" class="block text-xs font-semibold text-slate-300 mb-1">Jenis Gangguan</label>
                <select id="filter-fault-type" name="fault_type" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
                    <option value="">Semua Jenis</option>
                    @foreach ($faultTypes as $faultType)
                        <option value="{{ $faultType->value }}" @selected($filters['fault_type'] === $faultType->value)>{{ $faultType->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-status" class="block text-xs font-semibold text-slate-300 mb-1">Status Tiket</label>
                <select id="filter-ticket-status" name="ticket_status" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($ticketStatuses as $ticketStatus)
                        <option value="{{ $ticketStatus->value }}" @selected($filters['ticket_status'] === $ticketStatus->value)>{{ $ticketStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" id="btn-filter-notifications" class="flex-1 rounded-xl bg-amber-500 px-3 py-2 text-xs font-bold text-slate-950 hover:bg-amber-400 transition cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('fault-notifications.index') }}" class="rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-700">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <!-- Tabel Daftar Notifikasi Gangguan -->
    <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Prioritas</th>
                        <th class="px-4 py-3.5">Kode Lampu &amp; Lokasi</th>
                        <th class="px-4 py-3.5">Jenis Gangguan &amp; Pesan</th>
                        <th class="px-4 py-3.5">Tiket &amp; Status</th>
                        <th class="px-4 py-3.5">Waktu &amp; Kanal</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @php
                        $severityColors = [
                            'CRITICAL' => 'bg-rose-500/20 text-rose-300 border-rose-500/30',
                            'HIGH' => 'bg-orange-500/20 text-orange-300 border-orange-500/30',
                            'MEDIUM' => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                            'LOW' => 'bg-slate-700 text-slate-300 border-slate-600',
                        ];
                    @endphp
                    @forelse ($notifications as $notification)
                        @php
                            $ticket = $notification->faultTicket;
                            $lamp = $ticket?->lamp;
                            $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                            $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
                        @endphp
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-4 py-3.5 align-top">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $severityColors[$ticket?->severity ?? 'MEDIUM'] ?? $severityColors['MEDIUM'] }}">
                                    {{ $ticket?->severity ?? 'MEDIUM' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-mono font-bold text-amber-400">{{ $lamp?->lamp_code ?? '-' }}</div>
                                <div class="text-xs font-medium text-white">{{ $lamp?->name ?? '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $lamp?->location ?? '-' }}</div>
                                @if ($lamp !== null)
                                    <div class="mt-1 text-[11px] font-mono text-slate-500">
                                        {{ $lamp->latitude }}, {{ $lamp->longitude }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top max-w-md">
                                <div class="text-xs font-semibold text-white">
                                    {{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-300 mt-0.5">{{ $ticket?->title ?? '-' }}</div>
                                <details class="mt-1.5">
                                    <summary class="cursor-pointer text-[11px] text-sky-400 hover:text-sky-300">Lihat isi pesan notifikasi</summary>
                                    <pre class="mt-1.5 whitespace-pre-wrap rounded-lg border border-slate-800 bg-slate-950 p-2.5 text-[11px] text-slate-300 font-sans">{{ $notification->message }}</pre>
                                </details>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-mono text-xs font-bold text-slate-200">{{ $ticket?->ticket_code ?? '-' }}</div>
                                <div class="mt-1">
                                    @if ($ticket?->status === \App\Enums\TicketStatus::Resolved)
                                        <span class="inline-flex rounded-full bg-emerald-500/20 border border-emerald-500/30 px-2.5 py-0.5 text-xs font-semibold text-emerald-300">Resolved</span>
                                    @elseif ($ticket?->status === \App\Enums\TicketStatus::InProgress)
                                        <span class="inline-flex rounded-full bg-amber-500/20 border border-amber-500/30 px-2.5 py-0.5 text-xs font-semibold text-amber-300">In Progress</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-sky-500/20 border border-sky-500/30 px-2.5 py-0.5 text-xs font-semibold text-sky-300">Open</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-top text-xs whitespace-nowrap">
                                <div class="text-white font-medium">{{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}</div>
                                <div class="text-slate-400 mt-0.5">{{ $notification->channel->label() }}</div>
                                <span class="mt-1 inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $notification->wasSent() ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300' : 'bg-rose-500/15 border-rose-500/30 text-rose-300' }}">
                                    {{ $notification->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                @if ($ticket !== null)
                                    <a href="{{ route('fault-tickets.show', $ticket) }}" id="btn-open-ticket-{{ $ticket->id }}" class="rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-semibold text-amber-300 hover:bg-slate-700">
                                        Buka Tiket
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">Tidak ada notifikasi gangguan yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
