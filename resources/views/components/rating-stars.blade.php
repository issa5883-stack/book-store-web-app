{{-- The average rating of a book whose rating summary is loaded, e.g. "★ 4.3 (12)". Empty until someone rates it. --}}
@props(['book'])
@if ($book->ratings_count)
    <span {{ $attributes->class('rating') }} title="{{ trans_choice(':count rating|:count ratings', $book->ratings_count) }}">
        <x-icon name="star" /> {{ number_format($book->averageRating(), 1) }} <small>({{ number_format($book->ratings_count) }})</small>
    </span>
@endif
