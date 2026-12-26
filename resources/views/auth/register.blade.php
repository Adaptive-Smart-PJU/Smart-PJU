@extends('layouts.app', ['title' => 'Registrasi Akun — Smart-PJU'])

@section('content')
<div class="py-2 sm:py-6">
    <div class="mx-auto max-w-lg flex flex-col gap-6">
        <div class="text-center">
            <span class="ds-badge ds-badge-warning mb-3">Registrasi Pengguna · Smart-PJU</span>
            <h1 class="ds-headline-lg">Buat akun Smart-PJU</h1>
            <p class="mt-2 ds-body-md ds-muted">Pilih peran Pengelola atau Teknisi sesuai kewenangan operasional Anda.</p>
        </div>

        <div class="ds-card flex flex-col gap-5">
            <form method="POST" action="{{ route('register.submit') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <div>
                    <label for="name" class="ds-label">Nama lengkap</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        placeholder="Nama lengkap Anda"
                        class="ds-input {{ $errors->has('name') ? 'ds-input-error' : '' }}"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    @error('name')
                        <p id="name-error" class="mt-1.5 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="ds-label">Alamat email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="nama@smartpju.id"
                        class="ds-input {{ $errors->has('email') ? 'ds-input-error' : '' }}"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="ds-label">Peran (Role)</label>
                    <select
                        id="role"
                        name="role"
                        required
                        class="ds-select {{ $errors->has('role') ? 'ds-input-error' : '' }}"
                        @error('role') aria-invalid="true" aria-describedby="role-error" @enderror
                    >
                        <option value="pengelola" {{ old('role', 'pengelola') === 'pengelola' ? 'selected' : '' }}>Pengelola (Admin / Operator Lampu)</option>
                        <option value="teknisi" {{ old('role') === 'teknisi' ? 'selected' : '' }}>Teknisi Lapangan</option>
                    </select>
                    @error('role')
                        <p id="role-error" class="mt-1.5 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="ds-label">Kata sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        placeholder="Minimal 8 karakter"
                        class="ds-input {{ $errors->has('password') ? 'ds-input-error' : '' }}"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p id="password-error" class="mt-1.5 ds-label-sm" style="color: var(--color-danger);">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="ds-label">Konfirmasi kata sandi</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        placeholder="Ulangi kata sandi"
                        class="ds-input"
                    >
                </div>

                <button type="submit" id="btn-register" class="ds-btn-primary w-full mt-1">
                    Daftar &amp; Masuk
                </button>
            </form>

            <p class="border-t pt-4 text-center ds-body-md ds-muted" style="border-color: var(--color-border);">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="ds-label-md hover:underline" style="color: var(--color-accent-strong);">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
@endsection
