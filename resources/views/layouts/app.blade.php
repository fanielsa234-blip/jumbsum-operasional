<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — JumbSum</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/jumbsum.css') }}">
</head>
<body>
@php
    $authUser = auth()->user();
    $roleUpper = $authUser ? strtoupper($authUser->role) : 'GUEST';
@endphp

<div class="js-shell">
    {{-- Backdrop Mobile --}}
    <div id="sidebar-backdrop" class="js-backdrop is-hidden"></div>

    {{-- Sidebar Kiri --}}
    <x-sidebar :user="$authUser" />

    {{-- Area Konten Utama (Kanan) --}}
    <div class="js-main-area">
        <x-topbar :title="trim($__env->yieldContent('page-title', $roleUpper.' - Dashboard'))" :user="$authUser" />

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
