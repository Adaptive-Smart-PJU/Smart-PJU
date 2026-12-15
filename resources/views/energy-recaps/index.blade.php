@extends('layouts.app', ['title' => 'Rekapitulasi & Penghematan Energi — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 border-b-[1.5px] border-[#0B192C] pb-5 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="pju-eyebrow-pill mb-2.5">
                KAN-57 • KF-13 REKAPITULASI KONSUMSI ENERGI
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0B192C]">Laporan Rekapitulasi &amp; Penghematan Energi</h1>
            <p class="mt-1 text-sm text-[#475569]">
                Perbandingan estimasi konsumsi daya Mode Selalu Terang (100%) vs Mode Adaptif aktual berdasarkan data sensor historis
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

    <!-- Filter Interaktif (Periode & Rentang Tanggal) -->
    <div class="border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-4 sm:p-5 flex flex-col gap-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex flex-col gap-1.5">
                <span class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C]">Periode Agregasi</span>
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

    <!-- 4 Kartu Ringkasan (Summary Cards) -->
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

    <!-- Grafik Perbandingan Interaktif (Chart.js) -->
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

    <!-- Tabel Rincian Per Periode -->
    <section class="border-[1.5px] border-[#0B192C] bg-white p-4 sm:p-6 flex flex-col gap-4">
        <div class="border-b border-[#E2E8F0] pb-3">
            <h2 class="text-base font-extrabold text-[#0B192C]">Rincian Data Periode</h2>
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
