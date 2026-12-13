@extends('layouts.app', ['title' => 'Riwayat Operasional — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">Riwayat Operasional Lampu PJU (KAN-51)</h1>
            <p class="text-sm text-slate-400">
                Evaluasi riwayat pembacaan sensor Gateway serta riwayat perubahan konfigurasi parameter operasi lampu
            </p>
        </div>
        <div class="text-xs text-slate-400">
            Total catatan: <span class="font-semibold text-white">{{ $histories->total() }}</span>
        </div>
    </div>

    <!-- Date-Range Picker Filter (KAN-83) -->
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
        <form method="GET" action="{{ route('operational-history.index') }}" class="flex flex-col gap-4 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="start_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                    Tanggal Mulai
                </label>
                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="{{ request('start_date') }}"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none"
                >
            </div>

            <div class="flex-1">
                <label for="end_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                    Tanggal Selesai
                </label>
                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="{{ request('end_date') }}"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none"
                >
            </div>

            <div class="flex items-center gap-2.5">
                <button
                    type="submit"
                    id="btn-filter-history"
                    class="rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-bold text-slate-950 hover:bg-amber-400 transition cursor-pointer"
                >
                    Filter
                </button>
                <a
                    href="{{ route('operational-history.index') }}"
                    id="btn-reset-history"
                    class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2.5 text-sm font-semibold text-slate-200 hover:bg-slate-700 transition"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat Operasional -->
    <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/80">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Waktu</th>
                        <th class="px-4 py-3.5">Identitas &amp; Lokasi PJU</th>
                        <th class="px-4 py-3.5">Kategori Log</th>
                        <th class="px-4 py-3.5">Detail Nilai / Perubahan</th>
                        <th class="px-4 py-3.5">Aktor / Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($histories as $history)
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono text-xs text-slate-300">
                                {{ \Carbon\Carbon::parse($history->recorded_at)->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-mono font-bold text-amber-400">
                                    {{ $history->lamp_code ?? 'Semua / Tidak Terikat' }}
                                </div>
                                <div class="text-xs font-semibold text-white">
                                    {{ $history->lamp_name ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-400">
                                    {{ $history->lamp_location ?? '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($history->category === 'sensor_reading')
                                    <span class="inline-flex items-center rounded-full border border-sky-500/30 bg-sky-500/15 px-2.5 py-0.5 text-xs font-semibold text-sky-300">
                                        Pembacaan Sensor
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                                        Perubahan Konfigurasi
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-300">
                                @if ($history->category === 'sensor_reading')
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span>Lux: <strong class="text-white">{{ number_format((float) $history->lux_value, 2) }} lx</strong></span>
                                        <span>Daya: <strong class="text-amber-300">{{ number_format((float) $history->power_watt, 2) }} W</strong></span>
                                        <span>Tegangan: <strong class="text-white">{{ number_format((float) $history->voltage_volt, 1) }} V</strong></span>
                                        <span>Arus: <strong class="text-white">{{ number_format((float) $history->current_ampere, 3) }} A</strong></span>
                                    </div>
                                    <div class="mt-1 text-slate-400">
                                        Intensitas: <span class="text-slate-200">{{ (int) $history->intensity_percent }}%</span>
                                        &middot;
                                        Aktivitas PIR: <span class="text-slate-200">{{ $history->activity_detected ? 'Terdeteksi' : 'Tidak Ada' }}</span>
                                    </div>
                                @else
                                    @php
                                        $actionLabels = [
                                            'created' => 'Profil Dibuat',
                                            'updated' => 'Konfigurasi Diperbarui',
                                            'reset_to_default' => 'Reset ke Default Aman',
                                        ];
                                    @endphp
                                    <div class="font-semibold text-white">
                                        {{ $actionLabels[$history->config_action] ?? ucfirst((string) $history->config_action) }}
                                        — {{ $history->config_profile_name }}
                                    </div>
                                    <div class="mt-1 text-slate-400">
                                        {{ $history->config_summary }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                @if ($history->category === 'sensor_reading')
                                    @if ($history->power_status === 'ON')
                                        <span class="inline-flex rounded-full bg-emerald-500/20 border border-emerald-500/30 px-2.5 py-0.5 font-semibold text-emerald-300">
                                            ON ({{ (int) $history->intensity_percent }}%)
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-700 px-2.5 py-0.5 font-semibold text-slate-300">
                                            OFF (0%)
                                        </span>
                                    @endif
                                    <div class="mt-1 font-mono text-[11px] text-slate-400">
                                        {{ $history->gateway_id ?? '-' }}
                                    </div>
                                @else
                                    <div class="font-semibold text-white">
                                        {{ $history->actor_name ?? 'Sistem' }}
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-emerald-400">
                                        Tersinkron ke Gateway
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <div class="text-sm font-semibold text-slate-300">
                                    @if ($hasFilter)
                                        Tidak ada data riwayat operasional pada rentang waktu yang dipilih.
                                    @else
                                        Belum ada data riwayat operasional yang tercatat.
                                    @endif
                                </div>
                                @if ($hasFilter)
                                    <p class="mt-1 text-xs text-slate-500">
                                        Coba ubah rentang tanggal atau klik Reset untuk menampilkan seluruh data.
                                    </p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($histories->hasPages())
            <div class="border-t border-slate-800 bg-slate-950/40 px-4 py-3.5">
                {{ $histories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
