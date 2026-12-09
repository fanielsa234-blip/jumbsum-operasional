@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Pengelolaan Inventory')
@section('page-title', strtoupper(auth()->user()->role).' - Pengelolaan Inventory')

@section('content')
    <x-page-header
        eyebrow="Logistik & Perlengkapan"
        eyebrow-icon="inventory_2"
        title="Pengelolaan Inventory"
        subtitle="Kelola data master barang, kondisi fisik, dan penyesuaian stok operasional JumbSum."
    >
        <x-slot:actions>
            <x-button variant="primary" icon="add_circle" :href="route('inventory.create')">
                Tambah Barang
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- 2 Kartu Ringkasan --}}
    <div class="js-grid js-grid-2">
        <x-stat-card
            label="Total Jenis Barang"
            :value="$totalItemTypes.' Jenis'"
            hint="Peralatan masak, saji, tenda & display"
            icon="category"
        />

        <x-stat-card
            label="Total Stok"
            :value="number_format($totalStockUnits, 0, ',', '.').' Unit'"
            hint="Total keseluruhan unit fisik tercatat"
            icon="inventory_2"
            highlight
        />
    </div>

    {{-- Pencarian & Filter --}}
    <div class="js-card">
        <form method="GET" action="{{ route('inventory.index') }}" class="js-filter-bar">
            <div class="js-filter-search js-input-wrap">
                <span class="material-symbols-outlined js-icon-18 js-input-icon">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama barang atau deskripsi (kukusan, kompor, banner...)"
                    aria-label="Cari barang inventory"
                    class="js-input has-icon"
                >
            </div>

            <div>
                <select name="condition" aria-label="Filter kondisi barang" class="js-select js-select-auto">
                    <option value="">Semua Kondisi</option>
                    @foreach (\App\Models\InventoryItem::CONDITIONS as $key => $label)
                        <option value="{{ $key }}" @selected($conditionFilter === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="submit" variant="secondary" icon="filter_list">Cari</x-button>

            @if ($search !== '' || $conditionFilter !== '')
                <x-button variant="secondary" icon="restart_alt" :href="route('inventory.index')">Reset</x-button>
            @endif
        </form>
    </div>

    {{-- Tabel Barang Inventory --}}
    <div class="js-card js-card-flush">
        @if ($items->isEmpty())
            <div class="js-p-card">
                <x-empty-state
                    icon="inventory"
                    title="Belum ada data barang inventory"
                    :description="$search !== '' || $conditionFilter !== ''
                        ? 'Tidak ada barang yang sesuai dengan filter pencarian.'
                        : 'Tambahkan barang perlengkapan event pertama untuk mulai mencatat stok.'"
                >
                    <x-slot:action>
                        <x-button variant="primary" icon="add_circle" :href="route('inventory.create')">Tambah Barang</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th>Nama Barang</th>
                        <th>Jumlah Stok</th>
                        <th>Kondisi</th>
                        <th class="js-text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($items as $item)
                    <tr>
                        <td>
                            <div class="js-font-bold">{{ $item->item_name }}</div>
                            @if ($item->description)
                                <div class="js-field-help">{{ $item->description }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="js-font-bold">{{ number_format($item->stock, 0, ',', '.') }} Unit</span>
                            @if ($item->stock <= 5)
                                <x-badge variant="warning">Stok Menipis</x-badge>
                            @endif
                        </td>
                        <td>
                            <x-badge :variant="$item->conditionBadgeVariant()">
                                {{ $item->conditionLabel() }}
                            </x-badge>
                        </td>
                        <td class="js-text-right">
                            <div class="js-action-group">
                                <x-button
                                    variant="secondary"
                                    size="sm"
                                    icon="exposure"
                                    :href="route('inventory.stock', $item)"
                                >
                                    Stok +/-
                                </x-button>

                                <x-button
                                    variant="edit"
                                    size="sm"
                                    icon="edit"
                                    :href="route('inventory.edit', $item)"
                                >
                                    Edit
                                </x-button>

                                <x-button
                                    variant="outline-danger"
                                    size="sm"
                                    icon="delete"
                                    data-confirm-delete
                                    :data-action="route('inventory.destroy', $item)"
                                    :data-message="'Apakah Anda yakin ingin menghapus barang '.$item->item_name.'?'"
                                >
                                    Hapus
                                </x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="js-table-footer">
                <span>
                    Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} barang
                </span>

                @if ($items->hasPages())
                    <div class="js-pagination">
                        @if ($items->onFirstPage())
                            <span class="js-page-link is-disabled">&laquo;</span>
                        @else
                            <a href="{{ $items->previousPageUrl() }}" class="js-page-link">&laquo;</a>
                        @endif

                        @foreach ($items->getUrlRange(1, $items->lastPage()) as $page => $url)
                            <a
                                href="{{ $url }}"
                                class="js-page-link {{ $page === $items->currentPage() ? 'is-active' : '' }}"
                            >
                                {{ $page }}
                            </a>
                        @endforeach

                        @if ($items->hasMorePages())
                            <a href="{{ $items->nextPageUrl() }}" class="js-page-link">&raquo;</a>
                        @else
                            <span class="js-page-link is-disabled">&raquo;</span>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
