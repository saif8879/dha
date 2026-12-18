@extends('layouts.admin')
@section('content')
@include('admin.social._workspace', [
    'provider' => 'all', 'title' => 'Schedule Posts', 'subtitle' => 'Publish to Facebook Pages, Instagram and Threads from one calendar',
    'tabs' => ['overview' => ['Overview', 'speedometer2'], 'accounts' => ['Connected Accounts', 'person-badge'], 'compose' => ['Create Post', 'pencil-square'],
        'calendar' => ['Content Calendar', 'calendar3'], 'scheduled' => ['Scheduled Posts', 'clock'], 'drafts' => ['Drafts', 'file-earmark-text'],
        'history' => ['Publishing History', 'clock-history'], 'library' => ['Media Library', 'images'], 'analytics' => ['Analytics', 'graph-up']],
])
@endsection
