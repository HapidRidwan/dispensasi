<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispensations', function (Blueprint $table): void {
            $table->string('letter_kind')->default('STUDENT_PERMIT')->after('type_id');
            $table->text('address')->nullable()->after('destination');
            $table->text('missed_classes')->nullable()->after('address');
        });

        $activityTypeIds = DB::table('dispensation_types')
            ->where('category', 'ACTIVITY')
            ->pluck('id');

        if ($activityTypeIds->isNotEmpty()) {
            DB::table('dispensations')
                ->whereIn('type_id', $activityTypeIds)
                ->update(['letter_kind' => 'TEACHER_DUTY']);
        }
    }

    public function down(): void
    {
        Schema::table('dispensations', function (Blueprint $table): void {
            $table->dropColumn(['letter_kind', 'address', 'missed_classes']);
        });
    }
};
