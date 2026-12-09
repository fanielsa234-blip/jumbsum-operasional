@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Pengelolaan Karyawan')
@section('page-title', strtoupper(auth()->user()->role).' - Pengelolaan Karyawan')

@section('content')
    <x-page-header
        eyebrow="Manajemen SDM"
        eyebrow-icon="groups"
        title="Data Karyawan"
        subtitle="Kelola master profil karyawan operasional JumbSum."
    >
        <x-slot:actions>
            <x-button variant="primary" icon="person_add" :href="route('employees.create')">
                Tambah Karyawan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Pencarian & Filter --}}
    <div class="js-card">
        <form method="GET" action="{{ route('employees.index') }}" class="js-filter-bar">
            <div class="js-filter-search js-input-wrap">
                <span class="material-symbols-outlined js-icon-18 js-input-icon">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama karyawan, nomor telepon, atau alamat..."
                    aria-label="Cari data karyawan"
                    class="js-input has-icon"
                >
            </div>

            <div>
                <select name="status" aria-label="Filter status karyawan" class="js-select js-select-auto">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <x-button type="submit" variant="secondary" icon="filter_list">Cari</x-button>

            @if ($search !== '' || $statusFilter !== '')
                <x-button variant="secondary" icon="restart_alt" :href="route('employees.index')">Reset</x-button>
            @endif
        </form>
    </div>

    {{-- Tabel Data Karyawan --}}
    <div class="js-card js-card-flush">
        @if ($employees->isEmpty())
            <div class="js-p-card">
                <x-empty-state
                    icon="group_off"
                    title="Belum ada data karyawan"
                    :description="$search !== '' || $statusFilter !== ''
                        ? 'Tidak ada data karyawan yang sesuai dengan filter pencarian.'
                        : 'Tambahkan data karyawan pertama untuk mulai menugaskan ke event.'"
                >
                    <x-slot:action>
                        <x-button variant="primary" icon="person_add" :href="route('employees.create')">Tambah Karyawan</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th>Nama Karyawan</th>
                        <th>Nomor Telepon</th>
                        <th>Status</th>
                        <th class="js-text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($employees as $employee)
                    @php
                        $empParts = preg_split('/\s+/', trim($employee->name)) ?: [];
                        $empInitials = strtoupper(collect($empParts)->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode(''));
                    @endphp
                    <tr>
                        <td>
                            <div class="js-person-cell">
                                <span class="js-avatar js-avatar-sm js-avatar-soft">{{ $empInitials ?: 'KR' }}</span>
                                <div>
                                    <div class="js-font-bold">{{ $employee->name }}</div>
                                    @if ($employee->user)
                                        <div class="js-field-help">
                                            Akun: {{ $employee->user->username ?: $employee->user->email }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $employee->phone }}</td>
                        <td>
                            <x-badge :variant="$employee->status === 'aktif' ? 'success' : 'warning'">
                                {{ ucfirst($employee->status) }}
                            </x-badge>
                        </td>
                        <td class="js-text-right">
                            <div class="js-action-group">
                                <x-button
                                    variant="secondary"
                                    size="sm"
                                    icon="visibility"
                                    :href="route('employees.show', $employee)"
                                >
                                    Detail
                                </x-button>

                                <x-button
                                    variant="edit"
                                    size="sm"
                                    icon="edit"
                                    :href="route('employees.edit', $employee)"
                                >
                                    Edit
                                </x-button>

                                <x-button
                                    variant="outline-danger"
                                    size="sm"
                                    icon="delete"
                                    data-confirm-delete
                                    :data-action="route('employees.destroy', $employee)"
                                    :data-message="'Apakah Anda yakin ingin menghapus data karyawan '.$employee->name.'?'"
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
                    Menampilkan {{ $employees->firstItem() }}–{{ $employees->lastItem() }} dari {{ $employees->total() }} karyawan
                </span>

                @if ($employees->hasPages())
                    <div class="js-pagination">
                        @if ($employees->onFirstPage())
                            <span class="js-page-link is-disabled">&laquo;</span>
                        @else
                            <a href="{{ $employees->previousPageUrl() }}" class="js-page-link">&laquo;</a>
                        @endif

                        @foreach ($employees->getUrlRange(1, $employees->lastPage()) as $page => $url)
                            <a
                                href="{{ $url }}"
                                class="js-page-link {{ $page === $employees->currentPage() ? 'is-active' : '' }}"
                            >
                                {{ $page }}
                            </a>
                        @endforeach

                        @if ($employees->hasMorePages())
                            <a href="{{ $employees->nextPageUrl() }}" class="js-page-link">&raquo;</a>
                        @else
                            <span class="js-page-link is-disabled">&raquo;</span>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
