@extends('layouts.app', ['title' => 'Login — Smart-PJU'])

@section('content')
<div class="py-4 sm:py-6">
    <!-- Top Centered Hero Header (Reference Composition) -->
    <div class="mx-auto max-w-4xl text-center">
        <div class="pju-eyebrow-pill">
            UNIT SISTEM SMART-PJU · TELKOM UNIVERSITY
        </div>
        <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-[#0B192C] sm:text-5xl leading-[1.12]">
            Solusi penerangan jalan adaptif, real-time, dan hemat energi
        </h1>
    </div>

    <!-- Asymmetric 2-Column Editorial Grid -->
    <div class="mt-6 sm:mt-10 grid grid-cols-1 items-start gap-6 sm:gap-8 lg:grid-cols-12">
        <!-- Left Column: Intro, Actions, 3 Pillar Cards (below form on mobile) -->
        <div class="order-2 lg:order-1 lg:col-span-5 flex flex-col gap-6">
            <p class="text-sm sm:text-base leading-relaxed text-[#475569]">
                Didukung sensor cahaya histeresis, deteksi aktivitas PIR adaptif, serta pemantauan Gateway IoT terpusat, Smart-PJU menghadirkan efisiensi energi dan deteksi gangguan otomatis untuk infrastruktur kampus.
            </p>

            <div class="flex flex-wrap items-center gap-4">
                <button
                    type="button"
                    onclick="document.getElementById('email').focus()"
                    class="bg-[#C41E22] px-5 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                >
                    Masuk Sistem
                </button>
                <button
                    type="button"
                    onclick="fillDemoCredentials('pengelola@smartpju.id')"
                    class="font-mono text-xs font-semibold text-[#0B192C] underline decoration-[#C41E22] decoration-2 underline-offset-4 hover:text-[#C41E22] transition cursor-pointer"
                >
                    Demo Pengelola
                </button>
                <button
                    type="button"
                    onclick="fillDemoCredentials('teknisi@smartpju.id')"
                    class="font-mono text-xs font-semibold text-[#475569] underline decoration-[#0B192C] decoration-1 underline-offset-4 hover:text-[#0B192C] transition cursor-pointer"
                >
                    Demo Teknisi
                </button>
            </div>

            <div>
                <div class="mb-3 font-mono text-[11px] font-bold uppercase tracking-[0.12em] text-[#64748B]">
                    PILAR SISTEM SMART-PJU (03)
                </div>

                <div class="flex flex-col gap-3">
                    <!-- Pillar 01: Crimson Accent -->
                    <div class="group flex items-center justify-between border-[1.5px] border-[#0B192C] bg-white p-3.5 transition hover:bg-[#F8FAFC]">
                        <div class="flex items-center gap-3.5">
                            <span class="h-9 w-1.5 shrink-0 bg-[#C41E22]"></span>
                            <div>
                                <div class="text-sm font-bold text-[#0B192C]">Monitoring GIS &amp; Deteksi Gangguan</div>
                                <div class="text-xs text-[#64748B]">Pemantauan Peta Real-Time, Arus 0A &amp; Tiket Teknisi</div>
                            </div>
                        </div>
                        <span class="font-mono text-base font-bold text-[#C41E22]">&rarr;</span>
                    </div>

                    <!-- Pillar 02: Amber Accent -->
                    <div class="group flex items-center justify-between border border-[#CBD5E1] bg-white p-3.5 transition hover:border-[#0B192C]">
                        <div class="flex items-center gap-3.5">
                            <span class="h-9 w-1.5 shrink-0 bg-[#FBBF24]"></span>
                            <div>
                                <div class="text-sm font-bold text-[#0B192C]">Kendali Cahaya &amp; Dimming Adaptif</div>
                                <div class="text-xs text-[#64748B]">Histeresis Lux Otomatis &amp; PWM Hemat Energi PIR</div>
                            </div>
                        </div>
                        <span class="font-mono text-base font-bold text-[#0B192C]">&rarr;</span>
                    </div>

                    <!-- Pillar 03: Navy Accent -->
                    <div class="group flex items-center justify-between border border-[#CBD5E1] bg-white p-3.5 transition hover:border-[#0B192C]">
                        <div class="flex items-center gap-3.5">
                            <span class="h-9 w-1.5 shrink-0 bg-[#0B192C]"></span>
                            <div>
                                <div class="text-sm font-bold text-[#0B192C]">Manajemen Perangkat &amp; Parameter</div>
                                <div class="text-xs text-[#64748B]">Master Data PJU, Profil Operasi &amp; Sinkronisasi Gateway</div>
                            </div>
                        </div>
                        <span class="font-mono text-base font-bold text-[#0B192C]">&rarr;</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Framed Technical Canvas with Bauhaus Geometry + Login Card (first on mobile) -->
        <div class="order-1 lg:order-2 lg:col-span-7 relative border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-4 sm:p-10 overflow-hidden pju-dot-grid">
            <!-- Bauhaus Decorative Geometry (Pointer-Events-None) -->
            <div class="hidden sm:block pointer-events-none select-none" aria-hidden="true">
                <!-- Top-Right Amber Circle with Halftone Dot Overlay -->
                <div class="absolute -right-8 -top-8 h-48 w-48 rounded-full bg-[#FBBF24] overflow-hidden">
                    <div class="h-full w-1/2 pju-dot-grid-light"></div>
                </div>

                <!-- Bottom-Left Tilted Crimson Block with Halftone Dot Overlay -->
                <div class="absolute -bottom-8 -left-6 h-36 w-36 -rotate-12 bg-[#C41E22] overflow-hidden">
                    <div class="ml-auto h-full w-1/2 pju-dot-grid-light"></div>
                </div>

                <!-- Top-Left Tilted Stamp Badge + Curved Arrow -->
                <div class="hidden sm:block absolute left-5 top-5 -rotate-3 border-[1.5px] border-[#0B192C] bg-white px-2.5 py-1 font-mono text-[10px] font-bold uppercase tracking-wider text-[#0B192C]">
                    STANDAR IOT · ADAPTIF
                    <svg class="mt-1 h-4 w-8 text-[#0B192C]" viewBox="0 0 36 16" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M2 2 C 12 10, 22 10, 32 12" />
                        <path d="M27 8 L33 12 L27 15" />
                    </svg>
                </div>

                <!-- Bottom-Right Navy Corner Stamp -->
                <div class="pju-stamp absolute bottom-3 right-3 z-20">
                    SMART-PJU · IOT 2026
                </div>
            </div>

            <!-- Centered Login Card inside Technical Canvas -->
            <div class="relative z-10 mx-auto my-2 w-full max-w-md border-[1.5px] border-[#0B192C] bg-white p-6 sm:p-7">
                <div class="mb-5 border-b border-[#E2E8F0] pb-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em] text-[#64748B]">OTENTIKASI PENGGUNA</span>
                        <span class="bg-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold text-[#FBBF24]">RBAC</span>
                    </div>
                    <h2 class="text-xl font-extrabold text-[#0B192C]">Masuk ke Smart-PJU</h2>
                    <p class="mt-1 text-xs text-[#64748B]">Masukkan kredensial Pengelola atau Teknisi yang terdaftar</p>
                </div>

                <form method="POST" action="{{ route('login.submit') }}" class="flex flex-col gap-4">
                    @csrf
                    <div>
                        <label for="email" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Alamat Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            placeholder="pengelola@smartpju.id"
                            class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="password" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Kata Sandi</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="••••••••"
                            class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center justify-between text-xs text-[#475569]">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="border-[#0B192C] text-[#C41E22] focus:ring-0">
                            <span>Ingat sesi saya</span>
                        </label>
                        <a href="{{ route('register') }}" class="font-bold text-[#C41E22] hover:underline">Daftar akun baru &rarr;</a>
                    </div>

                    <button
                        type="submit"
                        id="btn-login"
                        class="mt-1 w-full bg-[#C41E22] px-4 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                    >
                        Masuk ke Dashboard
                    </button>
                </form>

                <div class="mt-5 border-t border-[#E2E8F0] pt-4 text-xs text-[#475569]">
                    <div class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Akun Demo Bawaan (Seeder):</div>
                    <div class="flex flex-col gap-1 font-mono text-[11px]">
                        <div>• Pengelola: <span class="font-bold text-[#0B192C]">pengelola@smartpju.id</span> / <span class="text-[#C41E22] font-bold">password</span></div>
                        <div>• Teknisi: <span class="font-bold text-[#0B192C]">teknisi@smartpju.id</span> / <span class="text-[#C41E22] font-bold">password</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function fillDemoCredentials(email) {
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        if (emailInput && passwordInput) {
            emailInput.value = email;
            passwordInput.value = 'password';
            emailInput.focus();
        }
    }
</script>
@endpush
@endsection
