<?php

use App\Http\Controllers\Api\BookRatingController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\StatisticsController;
use Illuminate\Support\Facades\Route;

/*
| JSON API for the website's own pages. It shares the website's session (and CSRF protection)
| instead of tokens, so users and admins are recognised exactly as they are on the web routes.
*/
Route::middleware('web')->prefix('v1')->name('api.')->group(function () {
    Route::get('/books/{book}/rating', [BookRatingController::class, 'show'])->name('books.rating.show');
    Route::get('/books/{book}/comments', [CommentController::class, 'index'])->name('books.comments.index');

    Route::middleware('auth')->group(function () {
        Route::put('/books/{book}/rating', [BookRatingController::class, 'update'])->name('books.rating.update');
        Route::post('/books/{book}/comments', [CommentController::class, 'store'])->middleware('throttle:10,1')->name('books.comments.store');
        Route::patch('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics');
        Route::get('/leaderboard', [StatisticsController::class, 'leaderboard'])->name('leaderboard');
    });
});
