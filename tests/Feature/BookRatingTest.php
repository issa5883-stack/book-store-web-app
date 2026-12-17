<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BookRatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_rate_a_book(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)
            ->put(route('books.rating.update', $book), ['stars' => 4])
            ->assertRedirect(route('books.show', $book))
            ->assertSessionHas('success');

        $rating = Rating::sole();
        $this->assertSame([$user->id, $book->id, 4], [$rating->user_id, $rating->book_id, $rating->stars]);
    }

    public function test_rating_again_updates_the_previous_rating(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->put(route('books.rating.update', $book), ['stars' => 2]);
        $this->actingAs($user)->put(route('books.rating.update', $book), ['stars' => 5]);

        $this->assertSame(5, Rating::sole()->stars);
    }

    public function test_guests_cannot_rate(): void
    {
        $book = Book::factory()->create();

        $this->put(route('books.rating.update', $book), ['stars' => 4])->assertRedirect(route('login'));

        $this->assertSame(0, Rating::count());
    }

    #[TestWith([0])]
    #[TestWith([6])]
    #[TestWith(['2.5'])]
    #[TestWith([null])]
    public function test_invalid_stars_are_rejected(mixed $stars): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('books.rating.update', Book::factory()->create()), ['stars' => $stars])
            ->assertSessionHasErrors('stars');

        $this->assertSame(0, Rating::count());
    }

    public function test_books_waiting_for_review_cannot_be_rated(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('books.rating.update', Book::factory()->pending()->create()), ['stars' => 4])
            ->assertNotFound();
    }

    public function test_unrated_books_show_empty_stars_on_their_card(): void
    {
        Book::factory()->create();

        $this->get(route('books.index'))->assertOk()->assertSee('No ratings yet')->assertSee('width: 0%', false)->assertSee('(0)');
    }

    public function test_average_and_number_of_ratings_are_displayed(): void
    {
        $book = Book::factory()->create();
        foreach ([5, 4, 4] as $stars) {
            Rating::factory()->for($book)->create(['stars' => $stars]);
        }

        $this->get(route('books.show', $book))->assertOk()->assertSee('4.3')->assertSee('3 ratings');
        $this->get(route('books.index'))->assertOk()->assertSee('Rated 4.3 out of 5')->assertSee('width: 86%', false)->assertSee('(3)');
    }
}
