<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table      = 'notifikasi';
    public $timestamps    = false;

    protected $fillable = [
        'paket_id', 'user_id', 'channel', 'judul',
        'pesan', 'tgl_kirim', 'status_kirim', 'is_read',
    ];

    public function paket()
    {
        return $this->belongsTo(PaketPengadaan::class, 'paket_id', 'paket_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}