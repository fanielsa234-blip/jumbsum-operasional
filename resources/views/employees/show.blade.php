@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Detail Karyawan')
@section('page-title', strtoupper(auth()->user()->role).' - Detail Karyawan')

@section('content')
    <x-page-header
        eyebrow="Manajemen SDM"
        eyebrow-icon="groups"
        :title="'Detail Karyawan: '.$employee->name"
        subtitle="Informasi profil pribadi dan riwayat penugasan event karyawan."
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow_back" :href="route('employees.index')">Kembali</x-button>
            <x-button variant="edit" icon="edit" :href="route('employees.edit', $employee)">Edit</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Informasi Pribadi Karyawan --}}
    <x-section-card
        title="Informasi Pribadi Karyawan"
        subtitle="Data master yang tersimpan di sistem."
        icon="badge"
    >
        <div class="js-grid js-grid-3">
            <div class="js-subcard">
                <p class="js-stat-label">Nama Lengkap</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $employee->name }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Nomor Telepon</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $employee->phone }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Status</p>
                <div class="js-mt-1">
                    <x-badge :variant="$employee->status === 'aktif' ? 'success' : 'warning'">
                        {{ ucfirst($employee->status) }}
                    </x-badge>
                </div>
            </div>
        </div>

        <div class="js-grid js-grid-2">
            <div class="js-subcard">
                <p class="js-stat-label">Alamat Tinggal</p>
                <p class="js-mt-1 js-mb-0">{{ $employee->address }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Akun Login Terhubung</p>
                <p class="js-mt-1 js-mb-0">
                    @if ($employee->user)
                        <span class="js-font-bold">{{ $employee->user->name }}</span>
                        <span class="js-field-help">({{ $employee->user->email }})</span>
                    @else
                        <span class="js-text-muted">Belum ditautkan ke akun login</span>
                    @endif
                </p>
            </div>
        </div>
    </x-section-card>

    {{-- Daftar Event yang Pernah atau Sedang Ditugaskan --}}
    <div class="js-card js-card-flush">
        <div class="js-card-header">
            <div class="js-section-header-left">
                <span class="js-icon-box js-icon-box-secondary">
                    <span class="material-symbols-outlined js-icon-18">event_note</span>
                </span>
                <div>
                    <h3 class="js-section-title">Daftar Event yang Pernah atau Sedang Ditugaskan</h3>
                    <p class="js-section-subtitle">Riwayat penugasan event operasional</p>
                </div>
            </div>
            <x-badge variant="neutral">{{ $employee->events->count() }} Event</x-badge>
        </div>

        @if ($employee->events->isEmpty())
            <div class="js-p-card">
                <x-empty-state
                    icon="event_busy"
                    title="Belum ada penugasan event"
                    description="Karyawan ini belum pernah ditugaskan pada event mana pun."
                />
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th>Nama Event</th>
                        <th>Jadwal Tanggal</th>
                        <th>Lokasi</th>
                        <th>Status Penugasan</th>
                    </tr>
                </x-slot:head>

                @foreach ($employee->events as $event)
                    <tr>
                        <td class="js-font-bold">{{ $event->event_name }}</td>
                        <td>{{ $event->formattedDateRange() }}</td>
                        <td>{{ $event->location }}</td>
                        <td>
                            <x-badge :variant="$event->status === 'selesai' ? 'neutral' : 'primary'">
                                {{ $event->status === 'selesai' ? 'Selesai' : 'Sedang Ditugaskan ('.ucfirst($event->status).')' }}
                            </x-badge>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>
@endsection
