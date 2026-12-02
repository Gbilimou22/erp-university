<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\PlatformSetting;
use UnexpectedValueException;

class AdmissionDocumentRequirements
{
    public const SETTING_KEY = 'admission_required_documents';

    public const DEFAULTS = [
        'Diplôme/relevé',
        'Acte de naissance',
    ];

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

    public function save(array $documents): void
    {
        PlatformSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => json_encode(array_values($documents), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
        );
    }

    public function normalize(string $document): string
    {
        return mb_strtolower(trim($document), 'UTF-8');
    }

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
