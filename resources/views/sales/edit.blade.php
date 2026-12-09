@extends('layouts.app')

@section('title', strtoupper($user->role).' - Edit Data Penjualan')
@section('page-title', strtoupper($user->role).' - Edit Data Penjualan')

@section('content')
    @include('sales._form', ['sale' => $sale])
@endsection
