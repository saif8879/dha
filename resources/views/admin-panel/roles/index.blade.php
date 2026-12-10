@extends('admin-panel.layout') @section('title','Roles') @section('content')
<h1 class="title">Roles & Permissions</h1><div class="subtitle">Business owners cannot alter common roles. Super Admin can safely update predefined employee access below; custom roles remain business or branch scoped.</div><form class="filter"><input class="input" name="q" value="{{ $q }}" placeholder="Search roles"><button class="btn">Search</button></form>
<div class="grid row2" style="margin-top:18px"><div class="card table-wrap"><b>Role registry</b><table><tr><th>Role</th><th>Scope</th><th>Permissions</th><th>Type</th></tr>@foreach($roles as $r)<tr><td><b>{{ $r->name }}</b><br><small>{{ $r->code }}</small></td><td>{{ $r->is_system?'All businesses':($r->branch_name?:$r->business_name) }}</td><td>{{ $r->permission_count }}</td><td><span class="badge {{ $r->is_system?'active':'' }}">{{ $r->is_system?'Fixed common':'Custom' }}</span></td></tr>@endforeach</table><div class="pagination">{{ $roles->links() }}</div></div>
<form class="card" method="post" action="{{ route('platform-admin.roles.store') }}">@csrf<b>Create scoped custom role</b><div class="field" style="margin-top:14px"><label>Role name</label><input class="input" name="name" required></div><div class="field"><label>Business</label><select id="role-business" name="business_id" required style="width:100%"><option value="">Select business</option>@foreach($businesses as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div><div class="field"><label>Scope</label><select id="role-scope" name="scope_type" style="width:100%"><option value="business">Business-wide</option><option value="branch">Specific branch</option></select></div><div class="field" id="branch-field" hidden><label>Branch</label><select id="role-branch" name="branch_id" style="width:100%"><option value="">Select branch</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" data-business="{{ $branch->business_id }}">{{ $branch->name }} � {{ $branch->code }}</option>@endforeach</select></div><div style="max-height:300px;overflow:auto;margin:12px 0">@foreach($permissions as $module=>$items)<b style="display:block;margin:9px 0 4px">{{ ucfirst(str_replace('_',' ',$module)) }}</b>@foreach($items as $p)<label style="display:inline-block;width:49%;font-size:12px;padding:4px"><input type="checkbox" name="permission_ids[]" value="{{ $p->id }}"> {{ $p->name }}</label>@endforeach @endforeach</div><div class="field"><label>Audit reason</label><input class="input" name="reason" minlength="10" maxlength="500" required placeholder="Why is this role required?"></div><button class="btn">Create custom role</button></form></div>
<script>const business=document.getElementById('role-business'),scope=document.getElementById('role-scope'),field=document.getElementById('branch-field'),branch=document.getElementById('role-branch');function sync(){field.hidden=scope.value!=='branch';[...branch.options].forEach((o,i)=>{if(i)o.hidden=o.dataset.business!==business.value});if(branch.selectedOptions[0]?.hidden)branch.value=''}business.addEventListener('change',sync);scope.addEventListener('change',sync);sync()</script>

<h2 style="margin-top:24px">Predefined employee role access</h2>
<p class="subtitle">These settings are stored in the database and apply to every current and future employee using the role.</p>
<div class="grid row2">
@foreach($systemEmployeeRoles as $systemRole)
<form class="card" method="post" action="{{ route('platform-admin.roles.system-permissions.update', $systemRole->id) }}">
@csrf @method('PUT')
<div class="split"><b>{{ $systemRole->name }}</b><span class="badge active">{{ $systemRole->code }}</span></div>
<div style="max-height:320px;overflow:auto;margin:12px 0">
@foreach($permissions as $module=>$items)
<b style="display:block;margin:9px 0 4px">{{ ucfirst(str_replace('_',' ',$module)) }}</b>
@foreach($items as $permission)
<label style="display:inline-block;width:49%;font-size:12px;padding:4px"><input type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" @checked(in_array((int) $permission->id, $systemRole->permission_ids, true))> {{ $permission->name }}</label>
@endforeach
@endforeach
</div>
<div class="field"><label>Audit reason</label><input class="input" name="reason" minlength="10" maxlength="500" required placeholder="Why is this employee access changing?"></div>
<button class="btn">Save {{ $systemRole->name }} access</button>
</form>
@endforeach
</div>
@endsection
