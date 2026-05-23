<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PaketPengadaan;
use App\Models\Dokumen;
use App\Models\Notifikasi;
use Illuminate\Support\Facades\Storage;

class PaketController extends Controller
{
    // ── GET /api/paket ─────────────────────────────────────────
    public function index(Request $request)
    {
        $user   = $request->input('_auth_user');
        $status = $request->query('status');
        $limit  = $request->query('limit', 50);

        $query = PaketPengadaan::with(['opd', 'ppk:user_id,name,email']);

        // Filter by status jika ada
        if ($status) {
            $query->where('status', $status);
        }

        // PPK hanya lihat paketnya sendiri
        if ($user->role && $user->role->slug === 'ppk') {
            $query->where('ppk_id', $user->user_id);
        }

        $paket = $query->orderBy('created_at', 'desc')->limit($limit)->get();

        return response()->json(['data' => $paket]);
    }

    // ── POST /api/paket ────────────────────────────────────────
    public function store(Request $request)
    {
        $user = $request->input('_auth_user');

        // Validasi minimal
        if (!$request->input('nama_paket')) {
            return response()->json(['message' => 'Nama paket wajib diisi'], 422);
        }
        if (!$request->input('pagu') || !$request->input('hps')) {
            return response()->json(['message' => 'Pagu dan HPS wajib diisi'], 422);
        }

        // Buat kode paket otomatis: PBJ-YYYY-XXX
        $tahun    = $request->input('tahun', date('Y'));
        $lastNo   = PaketPengadaan::whereYear('created_at', $tahun)->count() + 1;
        $kodePaket = 'PBJ-' . $tahun . '-' . str_pad($lastNo, 3, '0', STR_PAD_LEFT);

        $paket = PaketPengadaan::create([
            'kode_paket'  => $kodePaket,
            'nama_paket'  => $request->input('nama_paket'),
            'metode'      => $request->input('metode', 'pengadaan_langsung'),
            'jenis_barang'=> $request->input('jenis_barang', 'barang'),
            'pagu'        => $request->input('pagu'),
            'hps'         => $request->input('hps'),
            'tahun'       => $tahun,
            'status'      => $request->input('status', 'draft'),
            'sumber_dana' => $request->input('sumber_dana', 'APBD'),
            'keterangan'  => $request->input('keterangan'),
            'opd_id'      => $request->input('opd_id') ?: 1,
            'ppk_id'      => $user->user_id,
        ]);

        // Upload dokumen jika ada
        if ($request->hasFile('dokumen')) {
            $file     = $request->file('dokumen');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path     = $file->storeAs('dokumen/paket', $filename, 'public');

            Dokumen::create([
                'paket_id'      => $paket->paket_id,
                'user_id'       => $user->user_id,
                'jenis_dokumen' => 'dokumen_paket',
                'nama_file'     => $file->getClientOriginalName(),
                'file_path'     => $path,
                'ukuran_kb'     => round($file->getSize() / 1024),
            ]);
        }

        // Kirim notifikasi jika langsung menunggu persetujuan
        if ($paket->status === 'menunggu_persetujuan') {
            Notifikasi::create([
                'paket_id'    => $paket->paket_id,
                'user_id'     => $user->user_id,
                'channel'     => 'system',
                'judul'       => 'Paket Menunggu Persetujuan',
                'pesan'       => "Paket \"{$paket->nama_paket}\" menunggu persetujuan PA/KPA",
                'status_kirim'=> 'terkirim',
                'is_read'     => 0,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Paket berhasil disimpan',
            'data'    => $paket->load(['opd', 'ppk:user_id,name']),
        ], 201);
    }

    // ── GET /api/paket/{id} ────────────────────────────────────
    public function show(Request $request, $id)
    {
        $paket = PaketPengadaan::with(['opd', 'ppk:user_id,name,email', 'dokumen'])->find($id);
        if (!$paket) {
            return response()->json(['message' => 'Paket tidak ditemukan'], 404);
        }
        return response()->json(['data' => $paket]);
    }

    // ── PUT /api/paket/{id} ────────────────────────────────────
    public function update(Request $request, $id)
    {
        $paket = PaketPengadaan::find($id);
        if (!$paket) {
            return response()->json(['message' => 'Paket tidak ditemukan'], 404);
        }

        $paket->update($request->only([
            'nama_paket', 'metode', 'jenis_barang', 'pagu',
            'hps', 'tahun', 'status', 'sumber_dana', 'keterangan', 'opd_id',
        ]));

        return response()->json(['success' => true, 'data' => $paket]);
    }

    // ── POST /api/paket/{id}/setujui ──────────────────────────
    public function setujui(Request $request, $id)
    {
        $user  = $request->input('_auth_user');
        $paket = PaketPengadaan::find($id);

        if (!$paket) {
            return response()->json(['message' => 'Paket tidak ditemukan'], 404);
        }

        $paket->update(['status' => 'disetujui']);

        // Upload dokumen persetujuan jika ada
        if ($request->hasFile('dokumen')) {
            $file     = $request->file('dokumen');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path     = $file->storeAs('dokumen/persetujuan', $filename, 'public');

            Dokumen::create([
                'paket_id'      => $paket->paket_id,
                'user_id'       => $user->user_id,
                'jenis_dokumen' => 'dokumen_persetujuan',
                'nama_file'     => $file->getClientOriginalName(),
                'file_path'     => $path,
                'ukuran_kb'     => round($file->getSize() / 1024),
            ]);
        }

        // Notifikasi
        Notifikasi::create([
            'paket_id'    => $paket->paket_id,
            'user_id'     => $paket->ppk_id,
            'channel'     => 'system',
            'judul'       => 'Paket Disetujui',
            'pesan'       => "Paket \"{$paket->nama_paket}\" telah disetujui oleh PA/KPA",
            'status_kirim'=> 'terkirim',
            'is_read'     => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Paket berhasil disetujui',
            'data'    => $paket,
        ]);
    }

    // ── PUT /api/paket/{id}/tolak ─────────────────────────────
    public function tolak(Request $request, $id)
    {
        $user  = $request->input('_auth_user');
        $paket = PaketPengadaan::find($id);

        if (!$paket) {
            return response()->json(['message' => 'Paket tidak ditemukan'], 404);
        }

        $paket->update(['status' => 'dibatalkan']);

        // Notifikasi
        Notifikasi::create([
            'paket_id'    => $paket->paket_id,
            'user_id'     => $paket->ppk_id,
            'channel'     => 'system',
            'judul'       => 'Paket Ditolak',
            'pesan'       => "Paket \"{$paket->nama_paket}\" ditolak oleh PA/KPA",
            'status_kirim'=> 'terkirim',
            'is_read'     => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Paket ditolak',
            'data'    => $paket,
        ]);
    }
}