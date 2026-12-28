@extends('layouts.app', ['title' => 'Daftar Data Lampu — Smart-PJU'])

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b-[1.5px] border-[#0B192C] pb-5">
        <div>
            <div class="pju-eyebrow-pill mb-2">
                KAN-35 • MASTER DATA PERANGKAT
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B192C]">Daftar &amp; Detail Data Lampu PJU</h1>
            <p class="mt-1 text-sm text-[#475569]">Informasi kode lampu, lokasi GIS, serta identitas perangkat pengendali terdaftar (KAN-35)</p>
        </div>

        <form method="GET" action="{{ route('lamps.index') }}" class="flex w-full sm:w-auto items-center gap-2">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari kode, lokasi, ID controller..."
                class="flex-1 sm:w-64 border-[1.5px] border-[#CBD5E1] bg-white px-3.5 py-2 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
            >
            <button type="submit" class="bg-[#C41E22] px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    <!-- Mobile Cards: Daftar Lampu -->
    <div class="md:hidden flex flex-col gap-3">
        @forelse ($lamps as $lamp)
            <div class="border-[1.5px] border-[#0B192C] bg-white p-4 flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-mono text-sm font-extrabold text-[#0B192C]">{{ $lamp->lamp_code }}</div>
                        <div class="font-mono text-[11px] text-[#64748B]">{{ $lamp->controller_device_id }}</div>
                    </div>
                    @if (! $lamp->is_active)
                        <span class="inline-flex border border-[#C41E22] bg-[#FEF2F2] px-2 py-0.5 font-mono text-[10px] font-bold text-[#C41E22]">NONAKTIF</span>
                    @elseif ($lamp->power_status === 'ON')
                        <span class="inline-flex border border-[#059669] bg-[#ECFDF5] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]">ON ({{ $lamp->intensity_percent }}%)</span>
                    @else
                        <span class="inline-flex border border-[#CBD5E1] bg-[#F1F5F9] px-2 py-0.5 font-mono text-[10px] font-bold text-[#475569]">OFF (0%)</span>
                    @endif
                    @if ($lamp->connectivity_status === 'OFFLINE')
                        <span class="inline-flex border border-[#C41E22] bg-[#FEF2F2] px-2 py-0.5 font-mono text-[10px] font-bold text-[#C41E22]">OFFLINE</span>
                    @endif
                </div>
                <div>
                    <div class="text-sm font-bold text-[#0B192C]">{{ $lamp->name }}</div>
                    <div class="text-xs text-[#475569]">{{ $lamp->location }}</div>
                </div>
                <div class="grid grid-cols-2 gap-2 border-y border-[#E2E8F0] py-2 text-xs">
                    <div>
                        <span class="font-mono text-[10px] uppercase text-[#64748B] block">Cahaya (BH1750)</span>
                        <span class="font-mono font-bold text-[#0B192C]">{{ $lamp->lux_value }} lx</span>
                    </div>
                    <div>
                        <span class="font-mono text-[10px] uppercase text-[#64748B] block">Daya / Arus</span>
                        <span class="font-mono font-bold text-[#C41E22]">{{ $lamp->power_watt }} W</span>
                        <span class="font-mono text-[11px] text-[#475569]">({{ $lamp->current_ampere }} A)</span>
                    </div>
                </div>
                <a href="{{ route('lamps.show', $lamp) }}" class="inline-flex w-full items-center justify-center gap-1 border-[1.5px] border-[#0B192C] bg-white px-3 py-2 font-mono text-xs font-bold text-[#0B192C]">
                    Lihat Detail &rarr;
                </a>
            </div>
        @empty
            <div class="border-[1.5px] border-[#0B192C] bg-white p-6 text-center text-sm text-[#64748B]">Tidak ada data lampu yang ditemukan.</div>
        @endforelse
    </div>

    <!-- Desktop Table: Daftar Lampu -->
    <div class="hidden md:block overflow-hidden border-[1.5px] border-[#0B192C] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b-[1.5px] border-[#0B192C] bg-[#F8FAFC] font-mono text-[11px] uppercase tracking-wider text-[#475569]">
                    <tr>
                        <th class="px-4 py-3.5">Kode Lampu</th>
                        <th class="px-4 py-3.5">Nama &amp; Lokasi</th>
                        <th class="px-4 py-3.5">ID Perangkat Pengendali</th>
                        <th class="px-4 py-3.5">Koordinat GIS</th>
                        <th class="px-4 py-3.5">Status &amp; Intensitas</th>
                        <th class="px-4 py-3.5">Sensor Terkini</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($lamps as $lamp)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="px-4 py-3.5 font-mono font-bold text-[#0B192C]">{{ $lamp->lamp_code }}</td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-[#0B192C]">{{ $lamp->name }}</div>
                                <div class="text-xs text-[#64748B]">{{ $lamp->location }}</div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs font-semibold text-[#0B192C]">{{ $lamp->controller_device_id }}</td>
                            <td class="px-4 py-3.5 font-mono text-xs text-[#64748B]">
                                {{ number_format($lamp->latitude, 5) }}, {{ number_format($lamp->longitude, 5) }}
                            </td>
                            <td class="px-4 py-3.5">
                                @if (! $lamp->is_active)
                                    <span class="inline-flex border border-[#C41E22] bg-[#FEF2F2] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#C41E22]">NONAKTIF</span>
                                @elseif ($lamp->power_status === 'ON')
                                    <span class="inline-flex border border-[#059669] bg-[#ECFDF5] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#059669]">
                                        ON ({{ $lamp->intensity_percent }}%)
                                    </span>
                                @else
                                    <span class="inline-flex border border-[#CBD5E1] bg-[#F1F5F9] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#475569]">OFF (0%)</span>
                                @endif
                                @if ($lamp->connectivity_status === 'OFFLINE')
                                    <div class="mt-1">
                                        <span class="inline-flex border border-[#C41E22] bg-[#FEF2F2] px-2 py-0.5 font-mono text-[10px] font-bold text-[#C41E22]">OFFLINE</span>
                                    </div>
                                @else
                                    <div class="mt-1">
                                        <span class="inline-flex border border-[#059669] bg-[#ECFDF5] px-2 py-0.5 font-mono text-[10px] font-bold text-[#059669]">ONLINE</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#475569]">
                                <div>Lux (BH1750): <span class="font-mono font-bold text-[#0B192C]">{{ $lamp->lux_value }} lx</span></div>
                                <div>Daya: <span class="font-mono font-bold text-[#C41E22]">{{ $lamp->power_watt }} W</span> ({{ $lamp->current_ampere }} A)</div>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('lamps.show', $lamp) }}" class="inline-flex items-center gap-1 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-xs font-bold text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition">
                                    Lihat Detail &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-[#64748B]">Tidak ada data lampu yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
