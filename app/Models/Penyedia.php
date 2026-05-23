<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penyedia extends Model
{
    protected $table      = 'penyedia';
    protected $primaryKey = 'penyedia_id';

    protected $fillable = [
        'nama_perusahaan', 'npwp', 'alamat',
        'no_telp', 'email', 'nama_pic', 'is_aktif',
    ];

    public function pengadaan()
    {
        return $this->hasMany(PengadaanLangsung::class, 'penyedia_id', 'penyedia_id');
    }
}