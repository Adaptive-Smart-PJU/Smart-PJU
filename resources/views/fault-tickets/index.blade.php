@extends('layouts.app', ['title' => 'Daftar Tiket Gangguan — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <span class="inline-block rounded-md bg-amber-500/15 px-2 py-0.5 text-[11px] font-mono font-semibold text-amber-300 mb-1">
                KAN-52 / KAN-53 • KF-12 Tiket Gangguan &amp; Progres Penanganan
            </span>
            <h1 class="text-2xl font-bold text-white">Daftar Tiket Gangguan &amp; Progres Penanganan</h1>
            <p class="text-sm text-slate-400">Pantau status tiket gangguan, ringkasan catatan penanganan terbaru, dan detail perbaikan setiap lampu PJU</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('fault-notifications.index') }}" class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-200 hover:bg-slate-700 transition">
                Lihat Notifikasi Masuk
            </a>
        </div>
    </div>

    <!-- Ringkasan Status Tiket -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Tiket</span>
            <div id="ticket-stat-total" class="mt-2 text-3xl font-bold text-white">{{ $summary['total'] ?? $tickets->count() }}</div>
            <div class="mt-1 text-xs text-slate-400">{{ $summary['unresolved'] ?? 0 }} masih aktif ditangani</div>
        </div>
        <div class="rounded-2xl border border-sky-500/30 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-sky-300">Open</span>
            <div id="ticket-stat-open" class="mt-2 text-3xl font-bold text-sky-400">{{ $summary['open'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-slate-400">Menunggu pemeriksaan awal</div>
        </div>
        <div class="rounded-2xl border border-amber-500/30 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-amber-300">In Progress</span>
            <div id="ticket-stat-in-progress" class="mt-2 text-3xl font-bold text-amber-400">{{ $summary['in_progress'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-slate-400">Sedang dalam perbaikan</div>
        </div>
        <div class="rounded-2xl border border-emerald-500/30 bg-slate-900/80 p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Resolved</span>
            <div id="ticket-stat-resolved" class="mt-2 text-3xl font-bold text-emerald-400">{{ $summary['resolved'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-slate-400">Penanganan selesai</div>
        </div>
    </div>

    <!-- Filter Tiket Gangguan -->
    <form method="GET" action="{{ route('fault-tickets.index') }}" class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-6">
            <div class="md:col-span-2">
                <label for="filter-ticket-search" class="block text-xs font-semibold text-slate-300 mb-1">Cari Kode Tiket / Lampu / Lokasi</label>
                <input
                    id="filter-ticket-search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Contoh: TKT-202612 atau PJU-TELU-001"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                >
            </div>
            <div>
                <label for="filter-ticket-status" class="block text-xs font-semibold text-slate-300 mb-1">Status Tiket</label>
                <select id="filter-ticket-status" name="status" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($ticketStatuses as $ticketStatus)
                        <option value="{{ $ticketStatus->value }}" @selected(($filters['status'] ?? '') === $ticketStatus->value)>{{ $ticketStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-severity" class="block text-xs font-semibold text-slate-300 mb-1">Prioritas</label>
                <select id="filter-ticket-severity" name="severity" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
                    <option value="">Semua Prioritas</option>
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $severity)
                        <option value="{{ $severity }}" @selected(($filters['severity'] ?? '') === $severity)>{{ $severity }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-fault-type" class="block text-xs font-semibold text-slate-300 mb-1">Jenis Gangguan</label>
                <select id="filter-ticket-fault-type" name="fault_type" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
                    <option value="">Semua Jenis</option>
                    @foreach ($faultTypes as $faultType)
                        <option value="{{ $faultType->value }}" @selected(($filters['fault_type'] ?? '') === $faultType->value)>{{ $faultType->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" id="btn-filter-tickets" class="flex-1 rounded-xl bg-amber-500 px-3 py-2 text-xs font-bold text-slate-950 hover:bg-amber-400 transition cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('fault-tickets.index') }}" class="rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-700">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Kode Tiket</th>
                        <th class="px-4 py-3.5">Lampu &amp; Lokasi</th>
                        <th class="px-4 py-3.5">Jenis Gangguan</th>
                        <th class="px-4 py-3.5">Prioritas</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Progres Penanganan</th>
                        <th class="px-4 py-3.5">Terdeteksi</th>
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
                    @forelse ($tickets as $ticket)
                        @php
                            $faultTypeEnum = \App\Enums\FaultType::tryFrom((string) $ticket->fault_type);
                            $latestFollowUp = $ticket->latestFollowUp;
                            $followUpCount = (int) ($ticket->follow_ups_count ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-4 py-3.5 align-top font-mono font-bold text-amber-400 whitespace-nowrap">{{ $ticket->ticket_code }}</td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-semibold text-white">{{ $ticket->lamp?->lamp_code ?? '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $ticket->lamp?->location ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-semibold text-white text-xs">{{ $faultTypeEnum?->label() ?? $ticket->fault_type }}</div>
                                <div class="text-xs text-slate-400 mt-0.5 line-clamp-1">{{ $ticket->title }}</div>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $severityColors[$ticket->severity] ?? $severityColors['MEDIUM'] }}">
                                    {{ $ticket->severity }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                @if ($ticket->status === \App\Enums\TicketStatus::Resolved)
                                    <span class="inline-flex rounded-full bg-emerald-500/20 border border-emerald-500/30 px-2.5 py-0.5 text-xs font-semibold text-emerald-300">Resolved</span>
                                @elseif ($ticket->status === \App\Enums\TicketStatus::InProgress)
                                    <span class="inline-flex rounded-full bg-amber-500/20 border border-amber-500/30 px-2.5 py-0.5 text-xs font-semibold text-amber-300">In Progress</span>
                                @else
                                    <span class="inline-flex rounded-full bg-sky-500/20 border border-sky-500/30 px-2.5 py-0.5 text-xs font-semibold text-sky-300">Open</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top max-w-xs">
                                <div class="text-xs font-semibold text-slate-200">{{ $followUpCount }} catatan</div>
                                @if ($latestFollowUp !== null)
                                    <div class="text-xs text-slate-400 mt-0.5 line-clamp-2">{{ $latestFollowUp->inspection_result }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $latestFollowUp->technician?->name ?? 'Teknisi' }} • {{ $latestFollowUp->inspected_at?->format('d/m/Y H:i') }}
                                    </div>
                                @else
                                    <div class="text-xs text-slate-500 mt-0.5">Belum ada catatan</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top text-xs text-slate-400 whitespace-nowrap">
                                {{ $ticket->detected_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                <a href="{{ route('fault-tickets.show', $ticket) }}" id="btn-view-ticket-{{ $ticket->id }}" class="rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-semibold text-amber-300 hover:bg-slate-700">
                                    Detail &amp; Tindak Lanjut
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">Tidak ada tiket gangguan yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
