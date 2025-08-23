<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MeetingReport;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class MeetingReportController extends Controller
{
    public function create()
    {
        return view('meeting.create');
    }

    public function storeHapusNanti(Request $request)
    {
        $request->validate([
            'notulen' => 'required|array|min:1',
            'notulen.*' => 'required|string',
            'divisi' => 'required|string',
            'waktu_rapat' => 'required|string',
            'capture_image' => 'nullable|string',
        ]);

        MeetingReport::create([
            'notulen' => $request->notulen,
            'divisi' => $request->divisi,
            'sub_divisi' => $request->sub_divisi,
            'peserta' => $request->peserta ?? [],
            'capture_image' => $request->capture_image,
            'waktu_rapat' => $request->waktu_rapat,
        ]);

        return redirect()->back()->with('success', 'Laporan meeting berhasil disimpan!');
    }

    public function storeHapusIniNanti(Request $request)
    {
        $request->validate([
            'notulen'       => 'required|array|min:1',
            'notulen.*'     => 'required|string',
            'divisi'        => 'required|string',
            'sub_divisi'    => 'nullable|string',
            'peserta'       => 'nullable|array',
            'waktu_rapat'   => 'required|string',
            'capture_image' => 'nullable|string', // dataURL base64 dari canvas
        ]);

        $photoPath = null;

        // === Resize + compress image (jika ada) ===
        if ($request->filled('capture_image')) {
            try {
                $dataUrl = $request->capture_image;

                // Ambil base64-nya (buang prefix "data:image/...;base64,")
                if (str_contains($dataUrl, ',')) {
                    [$meta, $base64] = explode(',', $dataUrl, 2);
                } else {
                    $base64 = $dataUrl;
                }

                $binary = base64_decode($base64);

                $image = Image::make($binary)
                    ->orientate()
                    ->resize(800, null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    })
                    ->encode('jpg', 80);


                $filename = 'meeting_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.jpg';
                $dir = 'meeting_photos';

                Storage::disk('public')->put($dir . '/' . $filename, (string) $image);


                $photoPath = $dir . '/' . $filename;
            } catch (\Throwable $e) {

                $photoPath = null;
            }
        }

        MeetingReport::create([
            'notulen'       => $request->notulen,
            'divisi'        => $request->divisi,
            'sub_divisi'    => $request->sub_divisi,
            'peserta'       => $request->peserta ?? [],
            'capture_image' => $photoPath, // sekarang berisi PATH, bukan base64
            'waktu_rapat'   => $request->waktu_rapat,
        ]);

        return redirect()->back()->with('success', 'Laporan meeting berhasil disimpan!');
    }

    public function store(Request $request)
    {
        $request->validate([
            'notulen'       => 'required|array|min:1',
            'notulen.*'     => 'required|string',
            'divisi'        => 'required|string',
            'sub_divisi'    => 'nullable|string',
            'peserta'       => 'nullable|array', // array of user_id
            'waktu_rapat'   => 'required|string',
            'capture_image' => 'nullable|string',
        ]);

        $photoPath = null;

        // === Resize + compress image (jika ada) ===
        if ($request->filled('capture_image')) {
            try {
                $dataUrl = $request->capture_image;

                if (str_contains($dataUrl, ',')) {
                    [$meta, $base64] = explode(',', $dataUrl, 2);
                } else {
                    $base64 = $dataUrl;
                }

                $binary = base64_decode($base64);

                $image = \Image::make($binary)
                    ->orientate()
                    ->resize(800, null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    })
                    ->encode('jpg', 80);

                $filename = 'meeting_' . now()->format('Ymd_His') . '_' . \Str::random(6) . '.jpg';
                $dir = 'meeting_photos';

                \Storage::disk('public')->put($dir . '/' . $filename, (string) $image);

                $photoPath = $dir . '/' . $filename;
            } catch (\Throwable $e) {
                $photoPath = null;
            }
        }

        // 1. Simpan rapat
        $meeting = MeetingReport::create([
            'notulen'       => $request->notulen,
            'divisi'        => $request->divisi,
            'sub_divisi'    => $request->sub_divisi,
            'capture_image' => $photoPath,
            'waktu_rapat'   => $request->waktu_rapat,
        ]);

        // 2. Attach peserta ke pivot (meeting_report_user)
        if ($request->filled('peserta')) {
            $meeting->pesertaUsers()->sync($request->peserta); // array user_id
        }

        return redirect()->back()->with('success', 'Laporan meeting berhasil disimpan!');
    }

    public function index(Request $request)
    {
        $query = MeetingReport::query();

        // Filter tanggal
        if ($request->filled('start_date')) {
            $query->whereDate('waktu_rapat', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('waktu_rapat', '<=', $request->end_date);
        }

        // Filter divisi
        if ($request->filled('divisi')) {
            $query->where('divisi', $request->divisi);
        }

        // Filter sub divisi
        if ($request->filled('sub_divisi')) {
            $query->where('sub_divisi', $request->sub_divisi);
        }

        // $reports = $query->latest()->get();
        $reports = $query->with(['divisiRelasi', 'subDivisiRelasi', 'pesertaUsers'])
            ->latest()
            ->get();

        return view('meeting.index', compact('reports'));
    }

    public function export(Request $request)
    {
        $query = MeetingReport::query();

        if ($request->filled('start_date')) {
            $query->whereDate('waktu_rapat', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('waktu_rapat', '<=', $request->end_date);
        }
        if ($request->filled('divisi')) {
            $query->where('divisi', $request->divisi);
        }
        if ($request->filled('sub_divisi')) {
            $query->where('sub_divisi', $request->sub_divisi);
        }

        // penting: eager load relasi
        $reports = $query->with(['divisiRelasi', 'subDivisiRelasi', 'pesertaUsers'])
            ->latest()
            ->get();

        $filename = "meeting_reports.csv";
        $handle = fopen('php://temp', 'w+');

        // Header CSV
        fputcsv($handle, ['ID', 'Divisi', 'Sub Divisi', 'Peserta', 'Notulen', 'Waktu Rapat']);

        foreach ($reports as $report) {
            // bikin list peserta bernomor
            $pesertaList = $report->pesertaUsers->map(function ($user, $index) {
                return ($index + 1) . ". " . $user->name;
            })->implode("\n"); // line break supaya jadi list di 1 cell

            fputcsv($handle, [
                $report->id,
                optional($report->divisiRelasi)->nama,
                optional($report->subDivisiRelasi)->nama,
                $pesertaList,
                implode("\n", $report->notulen ?? []), // notulen juga bisa dipisah per baris
                $report->waktu_rapat,
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return \Response::make($content, 200, [
            "Content-Type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename"
        ]);
    }
}
