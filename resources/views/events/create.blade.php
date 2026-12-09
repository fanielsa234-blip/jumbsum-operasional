@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Tambah Event')
@section('page-title', strtoupper(auth()->user()->role).' - Tambah Event')

@section('content')
    @include('events._form')
@endsection
