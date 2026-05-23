<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notifikasi;

class NotifikasiController extends Controller
{
    // ── GET /api/notifikasi ────────────────────────────────────
    public function index(Request $request)
    {
        $user  = $request->input('_auth_user');
        $limit = $request->query('limit', 10);

        $notif = Notifikasi::where('user_id', $user->user_id)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return response()->json(['data' => $notif]);
    }

    // ── PUT /api/notifikasi/{id}/read ──────────────────────────
    public function markRead(Request $request, $id)
    {
        $user  = $request->input('_auth_user');
        $notif = Notifikasi::where('id', $id)
            ->where('user_id', $user->user_id)
            ->first();

        if (!$notif) {
            return response()->json(['message' => 'Notifikasi tidak ditemukan'], 404);
        }

        $notif->update(['is_read' => 1]);

        return response()->json(['success' => true]);
    }
}