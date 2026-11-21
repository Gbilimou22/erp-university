<?php
// FICHIER MAINTENABLE : app/Models/PlatformSetting.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// SECTION FRANCAISE : classe PlatformSetting — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];
}
