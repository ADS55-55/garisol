<section class="gr-content">
    <div class="pm-back-row">@include('partials.back-button')</div>

    <div class="ent-kpis">
        <div class="ent-kpi"><span class="gr-kpi-label">Vendors</span><b>{{ number_format($vendorCount) }}</b></div>
        <div class="ent-kpi"><span class="gr-kpi-label">Active</span><b>{{ number_format($activeCount) }}</b></div>
        <div class="ent-kpi"><span class="gr-kpi-label">Inactive</span><b>{{ number_format($inactiveCount) }}</b></div>
        <div class="ent-kpi"><span class="gr-kpi-label">On payment terms</span><b>{{ number_format($termsCount) }}</b></div>
    </div>

    <livewire:control.masters.suppliers-panel />
</section>
