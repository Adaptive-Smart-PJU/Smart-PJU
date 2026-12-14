@extends('layouts.app', ['title' => 'Daftar Tiket Gangguan — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 border-b-[1.5px] border-[#0B192C] pb-5 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="pju-eyebrow-pill mb-2">
                KAN-52 / KAN-53 • KF-12 TIKET GANGGUAN &amp; PROGRES PENANGANAN
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B192C]">Daftar Tiket Gangguan &amp; Progres Penanganan</h1>
            <p class="mt-1 text-sm text-[#475569]">Pantau status tiket gangguan, ringkasan catatan penanganan terbaru, dan detail perbaikan setiap lampu PJU</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('fault-notifications.index') }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                Lihat Notifikasi Masuk &rarr;
            </a>
        </div>
    </div>

    <!-- Ringkasan Status Tiket -->
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#0B192C] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Total Tiket</span>
            <div id="ticket-stat-total" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">{{ $summary['total'] ?? $tickets->count() }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">{{ $summary['unresolved'] ?? 0 }} aktif ditangani</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#C41E22] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#C41E22]">Open</span>
            <div id="ticket-stat-open" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#C41E22]">{{ $summary['open'] ?? 0 }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Menunggu pemeriksaan</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#FBBF24] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#B45309]">In Progress</span>
            <div id="ticket-stat-in-progress" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#B45309]">{{ $summary['in_progress'] ?? 0 }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Dalam perbaikan</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#059669] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#059669]">Resolved</span>
            <div id="ticket-stat-resolved" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#059669]">{{ $summary['resolved'] ?? 0 }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Penanganan selesai</div>
        </div>
    </div>

    <!-- Filter Tiket Gangguan -->
    <form method="GET" action="{{ route('fault-tickets.index') }}" class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-3.5 sm:p-4">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-6">
            <div class="col-span-2">
                <label for="filter-ticket-search" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Cari Kode Tiket / Lampu / Lokasi</label>
                <input
                    id="filter-ticket-search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Contoh: TKT-202612 atau PJU-TELU-001"
                    class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                >
            </div>
            <div>
                <label for="filter-ticket-status" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Status Tiket</label>
                <select id="filter-ticket-status" name="status" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($ticketStatuses as $ticketStatus)
                        <option value="{{ $ticketStatus->value }}" @selected(($filters['status'] ?? '') === $ticketStatus->value)>{{ $ticketStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-severity" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Prioritas</label>
                <select id="filter-ticket-severity" name="severity" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    <option value="">Semua Prioritas</option>
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $severity)
                        <option value="{{ $severity }}" @selected(($filters['severity'] ?? '') === $severity)>{{ $severity }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-fault-type" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Jenis Gangguan</label>
                <select id="filter-ticket-fault-type" name="fault_type" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    <option value="">Semua Jenis</option>
                    @foreach ($faultTypes as $faultType)
                        <option value="{{ $faultType->value }}" @selected(($filters['fault_type'] ?? '') === $faultType->value)>{{ $faultType->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 md:col-span-1 flex items-end gap-2">
                <button type="submit" id="btn-filter-tickets" class="flex-1 bg-[#C41E22] px-3 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('fault-tickets.index') }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-2 font-mono text-xs font-bold uppercase text-[#0B192C] hover:bg-[#F1F5F9]">
                    Reset
                </a>
            </div>
        </div>
    </form>

    @php
        $severityColors = [
            'CRITICAL' => 'bg-[#C41E22] text-white border-[#C41E22]',
            'HIGH' => 'bg-[#FEF2F2] text-[#C41E22] border-[#C41E22]',
            'MEDIUM' => 'bg-[#FEF3C7] text-[#B45309] border-[#F59E0B]',
            'LOW' => 'bg-[#F1F5F9] text-[#475569] border-[#94A3B8]',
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
            <div class="border-[1.5px] border-[#0B192C] bg-white p-4 flex flex-col gap-2.5">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-mono text-sm font-extrabold text-[#0B192C]">{{ $ticket->ticket_code }}</span>
                    <div class="flex items-center gap-1.5">
                        <span class="inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $severityColors[$ticket->severity] ?? $severityColors['MEDIUM'] }}">
                            {{ $ticket->severity }}
                        </span>
                        @if ($ticket->status === \App\Enums\TicketStatus::Resolved)
                            <span class="inline-flex bg-[#ECFDF5] border border-[#059669] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]">Resolved</span>
                        @elseif ($ticket->status === \App\Enums\TicketStatus::InProgress)
                            <span class="inline-flex bg-[#FEF3C7] border border-[#F59E0B] px-2 py-0.5 font-mono text-[10px] font-bold text-[#B45309]">In Progress</span>
                        @else
                            <span class="inline-flex bg-[#EFF6FF] border border-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold text-[#0B192C]">Open</span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="font-mono text-xs font-bold text-[#0B192C]">{{ $ticket->lamp?->lamp_code ?? '-' }}</div>
                    <div class="text-xs font-bold text-[#0B192C] mt-0.5">{{ $faultTypeEnum?->label() ?? $ticket->fault_type }}</div>
                    <div class="text-xs text-[#475569]">{{ $ticket->title }}</div>
                    <div class="text-[11px] text-[#64748B] mt-0.5">{{ $ticket->lamp?->location ?? '-' }}</div>
                </div>

                <div class="border-y border-[#E2E8F0] py-2 text-xs">
                    <div class="font-mono font-bold text-[#0B192C]">{{ $followUpCount }} catatan</div>
                    @if ($latestFollowUp !== null)
                        <div class="text-[#475569] mt-0.5 line-clamp-2">{{ $latestFollowUp->inspection_result }}</div>
                        <div class="font-mono text-[11px] text-[#64748B] mt-0.5">{{ $latestFollowUp->technician?->name ?? 'Teknisi' }} • {{ $latestFollowUp->inspected_at?->format('d/m/Y H:i') }}</div>
                    @else
                        <div class="text-[#94A3B8] mt-0.5">Belum ada catatan</div>
                    @endif
                </div>

                <div class="font-mono text-[11px] text-[#64748B]">Terdeteksi: {{ $ticket->detected_at?->format('d/m/Y H:i') ?? '-' }}</div>
                <a href="{{ route('fault-tickets.show', $ticket) }}" id="mobile-btn-view-ticket-{{ $ticket->id }}" class="inline-flex w-full items-center justify-center gap-1 border-[1.5px] border-[#0B192C] bg-white px-3 py-2 font-mono text-xs font-bold text-[#0B192C]">
                    Detail &amp; Tindak Lanjut &rarr;
                </a>
            </div>
        @empty
            <div class="border-[1.5px] border-[#0B192C] bg-white p-6 text-center text-sm text-[#64748B]">Tidak ada tiket gangguan yang sesuai dengan filter.</div>
        @endforelse
    </div>

    <!-- Desktop Table: Daftar Tiket Gangguan -->
    <div class="hidden md:block overflow-hidden border-[1.5px] border-[#0B192C] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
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
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($tickets as $ticket)
                        @php
                            $faultTypeEnum = \App\Enums\FaultType::tryFrom((string) $ticket->fault_type);
                            $latestFollowUp = $ticket->latestFollowUp;
                            $followUpCount = (int) ($ticket->follow_ups_count ?? 0);
                        @endphp
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3.5 align-top font-mono font-bold text-[#0B192C] whitespace-nowrap">{{ $ticket->ticket_code }}</td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-mono font-bold text-[#0B192C]">{{ $ticket->lamp?->lamp_code ?? '-' }}</div>
                                <div class="text-xs text-[#64748B]">{{ $ticket->lamp?->location ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-bold text-[#0B192C] text-xs">{{ $faultTypeEnum?->label() ?? $ticket->fault_type }}</div>
                                <div class="text-xs text-[#475569] mt-0.5 line-clamp-1">{{ $ticket->title }}</div>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $severityColors[$ticket->severity] ?? $severityColors['MEDIUM'] }}">
                                    {{ $ticket->severity }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                @if ($ticket->status === \App\Enums\TicketStatus::Resolved)
                                    <span class="inline-flex bg-[#ECFDF5] border border-[#059669] px-2 py-0.5 font-mono text-[11px] font-bold text-[#059669]">Resolved</span>
                                @elseif ($ticket->status === \App\Enums\TicketStatus::InProgress)
                                    <span class="inline-flex bg-[#FEF3C7] border border-[#F59E0B] px-2 py-0.5 font-mono text-[11px] font-bold text-[#B45309]">In Progress</span>
                                @else
                                    <span class="inline-flex bg-[#EFF6FF] border border-[#0B192C] px-2 py-0.5 font-mono text-[11px] font-bold text-[#0B192C]">Open</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top max-w-xs">
                                <div class="font-mono text-xs font-bold text-[#0B192C]">{{ $followUpCount }} catatan</div>
                                @if ($latestFollowUp !== null)
                                    <div class="text-xs text-[#475569] mt-0.5 line-clamp-2">{{ $latestFollowUp->inspection_result }}</div>
                                    <div class="font-mono text-[11px] text-[#64748B] mt-0.5">
                                        {{ $latestFollowUp->technician?->name ?? 'Teknisi' }} • {{ $latestFollowUp->inspected_at?->format('d/m/Y H:i') }}
                                    </div>
                                @else
                                    <div class="text-xs text-[#94A3B8] mt-0.5">Belum ada catatan</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top font-mono text-xs text-[#64748B] whitespace-nowrap">
                                {{ $ticket->detected_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                <a href="{{ route('fault-tickets.show', $ticket) }}" id="btn-view-ticket-{{ $ticket->id }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-xs font-bold text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                                    Detail &amp; Tindak Lanjut &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-[#64748B]">Tidak ada tiket gangguan yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
