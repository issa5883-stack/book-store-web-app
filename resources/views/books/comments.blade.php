<section class="section" id="comments" style="padding-top: 0;">
    <div class="container">
        <div class="section-head"><h2>{{ __('Comments') }} <small class="muted">({{ $comments->total() }})</small></h2></div>

        <div class="card">
            <div class="card-body">
                @auth
                    @php($isNewCommentError = $errors->has('body') && ! old('comment_id'))
                    <form action="{{ route('books.comments.store', $book) }}" method="POST">
                        @csrf
                        <div class="field" style="margin-bottom: .75rem;">
                            <label for="body">{{ __('Share your opinion about this book') }}</label>
                            <textarea id="body" name="body" class="textarea" rows="3" minlength="2" maxlength="2000" dir="auto" required>{{ old('comment_id') ? '' : old('body') }}</textarea>
                            @if ($isNewCommentError)
                                <div class="error-text"><x-icon name="alert" /> {{ $errors->first('body') }}</div>
                            @endif
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Post comment') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-light"><x-icon name="login" /> {{ __('Sign in to comment') }}</a>
                @endauth
            </div>

            @if ($comments->isEmpty())
                <x-empty-state icon="comment" :title="__('No comments yet')" :text="__('Be the first to share your opinion.')" />
            @else
                <ul class="list comments">
                    @foreach ($comments as $comment)
                        @php($isEditError = $errors->has('body') && old('comment_id') == $comment->id)
                        <li>
                            <span class="avatar">{{ mb_substr($comment->user->name, 0, 1) }}</span>
                            <div class="grow">
                                <strong>{{ $comment->user->name }}</strong>
                                @if ($stars = $authorStars->get($comment->user_id))
                                    <span class="comment-stars" role="img" aria-label="{{ __('Rated :stars out of 5', ['stars' => $stars]) }}">
                                        @foreach (range(\App\Models\Rating::MIN_STARS, \App\Models\Rating::MAX_STARS) as $star)
                                            <x-icon name="star" @class(['on' => $star <= $stars]) />
                                        @endforeach
                                    </span>
                                @endif
                                <time class="muted small" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->translatedFormat('M d, Y') }}</time>
                                <p class="description" dir="auto">{{ $comment->body }}</p>

                                @can('update', $comment)
                                    <div class="comment-actions">
                                        <details @if ($isEditError) open @endif>
                                            <summary class="btn btn-light btn-sm"><x-icon name="edit" /> {{ __('Edit') }}</summary>
                                            <form action="{{ route('comments.update', $comment) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="comment_id" value="{{ $comment->id }}">
                                                <div class="field" style="margin-bottom: .75rem;">
                                                    <textarea name="body" class="textarea" rows="3" minlength="2" maxlength="2000" dir="auto" aria-label="{{ __('Edit your comment') }}" required>{{ $isEditError ? old('body') : $comment->body }}</textarea>
                                                    @if ($isEditError)
                                                        <div class="error-text"><x-icon name="alert" /> {{ $errors->first('body') }}</div>
                                                    @endif
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm">{{ __('Save') }}</button>
                                            </form>
                                        </details>
                                        <form action="{{ route('comments.destroy', $comment) }}" method="POST" data-confirm="{{ __('Delete this comment?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-soft btn-sm"><x-icon name="trash" /> {{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        {{ $comments->links('partials.pagination') }}
    </div>
</section>
