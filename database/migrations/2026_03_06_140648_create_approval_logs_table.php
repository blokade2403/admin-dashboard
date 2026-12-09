<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // The failed first attempt may leave the table behind because MySQL
        // commits DDL before adding foreign keys. Keep retries safe.
        if (Schema::hasTable('approval_logs')) {
            return;
        }

        Schema::create('approval_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('approval_id')
                ->constrained('approvals')
                ->cascadeOnDelete();

            $table->foreignUuid('workflow_instance_id')
                ->constrained('workflow_instances')
                ->cascadeOnDelete();

            $table->foreignUuid('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('position_id')
                ->nullable()
                ->constrained('positions')
                ->nullOnDelete();

            // position_assignments is created by a later migration. Its
            // foreign key is attached after that table exists.
            $table->uuid('position_assignment_id')->nullable();

            $table->enum('aksi', [
                'submit',
                'approved',
                'revision',
                'rejected',
                'delegated',
                'cancel'
            ]);

            $table->text('catatan')->nullable();

            $table->timestamp('aksi_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_logs');
    }
};
