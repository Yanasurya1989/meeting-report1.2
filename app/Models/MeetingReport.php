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
}
