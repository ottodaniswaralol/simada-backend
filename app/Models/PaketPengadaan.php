<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaketPengadaan extends Model
{
    protected $table      = 'paket_pengadaan';
    protected $primaryKey = 'paket_id';

    protected $fillable = [
        'kode_paket', 'nama_paket', 'metode', 'jenis_barang',
        'pagu', 'hps', 'tahun', 'status', 'sumber_dana',
        'keterangan', 'opd_id', 'ppk_id',
    ];

    public function opd()
    {
        return $this->belongsTo(Opd::class, 'opd_id', 'opd_id');
    }

    public function ppk()
    {
        return $this->belongsTo(User::class, 'ppk_id', 'user_id');
    }

    public function dokumen()
    {
        return $this->hasMany(Dokumen::class, 'paket_id', 'paket_id');
    }

    public function milestones()
    {
        return $this->hasMany(Milestone::class, 'paket_id', 'paket_id')
                    ->orderBy('urutan');
    }

    public function pengadaanLangsung()
    {
        return $this->hasOne(PengadaanLangsung::class, 'paket_id', 'paket_id');
    }
}