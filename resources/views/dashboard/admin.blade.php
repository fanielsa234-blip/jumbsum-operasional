@extends('layouts.app')

@section('title', 'ADMIN - Dashboard')
@section('page-title', 'ADMIN - Dashboard')

@section('content')
    <x-page-header
        eyebrow="Administrator Sistem"
        eyebrow-icon="admin_panel_settings"
        title="Selamat Datang, Admin"
        subtitle="Akses penuh operasional bisnis, penugasan karyawan, dan pengelolaan akun pengguna."
    >
        <x-slot:actions>
            <x-badge variant="primary" icon="shield_person">Hak Akses: Administrator Sistem</x-badge>
        </x-slot:actions>
    </x-page-header>

    {{-- 6 Kartu Ringkasan (3x2) --}}
    <div class="js-grid js-grid-3">
        <x-stat-card
            label="Total Event"
            :value="$totalEvents.' Event'"
            :hint="$activeEventsCount.' Event aktif / terjadwal'"
            icon="event"
        />

        <x-stat-card
            label="Total Pendapatan"
            :value="'Rp '.number_format($totalRevenue, 0, ',', '.')"
            hint="Total tercatat seluruh event"
            icon="payments"
            highlight
        />

        <x-stat-card
            label="Jumlah Karyawan"
            :value="$totalEmployees.' Orang'"
            :hint="$activeEmployeesCount.' Aktif / '.$inactiveEmployeesCount.' Nonaktif'"
            icon="groups"
        />

        <x-stat-card
            label="Jumlah Barang"
            :value="$totalInventoryItems.' Jenis / '.number_format($totalInventoryUnits, 0, ',', '.').' Unit'"
            hint="Inventaris logistik lengkap"
            icon="inventory_2"
        />

        <x-stat-card
            label="Total Upah Tercatat"
            :value="'Rp '.number_format($totalWagesPaid, 0, ',', '.')"
            hint="Akumulasi upah karyawan"
            icon="account_balance_wallet"
        />

        <x-stat-card
            label="Peminjaman"
            :value="$borrowedCount.' Dipinjam / '.$returnedCount.' Kembali'"
            :hint="$problemBorrowingsCount.' laporan selisih / bermasalah'"
            :hint-variant="$problemBorrowingsCount > 0 ? 'warning' : 'muted'"
            icon="swap_horiz"
        />
    </div>

    {{-- Grafik Penjualan: Tren Operasional Harian --}}
    <x-section-card
        title="Tren Operasional Harian"
        subtitle="Komparasi pendapatan harian seluruh event"
        icon="bar_chart"
    >
        <x-slot:headerRight>
            <form method="GET" action="{{ route('dashboard') }}" class="js-form-inline">
                <label for="admin-period" class="js-label">Periode:</label>
                <select
                    id="admin-period"
                    name="period"
                    onchange="this.form.submit()"
                    class="js-select js-select-auto"
                >
                    <option value="month" @selected($period === 'month')>Bulan Berjalan</option>
                    <option value="30" @selected($period === '30')>30 Hari Terakhir</option>
                    <option value="7" @selected($period === '7')>7 Hari Terakhir</option>
                </select>
            </form>
        </x-slot:headerRight>

        <div class="js-chart-box">
            @if (! $salesChart['has_data'])
                <p class="js-text-center js-field-help js-mb-3">
                    Belum ada data penjualan pada periode terpilih.
                </p>
            @endif

            <div class="js-chart-bars">
                @foreach ($salesChart['values'] as $index => $value)
                    @php
                        $heightPercent = $salesChart['has_data']
                            ? max(8, (int) round(($value / $salesChart['max_value']) * 100))
                            : [32, 54, 40, 62, 24, 46, 58][$index % 7];
                    @endphp
                    <div class="js-chart-col">
                        <div
                            title="{{ $salesChart['labels'][$index] }}: Rp {{ number_format($value, 0, ',', '.') }}"
                            style="height: {{ $heightPercent }}%"
                            class="js-chart-bar {{ $salesChart['has_data'] ? '' : 'is-placeholder' }}"
                        ></div>
                    </div>
                @endforeach
            </div>
            <div class="js-chart-labels">
                @foreach ($salesChart['labels'] as $label)
                    <span class="js-chart-label">{{ $label }}</span>
                @endforeach
            </div>
        </div>
    </x-section-card>

    {{-- Ringkasan Aktivitas Operasional --}}
    <x-section-card
        title="Ringkasan Aktivitas Operasional"
        subtitle="Status konfirmasi logistik dan akses akun"
        icon="checklist"
        icon-variant="secondary"
    >
        <div class="js-grid js-grid-3">
            <div class="js-subcard">
                <p class="js-stat-label">Verifikasi Konfirmasi:</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $borrowedCount }} Peminjaman Berjalan</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Pemeriksaan Pengembalian:</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $problemBorrowingsCount }} Menunggu Pengecekan Admin</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Kelola Akun &amp; Akses:</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $totalUsers }} Akun Terdaftar ({{ $activeUsersCount }} Aktif)</p>
            </div>
        </div>
    </x-section-card>
@endsection
