<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — JumbSum Operasional</title>
    <link rel="stylesheet" href="{{ asset('css/jumbsum.css') }}">
</head>
<body class="js-login-page">
    <div class="js-login-card js-stack">
        <div class="js-text-center">
            <span class="js-brand-mark">JS</span>
            <h1 class="js-sidebar-brand-name js-mt-2 js-mb-0">JumbSum</h1>
            <p class="js-brand-subtitle js-mt-1">Sistem Informasi Manajemen Operasional JumbSum</p>
        </div>

        <hr class="js-divider">

        <div class="js-text-center">
            <h2 class="js-page-header-title">Selamat Datang</h2>
            <p class="js-page-header-subtitle">Silakan masukkan kredensial akun Owner, Admin, atau Karyawan</p>
        </div>

        @if (session('success'))
            <x-alert type="success">{{ session('success') }}</x-alert>
        @endif

        @if ($errors->any())
            <x-alert type="danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </x-alert>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="js-stack">
            @csrf

            <x-input
                name="login"
                label="Username / Email"
                placeholder="Masukkan username atau alamat email"
                autocomplete="username"
                autofocus
                required
            />

            <x-input
                name="password"
                type="password"
                label="Password"
                placeholder="•••••••••••"
                autocomplete="current-password"
                required
            />

            <div class="js-row-between js-field-help">
                <label class="js-checkbox-label">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat saya</span>
                </label>
                <span>Auto-logout 30 menit</span>
            </div>

            <x-button type="submit" variant="primary" block>Login</x-button>
        </form>

        <div class="js-text-center js-field-help js-login-footer">
            Setelah login berhasil, pengguna diarahkan ke dashboard sesuai role masing-masing (Owner / Admin / Karyawan).
        </div>
    </div>
</body>
</html>
