@extends('layouts.admin')
@section('content')
<x-page-header title="User Permission Overrides" subtitle="Apply explicit grants or denials at business or branch scope" :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Overrides' => '#']" />
<div class="card card-custom border-0 shadow-sm rounded-3 p-4">
<form method="POST" action="{{ route('admin.team-access.user-permission-overrides.update', $userId) }}">
@csrf @method('PUT')
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Permission</th><th>Module</th><th>Policy</th><th>Scope</th></tr></thead><tbody>
@forelse($permissions as $index => $perm)
@php($current = $overrides->first(fn($item) => $item->permission_id == $perm->id))
<tr><td><input type="hidden" name="overrides[{{ $index }}][permission_id]" value="{{ $perm->id }}"><strong>{{ $perm->name }}</strong><div class="small text-muted">{{ $perm->code }}</div></td><td>{{ $perm->module }}</td><td><select name="overrides[{{ $index }}][effect]" class="form-select form-select-sm"><option value="inherit" @selected(!$current)>Inherit role</option><option value="allow" @selected(($current->effect ?? null) === 'allow')>Explicit grant</option><option value="deny" @selected(($current->effect ?? null) === 'deny')>Explicit deny</option></select></td><td><select name="overrides[{{ $index }}][branch_id]" class="form-select form-select-sm"><option value="">Whole business</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(($current->branch_id ?? null) == $branch->id)>{{ $branch->name }}</option>@endforeach</select></td></tr>
@empty<tr><td colspan="4" class="text-center text-muted">No permissions available.</td></tr>@endforelse
</tbody></table></div><button class="btn btn-navy" type="submit">Save Overrides</button>
</form></div>
@endsection