@extends('layouts.app', ['title' => "Detail Lampu {$lamp->lamp_code} — Smart-PJU"])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b pb-5" style="border-color: var(--color-border);">
        <div>
            <a href="{{ route('lamps.index') }}" class="ds-label-sm hover:underline" style="color: var(--color-accent-strong);">&larr; Kembali ke daftar lampu</a>
            <h1 class="mt-2 ds-headline-lg">{{ $lamp->name }} ({{ $lamp->lamp_code }})</h1>
            <p class="mt-1 ds-body-md ds-muted">{{ $lamp->location }}</p>
        </div>
        <span class="ds-badge {{ $lamp->is_active ? 'ds-badge-success' : 'ds-badge-danger' }}">
            <span class="ds-dot"></span>
            {{ $lamp->is_active ? 'Perangkat aktif' : 'Perangkat nonaktif' }}
        </span>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="ds-card flex flex-col gap-4">
            <h2 class="ds-headline-md border-b pb-3" style="border-color: var(--color-border);">Identitas &amp; lokasi perangkat (KAN-35)</h2>
            <dl class="grid grid-cols-2 gap-4 ds-body-md">
                <div>
                    <dt class="ds-label-sm ds-muted">Kode lampu</dt>
                    <dd class="ds-data-md font-semibold mt-0.5">{{ $lamp->lamp_code }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">ID controller</dt>
                    <dd class="ds-data-md font-semibold mt-0.5" style="color: var(--color-accent-strong);">{{ $lamp->controller_device_id }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Latitude</dt>
                    <dd class="ds-data-md mt-0.5">{{ $lamp->latitude }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Longitude</dt>
                    <dd class="ds-data-md mt-0.5">{{ $lamp->longitude }}</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Status &amp; intensitas</dt>
                    <dd class="ds-data-md mt-0.5">{{ $lamp->power_status }} ({{ $lamp->intensity_percent }}%)</dd>
                </div>
                <div>
                    <dt class="ds-label-sm ds-muted">Sensor cahaya &amp; listrik</dt>
                    <dd class="ds-data-md mt-0.5">{{ $lamp->lux_value }} Lux (BH1750) · {{ $lamp->voltage_volt }} V · {{ $lamp->current_ampere }} A ({{ $lamp->power_watt }} W)</dd>
                </div>
            </dl>
        </div>

        <div class="ds-card flex flex-col gap-4">
            <h2 class="ds-headline-md border-b pb-3" style="border-color: var(--color-border);">Profil parameter operasi aktif (KAN-41)</h2>
            @if ($lamp->operationParameter)
                <dl class="grid grid-cols-2 gap-4 ds-body-md">
                    <div class="col-span-2">
                        <dt class="ds-label-sm ds-muted">Nama profil</dt>
                        <dd class="ds-label-md font-semibold mt-0.5">{{ $lamp->operationParameter->profile_name }}</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Ambang cahaya (Lux)</dt>
                        <dd class="ds-data-md mt-0.5">{{ $lamp->operationParameter->lux_threshold }} Lux (Histeresis +{{ $lamp->operationParameter->hysteresis_lux }} Lux)</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Redup / Terang</dt>
                        <dd class="ds-data-md mt-0.5">{{ $lamp->operationParameter->dim_intensity_percent }}% / {{ $lamp->operationParameter->bright_intensity_percent }}%</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Periode hemat energi</dt>
                        <dd class="ds-data-md mt-0.5">{{ $lamp->operationParameter->energy_saving_start_time }} – {{ $lamp->operationParameter->energy_saving_end_time }}</dd>
                    </div>
                    <div>
                        <dt class="ds-label-sm ds-muted">Tipe konfigurasi</dt>
                        <dd class="ds-label-md mt-0.5">{{ $lamp->operationParameter->is_custom ? 'Profil kustom' : 'Default aman' }}</dd>
                    </div>
                </dl>
            @else
                <p class="ds-body-md ds-muted">Menggunakan parameter bawaan sistem (Ambang 25 Lux, Redup 30%, Terang 100%).</p>
            @endif
        </div>
    </div>

    <div class="ds-card flex flex-col gap-4">
        <h2 class="ds-headline-md">Riwayat telemetri sensor terakhir (KAN-38)</h2>

        <!-- Mobile Cards: Riwayat Telemetri -->
        <div class="md:hidden flex flex-col gap-2.5">
            @forelse ($lamp->sensorReadings as $reading)
                <div class="ds-card-muted flex flex-col gap-1.5 ds-label-sm">
                    <div class="flex items-center justify-between">
                        <span class="ds-data-md font-semibold">{{ $reading->gateway_id }}</span>
                        <span class="ds-data-md">{{ $reading->power_status }} ({{ $reading->intensity_percent }}%)</span>
                    </div>
                    <div class="ds-muted ds-tnum">{{ $reading->recorded_at?->format('Y-m-d H:i:s') }}</div>
                    <div class="flex flex-wrap gap-x-3 gap-y-1 ds-tnum ds-muted">
                        <span>{{ $reading->lux_value }} lx</span>
                        <span>{{ $reading->activity_detected ? 'Ada aktivitas' : 'Sepi' }}</span>
                        <span>{{ $reading->voltage_volt }} V · {{ $reading->current_ampere }} A · {{ $reading->power_watt }} W</span>
                    </div>
                </div>
            @empty
                <div class="ds-card-muted text-center ds-body-md ds-muted">Belum ada pembacaan sensor.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Riwayat Telemetri -->
        <div class="hidden md:block ds-table-wrap">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Gateway</th>
                        <th class="text-right">Cahaya (BH1750)</th>
                        <th>Aktivitas</th>
                        <th class="text-right">Tegangan / Arus / Daya</th>
                        <th>Status &amp; Intensitas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lamp->sensorReadings as $reading)
                        <tr>
                            <td class="ds-label-sm ds-muted ds-tnum">{{ $reading->recorded_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="ds-data-md">{{ $reading->gateway_id }}</td>
                            <td class="text-right ds-data-md">{{ $reading->lux_value }} lx</td>
                            <td class="ds-body-md ds-muted">{{ $reading->activity_detected ? 'Ada aktivitas' : 'Tidak ada' }}</td>
                            <td class="text-right ds-data-md ds-muted">{{ $reading->voltage_volt }} V · {{ $reading->current_ampere }} A · {{ $reading->power_watt }} W</td>
                            <td class="ds-data-md">{{ $reading->power_status }} ({{ $reading->intensity_percent }}%)</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center ds-muted py-6">Belum ada pembacaan sensor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (auth()->user()->isPengelola())
        <div class="ds-card flex flex-col gap-4">
            <div class="border-b pb-3" style="border-color: var(--color-border);">
                <span class="ds-badge ds-badge-danger mb-2">KAN-48 · Notifikasi Gangguan</span>
                <h2 class="ds-headline-md">Laporkan gangguan &amp; kirim notifikasi</h2>
                <p class="ds-body-md ds-muted">Gangguan dicatat sebagai tiket dan langsung dikirim ke grup teknisi.</p>
            </div>

            <form method="POST" action="{{ route('lamps.fault-tickets.store', $lamp) }}" class="flex flex-col gap-3.5">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="fault_type" class="ds-label">Jenis gangguan *</label>
                        <select id="fault_type" name="fault_type" required class="ds-select">
                            @foreach (\App\Enums\FaultType::cases() as $faultType)
                                <option value="{{ $faultType->value }}" @selected(old('fault_type') === $faultType->value)>{{ $faultType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="severity" class="ds-label">Prioritas *</label>
                        <select id="severity" name="severity" required class="ds-select">
                            @foreach (['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $severity)
                                <option value="{{ $severity }}" @selected(old('severity', 'MEDIUM') === $severity)>{{ $severity }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="detected_at" class="ds-label">Waktu kejadian</label>
                        <input
                            id="detected_at"
                            type="datetime-local"
                            name="detected_at"
                            value="{{ old('detected_at', now()->format('Y-m-d\TH:i')) }}"
                            class="ds-input ds-tnum"
                        >
                    </div>
                </div>

                <div>
                    <label for="title" class="ds-label">Indikasi gangguan *</label>
                    <input
                        id="title"
                        type="text"
                        name="title"
                        value="{{ old('title') }}"
                        required
                        maxlength="255"
                        placeholder="Contoh: Arus 0.00A terdeteksi saat lampu diperintahkan ON"
                        class="ds-input"
                    >
                </div>

                <div>
                    <label for="description" class="ds-label">Keterangan tambahan</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="2"
                        placeholder="Contoh: Laporan warga, lampu padam sejak pukul 19.00"
                        class="ds-textarea"
                    >{{ old('description') }}</textarea>
                </div>

                <button type="submit" id="btn-submit-fault-ticket" class="ds-btn-accent w-full">
                    Catat Gangguan &amp; Kirim Notifikasi ke Teknisi
                </button>
            </form>
        </div>
    @endif

    <div class="ds-card flex flex-col gap-4">
        <h2 class="ds-headline-md">Log pengiriman notifikasi gangguan (KAN-48)</h2>

        <!-- Mobile Cards: Log Notifikasi -->
        <div class="md:hidden flex flex-col gap-2.5">
            @forelse ($lamp->faultNotificationLogs as $notificationLog)
                <div class="ds-card-muted flex flex-col gap-1.5 ds-label-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="ds-data-md font-semibold">{{ $notificationLog->faultTicket?->ticket_code ?? '-' }}</span>
                        <span class="ds-badge {{ $notificationLog->wasSent() ? 'ds-badge-success' : 'ds-badge-danger' }}">
                            {{ $notificationLog->status->label() }}
                        </span>
                    </div>
                    <div class="ds-muted ds-tnum">{{ $notificationLog->created_at?->format('Y-m-d H:i:s') }} · {{ $notificationLog->channel->label() }}</div>
                    <div class="ds-body-md ds-muted">{{ $notificationLog->error_message ?? ($notificationLog->response_code !== null ? 'HTTP '.$notificationLog->response_code : ($notificationLog->recipient ?? '-')) }}</div>
                </div>
            @empty
                <div class="ds-card-muted text-center ds-body-md ds-muted">Belum ada notifikasi gangguan untuk lampu ini.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Log Notifikasi -->
        <div class="hidden md:block ds-table-wrap">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Tiket</th>
                        <th>Kanal &amp; Tujuan</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lamp->faultNotificationLogs as $notificationLog)
                        <tr>
                            <td class="ds-label-sm ds-muted ds-tnum whitespace-nowrap">{{ $notificationLog->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="ds-data-md">{{ $notificationLog->faultTicket?->ticket_code ?? '-' }}</td>
                            <td>
                                <div>{{ $notificationLog->channel->label() }}</div>
                                <span class="ds-label-sm ds-muted">{{ $notificationLog->recipient ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="ds-badge {{ $notificationLog->wasSent() ? 'ds-badge-success' : 'ds-badge-danger' }}">
                                    <span class="ds-dot"></span>
                                    {{ $notificationLog->status->label() }}
                                </span>
                            </td>
                            <td class="ds-body-md ds-muted">
                                {{ $notificationLog->error_message ?? ($notificationLog->response_code !== null ? 'HTTP '.$notificationLog->response_code : '-') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center ds-muted py-6">Belum ada notifikasi gangguan untuk lampu ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
