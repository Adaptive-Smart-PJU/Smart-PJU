<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Smart-PJU — Adaptive Smart Street Lighting' }}</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('smartpju_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (saved === null && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="ds-canvas antialiased">
    <div class="p-2 sm:p-4 lg:p-6 @auth pb-24 md:pb-6 @endauth">
        <div class="ds-shell flex flex-col gap-5">
            @auth
                <header class="flex flex-wrap items-center justify-between gap-3 border-b pb-4" style="border-color: var(--color-border);">
                    <div class="flex items-center gap-3 min-w-0">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 shrink-0">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full" style="background-color: var(--color-accent-strong); color: var(--color-on-accent);">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 18h6" />
                                    <path d="M10 22h4" />
                                    <path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2h6c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z" />
                                </svg>
                            </span>
                            <div>
                                <span class="block text-base font-semibold tracking-tight" style="color: var(--color-on-surface);">Smart-PJU</span>
                                <span class="hidden sm:block ds-label-sm ds-muted">Kendali Penerangan Jalan Adaptif</span>
                            </div>
                        </a>

                        <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-2 ml-3">
                            <a href="{{ route('dashboard') }}" class="ds-nav-pill {{ request()->routeIs('dashboard') ? 'ds-nav-pill-active' : '' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                                Dashboard Monitoring
                            </a>
                            <a href="{{ route('lamps.index') }}" class="ds-nav-pill {{ request()->routeIs('lamps.*') ? 'ds-nav-pill-active' : '' }}" @if (request()->routeIs('lamps.*')) aria-current="page" @endif>
                                Daftar &amp; Detail Lampu
                            </a>
                            @if (auth()->user()->isPengelola())
                                <a href="{{ route('operational-history.index') }}" class="ds-nav-pill {{ request()->routeIs('operational-history.*') ? 'ds-nav-pill-active' : '' }}" @if (request()->routeIs('operational-history.*')) aria-current="page" @endif>
                                    Riwayat Operasional
                                </a>
                                <a id="nav-energy-recaps-link" href="{{ route('energy-recaps.index') }}" class="ds-nav-pill {{ request()->routeIs('energy-recaps.*') ? 'ds-nav-pill-active' : '' }}" @if (request()->routeIs('energy-recaps.*')) aria-current="page" @endif>
                                    Rekapitulasi Energi
                                </a>
                            @endif
                            @if (auth()->user()->isTeknisi())
                                <a id="nav-fault-notifications-link" href="{{ route('fault-notifications.index') }}" class="ds-nav-pill {{ request()->routeIs('fault-notifications.*') ? 'ds-nav-pill-active' : '' }}" @if (request()->routeIs('fault-notifications.*')) aria-current="page" @endif>
                                    Notifikasi Gangguan
                                </a>
                                <a href="{{ route('fault-tickets.index') }}" class="ds-nav-pill {{ request()->routeIs('fault-tickets.*') ? 'ds-nav-pill-active' : '' }}" @if (request()->routeIs('fault-tickets.*')) aria-current="page" @endif>
                                    Tiket Gangguan
                                </a>
                            @endif
                        </nav>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <div class="hidden sm:block text-right">
                            <div class="ds-label-md" style="color: var(--color-on-surface);">{{ auth()->user()->name }}</div>
                            <div class="flex items-center justify-end gap-2 mt-0.5">
                                <span class="ds-badge {{ auth()->user()->isPengelola() ? 'ds-badge-warning' : 'ds-badge-info' }}">
                                    {{ auth()->user()->role->label() }}
                                </span>
                                <span class="ds-label-sm ds-muted">{{ auth()->user()->email }}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            id="btn-toggle-theme"
                            onclick="toggleSmartPjuTheme()"
                            aria-pressed="false"
                            aria-label="Ganti tema terang atau gelap"
                            title="Ganti tema terang / gelap"
                            class="ds-icon-btn"
                        >
                            <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z" />
                            </svg>
                            <svg data-theme-icon="sun" class="h-5 w-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" />
                                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                            </svg>
                            <span data-theme-label class="sr-only">Dark</span>
                        </button>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" id="btn-logout" class="ds-btn-secondary">
                                Keluar
                            </button>
                        </form>
                    </div>
                </header>

                <div class="flex gap-5 items-start">
                    <!-- Left Icon Rail (Desktop lg+) -->
                    <aside aria-label="Menu Cepat" class="hidden lg:flex flex-col gap-2.5 w-12 shrink-0 pt-1">
                        <a href="{{ route('dashboard') }}" title="Dashboard Monitoring" aria-label="Dashboard Monitoring" class="ds-rail-btn {{ request()->routeIs('dashboard') ? 'ds-rail-btn-active' : '' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="9" rx="1.5" />
                                <rect x="14" y="3" width="7" height="5" rx="1.5" />
                                <rect x="14" y="12" width="7" height="9" rx="1.5" />
                                <rect x="3" y="16" width="7" height="5" rx="1.5" />
                            </svg>
                        </a>
                        <a href="{{ route('lamps.index') }}" title="Daftar &amp; Detail Lampu" aria-label="Daftar dan Detail Lampu" class="ds-rail-btn {{ request()->routeIs('lamps.*') ? 'ds-rail-btn-active' : '' }}" @if (request()->routeIs('lamps.*')) aria-current="page" @endif>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 18h6" />
                                <path d="M10 22h4" />
                                <path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2h6c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z" />
                            </svg>
                        </a>
                        @if (auth()->user()->isPengelola())
                            <a href="{{ route('operational-history.index') }}" title="Riwayat Operasional" aria-label="Riwayat Operasional" class="ds-rail-btn {{ request()->routeIs('operational-history.*') ? 'ds-rail-btn-active' : '' }}" @if (request()->routeIs('operational-history.*')) aria-current="page" @endif>
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 7v5l3 3" />
                                </svg>
                            </a>
                            <a href="{{ route('energy-recaps.index') }}" title="Rekapitulasi Energi" aria-label="Rekapitulasi Energi" class="ds-rail-btn {{ request()->routeIs('energy-recaps.*') ? 'ds-rail-btn-active' : '' }}" @if (request()->routeIs('energy-recaps.*')) aria-current="page" @endif>
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3v18h18" />
                                    <path d="M7 16v-5" />
                                    <path d="M12 16V8" />
                                    <path d="M17 16v-9" />
                                </svg>
                            </a>
                        @endif
                        @if (auth()->user()->isTeknisi())
                            <a href="{{ route('fault-notifications.index') }}" title="Notifikasi Gangguan" aria-label="Notifikasi Gangguan" class="ds-rail-btn {{ request()->routeIs('fault-notifications.*') ? 'ds-rail-btn-active' : '' }}" @if (request()->routeIs('fault-notifications.*')) aria-current="page" @endif>
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                </svg>
                            </a>
                            <a href="{{ route('fault-tickets.index') }}" title="Tiket Gangguan" aria-label="Tiket Gangguan" class="ds-rail-btn {{ request()->routeIs('fault-tickets.*') ? 'ds-rail-btn-active' : '' }}" @if (request()->routeIs('fault-tickets.*')) aria-current="page" @endif>
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                                    <rect x="9" y="3" width="6" height="4" rx="1" />
                                    <path d="M9 14l2 2 4-4" />
                                </svg>
                            </a>
                        @endif
                    </aside>

                    <main class="min-w-0 flex-1 flex flex-col gap-5">
                        @if (session('status'))
                            <div role="alert" class="ds-alert-success flex items-center justify-between gap-3">
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div role="alert" class="ds-alert-danger">
                                <p class="font-semibold mb-1">Terdapat kesalahan pada input:</p>
                                <ul class="list-disc pl-5 flex flex-col gap-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @yield('content')
                    </main>
                </div>
            @endauth

            @guest
                <header class="flex items-center justify-between border-b pb-4" style="border-color: var(--color-border);">
                    <a href="{{ route('login') }}" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full" style="background-color: var(--color-accent-strong); color: var(--color-on-accent);">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 18h6" />
                                <path d="M10 22h4" />
                                <path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2h6c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z" />
                            </svg>
                        </span>
                        <div>
                            <span class="block text-base font-semibold tracking-tight" style="color: var(--color-on-surface);">Smart-PJU</span>
                            <span class="hidden sm:block ds-label-sm ds-muted">Kendali Penerangan Jalan Adaptif</span>
                        </div>
                    </a>

                    <button
                        type="button"
                        id="btn-toggle-theme"
                        onclick="toggleSmartPjuTheme()"
                        aria-pressed="false"
                        aria-label="Ganti tema terang atau gelap"
                        class="ds-btn-secondary"
                    >
                        <svg data-theme-icon="moon" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z" />
                        </svg>
                        <svg data-theme-icon="sun" class="h-4 w-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4" />
                            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                        </svg>
                        <span data-theme-label>Mode Gelap</span>
                    </button>
                </header>

                <main class="min-w-0 flex flex-col gap-5">
                    @if (session('status'))
                        <div role="alert" class="ds-alert-success">
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="ds-alert-danger">
                            <p class="font-semibold mb-1">Terdapat kesalahan pada input:</p>
                            <ul class="list-disc pl-5 flex flex-col gap-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>
            @endguest
        </div>
    </div>

    @auth
        <nav data-mobile-nav aria-label="Navigasi Mobile" class="md:hidden fixed bottom-0 inset-x-0 z-40">
            <div class="grid grid-cols-4">
                <a href="{{ route('dashboard') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 ds-label-sm" style="color: {{ request()->routeIs('dashboard') ? 'var(--color-accent-strong)' : 'var(--color-on-surface-muted)' }};" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="9" rx="1.5" />
                        <rect x="14" y="3" width="7" height="5" rx="1.5" />
                        <rect x="14" y="12" width="7" height="9" rx="1.5" />
                        <rect x="3" y="16" width="7" height="5" rx="1.5" />
                    </svg>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('lamps.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 ds-label-sm" style="color: {{ request()->routeIs('lamps.*') ? 'var(--color-accent-strong)' : 'var(--color-on-surface-muted)' }};" @if (request()->routeIs('lamps.*')) aria-current="page" @endif>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 18h6" />
                        <path d="M10 22h4" />
                        <path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2h6c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z" />
                    </svg>
                    <span>Lampu</span>
                </a>
                @if (auth()->user()->isPengelola())
                    <a href="{{ route('operational-history.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 ds-label-sm" style="color: {{ request()->routeIs('operational-history.*') ? 'var(--color-accent-strong)' : 'var(--color-on-surface-muted)' }};" @if (request()->routeIs('operational-history.*')) aria-current="page" @endif>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 7v5l3 3" />
                        </svg>
                        <span>Riwayat</span>
                    </a>
                    <a href="{{ route('energy-recaps.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 ds-label-sm" style="color: {{ request()->routeIs('energy-recaps.*') ? 'var(--color-accent-strong)' : 'var(--color-on-surface-muted)' }};" @if (request()->routeIs('energy-recaps.*')) aria-current="page" @endif>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 3v18h18" />
                            <path d="M7 16v-5" />
                            <path d="M12 16V8" />
                            <path d="M17 16v-9" />
                        </svg>
                        <span>Energi</span>
                    </a>
                @endif
                @if (auth()->user()->isTeknisi())
                    <a href="{{ route('fault-notifications.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 ds-label-sm" style="color: {{ request()->routeIs('fault-notifications.*') ? 'var(--color-accent-strong)' : 'var(--color-on-surface-muted)' }};" @if (request()->routeIs('fault-notifications.*')) aria-current="page" @endif>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                        <span>Notifikasi</span>
                    </a>
                    <a href="{{ route('fault-tickets.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 ds-label-sm" style="color: {{ request()->routeIs('fault-tickets.*') ? 'var(--color-accent-strong)' : 'var(--color-on-surface-muted)' }};" @if (request()->routeIs('fault-tickets.*')) aria-current="page" @endif>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                            <rect x="9" y="3" width="6" height="4" rx="1" />
                            <path d="M9 14l2 2 4-4" />
                        </svg>
                        <span>Tiket</span>
                    </a>
                @endif
            </div>
        </nav>
    @endauth

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        function syncThemeToggleButtons() {
            var isDark = document.documentElement.classList.contains('dark');
            document.querySelectorAll('#btn-toggle-theme').forEach(function (btn) {
                btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                var label = btn.querySelector('[data-theme-label]');
                var moon = btn.querySelector('[data-theme-icon="moon"]');
                var sun = btn.querySelector('[data-theme-icon="sun"]');
                if (label) {
                    label.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
                }
                if (moon && sun) {
                    moon.classList.toggle('hidden', isDark);
                    sun.classList.toggle('hidden', !isDark);
                }
            });
        }

        window.toggleSmartPjuTheme = function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('smartpju_theme', isDark ? 'dark' : 'light');
            } catch (e) {}
            syncThemeToggleButtons();
        };

        document.addEventListener('DOMContentLoaded', syncThemeToggleButtons);
    </script>
    @stack('scripts')
</body>
</html>
