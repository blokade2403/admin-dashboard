<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rkbu_change_request_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rkbu_change_request_id')
                ->constrained('rkbu_change_requests')
                ->cascadeOnDelete();
            $table->string('line_type', 20);
            $table->string('destination_type', 20)->nullable();
            $table->foreignUuid('rkbu_id')->nullable()->constrained('rkbus')->nullOnDelete();
            $table->foreignUuid('sub_kategori_rkbu_id')->nullable()
                ->references('id_sub_kategori_rkbu')->on('sub_kategori_rkbus')->nullOnDelete();
            $table->string('module', 40);
            $table->decimal('amount', 18, 2);
            $table->decimal('amount_before', 18, 2)->nullable();
            $table->json('detail_payload')->nullable();
            $table->foreignUuid('created_rkbu_id')->nullable()->constrained('rkbus')->nullOnDelete();
            $table->timestamps();
            $table->index(['rkbu_id', 'line_type']);
            $table->index(['rkbu_change_request_id', 'line_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rkbu_change_request_lines');
    }
};
