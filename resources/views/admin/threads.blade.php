@extends('layouts.admin')
@section('content')
@include('admin.social._workspace', [
    'provider' => 'threads', 'title' => 'Threads', 'subtitle' => 'Publish threads, manage replies and read insights through the official Threads API',
    'tabs' => ['overview' => ['Dashboard', 'speedometer2'], 'accounts' => ['Accounts', 'person-badge'], 'compose' => ['Create Thread', 'pencil-square'],
        'posts' => ['Posts', 'grid-3x3'], 'comments' => ['Replies', 'reply'], 'analytics' => ['Analytics', 'graph-up'], 'settings' => ['Settings', 'sliders']],
])
@endsection
