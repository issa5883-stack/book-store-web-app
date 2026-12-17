<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Invented members who rate and comment on the published books, for demos only. Safe to run again.
 * Their emails all end with EMAIL_DOMAIN: deleting those users also deletes their ratings and comments.
 */
class DemoReviewsSeeder extends Seeder
{
    use WithoutModelEvents;

    public const EMAIL_DOMAIN = '@demo.example.com';

    /** @var array<string, string> */
    private const MEMBERS = [
        'sara' => 'سارة أحمد', 'omar' => 'عمر خالد', 'layla' => 'ليلى حسن', 'yousef' => 'يوسف علي',
        'noor' => 'نور محمد', 'hassan' => 'حسن كريم', 'mariam' => 'مريم سالم', 'ali' => 'علي جاسم',
        'zainab' => 'زينب عباس', 'mustafa' => 'مصطفى رائد', 'daniel' => 'Daniel Reed', 'emma' => 'Emma Clark',
    ];

    /** Given in turn, so every book gets a different but mostly positive mix. */
    private const STARS = [5, 4, 5, 3, 4, 5, 2, 4, 5, 4, 3];

    /** @var array<string, list<string>> */
    private const COMMENTS = [
        'good' => [
            'كتاب رائع ومفيد جداً، أنصح الجميع بقراءته.',
            'أسلوب الكاتب واضح وسهل، أنهيته في أيام قليلة.',
            'من أفضل الكتب التي قرأتها هذا العام.',
            'Clear, useful and well organised. I will read it again.',
            'استفدت منه كثيراً، شكراً لمن شاركه.',
            'محتوى غني وأفكار تستحق التأمل.',
            'Highly recommended, it was worth my time.',
        ],
        'average' => [
            'كتاب جيد، لكن بعض الفصول طويلة أكثر من اللازم.',
            'الفكرة جميلة، وكنت أتمنى أمثلة أكثر.',
            'Good overall, but a little slow in the middle.',
        ],
        'low' => [
            'لم يناسبني كثيراً، ربما يفيد غيري.',
            'توقعت محتوى أعمق من ذلك.',
        ],
    ];

    public function run(): void
    {
        $members = collect(self::MEMBERS)
            ->map(fn (string $name, string $key) => User::firstOrCreate(
                ['email' => $key.self::EMAIL_DOMAIN],
                ['name' => $name, 'password' => Str::random(40)], // nobody signs in to these accounts
            ))
            ->values();

        foreach (Book::approved()->orderBy('id')->get()->values() as $bookIndex => $book) {
            $this->review($book, $bookIndex, $members->all());
        }
    }

    /**
     * @param  list<User>  $members
     */
    private function review(Book $book, int $bookIndex, array $members): void
    {
        $reviewersCount = 5 + ($bookIndex * 3) % 7;
        $usedComments = ['good' => $bookIndex, 'average' => $bookIndex, 'low' => $bookIndex];

        for ($i = 0; $i < $reviewersCount; $i++) {
            $member = $members[($bookIndex * 5 + $i) % count($members)];
            $stars = self::STARS[($bookIndex * 4 + $i) % count(self::STARS)];

            $book->rateBy($member, $stars);

            if ($i % 2 === 1) {
                continue; // about half of the members rate without commenting
            }

            $tone = match (true) {
                $stars >= 4 => 'good',
                $stars === 3 => 'average',
                default => 'low',
            };
            $body = self::COMMENTS[$tone][$usedComments[$tone]++ % count(self::COMMENTS[$tone])];

            $this->comment($book, $member, $body, $i / $reviewersCount);
        }
    }

    /**
     * Dates are spread between the book's publication and today.
     */
    private function comment(Book $book, User $member, string $body, float $position): void
    {
        if ($book->comments()->where('user_id', $member->id)->exists()) {
            return;
        }

        $publishedAt = $book->created_at ?? now();
        $writtenAt = Carbon::createFromTimestamp(
            (int) ($publishedAt->timestamp + (now()->timestamp - $publishedAt->timestamp) * $position)
        );

        $comment = new Comment(['user_id' => $member->id, 'book_id' => $book->id, 'body' => $body]);
        $comment->created_at = $writtenAt;
        $comment->updated_at = $writtenAt;
        $comment->save();
    }
}
