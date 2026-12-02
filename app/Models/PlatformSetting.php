<?php
// Rôle du fichier : app/Models/PlatformSetting.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Rôle de la classe : PlatformSetting — encapsuler uniquement les responsabilités propres à ce domaine.
class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];
}
