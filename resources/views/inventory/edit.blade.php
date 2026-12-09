@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Edit Barang')
@section('page-title', strtoupper(auth()->user()->role).' - Edit Barang')

@section('content')
    @include('inventory._form', ['inventory' => $inventory])
@endsection
