<?php

namespace Tests\Unit;

use App\Models\Rkbu\RkbuDetailBarjas;
use App\Services\Workflow\UsulanBelanjaBalanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UsulanBelanjaBalanceServiceTest extends TestCase
{
    #[Test]
    public function it_applies_reservations_to_a_support_collection_of_details(): void
    {
        Schema::dropIfExists('usulan_belanja_items');
        Schema::dropIfExists('usulan_belanjas');
        Schema::create('usulan_belanjas', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('status_usulan');
        });
        Schema::create('usulan_belanja_items', function (Blueprint $table) {
            $table->string('usulan_belanja_id');
            $table->string('detail_type');
            $table->string('detail_id');
            $table->decimal('volume', 12, 2);
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('ppn', 5, 2)->nullable();
        });

        try {
            DB::table('usulan_belanjas')->insert([
                'id' => 'usulan-1',
                'status_usulan' => 'approved',
            ]);
            DB::table('usulan_belanja_items')->insert([
                'usulan_belanja_id' => 'usulan-1',
                'detail_type' => 'barjas',
                'detail_id' => 'detail-1',
                'volume' => 0.5,
                'harga_satuan' => 40,
                'ppn' => 10,
            ]);

            $detail = new RkbuDetailBarjas();
            $detail->setAttribute('id', 'detail-1');
            $detail->setAttribute('jumlah_volume', 2);
            $detail->setAttribute('total_anggaran', 100);
            $detail->setAttribute('sisa_vol_rkbu', 2);
            $detail->setAttribute('sisa_anggaran_rkbu', 100);

            app(UsulanBelanjaBalanceService::class)->applyToCollection(collect([$detail]));

            $this->assertSame(1.5, (float) $detail->sisa_vol_rkbu);
            $this->assertSame(78.0, (float) $detail->sisa_anggaran_rkbu);
        } finally {
            Schema::dropIfExists('usulan_belanja_items');
            Schema::dropIfExists('usulan_belanjas');
        }
    }
}
