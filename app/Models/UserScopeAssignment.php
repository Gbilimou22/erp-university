<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Associe un compte à un périmètre académique de faculté ou de département. */
class UserScopeAssignment extends Model
{
    protected $fillable = ['user_id', 'scope_type', 'scope_id'];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
