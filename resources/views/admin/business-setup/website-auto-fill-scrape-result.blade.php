@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Website Auto-fill & Scrape Result" 
    subtitle="View AI web scraping jobs, auto-extracted product details, and knowledge chunking status"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Business Setup' => '#', 'Scrape Results' => '#']"
/>

<div class="card card-custom p-4">
    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-globe me-2 text-teal"></i> Website Scrape Jobs</h5>
    <x-data-table :headers="['Website URL', 'Status', 'Extracted Pages', 'Scraped Date', 'Actions']" :rows="$scrapes">
        @foreach($scrapes as $job)
            <tr>
                <td><span class="fw-semibold text-navy">{{ $job->url }}</span></td>
                <td><x-status-badge :status="$job->status" /></td>
                <td>{{ $job->pages_count ?? 0 }} pages</td>
                <td class="small text-muted">{{ \App\Support\IndiaTime::show($job->created_at) }}</td>
                <td>
                    <button class="btn btn-sm btn-outline-navy"><i class="bi bi-eye"></i> View Chunks</button>
                </td>
            </tr>
        @endforeach
    </x-data-table>
</div>
@endsection
