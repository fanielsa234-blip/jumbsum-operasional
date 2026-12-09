@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page-title', strtoupper($user->role).' - Profil Saya')

@section('content')
    <x-page-header
        title="Profil Pengguna"
        subtitle="Kelola informasi akun dan keamanan kata sandi Anda pada sistem JumbSum."
    >
        <x-slot:actions>
            <x-badge variant="primary">Role: {{ ucfirst($user->role) }}</x-badge>
            <x-badge :variant="$user->is_active ? 'success' : 'danger'">
                {{ $user->is_active ? 'Akun Aktif' : 'Nonaktif' }}
            </x-badge>
            <x-button variant="secondary" :href="route('dashboard')">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="js-grid js-grid-2">
        {{-- Informasi Akun --}}
        <div class="js-card js-stack">
            <div>
                <h3 class="js-section-title">Informasi Akun</h3>
                <p class="js-section-subtitle">Perbarui nama tampilan, username, dan alamat email login.</p>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="js-stack">
                @csrf
                @method('PUT')

                <x-input
                    name="name"
                    label="Nama Lengkap"
                    :value="$user->name"
                    placeholder="Masukkan nama lengkap"
                    required
                />

                <x-input
                    name="username"
                    label="Username"
                    :value="$user->username"
                    placeholder="Contoh: karyawan1"
                    help="Hanya huruf kecil dan angka tanpa spasi (opsional)."
                />

                <x-input
                    name="email"
                    type="email"
                    label="Alamat Email"
                    :value="$user->email"
                    placeholder="Contoh: nama@jumbsum.com"
                    required
                />

                <div class="js-row-between js-mt-2">
                    <x-button variant="secondary" :href="route('dashboard')">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan</x-button>
                </div>
            </form>
        </div>

        {{-- Ubah Kata Sandi --}}
        <div class="js-card js-stack">
            <div>
                <h3 class="js-section-title">Keamanan Kata Sandi</h3>
                <p class="js-section-subtitle">Gunakan kombinasi minimal 8 karakter (huruf, angka, dan karakter khusus).</p>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" class="js-stack">
                @csrf
                @method('PUT')

                <x-input
                    name="current_password"
                    type="password"
                    label="Kata Sandi Saat Ini"
                    placeholder="Masukkan kata sandi saat ini"
                    autocomplete="current-password"
                    required
                />

                <x-input
                    name="password"
                    type="password"
                    label="Kata Sandi Baru"
                    placeholder="Minimal 8 karakter (huruf, angka, simbol)"
                    autocomplete="new-password"
                    required
                />

                <x-input
                    name="password_confirmation"
                    type="password"
                    label="Konfirmasi Kata Sandi Baru"
                    placeholder="Ulangi kata sandi baru"
                    autocomplete="new-password"
                    required
                />

                <div class="js-row-between js-mt-2">
                    <span class="js-field-help">Sesi otomatis berakhir setelah 30 menit tidak aktif.</span>
                    <x-button type="submit" variant="primary">Simpan</x-button>
                </div>
            </form>
        </div>
    </div>

    {{-- Informasi Data Karyawan Terhubung (khusus Karyawan / jika akun tertaut ke data karyawan) --}}
    @if ($user->isKaryawan() || $employee)
        <div class="js-card js-stack">
            <div class="js-row-between">
                <div>
                    <h3 class="js-section-title">Data Kepegawaian Terhubung</h3>
                    <p class="js-section-subtitle">Informasi profil operasional yang dikelola oleh Owner/Admin.</p>
                </div>
                @if ($employee)
                    <x-badge :variant="$employee->status === 'aktif' ? 'success' : 'neutral'">
                        Status Karyawan: {{ ucfirst($employee->status) }}
                    </x-badge>
                @endif
            </div>

            @if ($employee)
                <div class="js-grid js-grid-3">
                    <div class="js-subcard">
                        <p class="js-stat-label">Nama Karyawan</p>
                        <p class="js-font-bold js-mt-1">{{ $employee->name }}</p>
                    </div>
                    <div class="js-subcard">
                        <p class="js-stat-label">Nomor Telepon</p>
                        <p class="js-font-bold js-mt-1">{{ $employee->phone }}</p>
                    </div>
                    <div class="js-subcard">
                        <p class="js-stat-label">Alamat</p>
                        <p class="js-font-bold js-mt-1">{{ $employee->address }}</p>
                    </div>
                </div>
            @else
                <x-empty-state
                    title="Belum Terhubung ke Data Karyawan"
                    description="Akun Anda belum ditautkan ke profil karyawan. Silakan hubungi Admin untuk melakukan penautan akun."
                />
            @endif
        </div>
    @endif
@endsection
