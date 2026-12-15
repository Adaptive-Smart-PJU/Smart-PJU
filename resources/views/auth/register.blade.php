@extends('layouts.app', ['title' => 'Registrasi Akun — Smart-PJU'])

@section('content')
<div class="py-4 sm:py-6">
    <div class="mx-auto max-w-3xl text-center mb-6 sm:mb-8">
        <div class="pju-eyebrow-pill">
            REGISTRASI PENGGUNA · SMART-PJU
        </div>
        <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-[#0B192C] sm:text-4xl leading-tight">
            Buat akun akses sistem penerangan jalan pintar
        </h1>
        <p class="mt-2 text-xs sm:text-sm text-[#64748B]">
            Pilih peran Pengelola atau Teknisi sesuai kewenangan operasional Anda
        </p>
    </div>

    <div class="mx-auto max-w-2xl relative border-[1.5px] border-[#0B192C] bg-[#F8FAFC] p-4 sm:p-10 overflow-hidden pju-dot-grid">
        <!-- Bauhaus Decorative Geometry -->
        <div class="hidden sm:block pointer-events-none select-none" aria-hidden="true">
            <div class="absolute -right-8 -top-8 h-40 w-40 rounded-full bg-[#FBBF24] overflow-hidden">
                <div class="h-full w-1/2 pju-dot-grid-light"></div>
            </div>
            <div class="absolute -bottom-8 -left-6 h-32 w-32 -rotate-12 bg-[#C41E22] overflow-hidden">
                <div class="ml-auto h-full w-1/2 pju-dot-grid-light"></div>
            </div>
            <div class="pju-stamp absolute bottom-3 right-3 z-20">
                SMART-PJU · RBAC
            </div>
        </div>

        <div class="relative z-10 mx-auto w-full max-w-md border-[1.5px] border-[#0B192C] bg-white p-5 sm:p-7">
            <div class="mb-5 border-b border-[#E2E8F0] pb-4">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em] text-[#64748B]">PENDAFTARAN AKUN BARU</span>
                    <span class="bg-[#0B192C] px-2 py-0.5 font-mono text-[10px] font-bold text-[#FBBF24]">RBAC</span>
                </div>
                <h2 class="text-xl font-extrabold text-[#0B192C]">Registrasi Pengguna</h2>
                <p class="mt-1 text-xs text-[#64748B]">Lengkapi data akun Pengelola atau Teknisi Smart-PJU</p>
            </div>

            <form method="POST" action="{{ route('register.submit') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <div>
                    <label for="name" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Nama Lengkap</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        placeholder="Nama Lengkap Anda"
                        class="w-full border-[1.5px] {{ $errors->has('name') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3.5 py-2.5 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >
                    @error('name')
                        <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="nama@smartpju.id"
                        class="w-full border-[1.5px] {{ $errors->has('email') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3.5 py-2.5 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Peran (Role)</label>
                    <select
                        id="role"
                        name="role"
                        required
                        class="w-full border-[1.5px] {{ $errors->has('role') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3.5 py-2.5 text-sm text-[#0B192C] focus:border-[#0B192C] focus:outline-none"
                    >
                        <option value="pengelola" {{ old('role', 'pengelola') === 'pengelola' ? 'selected' : '' }}>Pengelola (Admin / Operator Lampu)</option>
                        <option value="teknisi" {{ old('role') === 'teknisi' ? 'selected' : '' }}>Teknisi Lapangan</option>
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Kata Sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        placeholder="Minimal 8 karakter"
                        class="w-full border-[1.5px] {{ $errors->has('password') ? 'border-[#C41E22]' : 'border-[#CBD5E1]' }} bg-white px-3.5 py-2.5 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >
                    @error('password')
                        <p class="mt-1 text-xs font-medium text-[#C41E22]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block font-mono text-[11px] font-bold uppercase tracking-wider text-[#0B192C] mb-1.5">Konfirmasi Kata Sandi</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        placeholder="Ulangi kata sandi"
                        class="w-full border-[1.5px] border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0B192C] placeholder-[#94A3B8] focus:border-[#0B192C] focus:outline-none"
                    >
                </div>

                <button
                    type="submit"
                    id="btn-register"
                    class="mt-1 w-full bg-[#C41E22] px-4 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-[#A3161A] transition cursor-pointer"
                >
                    Daftar &amp; Masuk
                </button>
            </form>

            <p class="mt-5 border-t border-[#E2E8F0] pt-4 text-center text-xs text-[#475569]">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="font-bold text-[#C41E22] hover:underline">Masuk di sini &rarr;</a>
            </p>
        </div>
    </div>
</div>
@endsection
