<a class="rpt-card" href="{{ route('reports.show', $report['key']) }}">
    <div class="t"><i data-lucide="{{ $meta['icon'] }}"></i>{{ $report['title'] }}</div>
    <div class="q">{{ $report['question'] }}</div>
    <div class="ft">
        <span class="gr-pill">{{ $meta['label'] }}</span>
        @if (in_array($report['key'], $scheduled, true))
            <span class="rpt-sch">Scheduled</span>
        @endif
    </div>
</a>
