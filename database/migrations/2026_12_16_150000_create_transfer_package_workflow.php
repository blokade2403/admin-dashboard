<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        if (DB::table('workflows')->where('modul', 'PERGESERAN RKBU')->exists()) {
            return;
        }

        $now = now();
        $workflowId = (string) Str::uuid();
        DB::table('workflows')->insert([
            'id' => $workflowId,
            'kode' => 'PERGESERAN_RKBU',
            'nama_workflow' => 'Workflow Pergeseran RKBU',
            'modul' => 'PERGESERAN RKBU',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('workflow_steps')->insert([
            [
                'id' => (string) Str::uuid(),
                'workflow_id' => $workflowId,
                'validator_type' => 'hierarchy',
                'hierarchy_level' => 1,
                'position_id' => null,
                'role_id' => null,
                'validator_role_id' => null,
                'step_order' => 1,
                'approval_type' => 'PARALLEL',
                'is_required' => true,
                'is_pptk_step' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => (string) Str::uuid(),
                'workflow_id' => $workflowId,
                'validator_type' => 'hierarchy',
                'hierarchy_level' => 1,
                'position_id' => null,
                'role_id' => null,
                'validator_role_id' => null,
                'step_order' => 2,
                'approval_type' => 'SEQUENTIAL',
                'is_required' => true,
                'is_pptk_step' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        $workflow = DB::table('workflows')
            ->where('modul', 'PERGESERAN RKBU')
            ->where('nama_workflow', 'Workflow Pergeseran RKBU')
            ->first();

        if (! $workflow || DB::table('workflow_instances')->where('workflow_id', $workflow->id)->exists()) {
            return;
        }

        DB::table('workflow_steps')->where('workflow_id', $workflow->id)->delete();
        DB::table('workflows')->where('id', $workflow->id)->delete();
    }
};
