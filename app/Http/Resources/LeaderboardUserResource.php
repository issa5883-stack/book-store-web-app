<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A user loaded by User::leaderboard(), with their activity counts.
 *
 * @mixin User
 */
class LeaderboardUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'activity' => (int) $this->activity_count,
            'ratings' => (int) $this->ratings_count,
            'downloads' => (int) $this->downloads_count,
            'uploads' => (int) $this->books_count,
            'comments' => (int) $this->comments_count,
            'logins' => (int) $this->logins_count,
        ];
    }
}
