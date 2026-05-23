<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PengadaanLangsung;
use App\Models\PaketPengadaan;
use App\Models\Dokumen;
use App\Models\Notifikasi;

class PenawaranController extends Controller
{
    // ── GET /api/penawaran ─────────────────────────────────────
    public function index(Request $request)
    {
        $data = PengadaanLangsung::with(['paket', 'penyedia'])
            ->whereNotNull('harga_penawaran')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $data]);
    }

    // ── POST /api/penawaran ────────────────────────────────────
    // Vendor kirim penawaran harga
    public function store(Request $request)
    {
        $user = $request->input('_auth_user');

        if (!$request->input('paket_id') || !$request->input('harga_penawaran')) {
            return response()->json(['message' => 'paket_id dan harga_penawaran wajib diisi'], 422);
        }

        $paket = PaketPengadaan::find($request->input('paket_id'));
        if (!$paket) {
            return response()->json(['message' => 'Paket tidak ditemukan'], 404);
        }

        // Simpan atau update penawaran di pengadaan_langsung
        $pl = PengadaanLangsung::where('paket_id', $request->input('paket_id'))->first();

        $dokumenPath = null;
        // Upload dokumen penawaran jika ada
        if ($request->hasFile('dokumen_penawaran')) {
            $file        = $request->file('dokumen_penawaran');
            $filename    = time() . '_' . $file->getClientOriginalName();
            $dokumenPath = $file->storeAs('dokumen/penawaran', $filename, 'public');

            Dokumen::create([
                'paket_id'      => $paket->paket_id,
                'user_id'       => $user->user_id,
                'jenis_dokumen' => 'dokumen_penawaran',
                'nama_file'     => $file->getClientOriginalName(),
                'file_path'     => $dokumenPath,
                'ukuran_kb'     => round($file->getSize() / 1024),
            ]);
        }

        if ($pl) {
            $pl->update([
                'harga_penawaran'    => $request->input('harga_penawaran'),
                'tgl_penawaran'      => now()->toDateString(),
                'catatan_undangan'   => $request->input('catatan_penawaran'),
                'dokumen_penawaran'  => $dokumenPath,
                'status_pl'          => 'penawaran_masuk',
            ]);
        } else {
            $pl = PengadaanLangsung::create([
                'paket_id'          => $paket->paket_id,
                'pejabat_id'        => $paket->ppk_id,
                'penyedia_id'       => $request->input('penyedia_id') ?: null,
                'harga_penawaran'   => $request->input('harga_penawaran'),
                'tgl_penawaran'     => now()->toDateString(),
                'catatan_undangan'  => $request->input('catatan_penawaran'),
                'dokumen_penawaran' => $dokumenPath,
                'status_pl'         => 'penawaran_masuk',
            ]);
        }

        // Update status paket
        $paket->update(['status' => 'pemilihan_penyedia']);

        // Notifikasi ke PPK / Pejabat
        Notifikasi::create([
            'paket_id'    => $paket->paket_id,
            'user_id'     => $paket->ppk_id,
            'channel'     => 'system',
            'judul'       => 'Penawaran Masuk',
            'pesan'       => "Penawaran masuk untuk paket \"{$paket->nama_paket}\" sebesar Rp " . number_format($request->input('harga_penawaran'), 0, ',', '.'),
            'status_kirim'=> 'terkirim',
            'is_read'     => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Penawaran berhasil dikirim',
            'data'    => $pl,
        ], 201);
    }
}