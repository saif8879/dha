@extends('layouts.super-admin')

@section('content')
<h1 class="h4 fw-bold text-navy mb-4">{{ $title }}</h1>
<div class="card border-0 shadow-sm mb-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Name</th>
                    @foreach ($columns as $label)
                        <th scope="col">{{ $label }}</th>
                    @endforeach
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        <td>{{ $record->name }}</td>
                        @foreach ($columns as $field => $label)
                            <td>{{ $record->$field ?? '—' }}</td>
                        @endforeach
                        <td>{{ $record->is_active ? 'Active' : 'Inactive' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 2 }}" class="text-center text-muted">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $records->links() }}
@endsection
