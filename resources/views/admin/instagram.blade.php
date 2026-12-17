@extends('layouts.admin')
@section('content')
@include('admin.social._workspace', [
    'provider' => 'instagram', 'title' => 'Instagram', 'subtitle' => 'Publish posts, Reels and Stories, answer messages and comments, and track leads through Instagram\'s official API',
    'tabs' => ['overview' => ['Dashboard', 'speedometer2'], 'accounts' => ['Accounts', 'person-badge'], 'posts' => ['Posts', 'grid-3x3'], 'reels' => ['Reels', 'film'],
        'stories' => ['Stories', 'circle'], 'messages' => ['Messages', 'chat-dots'], 'comments' => ['Comments', 'chat-left-text'], 'automation' => ['AI Automation', 'robot'],
        'leadads' => ['Lead Ads', 'person-lines-fill'], 'analytics' => ['Insights', 'graph-up'], 'settings' => ['Settings', 'sliders']],
])
@endsection
