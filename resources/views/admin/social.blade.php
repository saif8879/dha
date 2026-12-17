@extends('layouts.admin')
@section('content')
@include('admin.social._workspace', [
    'provider' => 'all', 'title' => 'Schedule Posts', 'subtitle' => 'Write a post once, publish it to Instagram and Threads, and see every post in one calendar',
    'tabs' => ['overview' => ['Overview', 'speedometer2'], 'accounts' => ['Connected Accounts', 'person-badge'], 'compose' => ['Create Post', 'pencil-square'],
        'calendar' => ['Content Calendar', 'calendar3'], 'scheduled' => ['Scheduled Posts', 'clock'], 'drafts' => ['Drafts', 'file-earmark-text'],
        'history' => ['Publishing History', 'clock-history'], 'library' => ['Media Library', 'images'], 'analytics' => ['Analytics', 'graph-up']],
])
@endsection
