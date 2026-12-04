<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Regroupe les permissions applicatives et les comptes associés à un rôle. */
class Role extends Model
{
    protected $fillable = ['name', 'label'];

    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et User.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user');
    }

    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et Permission.
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }
}
