@extends('layouts.app', ['title' => 'Tiket Gangguan Aktif — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Daftar Tiket Gangguan Aktif (KAN-52)</h1>
        <p class="text-sm text-slate-400">Tiket gangguan lampu yang belum selesai ditangani — catat hasil pemeriksaan lapangan dan tindakan perbaikan</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Kode Tiket</th>
                        <th class="px-4 py-3.5">Lampu & Lokasi</th>
                        <th class="px-4 py-3.5">Jenis Gangguan</th>
                        <th class="px-4 py-3.5">Prioritas</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Terdeteksi</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-4 py-3.5 font-mono font-bold text-amber-400">{{ $ticket->ticket_code }}</td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-white">{{ $ticket->lamp?->lamp_code ?? '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $ticket->lamp?->location ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-white text-xs">{{ $ticket->fault_type }}</div>
                                <div class="text-xs text-slate-400 mt-0.5 line-clamp-1">{{ $ticket->title }}</div>
                            </td>
                            <td class="px-4 py-3.5">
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
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($ticket->status === \App\Enums\TicketStatus::Open)
                                    <span class="inline-flex rounded-full bg-sky-500/20 border border-sky-500/30 px-2.5 py-0.5 text-xs font-semibold text-sky-300">Open</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-500/20 border border-amber-500/30 px-2.5 py-0.5 text-xs font-semibold text-amber-300">In Progress</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-400">
                                {{ $ticket->detected_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('fault-tickets.show', $ticket) }}" id="btn-view-ticket-{{ $ticket->id }}" class="rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-semibold text-amber-300 hover:bg-slate-700">
                                    Detail & Tindak Lanjut
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">Tidak ada tiket gangguan aktif saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
