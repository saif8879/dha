@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Management" 
    subtitle="Multi-branch operational hierarchy, manager assignments, and branch performance"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '#']"
>
    <x-slot:actions>
        @if($webIsBusinessOwner ?? false)<a href="/admin/branches/create-branch" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Branch</a>@endif
    </x-slot:actions>
</x-page-header>

<x-data-table :headers="['Public ID', 'Branch Name', 'Code', 'Manager', 'Employees', 'Status', 'Actions']" :rows="$branches" :paginator="$branches">
    @foreach($branches as $b)
        <tr>
            <td><span class="badge bg-light text-dark font-monospace">{{ $b->public_id ?? 'BRN-00' . $b->id }}</span></td>
            <td><a href="/admin/branches/branch-details/{{ $b->id }}" class="fw-semibold text-navy text-decoration-none" title="View details of {{ $b->name }}">{{ $b->name }}</a></td>
            <td><code>{{ $b->code }}</code></td>
            <td>{{ $b->manager_name ?? 'Not set' }}</td>
            <td>
                <a href="/admin/branches/branch-team/{{ $b->id }}" class="badge bg-info-subtle text-info text-decoration-none fw-semibold" title="Click to view employees of {{ $b->name }}">
                    <i class="bi bi-people me-1"></i> {{ $b->employee_count ?? 0 }} Staff &rarr;
                </a>
            </td>
            <td><x-status-badge :status="$b->status ?? 'active'" /></td>
            <td class="text-end pe-4">
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border shadow-none" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' data-bs-boundary="viewport" aria-expanded="false">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                        <li><a class="dropdown-item" href="/admin/branches/branch-details/{{ $b->id }}"><i class="bi bi-eye me-2 text-primary"></i> Details</a></li>
                        @if($webIsBusinessOwner ?? false)<li><a class="dropdown-item" href="/admin/branches/edit-branch/{{ $b->id }}"><i class="bi bi-pencil me-2 text-teal"></i> Edit Branch</a></li>@endif
                        @if($webIsBusinessOwner ?? false)<li><a class="dropdown-item" href="/admin/branches/assign-branch-manager/{{ $b->id }}"><i class="bi bi-person-gear me-2 text-warning"></i> Assign Manager</a></li>@endif
                        <li><a class="dropdown-item" href="/admin/branches/branch-team/{{ $b->id }}"><i class="bi bi-people me-2 text-info"></i> Branch Team</a></li>
                        <li><a class="dropdown-item" href="/admin/branches/branch-performance/{{ $b->id }}"><i class="bi bi-graph-up me-2 text-emerald"></i> Performance</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="/admin/branches/branch-switcher/{{ $b->id }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="bi bi-arrow-repeat me-2 text-secondary"></i> Switch to Branch</button>
                            </form>
                        </li>
                        @if($webIsBusinessOwner ?? false)
                        <li>
                            <form action="{{ route('admin.branches.destroy', $b->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to archive this branch?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-archive me-2"></i> Archive Branch</button>
                            </form>
                        </li>
                        @endif
                    </ul>
                </div>
            </td>
        </tr>
    @endforeach
</x-data-table>
@endsection
