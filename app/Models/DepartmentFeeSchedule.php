<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Définit les frais et la réduction de règlement intégral applicables à un département et une année. */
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
        'full_payment_discount_type',
        'full_payment_discount_value',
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
        'full_payment_discount_value' => 'decimal:2',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AcademicYear.
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
