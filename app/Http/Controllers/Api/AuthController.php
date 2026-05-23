<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Penyedia;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // ── Login ──────────────────────────────────────────────────
    public function login(Request $request)
    {
        $email    = $request->input('email');
        $password = $request->input('password');

        if (!$email || !$password) {
            return response()->json(['message' => 'Email dan password wajib diisi'], 422);
        }

        $user = User::with('role')->where('email', $email)->first();

        if (!$user) {
            return response()->json(['message' => 'Email tidak terdaftar'], 401);
        }

        if (!$user->is_active) {
            return response()->json(['message' => 'Akun tidak aktif'], 403);
        }

        // Cek password — support $2y$ (PHP bcrypt) dan $2b$ (bcrypt standar)
        if (!Hash::check($password, $user->password)) {
            return response()->json(['message' => 'Password salah'], 401);
        }

        // Buat token sederhana: base64(user_id|timestamp)
        $token = base64_encode($user->user_id . '|' . time());

        return response()->json([
            'token' => $token,
            'user'  => [
                'user_id' => $user->user_id,
                'name'    => $user->name,
                'email'   => $user->email,
                'nip'     => $user->nip,
                'no_hp'   => $user->no_hp,
                'role'    => [
                    'role_id' => $user->role->role_id ?? null,
                    'nama'    => $user->role->nama ?? null,
                    'slug'    => $user->role->slug ?? null,
                ],
            ],
        ]);
    }

    // ── Register Vendor ───────────────────────────────────────
    public function registerVendor(Request $request)
    {
        $namaPerusahaan = $request->input('nama_perusahaan');
        $email          = $request->input('email');
        $password       = $request->input('password');
        $namaLengkap    = $request->input('nama_pic');

        if (!$namaPerusahaan || !$email || !$password || !$namaLengkap) {
            return response()->json(['message' => 'Field wajib tidak boleh kosong'], 422);
        }

        // Cek email unik
        if (User::where('email', $email)->exists()) {
            return response()->json(['message' => 'Email sudah terdaftar'], 422);
        }

        // Cari role Publik (slug: publik)
        $rolePubik = Role::where('slug', 'publik')->first();

        // Simpan ke tabel penyedia
        $penyedia = Penyedia::create([
            'nama_perusahaan' => $namaPerusahaan,
            'npwp'            => $request->input('npwp'),
            'alamat'          => $request->input('alamat'),
            'no_telp'         => $request->input('no_telp'),
            'email'           => $email,
            'nama_pic'        => $namaLengkap,
            'is_aktif'        => 1,
        ]);

        // Simpan ke tabel users
        $user = User::create([
            'name'     => $namaLengkap,
            'email'    => $email,
            'password' => Hash::make($password),
            'role_id'  => $rolePubik ? $rolePubik->role_id : 6,
            'is_active' => 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran berhasil. Silakan login.',
            'data'    => ['penyedia_id' => $penyedia->penyedia_id, 'user_id' => $user->user_id],
        ]);
    }

    // ── Me (profil current user) ──────────────────────────────
    public function me(Request $request)
    {
        $user = $request->input('_auth_user');
        return response()->json(['data' => $user]);
    }

    // ── Logout (token stateless, cukup hapus di client) ──────
    public function logout(Request $request)
    {
        return response()->json(['message' => 'Logout berhasil']);
    }
}