@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Tambah Barang')
@section('page-title', strtoupper(auth()->user()->role).' - Tambah Barang')

@section('content')
    @include('inventory._form')
@endsection
