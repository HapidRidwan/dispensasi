<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dispensation_types', function (Blueprint $table) {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('category')
                ->constrained('dispensation_types')
                ->nullOnDelete();
            $table->index(['parent_id', 'is_active']);
        });

        $extracurricularTypeId = DB::table('dispensation_types')
            ->whereNull('parent_id')
            ->where('category', 'ACTIVITY')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['ekstrakurikuler'])
            ->value('id');

        if ($extracurricularTypeId === null) {
            return;
        }

        $activityNames = DB::table('teacher_assignments')
            ->where('assignment_type', 'EXTRACURRICULAR')
            ->whereNotNull('activity_name')
            ->distinct()
            ->pluck('activity_name');

        foreach ($activityNames as $activityName) {
            $name = trim($activityName);

            if ($name === '' || DB::table('dispensation_types')
                ->where('parent_id', $extracurricularTypeId)
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                ->exists()) {
                continue;
            }

            DB::table('dispensation_types')->insert([
                'name' => $name,
                'category' => 'ACTIVITY',
                'parent_id' => $extracurricularTypeId,
                'description' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dispensation_types', function (Blueprint $table) {
            $table->dropIndex(['parent_id', 'is_active']);
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
