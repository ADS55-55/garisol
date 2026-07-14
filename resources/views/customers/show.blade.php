@extends('layouts.garrisol')

@section('title', $customer->name)
@section('breadcrumb', $customer->customer_code)

@section('content')
    <section class="gr-content">
        <h1 class="gr-heading">{{ $customer->name }}</h1>
        <p class="gr-subheading">{{ $customer->customer_code }} · {{ $customer->city }} · Owner #{{ $customer->owner_id }}</p>
        <div class="gr-card">
            <div class="gr-kpi-label">Credit limit</div>
            <div class="gr-kpi-value" style="font-size:24px">{{ format_inr($customer->credit_limit) }}</div>
        </div>
    </section>
@endsection
