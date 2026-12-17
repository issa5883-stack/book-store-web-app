<div class="rating-box">
    <div class="rating-summary">
        @if ($book->ratings_count)
            <x-icon name="star" />
            <strong>{{ number_format($book->averageRating(), 1) }}</strong>
            <span class="muted small">{{ trans_choice(':count rating|:count ratings', $book->ratings_count) }}</span>
        @else
            <span class="muted small">{{ __('No ratings yet') }}</span>
        @endif
    </div>

    @auth
        <form action="{{ route('books.rating.update', $book) }}" method="POST" class="rating-input">
            @csrf
            @method('PUT')
            <span class="muted small">{{ $userStars ? __('Your rating') : __('Rate this book') }}</span>
            <div class="rating-buttons" role="group" aria-label="{{ __('Rate this book') }}">
                @foreach (range(\App\Models\Rating::MIN_STARS, \App\Models\Rating::MAX_STARS) as $star)
                    <button type="submit" name="stars" value="{{ $star }}" @class(['on' => $star <= $userStars])
                            aria-label="{{ trans_choice(':count star|:count stars', $star) }}" @if ($star === $userStars) aria-current="true" @endif><x-icon name="star" /></button>
                @endforeach
            </div>
        </form>
        @error('stars')
            <div class="error-text">{{ $message }}</div>
        @enderror
    @else
        <a href="{{ route('login') }}" class="small">{{ __('Sign in to rate this book') }}</a>
    @endauth
</div>
