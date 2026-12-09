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
                <p class="gr-subheading">This module is coming soon.</p>
                @if (! empty($description))
                    <p class="gr-quiet" style="max-width:460px;margin:0 auto 16px;font-size:13.5px;line-height:1.6">{{ $description }}</p>
                @endif
                <span class="gr-pill warn">UI READY · WORKFLOW PENDING</span>
            </div>
        </div>
    </section>
@endsection
