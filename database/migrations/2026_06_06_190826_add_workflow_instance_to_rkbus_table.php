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
        // The legacy migration predates the RKBU table creation migration.
        // It is intentionally a no-op once that table is created later.
        if (! Schema::hasTable('rkbus')) {
            return;
        }

        Schema::table('rkbus', function (Blueprint $table) {
            //
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rkbus', function (Blueprint $table) {
            //
        });
    }
};
