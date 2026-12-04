<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\PlatformSetting;
use UnexpectedValueException;

/** Centralise les pièces exigées et vérifie si un dossier d’admission est complet. */
class AdmissionDocumentRequirements
{
    public const SETTING_KEY = 'admission_required_documents';

    public const DEFAULTS = [
        'Diplôme/relevé',
        'Acte de naissance',
    ];

    /**
     * Retourne la liste configurée des pièces obligatoires, ou les exigences par défaut si aucun réglage n’existe; rejette une configuration invalide.
     */
    public function all(): array
    {
        $value = PlatformSetting::query()->where('key', self::SETTING_KEY)->value('value');
        if ($value === null) {
            return self::DEFAULTS;
        }

        $documents = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($documents) || ! array_is_list($documents)) {
            throw new UnexpectedValueException('La configuration des pièces obligatoires d’admission est invalide.');
        }

        foreach ($documents as $document) {
            if (! is_string($document) || trim($document) === '') {
                throw new UnexpectedValueException('La configuration des pièces obligatoires d’admission est invalide.');
            }
        }

        return array_map('trim', $documents);
    }

    /**
     * Enregistre sous forme JSON la liste des types de pièces obligatoires pour les admissions.
     */
    public function save(array $documents): void
    {
        PlatformSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => json_encode(array_values($documents), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
        );
    }

    /**
     * Normalise un type de pièce en supprimant les espaces périphériques et en ignorant la casse.
     */
    public function normalize(string $document): string
    {
        return mb_strtolower(trim($document), 'UTF-8');
    }

    /**
     * Signale les pièces obligatoires absentes ou non vérifiées parmi les versions les plus récentes du dossier.
     */
    public function readinessError(Admission $admission): ?string
    {
        $requiredDocuments = $this->all();
        $requiredTypes = collect($requiredDocuments)->map(fn ($document) => $this->normalize($document));
        $latestDocuments = $admission->documents()->orderByDesc('id')->get()
            ->unique(fn (AdmissionDocument $document) => $this->normalize($document->document_type));
        $presentTypes = $latestDocuments->map(
            fn (AdmissionDocument $document) => $this->normalize($document->document_type),
        );
        $missingDocuments = collect($requiredDocuments)->filter(
            fn ($document) => ! $presentTypes->contains($this->normalize($document)),
        );
        $unverifiedDocuments = $latestDocuments->filter(
            fn (AdmissionDocument $document) => $requiredTypes->contains($this->normalize($document->document_type))
                && $document->verification_status !== 'verified',
        );

        if ($missingDocuments->isEmpty() && $unverifiedDocuments->isEmpty()) {
            return null;
        }

        $details = [];
        if ($missingDocuments->isNotEmpty()) {
            $details[] = 'pièces manquantes : '.$missingDocuments->implode(', ');
        }
        if ($unverifiedDocuments->isNotEmpty()) {
            $details[] = 'pièces à vérifier : '.$unverifiedDocuments->pluck('document_type')->implode(', ');
        }

        return 'La candidature ne peut pas être acceptée ni convertie en inscription avant le dépôt et la vérification des pièces obligatoires ('.implode('; ', $details).').';
    }
}
