@extends('layouts.app')

@section('title', 'KARYAWAN - Event Saya')
@section('page-title', 'KARYAWAN - Event Saya')

@section('content')
    <x-page-header
        eyebrow="Operasional Lapangan"
        eyebrow-icon="event"
        title="Daftar Event Saya"
        subtitle="Karyawan hanya dapat melihat event yang ditugaskan kepadanya."
    />

    @if (! $employee)
        <div class="js-card">
            <x-empty-state
                icon="link_off"
                title="Akun Belum Terhubung ke Data Karyawan"
                description="Silakan hubungi Admin untuk menautkan akun login Anda dengan profil data karyawan agar jadwal event muncul."
            />
        </div>
    @elseif ($events->isEmpty())
        <div class="js-card">
            <x-empty-state
                icon="event_busy"
                title="Belum Ada Penugasan Event"
                description="Anda belum mendapatkan penugasan event saat ini. Jadwal dan lokasi akan tampil di sini setelah ditugaskan oleh Owner/Admin."
            />
        </div>
    @else
        <div class="js-stack">
            @foreach ($events as $event)
                @php
                    $statusVariant = match ($event->status) {
                        'berlangsung' => 'primary',
                        'selesai' => 'success',
                        'dibatalkan' => 'danger',
                        default => 'neutral',
                    };
                @endphp
                <x-section-card
                    :title="$event->event_name"
                    subtitle="Penugasan event operasional"
                    icon="event_available"
                >
                    <x-slot:headerRight>
                        <x-badge :variant="$statusVariant">{{ ucfirst($event->status) }}</x-badge>
                    </x-slot:headerRight>

                    <div class="js-grid js-grid-3 js-grid-center">
                        <div class="js-subcard">
                            <p class="js-stat-label">Tanggal Event</p>
                            <p class="js-font-bold js-mt-1 js-mb-0">{{ $event->formattedDateRange() }}</p>
                        </div>

                        <div class="js-subcard">
                            <p class="js-stat-label">Lokasi Event</p>
                            <p class="js-font-bold js-mt-1 js-mb-0">{{ $event->location }}</p>
                        </div>

                        <div class="js-text-right">
                            <x-button variant="primary" icon="arrow_forward" :href="route('events.show', $event)">
                                Lihat Detail
                            </x-button>
                        </div>
                    </div>
                </x-section-card>
            @endforeach
        </div>

        @if ($events->hasPages())
            <div class="js-card">
                <div class="js-row-between">
                    <span class="js-field-help">
                        Menampilkan {{ $events->firstItem() }}–{{ $events->lastItem() }} dari {{ $events->total() }} event
                    </span>
                    <div class="js-pagination">
                        @if ($events->onFirstPage())
                            <span class="js-page-link is-disabled">&laquo;</span>
                        @else
                            <a href="{{ $events->previousPageUrl() }}" class="js-page-link">&laquo;</a>
                        @endif

                        @foreach ($events->getUrlRange(1, $events->lastPage()) as $page => $url)
                            <a
                                href="{{ $url }}"
                                class="js-page-link {{ $page === $events->currentPage() ? 'is-active' : '' }}"
                            >
                                {{ $page }}
                            </a>
                        @endforeach

                        @if ($events->hasMorePages())
                            <a href="{{ $events->nextPageUrl() }}" class="js-page-link">&raquo;</a>
                        @else
                            <span class="js-page-link is-disabled">&raquo;</span>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    @endif
@endsection
