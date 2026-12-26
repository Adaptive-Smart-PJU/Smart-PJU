@extends('layouts.app', ['title' => "Tiket {$ticket->ticket_code} — Smart-PJU"])

@section('content')
<div class="flex flex-col gap-6">
    <div class="border-b pb-5" style="border-color: var(--color-border);">
        <a href="{{ route('fault-tickets.index') }}" class="ds-label-sm hover:underline" style="color: var(--color-accent-strong);">&larr; Kembali ke daftar tiket</a>
        <h1 class="mt-2 ds-headline-lg">{{ $ticket->title }}</h1>
        <p class="mt-1 ds-label-sm ds-muted ds-tnum">Tiket {{ $ticket->ticket_code }} — {{ $ticket->lamp?->lamp_code }} · {{ $ticket->lamp?->location }}</p>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="ds-card flex flex-col gap-4">
            <h2 class="ds-headline-md border-b pb-3" style="border-color: var(--color-border);">Informasi tiket gangguan</h2>
            <dl class="grid grid-cols-2 gap-4 ds-body-md">
                <div>
                    <dt class="ds-label-sm ds-muted">Kode tiket</dt>
                    <dd class="ds-data-md font-semibold mt-0.5">{{ $ticket->ticket_code }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Jenis gangguan</dt>
                    @php
                        $faultTypeEnum = \App\Enums\FaultType::tryFrom((string) $ticket->fault_type);
                    @endphp
                    <dd class="ds-label-md mt-0.5">
                        {{ $faultTypeEnum?->label() ?? $ticket->fault_type }}
                        <span class="block ds-label-sm ds-muted ds-tnum">{{ $ticket->fault_type }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Prioritas</dt>
                    <dd class="mt-1">
                        @php
                            $severityColors = [
                                'CRITICAL' => 'ds-badge-danger',
                                'HIGH' => 'ds-badge-danger',
                                'MEDIUM' => 'ds-badge-warning',
                                'LOW' => 'ds-badge-neutral',
                            ];
                        @endphp
                        <span class="ds-badge {{ $severityColors[$ticket->severity] ?? 'ds-badge-warning' }}">
                            {{ $ticket->severity }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Status</dt>
                    <dd class="mt-1">
                        @php
                            $statusBadgeClasses = match ($ticket->status) {
                                \App\Enums\TicketStatus::Resolved => 'ds-badge-success',
                                \App\Enums\TicketStatus::InProgress => 'ds-badge-warning',
                                default => 'ds-badge-info',
                            };
                        @endphp
                        <span class="ds-badge {{ $statusBadgeClasses }}">
                            <span class="ds-dot"></span>
                            {{ $ticket->status->label() }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Waktu terdeteksi</dt>
                    <dd class="ds-data-md mt-0.5">{{ $ticket->detected_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Pelapor</dt>
                    <dd class="ds-label-md mt-0.5">{{ $ticket->reporter?->name ?? 'Sistem (Otomatis)' }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Teknisi ditugaskan</dt>
                    <dd class="ds-label-md mt-0.5">{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Waktu selesai</dt>
                    <dd class="ds-data-md mt-0.5">{{ $ticket->resolved_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="ds-label-sm ds-muted">Deskripsi</dt>
                    <dd class="ds-body-md ds-muted mt-1">{{ $ticket->description ?? 'Tidak ada deskripsi tambahan.' }}</dd>
                </div>
            </dl>
        </div>

        <div class="ds-card flex flex-col gap-4">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--color-border);">
                <h2 class="ds-headline-md">Informasi lampu terkait</h2>
                @if ($ticket->lamp)
                    <a href="{{ route('lamps.show', $ticket->lamp) }}" class="ds-label-sm hover:underline" style="color: var(--color-accent-strong);">
                        Lihat detail lampu &rarr;
                    </a>
                @endif
            </div>
            @if ($ticket->lamp)
                <dl class="grid grid-cols-2 gap-4 ds-body-md">
                    <div>
                        <dt class="ds-label-sm ds-muted">Kode lampu</dt>
                        <dd class="ds-data-md font-semibold mt-0.5">{{ $ticket->lamp->lamp_code }}</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">ID controller</dt>
                        <dd class="ds-data-md font-semibold mt-0.5" style="color: var(--color-accent-strong);">{{ $ticket->lamp->controller_device_id }}</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Lokasi</dt>
                        <dd class="ds-body-md mt-0.5">{{ $ticket->lamp->location }}</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Koordinat</dt>
                        <dd class="ds-data-md mt-0.5">{{ $ticket->lamp->latitude }}, {{ $ticket->lamp->longitude }}</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Status &amp; intensitas</dt>
                        <dd class="ds-data-md mt-0.5">{{ $ticket->lamp->power_status }} ({{ $ticket->lamp->intensity_percent }}%)</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Sensor arus</dt>
                        <dd class="ds-data-md mt-0.5">{{ $ticket->lamp->current_ampere }} A ({{ $ticket->lamp->power_watt }} W)</dd>
                    </div>
                </dl>
            @else
                <p class="ds-body-md ds-muted">Data lampu tidak tersedia.</p>
            @endif
        </div>
    </div>

    <div class="ds-card flex flex-col gap-4">
        <h2 class="ds-headline-md">Riwayat tindak lanjut ({{ $ticket->followUps->count() }} catatan)</h2>

        <!-- Mobile Cards: Riwayat Tindak Lanjut -->
        <div class="md:hidden flex flex-col gap-3">
            @forelse ($ticket->followUps as $followUp)
                @php
                    $followUpStatusBadge = match ($followUp->status_after) {
                        \App\Enums\TicketStatus::Resolved => 'ds-badge-success',
                        \App\Enums\TicketStatus::InProgress => 'ds-badge-warning',
                        default => 'ds-badge-info',
                    };
                    $canDeleteFollowUp = $ticket->status !== \App\Enums\TicketStatus::Resolved
                        && ($followUp->technician_id === null || $followUp->technician_id === auth()->id());
                @endphp
                <div class="ds-card-muted flex flex-col gap-2 ds-body-md">
                    <div class="flex items-center justify-between gap-2">
                        <span class="ds-label-sm ds-muted ds-tnum">{{ $followUp->inspected_at?->format('d/m/Y H:i') }}</span>
                        <span class="ds-badge {{ $followUpStatusBadge }}">{{ $followUp->status_after?->label() ?? '-' }}</span>
                    </div>
                    <div class="ds-label-md">{{ $followUp->technician?->name ?? '-' }}</div>
                    <div>{{ $followUp->inspection_result }}</div>
                    @if ($followUp->repair_action)
                        <div class="ds-muted"><strong>Tindakan:</strong> {{ $followUp->repair_action }}</div>
                    @endif
                    @if ($followUp->replaced_components)
                        <div class="ds-label-sm" style="color: var(--color-warning);"><strong>Komponen:</strong> {{ $followUp->replaced_components }}</div>
                    @endif
                    @if ($canDeleteFollowUp)
                        <form
                            method="POST"
                            action="{{ route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]) }}"
                            onsubmit="return confirm('Hapus catatan tindak lanjut ini? Tindakan ini tidak dapat dibatalkan.')"
                            class="pt-2"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" id="btn-delete-follow-up-mobile-{{ $followUp->id }}" class="ds-btn-danger ds-btn-sm w-full">
                                Hapus catatan
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="ds-card-muted text-center ds-body-md ds-muted">Belum ada catatan tindak lanjut pada tiket ini.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Riwayat Tindak Lanjut -->
        <div class="hidden md:block ds-table-wrap">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Waktu Pemeriksaan</th>
                        <th>Teknisi</th>
                        <th>Hasil Pemeriksaan Lapangan</th>
                        <th>Tindakan Perbaikan</th>
                        <th>Komponen Diganti</th>
                        <th>Status Setelah</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ticket->followUps as $followUp)
                        @php
                            $followUpStatusBadge = match ($followUp->status_after) {
                                \App\Enums\TicketStatus::Resolved => 'ds-badge-success',
                                \App\Enums\TicketStatus::InProgress => 'ds-badge-warning',
                                default => 'ds-badge-info',
                            };
                            $canDeleteFollowUp = $ticket->status !== \App\Enums\TicketStatus::Resolved
                                && ($followUp->technician_id === null || $followUp->technician_id === auth()->id());
                        @endphp
                        <tr>
                            <td class="ds-label-sm ds-muted ds-tnum whitespace-nowrap">{{ $followUp->inspected_at?->format('d/m/Y H:i') }}</td>
                            <td class="ds-label-md">{{ $followUp->technician?->name ?? '-' }}</td>
                            <td class="ds-body-md">{{ $followUp->inspection_result }}</td>
                            <td class="ds-body-md ds-muted">{{ $followUp->repair_action ?? '-' }}</td>
                            <td class="ds-label-sm" style="color: var(--color-warning);">{{ $followUp->replaced_components ?? '-' }}</td>
                            <td class="whitespace-nowrap">
                                <span class="ds-badge {{ $followUpStatusBadge }}">
                                    <span class="ds-dot"></span>
                                    {{ $followUp->status_after?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($canDeleteFollowUp)
                                    <form
                                        method="POST"
                                        action="{{ route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]) }}"
                                        onsubmit="return confirm('Hapus catatan tindak lanjut ini? Tindakan ini tidak dapat dibatalkan.')"
                                        class="inline-block"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" id="btn-delete-follow-up-{{ $followUp->id }}" class="ds-btn-danger ds-btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="ds-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center ds-muted py-6">Belum ada catatan tindak lanjut pada tiket ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($ticket->status !== \App\Enums\TicketStatus::Resolved)
        <div class="ds-card flex flex-col gap-4">
            <div class="border-b pb-3" style="border-color: var(--color-border);">
                <span class="ds-badge ds-badge-warning mb-2">KAN-52 · Pencatatan Tindak Lanjut</span>
                <h2 class="ds-headline-md">Tambah catatan pemeriksaan &amp; perbaikan</h2>
                <p class="ds-body-md ds-muted">Catat hasil pemeriksaan lapangan dan tindakan perbaikan pada tiket gangguan ini.</p>
            </div>

            <form method="POST" action="{{ route('fault-tickets.follow-ups.store', $ticket) }}" class="flex flex-col gap-3.5">
                @csrf
                <div>
                    <label for="inspection_result" class="ds-label">Hasil pemeriksaan lapangan *</label>
                    <textarea
                        id="inspection_result"
                        name="inspection_result"
                        rows="3"
                        required
                        placeholder="Contoh: Ditemukan driver LED terbakar, terminal konektor dalam kondisi korosi ringan, tegangan masuk normal 220V..."
                        class="ds-textarea"
                    >{{ old('inspection_result') }}</textarea>
                </div>

                <div>
                    <label for="repair_action" class="ds-label">Tindakan perbaikan yang dilakukan</label>
                    <textarea
                        id="repair_action"
                        name="repair_action"
                        rows="2"
                        placeholder="Contoh: Melepas unit driver lama, membersihkan soket konektor, memasang driver LED pengganti 100W baru..."
                        class="ds-textarea"
                    >{{ old('repair_action') }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="replaced_components" class="ds-label">Komponen yang diganti</label>
                        <input
                            id="replaced_components"
                            type="text"
                            name="replaced_components"
                            value="{{ old('replaced_components') }}"
                            placeholder="Contoh: Driver LED 100W, Fuse 10A, Gasket silikon"
                            class="ds-input"
                        >
                    </div>
                    <div>
                        <label for="inspected_at" class="ds-label">Waktu pemeriksaan *</label>
                        <input
                            id="inspected_at"
                            type="datetime-local"
                            name="inspected_at"
                            value="{{ old('inspected_at', now()->format('Y-m-d\TH:i')) }}"
                            required
                            class="ds-input ds-tnum"
                        >
                    </div>
                </div>

                <button type="submit" id="btn-submit-follow-up" class="ds-btn-primary w-full mt-1">
                    Simpan Catatan Tindak Lanjut
                </button>
            </form>
        </div>
    @else
        <div class="ds-alert-success text-center font-medium ds-tnum">
            Tiket ini telah diselesaikan pada {{ $ticket->resolved_at?->format('d/m/Y H:i:s') }}.
        </div>
    @endif
</div>
@endsection
