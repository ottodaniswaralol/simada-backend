<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Barryvdh\DomPDF\Facade\Pdf;

class BeritaAcaraController extends Controller
{
    public function generatePDF(Request $request)
    {
        try {
            $request->validate(['paket_id' => 'required']);
            
            $paket = DB::table('paket_pengadaan')->where('paket_id', $request->paket_id)->first();
            
            if (!$paket) {
                return response()->json(['status' => 'error', 'message' => 'Paket ID tidak ditemukan!'], 404);
            }
            
            $data = [
                'nama_paket' => $paket->nama_paket,
                'hps' => $paket->hps,
                'nomor_ba' => 'BA-NEGO/' . date('Y/m/d') . '/' . $paket->paket_id,
            ];

            $pdf = Pdf::loadView('pdf.berita_acara', $data);
            $fileName = 'ba_nego_' . $paket->paket_id . '.pdf';
            
            $folderPath = storage_path('app/public/ba/');
            if (!File::isDirectory($folderPath)) {
                File::makeDirectory($folderPath, 0755, true, true);
            }
            
            $pdf->save($folderPath . $fileName);

            // Insert sesuai struktur tabel berita_acara SQL lu
            DB::table('berita_acara')->insert([
                'paket_id' => $paket->paket_id,
                'jenis_ba' => 'Berita Acara Negosiasi',
                'nomor_ba' => $data['nomor_ba'],
                'tgl_ba' => now(),
                'file_path' => 'storage/ba/' . $fileName,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return response()->json(['status' => 'success', 'file_url' => asset('storage/ba/' . $fileName)]);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Backend Crash: ' . $e->getMessage()], 500);
        }
    }
}