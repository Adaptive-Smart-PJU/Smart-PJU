@extends('layouts.app', ['title' => 'Rekapitulasi & Penghematan Energi — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <span class="inline-block rounded-md bg-sky-500/15 px-2 py-0.5 text-[11px] font-mono font-semibold text-sky-300 mb-1">
                KAN-57 • KF-13 Analitik Konsumsi Energi
            </span>
            <h1 class="text-2xl font-bold tracking-tight text-white">Laporan Rekapitulasi &amp; Penghematan Energi</h1>
            <p class="text-sm text-slate-400">
                Perbandingan estimasi konsumsi daya Mode Selalu Terang (100%) vs Mode Adaptif aktual berdasarkan data sensor historis
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <div id="energy-recap-loading" class="hidden items-center gap-2 rounded-xl border border-amber-500/40 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold text-amber-300">
                <span class="h-2 w-2 rounded-full bg-amber-400 animate-ping"></span>
                <span>Memuat data energi...</span>
            </div>
            <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-200 hover:bg-slate-700 transition">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Interaktif (Periode & Rentang Tanggal) -->
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 flex flex-col gap-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex flex-col gap-1.5">
                <span class="text-xs font-semibold text-slate-300">Periode Agregasi</span>
                <div class="inline-flex flex-wrap gap-2" role="group" aria-label="Pilih periode agregasi">
                    <button
                        type="button"
                        data-period="daily"
                        class="period-btn rounded-xl border px-3.5 py-2 text-xs font-semibold transition cursor-pointer border-amber-500/50 bg-amber-500 text-slate-950"
                    >
                        Harian
                    </button>
                    <button
                        type="button"
                        data-period="weekly"
                        class="period-btn rounded-xl border px-3.5 py-2 text-xs font-semibold transition cursor-pointer border-slate-700 bg-slate-950 text-slate-300 hover:bg-slate-800"
                    >
                        Mingguan
                    </button>
                    <button
                        type="button"
                        data-period="monthly"
                        class="period-btn rounded-xl border px-3.5 py-2 text-xs font-semibold transition cursor-pointer border-slate-700 bg-slate-950 text-slate-300 hover:bg-slate-800"
                    >
                        Bulanan
                    </button>
                </div>
            </div>

            <form id="energy-recap-filter-form" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end lg:gap-3">
                <div>
                    <label for="filter-start-date" class="block text-xs font-semibold text-slate-300 mb-1">Tanggal Mulai</label>
                    <input
                        id="filter-start-date"
                        type="date"
                        name="start_date"
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none"
                    >
                </div>
                <div>
                    <label for="filter-end-date" class="block text-xs font-semibold text-slate-300 mb-1">Tanggal Akhir</label>
                    <input
                        id="filter-end-date"
                        type="date"
                        name="end_date"
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none"
                    >
                </div>
                <div>
                    <label for="filter-lamp-id" class="block text-xs font-semibold text-slate-300 mb-1">Filter Lampu</label>
                    <select
                        id="filter-lamp-id"
                        name="lamp_id"
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none"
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
                        class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-slate-950 hover:bg-amber-400 transition cursor-pointer"
                    >
                        Terapkan
                    </button>
                    <button
                        type="button"
                        id="btn-reset-energy-filter"
                        class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-700 transition cursor-pointer"
                    >
                        Reset
                    </button>
                </div>
            </form>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-800/80 pt-3 text-xs text-slate-400">
            <span>Rentang aktif: <strong id="active-range-label" class="text-slate-200">-</strong></span>
            <span>Sumber data: <span class="font-mono text-sky-300">GET /api/energy-recap</span></span>
        </div>
    </div>

    <!-- Alert Error -->
    <div id="energy-recap-error" role="alert" class="hidden rounded-2xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-200"></div>

    <!-- 4 Kartu Ringkasan (Summary Cards) -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mode Selalu Terang</span>
                <span class="rounded-lg bg-amber-500/15 px-2 py-0.5 text-[11px] font-mono text-amber-300">Baseline</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span id="summary-baseline-kwh" class="text-3xl font-bold text-amber-400">0</span>
                <span class="text-sm font-medium text-slate-400">kWh</span>
            </div>
            <div class="mt-1 text-xs text-slate-400">Estimasi konsumsi nyala penuh 100%</div>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mode Adaptif (Aktual)</span>
                <span class="rounded-lg bg-emerald-500/15 px-2 py-0.5 text-[11px] font-mono text-emerald-300">Aktual</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span id="summary-adaptive-kwh" class="text-3xl font-bold text-emerald-400">0</span>
                <span class="text-sm font-medium text-slate-400">kWh</span>
            </div>
            <div class="mt-1 text-xs text-slate-400">Konsumsi aktual dengan peredupan PWM</div>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Estimasi Penghematan</span>
                <span class="rounded-lg bg-sky-500/15 px-2 py-0.5 text-[11px] font-mono text-sky-300">Saved</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span id="summary-saved-kwh" class="text-3xl font-bold text-sky-400">0</span>
                <span class="text-sm font-medium text-slate-400">kWh</span>
            </div>
            <div class="mt-1 text-xs text-slate-400">Selisih Baseline dikurangi Mode Adaptif</div>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Efisiensi Energi</span>
                <span class="rounded-lg bg-emerald-500/15 px-2 py-0.5 text-[11px] font-mono text-emerald-300">%</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1">
                <span id="summary-efficiency-pct" class="text-3xl font-bold text-white">0</span>
                <span class="text-lg font-semibold text-emerald-400">%</span>
            </div>
            <div class="mt-1 text-xs text-slate-400">Persentase penghematan terhadap baseline</div>
        </div>
    </div>

    <!-- Grafik Perbandingan Interaktif (Chart.js) -->
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 flex flex-col gap-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-white">Grafik Perbandingan Konsumsi Energi (kWh)</h2>
                <p class="text-xs text-slate-400">
                    Tren perbandingan Mode Selalu Terang (100%) vs Mode Adaptif berdasarkan log sensor &amp; operasional
                </p>
            </div>
            <div class="inline-flex items-center gap-2" role="group" aria-label="Pilih tipe grafik">
                <button
                    type="button"
                    data-chart-type="bar"
                    class="chart-type-btn rounded-xl border border-sky-500/50 bg-sky-500/20 px-3 py-1.5 text-xs font-semibold text-sky-300 transition cursor-pointer"
                >
                    Bar Chart
                </button>
                <button
                    type="button"
                    data-chart-type="line"
                    class="chart-type-btn rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800 transition cursor-pointer"
                >
                    Line Chart
                </button>
            </div>
        </div>

        <!-- Empty State -->
        <div id="energy-recap-empty" class="hidden rounded-xl border border-dashed border-slate-700 bg-slate-950/70 px-6 py-10 text-center">
            <p class="text-sm font-semibold text-slate-200">Belum ada data konsumsi energi pada periode ini</p>
            <p class="mt-1 text-xs text-slate-400">
                Coba ubah rentang tanggal atau kirim data telemetri sensor agar sistem dapat menghitung estimasi penghematan energi.
            </p>
        </div>

        <div id="energy-chart-wrapper" class="relative h-80 w-full">
            <canvas id="energy-recap-chart"></canvas>
        </div>
    </div>

    <!-- Tabel Rincian Per Periode -->
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 flex flex-col gap-4">
        <div>
            <h2 class="text-base font-bold text-white">Rincian Data Periode</h2>
            <p class="text-xs text-slate-400">Detail angka konsumsi energi dan efisiensi per interval waktu yang ditampilkan pada grafik</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Mode Selalu Terang (kWh)</th>
                        <th class="px-4 py-3">Mode Adaptif (kWh)</th>
                        <th class="px-4 py-3">Penghematan (kWh)</th>
                        <th class="px-4 py-3 text-right">Efisiensi (%)</th>
                    </tr>
                </thead>
                <tbody id="energy-recap-table-body" class="divide-y divide-slate-800 text-xs">
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-400">Memuat rincian data energi...</td>
                    </tr>
                </tbody>
            </table>
        </div>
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
        if (isLoading) {
            loader.classList.remove('hidden');
            loader.classList.add('inline-flex');
        } else {
            loader.classList.add('hidden');
            loader.classList.remove('inline-flex');
        }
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
                ? 'period-btn rounded-xl border px-3.5 py-2 text-xs font-semibold transition cursor-pointer border-amber-500/50 bg-amber-500 text-slate-950'
                : 'period-btn rounded-xl border px-3.5 py-2 text-xs font-semibold transition cursor-pointer border-slate-700 bg-slate-950 text-slate-300 hover:bg-slate-800';
        });
    }

    function updateChartTypeButtons() {
        document.querySelectorAll('.chart-type-btn').forEach((button) => {
            const isSelected = button.dataset.chartType === activeChartType;
            button.className = isSelected
                ? 'chart-type-btn rounded-xl border border-sky-500/50 bg-sky-500/20 px-3 py-1.5 text-xs font-semibold text-sky-300 transition cursor-pointer'
                : 'chart-type-btn rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-800 transition cursor-pointer';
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
            rangeEl.textContent = `${filters.start_date} s/d ${filters.end_date} (${filters.period})`;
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
                        backgroundColor: isLine ? 'rgba(245, 158, 11, 0.2)' : 'rgba(245, 158, 11, 0.78)',
                        borderColor: '#f59e0b',
                        borderWidth: 2,
                        borderRadius: isLine ? 0 : 6,
                        tension: 0.3,
                        fill: isLine,
                    },
                    {
                        label: 'Mode Adaptif (Aktual kWh)',
                        data: adaptiveSeries,
                        backgroundColor: isLine ? 'rgba(16, 185, 129, 0.2)' : 'rgba(16, 185, 129, 0.85)',
                        borderColor: '#10b981',
                        borderWidth: 2,
                        borderRadius: isLine ? 0 : 6,
                        tension: 0.3,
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
                            color: '#cbd5e1',
                            font: {
                                size: 12,
                            },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        borderColor: '#334155',
                        borderWidth: 1,
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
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
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(51, 65, 85, 0.45)' },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#94a3b8',
                            callback: (value) => `${value} kWh`,
                        },
                        grid: { color: 'rgba(51, 65, 85, 0.45)' },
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
            emptyCell.className = 'px-4 py-6 text-center text-slate-400';
            emptyCell.textContent = 'Tidak ada data periode untuk ditampilkan.';
            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
            return;
        }

        chartData.forEach((row) => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-800/35';

            const labelTd = document.createElement('td');
            labelTd.className = 'px-4 py-3 font-mono font-semibold text-white';
            labelTd.textContent = row.label;

            const baselineTd = document.createElement('td');
            baselineTd.className = 'px-4 py-3 text-amber-300 font-medium';
            baselineTd.textContent = `${formatKwh(row.baseline_kwh)} kWh`;

            const adaptiveTd = document.createElement('td');
            adaptiveTd.className = 'px-4 py-3 text-emerald-300 font-medium';
            adaptiveTd.textContent = `${formatKwh(row.adaptive_kwh)} kWh`;

            const savedTd = document.createElement('td');
            savedTd.className = 'px-4 py-3 text-sky-300 font-semibold';
            savedTd.textContent = `${formatKwh(row.saved_kwh)} kWh`;

            const effTd = document.createElement('td');
            effTd.className = 'px-4 py-3 text-right font-bold text-white';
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

        fetchEnergyRecap();
    });
</script>
@endpush
