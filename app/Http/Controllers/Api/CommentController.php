<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Book;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function index(Book $book): AnonymousResourceCollection
    {
        abort_unless($book->isApproved(), 404);

        return CommentResource::collection(
            $book->comments()->with('user:id,name')->latest()->latest('id')->paginate(10)
        );
    }

    public function store(CommentRequest $request, Book $book): JsonResponse
    {
        abort_unless($book->isApproved(), 404);

        $comment = $book->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return (new CommentResource($comment->load('user:id,name')))->response()->setStatusCode(201);
    }

    public function update(CommentRequest $request, Comment $comment): CommentResource
    {
        $comment->update(['body' => $request->validated('body')]);

        return new CommentResource($comment->load('user:id,name'));
    }

    public function destroy(Comment $comment): Response
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }
}
