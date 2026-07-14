@props(['paginator'])
@if ($paginator->hasPages() || $paginator->total() > 0)
    <div class="gr-pagination">
        <div>
            Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
        </div>
        <div>{{ $paginator->links() }}</div>
    </div>
@endif
