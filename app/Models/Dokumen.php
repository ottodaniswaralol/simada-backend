<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dokumen extends Model
{
    protected $table   = 'dokumen';
    public $timestamps = false;

    protected $fillable = [
        'paket_id', 'user_id', 'jenis_dokumen',
        'nama_file', 'file_path', 'ukuran_kb',
    ];

    public function paket()
    {
        return $this->belongsTo(PaketPengadaan::class, 'paket_id', 'paket_id');
    }
}