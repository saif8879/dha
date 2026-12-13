<div class="card card-custom p-4 h-100">
    <h2 class="h6 fw-bold text-navy mb-3">{{ $title }}</h2>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th class="text-end">Leads</th><th class="text-end">Open</th><th class="text-end">Won</th><th class="text-end">Lost</th><th class="text-end">Conversion</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr><td>{{ $row->label }}</td><td class="text-end">{{ $row->total }}</td><td class="text-end">{{ $row->open }}</td><td class="text-end">{{ $row->won }}</td><td class="text-end">{{ $row->lost }}</td><td class="text-end">{{ $row->rate }}%</td></tr>
        @empty
            <tr><td colspan="6" class="text-muted">No leads in this period.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
