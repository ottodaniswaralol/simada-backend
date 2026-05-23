<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PengadaanLangsung;
use App\Models\PaketPengadaan;
use App\Models\Notifikasi;

class PengadaanController extends Controller
{
    // ── GET /api/pengadaan-langsung ────────────────────────────
    public function index(Request $request)
    {
        $user = $request->input('_auth_user');

        $data = PengadaanLangsung::with(['paket', 'penyedia', 'pejabat:user_id,name'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $data]);
    }

    // ── POST /api/pengadaan-langsung ───────────────────────────
    // Dipanggil saat pejabat simpan negosiasi & pilih vendor
    public function store(Request $request)
    {
        $user = $request->input('_auth_user');

        if (!$request->input('paket_id') || !$request->input('penyedia_id')) {
            return response()->json(['message' => 'paket_id dan penyedia_id wajib diisi'], 422);
        }

        $paket = PaketPengadaan::find($request->input('paket_id'));
        if (!$paket) {
            return response()->json(['message' => 'Paket tidak ditemukan'], 404);
        }

        // Cek sudah ada pengadaan untuk paket ini?
        $existing = PengadaanLangsung::where('paket_id', $request->input('paket_id'))->first();

        $hargaFinal = $request->input('harga_final') ?? $request->input('harga_negosiasi');

        if ($existing) {
            // Update jika sudah ada
            $existing->update([
                'penyedia_id'      => $request->input('penyedia_id'),
                'harga_negosiasi'  => $request->input('harga_negosiasi'),
                'hasil_negosiasi'  => $request->input('hasil_negosiasi'),
                'harga_final'      => $hargaFinal,
                'tgl_negosiasi'    => now()->toDateString(),
                'status_pl'        => 'negosiasi',
            ]);
            $pl = $existing;
        } else {
            $pl = PengadaanLangsung::create([
                'paket_id'        => $request->input('paket_id'),
                'pejabat_id'      => $user->user_id,
                'penyedia_id'     => $request->input('penyedia_id'),
                'harga_negosiasi' => $request->input('harga_negosiasi'),
                'hasil_negosiasi' => $request->input('hasil_negosiasi'),
                'harga_final'     => $hargaFinal,
                'tgl_negosiasi'   => now()->toDateString(),
                'status_pl'       => 'negosiasi',
            ]);
        }

        // Update status paket → negosiasi
        $paket->update(['status' => 'negosiasi']);

        // Notifikasi ke PPK
        Notifikasi::create([
            'paket_id'    => $paket->paket_id,
            'user_id'     => $paket->ppk_id,
            'channel'     => 'system',
            'judul'       => 'Vendor Dipilih',
            'pesan'       => "Vendor telah dipilih untuk paket \"{$paket->nama_paket}\" dengan nilai Rp " . number_format($hargaFinal, 0, ',', '.'),
            'status_kirim'=> 'terkirim',
            'is_read'     => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Vendor berhasil dipilih',
            'data'    => $pl->load(['penyedia', 'paket']),
        ], 201);
    }
}