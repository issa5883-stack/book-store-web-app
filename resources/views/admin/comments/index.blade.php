@extends('layouts.admin')

@section('title', __('Comments'))

@section('content')
    <form action="{{ route('admin.comments.index') }}" method="GET" class="toolbar">
        <div class="search">
            <x-icon name="search" />
            <input type="text" name="search" class="input" placeholder="{{ __('Search comments…') }}" value="{{ request('search') }}">
        </div>
        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
    </form>

    <div class="card">
        @if ($comments->isEmpty())
            <x-empty-state icon="comment" :title="__('No comments found')" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>{{ __('User') }}</th><th>{{ __('Comment') }}</th><th>{{ __('Book') }}</th><th>{{ __('Date') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($comments as $comment)
                            <tr>
                                <td>
                                    <div class="cell-user">
                                        <span class="avatar">{{ mb_substr($comment->user->name, 0, 1) }}</span>
                                        <div><strong>{{ $comment->user->name }}</strong><div class="muted small">{{ $comment->user->email }}</div></div>
                                    </div>
                                </td>
                                <td class="description" dir="auto">{{ $comment->body }}</td>
                                <td>
                                    @if ($comment->book->isApproved())
                                        <a href="{{ route('books.show', $comment->book) }}#comments" target="_blank">{{ $comment->book->title }}</a>
                                    @else
                                        {{ $comment->book->title }}
                                    @endif
                                </td>
                                <td class="muted">{{ $comment->created_at->translatedFormat('M d, Y') }}</td>
                                <td>
                                    <div class="actions">
                                        <form action="{{ route('admin.comments.destroy', $comment) }}" method="POST" data-confirm="{{ __('Delete this comment?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-soft btn-sm btn-icon" title="{{ __('Delete') }}"><x-icon name="trash" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    {{ $comments->links('partials.pagination') }}
@endsection
