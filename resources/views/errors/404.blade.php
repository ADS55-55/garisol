@extends('layouts.error')

@section('code', '404')
@section('title', 'Not found')
@section('message', 'That page or record is missing — it may have been moved, or the link is out of date.')
@section('action')
    <a href="{{ route('dashboard') }}" class="gr-btn primary">Back to home</a>
@endsection
