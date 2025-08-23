<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeetingReport extends Model
{
    protected $fillable = [
        'notulen',
        'divisi',
        'sub_divisi',
        'peserta',
        'capture_image',
        'waktu_rapat'
    ];

    protected $casts = [
        'notulen' => 'array',
        'peserta' => 'array',
    ];

    // relasi ke tabel divisi
    public function divisiRelasi()
    {
        return $this->belongsTo(Divisi::class, 'divisi');
    }

    // relasi ke tabel sub divisi
    public function subDivisiRelasi()
    {
        return $this->belongsTo(SubDivisi::class, 'sub_divisi');
    }

    // relasi ke tabel user
    public function pesertaUsers()
    {
        return $this->belongsToMany(User::class, 'meeting_report_user')
            ->withTimestamps();
    }
}
