@extends('layouts.app', ['title' => 'Notifikasi Gangguan Masuk — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 border-b-[1.5px] border-[#0B192C] pb-5 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="pju-eyebrow-pill mb-2">
                KAN-49 • KF-10 NOTIFIKASI GANGGUAN
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B192C]">Daftar Notifikasi Gangguan Masuk</h1>
            <p class="mt-1 text-sm text-[#475569]">
                Pantau seluruh peringatan gangguan lampu PJU beserta lokasi, waktu kejadian, dan prioritas penanganan segera
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('fault-tickets.index') }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                Lihat Tiket Gangguan Aktif &rarr;
            </a>
        </div>
    </div>

    <!-- Ringkasan Notifikasi -->
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#0B192C] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Total Notifikasi</span>
            <div id="notif-stat-total" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">{{ $summary['total'] }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">{{ $summary['sent'] }} terkirim, {{ $summary['failed'] }} gagal</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#C41E22] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#C41E22]">Prioritas Tinggi</span>
            <div id="notif-stat-critical-high" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#C41E22]">{{ $summary['critical_high'] }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Penanganan segera</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#0B192C] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#0B192C]">Open</span>
            <div id="notif-stat-open" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">{{ $summary['open'] }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Belum ditindaklanjuti</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#FBBF24] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#B45309]">Sedang Ditangani</span>
            <div id="notif-stat-in-progress" class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#B45309]">{{ $summary['in_progress'] }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Status In Progress</div>
        </div>
    </div>

    <!-- Filter Notifikasi -->
    <form method="GET" action="{{ route('fault-notifications.index') }}" class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-3.5 sm:p-4">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-6">
            <div class="col-span-2">
                <label for="filter-search" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Cari Lampu / Lokasi / Tiket</label>
                <input
                    id="filter-search"
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Contoh: PJU-TELU-001 atau Buahbatu"
                    class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                >
            </div>
            <div>
                <label for="filter-severity" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Prioritas</label>
                <select id="filter-severity" name="severity" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    <option value="">Semua Prioritas</option>
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $severity)
                        <option value="{{ $severity }}" @selected($filters['severity'] === $severity)>{{ $severity }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-fault-type" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Jenis Gangguan</label>
                <select id="filter-fault-type" name="fault_type" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    <option value="">Semua Jenis</option>
                    @foreach ($faultTypes as $faultType)
                        <option value="{{ $faultType->value }}" @selected($filters['fault_type'] === $faultType->value)>{{ $faultType->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-ticket-status" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Status Tiket</label>
                <select id="filter-ticket-status" name="ticket_status" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($ticketStatuses as $ticketStatus)
                        <option value="{{ $ticketStatus->value }}" @selected($filters['ticket_status'] === $ticketStatus->value)>{{ $ticketStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 md:col-span-1 flex items-end gap-2">
                <button type="submit" id="btn-filter-notifications" class="flex-1 bg-[#C41E22] px-3 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('fault-notifications.index') }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-2 font-mono text-xs font-bold uppercase text-[#0B192C] hover:bg-[#F1F5F9]">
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

    <!-- Mobile Cards: Daftar Notifikasi Gangguan -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($notifications as $notification)
            @php
                $ticket = $notification->faultTicket;
                $lamp = $ticket?->lamp;
                $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
            @endphp
            <div class="border-[1.5px] border-[#0B192C] bg-white p-4 flex flex-col gap-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $severityColors[$ticket?->severity ?? 'MEDIUM'] ?? $severityColors['MEDIUM'] }}">
                        {{ $ticket?->severity ?? 'MEDIUM' }}
                    </span>
                    @if ($ticket?->status === \App\Enums\TicketStatus::Resolved)
                        <span class="inline-flex bg-[#ECFDF5] border border-[#059669] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]">Resolved</span>
                    @elseif ($ticket?->status === \App\Enums\TicketStatus::InProgress)
                        <span class="inline-flex bg-[#FEF3C7] border border-[#F59E0B] px-2 py-0.5 font-mono text-[10px] font-bold text-[#B45309]">In Progress</span>
                    @else
                        <span class="inline-flex bg-[#EFF6FF] border border-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold text-[#0B192C]">Open</span>
                    @endif
                </div>
                <div>
                    <div class="font-mono text-xs font-extrabold text-[#0B192C]">{{ $lamp?->lamp_code ?? '-' }} • {{ $ticket?->ticket_code ?? '-' }}</div>
                    <div class="text-xs font-bold text-[#0B192C] mt-0.5">{{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}</div>
                    <div class="text-xs text-[#475569]">{{ $ticket?->title ?? '-' }}</div>
                    <div class="text-[11px] text-[#64748B] mt-0.5">{{ $lamp?->location ?? '-' }}</div>
                </div>
                <details class="border-t border-[#E2E8F0] pt-2">
                    <summary class="cursor-pointer font-mono text-[11px] font-bold text-[#C41E22]">Lihat isi pesan notifikasi</summary>
                    <pre class="mt-1.5 whitespace-pre-wrap border border-[#CBD5E1] bg-[#F8FAFC] p-2.5 text-[11px] text-[#0B192C] font-sans">{{ $notification->message }}</pre>
                </details>
                <div class="flex items-center justify-between font-mono text-[11px] text-[#64748B]">
                    <span>{{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}</span>
                    <span>{{ $notification->channel->label() }} ({{ $notification->status->label() }})</span>
                </div>
                @if ($ticket !== null)
                    <a href="{{ route('fault-tickets.show', $ticket) }}" id="mobile-btn-open-ticket-{{ $ticket->id }}" class="inline-flex w-full items-center justify-center gap-1 border-[1.5px] border-[#0B192C] bg-white px-3 py-2 font-mono text-xs font-bold text-[#0B192C]">
                        Buka Tiket &rarr;
                    </a>
                @endif
            </div>
        @empty
            <div class="border-[1.5px] border-[#0B192C] bg-white p-6 text-center text-sm text-[#64748B]">Tidak ada notifikasi gangguan yang sesuai dengan filter.</div>
        @endforelse
    </div>

    <!-- Tabel Daftar Notifikasi Gangguan (Desktop) -->
    <div class="hidden md:block overflow-hidden border-[1.5px] border-[#0B192C] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                    <tr>
                        <th class="px-4 py-3.5">Prioritas</th>
                        <th class="px-4 py-3.5">Kode Lampu &amp; Lokasi</th>
                        <th class="px-4 py-3.5">Jenis Gangguan &amp; Pesan</th>
                        <th class="px-4 py-3.5">Tiket &amp; Status</th>
                        <th class="px-4 py-3.5">Waktu &amp; Kanal</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($notifications as $notification)
                        @php
                            $ticket = $notification->faultTicket;
                            $lamp = $ticket?->lamp;
                            $faultType = $ticket !== null ? \App\Enums\FaultType::tryFrom((string) $ticket->fault_type) : null;
                            $occurredAt = $ticket?->detected_at ?? $notification->sent_at ?? $notification->created_at;
                        @endphp
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3.5 align-top">
                                <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $severityColors[$ticket?->severity ?? 'MEDIUM'] ?? $severityColors['MEDIUM'] }}">
                                    {{ $ticket?->severity ?? 'MEDIUM' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-mono font-bold text-[#0B192C]">{{ $lamp?->lamp_code ?? '-' }}</div>
                                <div class="text-xs font-semibold text-[#0B192C]">{{ $lamp?->name ?? '-' }}</div>
                                <div class="text-xs text-[#64748B]">{{ $lamp?->location ?? '-' }}</div>
                                @if ($lamp !== null)
                                    <div class="mt-1 text-[11px] font-mono text-[#94A3B8]">
                                        {{ $lamp->latitude }}, {{ $lamp->longitude }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top max-w-md">
                                <div class="text-xs font-bold text-[#0B192C]">
                                    {{ $faultType?->label() ?? $ticket?->fault_type ?? '-' }}
                                </div>
                                <div class="text-xs text-[#475569] mt-0.5">{{ $ticket?->title ?? '-' }}</div>
                                <details class="mt-1.5">
                                    <summary class="cursor-pointer font-mono text-[11px] font-bold text-[#C41E22] hover:underline">Lihat isi pesan notifikasi</summary>
                                    <pre class="mt-1.5 whitespace-pre-wrap border border-[#CBD5E1] bg-[#F8FAFC] p-2.5 text-[11px] text-[#0B192C] font-sans">{{ $notification->message }}</pre>
                                </details>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-mono text-xs font-bold text-[#0B192C]">{{ $ticket?->ticket_code ?? '-' }}</div>
                                <div class="mt-1">
                                    @if ($ticket?->status === \App\Enums\TicketStatus::Resolved)
                                        <span class="inline-flex bg-[#ECFDF5] border border-[#059669] px-2 py-0.5 font-mono text-[11px] font-bold text-[#059669]">Resolved</span>
                                    @elseif ($ticket?->status === \App\Enums\TicketStatus::InProgress)
                                        <span class="inline-flex bg-[#FEF3C7] border border-[#F59E0B] px-2 py-0.5 font-mono text-[11px] font-bold text-[#B45309]">In Progress</span>
                                    @else
                                        <span class="inline-flex bg-[#EFF6FF] border border-[#0B192C] px-2 py-0.5 font-mono text-[11px] font-bold text-[#0B192C]">Open</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-top text-xs whitespace-nowrap">
                                <div class="font-mono text-[#0B192C] font-semibold">{{ $occurredAt?->format('d/m/Y H:i') ?? '-' }}</div>
                                <div class="text-[#64748B] mt-0.5">{{ $notification->channel->label() }}</div>
                                <span class="mt-1 inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $notification->wasSent() ? 'bg-[#ECFDF5] border-[#059669] text-[#059669]' : 'bg-[#FEF2F2] border-[#C41E22] text-[#C41E22]' }}">
                                    {{ $notification->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                @if ($ticket !== null)
                                    <a href="{{ route('fault-tickets.show', $ticket) }}" id="btn-open-ticket-{{ $ticket->id }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-xs font-bold text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                                        Buka Tiket &rarr;
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[#64748B]">Tidak ada notifikasi gangguan yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
