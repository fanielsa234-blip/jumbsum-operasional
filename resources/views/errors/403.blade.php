@extends('layouts.app')

@section('title', 'Akses Ditolak')
@section('page-title', 'Akses Ditolak (403)')

@section('content')
    <div class="js-card js-text-center js-stack js-center-box">
        <div>
            <x-badge variant="danger" icon="gpp_bad">403 — Akses Ditolak</x-badge>
            <h2 class="js-page-header-title js-mt-3">Anda tidak memiliki izin akses</h2>
            <p class="js-page-header-subtitle js-mt-2">
                Halaman yang Anda tuju hanya dapat diakses oleh peran pengguna tertentu.
            </p>
        </div>
        <div>
            <x-button variant="primary" icon="arrow_back" :href="route('dashboard')">Kembali ke Dashboard</x-button>
        </div>
    </div>
@endsection
