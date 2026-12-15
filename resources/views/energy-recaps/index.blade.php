@extends('layouts.app', ['title' => 'Rekapitulasi Konsumsi Energi — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <!-- Header (KAN-56, KAN-87) -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b-[1.5px] border-[#0B192C] pb-5">
        <div>
            <div class="pju-eyebrow-pill mb-2">
                KAN-87 • REKAPITULASI KONSUMSI ENERGI
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B192C]">Laporan Rekapitulasi Konsumsi Energi</h1>
            <p class="mt-1 text-sm text-[#475569]">
                Daftar catatan rekapitulasi konsumsi &amp; penghematan energi periodik. Hapus catatan yang tidak valid, korup, atau duplikat (KAN-87).
            </p>
        </div>

        <form method="GET" action="{{ route('energy-recaps.index') }}" class="flex items-center gap-2">
            <select
                name="period_type"
                aria-label="Filter Periode"
                class="border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs font-semibold text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
            >
                <option value="">Semua Periode</option>
                <option value="DAILY" @selected($periodType === 'DAILY')>Harian (DAILY)</option>
                <option value="MONTHLY" @selected($periodType === 'MONTHLY')>Bulanan (MONTHLY)</option>
            </select>
            <button type="submit" class="bg-[#0B192C] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#1E293B] transition cursor-pointer">
                Filter
            </button>
        </form>
    </div>

    <!-- Mobile Cards: Rekapitulasi Energi (KAN-87) -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($recaps as $recap)
            <div class="border-[1.5px] border-[#0B192C] bg-white p-4 flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-mono text-xs font-bold text-[#0B192C]">
                            {{ $recap->lamp?->lamp_code ?? 'AGREGAT SEMUA LAMPU' }}
                        </div>
                        <div class="font-mono text-[11px] text-[#64748B]">
                            {{ $recap->period_start?->format('d/m/Y') }} – {{ $recap->period_end?->format('d/m/Y') }}
                        </div>
                    </div>
                    <span class="inline-flex border border-[#0B192C] bg-[#F8FAFC] px-2 py-0.5 font-mono text-[10px] font-bold text-[#0B192C]">
                        {{ $recap->period_type->value }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 border-y border-[#E2E8F0] py-2 text-xs">
                    <div>
                        <span class="font-mono text-[10px] uppercase text-[#64748B] block">Energi Aktual</span>
                        <span class="font-mono font-bold text-[#0B192C]">{{ number_format($recap->actual_energy_kwh, 3) }} kWh</span>
                    </div>
                    <div>
                        <span class="font-mono text-[10px] uppercase text-[#64748B] block">Penghematan</span>
                        <span class="font-mono font-bold text-[#059669]">
                            {{ number_format($recap->saved_energy_kwh, 3) }} kWh ({{ number_format($recap->saving_percentage, 1) }}%)
                        </span>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('energy-recaps.destroy', $recap) }}"
                    onsubmit="return confirm('Hapus data rekapitulasi energi #{{ $recap->id }} ({{ $recap->scope_key }})? Tindakan ini tidak dapat dibatalkan.');"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="w-full border-[1.5px] border-[#C41E22] bg-[#FEF2F2] px-3 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#C41E22] hover:bg-[#C41E22] hover:text-white transition cursor-pointer"
                    >
                        Hapus Rekap
                    </button>
                </form>
            </div>
        @empty
            <div class="border-[1.5px] border-[#0B192C] bg-white p-6 text-center text-sm text-[#64748B]">
                Belum ada data rekapitulasi konsumsi energi yang tersimpan.
            </div>
        @endforelse
    </div>

    <!-- Desktop Table: Rekapitulasi Energi (KAN-87) -->
    <div class="hidden md:block overflow-hidden border-[1.5px] border-[#0B192C] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                    <tr>
                        <th class="px-4 py-3.5">ID</th>
                        <th class="px-4 py-3.5">Periode</th>
                        <th class="px-4 py-3.5">Cakupan / Lampu</th>
                        <th class="px-4 py-3.5">Energi Aktual</th>
                        <th class="px-4 py-3.5">Baseline</th>
                        <th class="px-4 py-3.5">Penghematan</th>
                        <th class="px-4 py-3.5">Hemat Biaya</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($recaps as $recap)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#64748B]">#{{ $recap->id }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex border border-[#0B192C] bg-[#F8FAFC] px-2 py-0.5 font-mono text-[10px] font-bold text-[#0B192C]">
                                    {{ $recap->period_type->value }}
                                </span>
                                <div class="mt-1 font-mono text-xs text-[#475569]">
                                    {{ $recap->period_start?->format('d/m/Y') }} – {{ $recap->period_end?->format('d/m/Y') }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-mono font-bold text-[#0B192C]">
                                    {{ $recap->lamp?->lamp_code ?? 'AGREGAT SEMUA LAMPU' }}
                                </div>
                                <div class="text-xs text-[#64748B]">
                                    {{ $recap->lamp?->name ?? $recap->scope_key }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#0B192C]">
                                {{ number_format($recap->actual_energy_kwh, 3) }} kWh
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-[#475569]">
                                {{ number_format($recap->baseline_energy_kwh, 3) }} kWh
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs">
                                <span class="font-bold text-[#059669]">{{ number_format($recap->saved_energy_kwh, 3) }} kWh</span>
                                <span class="text-[#64748B]">({{ number_format($recap->saving_percentage, 1) }}%)</span>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#059669]">
                                Rp {{ number_format($recap->estimated_cost_savings_idr, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <form
                                    method="POST"
                                    action="{{ route('energy-recaps.destroy', $recap) }}"
                                    onsubmit="return confirm('Hapus data rekapitulasi energi #{{ $recap->id }} ({{ $recap->scope_key }})? Tindakan ini tidak dapat dibatalkan.');"
                                    class="inline"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        id="btn-delete-energy-recap-{{ $recap->id }}"
                                        class="border-[1.5px] border-[#C41E22] bg-[#FEF2F2] px-3 py-1.5 font-mono text-[11px] font-bold uppercase tracking-wider text-[#C41E22] hover:bg-[#C41E22] hover:text-white transition cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-[#64748B]">
                                Belum ada data rekapitulasi konsumsi energi yang tersimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
