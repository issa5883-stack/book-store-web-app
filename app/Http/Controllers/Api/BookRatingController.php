<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RatingRequest;
use App\Models\Book;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookRatingController extends Controller
{
    public function show(Request $request, Book $book): JsonResponse
    {
        abort_unless($book->isApproved(), 404);

        return $this->summary($book, $request->user());
    }

    /**
     * Save the signed-in user's rating, replacing their previous one.
     */
    public function update(RatingRequest $request, Book $book): JsonResponse
    {
        abort_unless($book->isApproved(), 404);

        $book->rateBy($request->user(), $request->integer('stars'));

        return $this->summary($book, $request->user());
    }

    private function summary(Book $book, ?User $user): JsonResponse
    {
        $book->loadRatingSummary();

        return response()->json(['data' => [
            'book_id' => $book->id,
            'average' => $book->averageRating(),
            'count' => $book->ratings_count,
            'your_rating' => $book->starsFrom($user),
        ]]);
    }
}
