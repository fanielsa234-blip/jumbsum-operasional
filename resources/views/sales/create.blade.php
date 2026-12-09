@extends('layouts.app')

@section('title', strtoupper($user->role).' - '.($user->isKaryawan() ? 'Pencatatan Penjualan' : 'Tambah Data Penjualan'))
@section('page-title', strtoupper($user->role).' - '.($user->isKaryawan() ? 'Pencatatan Penjualan' : 'Tambah Data Penjualan'))

@section('content')
    @include('sales._form')
@endsection
