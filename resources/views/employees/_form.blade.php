@php
    $isEdit = isset($employee);
    $userOptions = $availableUsers->mapWithKeys(function ($user): array {
        $label = $user->name.' ('.($user->username ?: $user->email).')';

        return [$user->id => $label];
    })->all();
@endphp

<div class="js-form-card js-stack">
    <x-page-header
        eyebrow="Manajemen SDM"
        eyebrow-icon="groups"
        :title="$isEdit ? 'Edit Data Karyawan' : 'Tambah Data Karyawan'"
        subtitle="Lengkapi data diri karyawan operasional JumbSum sesuai ketentuan sistem."
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow_back" :href="route('employees.index')">Kembali</x-button>
        </x-slot:actions>
    </x-page-header>

    <form
        method="POST"
        action="{{ $isEdit ? route('employees.update', $employee) : route('employees.store') }}"
        class="js-stack"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-section-card
            title="Informasi Profil Karyawan"
            subtitle="Data identitas, kontak, alamat, dan status keaktifan karyawan."
            icon="badge"
            pill="Wajib Diisi"
        >
            <div class="js-grid js-grid-2">
                <x-input
                    name="name"
                    label="Nama Karyawan"
                    icon="person"
                    :value="$employee->name ?? null"
                    placeholder="Contoh: Ahmad Fauzi"
                    help="Hanya boleh berisi huruf dan spasi."
                    required
                />

                <x-input
                    name="phone"
                    label="Nomor Telepon"
                    icon="call"
                    :value="$employee->phone ?? null"
                    placeholder="Contoh: 081234567890"
                    help="Masukkan 10 hingga 15 digit angka tanpa spasi atau tanda hubung."
                    required
                />
            </div>

            <x-input
                name="address"
                type="textarea"
                rows="3"
                label="Alamat"
                :value="$employee->address ?? null"
                placeholder="Contoh: Jl. Tebet Barat Dalam No. 12, Jakarta Selatan"
                required
            />

            <x-select
                name="status"
                label="Status Karyawan"
                icon="toggle_on"
                :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
                :selected="$employee->status ?? 'aktif'"
                required
            />
        </x-section-card>

        <x-section-card
            title="Penautan Akun Login"
            subtitle="Hubungkan profil karyawan dengan akun pengguna ber-role Karyawan."
            icon="manage_accounts"
            icon-variant="secondary"
            pill="Opsional"
        >
            <x-select
                name="user_id"
                label="Akun Login Karyawan (Opsional)"
                icon="link"
                placeholder="— Tidak ditautkan ke akun —"
                :options="$userOptions"
                :selected="$employee->user_id ?? null"
                help="Diperlukan agar karyawan dapat melihat event yang ditugaskan, mencatat penjualan, dan memantau riwayat upah pribadi."
            />

            <div class="js-form-actions">
                <x-button variant="secondary" :href="route('employees.index')">Batal</x-button>
                <x-button type="submit" variant="primary" icon="save">Simpan</x-button>
            </div>
        </x-section-card>
    </form>
</div>
