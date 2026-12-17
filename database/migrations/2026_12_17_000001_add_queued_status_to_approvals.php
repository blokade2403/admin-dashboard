<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE approvals MODIFY status ENUM('pending', 'queued', 'approved', 'rejected', 'revision') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        // Queued approvals are inactive workflow snapshots. Restore them to
        // pending before removing the enum value so rollback remains valid.
        DB::table('approvals')->where('status', 'queued')->update(['status' => 'pending']);
        DB::statement("ALTER TABLE approvals MODIFY status ENUM('pending', 'approved', 'rejected', 'revision') NOT NULL DEFAULT 'pending'");
    }
};
