<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Moderation: admins can search all comments and delete inappropriate ones.
 */
class CommentController extends Controller
{
    public function index(Request $request): View
    {
        $comments = Comment::with(['user:id,name,email', 'book:id,title,status'])
            ->when($request->search, fn ($query, $search) => $query->where('body', 'like', "%{$search}%"))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.comments.index', compact('comments'));
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('success', __('Comment deleted.'));
    }
}
