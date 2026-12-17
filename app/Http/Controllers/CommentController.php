<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Book;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Comments written by signed-in users on approved books.
 */
class CommentController extends Controller
{
    public function store(CommentRequest $request, Book $book): RedirectResponse
    {
        abort_unless($book->isApproved(), 404);

        $book->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return $this->backToComments($book->id, __('Your comment was added.'));
    }

    public function update(CommentRequest $request, Comment $comment): RedirectResponse
    {
        $comment->update(['body' => $request->validated('body')]);

        return $this->backToComments($comment->book_id, __('Your comment was updated.'));
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return $this->backToComments($comment->book_id, __('Comment deleted.'));
    }

    private function backToComments(int $bookId, string $message): RedirectResponse
    {
        return redirect()->to(route('books.show', $bookId).'#comments')->with('success', $message);
    }
}
