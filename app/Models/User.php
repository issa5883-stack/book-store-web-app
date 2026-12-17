<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Ratings, uploads and comments together. */
    public const METRIC_ACTIVITY = 'activity';

    /** @var list<string> */
    public const LEADERBOARD_METRICS = [self::METRIC_ACTIVITY, 'ratings', 'downloads', 'uploads', 'comments', 'logins'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'first_login_notification_sent_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Books this user submitted (pending, approved or rejected).
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    public function logins(): HasMany
    {
        return $this->hasMany(Login::class);
    }

    /**
     * Connect a Google account. Google has confirmed the email address, so it becomes verified.
     */
    public function linkGoogle(string $googleId): void
    {
        $this->forceFill([
            'google_id' => $googleId,
            'email_verified_at' => $this->email_verified_at ?? now(),
        ])->save();
    }

    /**
     * Forget that the first-login email was sent, because it could not be delivered.
     */
    public function resetFirstLoginNotification(): void
    {
        static::whereKey($this->id)->update(['first_login_notification_sent_at' => null]);
    }

    /**
     * Users ranked by one of LEADERBOARD_METRICS, without those who scored zero.
     * All counts are calculated by the database in a single query.
     *
     * @return Builder<User>
     */
    public static function leaderboard(string $metric): Builder
    {
        $activity = 'ratings_count + books_count + comments_count';

        $column = match ($metric) {
            self::METRIC_ACTIVITY => 'activity_count',
            'uploads' => 'books_count',
            'ratings', 'downloads', 'comments', 'logins' => $metric.'_count',
        };

        $usersWithCounts = static::query()
            ->select(['id', 'name', 'email', 'created_at'])
            ->withCount(['ratings', 'downloads', 'books', 'comments', 'logins']);

        return static::query()
            ->fromSub($usersWithCounts, 'users')
            ->select('*')
            ->selectRaw("{$activity} as activity_count")
            ->when(
                $metric === self::METRIC_ACTIVITY,
                fn (Builder $query) => $query->whereRaw("{$activity} > 0"),
                fn (Builder $query) => $query->where($column, '>', 0),
            )
            ->orderByDesc($column)
            ->orderBy('id');
    }

    /**
     * Site-wide totals shown above the leaderboards.
     *
     * @return array{users: int, ratings: int, downloads: int, uploads: int, comments: int, logins: int}
     */
    public static function activityTotals(): array
    {
        return [
            'users' => static::count(),
            'ratings' => Rating::count(),
            'downloads' => Download::count(),
            'uploads' => Book::whereNotNull('user_id')->count(),
            'comments' => Comment::count(),
            'logins' => Login::count(),
        ];
    }
}
