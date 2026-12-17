<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public library: only approved books are visible.
 */
class BookController extends Controller
{
    public function home(): View
    {
        // Popular / latest show the library's own books; user submissions get their own section.
        $popularBooks = Book::approved()->fromLibrary()->with('category')->withRatingSummary()->orderByDesc('downloads')->take(5)->get();
        $latestBooks = Book::approved()->fromLibrary()->with('category')->withRatingSummary()->latest()->take(10)->get();
        $userBooks = Book::approved()->fromUsers()->with('category')->withRatingSummary()->latest()->take(5)->get();

        $categories = Category::withCount(['books' => fn ($query) => $query->approved()])
            ->orderByDesc('books_count')
            ->orderBy('name')
            ->get();

        // Authors are a column on books, so they are ranked by how often their approved books are downloaded.
        $popularAuthors = Book::approved()
            ->selectRaw('author, count(*) as books_count, sum(downloads) as total_downloads')
            ->groupBy('author')
            ->orderByDesc('total_downloads')
            ->take(8)
            ->get();

        $stats = [
            'books' => Book::approved()->count(),
            'categories' => Category::count(),
        ];

        $topDownloaders = User::leaderboard('downloads')->take(5)->get();
        $topRaters = User::leaderboard('ratings')->take(5)->get();

        return view('home', compact('popularBooks', 'latestBooks', 'userBooks', 'categories', 'popularAuthors', 'stats', 'topDownloaders', 'topRaters'));
    }

    public function index(Request $request): View
    {
        $source = in_array($request->source, Book::SOURCES, true) ? $request->source : null;

        $books = Book::approved()
            ->with('category')
            ->withRatingSummary()
            ->filter($request->search, $request->category)
            ->when($source, fn ($query, string $source) => $query->where('source', $source))
            ->when($request->sort === 'popular', fn ($query) => $query->orderByDesc('downloads'))
            ->when($request->sort === 'title', fn ($query) => $query->orderBy('title'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Category::sortedByLocalizedName();

        return view('books.index', compact('books', 'categories', 'source'));
    }

    public function show(Request $request, Book $book): View
    {
        abort_unless($book->isApproved(), 404);

        $book->load(['category', 'user', 'admin'])->loadRatingSummary();
        $userStars = $book->starsFrom($request->user());

        $comments = $book->comments()
            ->with('user:id,name')
            ->latest()
            ->latest('id')
            ->paginate(10, pageName: 'comments_page')
            ->fragment('comments');

        // The stars each comment author gave this book, keyed by user id.
        $authorStars = $book->ratings()
            ->whereIn('user_id', $comments->pluck('user_id')->unique())
            ->pluck('stars', 'user_id');

        $relatedBooks = Book::approved()
            ->with('category')
            ->withRatingSummary()
            ->where('id', '!=', $book->id)
            ->when($book->category_id, fn ($query) => $query->where('category_id', $book->category_id))
            ->latest()
            ->take(4)
            ->get();

        return view('books.show', compact('book', 'relatedBooks', 'userStars', 'comments', 'authorStars'));
    }

    /**
     * Stream the PDF inline so signed-in users can read it in the browser.
     */
    public function read(Book $book): StreamedResponse
    {
        abort_unless($book->isApproved(), 404);

        return Storage::disk('public')->response($book->pdf, str($book->title)->slug().'.pdf');
    }

    public function download(Request $request, Book $book): StreamedResponse
    {
        abort_unless($book->isApproved(), 404);

        $book->increment('downloads');
        $request->user()->downloads()->create(['book_id' => $book->id]);

        return Storage::disk('public')->download($book->pdf, str($book->title)->slug().'.pdf');
    }
}
