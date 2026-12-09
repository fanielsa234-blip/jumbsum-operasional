@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page-title', strtoupper($user->role).' - Profil Saya')

@section('content')
    <x-page-header
        eyebrow="Pengaturan Akun"
        eyebrow-icon="account_circle"
        title="Profil Pengguna"
        subtitle="Kelola informasi akun dan keamanan kata sandi Anda pada sistem JumbSum."
    >
        <x-slot:actions>
            <x-badge variant="primary" icon="shield_person">Role: {{ ucfirst($user->role) }}</x-badge>
            <x-badge :variant="$user->is_active ? 'success' : 'danger'" :icon="$user->is_active ? 'check_circle' : 'cancel'">
                {{ $user->is_active ? 'Akun Aktif' : 'Nonaktif' }}
            </x-badge>
            <x-button variant="secondary" icon="arrow_back" :href="route('dashboard')">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="js-grid js-grid-2">
        {{-- Informasi Akun --}}
        <x-section-card
            title="Informasi Akun"
            subtitle="Perbarui nama tampilan, username, dan alamat email login."
            icon="person"
        >
            <form method="POST" action="{{ route('profile.update') }}" class="js-stack">
                @csrf
                @method('PUT')

                <x-input
                    name="name"
                    label="Nama Lengkap"
                    icon="badge"
                    :value="$user->name"
                    placeholder="Masukkan nama lengkap"
                    required
                />

                <x-input
                    name="username"
                    label="Username"
                    icon="alternate_email"
                    :value="$user->username"
                    placeholder="Contoh: karyawan1"
                    help="Hanya huruf kecil dan angka tanpa spasi (opsional)."
                />

                <x-input
                    name="email"
                    type="email"
                    label="Alamat Email"
                    icon="mail"
                    :value="$user->email"
                    placeholder="Contoh: nama@jumbsum.com"
                    required
                />

                <div class="js-form-actions">
                    <x-button variant="secondary" :href="route('dashboard')">Batal</x-button>
                    <x-button type="submit" variant="primary" icon="save">Simpan</x-button>
                </div>
            </form>
        </x-section-card>

        {{-- Ubah Kata Sandi --}}
        <x-section-card
            title="Keamanan Kata Sandi"
            subtitle="Gunakan kombinasi minimal 8 karakter (huruf, angka, dan karakter khusus)."
            icon="lock"
            icon-variant="secondary"
        >
            <form method="POST" action="{{ route('profile.password') }}" class="js-stack">
                @csrf
                @method('PUT')

                <x-input
                    name="current_password"
                    type="password"
                    label="Kata Sandi Saat Ini"
                    icon="key"
                    placeholder="Masukkan kata sandi saat ini"
                    autocomplete="current-password"
                    required
                />

                <x-input
                    name="password"
                    type="password"
                    label="Kata Sandi Baru"
                    icon="lock_reset"
                    placeholder="Minimal 8 karakter (huruf, angka, simbol)"
                    autocomplete="new-password"
                    required
                />

                <x-input
                    name="password_confirmation"
                    type="password"
                    label="Konfirmasi Kata Sandi Baru"
                    icon="verified_user"
                    placeholder="Ulangi kata sandi baru"
                    autocomplete="new-password"
                    required
                />

                <div class="js-form-actions">
                    <span class="js-field-help">Sesi otomatis berakhir setelah 30 menit tidak aktif.</span>
                    <x-button type="submit" variant="primary" icon="save">Simpan</x-button>
                </div>
            </form>
        </x-section-card>
    </div>

    {{-- Informasi Data Karyawan Terhubung --}}
    @if ($user->isKaryawan() || $employee)
        <x-section-card
            title="Data Kepegawaian Terhubung"
            subtitle="Informasi profil operasional yang dikelola oleh Owner/Admin."
            icon="work"
            icon-variant="neutral"
        >
            <x-slot:headerRight>
                @if ($employee)
                    <x-badge :variant="$employee->status === 'aktif' ? 'success' : 'warning'">
                        Status Karyawan: {{ ucfirst($employee->status) }}
                    </x-badge>
                @endif
            </x-slot:headerRight>

            @if ($employee)
                <div class="js-grid js-grid-3">
                    <div class="js-subcard">
                        <p class="js-stat-label">Nama Karyawan</p>
                        <p class="js-font-bold js-mt-1 js-mb-0">{{ $employee->name }}</p>
                    </div>
                    <div class="js-subcard">
                        <p class="js-stat-label">Nomor Telepon</p>
                        <p class="js-font-bold js-mt-1 js-mb-0">{{ $employee->phone }}</p>
                    </div>
                    <div class="js-subcard">
                        <p class="js-stat-label">Alamat</p>
                        <p class="js-font-bold js-mt-1 js-mb-0">{{ $employee->address }}</p>
                    </div>
                </div>
            @else
                <x-empty-state
                    icon="link_off"
                    title="Belum Terhubung ke Data Karyawan"
                    description="Akun Anda belum ditautkan ke profil karyawan. Silakan hubungi Admin untuk melakukan penautan akun."
                />
            @endif
        </x-section-card>
    @endif
@endsection
