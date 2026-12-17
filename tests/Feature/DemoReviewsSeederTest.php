<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\User;
use Database\Seeders\DemoReviewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoReviewsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reviews_published_books_only_and_can_run_again_without_duplicates(): void
    {
        $books = Book::factory()->count(3)->create();
        $pending = Book::factory()->pending()->create();

        $this->seed(DemoReviewsSeeder::class);
        $counts = [User::count(), Rating::count(), Comment::count()];
        $this->seed(DemoReviewsSeeder::class);

        $this->assertSame($counts, [User::count(), Rating::count(), Comment::count()]);
        $this->assertSame(0, $pending->ratings()->count() + $pending->comments()->count());
        foreach ($books as $book) {
            $this->assertGreaterThan(0, $book->ratings()->count());
            $this->assertGreaterThan(0, $book->comments()->count());
        }
    }

    public function test_deleting_the_demo_members_removes_their_reviews_and_keeps_real_ones(): void
    {
        $book = Book::factory()->create();
        $realComment = Comment::factory()->for($book)->create();
        $this->seed(DemoReviewsSeeder::class);

        User::where('email', 'like', '%'.DemoReviewsSeeder::EMAIL_DOMAIN)->delete();

        $this->assertSame([$realComment->id], Comment::pluck('id')->all());
        $this->assertSame(0, Rating::count());
    }
}
