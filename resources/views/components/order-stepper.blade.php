@php
    $stepLabels = ['Draft', 'Pending', 'Approved', 'Dispatched', 'Invoiced', 'Closed'];
    $stepIndex = match ($order->status) {
        \App\Enums\SalesOrderStatus::DRAFT => 0,
        \App\Enums\SalesOrderStatus::PENDING_APPROVAL => 1,
        \App\Enums\SalesOrderStatus::APPROVED => 2,
        \App\Enums\SalesOrderStatus::PARTIALLY_DISPATCHED,
        \App\Enums\SalesOrderStatus::DISPATCHED => 3,
        \App\Enums\SalesOrderStatus::INVOICED => 4,
        \App\Enums\SalesOrderStatus::CLOSED => 5,
        default => -1,
    };
@endphp

<div class="gr-order-stepper" title="{{ $order->status?->value }}">
    @foreach ($stepLabels as $i => $label)
        @php
            $done = $stepIndex > $i;
            $current = $stepIndex === $i;
            $cancelled = $order->status === \App\Enums\SalesOrderStatus::CANCELLED;
        @endphp
        <span class="gr-order-step {{ $done ? 'done' : '' }} {{ $current && ! $cancelled ? 'current' : '' }} {{ $cancelled ? 'cancelled' : '' }}" title="{{ $label }}">
            <i></i>
        </span>
        @if ($i < count($stepLabels) - 1)
            <span class="gr-order-step-line {{ $done ? 'done' : '' }}"></span>
        @endif
    @endforeach
</div>
