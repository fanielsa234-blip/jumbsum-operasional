@php
    $isEdit = isset($inventory);
@endphp

<div class="js-form-card js-stack">
    <x-page-header
        eyebrow="Logistik & Perlengkapan"
        eyebrow-icon="inventory_2"
        :title="$isEdit ? 'Edit Data Barang' : 'Tambah Data Barang'"
        subtitle="Tambahkan atau perbarui data master barang inventory JumbSum."
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow_back" :href="route('inventory.index')">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form
        method="POST"
        action="{{ $isEdit ? route('inventory.update', $inventory) : route('inventory.store') }}"
        class="js-stack"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-section-card
            title="Formulir Logistik"
            subtitle="Nama barang, deskripsi spesifikasi, jumlah stok, dan kondisi saat ini."
            icon="inventory_2"
            pill="Wajib Diisi"
        >
            <x-input
                name="item_name"
                label="Nama Barang"
                icon="label"
                :value="$inventory->item_name ?? null"
                placeholder="Contoh: Kukusan Dimsum Bambu 30cm"
                help="Hanya boleh berisi huruf, angka, dan spasi (maks. 50 karakter)."
                required
            />

            <x-input
                name="description"
                type="textarea"
                rows="3"
                label="Deskripsi"
                :value="$inventory->description ?? null"
                placeholder="Spesifikasi bahan, ukuran, atau keterangan barang (maks. 255 karakter)."
            />

            <div class="js-grid js-grid-2">
                <x-input
                    name="stock"
                    type="number"
                    min="0"
                    label="Jumlah Stok"
                    icon="numbers"
                    :value="$inventory->stock ?? 0"
                    placeholder="Contoh: 45"
                    required
                />

                <x-select
                    name="condition"
                    label="Kondisi Barang"
                    icon="fact_check"
                    :options="\App\Models\InventoryItem::CONDITIONS"
                    :selected="$inventory->condition ?? 'baik'"
                    required
                />
            </div>

            <div class="js-form-actions">
                <x-button variant="secondary" :href="route('inventory.index')">Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Simpan</x-button>
            </div>
        </x-section-card>
    </form>
</div>
