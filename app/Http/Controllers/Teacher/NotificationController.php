<?php
// Rôle du fichier : app/Http/Controllers/Teacher/NotificationController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Teacher;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Rôle de la classe : NotificationController — encapsuler uniquement les responsabilités propres à ce domaine.
class NotificationController
{
    // Rôle de la méthode : markRead — met à jour explicitement l’état de l’objet concerné.
    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back();
    }
}
