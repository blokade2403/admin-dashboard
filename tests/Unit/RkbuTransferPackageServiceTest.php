<?php

namespace Tests\Unit;

use App\Models\Rkbu\RkbuDetailBarjas;
use App\Models\Rkbu\RkbuDetailPegawai;
use App\Models\Rkbu\RkbuDetailPersediaan;
use App\Services\Workflow\RkbuTransferPackageService;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RkbuTransferPackageServiceTest extends TestCase
{
    #[Test]
    public function it_records_the_unallocated_difference_as_net_reduction(): void
    {
        $difference = app(RkbuTransferPackageService::class)->netReduction(122, 100);

        $this->assertSame(22.0, $difference);
    }

    #[Test]
    public function it_rejects_a_package_that_adds_more_than_it_reduces(): void
    {
        $this->expectException(ValidationException::class);

        app(RkbuTransferPackageService::class)->netReduction(100, 122);
    }

    #[Test]
    public function it_calculates_existing_barang_jasa_additions_from_volume_and_tax(): void
    {
        $detail = new RkbuDetailBarjas();
        $detail->setAttribute('volume_1', 2);
        $detail->setAttribute('volume_2', 3);
        $detail->setAttribute('harga_satuan', 100);
        $detail->setAttribute('ppn', 10);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 660);

        $amount = app(RkbuTransferPackageService::class)
            ->calculateAdditionalAmount('barjas', $detail, 2);

        $this->assertSame(660.0, $amount);
    }

    #[Test]
    public function it_preserves_fractional_volume_in_existing_detail_calculations(): void
    {
        $detail = new RkbuDetailBarjas();
        $detail->setAttribute('volume_1', 1);
        $detail->setAttribute('volume_2', 4);
        $detail->setAttribute('harga_satuan', 10);
        $detail->setAttribute('ppn', 0);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 40);

        $amount = app(RkbuTransferPackageService::class)
            ->calculateAdditionalAmount('barjas', $detail, 0.5);

        $this->assertSame(20.0, $amount);
    }

    #[Test]
    public function it_adds_to_an_existing_detail_after_its_volume_was_reduced_to_zero(): void
    {
        $detail = new RkbuDetailBarjas();
        $detail->setAttribute('volume_1', 0);
        $detail->setAttribute('volume_2', 2);
        $detail->setAttribute('harga_satuan', 100);
        $detail->setAttribute('ppn', 0);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 0);
        $detail->setAttribute('sisa_vol_rkbu', 0);
        $detail->setAttribute('sisa_anggaran_rkbu', 0);

        $amount = app(RkbuTransferPackageService::class)
            ->calculateAdditionalAmount('barjas', $detail, 1);

        $this->assertSame(200.0, $amount);
    }

    #[Test]
    public function it_calculates_existing_inventory_additions_from_planned_quantity(): void
    {
        $detail = new RkbuDetailPersediaan();
        $detail->setAttribute('rencana_pengadaan_tahun_x1', 4);
        $detail->setAttribute('jumlah_volume', 4);
        $detail->setAttribute('harga_satuan', 50);
        $detail->setAttribute('ppn', 10);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 220);

        $amount = app(RkbuTransferPackageService::class)
            ->calculateAdditionalAmount('persediaan', $detail, 3);

        $this->assertSame(165.0, $amount);
    }

    #[Test]
    public function it_calculates_existing_employee_additions_from_additional_months(): void
    {
        $detail = new RkbuDetailPegawai();
        $detail->setAttribute('bulan', 3);
        $detail->setAttribute('gaji_pokok', 1000);
        $detail->setAttribute('koefisien_gaji', 1);
        $detail->setAttribute('remunerasi', 500);
        $detail->setAttribute('koefisien_remunerasi', 1);
        $detail->setAttribute('bpjs_kesehatan', 10);
        $detail->setAttribute('bpjs_tk', 0);
        $detail->setAttribute('bpjs_jht', 0);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 4800);

        $amount = app(RkbuTransferPackageService::class)
            ->calculateAdditionalAmount('pegawai', $detail, 2);

        $this->assertSame(3200.0, $amount);
    }

    #[Test]
    public function it_calculates_barang_jasa_reductions_from_volume_and_tax(): void
    {
        $detail = new RkbuDetailBarjas();
        $detail->setAttribute('volume_1', 5);
        $detail->setAttribute('volume_2', 2);
        $detail->setAttribute('harga_satuan', 100);
        $detail->setAttribute('ppn', 10);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 1100);
        $detail->setAttribute('sisa_vol_rkbu', 8);
        $detail->setAttribute('sisa_anggaran_rkbu', 880);

        $service = app(RkbuTransferPackageService::class);
        $this->assertSame(440.0, $service->calculateReductionAmount('barjas', $detail, 2));

        $service->applyQuantityReduction('barjas', $detail, 2);

        $this->assertSame(3.0, (float) $detail->volume_1);
        $this->assertSame(660.0, (float) $detail->total_anggaran);
        $this->assertSame(4.0, (float) $detail->sisa_vol_rkbu);
        $this->assertSame(440.0, (float) $detail->sisa_anggaran_rkbu);
    }

    #[Test]
    public function it_calculates_inventory_reductions_from_planned_quantity(): void
    {
        $detail = new RkbuDetailPersediaan();
        $detail->setAttribute('rencana_pengadaan_tahun_x1', 10);
        $detail->setAttribute('jumlah_volume', 10);
        $detail->setAttribute('harga_satuan', 50);
        $detail->setAttribute('ppn', 10);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 550);
        $detail->setAttribute('sisa_vol_rkbu', 8);
        $detail->setAttribute('sisa_anggaran_rkbu', 440);

        $service = app(RkbuTransferPackageService::class);
        $this->assertSame(165.0, $service->calculateReductionAmount('persediaan', $detail, 3));

        $service->applyQuantityReduction('persediaan', $detail, 3);

        $this->assertSame(7.0, (float) $detail->rencana_pengadaan_tahun_x1);
        $this->assertSame(385.0, (float) $detail->total_anggaran);
        $this->assertSame(5.0, (float) $detail->sisa_vol_rkbu);
        $this->assertSame(275.0, (float) $detail->sisa_anggaran_rkbu);
    }

    #[Test]
    public function it_calculates_employee_reductions_from_months(): void
    {
        $detail = new RkbuDetailPegawai();
        $detail->setAttribute('bulan', 12);
        $detail->setAttribute('gaji_pokok', 1000);
        $detail->setAttribute('koefisien_gaji', 1);
        $detail->setAttribute('remunerasi', 0);
        $detail->setAttribute('koefisien_remunerasi', 1);
        $detail->setAttribute('bpjs_kesehatan', 10);
        $detail->setAttribute('bpjs_tk', 0);
        $detail->setAttribute('bpjs_jht', 0);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $detail->setAttribute('total_anggaran', 13200);
        $detail->setAttribute('sisa_vol_rkbu', 8);
        $detail->setAttribute('sisa_anggaran_rkbu', 4400);

        $service = app(RkbuTransferPackageService::class);
        $this->assertSame(4400.0, $service->calculateReductionAmount('pegawai', $detail, 4));

        $service->applyQuantityReduction('pegawai', $detail, 4);

        $this->assertSame(8.0, (float) $detail->bulan);
        $this->assertSame(8800.0, (float) $detail->total_anggaran);
        $this->assertSame(4.0, (float) $detail->sisa_vol_rkbu);
        $this->assertSame(0.0, (float) $detail->sisa_anggaran_rkbu);
    }

    #[Test]
    public function it_matches_formula_snapshots_after_json_round_trip_regardless_of_key_order(): void
    {
        $detail = new RkbuDetailBarjas();
        $detail->setAttribute('volume_1', 1);
        $detail->setAttribute('volume_2', 1);
        $detail->setAttribute('harga_satuan', 125);
        $detail->setAttribute('ppn', 0);
        $detail->setAttribute('pergeseran_pengurangan', 0);
        $service = app(RkbuTransferPackageService::class);
        $snapshot = json_decode(json_encode($service->formulaSnapshot('barjas', $detail)), true);
        $snapshot = array_reverse($snapshot, true);

        $this->assertTrue($service->matchesFormulaSnapshot('barjas', $detail, $snapshot));
    }
}
