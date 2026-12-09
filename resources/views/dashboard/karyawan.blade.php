@extends('layouts.app')

@section('title', 'KARYAWAN - Dashboard')
@section('page-title', 'KARYAWAN - Dashboard')

@section('content')
    <x-page-header
        eyebrow="Operasional Lapangan"
        eyebrow-icon="storefront"
        title="Selamat Datang, Karyawan"
        subtitle="Jalankan aktivitas operasional stand penjualan dan logistik pada event Anda."
    >
        <x-slot:actions>
            <x-badge variant="primary" icon="badge">
                User: {{ $user->name }} | Status: {{ $employee ? ucfirst($employee->status) : 'Belum Terhubung' }}
            </x-badge>
        </x-slot:actions>
    </x-page-header>

    {{-- Kartu Event yang Ditugaskan --}}
    <x-section-card
        title="Kartu Event yang Ditugaskan"
        subtitle="Informasi jadwal dan lokasi penugasan event Anda"
        icon="event_available"
    >
        <x-slot:headerRight>
            @if ($primaryEvent)
                <x-badge variant="primary">Status: {{ strtoupper($primaryEvent->status) }}</x-badge>
            @else
                <x-badge variant="neutral">Belum Ada Penugasan</x-badge>
            @endif
        </x-slot:headerRight>

        @if ($primaryEvent)
            <div class="js-grid js-grid-4 js-grid-center">
                <div>
                    <p class="js-stat-label">Nama Event:</p>
                    <p class="js-font-bold js-mt-1 js-mb-0">{{ $primaryEvent->event_name }}</p>
                </div>

                <div>
                    <p class="js-stat-label">Tanggal Event:</p>
                    <p class="js-mt-1 js-mb-0">{{ $primaryEvent->formattedDateRange() }}</p>
                </div>

                <div>
                    <p class="js-stat-label">Lokasi Event:</p>
                    <p class="js-mt-1 js-mb-0">{{ $primaryEvent->location }}</p>
                </div>

                <div>
                    <x-button
                        variant="primary"
                        icon="arrow_forward"
                        onclick="document.getElementById('karyawan-event-detail').classList.toggle('js-hidden')"
                    >
                        Lihat Detail Event
                    </x-button>
                </div>
            </div>

            <div id="karyawan-event-detail" class="js-hidden js-stack js-collapse-panel">
                @if ($primaryEvent->description)
                    <p class="js-field-help">
                        <span class="js-font-bold">Deskripsi:</span> {{ $primaryEvent->description }}
                    </p>
                @endif

                @if ($assignedEvents->count() > 1)
                    <div class="js-stack">
                        <p class="js-label">Semua Event yang Ditugaskan ({{ $assignedEvents->count() }}):</p>
                        <div class="js-grid js-grid-2">
                            @foreach ($assignedEvents as $event)
                                <div class="js-subcard">
                                    <p class="js-font-bold js-m-0">{{ $event->event_name }}</p>
                                    <p class="js-field-help js-mt-1">{{ $event->formattedDateRange() }} &bull; {{ $event->location }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @else
            <x-empty-state
                icon="event_busy"
                title="Belum Ada Penugasan Event"
                :description="! $employee
                    ? 'Akun Anda belum terhubung ke profil data karyawan. Silakan hubungi Admin untuk penautan akun.'
                    : 'Anda belum mendapatkan penugasan event saat ini. Apabila belum mendapatkan penugasan event, jadwal dan lokasi akan muncul di sini setelah ditugaskan oleh Owner/Admin.'"
            />
        @endif
    </x-section-card>

    {{-- 2 Kartu Ringkasan: Penjualan Hari Ini & Total Upah --}}
    <div class="js-grid js-grid-2">
        <x-stat-card
            label="Penjualan Hari Ini"
            :value="'Rp '.number_format($todaySalesRevenue, 0, ',', '.')"
            :hint="$todayPortionsSold.' Porsi Dimsum Tercatat'"
            icon="point_of_sale"
            highlight
        />

        <x-stat-card
            label="Total Upah"
            :value="'Rp '.number_format($totalWage, 0, ',', '.')"
            hint="Akumulasi catatan upah saya"
            icon="payments"
        />
    </div>

    {{-- Ringkasan Aktivitas Operasional --}}
    <x-section-card
        title="Ringkasan Aktivitas Operasional"
        subtitle="Pantauan tugas harian Anda"
        icon="task_alt"
        icon-variant="secondary"
    >
        <div class="js-grid js-grid-3">
            <div class="js-subcard">
                <p class="js-stat-label">Status Peminjaman Barang:</p>
                <p class="js-font-bold js-mt-1 js-mb-0">
                    {{ $latestBorrowing ? ucfirst($latestBorrowing->status) : 'Belum Ada Peminjaman' }}
                </p>
                @if ($latestBorrowing && $latestBorrowing->borrowingDetails->isNotEmpty())
                    <p class="js-field-help js-mt-1">
                        {{ $latestBorrowing->borrowingDetails->map(fn ($detail): string => $detail->quantity_borrowed.' '.($detail->inventoryItem->item_name ?? 'Barang'))->implode(', ') }}
                    </p>
                @endif
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Status Pencatatan Penjualan:</p>
                <p class="js-font-bold js-mt-1 js-mb-0">
                    {{ $todaySalesCount > 0 ? 'Sudah Dicatat ('.$todaySalesCount.' Transaksi)' : 'Belum Dicatat Hari Ini' }}
                </p>
                <p class="js-field-help js-mt-1">Total porsi terjual: {{ $todayPortionsSold }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Status Pengembalian Barang:</p>
                <p class="js-font-bold js-mt-1 js-mb-0">
                    @if ($problemReturnsCount > 0)
                        {{ $problemReturnsCount }} Laporan Bermasalah
                    @elseif ($returnedBorrowingsCount > 0)
                        {{ $returnedBorrowingsCount }} Pengembalian Selesai
                    @else
                        Belum Ada Pengembalian
                    @endif
                </p>
                <p class="js-field-help js-mt-1">
                    {{ $problemReturnsCount > 0 ? 'Menunggu pemeriksaan Admin' : 'Status logistik terpantau' }}
                </p>
            </div>
        </div>
    </x-section-card>

    {{-- Riwayat Upah Pribadi --}}
    @if ($recentWages->isNotEmpty())
        <div class="js-card js-card-flush">
            <div class="js-card-header">
                <div class="js-section-header-left">
                    <span class="js-icon-box">
                        <span class="material-symbols-outlined js-icon-18">receipt_long</span>
                    </span>
                    <div>
                        <h3 class="js-section-title">Riwayat Upah Pribadi</h3>
                        <p class="js-section-subtitle">5 catatan upah terbaru</p>
                    </div>
                </div>
                <x-badge variant="neutral">5 terbaru</x-badge>
            </div>
            <x-table>
                <x-slot:head>
                    <tr>
                        <th>Tanggal Kerja</th>
                        <th>Keterangan</th>
                        <th>Status Pembayaran</th>
                        <th class="js-text-right">Nominal Upah</th>
                    </tr>
                </x-slot:head>
                @foreach ($recentWages as $wage)
                    <tr>
                        <td>{{ $wage->work_date->format('d/m/Y') }}</td>
                        <td>{{ $wage->description ?? '-' }}</td>
                        <td>
                            <x-badge :variant="$wage->payment_status === \App\Models\DailyWage::STATUS_PAID ? 'success' : 'warning'">
                                {{ $wage->paymentStatusLabel() }}
                            </x-badge>
                        </td>
                        <td class="js-text-right js-font-bold">
                            Rp {{ number_format((float) $wage->wage_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>
    @endif
@endsection
