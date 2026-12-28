@extends('layouts.app', ['title' => "Tiket {$ticket->ticket_code} — Smart-PJU"])

@section('content')
<div class="flex flex-col gap-6">
    {{-- Breadcrumb & Header --}}
    <div class="border-b-[1.5px] border-[#0B192C] pb-5">
        <a href="{{ route('fault-tickets.index') }}" class="font-mono text-xs font-bold uppercase tracking-wider text-[#C41E22] hover:underline">&larr; Kembali ke Daftar Tiket</a>
        <h1 class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">{{ $ticket->title }}</h1>
        <p class="mt-1 font-mono text-xs text-[#475569]">Tiket {{ $ticket->ticket_code }} — {{ $ticket->lamp?->lamp_code }} • {{ $ticket->lamp?->location }}</p>
    </div>

    {{-- Ticket Detail Cards --}}
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#C41E22] bg-white p-6">
            <h2 class="text-base font-extrabold text-[#0B192C] mb-4 border-b border-[#E2E8F0] pb-2">Informasi Tiket Gangguan</h2>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Kode Tiket</dt>
                    <dd class="font-mono font-bold text-[#0B192C] mt-0.5">{{ $ticket->ticket_code }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Jenis Gangguan</dt>
                    @php
                        $faultTypeEnum = \App\Enums\FaultType::tryFrom((string) $ticket->fault_type);
                    @endphp
                    <dd class="font-bold text-[#0B192C] mt-0.5">
                        {{ $faultTypeEnum?->label() ?? $ticket->fault_type }}
                        <span class="block font-mono text-[11px] text-[#64748B]">{{ $ticket->fault_type }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Prioritas</dt>
                    <dd class="mt-0.5">
                        @php
                            $severityColors = [
                                'CRITICAL' => 'bg-[#C41E22] text-white border-[#C41E22]',
                                'HIGH' => 'bg-[#FEF2F2] text-[#C41E22] border-[#C41E22]',
                                'MEDIUM' => 'bg-[#FEF3C7] text-[#B45309] border-[#F59E0B]',
                                'LOW' => 'bg-[#F1F5F9] text-[#475569] border-[#94A3B8]',
                            ];
                        @endphp
                        <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $severityColors[$ticket->severity] ?? $severityColors['MEDIUM'] }}">
                            {{ $ticket->severity }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Status</dt>
                    <dd class="mt-0.5">
                        @php
                            $statusBadgeClasses = match ($ticket->status) {
                                \App\Enums\TicketStatus::Resolved => 'bg-[#ECFDF5] border-[#059669] text-[#059669]',
                                \App\Enums\TicketStatus::InProgress => 'bg-[#FEF3C7] border-[#F59E0B] text-[#B45309]',
                                default => 'bg-[#EFF6FF] border-[#0B192C] text-[#0B192C]',
                            };
                        @endphp
                        <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $statusBadgeClasses }}">
                            {{ $ticket->status->label() }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Waktu Terdeteksi</dt>
                    <dd class="font-mono text-xs text-[#0B192C] mt-0.5">{{ $ticket->detected_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Pelapor</dt>
                    <dd class="text-[#0B192C] font-semibold mt-0.5">{{ $ticket->reporter?->name ?? 'Sistem (Otomatis)' }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Teknisi Ditugaskan</dt>
                    <dd class="text-[#0B192C] font-semibold mt-0.5">{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Waktu Selesai</dt>
                    <dd class="font-mono text-xs text-[#0B192C] mt-0.5">{{ $ticket->resolved_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Deskripsi</dt>
                    <dd class="text-[#475569] text-sm mt-1">{{ $ticket->description ?? 'Tidak ada deskripsi tambahan.' }}</dd>
                </div>
            </dl>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#0B192C] bg-white p-6">
            <div class="flex items-center justify-between mb-4 border-b border-[#E2E8F0] pb-2">
                <h2 class="text-base font-extrabold text-[#0B192C]">Informasi Lampu Terkait</h2>
                @if ($ticket->lamp)
                    <a href="{{ route('lamps.show', $ticket->lamp) }}" class="font-mono text-xs font-bold text-[#C41E22] hover:underline">
                        Lihat Detail Lampu &rarr;
                    </a>
                @endif
            </div>
            @if ($ticket->lamp)
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Kode Lampu</dt>
                        <dd class="font-mono font-bold text-[#0B192C] mt-0.5">{{ $ticket->lamp->lamp_code }}</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">ID Controller</dt>
                        <dd class="font-mono font-bold text-[#C41E22] mt-0.5">{{ $ticket->lamp->controller_device_id }}</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Lokasi</dt>
                        <dd class="text-[#0B192C] mt-0.5">{{ $ticket->lamp->location }}</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Koordinat</dt>
                        <dd class="font-mono text-xs text-[#0B192C] mt-0.5">{{ $ticket->lamp->latitude }}, {{ $ticket->lamp->longitude }}</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Status &amp; Intensitas</dt>
                        <dd class="font-bold text-[#0B192C] mt-0.5">{{ $ticket->lamp->power_status }} ({{ $ticket->lamp->intensity_percent }}%)</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Sensor Arus</dt>
                        <dd class="font-mono text-xs text-[#0B192C] mt-0.5">{{ $ticket->lamp->current_ampere }} A ({{ $ticket->lamp->power_watt }} W)</dd>
                    </div>
                </dl>
            @else
                <p class="text-sm text-[#64748B]">Data lampu tidak tersedia.</p>
            @endif
        </div>
    </div>

    {{-- KAN-54: Update Status Penanganan Tiket --}}
    <div class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#059669] bg-white p-5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <span class="inline-block bg-[#ECFDF5] border border-[#059669] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-[#059669] mb-1.5">
                    KAN-54 • Status Penanganan Tiket
                </span>
                <h2 class="text-base font-extrabold text-[#0B192C]">Perbarui Status Penyelesaian Tiket</h2>
                <p class="text-xs text-[#475569]">
                    @if ($ticket->status === \App\Enums\TicketStatus::Resolved)
                        Tiket sudah berstatus Resolved. Anda dapat membuka kembali tiket jika gangguan muncul lagi.
                    @else
                        Tandai tiket sebagai Resolved setelah lampu kembali menyala normal, atau ubah status penanganan.
                    @endif
                </p>
            </div>

            @if ($ticket->status !== \App\Enums\TicketStatus::Resolved)
                <div class="flex flex-col gap-3 w-full lg:w-auto lg:min-w-[460px]">
                    <form method="POST" action="{{ route('fault-tickets.status.update', $ticket) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="RESOLVED">
                        <input
                            type="text"
                            id="resolution_note"
                            name="resolution_note"
                            placeholder="Catatan penyelesaian (opsional), mis: Lampu menyala normal 0.45 A"
                            class="flex-1 border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                        >
                        <button
                            type="submit"
                            id="btn-resolve-ticket"
                            class="whitespace-nowrap border-[1.5px] border-[#059669] bg-[#059669] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#047857] transition cursor-pointer"
                        >
                            Tandai Selesai (Resolved)
                        </button>
                    </form>

                    <form method="POST" action="{{ route('fault-tickets.status.update', $ticket) }}" class="flex items-center justify-end gap-2">
                        @csrf
                        @method('PATCH')
                        <label for="ticket-status-select" class="font-mono text-[11px] font-bold uppercase text-[#64748B]">Atau ubah status:</label>
                        <select id="ticket-status-select" name="status" class="border-[1.5px] border-[#CBD5E1] bg-white px-2.5 py-1.5 font-mono text-xs font-bold text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                            @foreach (\App\Enums\TicketStatus::cases() as $ticketStatus)
                                <option value="{{ $ticketStatus->value }}" @selected($ticket->status === $ticketStatus)>{{ $ticketStatus->label() }}</option>
                            @endforeach
                        </select>
                        <button
                            type="submit"
                            id="btn-update-ticket-status"
                            class="border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition cursor-pointer"
                        >
                            Simpan Status
                        </button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('fault-tickets.status.update', $ticket) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="IN_PROGRESS">
                    <button
                        type="submit"
                        id="btn-reopen-ticket"
                        class="border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition cursor-pointer"
                    >
                        Buka Kembali (In Progress)
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Follow-Up History --}}
    <div class="border-[1.5px] border-[#0B192C] bg-white p-4 sm:p-6">
        <h2 class="text-base font-extrabold text-[#0B192C] mb-4">Riwayat Tindak Lanjut ({{ $ticket->followUps->count() }} catatan)</h2>

        <!-- Mobile Cards: Riwayat Tindak Lanjut -->
        <div class="md:hidden flex flex-col gap-3">
            @forelse ($ticket->followUps as $followUp)
                @php
                    $followUpStatusBadge = match ($followUp->status_after) {
                        \App\Enums\TicketStatus::Resolved => 'bg-[#ECFDF5] border-[#059669] text-[#059669]',
                        \App\Enums\TicketStatus::InProgress => 'bg-[#FEF3C7] border-[#F59E0B] text-[#B45309]',
                        default => 'bg-[#EFF6FF] border-[#0B192C] text-[#0B192C]',
                    };
                    $canEditFollowUp = $followUp->technician_id === null || $followUp->technician_id === auth()->id();
                    $canDeleteFollowUp = $ticket->status !== \App\Enums\TicketStatus::Resolved
                        && $canEditFollowUp;
                @endphp
                <div class="border border-[#CBD5E1] bg-[#F8FAFC] p-3.5 flex flex-col gap-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] text-[#64748B]">{{ $followUp->inspected_at?->format('d/m/Y H:i') }}</span>
                        <span class="inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $followUpStatusBadge }}">
                            {{ $followUp->status_after?->label() ?? '-' }}
                        </span>
                    </div>
                    <div class="font-bold text-[#0B192C]">{{ $followUp->technician?->name ?? '-' }}</div>
                    <div class="text-[#0B192C]">{{ $followUp->inspection_result }}</div>
                    @if ($followUp->repair_action)
                        <div class="text-[#475569]"><strong class="text-[#0B192C]">Tindakan:</strong> {{ $followUp->repair_action }}</div>
                    @endif
                    @if ($followUp->replaced_components)
                        <div class="font-mono text-[#B45309]"><strong>Komponen:</strong> {{ $followUp->replaced_components }}</div>
                    @endif
                    @if ($canEditFollowUp || $canDeleteFollowUp)
                        <div class="pt-2 mt-1 border-t border-[#E2E8F0] flex flex-col gap-2">
                            @if ($canEditFollowUp)
                                <button
                                    type="button"
                                    id="btn-edit-follow-up-mobile-{{ $followUp->id }}"
                                    onclick="openEditFollowUpModal({{ Js::from([
                                        'action' => route('fault-tickets.follow-ups.update', [$ticket, $followUp]),
                                        'inspection_result' => $followUp->inspection_result,
                                        'repair_action' => $followUp->repair_action ?? '',
                                        'replaced_components' => $followUp->replaced_components ?? '',
                                        'inspected_at' => $followUp->inspected_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'),
                                        'status_after' => $followUp->status_after?->value ?? 'IN_PROGRESS',
                                    ]) }})"
                                    class="w-full border border-[#0B192C] bg-[#FBBF24] px-2.5 py-1.5 font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F59E0B] transition cursor-pointer"
                                >
                                    Edit Catatan
                                </button>
                            @endif
                            @if ($canDeleteFollowUp)
                                <form
                                    method="POST"
                                    action="{{ route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]) }}"
                                    onsubmit="return confirm('Hapus catatan tindak lanjut ini? Tindakan ini tidak dapat dibatalkan.')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        id="btn-delete-follow-up-mobile-{{ $followUp->id }}"
                                        class="w-full border border-[#C41E22] bg-[#C41E22] px-2.5 py-1.5 font-mono text-[11px] font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                                    >
                                        Hapus Catatan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="border border-[#CBD5E1] p-4 text-center text-xs text-[#64748B]">Belum ada catatan tindak lanjut pada tiket ini.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Riwayat Tindak Lanjut -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase text-[#475569]">
                    <tr>
                        <th class="px-3 py-2.5">Waktu Pemeriksaan</th>
                        <th class="px-3 py-2.5">Teknisi</th>
                        <th class="px-3 py-2.5">Hasil Pemeriksaan Lapangan</th>
                        <th class="px-3 py-2.5">Tindakan Perbaikan</th>
                        <th class="px-3 py-2.5">Komponen Diganti</th>
                        <th class="px-3 py-2.5">Status Setelah</th>
                        <th class="px-3 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($ticket->followUps as $followUp)
                        @php
                            $followUpStatusBadge = match ($followUp->status_after) {
                                \App\Enums\TicketStatus::Resolved => 'bg-[#ECFDF5] border-[#059669] text-[#059669]',
                                \App\Enums\TicketStatus::InProgress => 'bg-[#FEF3C7] border-[#F59E0B] text-[#B45309]',
                                default => 'bg-[#EFF6FF] border-[#0B192C] text-[#0B192C]',
                            };
                            $canEditFollowUp = $followUp->technician_id === null || $followUp->technician_id === auth()->id();
                            $canDeleteFollowUp = $ticket->status !== \App\Enums\TicketStatus::Resolved
                                && $canEditFollowUp;
                        @endphp
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-3 py-2.5 font-mono text-xs text-[#64748B] whitespace-nowrap">{{ $followUp->inspected_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-2.5 text-xs font-bold text-[#0B192C]">{{ $followUp->technician?->name ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-xs text-[#0B192C]">{{ $followUp->inspection_result }}</td>
                            <td class="px-3 py-2.5 text-xs text-[#475569]">{{ $followUp->repair_action ?? '-' }}</td>
                            <td class="px-3 py-2.5 font-mono text-xs font-semibold text-[#B45309]">{{ $followUp->replaced_components ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                                <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $followUpStatusBadge }}">
                                    {{ $followUp->status_after?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                @if ($canEditFollowUp || $canDeleteFollowUp)
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if ($canEditFollowUp)
                                            <button
                                                type="button"
                                                id="btn-edit-follow-up-{{ $followUp->id }}"
                                                onclick="openEditFollowUpModal({{ Js::from([
                                                    'action' => route('fault-tickets.follow-ups.update', [$ticket, $followUp]),
                                                    'inspection_result' => $followUp->inspection_result,
                                                    'repair_action' => $followUp->repair_action ?? '',
                                                    'replaced_components' => $followUp->replaced_components ?? '',
                                                    'inspected_at' => $followUp->inspected_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'),
                                                    'status_after' => $followUp->status_after?->value ?? 'IN_PROGRESS',
                                                ]) }})"
                                                class="border border-[#0B192C] bg-[#FBBF24] px-2.5 py-1 font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F59E0B] transition cursor-pointer"
                                            >
                                                Edit
                                            </button>
                                        @endif
                                        @if ($canDeleteFollowUp)
                                            <form
                                                method="POST"
                                                action="{{ route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]) }}"
                                                onsubmit="return confirm('Hapus catatan tindak lanjut ini? Tindakan ini tidak dapat dibatalkan.')"
                                                class="inline-block"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    id="btn-delete-follow-up-{{ $followUp->id }}"
                                                    class="border border-[#C41E22] bg-[#C41E22] px-2.5 py-1 font-mono text-[11px] font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="font-mono text-xs text-[#94A3B8]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-4 text-center text-[#64748B]">Belum ada catatan tindak lanjut pada tiket ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Follow-Up Form (KAN-52) --}}
    @if ($ticket->status !== \App\Enums\TicketStatus::Resolved)
        <div class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#FBBF24] bg-white p-6">
            <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                <span class="inline-block bg-[#FBBF24] border border-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">
                    KAN-52 • Pencatatan Tindak Lanjut
                </span>
                <h2 class="text-base font-extrabold text-[#0B192C]">Tambah Catatan Pemeriksaan &amp; Perbaikan</h2>
                <p class="text-xs text-[#475569]">Catat hasil pemeriksaan lapangan dan tindakan perbaikan yang dilakukan pada tiket gangguan ini</p>
            </div>

            <form method="POST" action="{{ route('fault-tickets.follow-ups.store', $ticket) }}" class="flex flex-col gap-3">
                @csrf
                <div>
                    <label for="inspection_result" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Hasil Pemeriksaan Lapangan <span class="text-[#C41E22]">*</span></label>
                    <textarea
                        id="inspection_result"
                        name="inspection_result"
                        rows="3"
                        required
                        placeholder="Contoh: Ditemukan driver LED terbakar, terminal konektor dalam kondisi korosi ringan, tegangan masuk normal 220V..."
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >{{ old('inspection_result') }}</textarea>
                </div>

                <div>
                    <label for="repair_action" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Tindakan Perbaikan yang Dilakukan</label>
                    <textarea
                        id="repair_action"
                        name="repair_action"
                        rows="2"
                        placeholder="Contoh: Melepas unit driver lama, membersihkan soket konektor, memasang driver LED pengganti 100W baru..."
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >{{ old('repair_action') }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="replaced_components" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Komponen yang Diganti</label>
                        <input
                            id="replaced_components"
                            type="text"
                            name="replaced_components"
                            value="{{ old('replaced_components') }}"
                            placeholder="Contoh: Driver LED 100W, Fuse 10A, Gasket silikon"
                            class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="inspected_at" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Waktu Pemeriksaan <span class="text-[#C41E22]">*</span></label>
                        <input
                            id="inspected_at"
                            type="datetime-local"
                            name="inspected_at"
                            value="{{ old('inspected_at', now()->format('Y-m-d\TH:i')) }}"
                            required
                            class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="status_after" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Status Tiket Setelah Disimpan</label>
                        <select
                            id="status_after"
                            name="status_after"
                            class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                        >
                            <option value="IN_PROGRESS" @selected(old('status_after', 'IN_PROGRESS') === 'IN_PROGRESS')>In Progress (Masih Ditangani)</option>
                            <option value="RESOLVED" @selected(old('status_after') === 'RESOLVED')>Resolved (Selesai Diperbaiki)</option>
                        </select>
                    </div>
                </div>

                <button type="submit" id="btn-submit-follow-up" class="mt-1 w-full bg-[#C41E22] px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer">
                    Simpan Catatan Tindak Lanjut (KAN-52)
                </button>
            </form>
        </div>
    @else
        <div class="border-[1.5px] border-[#059669] bg-[#ECFDF5] p-6 text-center">
            <p class="font-mono text-sm font-bold text-[#059669]">Tiket ini telah diselesaikan pada {{ $ticket->resolved_at?->format('d/m/Y H:i:s') }}.</p>
        </div>
    @endif
</div>

{{-- Modal Edit Catatan Tindak Lanjut (KAN-54) --}}
<div id="modal-edit-follow-up" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-[#0B192C]/60 p-0 sm:p-4">
    <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto border-[1.5px] border-[#0B192C] bg-white p-5 sm:p-6">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-3">
            <div>
                <span class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#B45309]">KAN-54 • Edit Catatan Perbaikan</span>
                <h3 class="text-lg font-extrabold text-[#0B192C]">Perbarui Catatan Tindak Lanjut</h3>
            </div>
            <button type="button" onclick="closeEditFollowUpModal()" class="text-xl font-bold text-[#64748B] hover:text-[#0B192C] cursor-pointer">&times;</button>
        </div>

        <form id="form-edit-follow-up" method="POST" action="" class="mt-4 flex flex-col gap-3">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_inspection_result" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Hasil Pemeriksaan Lapangan *</label>
                <textarea id="edit_inspection_result" name="inspection_result" rows="3" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"></textarea>
            </div>

            <div>
                <label for="edit_repair_action" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Tindakan Perbaikan</label>
                <textarea id="edit_repair_action" name="repair_action" rows="2" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"></textarea>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="edit_replaced_components" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Komponen Diganti</label>
                    <input id="edit_replaced_components" type="text" name="replaced_components" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                </div>
                <div>
                    <label for="edit_inspected_at" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Waktu Pemeriksaan *</label>
                    <input id="edit_inspected_at" type="datetime-local" name="inspected_at" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                </div>
            </div>

            <div>
                <label for="edit_status_after" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Status Tiket Setelah</label>
                <select id="edit_status_after" name="status_after" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                    @foreach (\App\Enums\TicketStatus::cases() as $ticketStatus)
                        <option value="{{ $ticketStatus->value }}">{{ $ticketStatus->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-2 flex justify-end gap-2">
                <button type="button" onclick="closeEditFollowUpModal()" class="border-[1.5px] border-[#CBD5E1] px-4 py-2 font-mono text-xs font-bold text-[#475569] cursor-pointer">Batal</button>
                <button type="submit" id="btn-submit-edit-follow-up" class="bg-[#0B192C] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#1E293B] cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openEditFollowUpModal(data) {
        const modal = document.getElementById('modal-edit-follow-up');
        const form = document.getElementById('form-edit-follow-up');
        form.action = data.action;
        document.getElementById('edit_inspection_result').value = data.inspection_result ?? '';
        document.getElementById('edit_repair_action').value = data.repair_action ?? '';
        document.getElementById('edit_replaced_components').value = data.replaced_components ?? '';
        document.getElementById('edit_inspected_at').value = data.inspected_at ?? '';
        document.getElementById('edit_status_after').value = data.status_after ?? 'IN_PROGRESS';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeEditFollowUpModal() {
        const modal = document.getElementById('modal-edit-follow-up');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush
