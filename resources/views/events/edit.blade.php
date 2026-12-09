@extends('layouts.app')

@section('title', strtoupper(auth()->user()->role).' - Edit Event')
@section('page-title', strtoupper(auth()->user()->role).' - Edit Event')

@section('content')
    @include('events._form', ['event' => $event])
@endsection
