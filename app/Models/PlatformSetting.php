<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Stocke les paramètres globaux utilisés par la plateforme universitaire. */
class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];
}
