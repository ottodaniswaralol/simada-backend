<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Milestone extends Model
{
    protected $table = 'milestones';

    protected $fillable = [
        'paket_id', 'tahap', 'urutan', 'status',
        'tgl_target', 'tgl_realisasi', 'catatan',
    ];

    public function paket()
    {
        return $this->belongsTo(PaketPengadaan::class, 'paket_id', 'paket_id');
    }
}