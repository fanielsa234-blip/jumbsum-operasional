@props([
    'user' => null,
])

@php
    $authUser = $user ?? auth()->user();
    $roleUpper = $authUser ? strtoupper($authUser->role) : 'GUEST';

    $menuItems = match ($authUser?->role) {
        'owner' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
            ['label' => 'Pengelolaan Event', 'route' => null, 'active' => false],
            ['label' => 'Pengelolaan Penjualan', 'route' => null, 'active' => false],
            ['label' => 'Pengelolaan Inventory', 'route' => null, 'active' => false],
            ['label' => 'Peminjaman & Pengembalian', 'route' => null, 'active' => false],
            ['label' => 'Pengelolaan Karyawan', 'route' => null, 'active' => false],
            ['label' => 'Informasi Upah', 'route' => null, 'active' => false],
        ],
        'admin' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
            ['label' => 'Pengelolaan Event', 'route' => null, 'active' => false],
            ['label' => 'Pengelolaan Penjualan', 'route' => null, 'active' => false],
            ['label' => 'Pengelolaan Inventory', 'route' => null, 'active' => false],
            ['label' => 'Peminjaman & Pengembalian', 'route' => null, 'active' => false],
            ['label' => 'Pengelolaan Karyawan', 'route' => null, 'active' => false],
            ['label' => 'Informasi Upah', 'route' => null, 'active' => false],
            ['label' => 'Pengelolaan Akun & Hak Akses', 'route' => null, 'active' => false],
        ],
        default => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
            ['label' => 'Event Saya', 'route' => null, 'active' => false],
            ['label' => 'Penjualan', 'route' => null, 'active' => false],
            ['label' => 'Peminjaman & Pengembalian', 'route' => null, 'active' => false],
            ['label' => 'Informasi Upah', 'route' => null, 'active' => false],
        ],
    };
@endphp

<aside id="app-sidebar" class="js-sidebar">
    <div class="js-sidebar-top">
        <div class="js-sidebar-brand-box">
            <button
                type="button"
                id="mobile-menu-close"
                aria-label="Tutup menu navigasi"
                class="js-sidebar-close"
            >
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <a href="{{ route('dashboard') }}">
                <p class="js-sidebar-brand-name">JumbSum</p>
                <p class="js-sidebar-brand-sub">SIM Operasional Bisnis</p>
            </a>
        </div>

        <div class="js-role-box">
            <span class="js-role-label">ROLE:</span>
            <span class="js-role-value">{{ $roleUpper }}</span>
        </div>
    </div>

    <p class="js-nav-section-title">Daftar Menu</p>

    <nav class="js-nav">
        @foreach ($menuItems as $item)
            @if ($item['route'])
                <a
                    href="{{ route($item['route']) }}"
                    class="js-nav-link {{ $item['active'] ? 'is-active' : '' }}"
                >
                    <span>{{ $item['label'] }}</span>
                </a>
            @else
                <span
                    title="Modul akan tersedia pada sprint berikutnya"
                    class="js-nav-link is-disabled"
                >
                    <span>{{ $item['label'] }}</span>
                    <span class="js-nav-soon">Segera</span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="js-sidebar-footer">
        <a
            href="{{ route('profile.edit') }}"
            class="js-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
        >
            <span>Profil Saya</span>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="js-btn js-btn-secondary js-btn-block">
                Keluar
            </button>
        </form>
    </div>
</aside>
