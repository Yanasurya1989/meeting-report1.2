<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\SubDivisi;
use Illuminate\Http\Request;

class DivisiController extends Controller
{
    public function getDivisi()
    {
        return response()->json(Divisi::select('id', 'nama')->get());
    }

    public function getSubDivisi($id)
    {
        $divisi = Divisi::with('subDivisis')->findOrFail($id);

        if ($divisi->subDivisis->isEmpty()) {
            // Divisi tanpa sub divisi, anggap ada "peserta langsung"
            return response()->json([
                'subdivisi' => [],
                'peserta' => [] // kalau memang tidak ada pivot, bisa kosong
            ]);
        }

        return response()->json([
            'subdivisi' => $divisi->subDivisis()->select('id', 'nama')->get(),
            'peserta' => []
        ]);
    }

    public function getPeserta($id)
    {
        $subDivisi = SubDivisi::with('users')->findOrFail($id);

        return response()->json($subDivisi->users()->select('users.id', 'users.name')->get());
    }
}
