<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Définit une permission applicative attribuable aux rôles. */
class Permission extends Model
{
    protected $fillable = ['name', 'label'];

    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et Role.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permission');
    }
}
