@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Detail Event')
@section('page-title', strtoupper(auth()->user()->role).' - Detail Event')

@section('content')
    @php
        $statusVariant = match ($event->status) {
            'berlangsung' => 'primary',
            'selesai' => 'success',
            'dibatalkan' => 'danger',
            default => 'neutral',
        };
    @endphp

    <x-page-header
        eyebrow="Manajemen Operasional"
        eyebrow-icon="event"
        :title="$event->event_name"
        subtitle="Informasi detail jadwal, lokasi, ringkasan penjualan, dan karyawan yang ditugaskan."
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow_back" :href="route('events.index')">Kembali</x-button>
            <x-button variant="edit" icon="edit" :href="route('events.edit', $event)">Edit</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="js-grid js-grid-2">
        {{-- Informasi Event --}}
        <x-section-card
            title="Informasi Event"
            subtitle="Jadwal dan lokasi pelaksanaan."
            icon="event_note"
        >
            <x-slot:headerRight>
                <x-badge :variant="$statusVariant">{{ ucfirst($event->status) }}</x-badge>
            </x-slot:headerRight>

            <div class="js-grid js-grid-2">
                <div class="js-subcard">
                    <p class="js-stat-label">Tanggal Event</p>
                    <p class="js-font-bold js-mt-1 js-mb-0">{{ $event->formattedDateRange() }}</p>
                </div>

                <div class="js-subcard">
                    <p class="js-stat-label">Lokasi Event</p>
                    <p class="js-font-bold js-mt-1 js-mb-0">{{ $event->location }}</p>
                </div>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Deskripsi</p>
                <p class="js-mt-1 js-mb-0">
                    {{ $event->description ?: 'Tidak ada catatan tambahan untuk event ini.' }}
                </p>
            </div>
        </x-section-card>

        {{-- Ringkasan Penjualan Event --}}
        <x-section-card
            title="Ringkasan Penjualan Event"
            subtitle="Akumulasi transaksi penjualan pada event ini."
            icon="point_of_sale"
            icon-variant="secondary"
        >
            <x-slot:headerRight>
                <x-button variant="secondary" size="sm" icon="arrow_forward" :href="route('sales.index', ['event_id' => $event->id])">
                    Lihat Rincian
                </x-button>
            </x-slot:headerRight>
            <div class="js-divider-list">
                <div class="js-divider-row">
                    <span class="js-text-muted">Total Transaksi:</span>
                    <span class="js-font-bold">{{ $totalTransactions }} Transaksi</span>
                </div>

                <div class="js-divider-row">
                    <span class="js-text-muted">Porsi Terjual:</span>
                    <span class="js-font-bold">{{ number_format($totalPortions, 0, ',', '.') }} Porsi</span>
                </div>

                <div class="js-divider-row">
                    <span class="js-text-muted">Total Pendapatan:</span>
                    <span class="js-font-bold">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
                </div>
            </div>
        </x-section-card>
    </div>

    {{-- Daftar Karyawan yang Ditugaskan --}}
    <div class="js-card js-card-flush">
        <div class="js-card-header">
            <div class="js-section-header-left">
                <span class="js-icon-box">
                    <span class="material-symbols-outlined js-icon-18">groups</span>
                </span>
                <div>
                    <h3 class="js-section-title">Daftar Karyawan yang Ditugaskan</h3>
                    <p class="js-section-subtitle">Personel yang bertugas pada event ini</p>
                </div>
            </div>
            <x-badge variant="neutral">{{ $event->employees->count() }} Karyawan</x-badge>
        </div>

        @if ($event->employees->isEmpty())
            <div class="js-p-card">
                <x-empty-state
                    icon="group_off"
                    title="Belum ada karyawan yang ditugaskan"
                    description="Edit event ini untuk menugaskan satu atau lebih karyawan."
                >
                    <x-slot:action>
                        <x-button variant="edit" icon="edit" :href="route('events.edit', $event)">Tugaskan Karyawan</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th>Nama Karyawan</th>
                        <th>Nomor Telepon</th>
                        <th>Status Karyawan</th>
                    </tr>
                </x-slot:head>

                @foreach ($event->employees as $emp)
                    @php
                        $empParts = preg_split('/\s+/', trim($emp->name)) ?: [];
                        $empInitials = strtoupper(collect($empParts)->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode(''));
                    @endphp
                    <tr>
                        <td>
                            <div class="js-person-cell">
                                <span class="js-avatar js-avatar-sm js-avatar-soft">{{ $empInitials ?: 'KR' }}</span>
                                <span class="js-font-bold">{{ $emp->name }}</span>
                            </div>
                        </td>
                        <td>{{ $emp->phone }}</td>
                        <td>
                            <x-badge :variant="$emp->status === 'aktif' ? 'success' : 'warning'">
                                {{ ucfirst($emp->status) }}
                            </x-badge>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>
@endsection
