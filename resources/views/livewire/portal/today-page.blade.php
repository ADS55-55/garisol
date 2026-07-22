<section class="portal-today">
    @if (session('portal_flash'))
        <div class="gr-flash portal-toast">{{ session('portal_flash') }}</div>
    @endif

    <div class="portal-fork portal-fork--stage">
        <div class="portal-fork-grid">
            <a href="{{ route('portal.meet-new') }}" class="portal-fork-card portal-fork-card--new" wire:navigate>
                <span class="portal-fork-icon"><i data-lucide="user-plus"></i></span>
                <span class="portal-fork-title">Meet a new person</span>
                <span class="portal-fork-copy">Prospect not on the books yet</span>
            </a>
            <a href="{{ route('portal.customers') }}" class="portal-fork-card portal-fork-card--existing" wire:navigate>
                <span class="portal-fork-icon"><i data-lucide="building-2"></i></span>
                <span class="portal-fork-title">Existing customer</span>
                <span class="portal-fork-copy">Someone you already sell to</span>
            </a>
        </div>
    </div>
</section>
