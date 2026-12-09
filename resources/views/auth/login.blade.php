<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — JumbSum Operasional</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/jumbsum.css') }}">
</head>
<body class="js-login-page">
    <div class="js-login-card js-stack">
        <div class="js-login-brand">
            <span class="js-login-brand-box">
                <span class="material-symbols-outlined js-icon-24">bakery_dining</span>
            </span>
            <div>
                <h1 class="js-brand-name">JumbSum</h1>
                <p class="js-brand-sub">OPS MANAGEMENT</p>
            </div>
            <p class="js-field-help">Sistem Informasi Manajemen Operasional JumbSum</p>
        </div>

        <hr class="js-divider">

        <div class="js-text-center">
            <h2 class="js-section-title">Selamat Datang</h2>
            <p class="js-section-subtitle">Silakan masukkan kredensial akun Owner, Admin, atau Karyawan</p>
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
                icon="person"
                placeholder="Masukkan username atau alamat email"
                autocomplete="username"
                autofocus
                required
            />

            <x-input
                name="password"
                type="password"
                label="Password"
                icon="lock"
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

            <x-button type="submit" variant="primary" icon="login" block>Login</x-button>
        </form>

        <div class="js-text-center js-field-help js-login-footer">
            Setelah login berhasil, pengguna diarahkan ke dashboard sesuai role masing-masing (Owner / Admin / Karyawan).
        </div>
    </div>
</body>
</html>
