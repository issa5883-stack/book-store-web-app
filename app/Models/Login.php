<?php

namespace App\Models;

use Database\Factories\LoginFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One successful sign-in of a user, written by the RecordLogin listener.
 */
class Login extends Model
{
    /** @use HasFactory<LoginFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
