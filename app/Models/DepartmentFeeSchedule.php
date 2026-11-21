<?php
// FICHIER MAINTENABLE : app/Models/DepartmentFeeSchedule.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe DepartmentFeeSchedule — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class DepartmentFeeSchedule extends Model
{
    protected $fillable = [
        'department_id',
        'academic_year_id',
        'registration_amount',
        'registration_due_date',
        'tuition_installment_1_amount',
        'tuition_installment_1_due_date',
        'tuition_installment_2_amount',
        'tuition_installment_2_due_date',
        'tuition_installment_3_amount',
        'tuition_installment_3_due_date',
    ];

    protected $casts = [
        'registration_amount' => 'decimal:2',
        'registration_due_date' => 'date:Y-m-d',
        'tuition_installment_1_amount' => 'decimal:2',
        'tuition_installment_1_due_date' => 'date:Y-m-d',
        'tuition_installment_2_amount' => 'decimal:2',
        'tuition_installment_2_due_date' => 'date:Y-m-d',
        'tuition_installment_3_amount' => 'decimal:2',
        'tuition_installment_3_due_date' => 'date:Y-m-d',
    ];

    // SECTION FRANCAISE : methode department — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // SECTION FRANCAISE : methode academicYear — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
