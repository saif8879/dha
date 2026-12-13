@extends('layouts.admin')

@section('content')
<x-page-header
    title="Customer Feedback"
    :subtitle="$response->form_name ?: 'Answer from a customer'"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback requests' => '/admin/feedback-re-engagement/feedback-requests', 'Answer' => '#']"
/>

<div class="card card-custom p-4">
    <h2 class="h5 fw-bold text-navy mb-1"><a href="{{ route('admin.customers.customer-details', $response->customer_id) }}">{{ $response->customer }}</a></h2>
    <p class="text-muted mb-4">{{ trim($response->mobile_country_code.' '.$response->mobile) }}</p>
    <dl class="row mb-0">
        @foreach(['Received' => $response->submitted_at, 'Rating' => $response->rating === null ? null : (float) $response->rating, 'Would recommend (0 to 10)' => $response->nps_score, 'Mood' => $response->sentiment, 'Comment' => $response->comment] as $label => $value)
            <dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8">{{ filled($value) ? $value : 'Not given' }}</dd>
        @endforeach
        @foreach($response->answers as $question => $answer)
            <dt class="col-sm-4">{{ is_int($question) ? 'Answer '.($question + 1) : $question }}</dt><dd class="col-sm-8">{{ is_bool($answer) ? 'Yes' : $answer }}</dd>
        @endforeach
    </dl>
</div>
@endsection
