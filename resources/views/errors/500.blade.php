@extends('layouts.error')

@section('code', '500')
@section('title', 'Something went wrong')
@section('message', 'Garrisol hit an unexpected error. The team has been alerted via logs — try again in a moment.')
@section('action')
    <a href="{{ route('dashboard') }}" class="gr-btn primary">Back to home</a>
@endsection
