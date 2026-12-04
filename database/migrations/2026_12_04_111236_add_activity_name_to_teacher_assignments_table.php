<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('teacher_assignments', function (Blueprint $table) {
            Schema::table('teacher_assignments', function (Blueprint $table) {
                $table->string('activity_name')->nullable()->after('assignment_type');
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teacher_assignments', function (Blueprint $table) {
            Schema::table('teacher_assignments', function (Blueprint $table) {
                $table->dropColumn('activity_name');
            });
        });
    }
};
