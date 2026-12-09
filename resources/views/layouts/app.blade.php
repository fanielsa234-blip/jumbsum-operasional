<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — JumbSum</title>
    <link rel="stylesheet" href="{{ asset('css/jumbsum.css') }}">
</head>
<body>
@php
    $authUser = auth()->user();
    $roleUpper = $authUser ? strtoupper($authUser->role) : 'GUEST';
    $roleDescriptions = [
        'owner' => 'Owner Bisnis',
        'admin' => 'Admin Operasional',
        'karyawan' => 'Karyawan Operasional',
    ];
    $initials = 'JS';
    if ($authUser && trim($authUser->name) !== '') {
        $parts = preg_split('/\s+/', trim($authUser->name)) ?: [];
        $initials = strtoupper(collect($parts)->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode(''));
    }
@endphp

<div class="js-shell">
    {{-- Mobile Top Bar --}}
    <header class="js-mobile-bar">
        <div class="js-brand-mini">
            <span class="js-brand-mark">JS</span>
            <div>
                <p class="js-brand-title">JumbSum</p>
                <p class="js-brand-subtitle">SIM Operasional Bisnis</p>
            </div>
        </div>
        <button
            type="button"
            id="mobile-menu-button"
            aria-label="Buka menu navigasi"
            class="js-btn js-btn-secondary js-btn-sm"
        >
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </header>

    {{-- Backdrop Mobile --}}
    <div id="sidebar-backdrop" class="js-backdrop is-hidden"></div>

    {{-- Sidebar Kiri --}}
    <x-sidebar :user="$authUser" />

    {{-- Area Konten Utama (Kanan) --}}
    <div class="js-main-area">
        <header class="js-topbar">
            <h1 class="js-topbar-title">
                @yield('page-title', $roleUpper.' - Dashboard')
            </h1>

            @if ($authUser)
                <a href="{{ route('profile.edit') }}" class="js-user-chip" title="Buka halaman profil">
                    <div class="js-user-meta">
                        <p class="js-user-name">{{ $authUser->name }}</p>
                        <p class="js-user-role">{{ $roleDescriptions[$authUser->role] ?? ucfirst($authUser->role) }}</p>
                    </div>
                    <span class="js-avatar">{{ $initials }}</span>
                </a>
            @endif
        </header>

        <main class="js-content">
            @if (session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif

            @if (session('error'))
                <x-alert type="danger">{{ session('error') }}</x-alert>
            @endif

            @if ($errors->any())
                <x-alert type="danger">
                    <p class="js-alert-title">Terjadi kesalahan:</p>
                    <ul class="js-alert-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<x-confirm-modal />

<script>
    (function () {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const openBtn = document.getElementById('mobile-menu-button');
        const closeBtn = document.getElementById('mobile-menu-close');

        function openSidebar() {
            if (!sidebar || !backdrop) return;
            sidebar.classList.add('is-open');
            backdrop.classList.remove('is-hidden');
        }

        function closeSidebar() {
            if (!sidebar || !backdrop) return;
            sidebar.classList.remove('is-open');
            backdrop.classList.add('is-hidden');
        }

        if (openBtn) openBtn.addEventListener('click', openSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (backdrop) backdrop.addEventListener('click', closeSidebar);

        const modal = document.getElementById('confirm-delete-modal');
        if (modal) {
            const modalForm = modal.querySelector('[data-modal-form]');
            const modalMessage = modal.querySelector('[data-modal-message]');

            document.querySelectorAll('[data-confirm-delete]').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    const action = trigger.getAttribute('data-action');
                    const message = trigger.getAttribute('data-message');
                    if (modalForm && action) {
                        modalForm.setAttribute('action', action);
                    }
                    if (modalMessage && message) {
                        modalMessage.textContent = message;
                    }
                    modal.classList.add('is-open');
                });
            });

            modal.querySelectorAll('[data-modal-close]').forEach(function (closeTrigger) {
                closeTrigger.addEventListener('click', function () {
                    modal.classList.remove('is-open');
                });
            });
        }
    })();
</script>
</body>
</html>
