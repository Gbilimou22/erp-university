<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Valide les données nécessaires à la création d’une évaluation par un enseignant autorisé. */
class StoreAssessmentRequest extends FormRequest
{
    /**
     * Détermine si le compte courant peut soumettre cette requête.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Définit les règles de validation des champs transmis par la requête.
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject_teacher_assignment_id' => ['required', 'integer', 'exists:subject_teacher_assignments,id'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'type' => ['required', 'string', Rule::in(['cc', 'exam', 'quiz', 'practical'])],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'max_points' => ['required', 'numeric', 'min:1', 'max:100'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
            'anti_cheat_focus_limit' => ['nullable', 'integer', 'min:0', 'max:20'],
        ];
    }

    /**
     * Fournit les messages associés aux erreurs de validation.
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subject_teacher_assignment_id.required' => "L'affectation matière-enseignant est obligatoire.",
            'subject_teacher_assignment_id.exists' => "L'affectation sélectionnée est introuvable.",
            'title.required' => "Le titre de l'évaluation est obligatoire.",
            'type.in' => "Le type d'évaluation est invalide.",
            'weight.min' => "Le poids/coefficient doit être supérieur à 0.",
            'closes_at.after_or_equal' => "La clôture doit être postérieure ou égale à l'ouverture.",
        ];
    }
}