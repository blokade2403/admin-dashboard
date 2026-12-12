<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('rkbu_change_requests', function (Blueprint $table) {
            $table->decimal('nilai_anggaran_sebelum', 18, 2)->nullable()->after('nilai_anggaran_diminta');
            $table->foreignUuid('rekening_belanja_asal_id')->nullable()->after('nilai_anggaran_sebelum')
                ->references('id_kode_rekening_belanja')->on('rekening_belanjas')->nullOnDelete();
            $table->string('jenis_sumber_dana_sebelum', 20)->nullable()->after('rekening_belanja_asal_id');
        });
    }

    public function down(): void
    {
        Schema::table('rkbu_change_requests', function (Blueprint $table) {
            $table->dropForeign(['rekening_belanja_asal_id']);
            $table->dropColumn(['nilai_anggaran_sebelum', 'rekening_belanja_asal_id', 'jenis_sumber_dana_sebelum']);
        });
    }
};
