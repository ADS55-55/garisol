@if ($customer->grade)
    <span class="gr-pill grade-{{ strtolower($customer->grade->code) }}">{{ $customer->grade->code }}</span>
    @if ($customer->grade_locked)
        <span class="gr-pill grade-manual">Manual</span>
    @endif
@endif
