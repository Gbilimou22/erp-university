<?php
// Rôle du fichier : app/Models/Payment.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : Payment — encapsuler uniquement les responsabilités propres à ce domaine.
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_fee_id',
        'reference_number',
        'amount',
        'payment_method',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    // Rôle de la méthode : studentFee — effectue le traitement métier propre à studentFee.
    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }
}
