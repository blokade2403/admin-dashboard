<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rkbu_change_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tahun_anggaran_id')->constrained('tahun_anggarans')->cascadeOnDelete();
            $table->foreignUuid('rkbu_id')->nullable()->constrained('rkbus')->nullOnDelete();
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('sub_kategori_rkbu_id')->nullable()->references('id_sub_kategori_rkbu')->on('sub_kategori_rkbus')->nullOnDelete();
            $table->string('module', 40);
            $table->string('jenis_permintaan', 30);
            $table->string('jenis_sumber_dana', 20)->default('BLUD');
            $table->string('nama_barang', 255)->nullable();
            $table->text('spesifikasi')->nullable();
            $table->decimal('nilai_anggaran_diminta', 18, 2)->nullable();
            $table->text('alasan');
            $table->string('surat_usulan_path');
            $table->string('surat_usulan_name');
            $table->string('status', 30)->default('pending');
            $table->text('catatan_konfirmasi')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['tahun_anggaran_id', 'status']);
            $table->index(['requested_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rkbu_change_requests');
    }
};
