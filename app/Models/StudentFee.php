<?php
// FICHIER MAINTENABLE : app/Models/StudentFee.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe StudentFee — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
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

    // SECTION FRANCAISE : methode enrollment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    // SECTION FRANCAISE : methode payments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
