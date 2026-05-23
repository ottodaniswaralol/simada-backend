<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Opd extends Model
{
    protected $table      = 'opd';
    protected $primaryKey = 'opd_id';

    protected $fillable = ['nama_opd', 'kode_opd', 'kepala_opd'];

    public function paket()
    {
        return $this->hasMany(PaketPengadaan::class, 'opd_id', 'opd_id');
    }
}