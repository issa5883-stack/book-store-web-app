<?php

namespace App\Http\Controllers;

use App\Http\Requests\RatingRequest;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;

class BookRatingController extends Controller
{
    /**
     * Save the signed-in user's rating, replacing their previous one.
     */
    public function update(RatingRequest $request, Book $book): RedirectResponse
    {
        abort_unless($book->isApproved(), 404);

        $book->rateBy($request->user(), $request->integer('stars'));

        return redirect()->route('books.show', $book)->with('success', __('Your rating was saved.'));
    }
}
