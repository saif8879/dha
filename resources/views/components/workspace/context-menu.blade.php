{{-- Lists the businesses, branches or both that the signed-in person can open. --}}
@props(['show' => 'all'])
@php
    $businesses = $webBusinesses ?? collect();
    $branches = $webBranches ?? collect();
    $activeBusinessId = (int) session('active_business_id');
    $activeBranchId = (int) session('active_branch_id');
@endphp
@if ($show !== 'branches')
    <li><h6 class="dropdown-header">Active Business</h6></li>
    @forelse ($businesses as $business)
        <li>
            <form action="/admin/business-setup/business-switcher/{{ $business->id }}" method="POST">
                @csrf
                <button class="dropdown-item dn-choice {{ $activeBusinessId === (int) $business->id ? 'active' : '' }}" type="submit" @if ($activeBusinessId === (int) $business->id) aria-current="true" @endif>
                    <span>{{ $business->name }}</span>
                    @if ($activeBusinessId === (int) $business->id)<x-lucide name="check" size="16" />@endif
                </button>
            </form>
        </li>
    @empty
        <li><span class="dropdown-item-text text-muted">No accessible business</span></li>
    @endforelse
@endif
@if ($show !== 'businesses')
    @if ($show === 'all')<li><hr class="dropdown-divider"></li>@endif
    <li><h6 class="dropdown-header">Branch</h6></li>
    @if ($activeBusinessId)
        <li>
            {{-- Opening the business again clears the chosen branch. --}}
            <form action="/admin/business-setup/business-switcher/{{ $activeBusinessId }}" method="POST">
                @csrf
                <button class="dropdown-item dn-choice {{ $activeBranchId ? '' : 'active' }}" type="submit" @unless ($activeBranchId) aria-current="true" @endunless>
                    <span>Business level</span>
                    @unless ($activeBranchId)<x-lucide name="check" size="16" />@endunless
                </button>
            </form>
        </li>
    @endif
    @foreach ($branches as $branch)
        <li>
            <form action="/admin/branches/branch-switcher/{{ $branch->id }}" method="POST">
                @csrf
                <button class="dropdown-item dn-choice {{ $activeBranchId === (int) $branch->id ? 'active' : '' }}" type="submit" @if ($activeBranchId === (int) $branch->id) aria-current="true" @endif>
                    <span>{{ $branch->name }}</span>
                    @if ($activeBranchId === (int) $branch->id)<x-lucide name="check" size="16" />@endif
                </button>
            </form>
        </li>
    @endforeach
@endif
