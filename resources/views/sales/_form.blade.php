@php
    $isEdit = isset($sale);
    $isKaryawan = $user->isKaryawan();

    $eventOptions = $events->mapWithKeys(function ($ev): array {
        return [$ev->id => $ev->event_name.' ('.$ev->formattedDateRange().')'];
    })->all();

    $employeeOptions = $employees->mapWithKeys(function ($emp): array {
        return [$emp->id => $emp->name];
    })->all();

    $defaultItems = $isEdit
        ? $sale->saleDetails->map(fn ($detail): array => [
            'menu_id' => $detail->menu_id,
            'quantity' => $detail->quantity,
        ])->values()->all()
        : [['menu_id' => '', 'quantity' => 1]];

    $oldItems = old('items', $defaultItems);
    if (! is_array($oldItems) || $oldItems === []) {
        $oldItems = [['menu_id' => '', 'quantity' => 1]];
    }
@endphp

<div class="js-form-card js-stack">
    <x-page-header
        :eyebrow="$isKaryawan ? 'Pencatatan Penjualan' : 'Pendapatan & Transaksi'"
        eyebrow-icon="point_of_sale"
        :title="$isEdit ? 'Edit Data Penjualan' : ($isKaryawan ? 'Pencatatan Penjualan' : 'Tambah Data Penjualan')"
        :subtitle="$isKaryawan
            ? 'Karyawan hanya dapat mencatat dan melihat penjualan pada event yang ditugaskan kepadanya.'
            : 'Pilih event, pencatat, dan rincian menu dimsum terjual (subtotal & total dihitung otomatis).'"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow_back" :href="route('sales.index')">
                {{ $isKaryawan ? 'Lihat Riwayat Penjualan' : 'Kembali' }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($events->isEmpty())
        <div class="js-card">
            <x-empty-state
                icon="event_busy"
                title="Belum Ada Event Tersedia"
                :description="$isKaryawan
                    ? 'Anda belum ditugaskan pada event mana pun sehingga belum dapat mencatat penjualan.'
                    : 'Buat data event terlebih dahulu sebelum mencatat penjualan.'"
            >
                <x-slot:action>
                    <x-button variant="secondary" icon="arrow_back" :href="route('sales.index')">Kembali</x-button>
                </x-slot:action>
            </x-empty-state>
        </div>
    @elseif ($menus->isEmpty())
        <div class="js-card">
            <x-empty-state
                icon="restaurant_menu"
                title="Belum Ada Menu Aktif"
                description="Belum ada data menu dimsum aktif di database. Jalankan seeder menu terlebih dahulu."
            />
        </div>
    @else
        <form
            method="POST"
            action="{{ $isEdit ? route('sales.update', $sale) : route('sales.store') }}"
            class="js-stack"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <x-section-card
                title="Informasi Transaksi"
                subtitle="Pilih event pelaksanaan dan waktu pencatatan penjualan."
                icon="event_note"
                pill="Wajib Diisi"
            >
                <x-select
                    name="event_id"
                    label="Event"
                    icon="event"
                    placeholder="— Pilih Event —"
                    :options="$eventOptions"
                    :selected="$sale->event_id ?? old('event_id')"
                    :help="$isKaryawan ? 'Hanya menampilkan event yang ditugaskan kepada Anda.' : null"
                    required
                />

                <div class="js-grid js-grid-2">
                    @if ($isKaryawan)
                        <div class="js-form-group">
                            <span class="js-label">Karyawan Pencatat</span>
                            <div class="js-subcard js-font-bold">
                                {{ $employees->first()?->name ?? $user->name }}
                            </div>
                        </div>
                    @else
                        <x-select
                            name="employee_id"
                            label="Karyawan Pencatat"
                            icon="person"
                            placeholder="— Pilih Karyawan —"
                            :options="$employeeOptions"
                            :selected="$sale->employee_id ?? old('employee_id')"
                            required
                        />
                    @endif

                    <x-input
                        name="sale_date"
                        type="datetime-local"
                        label="Tanggal & Waktu Penjualan"
                        :value="isset($sale) && $sale->sale_date ? $sale->sale_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')"
                        required
                    />
                </div>
            </x-section-card>

            <x-section-card
                title="Rincian Menu Terjual"
                subtitle="Tambahkan baris menu dimsum dan isi jumlah porsi terjual (minimal 1)."
                icon="restaurant_menu"
                icon-variant="secondary"
            >
                <x-slot:headerRight>
                    <x-button type="button" id="add-sale-row-btn" variant="edit" size="sm" icon="add">
                        Tambah Baris Menu
                    </x-button>
                </x-slot:headerRight>

                @error('items')
                    <p class="js-field-error">{{ $message }}</p>
                @enderror

                <div id="sale-items-list" class="js-stack">
                    @foreach ($oldItems as $index => $row)
                        @php
                            $rowMenuId = (string) ($row['menu_id'] ?? '');
                            $rowQty = (int) ($row['quantity'] ?? 1);
                            $matchedMenu = $menus->firstWhere('id', (int) $rowMenuId);
                            $rowPrice = $matchedMenu ? (float) $matchedMenu->selling_price : 0.0;
                            $rowSubtotal = $rowPrice * max(0, $rowQty);
                        @endphp
                        <div class="js-sale-row" data-sale-row>
                            <div class="js-form-group">
                                <label class="js-label">Nama Menu Dimsum <span class="js-text-danger">*</span></label>
                                <select
                                    name="items[{{ $index }}][menu_id]"
                                    class="js-select @error('items.'.$index.'.menu_id') is-invalid @enderror"
                                    data-menu-select
                                    required
                                >
                                    <option value="" data-price="0">— Pilih Menu —</option>
                                    @foreach ($menus as $menu)
                                        <option
                                            value="{{ $menu->id }}"
                                            data-price="{{ (float) $menu->selling_price }}"
                                            @selected($rowMenuId === (string) $menu->id)
                                        >
                                            {{ $menu->menu_name }} (Rp {{ number_format((float) $menu->selling_price, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('items.'.$index.'.menu_id')
                                    <p class="js-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="js-form-group">
                                <span class="js-label">Harga Menu</span>
                                <div class="js-sale-readonly" data-row-price>
                                    Rp {{ number_format($rowPrice, 0, ',', '.') }}
                                </div>
                            </div>

                            <div class="js-form-group">
                                <label class="js-label">Jumlah <span class="js-text-danger">*</span></label>
                                <input
                                    type="number"
                                    min="1"
                                    name="items[{{ $index }}][quantity]"
                                    value="{{ $rowQty > 0 ? $rowQty : 1 }}"
                                    class="js-input @error('items.'.$index.'.quantity') is-invalid @enderror"
                                    data-qty-input
                                    required
                                >
                                @error('items.'.$index.'.quantity')
                                    <p class="js-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="js-form-group">
                                <span class="js-label">Subtotal</span>
                                <div class="js-sale-readonly" data-row-subtotal>
                                    Rp {{ number_format($rowSubtotal, 0, ',', '.') }}
                                </div>
                            </div>

                            <div>
                                <x-button type="button" variant="outline-danger" size="sm" icon="delete" data-remove-row>
                                    Hapus
                                </x-button>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Ringkasan Total Otomatis --}}
                <div class="js-subcard js-row-between">
                    <div>
                        <p class="js-stat-label">Total Porsi Terjual</p>
                        <p id="sale-total-qty" class="js-font-bold js-mt-1 js-mb-0">0 Porsi</p>
                    </div>
                    <div class="js-text-right">
                        <p class="js-stat-label">Total Pendapatan</p>
                        <p id="sale-total-revenue" class="js-stat-value is-highlight js-mt-1 js-mb-0">Rp 0</p>
                    </div>
                </div>

                <div class="js-form-actions">
                    <x-button variant="secondary" :href="route('sales.index')">Batal</x-button>
                    <x-button type="submit" variant="primary" icon="save">
                        {{ $isKaryawan ? 'Simpan Penjualan' : 'Simpan' }}
                    </x-button>
                </div>
            </x-section-card>
        </form>

        <template id="sale-row-template">
            <div class="js-sale-row" data-sale-row>
                <div class="js-form-group">
                    <label class="js-label">Nama Menu Dimsum <span class="js-text-danger">*</span></label>
                    <select name="items[__INDEX__][menu_id]" class="js-select" data-menu-select required>
                        <option value="" data-price="0">— Pilih Menu —</option>
                        @foreach ($menus as $menu)
                            <option value="{{ $menu->id }}" data-price="{{ (float) $menu->selling_price }}">
                                {{ $menu->menu_name }} (Rp {{ number_format((float) $menu->selling_price, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="js-form-group">
                    <span class="js-label">Harga Menu</span>
                    <div class="js-sale-readonly" data-row-price>Rp 0</div>
                </div>

                <div class="js-form-group">
                    <label class="js-label">Jumlah <span class="js-text-danger">*</span></label>
                    <input type="number" min="1" name="items[__INDEX__][quantity]" value="1" class="js-input" data-qty-input required>
                </div>

                <div class="js-form-group">
                    <span class="js-label">Subtotal</span>
                    <div class="js-sale-readonly" data-row-subtotal>Rp 0</div>
                </div>

                <div>
                    <button type="button" class="js-btn js-btn-outline-danger js-btn-sm" data-remove-row>
                        <span class="material-symbols-outlined js-icon-18">delete</span>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>
        </template>

        <script>
            (function () {
                const container = document.getElementById('sale-items-list');
                const addButton = document.getElementById('add-sale-row-btn');
                const template = document.getElementById('sale-row-template');
                const totalQtyEl = document.getElementById('sale-total-qty');
                const totalRevEl = document.getElementById('sale-total-revenue');

                if (!container || !addButton || !template) return;

                let nextIndex = container.querySelectorAll('[data-sale-row]').length;
                const rupiah = new Intl.NumberFormat('id-ID');

                function formatRp(amount) {
                    return 'Rp ' + rupiah.format(Math.round(amount));
                }

                function recalculate() {
                    const rows = container.querySelectorAll('[data-sale-row]');
                    let totalQty = 0;
                    let totalRevenue = 0;

                    rows.forEach(function (row) {
                        const select = row.querySelector('[data-menu-select]');
                        const qtyInput = row.querySelector('[data-qty-input]');
                        const priceEl = row.querySelector('[data-row-price]');
                        const subtotalEl = row.querySelector('[data-row-subtotal]');
                        const removeBtn = row.querySelector('[data-remove-row]');

                        const selectedOption = select && select.selectedOptions ? select.selectedOptions[0] : null;
                        const price = selectedOption ? parseFloat(selectedOption.getAttribute('data-price') || '0') : 0;
                        const qty = qtyInput ? Math.max(0, parseInt(qtyInput.value || '0', 10) || 0) : 0;
                        const subtotal = price * qty;

                        if (priceEl) priceEl.textContent = formatRp(price);
                        if (subtotalEl) subtotalEl.textContent = formatRp(subtotal);
                        if (removeBtn) removeBtn.disabled = rows.length <= 1;

                        if (select && select.value !== '') {
                            totalQty += qty;
                            totalRevenue += subtotal;
                        }
                    });

                    if (totalQtyEl) totalQtyEl.textContent = rupiah.format(totalQty) + ' Porsi';
                    if (totalRevEl) totalRevEl.textContent = formatRp(totalRevenue);
                }

                addButton.addEventListener('click', function () {
                    const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
                    container.insertAdjacentHTML('beforeend', html);
                    recalculate();
                });

                container.addEventListener('change', function (e) {
                    if (e.target.matches('[data-menu-select], [data-qty-input]')) {
                        recalculate();
                    }
                });

                container.addEventListener('input', function (e) {
                    if (e.target.matches('[data-qty-input]')) {
                        recalculate();
                    }
                });

                container.addEventListener('click', function (e) {
                    const removeTrigger = e.target.closest('[data-remove-row]');
                    if (!removeTrigger) return;
                    const rows = container.querySelectorAll('[data-sale-row]');
                    if (rows.length <= 1) return;
                    const row = removeTrigger.closest('[data-sale-row]');
                    if (row) {
                        row.remove();
                        recalculate();
                    }
                });

                recalculate();
            })();
        </script>
    @endif
</div>
