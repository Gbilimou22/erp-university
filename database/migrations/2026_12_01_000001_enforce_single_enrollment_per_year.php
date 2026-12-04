<?php
// Migration : Renforce single enrollment per year.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Contrôle préalable : si des doublons existent déjà, la migration s’arrête et les liste.
        $doublons = DB::table('enrollments')
            ->select('student_id', 'academic_year_id', DB::raw('count(*) as total'))
            ->groupBy('student_id', 'academic_year_id')
            ->havingRaw('count(*) > 1')
            ->limit(20)
            ->get();

        if ($doublons->isNotEmpty()) {
            $liste = $doublons->map(fn ($d) => "étudiant {$d->student_id} / année {$d->academic_year_id} ({$d->total} inscriptions)")->implode('; ');
            throw new RuntimeException("Doublons d’inscription à résoudre avant cette migration : {$liste}");
        }

        // Ajout du statut « cancelled » : une inscription annulée garde sa ligne et son motif.
        DB::statement('ALTER TABLE enrollments DROP CONSTRAINT IF EXISTS enrollments_status_check');
        DB::statement("ALTER TABLE enrollments ADD CONSTRAINT enrollments_status_check CHECK (status IN ('pending','active','suspended','graduated','cancelled'))");

        // Étend ou adapte la table enrollments.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unique(['student_id', 'academic_year_id'], 'enrollments_student_year_unique');
        });
    }

    public function down(): void
    {
        // Étend ou adapte la table enrollments.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique('enrollments_student_year_unique');
            $table->dropColumn(['cancellation_reason', 'cancelled_at']);
        });

        DB::statement('ALTER TABLE enrollments DROP CONSTRAINT IF EXISTS enrollments_status_check');
        DB::statement("ALTER TABLE enrollments ADD CONSTRAINT enrollments_status_check CHECK (status IN ('pending','active','suspended','graduated'))");
    }
};
