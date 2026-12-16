@extends('layouts.app', ['title' => 'Rekapitulasi Konsumsi Energi — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 border-b-[1.5px] border-[#0B192C] pb-5 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="pju-eyebrow-pill mb-2">
                KAN-56 / KAN-86 • KF-13 REKAPITULASI KONSUMSI ENERGI
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B192C]">Laporan &amp; Pembaruan Rekapitulasi Energi</h1>
            <p class="mt-1 text-sm text-[#475569]">
                Perbandingan konsumsi aktual mode adaptif terhadap baseline 100% selalu terang, lengkap dengan fitur hitung ulang &amp; penyesuaian baseline
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                &larr; Dashboard
            </a>
        </div>
    </div>

    <!-- Ringkasan Agregat Rekapitulasi -->
    @php
        $totalActualKwh = $recaps->sum('actual_energy_kwh');
        $totalBaselineKwh = $recaps->sum('baseline_energy_kwh');
        $totalSavedKwh = $recaps->sum('saved_energy_kwh');
        $totalSavingsIdr = $recaps->sum('estimated_cost_savings_idr');
    @endphp
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#0B192C] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#475569]">Total Catatan Rekap</span>
            <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">{{ $recaps->count() }}</div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Periode harian &amp; bulanan</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#FBBF24] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#B45309]">Konsumsi Aktual</span>
            <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#B45309]">{{ number_format($totalActualKwh, 3) }} <span class="text-sm font-bold">kWh</span></div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Mode adaptif terukur</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#C41E22] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#C41E22]">Baseline Selalu Terang</span>
            <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#C41E22]">{{ number_format($totalBaselineKwh, 3) }} <span class="text-sm font-bold">kWh</span></div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Referensi 100% menyala</div>
        </div>
        <div class="border-[1.5px] border-[#0B192C] border-t-4 border-t-[#059669] bg-white p-3.5 sm:p-5">
            <span class="font-mono text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#059669]">Estimasi Penghematan</span>
            <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#059669]">{{ number_format($totalSavedKwh, 3) }} <span class="text-sm font-bold">kWh</span></div>
            <div class="mt-1 text-[11px] sm:text-xs text-[#475569]">Rp {{ number_format($totalSavingsIdr, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Filter Data Rekapitulasi -->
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
                <label for="filter-lamp-id" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Filter Lampu</label>
                <select id="filter-lamp-id" name="lamp_id" class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-xs text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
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

    <!-- Tabel Rekapitulasi Konsumsi Energi -->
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
                        <th class="px-4 py-3.5 text-right">Aksi (KAN-86)</th>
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

@push('scripts')
<script>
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
</script>
@endpush
@endsection
