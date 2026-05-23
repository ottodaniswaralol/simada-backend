<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengadaanLangsung extends Model
{
    protected $table      = 'pengadaan_langsung';
    protected $primaryKey = 'pl_id';

    protected $fillable = [
        'paket_id', 'pejabat_id', 'penyedia_id',
        'tgl_undangan', 'catatan_undangan',
        'harga_penawaran', 'tgl_penawaran', 'dokumen_penawaran',
        'harga_negosiasi', 'tgl_negosiasi', 'hasil_negosiasi',
        'harga_final', 'tgl_penetapan',
        'nomor_spk', 'tgl_spk', 'tgl_selesai_kontrak',
        'status_pl', 'keterangan',
    ];

    public function paket()
    {
        return $this->belongsTo(PaketPengadaan::class, 'paket_id', 'paket_id');
    }

    public function penyedia()
    {
        return $this->belongsTo(Penyedia::class, 'penyedia_id', 'penyedia_id');
    }

    public function pejabat()
    {
        return $this->belongsTo(User::class, 'pejabat_id', 'user_id');
    }
}