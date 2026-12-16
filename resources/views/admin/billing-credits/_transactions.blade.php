@php($B = \App\Services\Billing\MonthlyBundle::class)
<div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Date</th><th>What it was for</th><th>Type</th><th class="text-end">Credits</th><th class="text-end">Included / bought after</th></tr></thead><tbody>
@forelse($transactions as $tx)
    @php($units = $tx->units !== null ? (int) $tx->units : (int) $tx->credits * 100)
    <tr><td class="text-nowrap">{{ \App\Support\IndiaTime::show($tx->created_at) }}</td>
        <td>{{ $tx->description ?: Illuminate\Support\Str::headline($tx->transaction_type ?? 'transaction') }}<small class="d-block text-muted">{{ Illuminate\Support\Str::headline($tx->reference_type ?? '') }} {{ $tx->reference_id }}@if(($tx->quantity ?? 1) > 1 && $tx->rate_units) · {{ $tx->quantity }} × {{ $B::credits((int) $tx->rate_units) }}@endif</small></td>
        <td><span class="badge bg-{{ $tx->direction === 'credit' ? 'success' : ($tx->transaction_type === 'allowance_expired' ? 'secondary' : 'danger') }}">{{ $tx->direction === 'credit' ? 'Added' : ($tx->transaction_type === 'allowance_expired' ? 'Expired' : 'Used') }}</span></td>
        <td class="text-end">{{ $tx->direction === 'credit' ? '+' : '−' }}{{ $B::credits($units) }}</td>
        <td class="text-end text-nowrap">@if($tx->included_after !== null){{ $B::credits((int) $tx->included_after) }} / {{ $B::credits((int) $tx->purchased_after) }}@else{{ number_format($tx->balance_after) }}@endif</td></tr>
@empty<tr><td colspan="5" class="text-center text-muted py-4">No credits were added or used yet.</td></tr>@endforelse
</tbody></table></div>
