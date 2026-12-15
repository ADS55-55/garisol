<section class="gr-content">
    <h1 class="gr-heading">Masters</h1>
    <p class="gr-subheading">Reference data every workspace reads. Open a card to manage it on its own page.</p>

    @foreach ($cards->groupBy('group') as $group => $groupCards)
        <h2 class="gr-section-title" style="margin-top:22px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--quiet)">{{ $group }}</h2>
        <div class="gr-master-grid">
            @foreach ($groupCards as $card)
                <a href="{{ $card['url'] }}" class="gr-master-card">
                    <span class="gr-master-icon"><i data-lucide="{{ $card['icon'] }}"></i></span>
                    <span class="gr-master-title">{{ $card['label'] }}</span>
                    <span class="gr-master-desc">{{ $card['description'] }}</span>
                    <span class="gr-master-meta"><b>{{ number_format($card['count']) }}</b>{{ $card['count_label'] }}</span>
                </a>
            @endforeach
        </div>
    @endforeach
</section>
