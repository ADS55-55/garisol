@extends('layouts.garrisol')

@section('title', $title)
@section('breadcrumb', $title)

@section('content')
    <section class="gr-content">
        <div style="min-height:60vh;display:grid;place-items:center;text-align:center">
            <div>
                <div class="gr-avatar" style="width:64px;height:64px;margin:0 auto 18px">
                    <i data-lucide="panels-top-left" style="width:26px;height:26px"></i>
                </div>
                <h1 class="gr-heading">{{ $title }}</h1>
                <p class="gr-subheading">Shell ready. Business workflow and Livewire tables will connect here next.</p>
                <span class="gr-pill warn">UI READY · WORKFLOW PENDING</span>
            </div>
        </div>
    </section>
@endsection
