@extends('layouts.admin')

@section('title', __('User statistics'))

@php
    $tabs = [
        'activity' => __('Most active users'),
        'ratings' => __('Most ratings'),
        'downloads' => __('Most downloads'),
        'uploads' => __('Most uploads'),
        'comments' => __('Most comments'),
        'logins' => __('Most logins'),
    ];
@endphp

@section('content')
    <div class="stats-grid">
        <div class="card stat"><span class="stat-icon tone-green"><x-icon name="users" /></span><div><strong>{{ number_format($totals['users']) }}</strong><span>{{ __('Registered users') }}</span></div></div>
        <div class="card stat"><span class="stat-icon tone-amber"><x-icon name="star" /></span><div><strong>{{ number_format($totals['ratings']) }}</strong><span>{{ __('Ratings') }}</span></div></div>
        <div class="card stat"><span class="stat-icon tone-green"><x-icon name="download" /></span><div><strong>{{ number_format($totals['downloads']) }}</strong><span>{{ __('Downloads') }}</span></div></div>
        <div class="card stat"><span class="stat-icon tone-indigo"><x-icon name="upload" /></span><div><strong>{{ number_format($totals['uploads']) }}</strong><span>{{ __('User uploads') }}</span></div></div>
        <div class="card stat"><span class="stat-icon tone-sky"><x-icon name="comment" /></span><div><strong>{{ number_format($totals['comments']) }}</strong><span>{{ __('Comments') }}</span></div></div>
        <div class="card stat"><span class="stat-icon tone-pink"><x-icon name="login" /></span><div><strong>{{ number_format($totals['logins']) }}</strong><span>{{ __('Logins') }}</span></div></div>
    </div>

    <div class="tabs">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.statistics.index', ['metric' => $key]) }}" @class(['active' => $metric === $key])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="card">
        @if ($users->isEmpty())
            <x-empty-state icon="chart" :title="__('No activity yet')" :text="__('Users will be ranked here once they start using the library.')" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>#</th><th>{{ __('User') }}</th><th>{{ __('Ratings') }}</th><th>{{ __('Downloads') }}</th><th>{{ __('Uploads') }}</th><th>{{ __('Comments') }}</th><th>{{ __('Total activity') }}</th><th>{{ __('Logins') }}</th></tr></thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td><strong>{{ $users->firstItem() + $loop->index }}</strong></td>
                                <td>
                                    <div class="cell-user">
                                        <span class="avatar">{{ mb_substr($user->name, 0, 1) }}</span>
                                        <div><strong>{{ $user->name }}</strong><div class="muted small">{{ $user->email }}</div></div>
                                    </div>
                                </td>
                                <td>{{ number_format($user->ratings_count) }}</td>
                                <td>{{ number_format($user->downloads_count) }}</td>
                                <td>{{ number_format($user->books_count) }}</td>
                                <td>{{ number_format($user->comments_count) }}</td>
                                <td>{{ number_format($user->activity_count) }}</td>
                                <td>{{ number_format($user->logins_count) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <p class="hint">{{ __('Total activity = ratings + uploads + comments.') }}</p>
    {{ $users->links('partials.pagination') }}
@endsection
