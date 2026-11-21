<?php
// Rôle du fichier : app/Models/StudentFee.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : StudentFee — encapsuler uniquement les responsabilités propres à ce domaine.
class StudentFee extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'title',
        'fee_type',
        'installment_number',
        'amount',
        'due_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'installment_number' => 'integer',
    ];

    // Rôle de la méthode : enrollment — effectue le traitement métier propre à enrollment.
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    // Rôle de la méthode : payments — effectue le traitement métier propre à payments.
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
