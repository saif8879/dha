@extends('admin-panel.layout')
@section('title', 'WhatsApp KYC')
@section('content')
<h1>WhatsApp KYC</h1>
<p>Businesses send their registration and ID documents here before they may connect Official WhatsApp (Meta Cloud API). Check that the documents are real, belong to the business and match the registered name, then approve. A rejection note goes straight to the business owner.</p>
@if(session('success'))<p class="success" role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
<div class="kpi-wa-grid" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:20px">
    @foreach(['pending' => 'Waiting for a check', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
    <a class="card" style="text-decoration:none" href="{{ route('platform-admin.whatsapp-kyc.index', ['status' => $key]) }}"><div style="font-size:12px;color:#64748b">{{ $label }}</div><div style="font-size:26px;font-weight:800">{{ $stats[$key] }}</div></a>
    @endforeach
</div>
<form class="filter" method="GET" action="{{ route('platform-admin.whatsapp-kyc.index') }}">
    <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Business, legal name, GST or phone">
    <select class="input" name="status">@foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $value => $label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach</select>
    <button type="submit" class="btn">Filter</button>
</form>
<div class="card table-wrap">
<table>
<thead><tr><th>Business</th><th>Legal name and registration</th><th>Contact</th><th>Documents</th><th>Sent</th><th>Status</th><th>Decision</th></tr></thead>
<tbody>
@forelse($requests as $row)
<tr>
    <td><a href="{{ route('platform-admin.businesses.show', $row->business_public_id) }}">{{ $row->business_name }}</a><div style="font-size:12px;color:#64748b">by {{ $row->submitter_name }} {{ $row->submitter_email ? '· '.$row->submitter_email : '' }}</div></td>
    <td><b>{{ $row->legal_name }}</b><div style="font-size:12px;color:#64748b">{{ $row->business_type }} {{ $row->registration_number ? '· '.$row->registration_number : '' }}</div>@if($row->website)<div style="font-size:12px"><a href="{{ str_starts_with($row->website, 'http') ? $row->website : 'https://'.$row->website }}" target="_blank" rel="noopener noreferrer nofollow">{{ $row->website }}</a></div>@endif @if($row->address)<div style="font-size:12px;color:#64748b">{{ $row->address }}</div>@endif</td>
    <td>{{ $row->contact_name }}<div style="font-size:12px;color:#64748b">{{ $row->contact_phone }}</div>@if($row->notes)<div style="font-size:12px;margin-top:4px"><i>“{{ $row->notes }}”</i></div>@endif</td>
    <td>@foreach($row->documents ?? [] as $index => $document)<div style="font-size:12px"><a href="{{ route('platform-admin.whatsapp-kyc.document', [$row->public_id, $index]) }}">{{ $documentTypes[$document['type']] ?? $document['type'] }}</a> <span style="color:#64748b">({{ strtoupper(pathinfo($document['path'], PATHINFO_EXTENSION)) }}, {{ number_format(($document['size'] ?? 0) / 1024) }} KB)</span></div>@endforeach</td>
    <td style="font-size:12px">{{ optional($row->submitted_at)->format('d M Y H:i') }}</td>
    <td><span class="badge {{ $row->status === 'approved' ? 'active' : ($row->status === 'rejected' ? 'failed' : '') }}">{{ ucfirst($row->status) }}</span>@if($row->status !== 'pending')<div style="font-size:12px;color:#64748b">{{ $row->reviewer_name }} · {{ optional($row->reviewed_at)->format('d M Y') }}</div>@if($row->review_note)<div style="font-size:12px">{{ $row->review_note }}</div>@endif @endif</td>
    <td>
        @if($row->status === 'pending')
        <form method="POST" action="{{ route('platform-admin.whatsapp-kyc.decide', $row->public_id) }}" style="display:grid;gap:6px;min-width:220px">
            @csrf
            <textarea class="input" name="note" rows="2" maxlength="1000" placeholder="Note for the business (needed to reject)"></textarea>
            <div style="display:flex;gap:6px"><button class="btn" name="decision" value="approved" onclick="return confirm('Approve this business for Official WhatsApp?')">Approve</button><button class="btn danger" name="decision" value="rejected" onclick="return confirm('Reject and send the note to the business?')">Reject</button></div>
        </form>
        @else
        <span style="font-size:12px;color:#64748b">Decided</span>
        @endif
    </td>
</tr>
@empty
<tr><td colspan="7" style="text-align:center;color:#64748b;padding:24px">No KYC requests {{ $status === 'all' ? '' : 'with status "'.$status.'"' }}.</td></tr>
@endforelse
</tbody>
</table>
</div>
<div style="margin-top:12px">{{ $requests->links() }}</div>
@endsection
