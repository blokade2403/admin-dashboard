<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workflow_instances', function (Blueprint $table) {
            $table->foreignUuid('rkbu_change_request_id')
                ->nullable()
                ->unique()
                ->constrained('rkbu_change_requests')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workflow_instances', function (Blueprint $table) {
            $table->dropForeign(['rkbu_change_request_id']);
            $table->dropUnique(['rkbu_change_request_id']);
            $table->dropColumn('rkbu_change_request_id');
        });
    }
};
