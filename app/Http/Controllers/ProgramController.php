<?php
// FICHIER MAINTENABLE : app/Http/Controllers/ProgramController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// SECTION FRANCAISE : classe ProgramController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class ProgramController extends Controller
{
    //
    // SECTION FRANCAISE : methode store — execute la logique metier puis controle, retourne ou persiste le resultat.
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
