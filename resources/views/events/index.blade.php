@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Pengelolaan Event')
@section('page-title', strtoupper(auth()->user()->role).' - Pengelolaan Event')

@section('content')
    <x-page-header
        eyebrow="Manajemen Operasional"
        eyebrow-icon="event"
        title="Data Event"
        subtitle="Kelola jadwal event, lokasi, status penugasan, dan aksi event."
    >
        <x-slot:actions>
            <x-button variant="primary" icon="add_circle" :href="route('events.create')">
                Tambah Event
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Pencarian & Filter --}}
    <div class="js-card">
        <form method="GET" action="{{ route('events.index') }}" class="js-filter-bar">
            <div class="js-filter-search js-input-wrap">
                <span class="material-symbols-outlined js-icon-18 js-input-icon">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama event atau lokasi..."
                    aria-label="Cari data event"
                    class="js-input has-icon"
                >
            </div>

            <div>
                <input
                    type="date"
                    name="date"
                    value="{{ $dateFilter }}"
                    aria-label="Filter tanggal event"
                    class="js-input js-select-auto"
                >
            </div>

            <div>
                <select name="status" aria-label="Filter status event" class="js-select js-select-auto">
                    <option value="">Semua Status</option>
                    <option value="terjadwal" @selected($statusFilter === 'terjadwal')>Terjadwal</option>
                    <option value="berlangsung" @selected($statusFilter === 'berlangsung')>Berlangsung</option>
                    <option value="selesai" @selected($statusFilter === 'selesai')>Selesai</option>
                    <option value="dibatalkan" @selected($statusFilter === 'dibatalkan')>Dibatalkan</option>
                </select>
            </div>

            <x-button type="submit" variant="secondary" icon="filter_list">Cari</x-button>

            @if ($search !== '' || $statusFilter !== '' || $dateFilter !== '')
                <x-button variant="secondary" icon="restart_alt" :href="route('events.index')">Reset</x-button>
            @endif
        </form>
    </div>

    {{-- Tabel Data Event --}}
    <div class="js-card js-card-flush">
        @if ($events->isEmpty())
            <div class="js-p-card">
                <x-empty-state
                    icon="event_busy"
                    title="Belum ada data event"
                    :description="$search !== '' || $statusFilter !== '' || $dateFilter !== ''
                        ? 'Tidak ada data event yang sesuai dengan filter pencarian.'
                        : 'Tambahkan event pertama dan tugaskan karyawan operasional.'"
                >
                    <x-slot:action>
                        <x-button variant="primary" icon="add_circle" :href="route('events.create')">Tambah Event</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th>Nama Event</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th class="js-text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($events as $event)
                    @php
                        $statusVariant = match ($event->status) {
                            'berlangsung' => 'primary',
                            'selesai' => 'success',
                            'dibatalkan' => 'danger',
                            default => 'neutral',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="js-font-bold">{{ $event->event_name }}</div>
                            <div class="js-field-help">
                                {{ $event->location }} &bull; {{ $event->employees_count }} Karyawan
                            </div>
                        </td>
                        <td>{{ $event->formattedDateRange() }}</td>
                        <td>
                            <x-badge :variant="$statusVariant">{{ ucfirst($event->status) }}</x-badge>
                        </td>
                        <td class="js-text-right">
                            <div class="js-action-group">
                                <x-button
                                    variant="secondary"
                                    size="sm"
                                    icon="visibility"
                                    :href="route('events.show', $event)"
                                >
                                    Detail
                                </x-button>

                                <x-button
                                    variant="edit"
                                    size="sm"
                                    icon="edit"
                                    :href="route('events.edit', $event)"
                                >
                                    Edit
                                </x-button>

                                <x-button
                                    variant="outline-danger"
                                    size="sm"
                                    icon="delete"
                                    data-confirm-delete
                                    :data-action="route('events.destroy', $event)"
                                    :data-message="'Apakah Anda yakin ingin menghapus event '.$event->event_name.'?'"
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
                    Menampilkan {{ $events->firstItem() }}–{{ $events->lastItem() }} dari {{ $events->total() }} event
                </span>

                @if ($events->hasPages())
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
                @endif
            </div>
        @endif
    </div>
@endsection
