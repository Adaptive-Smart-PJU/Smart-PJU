@extends('layouts.app', ['title' => 'Rekapitulasi & Penghematan Energi — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-7">
    <!-- Header -->
    <div class="flex flex-col gap-4 border-b-[1.5px] border-[#0B192C] pb-5 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="pju-eyebrow-pill mb-2.5">
                KAN-56 / KAN-57 / KAN-86 • KF-13 REKAPITULASI KONSUMSI ENERGI
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0B192C]">Laporan &amp; Pembaruan Rekapitulasi Energi</h1>
            <p class="mt-1 text-sm text-[#475569]">
                Laporan Rekapitulasi &amp; Penghematan Energi: perbandingan estimasi konsumsi Mode Selalu Terang (100%) vs Mode Adaptif aktual serta hitung ulang &amp; penyesuaian baseline
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <div id="energy-recap-loading" class="hidden items-center gap-2 border-[1.5px] border-[#0B192C] bg-[#FEF3C7] px-3 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#B45309]">
                <span class="h-2 w-2 rounded-full bg-[#B45309] animate-ping"></span>
                <span>Memuat data...</span>
            </div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- =========================================================
         KAN-57: Analitik Grafik & Kartu Ringkasan Penghematan Energi
         ========================================================= -->
    <div class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-4 sm:p-5 flex flex-col gap-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex flex-col gap-1.5">
                <span class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C]">Periode Agregasi Grafik (KAN-57)</span>
                <div class="inline-flex flex-wrap gap-2" role="group" aria-label="Pilih periode agregasi">
                    <button
                        type="button"
                        data-period="daily"
                        class="period-btn border-[1.5px] px-3.5 py-2 font-mono text-xs font-bold uppercase tracking-wider transition cursor-pointer border-[#0B192C] bg-[#0B192C] text-white"
                    >
                        Harian
                    </button>
                    <button
                        type="button"
                        data-period="weekly"
                        class="period-btn border-[1.5px] px-3.5 py-2 font-mono text-xs font-bold uppercase tracking-wider transition cursor-pointer border-[#0B192C] bg-white text-[#0B192C] hover:bg-[#F1F5F9]"
                    >
                        Mingguan
                    </button>
                    <button
                        type="button"
                        data-period="monthly"
                        class="period-btn border-[1.5px] px-3.5 py-2 font-mono text-xs font-bold uppercase tracking-wider transition cursor-pointer border-[#0B192C] bg-white text-[#0B192C] hover:bg-[#F1F5F9]"
                    >
                        Bulanan
                    </button>
                </div>
            </div>

            <form id="energy-recap-filter-form" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end lg:gap-3">
                <div>
                    <label for="filter-start-date" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Tanggal Mulai</label>
                    <input
                        id="filter-start-date"
                        type="date"
                        name="start_date"
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                    >
                </div>
                <div>
                    <label for="filter-end-date" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Tanggal Akhir</label>
                    <input
                        id="filter-end-date"
                        type="date"
                        name="end_date"
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                    >
                </div>
                <div>
                    <label for="filter-lamp-id" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Filter Lampu</label>
                    <select
                        id="filter-lamp-id"
                        name="lamp_id"
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                    >
                        <option value="">Semua Lampu PJU</option>
                        @foreach ($lamps as $lamp)
                            <option value="{{ $lamp->id }}">{{ $lamp->lamp_code }} — {{ $lamp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        id="btn-apply-energy-filter"
                        class="bg-[#C41E22] border-[1.5px] border-[#C41E22] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                    >
                        Terapkan
                    </button>
                    <button
                        type="button"
                        id="btn-reset-energy-filter"
                        class="border-[1.5px] border-[#0B192C] bg-white px-3.5 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F1F5F9] transition cursor-pointer"
                    >
                        Reset
                    </button>
                </div>
            </form>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#E2E8F0] pt-3 font-mono text-[11px] text-[#475569]">
            <span>RENTANG AKTIF: <strong id="active-range-label" class="text-[#0B192C]">-</strong></span>
            <span>ENDPOINT: <strong class="text-[#0B192C]">GET /api/energy-recap</strong></span>
        </div>
    </div>

    <!-- Alert Error -->
    <div id="energy-recap-error" role="alert" class="hidden border-[1.5px] border-[#0B192C] border-l-4 border-l-[#C41E22] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#C41E22]"></div>

    <!-- 4 Kartu Ringkasan (Summary Cards - KAN-57) -->
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#FBBF24] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Mode Selalu Terang</span>
                <span class="bg-[#FBBF24] border border-[#0B192C] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-[#0B192C]">BASELINE</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span id="summary-baseline-kwh" class="text-2xl sm:text-3xl font-extrabold text-[#B45309]">0</span>
                <span class="font-mono text-xs sm:text-sm font-bold text-[#64748B]">kWh</span>
            </div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Estimasi nyala penuh 100%</div>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#059669] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Mode Adaptif (Aktual)</span>
                <span class="bg-[#ECFDF5] border border-[#059669] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-[#059669]">AKTUAL</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span id="summary-adaptive-kwh" class="text-2xl sm:text-3xl font-extrabold text-[#059669]">0</span>
                <span class="font-mono text-xs sm:text-sm font-bold text-[#64748B]">kWh</span>
            </div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Konsumsi aktual dimming PWM</div>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#0B192C] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Estimasi Penghematan</span>
                <span class="bg-[#0B192C] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-white">SAVED</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span id="summary-saved-kwh" class="text-2xl sm:text-3xl font-extrabold text-[#0B192C]">0</span>
                <span class="font-mono text-xs sm:text-sm font-bold text-[#64748B]">kWh</span>
            </div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Selisih Baseline &minus; Adaptif</div>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#C41E22] bg-white p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1">
                <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Efisiensi Energi</span>
                <span class="bg-[#FEF2F2] border border-[#C41E22] px-1.5 sm:px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold text-[#C41E22]">EFISIENSI</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1">
                <span id="summary-efficiency-pct" class="text-2xl sm:text-3xl font-extrabold text-[#C41E22]">0</span>
                <span class="font-mono text-base sm:text-lg font-bold text-[#C41E22]">%</span>
            </div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Persentase hemat terhadap baseline</div>
        </div>
    </div>

    <!-- Grafik Perbandingan Interaktif (Chart.js - KAN-57) -->
    <section class="border-[1.5px] border-[#0B192C] bg-white p-4 sm:p-6 flex flex-col gap-4">
        <div class="flex flex-col gap-3 border-b border-[#E2E8F0] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#0B192C]">Grafik Perbandingan Konsumsi Energi (kWh)</h2>
                <p class="text-xs text-[#475569]">
                    Tren perbandingan Mode Selalu Terang (100%) vs Mode Adaptif berdasarkan log sensor &amp; operasional
                </p>
            </div>
            <div class="inline-flex items-center gap-2" role="group" aria-label="Pilih tipe grafik">
                <button
                    type="button"
                    data-chart-type="bar"
                    class="chart-type-btn border-[1.5px] border-[#0B192C] bg-[#0B192C] px-3 py-1.5 font-mono text-xs font-bold uppercase tracking-wider text-white transition cursor-pointer"
                >
                    Bar Chart
                </button>
                <button
                    type="button"
                    data-chart-type="line"
                    class="chart-type-btn border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F1F5F9] transition cursor-pointer"
                >
                    Line Chart
                </button>
            </div>
        </div>

        <!-- Empty State -->
        <div id="energy-recap-empty" class="hidden border-[1.5px] border-dashed border-[#CBD5E1] bg-[#F8FAFC] px-6 py-10 text-center">
            <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C]">Belum ada data konsumsi energi pada periode ini</p>
            <p class="mt-1.5 text-xs text-[#475569]">
                Coba ubah rentang tanggal atau kirim data telemetri sensor agar sistem dapat menghitung estimasi penghematan energi.
            </p>
        </div>

        <div id="energy-chart-wrapper" class="relative h-80 w-full">
            <canvas id="energy-recap-chart"></canvas>
        </div>
    </section>

    <!-- Tabel Rincian Per Periode (KAN-57) -->
    <section class="border-[1.5px] border-[#0B192C] bg-white p-4 sm:p-6 flex flex-col gap-4">
        <div class="border-b border-[#E2E8F0] pb-3">
            <h2 class="text-base font-extrabold text-[#0B192C]">Rincian Data Periode (Grafik)</h2>
            <p class="text-xs text-[#475569]">Detail konsumsi energi dan efisiensi per interval waktu sesuai filter aktif</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Mode Selalu Terang (kWh)</th>
                        <th class="px-4 py-3">Mode Adaptif (kWh)</th>
                        <th class="px-4 py-3">Penghematan (kWh)</th>
                        <th class="px-4 py-3 text-right">Efisiensi (%)</th>
                    </tr>
                </thead>
                <tbody id="energy-recap-table-body" class="divide-y divide-[#E2E8F0] text-xs">
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-[#64748B]">Memuat rincian data energi...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- =========================================================
         KAN-56 / KAN-86: Catatan Rekapitulasi Tersimpan & Hitung Ulang
         ========================================================= -->
    @php
        $totalActualKwh = $recaps->sum('actual_energy_kwh');
        $totalBaselineKwh = $recaps->sum('baseline_energy_kwh');
        $totalSavedKwh = $recaps->sum('saved_energy_kwh');
        $totalSavingsIdr = $recaps->sum('estimated_cost_savings_idr');
    @endphp

    <section class="border-[1.5px] border-[#0B192C] bg-white p-4 sm:p-6 flex flex-col gap-5">
        <div class="flex flex-col gap-2 border-b border-[#E2E8F0] pb-4 md:flex-row md:items-end md:justify-between">
            <div>
                <span class="inline-block bg-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-white mb-1.5">
                    KAN-56 / KAN-86 / KAN-87 • REKAPITULASI TERSIMPAN
                </span>
                <h2 class="text-base sm:text-lg font-extrabold text-[#0B192C]">Catatan Rekapitulasi Periodik &amp; Pembaruan Baseline</h2>
                <p class="text-xs text-[#475569]">
                    Total {{ $recaps->count() }} catatan tersimpan • Aktual {{ number_format($totalActualKwh, 3) }} kWh vs Baseline {{ number_format($totalBaselineKwh, 3) }} kWh • Hemat {{ number_format($totalSavedKwh, 3) }} kWh (Rp {{ number_format($totalSavingsIdr, 0, ',', '.') }})
                </p>
            </div>
        </div>

        <!-- Filter Data Rekapitulasi Tersimpan (KAN-86) -->
        <form method="GET" action="{{ route('energy-recaps.index') }}" class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-3.5 sm:p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <label for="filter-period-type" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Tipe Periode</label>
                    <select id="filter-period-type" name="period_type" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        <option value="">Semua Periode</option>
                        <option value="DAILY" @selected(($filters['period_type'] ?? '') === 'DAILY')>Harian (DAILY)</option>
                        <option value="MONTHLY" @selected(($filters['period_type'] ?? '') === 'MONTHLY')>Bulanan (MONTHLY)</option>
                    </select>
                </div>
                <div>
                    <label for="filter-scope" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Cakupan</label>
                    <select id="filter-scope" name="scope" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        <option value="">Semua Cakupan</option>
                        <option value="ALL" @selected(($filters['scope'] ?? '') === 'ALL')>Agregat Seluruh Lampu (ALL)</option>
                    </select>
                </div>
                <div>
                    <label for="recap-filter-lamp-id" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Filter Lampu</label>
                    <select id="recap-filter-lamp-id" name="lamp_id" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                        <option value="">Semua Lampu</option>
                        @foreach ($lamps as $lampItem)
                            <option value="{{ $lampItem->id }}" @selected(($filters['lamp_id'] ?? '') === (string) $lampItem->id)>
                                {{ $lampItem->lamp_code }} — {{ $lampItem->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full bg-[#0B192C] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#C41E22] transition cursor-pointer">
                        Terapkan Filter
                    </button>
                    @if (($filters['period_type'] ?? '') !== '' || ($filters['scope'] ?? '') !== '' || ($filters['lamp_id'] ?? '') !== '')
                        <a href="{{ route('energy-recaps.index') }}" class="whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-2 font-mono text-xs font-bold uppercase text-[#0B192C] hover:bg-[#F1F5F9]">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <!-- Tabel Rekapitulasi Konsumsi Energi Tersimpan (KAN-86) -->
        <div class="border-[1.5px] border-[#0B192C] bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C]">
                        <tr>
                            <th class="px-4 py-3.5">Periode</th>
                            <th class="px-4 py-3.5">Cakupan / Lampu</th>
                            <th class="px-4 py-3.5">Operasi &amp; Sensor</th>
                            <th class="px-4 py-3.5">Aktual vs Baseline</th>
                            <th class="px-4 py-3.5">Penghematan</th>
                            <th class="px-4 py-3.5">Tarif &amp; Dihitung</th>
                            <th class="px-4 py-3.5 text-right">Aksi (KAN-86 / KAN-87)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($recaps as $recap)
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex border border-[#0B192C] bg-[#FBBF24] px-2 py-0.5 font-mono text-[10px] font-bold uppercase text-[#0B192C]">
                                        {{ $recap->period_type->value }}
                                    </span>
                                    <div class="mt-1 font-mono text-xs font-bold text-[#0B192C]">
                                        {{ $recap->period_start?->format('d/m/Y') }}
                                    </div>
                                    <div class="text-[11px] text-[#64748B]">
                                        s/d {{ $recap->period_end?->format('d/m/Y H:i') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-mono font-bold text-[#0B192C]">{{ $recap->scope_key }}</div>
                                    <div class="text-xs text-[#475569]">
                                        {{ $recap->lamp ? "{$recap->lamp->lamp_code} — {$recap->lamp->name}" : 'Agregat Seluruh Lampu' }}
                                    </div>
                                    @if ($recap->calculation_notes)
                                        <div class="mt-1 text-[11px] text-[#64748B] max-w-xs">{{ $recap->calculation_notes }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#0B192C]">
                                    <div>Durasi: <span class="font-mono font-bold">{{ number_format($recap->operating_hours, 2) }} jam</span></div>
                                    <div>Data sensor: <span class="font-mono font-bold">{{ $recap->reading_count }}</span> record</div>
                                    <div>Daya nominal: <span class="font-mono font-bold">{{ number_format($recap->nominal_power_watt, 1) }} W</span></div>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="text-[#0B192C]">Aktual: <span class="font-mono font-bold">{{ number_format($recap->actual_energy_kwh, 4) }} kWh</span></div>
                                    <div class="text-[#C41E22]">Baseline: <span class="font-mono font-bold">{{ number_format($recap->baseline_energy_kwh, 4) }} kWh</span></div>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-mono font-bold text-[#059669]">
                                        {{ number_format($recap->saved_energy_kwh, 4) }} kWh ({{ number_format($recap->saving_percentage, 2) }}%)
                                    </div>
                                    <div class="text-[#475569]">
                                        Hemat Rp {{ number_format($recap->estimated_cost_savings_idr, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#475569]">
                                    <div>Rp {{ number_format($recap->tariff_per_kwh, 0, ',', '.') }}/kWh</div>
                                    <div class="mt-0.5 text-[11px]">{{ $recap->calculated_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            id="btn-recalculate-recap-{{ $recap->id }}"
                                            onclick="openUpdateRecapModal({{ Js::from([
                                                'id' => $recap->id,
                                                'action' => route('energy-recaps.update', $recap),
                                                'scope_key' => $recap->scope_key,
                                                'period_label' => $recap->period_type->label() . ' (' . ($recap->period_start?->format('d/m/Y') ?? '-') . ')',
                                                'nominal_power_watt' => $recap->nominal_power_watt,
                                                'baseline_energy_kwh' => $recap->baseline_energy_kwh,
                                                'tariff_per_kwh' => $recap->tariff_per_kwh,
                                                'calculation_notes' => $recap->calculation_notes,
                                            ]) }})"
                                            class="inline-flex items-center whitespace-nowrap border-[1.5px] border-[#0B192C] bg-[#FBBF24] px-3 py-1.5 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition cursor-pointer"
                                        >
                                            Hitung Ulang / Perbarui
                                        </button>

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
                                                class="inline-flex items-center whitespace-nowrap border-[1.5px] border-[#C41E22] bg-[#FEF2F2] px-3 py-1.5 font-mono text-xs font-bold uppercase tracking-wider text-[#C41E22] hover:bg-[#C41E22] hover:text-white transition cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-[#64748B]">
                                    Belum ada catatan rekapitulasi konsumsi energi yang tersimpan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<!-- Modal Hitung Ulang / Perbarui Rekapitulasi Energi (KAN-86) -->
<div id="modal-update-recap" class="fixed inset-0 z-50 {{ $errors->any() && old('_recap_id') ? 'flex' : 'hidden' }} items-center justify-center bg-[#0B192C]/75 p-4">
    <div class="w-full max-w-lg border-[1.5px] border-[#0B192C] bg-white p-5 sm:p-6">
        <div class="flex items-start justify-between border-b border-[#E2E8F0] pb-3">
            <div>
                <span class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#C41E22]">KAN-86 • UPDATE REKAPITULASI</span>
                <h2 class="mt-0.5 text-lg font-extrabold text-[#0B192C]">Hitung Ulang / Perbarui Rekapitulasi Energi</h2>
                <p id="modal-recap-subtitle" class="mt-0.5 text-xs text-[#64748B]">
                    {{ old('_recap_scope') ? old('_recap_scope') . ' — ' . old('_recap_period') : 'Sesuaikan baseline atau hitung ulang dari data sensor terbaru' }}
                </p>
            </div>
            <button type="button" onclick="closeUpdateRecapModal()" class="border border-[#CBD5E1] px-2 py-0.5 font-mono text-sm font-bold text-[#0B192C] hover:bg-[#F1F5F9] cursor-pointer">&times;</button>
        </div>

        <form id="form-update-recap" method="POST" action="{{ old('_recap_id') ? route('energy-recaps.update', old('_recap_id')) : '' }}" class="mt-4 flex flex-col gap-3.5">
            @csrf
            @method('PUT')
            <input type="hidden" id="edit_recap_id" name="_recap_id" value="{{ old('_recap_id') }}">
            <input type="hidden" id="edit_recap_scope" name="_recap_scope" value="{{ old('_recap_scope') }}">
            <input type="hidden" id="edit_recap_period" name="_recap_period" value="{{ old('_recap_period') }}">

            <div class="border border-[#CBD5E1] bg-[#F8FAFC] p-3">
                <label class="inline-flex items-start gap-2.5 text-xs text-[#0B192C] cursor-pointer">
                    <input
                        id="edit_recalculate_from_sensors"
                        type="checkbox"
                        name="recalculate_from_sensors"
                        value="1"
                        {{ old('recalculate_from_sensors', '1') ? 'checked' : '' }}
                        class="mt-0.5 border-[#0B192C] text-[#C41E22]"
                    >
                    <span>
                        <strong class="block">Hitung ulang dari data sensor terbaru</strong>
                        <span class="text-[#64748B]">Membaca ulang telemetri sensor pada rentang periode menggunakan rumus KAN-56. Hapus centang jika hanya ingin menyesuaikan baseline/tarif.</span>
                    </span>
                </label>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="edit_nominal_power_watt" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Daya Nominal (Watt)</label>
                    <input
                        id="edit_nominal_power_watt"
                        type="number"
                        step="0.01"
                        min="0"
                        name="nominal_power_watt"
                        value="{{ old('nominal_power_watt') }}"
                        placeholder="Contoh: 100"
                        class="w-full border-[1.5px] {{ $errors->has('nominal_power_watt') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                    >
                    @error('nominal_power_watt')
                        <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="edit_baseline_energy_kwh" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Koreksi Baseline (kWh)</label>
                    <input
                        id="edit_baseline_energy_kwh"
                        type="number"
                        step="0.000001"
                        min="0"
                        name="baseline_energy_kwh"
                        value="{{ old('baseline_energy_kwh') }}"
                        placeholder="Kosongkan untuk hitung otomatis"
                        class="w-full border-[1.5px] {{ $errors->has('baseline_energy_kwh') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                    >
                    @error('baseline_energy_kwh')
                        <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="edit_tariff_per_kwh" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Tarif Listrik (Rp / kWh)</label>
                <input
                    id="edit_tariff_per_kwh"
                    type="number"
                    step="0.01"
                    min="0"
                    name="tariff_per_kwh"
                    value="{{ old('tariff_per_kwh') }}"
                    placeholder="Contoh: 1500"
                    class="w-full border-[1.5px] {{ $errors->has('tariff_per_kwh') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                >
                @error('tariff_per_kwh')
                    <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="edit_calculation_notes" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Catatan Pembaruan</label>
                <textarea
                    id="edit_calculation_notes"
                    name="calculation_notes"
                    rows="2"
                    placeholder="Contoh: Penyesuaian baseline setelah kalibrasi sensor arus"
                    class="w-full border-[1.5px] {{ $errors->has('calculation_notes') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                >{{ old('calculation_notes') }}</textarea>
                @error('calculation_notes')
                    <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                <button type="button" onclick="closeUpdateRecapModal()" class="border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase text-[#0B192C] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-submit-update-recap" class="bg-[#C41E22] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer">
                    Simpan &amp; Hitung Ulang
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
    const energyRecapEndpoint = {{ Js::from(route('api.energy-recap')) }};
    let activePeriod = 'daily';
    let activeChartType = 'bar';
    let energyChartInstance = null;
    let latestRecapPayload = null;

    function openUpdateRecapModal(recap) {
        const modal = document.getElementById('modal-update-recap');
        const form = document.getElementById('form-update-recap');
        form.action = recap.action;

        document.getElementById('edit_recap_id').value = recap.id;
        document.getElementById('edit_recap_scope').value = recap.scope_key;
        document.getElementById('edit_recap_period').value = recap.period_label;
        document.getElementById('modal-recap-subtitle').textContent = recap.scope_key + ' — ' + recap.period_label;
        document.getElementById('edit_nominal_power_watt').value = recap.nominal_power_watt;
        document.getElementById('edit_baseline_energy_kwh').value = '';
        document.getElementById('edit_baseline_energy_kwh').placeholder = 'Saat ini: ' + recap.baseline_energy_kwh + ' kWh (kosongkan = otomatis)';
        document.getElementById('edit_tariff_per_kwh').value = recap.tariff_per_kwh;
        document.getElementById('edit_calculation_notes').value = recap.calculation_notes ?? '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeUpdateRecapModal() {
        const modal = document.getElementById('modal-update-recap');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function formatKwh(value) {
        const numeric = Number(value ?? 0);
        return numeric.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 4,
        });
    }

    function formatPercent(value) {
        const numeric = Number(value ?? 0);
        return numeric.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        });
    }

    function setLoadingState(isLoading) {
        const loader = document.getElementById('energy-recap-loading');
        if (!loader) {
            return;
        }
        loader.classList.toggle('hidden', !isLoading);
        loader.classList.toggle('inline-flex', isLoading);
    }

    function showRecapError(message) {
        const errorBox = document.getElementById('energy-recap-error');
        if (!errorBox) {
            return;
        }
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    }

    function hideRecapError() {
        const errorBox = document.getElementById('energy-recap-error');
        if (errorBox) {
            errorBox.classList.add('hidden');
            errorBox.textContent = '';
        }
    }

    function updatePeriodButtons() {
        document.querySelectorAll('.period-btn').forEach((button) => {
            const isSelected = button.dataset.period === activePeriod;
            button.className = isSelected
                ? 'period-btn border-[1.5px] px-3.5 py-2 font-mono text-xs font-bold uppercase tracking-wider transition cursor-pointer border-[#0B192C] bg-[#0B192C] text-white'
                : 'period-btn border-[1.5px] px-3.5 py-2 font-mono text-xs font-bold uppercase tracking-wider transition cursor-pointer border-[#0B192C] bg-white text-[#0B192C] hover:bg-[#F1F5F9]';
        });
    }

    function updateChartTypeButtons() {
        document.querySelectorAll('.chart-type-btn').forEach((button) => {
            const isSelected = button.dataset.chartType === activeChartType;
            button.className = isSelected
                ? 'chart-type-btn border-[1.5px] border-[#0B192C] bg-[#0B192C] px-3 py-1.5 font-mono text-xs font-bold uppercase tracking-wider text-white transition cursor-pointer'
                : 'chart-type-btn border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#F1F5F9] transition cursor-pointer';
        });
    }

    function renderSummaryCards(payload) {
        const summary = payload.summary ?? {};
        const filters = payload.filters ?? {};

        document.getElementById('summary-baseline-kwh').textContent = formatKwh(summary.total_baseline_kwh);
        document.getElementById('summary-adaptive-kwh').textContent = formatKwh(summary.total_adaptive_kwh);
        document.getElementById('summary-saved-kwh').textContent = formatKwh(summary.energy_saved_kwh);
        document.getElementById('summary-efficiency-pct').textContent = formatPercent(summary.efficiency_percentage);

        const rangeEl = document.getElementById('active-range-label');
        if (rangeEl && filters.start_date && filters.end_date) {
            rangeEl.textContent = `${filters.start_date} s/d ${filters.end_date} (${String(filters.period).toUpperCase()})`;
        }
    }

    function renderChart(payload) {
        const chartData = Array.isArray(payload.chart_data) ? payload.chart_data : [];
        const summary = payload.summary ?? {};
        const emptyEl = document.getElementById('energy-recap-empty');
        const chartWrapper = document.getElementById('energy-chart-wrapper');
        const canvas = document.getElementById('energy-recap-chart');

        const hasEnergyData = chartData.length > 0 && (
            Number(summary.total_baseline_kwh ?? 0) > 0 || Number(summary.total_adaptive_kwh ?? 0) > 0
        );

        if (!hasEnergyData) {
            emptyEl.classList.remove('hidden');
            chartWrapper.classList.add('hidden');
            if (energyChartInstance) {
                energyChartInstance.destroy();
                energyChartInstance = null;
            }
            return;
        }

        emptyEl.classList.add('hidden');
        chartWrapper.classList.remove('hidden');

        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        const isDark = document.documentElement.classList.contains('dark');
        const tickColor = isDark ? '#a1a1aa' : '#475569';
        const legendColor = isDark ? '#ffffff' : '#0B192C';
        const gridColor = isDark ? 'rgba(30, 41, 59, 0.85)' : 'rgba(203, 213, 225, 0.7)';

        const labels = chartData.map((item) => item.label);
        const baselineSeries = chartData.map((item) => Number(item.baseline_kwh ?? 0));
        const adaptiveSeries = chartData.map((item) => Number(item.adaptive_kwh ?? 0));

        if (energyChartInstance) {
            energyChartInstance.destroy();
        }

        const isLine = activeChartType === 'line';

        energyChartInstance = new Chart(canvas.getContext('2d'), {
            type: activeChartType,
            data: {
                labels,
                datasets: [
                    {
                        label: 'Mode Selalu Terang (Baseline kWh)',
                        data: baselineSeries,
                        backgroundColor: isLine ? 'rgba(251, 191, 36, 0.22)' : '#FBBF24',
                        borderColor: isDark ? '#FBBF24' : '#0B192C',
                        borderWidth: 2,
                        tension: 0.25,
                        fill: isLine,
                    },
                    {
                        label: 'Mode Adaptif (Aktual kWh)',
                        data: adaptiveSeries,
                        backgroundColor: isLine ? 'rgba(5, 150, 105, 0.22)' : '#059669',
                        borderColor: isDark ? '#34d399' : '#059669',
                        borderWidth: 2,
                        tension: 0.25,
                        fill: isLine,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        labels: {
                            color: legendColor,
                            font: {
                                family: "'JetBrains Mono', monospace",
                                size: 11,
                                weight: 'bold',
                            },
                        },
                    },
                    tooltip: {
                        backgroundColor: isDark ? '#070b14' : '#0B192C',
                        borderColor: isDark ? '#38bdf8' : '#0B192C',
                        borderWidth: 1,
                        cornerRadius: 0,
                        titleColor: '#FBBF24',
                        bodyColor: '#ffffff',
                        callbacks: {
                            afterBody: (items) => {
                                if (!items.length) {
                                    return '';
                                }
                                const point = chartData[items[0].dataIndex];
                                if (!point) {
                                    return '';
                                }
                                return [
                                    `Penghematan: ${formatKwh(point.saved_kwh)} kWh`,
                                    `Efisiensi: ${formatPercent(point.efficiency_percentage)}%`,
                                ];
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        ticks: {
                            color: tickColor,
                            font: { family: "'JetBrains Mono', monospace", size: 11 },
                        },
                        grid: { color: gridColor },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: tickColor,
                            font: { family: "'JetBrains Mono', monospace", size: 11 },
                            callback: (value) => `${value} kWh`,
                        },
                        grid: { color: gridColor },
                    },
                },
            },
        });
    }

    function renderBreakdownTable(payload) {
        const tbody = document.getElementById('energy-recap-table-body');
        if (!tbody) {
            return;
        }

        const chartData = Array.isArray(payload.chart_data) ? payload.chart_data : [];
        tbody.textContent = '';

        if (chartData.length === 0) {
            const emptyRow = document.createElement('tr');
            const emptyCell = document.createElement('td');
            emptyCell.colSpan = 5;
            emptyCell.className = 'px-4 py-6 text-center text-[#64748B]';
            emptyCell.textContent = 'Tidak ada data periode untuk ditampilkan.';
            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
            return;
        }

        chartData.forEach((row) => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-[#F8FAFC]';

            const labelTd = document.createElement('td');
            labelTd.className = 'px-4 py-3 font-mono font-bold text-[#0B192C]';
            labelTd.textContent = row.label;

            const baselineTd = document.createElement('td');
            baselineTd.className = 'px-4 py-3 font-mono font-semibold text-[#B45309]';
            baselineTd.textContent = `${formatKwh(row.baseline_kwh)} kWh`;

            const adaptiveTd = document.createElement('td');
            adaptiveTd.className = 'px-4 py-3 font-mono font-semibold text-[#059669]';
            adaptiveTd.textContent = `${formatKwh(row.adaptive_kwh)} kWh`;

            const savedTd = document.createElement('td');
            savedTd.className = 'px-4 py-3 font-mono font-bold text-[#0B192C]';
            savedTd.textContent = `${formatKwh(row.saved_kwh)} kWh`;

            const effTd = document.createElement('td');
            effTd.className = 'px-4 py-3 text-right font-mono font-bold text-[#C41E22]';
            effTd.textContent = `${formatPercent(row.efficiency_percentage)}%`;

            tr.append(labelTd, baselineTd, adaptiveTd, savedTd, effTd);
            tbody.appendChild(tr);
        });
    }

    async function fetchEnergyRecap() {
        hideRecapError();
        setLoadingState(true);

        const params = new URLSearchParams();
        params.set('period', activePeriod);

        const startDate = document.getElementById('filter-start-date')?.value ?? '';
        const endDate = document.getElementById('filter-end-date')?.value ?? '';
        const lampId = document.getElementById('filter-lamp-id')?.value ?? '';

        if (startDate !== '') {
            params.set('start_date', startDate);
        }
        if (endDate !== '') {
            params.set('end_date', endDate);
        }
        if (lampId !== '') {
            params.set('lamp_id', lampId);
        }

        try {
            const response = await fetch(`${energyRecapEndpoint}?${params.toString()}`, {
                headers: {
                    Accept: 'application/json',
                },
            });

            const payload = await response.json();

            if (!response.ok) {
                const firstError = payload?.errors
                    ? Object.values(payload.errors).flat()[0]
                    : null;
                showRecapError(firstError || payload?.message || 'Gagal memuat data rekapitulasi energi.');
                return;
            }

            latestRecapPayload = payload;
            renderSummaryCards(payload);
            renderChart(payload);
            renderBreakdownTable(payload);
        } catch (error) {
            showRecapError('Terjadi kesalahan jaringan saat memuat data rekapitulasi energi.');
        } finally {
            setLoadingState(false);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.period-btn').forEach((button) => {
            button.addEventListener('click', () => {
                activePeriod = button.dataset.period || 'daily';
                updatePeriodButtons();
                fetchEnergyRecap();
            });
        });

        document.querySelectorAll('.chart-type-btn').forEach((button) => {
            button.addEventListener('click', () => {
                activeChartType = button.dataset.chartType || 'bar';
                updateChartTypeButtons();
                if (latestRecapPayload) {
                    renderChart(latestRecapPayload);
                }
            });
        });

        document.getElementById('energy-recap-filter-form')?.addEventListener('submit', (event) => {
            event.preventDefault();
            fetchEnergyRecap();
        });

        document.getElementById('filter-lamp-id')?.addEventListener('change', () => {
            fetchEnergyRecap();
        });

        ['filter-start-date', 'filter-end-date'].forEach((inputId) => {
            document.getElementById(inputId)?.addEventListener('change', () => {
                const startDate = document.getElementById('filter-start-date')?.value ?? '';
                const endDate = document.getElementById('filter-end-date')?.value ?? '';
                if (startDate === '' || endDate === '' || startDate <= endDate) {
                    fetchEnergyRecap();
                }
            });
        });

        document.getElementById('btn-reset-energy-filter')?.addEventListener('click', () => {
            activePeriod = 'daily';
            document.getElementById('filter-start-date').value = '';
            document.getElementById('filter-end-date').value = '';
            document.getElementById('filter-lamp-id').value = '';
            updatePeriodButtons();
            fetchEnergyRecap();
        });

        const themeObserver = new MutationObserver(() => {
            if (latestRecapPayload) {
                renderChart(latestRecapPayload);
            }
        });
        themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

        fetchEnergyRecap();
    });
</script>
@endpush
