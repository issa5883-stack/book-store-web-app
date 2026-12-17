<?php

use App\Http\Controllers\Admin\AdminBookController;
use App\Http\Controllers\Admin\BookRequestController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookRatingController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\UserBookController;
use Illuminate\Support\Facades\Route;

/*
| Language switcher (English / Arabic)
*/
Route::get('/language/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

/*
| Public library (approved books only)
*/
Route::get('/', [BookController::class, 'home'])->name('home');
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');

/*
| User sign up / sign in
*/
Route::middleware('guest')->group(function () {
    Route::get('/sign_up', [AuthController::class, 'showSignUp'])->name('sign_up');
    Route::post('/sign_up', [AuthController::class, 'signUp'])->name('sign_up.submit');
    Route::get('/login', [AuthController::class, 'showSignIn'])->name('login');
    Route::post('/login', [AuthController::class, 'signIn'])->name('login.submit');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});

/*
| Logged-in users: read / download, rate and comment on books, and submit books as requests for admin approval
*/
Route::middleware('auth')->group(function () {
    Route::get('/books/{book}/read', [BookController::class, 'read'])->name('books.read');
    Route::get('/books/{book}/download', [BookController::class, 'download'])->name('books.download');
    Route::put('/books/{book}/rating', [BookRatingController::class, 'update'])->name('books.rating.update');
    Route::post('/books/{book}/comments', [CommentController::class, 'store'])->middleware('throttle:10,1')->name('books.comments.store');
    Route::resource('comments', CommentController::class)->only(['update', 'destroy']);
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::resource('my-books', UserBookController::class)
        ->parameters(['my-books' => 'book'])
        ->except('show');
});

/*
| Administrator
*/
Route::get('/admin/login', [AdminController::class, 'loginform'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'login'])->name('adminlogin.submit');

Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

    Route::resource('books', AdminBookController::class)->except('show');

    Route::get('/requests', [BookRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/{book}', [BookRequestController::class, 'show'])->name('requests.show');
    Route::patch('/requests/{book}/approve', [BookRequestController::class, 'approve'])->name('requests.approve');
    Route::patch('/requests/{book}/reject', [BookRequestController::class, 'reject'])->name('requests.reject');

    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'destroy']);
    Route::resource('comments', AdminCommentController::class)->only(['index', 'destroy']);
    Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics.index');
});
