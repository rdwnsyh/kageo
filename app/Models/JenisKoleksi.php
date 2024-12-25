<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisKoleksi extends Model
{
    protected $fillable = [
        'nama',
        'kategori_bmn',
        'gambar',
    ];
}
