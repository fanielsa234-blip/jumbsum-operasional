@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Tambah Karyawan')
@section('page-title', strtoupper(auth()->user()->role).' - Tambah Karyawan')

@section('content')
    @include('employees._form')
@endsection
