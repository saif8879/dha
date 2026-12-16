@props([
    'headers' => [],
    'rows' => [],
    'paginator' => null
])

<div class="card card-custom overflow-hidden">
    <div class="table-responsive" tabindex="0" role="region" aria-label="Scrollable records table">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light border-bottom">
                <tr>
                    @foreach($headers as $header)
                        <th scope="col" class="py-3 px-3 text-secondary text-uppercase fs-7 fw-bold {{ in_array($header, ['Actions', 'Action']) ? 'text-end pe-4' : '' }}" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                            {{ $header }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y">
                @if((is_countable($rows) ? count($rows) : 0) > 0)
                    {{ $slot }}
                @else
                    <tr>
                        <td colspan="{{ count($headers) ?: 1 }}" class="dn-empty-cell">
                            <div class="dn-empty" role="status">
                                <span class="dn-empty-icon" aria-hidden="true"><i class="bi bi-inbox"></i></span>
                                <p class="dn-empty-title">No records found.</p>
                                <p class="dn-empty-hint">{{ request()->query() ? 'Try clearing the filters or searching for something else.' : 'Records will show here as soon as they are added.' }}</p>
                            </div>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    @if($paginator && method_exists($paginator, 'total'))
        <div class="card-footer dn-table-footer">
            <span>Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ number_format($paginator->total()) }} records</span>
            {{ $paginator->links(null, ['summary' => false]) }}
        </div>
    @elseif($paginator && $paginator->hasPages())
        <div class="card-footer dn-table-footer">{{ $paginator->links() }}</div>
    @endif
</div>
