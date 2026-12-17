{{-- A public top list of users by one activity count. Shows names only, never emails. --}}
@props(['title', 'icon', 'users', 'count', 'label'])
<div class="card">
    <div class="card-head"><h3><x-icon :name="$icon" /> {{ $title }}</h3></div>
    @if ($users->isEmpty())
        <p class="card-body muted" style="margin: 0;">{{ __('No one yet. Be the first!') }}</p>
    @else
        <ol class="list">
            @foreach ($users as $user)
                <li>
                    <strong class="muted">{{ $loop->iteration }}</strong>
                    <span class="avatar">{{ mb_substr($user->name, 0, 1) }}</span>
                    <strong class="grow"><bdi>{{ $user->name }}</bdi></strong>
                    <span class="muted small">{{ trans_choice($label, $user->{$count}) }}</span>
                </li>
            @endforeach
        </ol>
    @endif
</div>
