<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Book;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret123']);
    }

    public function test_a_user_can_comment_on_a_book(): void
    {
        $this->travelTo('2026-03-05 10:00:00');
        $user = User::factory()->create(['name' => 'Sara Ahmad']);
        $book = Book::factory()->create();

        $this->actingAs($user)
            ->post(route('books.comments.store', $book), ['body' => 'A very useful book'])
            ->assertRedirect(route('books.show', $book).'#comments');

        $this->assertSame($user->id, Comment::sole()->user_id);

        auth()->logout();
        $this->get(route('books.show', $book))->assertSeeInOrder(['Sara Ahmad', 'Mar 05, 2026', 'A very useful book']);
    }

    public function test_guests_cannot_comment(): void
    {
        $this->post(route('books.comments.store', Book::factory()->create()), ['body' => 'Hello there'])
            ->assertRedirect(route('login'));

        $this->assertSame(0, Comment::count());
    }

    public function test_books_waiting_for_review_cannot_be_commented_on(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('books.comments.store', Book::factory()->pending()->create()), ['body' => 'Hello there'])
            ->assertNotFound();
    }

    public function test_blank_and_too_long_comments_are_rejected(): void
    {
        $book = Book::factory()->create();
        $this->actingAs(User::factory()->create());

        foreach (['   ', str_repeat('a', 2001)] as $body) {
            $this->from(route('books.show', $book))
                ->post(route('books.comments.store', $book), ['body' => $body])
                ->assertRedirect(route('books.show', $book).'#comments')
                ->assertSessionHasErrors('body');
        }

        $this->assertSame(0, Comment::count());
    }

    public function test_the_authors_rating_of_this_book_is_shown_beside_their_comment(): void
    {
        $book = Book::factory()->create();
        $rater = User::factory()->create(['name' => 'Rating Reader']);
        $other = User::factory()->create(['name' => 'Silent Reader']);
        Comment::factory()->for($book)->for($other)->create(['body' => 'No stars from me']);
        Comment::factory()->for($book)->for($rater)->create(['body' => 'Four stars from me']);
        Rating::factory()->for($book)->for($rater)->create(['stars' => 4]);
        Rating::factory()->for($other)->create(['stars' => 2]); // a different book

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSeeInOrder(['Rating Reader', 'Rated 4 out of 5', 'Four stars from me', 'Silent Reader', 'No stars from me'])
            ->assertDontSee('Rated 2 out of 5');
    }

    public function test_comment_text_is_escaped(): void
    {
        $comment = Comment::factory()->create(['body' => '<script>alert(1)</script>']);

        $this->get(route('books.show', $comment->book_id))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_a_user_can_edit_and_delete_their_own_comment(): void
    {
        $comment = Comment::factory()->create();
        $this->actingAs($comment->user);

        $this->get(route('books.show', $comment->book_id))->assertSee(route('comments.update', $comment), false);

        $this->put(route('comments.update', $comment), ['body' => 'Changed my mind'])->assertRedirect();
        $this->assertSame('Changed my mind', $comment->refresh()->body);

        $this->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertModelMissing($comment);
    }

    public function test_a_user_cannot_edit_or_delete_someone_elses_comment(): void
    {
        $comment = Comment::factory()->create(['body' => 'Original']);
        $this->actingAs(User::factory()->create());

        $this->get(route('books.show', $comment->book_id))->assertDontSee(route('comments.update', $comment), false);
        $this->put(route('comments.update', $comment), ['body' => 'Hacked'])->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertForbidden();

        $this->assertSame('Original', $comment->refresh()->body);
    }

    public function test_an_admin_can_find_and_delete_any_comment(): void
    {
        $spam = Comment::factory()->create(['body' => 'Buy cheap watches']);
        Comment::factory()->create(['body' => 'Lovely story']);
        $this->withSession(['admin_id' => $this->admin()->id]);

        $this->get(route('admin.comments.index', ['search' => 'watches']))
            ->assertOk()
            ->assertSee('Buy cheap watches')
            ->assertDontSee('Lovely story');

        $this->delete(route('admin.comments.destroy', $spam))->assertRedirect();
        $this->assertModelMissing($spam);
    }

    public function test_regular_users_cannot_moderate_comments(): void
    {
        $comment = Comment::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.comments.destroy', $comment))
            ->assertRedirect(route('admin.login'));

        $this->assertModelExists($comment);
    }
}
