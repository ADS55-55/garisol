@props(['active' => 'inward'])
<nav class="gi-dock" aria-label="Inventory">
    <a href="{{ route('inv.inward', ['view' => 'form']) }}" class="{{ $active === 'inward' ? 'on' : '' }}">New inward</a>
    <a href="{{ route('inv.inward', ['view' => 'log']) }}" class="{{ $active === 'log' ? 'on' : '' }}">Inward log</a>
    <a href="{{ route('inv.stock') }}" class="{{ $active === 'stock' ? 'on' : '' }}">Current stock</a>
    <a href="{{ route('inv.quarantine') }}" class="{{ $active === 'quarantine' ? 'on' : '' }}">Quarantine</a>
    <a href="{{ route('inv.batches') }}" class="{{ $active === 'batches' ? 'on' : '' }}">Batches</a>
</nav>
