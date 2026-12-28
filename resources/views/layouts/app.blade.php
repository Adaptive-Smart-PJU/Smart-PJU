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
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-screen bg-white text-[#0B192C] font-sans antialiased selection:bg-[#FBBF24] selection:text-[#0B192C]">
    @auth
        <header class="sticky top-0 z-40 border-b-[1.5px] border-[#0B192C] bg-white">
            <div class="w-full flex items-center justify-between px-3 py-2.5 sm:px-6 sm:py-3 lg:px-10">
                <div class="flex items-center gap-4 sm:gap-6">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 sm:gap-3 group">
                        <div class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center bg-[#0B192C] border-[1.5px] border-[#0B192C] text-[#FBBF24] font-mono font-bold text-xs sm:text-sm tracking-wider">
                            PJU
                        </div>
                        <div>
                            <span class="text-base sm:text-lg font-extrabold tracking-tight text-[#0B192C] group-hover:text-[#C41E22] transition">Smart-PJU</span>
                            <span class="hidden sm:block font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#64748B]">ADAPTIVE STREET LIGHTING IOT</span>
                        </div>
                    </a>
                    <nav class="hidden md:flex items-center gap-1 ml-4">
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 text-xs font-bold tracking-wide transition {{ request()->routeIs('dashboard') ? 'border-b-2 border-[#C41E22] text-[#0B192C]' : 'text-[#475569] hover:text-[#0B192C]' }}">
                            Dashboard Monitoring
                        </a>
                        <a href="{{ route('lamps.index') }}" class="px-3 py-2 text-xs font-bold tracking-wide transition {{ request()->routeIs('lamps.*') ? 'border-b-2 border-[#C41E22] text-[#0B192C]' : 'text-[#475569] hover:text-[#0B192C]' }}">
                            Daftar &amp; Detail Lampu
                        </a>
                        @if (auth()->user()->isPengelola())
                            <a href="{{ route('operational-history.index') }}" class="px-3 py-2 text-xs font-bold tracking-wide transition {{ request()->routeIs('operational-history.*') ? 'border-b-2 border-[#C41E22] text-[#0B192C]' : 'text-[#475569] hover:text-[#0B192C]' }}">
                                Riwayat Operasional
                            </a>
                            <a id="nav-energy-recaps-link" href="{{ route('energy-recaps.index') }}" class="px-3 py-2 text-xs font-bold tracking-wide transition {{ request()->routeIs('energy-recaps.*') ? 'border-b-2 border-[#C41E22] text-[#0B192C]' : 'text-[#475569] hover:text-[#0B192C]' }}">
                                Rekapitulasi Energi
                            </a>
                        @endif
                        @if (auth()->user()->isTeknisi())
                            <a id="nav-fault-notifications-link" href="{{ route('fault-notifications.index') }}" class="px-3 py-2 text-xs font-bold tracking-wide transition {{ request()->routeIs('fault-notifications.*') ? 'border-b-2 border-[#C41E22] text-[#0B192C]' : 'text-[#475569] hover:text-[#0B192C]' }}">
                                Notifikasi Gangguan
                            </a>
                            <a href="{{ route('fault-tickets.index') }}" class="px-3 py-2 text-xs font-bold tracking-wide transition {{ request()->routeIs('fault-tickets.*') ? 'border-b-2 border-[#C41E22] text-[#0B192C]' : 'text-[#475569] hover:text-[#0B192C]' }}">
                                Tiket Gangguan
                            </a>
                        @endif
                    </nav>
                </div>

                <div class="flex items-center gap-2 sm:gap-4">
                    <div class="text-right">
                        <div class="hidden sm:block text-sm font-bold text-[#0B192C]">{{ auth()->user()->name }}</div>
                        <div class="flex items-center justify-end gap-2 sm:mt-0.5">
                            @if (auth()->user()->isPengelola())
                                <span class="inline-flex items-center bg-[#FBBF24] border border-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-[#0B192C]">
                                    {{ auth()->user()->role->label() }}
                                </span>
                            @else
                                <span class="inline-flex items-center bg-[#0B192C] border border-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-white">
                                    {{ auth()->user()->role->label() }}
                                </span>
                            @endif
                            <span class="font-mono text-[11px] text-[#64748B] hidden sm:inline">{{ auth()->user()->email }}</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        id="btn-toggle-theme"
                        onclick="toggleSmartPjuTheme()"
                        aria-pressed="false"
                        title="Ubah tema Light / Dark (#000000)"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-2.5 py-2 sm:px-3 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition cursor-pointer"
                    >
                        <svg data-theme-icon="moon" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z" />
                        </svg>
                        <svg data-theme-icon="sun" class="h-3.5 w-3.5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="4" />
                            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                        </svg>
                        <span data-theme-label class="hidden sm:inline">DARK</span>
                    </button>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" id="btn-logout" class="border-[1.5px] border-[#0B192C] bg-white px-2.5 py-2 sm:px-3.5 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#C41E22] hover:border-[#C41E22] hover:text-white transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    @guest
        <div class="w-full flex items-center justify-between px-4 py-3 sm:px-6 lg:px-10 border-b border-[#E2E8F0] bg-white">
            <a href="{{ route('login') }}" class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center bg-[#0B192C] border border-[#0B192C] text-[#FBBF24] font-mono font-bold text-xs tracking-wider">
                    PJU
                </div>
                <span class="text-sm font-extrabold tracking-tight text-[#0B192C]">Smart-PJU</span>
            </a>

            <button
                type="button"
                id="btn-toggle-theme"
                onclick="toggleSmartPjuTheme()"
                aria-pressed="false"
                title="Ubah tema Light / Dark (#000000)"
                class="inline-flex items-center gap-1.5 whitespace-nowrap border-[1.5px] border-[#0B192C] bg-white px-3 py-1.5 font-mono text-xs font-bold uppercase tracking-wider text-[#0B192C] hover:bg-[#0B192C] hover:text-white transition cursor-pointer"
            >
                <svg data-theme-icon="moon" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z" />
                </svg>
                <svg data-theme-icon="sun" class="h-3.5 w-3.5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                </svg>
                <span data-theme-label>DARK</span>
            </button>
        </div>
    @endguest

    <main class="w-full px-3 py-5 sm:px-6 sm:py-7 lg:px-10 @auth pb-24 md:pb-8 @endauth">
        @if (session('status'))
            <div role="alert" class="mb-6 flex items-center justify-between border-[1.5px] border-[#0B192C] border-l-4 border-l-[#059669] bg-[#F8FAFC] px-4 py-3 text-sm font-medium text-[#0B192C]">
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 border-[1.5px] border-[#0B192C] border-l-4 border-l-[#C41E22] bg-[#FEF2F2] px-4 py-3 text-sm text-[#0B192C]">
                <p class="font-bold text-[#C41E22] mb-1">Terdapat kesalahan pada input:</p>
                <ul class="list-disc pl-5 flex flex-col gap-0.5 text-xs text-[#0B192C]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @auth
        <nav data-mobile-nav aria-label="Navigasi Mobile" class="md:hidden fixed bottom-0 inset-x-0 z-40 border-t-[1.5px] border-[#0B192C] bg-white">
            <div class="grid grid-cols-4">
                <a href="{{ route('dashboard') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 font-mono text-[10px] uppercase tracking-wider transition {{ request()->routeIs('dashboard') ? 'border-t-2 border-[#C41E22] text-[#C41E22] font-bold' : 'text-[#475569] font-semibold' }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="9" />
                        <rect x="14" y="3" width="7" height="5" />
                        <rect x="14" y="12" width="7" height="9" />
                        <rect x="3" y="16" width="7" height="5" />
                    </svg>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('lamps.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 font-mono text-[10px] uppercase tracking-wider transition {{ request()->routeIs('lamps.*') ? 'border-t-2 border-[#C41E22] text-[#C41E22] font-bold' : 'text-[#475569] font-semibold' }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 18h6" />
                        <path d="M10 22h4" />
                        <path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2h6c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z" />
                    </svg>
                    <span>Lampu</span>
                </a>
                @if (auth()->user()->isPengelola())
                    <a href="{{ route('operational-history.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 font-mono text-[10px] uppercase tracking-wider transition {{ request()->routeIs('operational-history.*') ? 'border-t-2 border-[#C41E22] text-[#C41E22] font-bold' : 'text-[#475569] font-semibold' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 7v5l3 3" />
                        </svg>
                        <span>Riwayat</span>
                    </a>
                    <a href="{{ route('energy-recaps.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 font-mono text-[10px] uppercase tracking-wider transition {{ request()->routeIs('energy-recaps.*') ? 'border-t-2 border-[#C41E22] text-[#C41E22] font-bold' : 'text-[#475569] font-semibold' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3v18h18" />
                            <path d="M7 16v-5" />
                            <path d="M12 16V8" />
                            <path d="M17 16v-9" />
                        </svg>
                        <span>Energi</span>
                    </a>
                @endif
                @if (auth()->user()->isTeknisi())
                    <a href="{{ route('fault-notifications.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 font-mono text-[10px] uppercase tracking-wider transition {{ request()->routeIs('fault-notifications.*') ? 'border-t-2 border-[#C41E22] text-[#C41E22] font-bold' : 'text-[#475569] font-semibold' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                        <span>Notifikasi</span>
                    </a>
                    <a href="{{ route('fault-tickets.index') }}" class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-2 font-mono text-[10px] uppercase tracking-wider transition {{ request()->routeIs('fault-tickets.*') ? 'border-t-2 border-[#C41E22] text-[#C41E22] font-bold' : 'text-[#475569] font-semibold' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                            <rect x="9" y="3" width="6" height="4" />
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
                    label.textContent = isDark ? 'LIGHT' : 'DARK';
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
