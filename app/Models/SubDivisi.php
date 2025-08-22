<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubDivisi extends Model
{
    use HasFactory;

    protected $fillable = ['divisi_id', 'nama'];

    public function divisi()
    {
        return $this->belongsTo(Divisi::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'peserta_sub_divisi');
    }
}
