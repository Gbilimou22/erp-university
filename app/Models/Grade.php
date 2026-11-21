<?php
// FICHIER MAINTENABLE : app/Models/Grade.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe Grade — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'subject_id',
        'score',
        'type',
        'assessment_label',
        'assessment_id',
        'entered_by',
        'status',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'published_at' => 'datetime',
    ];

    // SECTION FRANCAISE : methode enrollment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    // SECTION FRANCAISE : methode subject — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    // SECTION FRANCAISE : methode assessment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    // SECTION FRANCAISE : methode enteredBy — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    // SECTION FRANCAISE : methode publishedBy — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
