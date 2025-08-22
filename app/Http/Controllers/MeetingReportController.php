<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MeetingReport;

class MeetingReportController extends Controller
{
    public function create()
    {
        return view('meeting.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'deskripsi' => 'required|string',
        ]);

        MeetingReport::create([
            'judul' => $request->judul,
            'tanggal' => $request->tanggal,
            'deskripsi' => $request->deskripsi,
            'user_id' => auth()->id(), // supaya tahu siapa yang input
        ]);

        return redirect()->route('dashboard')->with('success', 'Laporan berhasil disimpan!');
    }
}
