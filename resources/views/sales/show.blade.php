@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Detail Penjualan')
@section('page-title', strtoupper(auth()->user()->role).' - Detail Penjualan')

@section('content')
    @php
        $totalPortions = $sale->saleDetails->sum('quantity');
    @endphp

    <x-page-header
        eyebrow="Rincian Transaksi"
        eyebrow-icon="receipt_long"
        :title="$sale->event?->event_name ?? 'Detail Penjualan'"
        subtitle="Rincian menu dimsum terjual, kuantitas, subtotal, dan total pendapatan."
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow_back" :href="route('sales.index')">Kembali ke Daftar</x-button>
            @unless (auth()->user()->isKaryawan())
                <x-button variant="edit" icon="edit" :href="route('sales.edit', $sale)">Edit</x-button>
            @endunless
        </x-slot:actions>
    </x-page-header>

    <x-section-card
        title="Informasi Pencatatan"
        subtitle="Event pelaksanaan, karyawan pencatat, dan waktu transaksi."
        icon="info"
    >
        <div class="js-grid js-grid-4">
            <div class="js-subcard">
                <p class="js-stat-label">Nama Event</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $sale->event?->event_name ?? '-' }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Karyawan Pencatat</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $sale->employee?->name ?? '-' }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Tanggal Penjualan</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $sale->sale_date->format('d M Y, H:i') }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Total Porsi</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ number_format($totalPortions, 0, ',', '.') }} Porsi</p>
            </div>
        </div>
    </x-section-card>

    <div class="js-card js-card-flush">
        <div class="js-card-header">
            <div class="js-section-header-left">
                <span class="js-icon-box js-icon-box-secondary">
                    <span class="material-symbols-outlined js-icon-18">restaurant_menu</span>
                </span>
                <div>
                    <h3 class="js-section-title">Tabel Rincian Menu</h3>
                    <p class="js-section-subtitle">Harga per menu, jumlah porsi, dan subtotal</p>
                </div>
            </div>
            <x-badge variant="primary">Total: Rp {{ number_format((float) $sale->total_revenue, 0, ',', '.') }}</x-badge>
        </div>

        <x-table>
            <x-slot:head>
                <tr>
                    <th>Nama Menu Dimsum</th>
                    <th>Harga per Menu</th>
                    <th>Jumlah Produk</th>
                    <th class="js-text-right">Subtotal</th>
                </tr>
            </x-slot:head>

            @foreach ($sale->saleDetails as $detail)
                <tr>
                    <td class="js-font-bold">{{ $detail->menu?->menu_name ?? '-' }}</td>
                    <td>Rp {{ number_format((float) $detail->price, 0, ',', '.') }}</td>
                    <td>{{ number_format($detail->quantity, 0, ',', '.') }} Porsi</td>
                    <td class="js-text-right js-font-bold">
                        Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach

            <x-slot:foot>
                <tr>
                    <td colspan="3" class="js-text-right js-font-bold">Total Pendapatan:</td>
                    <td class="js-text-right js-font-bold">
                        Rp {{ number_format((float) $sale->total_revenue, 0, ',', '.') }}
                    </td>
                </tr>
            </x-slot:foot>
        </x-table>
    </div>
@endsection
