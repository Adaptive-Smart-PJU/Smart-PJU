@extends('layouts.app', ['title' => 'Rekapitulasi & Penghematan Energi — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 border-b pb-5 md:flex-row md:items-end md:justify-between" style="border-color: var(--color-border);">
        <div>
            <span class="ds-badge ds-badge-warning mb-2">KAN-56 / KAN-57 / KAN-86 · Rekapitulasi Energi</span>
            <h1 class="ds-headline-lg">Laporan &amp; Pembaruan Rekapitulasi Energi</h1>
            <p class="mt-1 ds-body-md ds-muted">
                Laporan Rekapitulasi &amp; Penghematan Energi: perbandingan estimasi konsumsi Mode Selalu Terang (100%) vs Mode Adaptif aktual serta penyesuaian baseline.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <div id="energy-recap-loading" class="hidden items-center gap-2 ds-badge ds-badge-warning">
                <span class="ds-dot"></span>
                <span>Memuat data...</span>
            </div>
            <a href="{{ route('dashboard') }}" class="ds-btn-secondary">
                Kembali ke dashboard
            </a>
        </div>
    </div>

    <!-- Filter Grafik (KAN-57) -->
    <div class="ds-card-muted flex flex-col gap-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex flex-col gap-2">
                <span class="ds-label-sm ds-muted">Periode agregasi grafik (KAN-57)</span>
                <div class="inline-flex flex-wrap gap-2" role="group" aria-label="Pilih periode agregasi">
                    <button type="button" data-period="daily" class="period-btn ds-nav-pill ds-nav-pill-active">Harian</button>
                    <button type="button" data-period="weekly" class="period-btn ds-nav-pill">Mingguan</button>
                    <button type="button" data-period="monthly" class="period-btn ds-nav-pill">Bulanan</button>
                </div>
            </div>

            <form id="energy-recap-filter-form" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end lg:gap-3">
                <div>
                    <label for="filter-start-date" class="ds-label">Tanggal mulai</label>
                    <input id="filter-start-date" type="date" name="start_date" class="ds-input ds-tnum">
                </div>
                <div>
                    <label for="filter-end-date" class="ds-label">Tanggal akhir</label>
                    <input id="filter-end-date" type="date" name="end_date" class="ds-input ds-tnum">
                </div>
                <div>
                    <label for="filter-lamp-id" class="ds-label">Filter lampu</label>
                    <select id="filter-lamp-id" name="lamp_id" class="ds-select">
                        <option value="">Semua Lampu PJU</option>
                        @foreach ($lamps as $lamp)
                            <option value="{{ $lamp->id }}">{{ $lamp->lamp_code }} — {{ $lamp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" id="btn-apply-energy-filter" class="ds-btn-primary">Terapkan</button>
                    <button type="button" id="btn-reset-energy-filter" class="ds-btn-secondary">Reset</button>
                </div>
            </form>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3 ds-label-sm ds-muted ds-tnum" style="border-color: var(--color-border);">
            <span>Rentang aktif: <strong id="active-range-label" style="color: var(--color-on-surface);">-</strong></span>
            <span>Endpoint: <strong style="color: var(--color-on-surface);">GET /api/energy-recap</strong></span>
        </div>
    </div>

    <!-- Alert Error -->
    <div id="energy-recap-error" role="alert" class="hidden ds-alert-danger"></div>

    <!-- 4 Kartu Ringkasan (Max 1 highlight card) -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="ds-stat flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm ds-muted">Mode selalu terang</span>
                <span class="ds-badge ds-badge-neutral">Baseline</span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span id="summary-baseline-kwh" class="ds-metric-lg">0</span>
                <span class="ds-label-md ds-muted">kWh</span>
            </div>
            <div class="ds-label-sm ds-muted">Estimasi nyala penuh 100%</div>
        </div>

        <div class="ds-stat flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm ds-muted">Mode adaptif (aktual)</span>
                <span class="ds-badge ds-badge-success">Aktual</span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span id="summary-adaptive-kwh" class="ds-metric-lg" style="color: var(--color-success);">0</span>
                <span class="ds-label-md ds-muted">kWh</span>
            </div>
            <div class="ds-label-sm ds-muted">Konsumsi aktual dimming PWM</div>
        </div>

        <div class="ds-stat flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm ds-muted">Estimasi penghematan</span>
                <span class="ds-badge ds-badge-info">Saved</span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span id="summary-saved-kwh" class="ds-metric-lg">0</span>
                <span class="ds-label-md ds-muted">kWh</span>
            </div>
            <div class="ds-label-sm ds-muted">Selisih Baseline &minus; Adaptif</div>
        </div>

        <div class="ds-stat-highlight flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Efisiensi energi</span>
                <span class="ds-badge" style="background-color: rgba(255,255,255,0.18); color: var(--color-on-accent);">Efisiensi</span>
            </div>
            <div class="flex items-baseline gap-1">
                <span id="summary-efficiency-pct" class="ds-metric-lg" style="color: var(--color-on-accent);">0</span>
                <span class="text-lg font-semibold" style="color: var(--color-on-accent);">%</span>
            </div>
            <div class="ds-label-sm" style="color: rgba(255,255,255,0.85);">Persentase hemat terhadap baseline</div>
        </div>
    </div>

    <!-- Grafik Perbandingan Interaktif (Chart.js) -->
    <section class="ds-card flex flex-col gap-4">
        <div class="flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-center sm:justify-between" style="border-color: var(--color-border);">
            <div>
                <h2 class="ds-headline-md">Grafik perbandingan konsumsi energi (kWh)</h2>
                <p class="ds-body-md ds-muted">
                    Tren perbandingan Mode Selalu Terang (100%) vs Mode Adaptif berdasarkan log sensor.
                </p>
            </div>
            <div class="inline-flex items-center gap-2" role="group" aria-label="Pilih tipe grafik">
                <button type="button" data-chart-type="bar" class="chart-type-btn ds-nav-pill ds-nav-pill-active">Bar Chart</button>
                <button type="button" data-chart-type="line" class="chart-type-btn ds-nav-pill">Line Chart</button>
            </div>
        </div>

        <div id="energy-recap-empty" class="hidden ds-card-muted border-dashed px-6 py-10 text-center">
            <p class="ds-label-md">Belum ada data konsumsi energi pada periode ini</p>
            <p class="mt-1.5 ds-body-md ds-muted">
                Coba ubah rentang tanggal atau kirim data telemetri sensor agar sistem dapat menghitung penghematan energi.
            </p>
        </div>

        <div id="energy-chart-wrapper" class="relative h-80 w-full">
            <canvas id="energy-recap-chart"></canvas>
        </div>
    </section>

    <!-- Tabel Rincian Per Periode (KAN-57) -->
    <section class="ds-card flex flex-col gap-4">
        <div>
            <h2 class="ds-headline-md">Rincian data periode (grafik)</h2>
            <p class="ds-body-md ds-muted">Detail konsumsi energi dan efisiensi per interval waktu sesuai filter aktif.</p>
        </div>
        <div class="ds-table-wrap">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th class="text-right">Mode Selalu Terang (kWh)</th>
                        <th class="text-right">Mode Adaptif (kWh)</th>
                        <th class="text-right">Penghematan (kWh)</th>
                        <th class="text-right">Efisiensi (%)</th>
                    </tr>
                </thead>
                <tbody id="energy-recap-table-body">
                    <tr>
                        <td colspan="5" class="text-center ds-muted py-6">Memuat rincian data energi...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Catatan Rekapitulasi Tersimpan & Pembaruan Baseline (KAN-56 / KAN-86 / KAN-87) -->
    @php
        $totalActualKwh = $recaps->sum('actual_energy_kwh');
        $totalBaselineKwh = $recaps->sum('baseline_energy_kwh');
        $totalSavedKwh = $recaps->sum('saved_energy_kwh');
        $totalSavingsIdr = $recaps->sum('estimated_cost_savings_idr');
    @endphp

    <section class="ds-card flex flex-col gap-5">
        <div class="border-b pb-4" style="border-color: var(--color-border);">
            <span class="ds-badge ds-badge-neutral mb-2">KAN-56 / KAN-86 / KAN-87 · Rekapitulasi Tersimpan</span>
            <h2 class="ds-headline-md">Catatan rekapitulasi periodik &amp; pembaruan baseline</h2>
            <p class="mt-1 ds-body-md ds-muted ds-tnum">
                Total {{ $recaps->count() }} catatan tersimpan · Aktual {{ number_format($totalActualKwh, 3) }} kWh vs Baseline {{ number_format($totalBaselineKwh, 3) }} kWh · Hemat {{ number_format($totalSavedKwh, 3) }} kWh (Rp {{ number_format($totalSavingsIdr, 0, ',', '.') }})
            </p>
        </div>

        <!-- Filter Data Rekapitulasi Tersimpan -->
        <form method="GET" action="{{ route('energy-recaps.index') }}" class="ds-card-muted">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <label for="filter-period-type" class="ds-label">Tipe periode</label>
                    <select id="filter-period-type" name="period_type" class="ds-select">
                        <option value="">Semua Periode</option>
                        <option value="DAILY" @selected(($filters['period_type'] ?? '') === 'DAILY')>Harian (DAILY)</option>
                        <option value="MONTHLY" @selected(($filters['period_type'] ?? '') === 'MONTHLY')>Bulanan (MONTHLY)</option>
                    </select>
                </div>
                <div>
                    <label for="filter-scope" class="ds-label">Cakupan</label>
                    <select id="filter-scope" name="scope" class="ds-select">
                        <option value="">Semua Cakupan</option>
                        <option value="ALL" @selected(($filters['scope'] ?? '') === 'ALL')>Agregat Seluruh Lampu (ALL)</option>
                    </select>
                </div>
                <div>
                    <label for="recap-filter-lamp-id" class="ds-label">Filter lampu</label>
                    <select id="recap-filter-lamp-id" name="lamp_id" class="ds-select">
                        <option value="">Semua Lampu</option>
                        @foreach ($lamps as $lampItem)
                            <option value="{{ $lampItem->id }}" @selected(($filters['lamp_id'] ?? '') === (string) $lampItem->id)>
                                {{ $lampItem->lamp_code }} — {{ $lampItem->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="ds-btn-primary flex-1">Terapkan filter</button>
                    @if (($filters['period_type'] ?? '') !== '' || ($filters['scope'] ?? '') !== '' || ($filters['lamp_id'] ?? '') !== '')
                        <a href="{{ route('energy-recaps.index') }}" class="ds-btn-secondary">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        <!-- Tabel Rekapitulasi Tersimpan -->
        <div class="ds-table-wrap">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Cakupan / Lampu</th>
                        <th>Operasi &amp; Sensor</th>
                        <th class="text-right">Aktual vs Baseline</th>
                        <th class="text-right">Penghematan</th>
                        <th>Tarif &amp; Dihitung</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recaps as $recap)
                        <tr>
                            <td>
                                <span class="ds-badge ds-badge-warning">{{ $recap->period_type->value }}</span>
                                <div class="mt-1 ds-data-md font-semibold">{{ $recap->period_start?->format('d/m/Y') }}</div>
                                <div class="ds-label-sm ds-muted ds-tnum">s/d {{ $recap->period_end?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>
                                <div class="ds-data-md font-semibold">{{ $recap->scope_key }}</div>
                                <div class="ds-body-md ds-muted">
                                    {{ $recap->lamp ? "{$recap->lamp->lamp_code} — {$recap->lamp->name}" : 'Agregat Seluruh Lampu' }}
                                </div>
                                @if ($recap->calculation_notes)
                                    <div class="mt-1 ds-label-sm ds-muted max-w-xs">{{ $recap->calculation_notes }}</div>
                                @endif
                            </td>
                            <td class="ds-label-sm ds-tnum">
                                <div>Durasi: <strong>{{ number_format($recap->operating_hours, 2) }} jam</strong></div>
                                <div>Data sensor: <strong>{{ $recap->reading_count }}</strong> record</div>
                                <div>Daya nominal: <strong>{{ number_format($recap->nominal_power_watt, 1) }} W</strong></div>
                            </td>
                            <td class="text-right ds-tnum">
                                <div class="ds-label-sm">Aktual: <strong>{{ number_format($recap->actual_energy_kwh, 4) }} kWh</strong></div>
                                <div class="ds-label-sm" style="color: var(--color-danger);">Baseline: <strong>{{ number_format($recap->baseline_energy_kwh, 4) }} kWh</strong></div>
                            </td>
                            <td class="text-right ds-tnum">
                                <div class="ds-data-md font-semibold" style="color: var(--color-success);">
                                    {{ number_format($recap->saved_energy_kwh, 4) }} kWh ({{ number_format($recap->saving_percentage, 2) }}%)
                                </div>
                                <div class="ds-label-sm ds-muted">Hemat Rp {{ number_format($recap->estimated_cost_savings_idr, 0, ',', '.') }}</div>
                            </td>
                            <td class="ds-label-sm ds-muted ds-tnum">
                                <div>Rp {{ number_format($recap->tariff_per_kwh, 0, ',', '.') }}/kWh</div>
                                <div class="mt-0.5">{{ $recap->calculated_at?->format('d/m/Y H:i') ?? '-' }}</div>
                            </td>
                            <td class="text-right">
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
                                        class="ds-btn-secondary ds-btn-sm"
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
                                        <button type="submit" id="btn-delete-energy-recap-{{ $recap->id }}" class="ds-btn-danger ds-btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center ds-muted py-8">
                                Belum ada catatan rekapitulasi konsumsi energi yang tersimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Modal Hitung Ulang / Perbarui Rekapitulasi Energi (KAN-86) -->
<div id="modal-update-recap" class="ds-modal-backdrop fixed inset-0 z-50 {{ $errors->any() && old('_recap_id') ? 'flex' : 'hidden' }} items-center justify-center p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="modal-recap-title" class="ds-modal w-full max-w-lg p-5 sm:p-6">
        <div class="flex items-start justify-between border-b pb-3" style="border-color: var(--color-border);">
            <div>
                <span class="ds-label-sm" style="color: var(--color-accent-strong);">KAN-86 · Update Rekapitulasi</span>
                <h2 id="modal-recap-title" class="mt-0.5 ds-headline-md">Hitung ulang / perbarui rekapitulasi energi</h2>
                <p id="modal-recap-subtitle" class="mt-0.5 ds-label-sm ds-muted">
                    {{ old('_recap_scope') ? old('_recap_scope') . ' — ' . old('_recap_period') : 'Sesuaikan baseline atau hitung ulang dari data sensor terbaru' }}
                </p>
            </div>
            <button type="button" aria-label="Tutup dialog" onclick="closeUpdateRecapModal()" class="ds-icon-btn">&times;</button>
        </div>

        <form id="form-update-recap" method="POST" action="{{ old('_recap_id') ? route('energy-recaps.update', old('_recap_id')) : '' }}" class="mt-4 flex flex-col gap-3.5">
            @csrf
            @method('PUT')
            <input type="hidden" id="edit_recap_id" name="_recap_id" value="{{ old('_recap_id') }}">
            <input type="hidden" id="edit_recap_scope" name="_recap_scope" value="{{ old('_recap_scope') }}">
            <input type="hidden" id="edit_recap_period" name="_recap_period" value="{{ old('_recap_period') }}">

            <div class="ds-card-muted">
                <label class="inline-flex items-start gap-2.5 ds-body-md cursor-pointer">
                    <input
                        id="edit_recalculate_from_sensors"
                        type="checkbox"
                        name="recalculate_from_sensors"
                        value="1"
                        {{ old('recalculate_from_sensors', '1') ? 'checked' : '' }}
                        class="mt-1 h-4 w-4 rounded"
                        style="accent-color: var(--color-accent-strong);"
                    >
                    <span>
                        <strong class="block">Hitung ulang dari data sensor terbaru</strong>
                        <span class="ds-label-sm ds-muted">Membaca ulang telemetri sensor pada rentang periode menggunakan rumus KAN-56. Hapus centang jika hanya menyesuaikan baseline/tarif.</span>
                    </span>
                </label>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="edit_nominal_power_watt" class="ds-label">Daya nominal (Watt)</label>
                    <input
                        id="edit_nominal_power_watt"
                        type="number"
                        step="0.01"
                        min="0"
                        name="nominal_power_watt"
                        value="{{ old('nominal_power_watt') }}"
                        placeholder="Contoh: 100"
                        class="ds-input ds-tnum {{ $errors->has('nominal_power_watt') ? 'ds-input-error' : '' }}"
                    >
                    @error('nominal_power_watt')
                        <p class="mt-1 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="edit_baseline_energy_kwh" class="ds-label">Koreksi baseline (kWh)</label>
                    <input
                        id="edit_baseline_energy_kwh"
                        type="number"
                        step="0.000001"
                        min="0"
                        name="baseline_energy_kwh"
                        value="{{ old('baseline_energy_kwh') }}"
                        placeholder="Kosongkan untuk otomatis"
                        class="ds-input ds-tnum {{ $errors->has('baseline_energy_kwh') ? 'ds-input-error' : '' }}"
                    >
                    @error('baseline_energy_kwh')
                        <p class="mt-1 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="edit_tariff_per_kwh" class="ds-label">Tarif listrik (Rp / kWh)</label>
                <input
                    id="edit_tariff_per_kwh"
                    type="number"
                    step="0.01"
                    min="0"
                    name="tariff_per_kwh"
                    value="{{ old('tariff_per_kwh') }}"
                    placeholder="Contoh: 1500"
                    class="ds-input ds-tnum {{ $errors->has('tariff_per_kwh') ? 'ds-input-error' : '' }}"
                >
                @error('tariff_per_kwh')
                    <p class="mt-1 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="edit_calculation_notes" class="ds-label">Catatan pembaruan</label>
                <textarea
                    id="edit_calculation_notes"
                    name="calculation_notes"
                    rows="2"
                    placeholder="Contoh: Penyesuaian baseline setelah kalibrasi sensor arus"
                    class="ds-textarea {{ $errors->has('calculation_notes') ? 'ds-input-error' : '' }}"
                >{{ old('calculation_notes') }}</textarea>
                @error('calculation_notes')
                    <p class="mt-1 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                <button type="button" onclick="closeUpdateRecapModal()" class="ds-btn-secondary">Batal</button>
                <button type="submit" id="btn-submit-update-recap" class="ds-btn-primary">Simpan &amp; hitung ulang</button>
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

    function getToken(name, fallback) {
        const val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return val || fallback;
    }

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
                ? 'period-btn ds-nav-pill ds-nav-pill-active'
                : 'period-btn ds-nav-pill';
        });
    }

    function updateChartTypeButtons() {
        document.querySelectorAll('.chart-type-btn').forEach((button) => {
            const isSelected = button.dataset.chartType === activeChartType;
            button.className = isSelected
                ? 'chart-type-btn ds-nav-pill ds-nav-pill-active'
                : 'chart-type-btn ds-nav-pill';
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

        const tickColor = getToken('--color-on-surface-muted', '#666660');
        const legendColor = getToken('--color-on-surface', '#1F1F17');
        const gridColor = getToken('--color-border', '#EBEBE8');
        const surfaceColor = getToken('--color-surface', '#FFFFFF');
        const chartProfit = getToken('--color-chart-profit', '#F05A2C');
        const chartLoss = getToken('--color-chart-loss', '#1F1F17');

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
                        backgroundColor: chartLoss,
                        borderColor: chartLoss,
                        borderWidth: 2,
                        borderRadius: isLine ? 0 : 4,
                        tension: 0.25,
                        fill: false,
                    },
                    {
                        label: 'Mode Adaptif (Aktual kWh)',
                        data: adaptiveSeries,
                        backgroundColor: chartProfit,
                        borderColor: chartProfit,
                        borderWidth: 2,
                        borderRadius: isLine ? 0 : 4,
                        tension: 0.25,
                        fill: false,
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
                                family: 'Inter, system-ui, sans-serif',
                                size: 12,
                                weight: '500',
                            },
                        },
                    },
                    tooltip: {
                        backgroundColor: surfaceColor,
                        titleColor: legendColor,
                        bodyColor: legendColor,
                        borderColor: gridColor,
                        borderWidth: 1,
                        cornerRadius: 8,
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
                            font: { family: 'Inter, system-ui, sans-serif', size: 12 },
                        },
                        grid: { color: gridColor },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: tickColor,
                            font: { family: 'Inter, system-ui, sans-serif', size: 12 },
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
            emptyCell.className = 'text-center ds-muted py-6';
            emptyCell.textContent = 'Tidak ada data periode untuk ditampilkan.';
            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
            return;
        }

        chartData.forEach((row) => {
            const tr = document.createElement('tr');

            const labelTd = document.createElement('td');
            labelTd.className = 'ds-data-md font-semibold';
            labelTd.textContent = row.label;

            const baselineTd = document.createElement('td');
            baselineTd.className = 'text-right ds-data-md ds-muted';
            baselineTd.textContent = `${formatKwh(row.baseline_kwh)} kWh`;

            const adaptiveTd = document.createElement('td');
            adaptiveTd.className = 'text-right ds-data-md';
            adaptiveTd.style.color = 'var(--color-success)';
            adaptiveTd.textContent = `${formatKwh(row.adaptive_kwh)} kWh`;

            const savedTd = document.createElement('td');
            savedTd.className = 'text-right ds-data-md font-semibold';
            savedTd.textContent = `${formatKwh(row.saved_kwh)} kWh`;

            const effTd = document.createElement('td');
            effTd.className = 'text-right ds-data-md font-semibold';
            effTd.style.color = 'var(--color-accent-strong)';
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
