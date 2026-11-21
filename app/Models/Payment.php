<?php
// FICHIER MAINTENABLE : app/Models/Payment.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe Payment — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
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

    // SECTION FRANCAISE : methode studentFee — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }
}
