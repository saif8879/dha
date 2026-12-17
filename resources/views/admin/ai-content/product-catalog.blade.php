@extends('layouts.admin')
@section('content')
@php
    // A saved product that failed to save keeps its problems in its own error bag ("product_<id>").
    $failedCards = collect($errors->getBags())->keys()->filter(fn ($bag) => str_starts_with($bag, 'product_') && $errors->getBag($bag)->any());
    $addFailed = $errors->getBag('default')->any();
    $addValue = fn (string $field, $default = null) => $addFailed ? old($field, $default) : $default;
    $filtered = $search !== '' || request()->filled('category');
@endphp
<x-page-header title="Products" subtitle="Products and services with prices that your AI assistant can share with customers" :breadcrumbs="['Products' => '#']" />
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($failedCards->isNotEmpty())<div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-1"></i>A product was not saved. Please see the message in red on that product below.</div>@endif

@if($hasProducts)
<form method="GET" class="card card-custom p-3 mb-3"><div class="row g-2"><div class="col-md-6"><label class="visually-hidden" for="product-search">Search products</label><input id="product-search" class="form-control" name="search" value="{{ $search }}" placeholder="Search name, SKU or description"></div><div class="col-md-4"><label class="visually-hidden" for="product-category">Category</label><select id="product-category" class="form-select" name="category"><option value="">All categories</option>@foreach($categories as $cat)<option @selected(request('category')===$cat)>{{ $cat }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Search</button></div></div></form>
@endif

<div class="card card-custom p-3 mb-3" id="add-product"><h2 class="h6 fw-bold text-navy mb-3">Add a product</h2>
@if($addFailed)<div class="alert alert-danger py-2" role="alert">The product was not added. Please fix the boxes marked in red.</div>@endif
<form method="POST" action="{{ route('admin.ai-content.catalog.store') }}">@csrf<div class="row g-2">
<div class="col-md-4"><label class="form-label small" for="new-product-name">Name <span class="text-danger">*</span></label><input id="new-product-name" class="form-control @error('name') is-invalid @enderror" name="name" required maxlength="255" value="{{ $addValue('name') }}" placeholder="Product or service name">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-2"><label class="form-label small" for="new-product-sku">SKU</label><input id="new-product-sku" class="form-control" name="sku" maxlength="100" value="{{ $addValue('sku') }}" placeholder="Item code"></div>
<div class="col-md-3"><label class="form-label small" for="new-product-category">Category</label><input id="new-product-category" class="form-control" name="category" maxlength="150" value="{{ $addValue('category') }}" placeholder="Category"></div>
<div class="col-md-3"><label class="form-label small" for="new-product-branch">Where it is sold</label><select id="new-product-branch" class="form-select" name="branch_id"><option value="business">Whole business</option>@foreach($branches as $b)<option value="{{ $b->public_id }}" @selected($addValue('branch_id') === $b->public_id)>{{ $b->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label small" for="new-product-description">Description</label><textarea id="new-product-description" class="form-control" name="description" placeholder="What customers should know about it">{{ $addValue('description') }}</textarea></div>
<div class="col-md-2"><label class="form-label small" for="new-product-price">Price <span class="text-danger">*</span></label><input id="new-product-price" class="form-control @error('price') is-invalid @enderror" type="number" step="0.01" min="0" name="price" required value="{{ $addValue('price') }}" placeholder="0.00">@error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-2"><label class="form-label small" for="new-product-currency">Currency</label><select id="new-product-currency" class="form-select @error('currency') is-invalid @enderror" name="currency">@foreach($currencies as $code => $label)<option value="{{ $code }}" @selected($addValue('currency', 'INR') === $code)>{{ $label }}</option>@endforeach</select>@error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-2"><label class="form-label small" for="new-product-status">Status</label><select id="new-product-status" class="form-select" name="status">@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected($addValue('status', 'active') === $value)>{{ $label }}</option>@endforeach</select></div>
<div class="col-12"><button class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add product</button></div></div></form></div>

@if($rows->isEmpty())
    @if(! $hasProducts)
        <x-empty-state icon="bi-box-seam" title="No products yet" description="Add your first product or service with its price. Your AI assistant uses this list to answer customers." action-url="#add-product" action-label="Add your first product" />
    @else
        <div class="card card-custom p-4 text-center text-muted">
            {{ $search !== '' ? 'No products match "'.$search.'".' : 'No products in this category.' }}
            <a href="{{ route('admin.ai-content.catalog') }}" class="ms-1">Clear search</a>
        </div>
    @endif
@endif

<div class="row g-3">@foreach($rows as $row)
@php
    $bag = $errors->getBag('product_'.$row->public_id);
    $failed = $bag->any();
    $value = fn (string $field, $default) => $failed ? old($field, $default) : $default;
    $currency = strtoupper((string) $value('currency', $row->currency ?: 'INR'));
    $status = (string) $value('status', $row->status);
@endphp
<div class="col-md-6" id="product-{{ $row->public_id }}"><div class="card card-custom p-3 h-100 @if($failed) border-danger @endif"><form method="POST" action="{{ route('admin.ai-content.catalog.update',$row->public_id) }}">@csrf @method('PUT')
<div class="d-flex justify-content-between align-items-center gap-2"><div class="d-flex flex-wrap gap-1"><span class="badge bg-light text-dark">{{ $row->branch_name ?: 'Whole business' }}</span><span class="badge {{ $row->status === 'active' ? 'bg-success-subtle text-success' : ($row->status === 'out_of_stock' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary') }}">{{ $statuses[$row->status] ?? ucfirst(str_replace('_', ' ', (string) $row->status)) }}</span></div><button form="del-{{ $row->public_id }}" class="btn btn-sm btn-outline-danger" aria-label="Remove product"><i class="bi bi-trash"></i></button></div>
@if($failed)<div class="alert alert-danger py-2 mt-2 mb-0 small" role="alert">Not saved. Please fix the boxes marked in red.</div>@endif
<input class="form-control border-0 fw-bold px-0 @if($bag->has('name')) is-invalid @endif" name="name" aria-label="Product name" required maxlength="255" value="{{ $value('name', $row->name) }}">@if($bag->has('name'))<div class="invalid-feedback">{{ $bag->first('name') }}</div>@endif
<div class="row g-2"><div class="col-6"><label class="form-label small mb-0" for="sku-{{ $row->public_id }}">SKU</label><input id="sku-{{ $row->public_id }}" class="form-control" name="sku" maxlength="100" value="{{ $value('sku', $row->sku) }}" placeholder="Item code"></div><div class="col-6"><label class="form-label small mb-0" for="category-{{ $row->public_id }}">Category</label><input id="category-{{ $row->public_id }}" class="form-control" name="category" maxlength="150" value="{{ $value('category', $row->category) }}"></div>
<div class="col-12"><label class="form-label small mb-0" for="description-{{ $row->public_id }}">Description</label><textarea id="description-{{ $row->public_id }}" class="form-control" name="description">{{ $value('description', $row->description) }}</textarea></div>
<div class="col-4"><label class="form-label small mb-0" for="price-{{ $row->public_id }}">Price</label><input id="price-{{ $row->public_id }}" class="form-control @if($bag->has('price')) is-invalid @endif" name="price" type="number" step="0.01" min="0" required value="{{ $value('price', number_format($row->price_minor / 100, 2, '.', '')) }}" @if($bag->has('price')) aria-invalid="true" @endif>@if($bag->has('price'))<div class="invalid-feedback">{{ $bag->first('price') }}</div>@endif</div>
<div class="col-4"><label class="form-label small mb-0" for="currency-{{ $row->public_id }}">Currency</label><select id="currency-{{ $row->public_id }}" class="form-select @if($bag->has('currency')) is-invalid @endif" name="currency">@if(! array_key_exists($currency, $currencies))<option value="{{ $currency }}" selected>{{ $currency }}</option>@endif @foreach($currencies as $code => $label)<option value="{{ $code }}" @selected($currency === $code)>{{ $code }}</option>@endforeach</select>@if($bag->has('currency'))<div class="invalid-feedback">{{ $bag->first('currency') }}</div>@endif</div>
<div class="col-4"><label class="form-label small mb-0" for="status-{{ $row->public_id }}">Status</label><select id="status-{{ $row->public_id }}" class="form-select @if($bag->has('status')) is-invalid @endif" name="status">@foreach($statuses as $s => $label)<option value="{{ $s }}" @selected($status === $s)>{{ $label }}</option>@endforeach</select>@if($bag->has('status'))<div class="invalid-feedback">{{ $bag->first('status') }}</div>@endif</div></div>
<input type="hidden" name="branch_id" value="{{ $row->branch_public_id ?? '' }}"><button class="btn btn-sm btn-outline-primary mt-2">Update</button></form><form id="del-{{ $row->public_id }}" method="POST" action="{{ route('admin.ai-content.catalog.delete',$row->public_id) }}" onsubmit="return confirm('Remove this product?')">@csrf @method('DELETE')</form></div></div>@endforeach</div><div class="mt-3">{{ $rows->links() }}</div>
@endsection
