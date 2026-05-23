<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PaketPengadaan;
use App\Models\Notifikasi;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $user = $request->input('_auth_user');

        // Kalau PPK, filter paket milik dia; kalau admin lihat semua
        $query = PaketPengadaan::query();
        if ($user->role && $user->role->slug === 'ppk') {
            $query->where('ppk_id', $user->user_id);
        }

        $total      = (clone $query)->count();
        $draft      = (clone $query)->where('status', 'draft')->count();
        $menunggu   = (clone $query)->where('status', 'menunggu_persetujuan')->count();
        $disetujui  = (clone $query)->where('status', 'disetujui')->count();
        $spkAktif   = (clone $query)->where('status', 'spk_dibuat')->count();
        $kontrak    = (clone $query)->where('status', 'kontrak_aktif')->count();
        $selesai    = (clone $query)->where('status', 'selesai')->count();

        // Notif belum dibaca
        $notifUnread = Notifikasi::where('user_id', $user->user_id)
            ->where('is_read', 0)->count();

        return response()->json([
            'data' => [
                'total'      => $total,
                'draft'      => $draft,
                'menunggu'   => $menunggu,
                'disetujui'  => $disetujui,
                'spk_aktif'  => $spkAktif + $kontrak,
                'selesai'    => $selesai,
                'notif_unread' => $notifUnread,
            ],
        ]);
    }
}