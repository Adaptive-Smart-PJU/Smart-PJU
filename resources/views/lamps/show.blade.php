@extends('layouts.app', ['title' => "Detail Lampu {$lamp->lamp_code} — Smart-PJU"])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b-[1.5px] border-[#0B192C] pb-5">
        <div>
            <a href="{{ route('lamps.index') }}" class="font-mono text-xs font-bold uppercase tracking-wider text-[#C41E22] hover:underline">&larr; Kembali ke Daftar Lampu</a>
            <h1 class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#0B192C]">{{ $lamp->name }} ({{ $lamp->lamp_code }})</h1>
            <p class="text-sm text-[#475569]">{{ $lamp->location }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span id="lamp-detail-connectivity" class="border-[1.5px] px-3 py-1 font-mono text-xs font-bold uppercase tracking-wider {{ $lamp->connectivity_status === 'OFFLINE' ? 'bg-[#FEF2F2] text-[#C41E22] border-[#C41E22]' : 'bg-[#ECFDF5] text-[#059669] border-[#059669]' }}">
                {{ $lamp->connectivity_status }}
            </span>
            <span class="border-[1.5px] px-3 py-1 font-mono text-xs font-bold uppercase tracking-wider {{ $lamp->is_active ? 'bg-[#ECFDF5] text-[#059669] border-[#059669]' : 'bg-[#FEF2F2] text-[#C41E22] border-[#C41E22]' }}">
                {{ $lamp->is_active ? 'PERANGKAT AKTIF' : 'PERANGKAT NONAKTIF' }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#0B192C] bg-white p-6">
            <h2 class="text-base font-extrabold text-[#0B192C] mb-4 border-b border-[#E2E8F0] pb-2">Identitas &amp; Lokasi Perangkat (KAN-35)</h2>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Kode Lampu</dt>
                    <dd class="font-mono font-bold text-[#0B192C] mt-0.5">{{ $lamp->lamp_code }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">ID Perangkat Pengendali</dt>
                    <dd class="font-mono font-bold text-[#C41E22] mt-0.5">{{ $lamp->controller_device_id }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Koordinat Latitude</dt>
                    <dd class="font-mono text-[#0B192C] mt-0.5">{{ $lamp->latitude }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Koordinat Longitude</dt>
                    <dd class="font-mono text-[#0B192C] mt-0.5">{{ $lamp->longitude }}</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Status Nyala &amp; Intensitas</dt>
                    <dd id="lamp-detail-power" class="font-bold text-[#0B192C] mt-0.5">{{ $lamp->power_status }} ({{ $lamp->intensity_percent }}%)</dd>
                </div>
                <div>
                    <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Sensor Cahaya &amp; Listrik</dt>
                    <dd id="lamp-detail-sensors" class="font-mono text-xs text-[#0B192C] mt-0.5">{{ $lamp->lux_value }} Lux (BH1750) | {{ $lamp->voltage_volt }} V | {{ $lamp->current_ampere }} A ({{ $lamp->power_watt }} W)</dd>
                </div>
            </dl>
        </div>

        <div class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#FBBF24] bg-white p-6">
            <h2 class="text-base font-extrabold text-[#0B192C] mb-4 border-b border-[#E2E8F0] pb-2">Profil Parameter Operasi Aktif (KAN-41)</h2>
            @if ($lamp->operationParameter)
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div class="col-span-2">
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Nama Profil</dt>
                        <dd class="font-bold text-[#0B192C] mt-0.5">{{ $lamp->operationParameter->profile_name }}</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Ambang Cahaya (Lux)</dt>
                        <dd class="font-mono text-[#0B192C] mt-0.5">{{ $lamp->operationParameter->lux_threshold }} Lux (Histeresis +{{ $lamp->operationParameter->hysteresis_lux }} Lux)</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Intensitas Redup / Terang</dt>
                        <dd class="font-mono text-[#0B192C] mt-0.5">{{ $lamp->operationParameter->dim_intensity_percent }}% / {{ $lamp->operationParameter->bright_intensity_percent }}%</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Periode Hemat Energi</dt>
                        <dd class="font-mono text-[#0B192C] mt-0.5">{{ $lamp->operationParameter->energy_saving_start_time }} - {{ $lamp->operationParameter->energy_saving_end_time }}</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-[11px] uppercase tracking-wider text-[#64748B]">Tipe Konfigurasi</dt>
                        <dd class="text-[#0B192C] font-semibold mt-0.5">{{ $lamp->operationParameter->is_custom ? 'Profil Kustom' : 'Bawaan Aman (Default)' }}</dd>
                    </div>
                </dl>
            @else
                <p class="text-sm text-[#64748B]">Menggunakan parameter bawaan sistem (Ambang 25 Lux, Redup 30%, Terang 100%).</p>
            @endif
        </div>
    </div>

    <div class="border-[1.5px] border-[#0B192C] bg-white p-4 sm:p-6">
        <h2 class="text-base font-extrabold text-[#0B192C] mb-4">Riwayat Telemetri Sensor Terakhir (KAN-38)</h2>

        <!-- Mobile Cards: Riwayat Telemetri -->
        <div class="md:hidden flex flex-col gap-2.5">
            @forelse ($lamp->sensorReadings as $reading)
                <div class="border border-[#CBD5E1] bg-[#F8FAFC] p-3 flex flex-col gap-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-bold text-[#0B192C]">{{ $reading->gateway_id }}</span>
                        <span class="font-mono font-bold text-[#0B192C]">{{ $reading->power_status }} ({{ $reading->intensity_percent }}%)</span>
                    </div>
                    <div class="font-mono text-[11px] text-[#64748B]">{{ $reading->recorded_at?->format('Y-m-d H:i:s') }}</div>
                    <div class="flex flex-wrap gap-x-3 gap-y-1 font-mono text-[11px] text-[#475569]">
                        <span>{{ $reading->lux_value }} lx</span>
                        <span>{{ $reading->activity_detected ? 'Ada Aktivitas' : 'Sepi' }}</span>
                        <span>{{ $reading->voltage_volt }} V / {{ $reading->current_ampere }} A / {{ $reading->power_watt }} W</span>
                    </div>
                </div>
            @empty
                <div class="border border-[#CBD5E1] p-4 text-center text-xs text-[#64748B]">Belum ada pembacaan sensor.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Riwayat Telemetri -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase text-[#475569]">
                    <tr>
                        <th class="px-3 py-2.5">Waktu</th>
                        <th class="px-3 py-2.5">Gateway</th>
                        <th class="px-3 py-2.5">Cahaya (BH1750)</th>
                        <th class="px-3 py-2.5">Aktivitas</th>
                        <th class="px-3 py-2.5">Tegangan / Arus / Daya</th>
                        <th class="px-3 py-2.5">Status &amp; Intensitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($lamp->sensorReadings as $reading)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-3 py-2.5 font-mono text-xs text-[#64748B]">{{ $reading->recorded_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-3 py-2.5 font-mono text-xs font-bold text-[#0B192C]">{{ $reading->gateway_id }}</td>
                            <td class="px-3 py-2.5 font-mono text-xs text-[#0B192C]">{{ $reading->lux_value }} lx</td>
                            <td class="px-3 py-2.5 text-xs text-[#475569]">{{ $reading->activity_detected ? 'Ada Aktivitas' : 'Tidak Ada' }}</td>
                            <td class="px-3 py-2.5 font-mono text-xs text-[#475569]">{{ $reading->voltage_volt }} V / {{ $reading->current_ampere }} A / {{ $reading->power_watt }} W</td>
                            <td class="px-3 py-2.5 font-mono text-xs font-bold text-[#0B192C]">{{ $reading->power_status }} ({{ $reading->intensity_percent }}%)</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-4 text-center text-[#64748B]">Belum ada pembacaan sensor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (auth()->user()->isPengelola())
        <div class="border-[1.5px] border-[#0B192C] border-l-4 border-l-[#C41E22] bg-white p-6">
            <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                <span class="inline-block bg-[#C41E22] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-white mb-1.5">
                    KAN-48 • Notifikasi Gangguan
                </span>
                <h2 class="text-base font-extrabold text-[#0B192C]">Laporkan Gangguan &amp; Kirim Notifikasi</h2>
                <p class="text-xs text-[#475569]">Gangguan dicatat sebagai tiket dan langsung dikirim ke grup teknisi berisi kode lampu, lokasi, waktu, dan jenis gangguan</p>
            </div>

            <form method="POST" action="{{ route('lamps.fault-tickets.store', $lamp) }}" class="flex flex-col gap-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="fault_type" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Jenis Gangguan <span class="text-[#C41E22]">*</span></label>
                        <select id="fault_type" name="fault_type" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                            @foreach (\App\Enums\FaultType::cases() as $faultType)
                                <option value="{{ $faultType->value }}" @selected(old('fault_type') === $faultType->value)>{{ $faultType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="severity" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Prioritas <span class="text-[#C41E22]">*</span></label>
                        <select id="severity" name="severity" required class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none">
                            @foreach (['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $severity)
                                <option value="{{ $severity }}" @selected(old('severity', 'MEDIUM') === $severity)>{{ $severity }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="detected_at" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Waktu Kejadian</label>
                        <input
                            id="detected_at"
                            type="datetime-local"
                            name="detected_at"
                            value="{{ old('detected_at', now()->format('Y-m-d\TH:i')) }}"
                            class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label for="title" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Indikasi Gangguan <span class="text-[#C41E22]">*</span></label>
                    <input
                        id="title"
                        type="text"
                        name="title"
                        value="{{ old('title') }}"
                        required
                        maxlength="255"
                        placeholder="Contoh: Arus 0.00A terdeteksi saat lampu diperintahkan ON"
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >
                </div>

                <div>
                    <label for="description" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1">Keterangan Tambahan</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="2"
                        placeholder="Contoh: Laporan warga, lampu padam sejak pukul 19.00"
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >{{ old('description') }}</textarea>
                </div>

                <button type="submit" id="btn-submit-fault-ticket" class="mt-1 w-full bg-[#C41E22] px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer">
                    Catat Gangguan &amp; Kirim Notifikasi ke Teknisi
                </button>
            </form>
        </div>
    @endif

    <div class="border-[1.5px] border-[#0B192C] bg-white p-4 sm:p-6">
        <h2 class="text-base font-extrabold text-[#0B192C] mb-4">Log Pengiriman Notifikasi Gangguan (KAN-48)</h2>

        <!-- Mobile Cards: Log Notifikasi -->
        <div class="md:hidden flex flex-col gap-2.5">
            @forelse ($lamp->faultNotificationLogs as $notificationLog)
                <div class="border border-[#CBD5E1] bg-[#F8FAFC] p-3 flex flex-col gap-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono font-bold text-[#0B192C]">{{ $notificationLog->faultTicket?->ticket_code ?? '-' }}</span>
                        <span class="inline-flex border px-2 py-0.5 font-mono text-[10px] font-bold {{ $notificationLog->wasSent() ? 'bg-[#ECFDF5] border-[#059669] text-[#059669]' : 'bg-[#FEF2F2] border-[#C41E22] text-[#C41E22]' }}">
                            {{ $notificationLog->status->label() }}
                        </span>
                    </div>
                    <div class="font-mono text-[11px] text-[#64748B]">{{ $notificationLog->created_at?->format('Y-m-d H:i:s') }} • {{ $notificationLog->channel->label() }}</div>
                    <div class="text-xs text-[#475569]">{{ $notificationLog->error_message ?? ($notificationLog->response_code !== null ? 'HTTP '.$notificationLog->response_code : ($notificationLog->recipient ?? '-')) }}</div>
                </div>
            @empty
                <div class="border border-[#CBD5E1] p-4 text-center text-xs text-[#64748B]">Belum ada notifikasi gangguan untuk lampu ini.</div>
            @endforelse
        </div>

        <!-- Desktop Table: Log Notifikasi -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase text-[#475569]">
                    <tr>
                        <th class="px-3 py-2.5">Waktu</th>
                        <th class="px-3 py-2.5">Tiket</th>
                        <th class="px-3 py-2.5">Kanal &amp; Tujuan</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($lamp->faultNotificationLogs as $notificationLog)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-3 py-2.5 font-mono text-xs text-[#64748B] whitespace-nowrap">{{ $notificationLog->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-3 py-2.5 font-mono text-xs font-bold text-[#0B192C]">{{ $notificationLog->faultTicket?->ticket_code ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-xs text-[#0B192C]">
                                {{ $notificationLog->channel->label() }}
                                <span class="block font-mono text-[#64748B]">{{ $notificationLog->recipient ?? '-' }}</span>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="inline-flex border px-2 py-0.5 font-mono text-[11px] font-bold {{ $notificationLog->wasSent() ? 'bg-[#ECFDF5] border-[#059669] text-[#059669]' : 'bg-[#FEF2F2] border-[#C41E22] text-[#C41E22]' }}">
                                    {{ $notificationLog->status->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-xs text-[#475569]">{{ $notificationLog->error_message ?? ($notificationLog->response_code !== null ? 'HTTP '.$notificationLog->response_code : '-') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 text-center text-[#64748B]">Belum ada notifikasi gangguan untuk lampu ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const lampApiUrl = {{ Js::from(route('api.lamps.show', $lamp)) }};
        const targetDeviceId = {{ Js::from($lamp->controller_device_id) }};
        let detailWs = null;
        let pendingTimer = null;

        async function refreshLampDetail() {
            try {
                const res = await fetch(lampApiUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const json = await res.json();
                const d = json.data;
                if (!d) return;

                const connEl = document.getElementById('lamp-detail-connectivity');
                if (connEl) {
                    const offline = d.connectivity_status === 'OFFLINE';
                    connEl.className = 'border-[1.5px] px-3 py-1 font-mono text-xs font-bold uppercase tracking-wider ' +
                        (offline ? 'bg-[#FEF2F2] text-[#C41E22] border-[#C41E22]' : 'bg-[#ECFDF5] text-[#059669] border-[#059669]');
                    connEl.textContent = d.connectivity_status;
                }

                const pwrEl = document.getElementById('lamp-detail-power');
                if (pwrEl) {
                    pwrEl.textContent = `${d.power_status} (${d.intensity_percent}%)`;
                }

                const senEl = document.getElementById('lamp-detail-sensors');
                if (senEl) {
                    senEl.textContent = `${d.lux_value} Lux (BH1750) | ${d.voltage_volt} V | ${d.current_ampere} A (${d.power_watt} W)`;
                }
            } catch (_) {}
        }

        function scheduleDetailRefresh() {
            if (pendingTimer) return;
            pendingTimer = setTimeout(() => {
                pendingTimer = null;
                refreshLampDetail();
            }, 200);
        }

        function connectDetailWs() {
            const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            try {
                detailWs = new WebSocket(`${protocol}//${window.location.host}/ws?role=dashboard`);
            } catch (_) {
                setTimeout(connectDetailWs, 5000);
                return;
            }
            detailWs.addEventListener('message', (ev) => {
                try {
                    const msg = JSON.parse(ev.data);
                    if (msg.type === 'monitoring_update' && (!msg.device_id || msg.device_id === targetDeviceId)) {
                        scheduleDetailRefresh();
                    }
                } catch (_) {}
            });
            detailWs.addEventListener('close', () => setTimeout(connectDetailWs, 3000));
        }

        document.addEventListener('DOMContentLoaded', () => {
            connectDetailWs();
            setInterval(() => {
                if (!document.hidden && (!detailWs || detailWs.readyState !== WebSocket.OPEN)) {
                    refreshLampDetail();
                }
            }, 5000);
        });
    })();
</script>
@endpush
