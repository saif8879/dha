@extends('admin-panel.layout')
@section('title', 'Mobile Navigation')
@section('content')
<h1>Mobile Navigation Control</h1>
<p>Control which bottom tabs and More-menu options appear. Employee labels and access are resolved from the selected role's live database permissions.</p>

<section class="card">
<h2>Add mobile option</h2>
<form method="post" action="{{ route('platform-admin.mobile-navigation.store') }}">
@csrf
<div class="grid row2">
<label>Unique code<input class="input" name="code" required pattern="[a-z0-9_]+" placeholder="more_new_option"></label>
<label>Surface<select name="surface" required><option value="more">More menu</option><option value="bottom">Bottom navigation</option></select></label>
<label>Section<input class="input" name="section" placeholder="My Work"></label>
<label>Order<input class="input" type="number" name="sort_order" value="100" min="0" max="10000" required></label>
<label>Owner/Admin title<input class="input" name="title" required></label>
<label>Employee title<input class="input" name="employee_title" placeholder="Optional employee wording"></label>
<label>Owner/Admin subtitle<input class="input" name="subtitle"></label>
<label>Employee subtitle<input class="input" name="employee_subtitle"></label>
<label>Route or action<input class="input" name="route" required placeholder="/screen or action:check_update"></label>
<label>Icon key<input class="input" name="icon" value="widgets" required></label>
</div>
<label>Permission codes (comma separated)<input class="input" name="permission_codes" list="permission-codes" placeholder="leads.view, leads.update"></label>
<datalist id="permission-codes">@foreach($permissions as $permission)<option value="{{ $permission }}">@endforeach</datalist>
<p><label><input type="checkbox" name="match_all_permissions" value="1"> Require all listed permissions</label> &nbsp; <label><input type="checkbox" name="is_active" value="1" checked> Active</label></p>
<label>Reason for change<input class="input" name="reason" minlength="10" maxlength="500" required></label>
<button class="btn">Add option</button>
</form>
</section>

<h2>Current mobile options</h2>
@foreach($items as $item)
<section class="card" style="margin-bottom:12px">
<form method="post" action="{{ route('platform-admin.mobile-navigation.update', $item->id) }}">
@csrf @method('PUT')
<div class="split"><strong>{{ $item->code }}</strong><span class="badge {{ $item->is_active ? 'active' : 'suspended' }}">{{ $item->is_active ? 'Active' : 'Hidden' }}</span><span class="right">{{ ucfirst($item->surface) }} · order {{ $item->sort_order }}</span></div>
<div class="grid row2" style="margin-top:12px">
<label>Unique code<input class="input" name="code" value="{{ $item->code }}" required></label>
<label>Surface<select name="surface" required><option value="more" @selected($item->surface === 'more')>More menu</option><option value="bottom" @selected($item->surface === 'bottom')>Bottom navigation</option></select></label>
<label>Section<input class="input" name="section" value="{{ $item->section }}"></label>
<label>Order<input class="input" type="number" name="sort_order" value="{{ $item->sort_order }}" min="0" max="10000" required></label>
<label>Owner/Admin title<input class="input" name="title" value="{{ $item->title }}" required></label>
<label>Employee title<input class="input" name="employee_title" value="{{ $item->employee_title }}"></label>
<label>Owner/Admin subtitle<input class="input" name="subtitle" value="{{ $item->subtitle }}"></label>
<label>Employee subtitle<input class="input" name="employee_subtitle" value="{{ $item->employee_subtitle }}"></label>
<label>Route or action<input class="input" name="route" value="{{ $item->route }}" required></label>
<label>Icon key<input class="input" name="icon" value="{{ $item->icon }}" required></label>
</div>
<label>Permission codes<input class="input" name="permission_codes" value="{{ implode(', ', json_decode($item->permission_codes ?: '[]', true)) }}" list="permission-codes"></label>
<p><label><input type="checkbox" name="match_all_permissions" value="1" @checked($item->match_all_permissions)> Require all</label> &nbsp; <label><input type="checkbox" name="is_active" value="1" @checked($item->is_active)> Active</label></p>
<label>Reason for change<input class="input" name="reason" minlength="10" maxlength="500" required placeholder="Why is this navigation changing?"></label>
<button class="btn">Save option</button>
</form>
</section>
@endforeach
@endsection
