<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Teacher/NotificationController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Teacher;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// SECTION FRANCAISE : classe NotificationController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class NotificationController
{
    // SECTION FRANCAISE : methode markRead — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back();
    }
}
