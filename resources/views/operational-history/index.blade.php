@extends('layouts.app', ['title' => 'Riwayat Operasional — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b-[1.5px] border-[#0B192C] pb-5">
        <div>
            <div class="pju-eyebrow-pill mb-2">
                KAN-51 • EVALUASI OPERASIONAL
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B192C]">Riwayat Operasional Lampu PJU</h1>
            <p class="mt-1 text-sm text-[#475569]">
                Evaluasi riwayat pembacaan sensor Gateway serta riwayat perubahan konfigurasi parameter operasi lampu
            </p>
        </div>
        <div class="inline-flex items-center gap-2 border-[1.5px] border-[#0B192C] bg-[#F8FAFC] px-3.5 py-2 font-mono text-xs font-bold text-[#0B192C]">
            <span class="uppercase tracking-wider text-[#64748B]">Total Catatan:</span>
            <span>{{ $histories->total() }}</span>
        </div>
    </div>

    <!-- Date-Range Picker Filter (KAN-83) -->
    <div class="border-[1.5px] border-[#0B192C] bg-white p-5">
        <form method="GET" action="{{ route('operational-history.index') }}" class="flex flex-col gap-4 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="start_date" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#475569] mb-1.5">
                    Tanggal Mulai
                </label>
                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="{{ request('start_date') }}"
                    class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                >
            </div>

            <div class="flex-1">
                <label for="end_date" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#475569] mb-1.5">
                    Tanggal Selesai
                </label>
                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="{{ request('end_date') }}"
                    class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                >
            </div>

            <div class="flex items-center gap-2.5">
                <button
                    type="submit"
                    id="btn-filter-history"
                    class="bg-[#C41E22] px-5 py-2.5 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                >
                    Filter
                </button>
                <a
                    href="{{ route('operational-history.index') }}"
                    id="btn-reset-history"
                    class="border-[1.5px] border-[#0B192C] bg-white px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    @php
        $actionLabels = [
            'created' => 'Profil Dibuat',
            'updated' => 'Konfigurasi Diperbarui',
            'reset_to_default' => 'Reset ke Default Aman',
        ];
    @endphp

    <!-- Mobile Cards: Riwayat Operasional -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($histories as $history)
            <div class="border-[1.5px] border-[#0B192C] bg-white p-4 flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-mono text-xs font-bold text-[#0B192C]">
                            {{ $history->lamp_code ?? 'Semua / Tidak Terikat' }}
                        </div>
                        <div class="font-mono text-[11px] text-[#64748B]">
                            {{ \Carbon\Carbon::parse($history->recorded_at)->format('d/m/Y H:i:s') }}
                        </div>
                    </div>
                    @if ($history->category === 'sensor_reading')
                        <span class="inline-flex border border-[#0284C7] bg-[#EFF6FF] px-2 py-0.5 font-mono text-[10px] font-bold text-[#0B192C]">
                            Pembacaan Sensor
                        </span>
                    @else
                        <span class="inline-flex border border-[#D97706] bg-[#FEF3C7] px-2 py-0.5 font-mono text-[10px] font-bold text-[#B45309]">
                            Perubahan Konfigurasi
                        </span>
                    @endif
                </div>

                <div>
                    <div class="text-sm font-bold text-[#0B192C]">{{ $history->lamp_name ?? '-' }}</div>
                    <div class="text-xs text-[#475569]">{{ $history->lamp_location ?? '-' }}</div>
                </div>

                @if ($history->category === 'sensor_reading')
                    <div class="grid grid-cols-2 gap-2 border-y border-[#E2E8F0] py-2 text-xs">
                        <div>
                            <span class="font-mono text-[10px] uppercase text-[#64748B] block">Cahaya &amp; Intensitas</span>
                            <span class="font-mono font-bold text-[#0B192C]">{{ number_format((float) $history->lux_value, 2) }} lx</span>
                            <span class="font-mono text-[11px] text-[#475569]">({{ (int) $history->intensity_percent }}%)</span>
                        </div>
                        <div>
                            <span class="font-mono text-[10px] uppercase text-[#64748B] block">Daya / Arus</span>
                            <span class="font-mono font-bold text-[#C41E22]">{{ number_format((float) $history->power_watt, 2) }} W</span>
                            <span class="font-mono text-[11px] text-[#475569]">({{ number_format((float) $history->current_ampere, 3) }} A)</span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono text-[11px] text-[#64748B]">{{ $history->gateway_id ?? '-' }}</span>
                        @if ($history->power_status === 'ON')
                            <span class="inline-flex border border-[#059669] bg-[#ECFDF5] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]">
                                ON ({{ (int) $history->intensity_percent }}%)
                            </span>
                        @else
                            <span class="inline-flex border border-[#CBD5E1] bg-[#F1F5F9] px-2 py-0.5 font-mono text-[10px] font-bold text-[#475569]">
                                OFF (0%)
                            </span>
                        @endif
                    </div>
                @else
                    <div class="border-y border-[#E2E8F0] py-2 text-xs">
                        <div class="font-bold text-[#0B192C]">
                            {{ $actionLabels[$history->config_action] ?? ucfirst((string) $history->config_action) }}
                            — {{ $history->config_profile_name }}
                        </div>
                        <div class="mt-1 text-[#475569]">{{ $history->config_summary }}</div>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-[#0B192C]">{{ $history->actor_name ?? 'Sistem' }}</span>
                        <span class="font-mono text-[11px] font-semibold text-[#059669]">Tersinkron ke Gateway</span>
                    </div>
                @endif
            </div>
        @empty
            <div class="border-[1.5px] border-[#0B192C] bg-white p-8 text-center">
                <div class="text-sm font-bold text-[#0B192C]">
                    @if ($hasFilter)
                        Tidak ada data riwayat operasional pada rentang waktu yang dipilih.
                    @else
                        Belum ada data riwayat operasional yang tercatat.
                    @endif
                </div>
                @if ($hasFilter)
                    <p class="mt-1 text-xs text-[#64748B]">
                        Coba ubah rentang tanggal atau klik Reset untuk menampilkan seluruh data.
                    </p>
                @endif
            </div>
        @endforelse
    </div>

    <!-- Desktop Table: Riwayat Operasional -->
    <div class="hidden md:block overflow-hidden border-[1.5px] border-[#0B192C] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                    <tr>
                        <th class="px-4 py-3.5">Waktu</th>
                        <th class="px-4 py-3.5">Identitas &amp; Lokasi PJU</th>
                        <th class="px-4 py-3.5">Kategori Log</th>
                        <th class="px-4 py-3.5">Detail Nilai / Perubahan</th>
                        <th class="px-4 py-3.5">Aktor / Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($histories as $history)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono text-xs text-[#475569]">
                                {{ \Carbon\Carbon::parse($history->recorded_at)->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-mono font-bold text-[#0B192C]">
                                    {{ $history->lamp_code ?? 'Semua / Tidak Terikat' }}
                                </div>
                                <div class="text-xs font-bold text-[#0B192C]">
                                    {{ $history->lamp_name ?? '-' }}
                                </div>
                                <div class="text-xs text-[#64748B]">
                                    {{ $history->lamp_location ?? '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($history->category === 'sensor_reading')
                                    <span class="inline-flex border border-[#0284C7] bg-[#EFF6FF] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#0B192C]">
                                        Pembacaan Sensor
                                    </span>
                                @else
                                    <span class="inline-flex border border-[#D97706] bg-[#FEF3C7] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#B45309]">
                                        Perubahan Konfigurasi
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#475569]">
                                @if ($history->category === 'sensor_reading')
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 font-mono">
                                        <span>Lux: <strong class="text-[#0B192C]">{{ number_format((float) $history->lux_value, 2) }} lx</strong></span>
                                        <span>Daya: <strong class="text-[#C41E22]">{{ number_format((float) $history->power_watt, 2) }} W</strong></span>
                                        <span>Tegangan: <strong class="text-[#0B192C]">{{ number_format((float) $history->voltage_volt, 1) }} V</strong></span>
                                        <span>Arus: <strong class="text-[#0B192C]">{{ number_format((float) $history->current_ampere, 3) }} A</strong></span>
                                    </div>
                                    <div class="mt-1 text-[#64748B]">
                                        Intensitas: <span class="font-semibold text-[#0B192C]">{{ (int) $history->intensity_percent }}%</span>
                                        &middot;
                                        Aktivitas PIR: <span class="font-semibold text-[#0B192C]">{{ $history->activity_detected ? 'Terdeteksi' : 'Tidak Ada' }}</span>
                                    </div>
                                @else
                                    <div class="font-bold text-[#0B192C]">
                                        {{ $actionLabels[$history->config_action] ?? ucfirst((string) $history->config_action) }}
                                        — {{ $history->config_profile_name }}
                                    </div>
                                    <div class="mt-1 text-[#475569]">
                                        {{ $history->config_summary }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                @if ($history->category === 'sensor_reading')
                                    @if ($history->power_status === 'ON')
                                        <span class="inline-flex border border-[#059669] bg-[#ECFDF5] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#059669]">
                                            ON ({{ (int) $history->intensity_percent }}%)
                                        </span>
                                    @else
                                        <span class="inline-flex border border-[#CBD5E1] bg-[#F1F5F9] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#475569]">
                                            OFF (0%)
                                        </span>
                                    @endif
                                    <div class="mt-1 font-mono text-[11px] text-[#64748B]">
                                        {{ $history->gateway_id ?? '-' }}
                                    </div>
                                @else
                                    <div class="font-bold text-[#0B192C]">
                                        {{ $history->actor_name ?? 'Sistem' }}
                                    </div>
                                    <div class="mt-0.5 font-mono text-[11px] font-semibold text-[#059669]">
                                        Tersinkron ke Gateway
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <div class="text-sm font-bold text-[#0B192C]">
                                    @if ($hasFilter)
                                        Tidak ada data riwayat operasional pada rentang waktu yang dipilih.
                                    @else
                                        Belum ada data riwayat operasional yang tercatat.
                                    @endif
                                </div>
                                @if ($hasFilter)
                                    <p class="mt-1 text-xs text-[#64748B]">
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
            <div class="border-t-[1.5px] border-[#0B192C] bg-[#F8FAFC] px-4 py-3.5">
                {{ $histories->links() }}
            </div>
        @endif
    </div>

    @if ($histories->hasPages())
        <div class="md:hidden border-[1.5px] border-[#0B192C] bg-[#F8FAFC] px-4 py-3">
            {{ $histories->links() }}
        </div>
    @endif
</div>
@endsection
