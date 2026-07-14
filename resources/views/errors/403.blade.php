@extends('layouts.error')

@section('code', '403')
@section('title', 'Access denied')
@section('message', 'You do not have permission to view this page. If you need access, ask an Admin to update your role.')
@section('action')
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}" class="gr-btn primary">Go back</a>
@endsection
