<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationNumberGenerator
{
    /**
     * Format : initiales des prénoms et du nom + mois de naissance + année de naissance
     * + deux chiffres de l'année d'inscription + code de département sur quatre caractères.
     * Exemple : Mariam Fatou Diallo, née en janvier 2004, inscrite en 2026 en INFO : MFD010426INFO.
     */
    public function generate(string $firstNames, string $lastName, CarbonInterface|string $birthDate, Department $department, ?CarbonInterface $enrolledAt = null): string
    {
        $birth = $birthDate instanceof CarbonInterface ? $birthDate : Carbon::parse($birthDate);
        $enrollmentDate = $enrolledAt ?? now();

        // Les prénoms composés sont traités mot par mot afin de conserver une initiale par prénom.
        $identityParts = preg_split('/[\s\-]+/', trim(Str::ascii("{$firstNames} {$lastName}"))) ?: [];
        $initials = collect($identityParts)
            ->filter()
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');

        // Le code officiel du département est privilégié; le nom est utilisé uniquement en secours.
        $departmentCode = preg_replace('/[^A-Za-z0-9]/', '', Str::ascii((string) $department->code));
        if (strlen($departmentCode) < 4) {
            $departmentCode = preg_replace('/[^A-Za-z0-9]/', '', Str::ascii((string) $department->name));
        }
        $suffix = Str::upper(Str::substr(str_pad($departmentCode, 4, 'X'), 0, 4));
        $base = "{$initials}{$birth->format('m')}{$birth->format('y')}{$enrollmentDate->format('y')}{$suffix}";

        // Le compteur porte sur la base matricule complète et est verrouillé pour éviter
        // que deux inscriptions concurrentes reçoivent la même valeur finale.
        return DB::transaction(function () use ($base): string {
            DB::table('registration_counters')->insertOrIgnore([
                'scope' => $base,
                'last_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('registration_counters')
                ->where('scope', $base)
                ->lockForUpdate()
                ->first();
            $sequence = (int) ($counter->last_value ?? 0);

            do {
                $candidate = $sequence === 0
                    ? $base
                    : $base.'-'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
                $sequence++;
            } while (Student::query()->where('registration_number', $candidate)->exists());

            DB::table('registration_counters')
                ->where('scope', $base)
                ->update([
                    'last_value' => $sequence - 1,
                    'updated_at' => now(),
                ]);

            return $candidate;
        });
    }
}
