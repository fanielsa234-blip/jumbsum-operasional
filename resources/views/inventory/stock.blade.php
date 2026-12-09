@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Penyesuaian Stok')
@section('page-title', strtoupper(auth()->user()->role).' - Penyesuaian Stok')

@section('content')
    <div class="js-form-card js-stack">
        <x-page-header
            eyebrow="Penyesuaian Stok"
            eyebrow-icon="exposure"
            :title="'Atur Stok: '.$inventory->item_name"
            subtitle="Tambah atau kurangi jumlah stok fisik barang secara aman (stok tidak boleh negatif)."
        >
            <x-slot:actions>
                <x-button variant="secondary" icon="arrow_back" :href="route('inventory.index')">Kembali</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Ringkasan Barang --}}
        <x-section-card
            title="Informasi Barang Saat Ini"
            subtitle="Status stok terkini sebelum penyesuaian."
            icon="inventory_2"
            icon-variant="neutral"
        >
            <div class="js-grid js-grid-3">
                <div class="js-subcard">
                    <p class="js-stat-label">Stok Tersedia</p>
                    <p class="js-stat-value is-highlight js-mt-1 js-mb-0">
                        {{ number_format($inventory->stock, 0, ',', '.') }} Unit
                    </p>
                </div>

                <div class="js-subcard">
                    <p class="js-stat-label">Kondisi Barang</p>
                    <div class="js-mt-2">
                        <x-badge :variant="$inventory->conditionBadgeVariant()">
                            {{ $inventory->conditionLabel() }}
                        </x-badge>
                    </div>
                </div>

                <div class="js-subcard">
                    <p class="js-stat-label">Deskripsi</p>
                    <p class="js-mt-1 js-mb-0">{{ $inventory->description ?: '-' }}</p>
                </div>
            </div>
        </x-section-card>

        <div class="js-grid js-grid-2">
            {{-- Tambah Stok --}}
            <x-section-card
                title="Tambah Stok (+)"
                subtitle="Catat penambahan unit baru atau pengisian ulang."
                icon="add_box"
                pill="Penambahan"
            >
                <form method="POST" action="{{ route('inventory.add-stock', $inventory) }}" class="js-stack">
                    @csrf

                    <x-input
                        id="add-amount"
                        name="amount"
                        type="number"
                        min="1"
                        label="Jumlah Penambahan (Unit)"
                        icon="add"
                        placeholder="Masukkan angka positif, misal: 5"
                        help="Minimal 1 unit."
                        required
                    />

                    <div class="js-form-actions">
                        <x-button type="submit" variant="primary" icon="add_circle">Tambah Stok</x-button>
                    </div>
                </form>
            </x-section-card>

            {{-- Kurangi Stok --}}
            <x-section-card
                title="Kurangi Stok (-)"
                subtitle="Catat pengurangan unit rusak, usang, atau koreksi keluar."
                icon="indeterminate_check_box"
                icon-variant="secondary"
                pill="Pengurangan"
            >
                <form method="POST" action="{{ route('inventory.reduce-stock', $inventory) }}" class="js-stack">
                    @csrf

                    <x-input
                        id="reduce-amount"
                        name="amount"
                        type="number"
                        min="1"
                        :max="$inventory->stock > 0 ? $inventory->stock : 1"
                        label="Jumlah Pengurangan (Unit)"
                        icon="remove"
                        placeholder="Maksimal {{ $inventory->stock }} unit"
                        :help="'Stok tersedia saat ini: '.$inventory->stock.' unit. Pengurangan tidak boleh melebihi stok tersedia.'"
                        required
                    />

                    <div class="js-form-actions">
                        <x-button type="submit" variant="edit" icon="remove_circle">Kurangi Stok</x-button>
                    </div>
                </form>
            </x-section-card>
        </div>
    </div>
@endsection
