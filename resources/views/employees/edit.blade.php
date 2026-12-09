@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Edit Karyawan')
@section('page-title', strtoupper(auth()->user()->role).' - Edit Karyawan')

@section('content')
    @include('employees._form', ['employee' => $employee])
@endsection
