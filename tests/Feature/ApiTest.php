<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Book;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_rate_a_book_and_read_the_summary(): void
    {
        $book = Book::factory()->create();
        Rating::factory()->for($book)->create(['stars' => 2]);

        $this->actingAs(User::factory()->create())
            ->putJson(route('api.books.rating.update', $book), ['stars' => 5])
            ->assertOk()
            ->assertExactJson(['data' => ['book_id' => $book->id, 'average' => 3.5, 'count' => 2, 'your_rating' => 5]]);

        $this->putJson(route('api.books.rating.update', $book), ['stars' => 9])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stars');
    }

    public function test_a_guest_can_read_ratings_and_comments_but_not_write(): void
    {
        $comment = Comment::factory()->create(['body' => 'Nice']);

        $this->getJson(route('api.books.rating.show', $comment->book_id))->assertOk()->assertJsonPath('data.count', 0);
        $this->getJson(route('api.books.comments.index', $comment->book_id))
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Nice')
            ->assertJsonPath('data.0.author', ['id' => $comment->user_id, 'name' => $comment->user->name])
            ->assertJsonPath('meta.total', 1);

        $this->put(route('api.books.rating.update', $comment->book_id), ['stars' => 5])->assertUnauthorized();
        $this->postJson(route('api.books.comments.store', $comment->book_id), ['body' => 'Hello'])->assertUnauthorized();
        $this->deleteJson(route('api.comments.destroy', $comment))->assertUnauthorized();
    }

    public function test_a_user_can_manage_their_own_comments(): void
    {
        $this->actingAs(User::factory()->create());

        $id = $this->postJson(route('api.books.comments.store', Book::factory()->create()), ['body' => 'First'])
            ->assertCreated()
            ->json('data.id');

        $this->patchJson(route('api.comments.update', $id), ['body' => 'Second'])->assertOk()->assertJsonPath('data.body', 'Second');
        $this->deleteJson(route('api.comments.destroy', $id))->assertNoContent();
        $this->assertSame(0, Comment::count());
    }

    public function test_a_user_cannot_change_someone_elses_comment(): void
    {
        $comment = Comment::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->patchJson(route('api.comments.update', $comment), ['body' => 'Hacked'])->assertForbidden();
        $this->deleteJson(route('api.comments.destroy', $comment))->assertForbidden();
        $this->assertModelExists($comment);
    }

    public function test_pending_books_are_hidden(): void
    {
        $book = Book::factory()->pending()->create();

        $this->getJson(route('api.books.rating.show', $book))->assertNotFound();
        $this->getJson(route('api.books.comments.index', $book))->assertNotFound();
    }

    public function test_statistics_are_for_admins_only(): void
    {
        foreach ([route('api.admin.statistics'), route('api.admin.leaderboard')] as $url) {
            $this->get($url)->assertUnauthorized();
        }

        $this->actingAs(User::factory()->create());
        foreach ([route('api.admin.statistics'), route('api.admin.leaderboard')] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_an_admin_can_read_statistics_and_leaderboards(): void
    {
        $user = User::factory()->create();
        Comment::factory()->count(2)->for($user)->create();
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret123']);
        $this->withSession(['admin_id' => $admin->id]);

        $this->getJson(route('api.admin.statistics'))
            ->assertOk()
            ->assertExactJson(['data' => ['users' => 1, 'ratings' => 0, 'downloads' => 0, 'uploads' => 0, 'comments' => 2, 'logins' => 0]]);

        $this->getJson(route('api.admin.leaderboard', ['metric' => 'comments']))
            ->assertOk()
            ->assertJsonPath('metric', 'comments')
            ->assertJsonPath('data.0', [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                'activity' => 2, 'ratings' => 0, 'downloads' => 0, 'uploads' => 0, 'comments' => 2, 'logins' => 0,
            ]);

        $this->getJson(route('api.admin.leaderboard', ['metric' => 'nope']))->assertUnprocessable();
    }
}
