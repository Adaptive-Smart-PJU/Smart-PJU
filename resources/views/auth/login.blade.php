@extends('layouts.app', ['title' => 'Masuk — Smart-PJU'])

@section('content')
<div class="py-2 sm:py-6">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <!-- Left Column: Calm Editorial Intro & System Pillars -->
        <div class="order-2 lg:order-1 lg:col-span-6 flex flex-col gap-6">
            <div>
                <span class="ds-badge ds-badge-warning mb-3">Telkom University · Smart-PJU IoT</span>
                <h1 class="ds-headline-lg">
                    Penerangan jalan adaptif, terukur, dan hemat energi
                </h1>
                <p class="mt-3 ds-body-lg ds-muted">
                    Pantau kondisi lampu jalan secara langsung, atur ambang cahaya histeresis dan dimming PIR adaptif, serta kelola tiket gangguan teknisi dalam satu sistem terpadu.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    onclick="fillDemoCredentials('pengelola@smartpju.id')"
                    class="ds-btn-secondary"
                >
                    Isi Demo Pengelola
                </button>
                <button
                    type="button"
                    onclick="fillDemoCredentials('teknisi@smartpju.id')"
                    class="ds-btn-secondary"
                >
                    Isi Demo Teknisi
                </button>
            </div>

            <div class="flex flex-col gap-3">
                <div class="ds-card-muted flex items-start gap-3.5">
                    <span class="ds-badge ds-badge-info p-2.5 shrink-0">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="10" r="3" />
                            <path d="M12 21.7C17.3 17 20 13 20 10a8 8 0 1 0-16 0c0 3 2.7 6.9 8 11.7z" />
                        </svg>
                    </span>
                    <div>
                        <div class="ds-label-md" style="color: var(--color-on-surface);">Monitoring GIS &amp; Deteksi Gangguan</div>
                        <div class="ds-body-md ds-muted mt-0.5">Pemantauan peta langsung, pembacaan arus listrik, dan pembuatan tiket gangguan otomatis.</div>
                    </div>
                </div>

                <div class="ds-card-muted flex items-start gap-3.5">
                    <span class="ds-badge ds-badge-warning p-2.5 shrink-0">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4" />
                            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2" />
                        </svg>
                    </span>
                    <div>
                        <div class="ds-label-md" style="color: var(--color-on-surface);">Kendali Cahaya &amp; Dimming Adaptif</div>
                        <div class="ds-body-md ds-muted mt-0.5">Otomatisasi nyala/padam berdasarkan sensor cahaya BH1750 serta peredupan PWM saat jalan sepi.</div>
                    </div>
                </div>

                <div class="ds-ink-card flex items-center justify-between gap-4">
                    <div>
                        <div class="ds-label-sm" style="color: rgba(255,255,255,0.72);">Akses Berbasis Peran (RBAC)</div>
                        <div class="ds-body-md mt-1">Pengelola &amp; Teknisi Lapangan terhubung ke Gateway IoT secara langsung.</div>
                    </div>
                    <span class="ds-badge" style="background-color: var(--color-accent-strong); color: var(--color-on-accent);">Aktif</span>
                </div>
            </div>
        </div>

        <!-- Right Column: Login Card -->
        <div class="order-1 lg:order-2 lg:col-span-6">
            <div class="ds-card mx-auto w-full max-w-md flex flex-col gap-5">
                <div class="border-b pb-4" style="border-color: var(--color-border);">
                    <h2 class="ds-headline-md">Masuk ke Smart-PJU</h2>
                    <p class="mt-1 ds-body-md ds-muted">Masukkan email dan kata sandi akun yang terdaftar.</p>
                </div>

                <form method="POST" action="{{ route('login.submit') }}" class="flex flex-col gap-4">
                    @csrf
                    <div>
                        <label for="email" class="ds-label">Alamat email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            placeholder="pengelola@smartpju.id"
                            class="ds-input"
                        >
                    </div>

                    <div>
                        <label for="password" class="ds-label">Kata sandi</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="••••••••"
                            class="ds-input"
                        >
                    </div>

                    <div class="flex items-center justify-between ds-body-md">
                        <label class="inline-flex items-center gap-2 cursor-pointer" style="color: var(--color-on-surface-muted);">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded" style="accent-color: var(--color-accent-strong);">
                            <span>Ingat sesi saya</span>
                        </label>
                        <a href="{{ route('register') }}" class="ds-label-md hover:underline" style="color: var(--color-accent-strong);">
                            Daftar akun baru
                        </a>
                    </div>

                    <button type="submit" id="btn-login" class="ds-btn-primary w-full mt-1">
                        Masuk ke Dashboard
                    </button>
                </form>

                <div class="ds-card-muted flex flex-col gap-1.5 ds-label-sm">
                    <div class="font-semibold" style="color: var(--color-on-surface);">Akun demo bawaan:</div>
                    <div class="ds-tnum ds-muted">Pengelola: <span style="color: var(--color-on-surface);">pengelola@smartpju.id</span> · kata sandi <span style="color: var(--color-on-surface);">password</span></div>
                    <div class="ds-tnum ds-muted">Teknisi: <span style="color: var(--color-on-surface);">teknisi@smartpju.id</span> · kata sandi <span style="color: var(--color-on-surface);">password</span></div>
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
