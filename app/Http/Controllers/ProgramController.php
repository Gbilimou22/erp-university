<?php
// Rôle du fichier : app/Http/Controllers/ProgramController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Rôle de la classe : ProgramController — encapsuler uniquement les responsabilités propres à ce domaine.
class ProgramController extends Controller
{
    //
    // Rôle de la méthode : store — valide puis enregistre une nouvelle ressource.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'department_id'  => 'required|exists:departments,id',
            'code'           => 'required|string|max:20|unique:programs,code',
            'name'           => 'required|string|max:150',
            'degree_level'   => 'required|in:LICENCE,MASTER,DOCTORAT,DUT',
            'duration_years' => 'required|integer|min:1|max:8',
        ]);

        Program::create($validated);

        return redirect()->back();
    }
}
