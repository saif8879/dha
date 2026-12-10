@extends('layouts.admin')
@section('content')
<x-page-header title="Recovery codes" subtitle="Each code works once. Store these in a secure password manager." :breadcrumbs="['Security' => route('admin.authentication.profile-security'), 'Recovery codes' => '#']"/>
<div class="card card-custom p-4"><div class="alert alert-warning">These codes are shown only once.</div>
@if(count($codes))<div class="row g-2">@foreach($codes as $code)<div class="col-md-6"><code class="d-block border rounded p-2">{{ $code }}</code></div>@endforeach</div>
@else<div class="text-muted">No newly generated recovery codes are available.</div>@endif
<a class="btn btn-primary mt-3" href="{{ route('admin.authentication.profile-security') }}">Done</a></div>
@endsection