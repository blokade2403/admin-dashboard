<?php

namespace App\Models\Rkbu;

use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RkbuChangeRequestLine extends Model
{
    use HasUuids;

    protected $table = 'rkbu_change_request_lines';

    protected $fillable = [
        'rkbu_change_request_id',
        'line_type',
        'destination_type',
        'rkbu_id',
        'sub_kategori_rkbu_id',
        'module',
        'amount',
        'amount_before',
        'detail_payload',
        'created_rkbu_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_before' => 'decimal:2',
            'detail_payload' => 'array',
        ];
    }

    public function changeRequest()
    {
        return $this->belongsTo(RkbuChangeRequest::class, 'rkbu_change_request_id');
    }

    public function rkbu()
    {
        return $this->belongsTo(Rkbu::class);
    }

    public function subKategori()
    {
        return $this->belongsTo(SubKategoriRkbu::class, 'sub_kategori_rkbu_id', 'id_sub_kategori_rkbu');
    }

    public function createdRkbu()
    {
        return $this->belongsTo(Rkbu::class, 'created_rkbu_id');
    }
}
