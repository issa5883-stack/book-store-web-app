{{--
    Five stars filled up to the average rating (a 4.5 average fills half of the last star), then the
    number of ratings. Books nobody rated show grey stars. Needs the book's rating summary to be loaded.
--}}
@props(['book'])
@php
    $average = $book->averageRating() ?? 0;
    $label = $book->ratings_count
        ? __('Rated :stars out of 5', ['stars' => number_format($average, 1)])
        : __('No ratings yet');
@endphp
<div {{ $attributes->class('rating') }} title="{{ $label }}">
    <span class="stars" role="img" aria-label="{{ $label }}">
        @foreach (['stars-empty', 'stars-filled'] as $layer)
            <span class="{{ $layer }}" @if ($layer === 'stars-filled') style="width: {{ $average / \App\Models\Rating::MAX_STARS * 100 }}%;" @endif>
                @foreach (range(1, \App\Models\Rating::MAX_STARS) as $star)
                    <x-icon name="star" />
                @endforeach
            </span>
        @endforeach
    </span>
    <small>({{ number_format($book->ratings_count) }})</small>
</div>
