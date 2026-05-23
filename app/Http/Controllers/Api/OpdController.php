<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Opd;

class OpdController extends Controller
{
    public function index(Request $request)
    {
        $opd = Opd::orderBy('nama_opd')->get();
        return response()->json(['data' => $opd]);
    }
}