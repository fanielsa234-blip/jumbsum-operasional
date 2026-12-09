@extends('layouts.app')

@section('title', 'OWNER - Dashboard')
@section('page-title', 'OWNER - Dashboard')

@section('content')
    <x-page-header
        eyebrow="Ringkasan Usaha"
        eyebrow-icon="monitoring"
        title="Selamat Datang, Owner"
        subtitle="Pantau seluruh performa operasional bisnis JumbSum secara menyeluruh."
    >
        <x-slot:actions>
            <x-badge variant="primary" icon="verified_user">Status: Aktif | Mode: Monitoring Operasional</x-badge>
        </x-slot:actions>
    </x-page-header>

    {{-- 4 Kartu Ringkasan --}}
    <div class="js-grid js-grid-4">
        <x-stat-card
            label="Total Omzet"
            :value="'Rp '.number_format($totalRevenue, 0, ',', '.')"
            hint="Akumulasi seluruh event"
            icon="payments"
            highlight
        />

        <x-stat-card
            label="Dimsum Terjual"
            :value="number_format($totalItemsSold, 0, ',', '.').' Porsi'"
            hint="Total produk terjual"
            icon="lunch_dining"
        />

        <x-stat-card
            label="Jumlah Event"
            :value="$totalEvents.' Event'"
            :hint="$completedEventsCount.' Selesai / '.$ongoingEventsCount.' Berlangsung'"
            icon="event"
        />

        <x-stat-card
            label="Persediaan Barang"
            :value="number_format($totalInventoryStock, 0, ',', '.').' Unit'"
            :hint="$lowStockCount > 0 ? $lowStockCount.' barang stok menipis' : 'Stok operasional aman'"
            :hint-variant="$lowStockCount > 0 ? 'warning' : 'muted'"
            icon="inventory_2"
        />
    </div>

    {{-- Grafik Penjualan --}}
    <x-section-card
        title="Grafik Penjualan"
        subtitle="Tren pendapatan dan volume penjualan harian"
        icon="bar_chart"
    >
        <x-slot:headerRight>
            <form method="GET" action="{{ route('dashboard') }}" class="js-form-inline">
                <label for="owner-period" class="js-label">Periode:</label>
                <select
                    id="owner-period"
                    name="period"
                    onchange="this.form.submit()"
                    class="js-select js-select-auto"
                >
                    <option value="30" @selected($period === '30')>30 Hari Terakhir</option>
                    <option value="7" @selected($period === '7')>7 Hari Terakhir</option>
                    <option value="month" @selected($period === 'month')>Bulan Berjalan</option>
                </select>
            </form>
        </x-slot:headerRight>

        <div class="js-chart-box">
            @if (! $salesChart['has_data'])
                <p class="js-text-center js-field-help js-mb-3">
                    Belum ada data transaksi penjualan pada periode ini. Grafik akan terisi otomatis setelah penjualan dicatat.
                </p>
            @endif

            <div class="js-chart-bars">
                @foreach ($salesChart['values'] as $index => $value)
                    @php
                        $heightPercent = $salesChart['has_data']
                            ? max(8, (int) round(($value / $salesChart['max_value']) * 100))
                            : [28, 48, 65, 42, 16, 36, 52][$index % 7];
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

    {{-- 2 Kolom Bawah: Informasi Event & Ringkasan Operasional --}}
    <div class="js-grid js-grid-2">
        <x-section-card
            title="Informasi Event"
            subtitle="Jadwal event terbaru"
            icon="calendar_month"
            icon-variant="secondary"
        >
            <x-slot:headerRight>
                <x-button variant="secondary" size="sm" icon="arrow_forward" :href="route('events.index')">
                    Kelola Event
                </x-button>
            </x-slot:headerRight>

            @forelse ($recentEvents as $event)
                <a href="{{ route('events.show', $event) }}" class="js-event-item">
                    <div class="js-min-w-0">
                        <p class="js-font-bold js-m-0">{{ $event->event_name }}</p>
                        <p class="js-field-help js-mt-1">
                            Tgl: {{ $event->formattedDateRange() }} | Lokasi: {{ $event->location }}
                        </p>
                    </div>
                    <x-badge variant="neutral">{{ ucfirst($event->status) }}</x-badge>
                </a>
            @empty
                <x-empty-state icon="event_busy" title="Belum ada data event yang terdaftar." />
            @endforelse
        </x-section-card>

        <x-section-card
            title="Ringkasan Operasional"
            subtitle="Rekap status inventaris, karyawan, dan upah"
            icon="summarize"
            icon-variant="neutral"
        >
            <div class="js-divider-list">
                <div class="js-divider-row">
                    <span class="js-text-muted">Status Peminjaman Aktif:</span>
                    <span class="js-font-bold">{{ $borrowedUnitsCount }} Barang di {{ $borrowedEventsCount }} Event</span>
                </div>

                <div class="js-divider-row">
                    <span class="js-text-muted">Total Karyawan Bertugas:</span>
                    <span class="js-font-bold">{{ $activeEmployeesCount }} Karyawan Aktif</span>
                </div>

                <div class="js-divider-row">
                    <span class="js-text-muted">Upah Belum Dibayar:</span>
                    <span class="js-font-bold">
                        Rp {{ number_format($unpaidWagesTotal, 0, ',', '.') }} ({{ $unpaidEmployeesCount }} Karyawan)
                    </span>
                </div>

                <div class="js-divider-row">
                    <span class="js-text-muted">Total Upah Tercatat:</span>
                    <span class="js-font-bold">
                        Rp {{ number_format($totalWagesPaid, 0, ',', '.') }} ({{ $paidEmployeesCount }} Karyawan)
                    </span>
                </div>

                <div class="js-divider-row">
                    <span class="js-text-muted">Laporan Kerusakan/Kehilangan:</span>
                    <span class="js-font-bold {{ $damagedOrLostCount > 0 ? 'js-text-danger' : '' }}">
                        {{ $damagedOrLostCount }} Laporan
                    </span>
                </div>
            </div>
        </x-section-card>
    </div>
@endsection
