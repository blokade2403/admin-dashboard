<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->uuid('validator_role_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('approvals')->whereNull('validator_role_id')->exists()) {
            throw new RuntimeException('Tidak dapat mengembalikan validator_role_id menjadi wajib karena ada approval tanpa validator role.');
        }

        Schema::table('approvals', function (Blueprint $table) {
            $table->uuid('validator_role_id')->nullable(false)->change();
        });
    }
};
