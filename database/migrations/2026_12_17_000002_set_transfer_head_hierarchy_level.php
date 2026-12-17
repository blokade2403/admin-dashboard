<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $workflow = DB::table('workflows')->where('modul', 'PERGESERAN RKBU')->first();
        if (! $workflow) {
            return;
        }

        DB::table('workflow_steps')
            ->where('workflow_id', $workflow->id)
            ->where('step_order', 2)
            ->where('validator_type', 'hierarchy')
            ->update(['hierarchy_level' => 2, 'updated_at' => now()]);
    }

    public function down(): void
    {
        $workflow = DB::table('workflows')->where('modul', 'PERGESERAN RKBU')->first();
        if (! $workflow) {
            return;
        }

        DB::table('workflow_steps')
            ->where('workflow_id', $workflow->id)
            ->where('step_order', 2)
            ->where('validator_type', 'hierarchy')
            ->update(['hierarchy_level' => 1, 'updated_at' => now()]);
    }
};
