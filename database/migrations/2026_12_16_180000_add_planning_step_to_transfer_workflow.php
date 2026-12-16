<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        $workflow = DB::table('workflows')->where('modul', 'PERGESERAN RKBU')->first();
        $plannerRole = DB::table('roles')->whereRaw('LOWER(nama_role) = ?', ['perencana'])->first();

        if (! $workflow || ! $plannerRole) {
            return;
        }

        $existingPlannerStep = DB::table('workflow_steps')
            ->where('workflow_id', $workflow->id)
            ->where('validator_type', 'role')
            ->where('role_id', $plannerRole->id)
            ->where('step_order', 1)
            ->exists();
        if ($existingPlannerStep) {
            return;
        }

        DB::transaction(function () use ($workflow, $plannerRole) {
            DB::table('workflow_steps')
                ->where('workflow_id', $workflow->id)
                ->where('step_order', '>=', 1)
                ->increment('step_order');

            $now = now();
            DB::table('workflow_steps')->insert([
                'id' => (string) Str::uuid(),
                'workflow_id' => $workflow->id,
                'validator_type' => 'role',
                'hierarchy_level' => null,
                'position_id' => null,
                'role_id' => $plannerRole->id,
                'validator_role_id' => null,
                'step_order' => 1,
                'approval_type' => 'SEQUENTIAL',
                'is_required' => true,
                'is_pptk_step' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        $workflow = DB::table('workflows')->where('modul', 'PERGESERAN RKBU')->first();
        $plannerRole = DB::table('roles')->whereRaw('LOWER(nama_role) = ?', ['perencana'])->first();
        if (! $workflow || ! $plannerRole) {
            return;
        }

        $plannerStepIds = DB::table('workflow_steps')
            ->where('workflow_id', $workflow->id)
            ->where('validator_type', 'role')
            ->where('role_id', $plannerRole->id)
            ->where('step_order', 1)
            ->pluck('id');
        if ($plannerStepIds->isEmpty()
            || DB::table('approvals')->whereIn('workflow_step_id', $plannerStepIds)->exists()) {
            return;
        }

        DB::table('workflow_steps')->whereIn('id', $plannerStepIds)->delete();
        DB::table('workflow_steps')
            ->where('workflow_id', $workflow->id)
            ->where('step_order', '>', 1)
            ->decrement('step_order');
    }
};
