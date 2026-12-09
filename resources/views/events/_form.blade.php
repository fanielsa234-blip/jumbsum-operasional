@php
    $isEdit = isset($event);
    $selectedIds = collect(old('employee_ids', $assignedEmployeeIds ?? []))->map(fn ($id): int => (int) $id)->all();
@endphp

<div class="js-form-card js-stack">
    <x-page-header
        eyebrow="Manajemen Operasional"
        eyebrow-icon="event"
        :title="$isEdit ? 'Edit Data Event' : 'Tambah Data Event'"
        subtitle="Lengkapi seluruh spesifikasi event operasional JumbSum dan penugasan karyawan."
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow_back" :href="route('events.index')">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form
        method="POST"
        action="{{ $isEdit ? route('events.update', $event) : route('events.store') }}"
        class="js-stack"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-section-card
            title="Informasi Event"
            subtitle="Nama event, rentang tanggal pelaksanaan, lokasi, dan status."
            icon="event_note"
            pill="Wajib Diisi"
        >
            <x-input
                name="event_name"
                label="Nama Event"
                icon="celebration"
                :value="$event->event_name ?? null"
                placeholder="Contoh: Festival Kuliner Nusantara Senayan"
                required
            />

            <div class="js-grid js-grid-2">
                <x-input
                    name="event_date"
                    type="date"
                    label="Tanggal Mulai"
                    :value="isset($event) && $event->event_date ? $event->event_date->format('Y-m-d') : null"
                    required
                />

                <x-input
                    name="end_date"
                    type="date"
                    label="Tanggal Selesai (Opsional)"
                    :value="isset($event) && $event->end_date ? $event->end_date->format('Y-m-d') : null"
                    help="Kosongkan jika event hanya berlangsung 1 hari."
                />
            </div>

            <div class="js-grid js-grid-2">
                <x-input
                    name="location"
                    label="Lokasi Event"
                    icon="location_on"
                    :value="$event->location ?? null"
                    placeholder="Contoh: Booth B-14, Area Parkir Timur Senayan"
                    required
                />

                <x-select
                    name="status"
                    label="Status Event"
                    icon="flag"
                    :options="[
                        'terjadwal' => 'Terjadwal',
                        'berlangsung' => 'Berlangsung',
                        'selesai' => 'Selesai',
                        'dibatalkan' => 'Dibatalkan',
                    ]"
                    :selected="$event->status ?? 'terjadwal'"
                    required
                />
            </div>

            <x-input
                name="description"
                type="textarea"
                rows="3"
                label="Deskripsi / Informasi Tambahan"
                :value="$event->description ?? null"
                placeholder="Masukkan catatan operasional, ketentuan stand, atau informasi tambahan (maks. 500 karakter)."
            />
        </x-section-card>

        <x-section-card
            title="Pilihan Karyawan yang Ditugaskan"
            subtitle="Centang karyawan yang bertugas pada event ini (bisa pilih lebih dari satu)."
            icon="groups"
            icon-variant="secondary"
            pill="Penugasan"
        >
            @if ($employees->isEmpty())
                <x-empty-state
                    icon="group_off"
                    title="Belum ada karyawan aktif"
                    description="Tambahkan data karyawan aktif terlebih dahulu agar dapat ditugaskan ke event."
                >
                    <x-slot:action>
                        <x-button variant="primary" icon="person_add" :href="route('employees.create')">Tambah Karyawan</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="js-grid js-grid-2">
                    @foreach ($employees as $employee)
                        <label class="js-check-card">
                            <span class="js-check-card-main">
                                <input
                                    type="checkbox"
                                    name="employee_ids[]"
                                    value="{{ $employee->id }}"
                                    @checked(in_array($employee->id, $selectedIds, true))
                                >
                                <span>
                                    <span class="js-font-bold">{{ $employee->name }}</span>
                                    <span class="js-field-help js-block">{{ $employee->phone }}</span>
                                </span>
                            </span>
                            <x-badge :variant="$employee->status === 'aktif' ? 'success' : 'warning'">
                                {{ ucfirst($employee->status) }}
                            </x-badge>
                        </label>
                    @endforeach
                </div>
            @endif

            @error('employee_ids')
                <p class="js-field-error">{{ $message }}</p>
            @enderror
            @error('employee_ids.*')
                <p class="js-field-error">{{ $message }}</p>
            @enderror

            <div class="js-form-actions">
                <x-button variant="secondary" :href="route('events.index')">Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Simpan</x-button>
            </div>
        </x-section-card>
    </form>
</div>
