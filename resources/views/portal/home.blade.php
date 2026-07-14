@extends('layouts.garrisol')

@section('title', 'My Portal')
@section('breadcrumb', 'My Portal')

@section('content')
    <section class="gr-content">
        <h1 class="gr-heading">Field portal</h1>
        <p class="gr-subheading">Your owned customers, visits, and orders. Full portal workflows land in Prompt 11.</p>
        <div class="gr-card">
            <div class="gr-section-title">Signed in as {{ auth()->user()->name }}</div>
            <p class="gr-muted" style="margin:0">Role: {{ auth()->user()->user_type?->value }} · access is scoped to your own records.</p>
        </div>
    </section>
@endsection
