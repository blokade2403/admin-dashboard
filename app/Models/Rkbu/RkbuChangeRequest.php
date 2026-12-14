<?php

namespace App\Models\Rkbu;

use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\UserProfil\User;
use App\Models\WorkFlow\WorkflowInstance;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RkbuChangeRequest extends Model
{
    use HasUuids;

    protected $table = 'rkbu_change_requests';

    protected $fillable = [
        'tahun_anggaran_id', 'rkbu_id', 'requested_by', 'confirmed_by', 'processed_by',
        'sub_kategori_rkbu_id', 'module', 'jenis_permintaan', 'jenis_sumber_dana',
        'nama_barang', 'spesifikasi', 'detail_payload', 'nilai_anggaran_diminta', 'nilai_anggaran_sebelum',
        'rekening_belanja_asal_id', 'jenis_sumber_dana_sebelum', 'alasan',
        'surat_usulan_path', 'surat_usulan_name', 'status', 'catatan_konfirmasi',
        'confirmed_at', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'nilai_anggaran_diminta' => 'decimal:2',
            'nilai_anggaran_sebelum' => 'decimal:2',
            'detail_payload' => 'array',
            'confirmed_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function tahunAnggaran() { return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran_id'); }
    public function rkbu() { return $this->belongsTo(Rkbu::class); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function confirmer() { return $this->belongsTo(User::class, 'confirmed_by'); }
    public function processor() { return $this->belongsTo(User::class, 'processed_by'); }
    public function subKategori() { return $this->belongsTo(SubKategoriRkbu::class, 'sub_kategori_rkbu_id', 'id_sub_kategori_rkbu'); }
    public function lines() { return $this->hasMany(RkbuChangeRequestLine::class, 'rkbu_change_request_id'); }
    public function workflowInstance() { return $this->hasOne(WorkflowInstance::class, 'rkbu_change_request_id'); }
}
