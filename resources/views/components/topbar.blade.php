@props([
    'title' => 'Dashboard',
    'user' => null,
])

@php
    $authUser = $user ?? auth()->user();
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

<header class="js-topbar">
    <div class="js-topbar-left">
        <button
            type="button"
            id="mobile-menu-button"
            aria-label="Buka menu navigasi"
            class="js-menu-toggle"
        >
            <span class="material-symbols-outlined js-icon-22">menu</span>
        </button>

        <span class="js-topbar-title">{{ $title }}</span>
    </div>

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
