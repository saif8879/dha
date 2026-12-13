@extends('layouts.admin')

@section('content')
<x-page-header title="Register Another Business" subtitle="The new business is separate: its own leads, team, AI training and credits" :breadcrumbs="['Business Switcher' => '/admin/business-setup/business-switcher', 'Register' => '#']"/>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('admin.business-setup.create-business') }}" class="card card-custom p-4" style="max-width:640px">
    @csrf
    <label class="form-label" for="name">Business name</label>
    <input id="name" name="name" maxlength="190" class="form-control mb-3" value="{{ old('name') }}" required>
    <label class="form-label" for="category_id">Business type</label>
    <select id="category_id" name="category_id" class="form-select mb-4" required>
        <option value="">Choose the business type</option>
        @foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach
    </select>
    <div><button class="btn btn-primary">Register business</button> <a class="btn btn-light" href="{{ route('admin.business-setup.business-switcher') }}">Cancel</a></div>
</form>
@endsection
