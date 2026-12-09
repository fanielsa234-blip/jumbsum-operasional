@extends('layouts.app')

@section('title', 'KARYAWAN - Detail Event')
@section('page-title', 'KARYAWAN - Detail Event')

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
        eyebrow="Detail Event Saya"
        eyebrow-icon="event_available"
        :title="$event->event_name"
        subtitle="Informasi jadwal, lokasi, dan rekan karyawan yang bertugas pada event ini."
    >
        <x-slot:actions>
            <x-badge :variant="$statusVariant">{{ ucfirst($event->status) }}</x-badge>
            <x-button variant="secondary" icon="arrow_back" :href="route('events.index')">Kembali ke Event Saya</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-section-card
        title="Informasi Pelaksanaan"
        subtitle="Detail jadwal dan catatan operasional event."
        icon="event_note"
    >
        <div class="js-grid js-grid-2">
            <div class="js-subcard">
                <p class="js-stat-label">Tanggal</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $event->formattedDateRange() }}</p>
            </div>

            <div class="js-subcard">
                <p class="js-stat-label">Lokasi</p>
                <p class="js-font-bold js-mt-1 js-mb-0">{{ $event->location }}</p>
            </div>
        </div>

        <div class="js-subcard">
            <p class="js-stat-label">Deskripsi / Informasi Tambahan</p>
            <p class="js-mt-1 js-mb-0">
                {{ $event->description ?: 'Tidak ada catatan operasional tambahan.' }}
            </p>
        </div>
    </x-section-card>

    <x-section-card
        title="Daftar Karyawan yang Bertugas"
        subtitle="Tim operasional yang ditugaskan pada event ini."
        icon="groups"
        icon-variant="secondary"
        :pill="$event->employees->count().' Karyawan'"
    >
        @foreach ($event->employees as $assigned)
            <div class="js-event-item">
                <span class="js-font-bold">
                    {{ $assigned->name }}
                    @if ($assigned->id === $employee->id)
                        <x-badge variant="primary">Saya</x-badge>
                    @endif
                </span>
                <span class="js-field-help">{{ $assigned->phone }}</span>
            </div>
        @endforeach
    </x-section-card>
@endsection
