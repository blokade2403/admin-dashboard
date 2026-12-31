<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_shift_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 80)->unique();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('work_shift_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('unit_id')->constrained('units')->cascadeOnDelete();
            $table->date('period_start');
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 24)->default('draft')->index();
            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('approver_assignment_id')->nullable()->constrained('position_assignments')->nullOnDelete();
            $table->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['unit_id', 'period_start', 'version']);
            $table->index(['unit_id', 'period_start', 'status']);
        });

        Schema::create('work_shift_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('schedule_id')->constrained('work_shift_schedules')->cascadeOnDelete();
            $table->foreignUuid('shift_type_id')->constrained('work_shift_types')->restrictOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('shift_date')->index();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['schedule_id', 'shift_date']);
        });

        Schema::create('work_shift_schedule_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('schedule_id')->constrained('work_shift_schedules')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->foreignUuid('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['schedule_id', 'version']);
        });

        Schema::create('work_shift_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('schedule_id')->constrained('work_shift_schedules')->cascadeOnDelete();
            $table->foreignUuid('entry_id')->constrained('work_shift_entries')->cascadeOnDelete();
            $table->foreignUuid('absent_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('substitute_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason_type', 20);
            $table->text('reason_note')->nullable();
            $table->boolean('is_emergency')->default(false);
            $table->string('status', 24)->default('pending')->index();
            $table->foreignUuid('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('approver_assignment_id')->nullable()->constrained('position_assignments')->nullOnDelete();
            $table->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->index(['schedule_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_shift_changes');
        Schema::dropIfExists('work_shift_schedule_versions');
        Schema::dropIfExists('work_shift_entries');
        Schema::dropIfExists('work_shift_schedules');
        Schema::dropIfExists('work_shift_types');
    }
};
