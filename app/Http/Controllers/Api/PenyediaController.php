<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Penyedia;

class PenyediaController extends Controller
{
    // ── GET /api/penyedia ──────────────────────────────────────
    public function index(Request $request)
    {
        $penyedia = Penyedia::where('is_aktif', 1)
            ->orderBy('nama_perusahaan')
            ->get();

        return response()->json(['data' => $penyedia]);
    }

    // ── POST /api/penyedia ─────────────────────────────────────
    public function store(Request $request)
    {
        if (!$request->input('nama_perusahaan')) {
            return response()->json(['message' => 'Nama perusahaan wajib diisi'], 422);
        }

        $penyedia = Penyedia::create([
            'nama_perusahaan' => $request->input('nama_perusahaan'),
            'npwp'            => $request->input('npwp'),
            'alamat'          => $request->input('alamat'),
            'no_telp'         => $request->input('no_telp'),
            'email'           => $request->input('email'),
            'nama_pic'        => $request->input('nama_pic'),
            'is_aktif'        => 1,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $penyedia,
        ], 201);
    }
}