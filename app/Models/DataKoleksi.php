<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class DataKoleksi extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $fillable = [
        'kategori_bmn',
        'nup_bmn',
        'no_registrasi',
        'no_inventaris',
        'no_awal',
        'satuan',
        'kelompok_koleksi_id',
        'jenis_koleksi_id',
        'sub_jenis_koleksi_id',
        'kode_koleksi',
        'storage_id',
        'lantai_id',
        'no_lajur',
        'no_lemari',
        'no_laci',
        'no_slot',
        'ruang_penyimpanan',
        'lokasi',
        'kondisi',
        'nama_koleksi',
        'deskripsi_koleksi',
        'nama_formasi',
        'umur_geologi',
        'ditemukan',
        'pulau',
        'propinsi',
        'kota',
        'kecamatan',
        'desa',
        'alamat',
        'latitude',
        'longitude',
        'elevasi',
        // 'peta',
        'skala',
        'lembar_peta_geologi',
        'cara_perolehan',
        'tahun_perolehan',
        'kolektor',
        'kepemilikan_awal',
        'publikasi',
        'url',
        'determinator',
        'keterangan',
        'gambar',
        'audio',
        'video',
        'document',
        'status_koleksi',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll();
    }

    public function kelompok_koleksi(): BelongsTo
    {
        return $this->belongsTo(KelompokKoleksi::class);
    }

    public function jenis_koleksi(): BelongsTo
    {
        return $this->belongsTo(JenisKoleksi::class);
    }

    public function sub_jenis_koleksi(): BelongsTo
    {
        return $this->belongsTo(SubJenisKoleksi::class);
    }

    public function storage(): BelongsTo
    {
        return $this->belongsTo(Storage::class);
    }

    public function lantai(): BelongsTo
    {
        return $this->belongsTo(Lantai::class);
    }

    protected $casts = [
        'gambar' => 'array',
        'lembar_peta_geologi' => 'array'
    ];
}
