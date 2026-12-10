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
        Schema::table('dispensations', function (Blueprint $table) {
            $table->string('security_name')->nullable()->after('picket_assignment_id');
        });
        Schema::table('dispensations', function (Blueprint $table) {
            //
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dispensations', function (Blueprint $table) {
            $table->dropColumn('security_name');
        });
        Schema::table('dispensations', function (Blueprint $table) {
            //
        });
    }
};
