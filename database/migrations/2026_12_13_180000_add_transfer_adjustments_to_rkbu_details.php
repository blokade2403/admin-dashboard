<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const DETAIL_TABLES = [
        'rkbu_detail_barjass',
        'rkbu_detail_modals',
        'rkbu_detail_modal_alkes',
        'rkbu_detail_persediaans',
        'rkbu_detail_pegawais',
    ];

    public function up(): void
    {
        foreach (self::DETAIL_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('pergeseran_pengurangan', 18, 2)->default(0);
            });
        }
    }

    public function down(): void
    {
        foreach (self::DETAIL_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('pergeseran_pengurangan');
            });
        }
    }
};
