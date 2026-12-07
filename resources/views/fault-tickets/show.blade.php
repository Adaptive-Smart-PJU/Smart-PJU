@extends('layouts.app', ['title' => "Tiket {$ticket->ticket_code} — Smart-PJU"])

@section('content')
<div class="flex flex-col gap-6">
    {{-- Breadcrumb & Header --}}
    <div>
        <a href="{{ route('fault-tickets.index') }}" class="text-xs font-semibold text-amber-400 hover:text-amber-300">&larr; Kembali ke Daftar Tiket</a>
        <h1 class="mt-1 text-2xl font-bold text-white">{{ $ticket->title }}</h1>
        <p class="text-sm text-slate-400">Tiket {{ $ticket->ticket_code }} — {{ $ticket->lamp?->lamp_code }} • {{ $ticket->lamp?->location }}</p>
    </div>

    {{-- Ticket Detail Cards --}}
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
            <h2 class="text-base font-bold text-white mb-4">Informasi Tiket Gangguan</h2>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-400">Kode Tiket</dt>
                    <dd class="font-mono font-bold text-amber-400">{{ $ticket->ticket_code }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Jenis Gangguan</dt>
                    @php
                        $faultTypeEnum = \App\Enums\FaultType::tryFrom((string) $ticket->fault_type);
                    @endphp
                    <dd class="font-semibold text-white">
                        {{ $faultTypeEnum?->label() ?? $ticket->fault_type }}
                        <span class="block font-mono text-[11px] text-slate-400">{{ $ticket->fault_type }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Prioritas</dt>
                    <dd>
                        @php
                            $severityColors = [
                                'CRITICAL' => 'bg-rose-500/20 text-rose-300 border-rose-500/30',
                                'HIGH' => 'bg-orange-500/20 text-orange-300 border-orange-500/30',
                                'MEDIUM' => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                                'LOW' => 'bg-slate-700 text-slate-300 border-slate-600',
                            ];
                        @endphp
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $severityColors[$ticket->severity] ?? $severityColors['MEDIUM'] }}">
                            {{ $ticket->severity }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Status</dt>
                    <dd>
                        @php
                            $statusBadgeClasses = match ($ticket->status) {
                                \App\Enums\TicketStatus::Resolved => 'bg-emerald-500/20 border-emerald-500/30 text-emerald-300',
                                \App\Enums\TicketStatus::InProgress => 'bg-amber-500/20 border-amber-500/30 text-amber-300',
                                default => 'bg-sky-500/20 border-sky-500/30 text-sky-300',
                            };
                        @endphp
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusBadgeClasses }}">
                            {{ $ticket->status->label() }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Waktu Terdeteksi</dt>
                    <dd class="text-white">{{ $ticket->detected_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Pelapor</dt>
                    <dd class="text-white">{{ $ticket->reporter?->name ?? 'Sistem (Otomatis)' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Teknisi Ditugaskan</dt>
                    <dd class="text-white">{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Waktu Selesai</dt>
                    <dd class="text-white">{{ $ticket->resolved_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-xs text-slate-400">Deskripsi</dt>
                    <dd class="text-white text-sm mt-1">{{ $ticket->description ?? 'Tidak ada deskripsi tambahan.' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-white">Informasi Lampu Terkait</h2>
                @if ($ticket->lamp)
                    <a href="{{ route('lamps.show', $ticket->lamp) }}" class="text-xs font-semibold text-amber-400 hover:text-amber-300">
                        Lihat Detail Lampu &rarr;
                    </a>
                @endif
            </div>
            @if ($ticket->lamp)
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-400">Kode Lampu</dt>
                        <dd class="font-mono font-bold text-amber-400">{{ $ticket->lamp->lamp_code }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">ID Controller</dt>
                        <dd class="font-mono font-bold text-sky-300">{{ $ticket->lamp->controller_device_id }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Lokasi</dt>
                        <dd class="text-white">{{ $ticket->lamp->location }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Koordinat</dt>
                        <dd class="text-white">{{ $ticket->lamp->latitude }}, {{ $ticket->lamp->longitude }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Status & Intensitas</dt>
                        <dd class="font-semibold text-white">{{ $ticket->lamp->power_status }} ({{ $ticket->lamp->intensity_percent }}%)</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Sensor Arus</dt>
                        <dd class="text-white">{{ $ticket->lamp->current_ampere }} A ({{ $ticket->lamp->power_watt }} W)</dd>
                    </div>
                </dl>
            @else
                <p class="text-sm text-slate-400">Data lampu tidak tersedia.</p>
            @endif
        </div>
    </div>

    {{-- Follow-Up History --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
        <h2 class="text-base font-bold text-white mb-4">Riwayat Tindak Lanjut ({{ $ticket->followUps->count() }} catatan)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Waktu Pemeriksaan</th>
                        <th class="px-3 py-2">Teknisi</th>
                        <th class="px-3 py-2">Hasil Pemeriksaan Lapangan</th>
                        <th class="px-3 py-2">Tindakan Perbaikan</th>
                        <th class="px-3 py-2">Komponen Diganti</th>
                        <th class="px-3 py-2">Status Setelah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($ticket->followUps as $followUp)
                        @php
                            $followUpStatusBadge = match ($followUp->status_after) {
                                \App\Enums\TicketStatus::Resolved => 'bg-emerald-500/20 border-emerald-500/30 text-emerald-300',
                                \App\Enums\TicketStatus::InProgress => 'bg-amber-500/20 border-amber-500/30 text-amber-300',
                                default => 'bg-sky-500/20 border-sky-500/30 text-sky-300',
                            };
                        @endphp
                        <tr>
                            <td class="px-3 py-2 text-xs text-slate-400 whitespace-nowrap">{{ $followUp->inspected_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-2 text-xs text-white">{{ $followUp->technician?->name ?? '-' }}</td>
                            <td class="px-3 py-2 text-xs text-white">{{ $followUp->inspection_result }}</td>
                            <td class="px-3 py-2 text-xs text-slate-300">{{ $followUp->repair_action ?? '-' }}</td>
                            <td class="px-3 py-2 text-xs text-amber-300">{{ $followUp->replaced_components ?? '-' }}</td>
                            <td class="px-3 py-2 text-xs whitespace-nowrap">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $followUpStatusBadge }}">
                                    {{ $followUp->status_after?->label() ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-4 text-center text-slate-400">Belum ada catatan tindak lanjut pada tiket ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Follow-Up Form (KAN-52) --}}
    @if ($ticket->status !== \App\Enums\TicketStatus::Resolved)
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
            <div class="mb-4">
                <span class="inline-block rounded-md bg-sky-500/15 px-2 py-0.5 text-[11px] font-mono font-semibold text-sky-300 mb-1">
                    KAN-52 • Pencatatan Tindak Lanjut
                </span>
                <h2 class="text-base font-bold text-white">Tambah Catatan Pemeriksaan & Perbaikan</h2>
                <p class="text-xs text-slate-400">Catat hasil pemeriksaan lapangan dan tindakan perbaikan yang dilakukan pada tiket gangguan ini</p>
            </div>

            <form method="POST" action="{{ route('fault-tickets.follow-ups.store', $ticket) }}" class="flex flex-col gap-3">
                @csrf
                <div>
                    <label for="inspection_result" class="block text-xs font-semibold text-slate-300 mb-1">Hasil Pemeriksaan Lapangan <span class="text-rose-400">*</span></label>
                    <textarea
                        id="inspection_result"
                        name="inspection_result"
                        rows="3"
                        required
                        placeholder="Contoh: Ditemukan driver LED terbakar, terminal konektor dalam kondisi korosi ringan, tegangan masuk normal 220V..."
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                    >{{ old('inspection_result') }}</textarea>
                </div>

                <div>
                    <label for="repair_action" class="block text-xs font-semibold text-slate-300 mb-1">Tindakan Perbaikan yang Dilakukan</label>
                    <textarea
                        id="repair_action"
                        name="repair_action"
                        rows="2"
                        placeholder="Contoh: Melepas unit driver lama, membersihkan soket konektor, memasang driver LED pengganti 100W baru..."
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                    >{{ old('repair_action') }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="replaced_components" class="block text-xs font-semibold text-slate-300 mb-1">Komponen yang Diganti</label>
                        <input
                            id="replaced_components"
                            type="text"
                            name="replaced_components"
                            value="{{ old('replaced_components') }}"
                            placeholder="Contoh: Driver LED 100W, Fuse 10A, Gasket silikon"
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="inspected_at" class="block text-xs font-semibold text-slate-300 mb-1">Waktu Pemeriksaan <span class="text-rose-400">*</span></label>
                        <input
                            id="inspected_at"
                            type="datetime-local"
                            name="inspected_at"
                            value="{{ old('inspected_at', now()->format('Y-m-d\TH:i')) }}"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none"
                        >
                    </div>
                </div>

                <button type="submit" id="btn-submit-follow-up" class="mt-1 w-full rounded-xl bg-sky-500 px-4 py-2.5 text-xs font-bold text-slate-950 hover:bg-sky-400 transition cursor-pointer">
                    Simpan Catatan Tindak Lanjut (KAN-52)
                </button>
            </form>
        </div>
    @else
        <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-6 text-center">
            <p class="text-sm font-semibold text-emerald-300">Tiket ini telah diselesaikan pada {{ $ticket->resolved_at?->format('d/m/Y H:i:s') }}.</p>
        </div>
    @endif
</div>
@endsection
