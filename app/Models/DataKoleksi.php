<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\Blameable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class DataKoleksi extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity, Blameable;

    // ─── Workflow Status Constants ────────────────────────────────────────────
    /** Data baru dientry, belum dikirim ke kurator */
    const WORKFLOW_DRAFT = 'draft';
    /** Menunggu review kurator */
    const WORKFLOW_KURATOR = 'kurator';
    /** Menunggu verifikasi (verifikator_type sudah ditentukan) */
    const WORKFLOW_VERIFIKATOR = 'verifikator';
    /** Menunggu penetapan registrar */
    const WORKFLOW_REGISTRAR = 'registrar';
    /** Selesai — nomor registrasi & inventaris sudah diterbitkan */
    const WORKFLOW_SELESAI = 'selesai';
    /** Dikembalikan oleh verifikator ke kurator */
    const WORKFLOW_KEMBALI_KE_KURATOR = 'dikembalikan_ke_kurator';
    /** Dikembalikan oleh registrar ke verifikator */
    const WORKFLOW_KEMBALI_KE_VERIFIKATOR = 'dikembalikan_ke_verifikator';

    // ─── Verifikator Type Constants ───────────────────────────────────────────
    const VERIF_BATUAN_MINERAL          = 'Verifikator Batuan & Mineral';
    const VERIF_MANFAAT_BENCANA         = 'Verifikator Manfaat dan Bencana Geologi';
    const VERIF_VERTEBRATA              = 'Verifikator Vertebrata';
    const VERIF_INVERTEBRATA_MIKROFOSIL = 'Verifikator Invertebrata & Mikrofosil';
    const VERIF_PALEOBOTANI             = 'Verifikator Paleobotani';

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
        'umur_geologi_bawah_id',
        'umur_geologi_atas_id',
        'ditemukan',
        'pulau',
        'propinsi',
        'kota',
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
        // Workflow columns
        'workflow_status',
        'verifikator_type',
        'catatan_return',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll();
    }

    /**
     * Kala umur geologi sebagai Batas Bawah (umur tertua / Mulai).
     */
    public function umur_geologi_bawah(): BelongsTo
    {
        return $this->belongsTo(UmurGeologi::class, 'umur_geologi_bawah_id');
    }

    /**
     * Kala umur geologi sebagai Batas Atas (umur termuda / Berakhir).
     */
    public function umur_geologi_atas(): BelongsTo
    {
        return $this->belongsTo(UmurGeologi::class, 'umur_geologi_atas_id');
    }

    /**
     * Opsi select untuk Batas Bawah (seluruh Kala), value = id, label = "urutan. kala".
     *
     * @return array<int, string>
     */
    public static function umurGeologiOptions(): array
    {
        return UmurGeologi::query()
            ->orderBy('urutan')
            ->get()
            ->mapWithKeys(fn (UmurGeologi $item) => [$item->id => $item->label])
            ->all();
    }

    /**
     * Opsi select untuk Batas Atas: Kala yang sama atau lebih muda (urutan
     * lebih kecil / sama) dengan Kala Batas Bawah yang dipilih.
     *
     * @return array<int, string>
     */
    public static function umurGeologiOptionsAtas($bawahId): array
    {
        $urutanBawah = self::umurGeologiUrutan($bawahId);

        if ($urutanBawah === null) {
            return [];
        }

        return UmurGeologi::query()
            ->where('urutan', '<=', $urutanBawah)
            ->orderBy('urutan')
            ->get()
            ->mapWithKeys(fn (UmurGeologi $item) => [$item->id => $item->label])
            ->all();
    }

    /**
     * Nomor urut sebuah Kala berdasarkan id-nya.
     */
    public static function umurGeologiUrutan($id): ?int
    {
        if (blank($id)) {
            return null;
        }

        return UmurGeologi::query()->whereKey($id)->value('urutan');
    }

    /**
     * Ringkasan gabungan umur geologi untuk disimpan di kolom `umur_geologi`.
     * Contoh: "Pleistosen Bawah – Holosen Bawah (Greenlandian) (2.58–0.008 Jtl)".
     */
    public static function buildUmurGeologiRingkasan($bawahId, $atasId): ?string
    {
        $bawah = blank($bawahId) ? null : UmurGeologi::find($bawahId);
        $atas = blank($atasId) ? null : UmurGeologi::find($atasId);

        if ($bawah === null && $atas === null) {
            return null;
        }

        $fmt = fn ($v) => rtrim(rtrim((string) $v, '0'), '.');

        // Hanya satu Kala (atau keduanya sama) → tampilkan Kala itu dengan
        // rentang internalnya sendiri, mis. "Pleistosen Bawah (2.58–0.774 Jtl)".
        if ($bawah === null || $atas === null || $bawah->id === $atas->id) {
            $k = $bawah ?? $atas;

            return "{$k->kala} ({$fmt($k->batas_bawah)}–{$fmt($k->batas_atas)} Jtl)";
        }

        return "{$bawah->kala} – {$atas->kala} ({$fmt($bawah->batas_bawah)}–{$fmt($atas->batas_atas)} Jtl)";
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

    public function getPropinsiAttribute($value)
    {
        if (empty($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return null;
        }
        return $value;
    }

    public function getKotaAttribute($value)
    {
        if (empty($value)) {
            return $value;
        }
        if (preg_match('/^\d+\.\d+$/', $value) || is_numeric($value)) {
            return null;
        }
        return $value;
    }

    public static function parseTahunPerolehan(?string $value): array
    {
        if (empty($value)) {
            return ['tgl' => null, 'bulan' => null, 'tahun' => null];
        }

        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return [
                'tgl' => $decoded['tgl'] ?? null,
                'bulan' => $decoded['bulan'] ?? null,
                'tahun' => $decoded['tahun'] ?? null,
            ];
        }

        // Normalize slashes to hyphens (e.g. 13/09/1969 -> 13-09-1969)
        $normalized = str_replace('/', '-', $value);

        // Try standard formats like DD-MM-YYYY or YYYY-MM-DD
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $normalized, $matches)) {
            $tgl = (int)$matches[3];
            $bulan = (int)$matches[2];
            $tahun = (int)$matches[1];
            return [
                'tgl' => $tgl > 0 ? $tgl : null,
                'bulan' => $bulan > 0 ? $bulan : null,
                'tahun' => $tahun > 0 ? $tahun : null,
            ];
        }
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $normalized, $matches)) {
            $tgl = (int)$matches[1];
            $bulan = (int)$matches[2];
            $tahun = (int)$matches[3];
            return [
                'tgl' => $tgl > 0 ? $tgl : null,
                'bulan' => $bulan > 0 ? $bulan : null,
                'tahun' => $tahun > 0 ? $tahun : null,
            ];
        }
        if (preg_match('/^(\d{2})-(\d{4})$/', $normalized, $matches)) {
            $bulan = (int)$matches[1];
            $tahun = (int)$matches[2];
            return [
                'tgl' => null,
                'bulan' => $bulan > 0 ? $bulan : null,
                'tahun' => $tahun > 0 ? $tahun : null,
            ];
        }
        if (preg_match('/^(\d{4})-(\d{2})$/', $normalized, $matches)) {
            $bulan = (int)$matches[2];
            $tahun = (int)$matches[1];
            return [
                'tgl' => null,
                'bulan' => $bulan > 0 ? $bulan : null,
                'tahun' => $tahun > 0 ? $tahun : null,
            ];
        }
        if (is_numeric($value)) {
            return ['tgl' => null, 'bulan' => null, 'tahun' => (int)$value];
        }

        return ['tgl' => null, 'bulan' => null, 'tahun' => $value];
    }

    public static function formatTahunPerolehan(?string $value): string
    {
        $parsed = self::parseTahunPerolehan($value);
        
        $parts = [];
        if (!empty($parsed['tgl'])) {
            $parts[] = str_pad($parsed['tgl'], 2, '0', STR_PAD_LEFT);
        }
        if (!empty($parsed['bulan'])) {
            $parts[] = str_pad($parsed['bulan'], 2, '0', STR_PAD_LEFT);
        }
        if (!empty($parsed['tahun'])) {
            $parts[] = $parsed['tahun'];
        }

        return count($parts) > 0 ? implode('-', $parts) : '-';
    }

    /**
     * Format a storage number to two digits (e.g. 3 => "03").
     * Empty values become null; non-numeric values are returned unchanged.
     * Lantai (floor) is excluded and must never be passed through here.
     */
    public static function padStorageNumber($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value)
            ? str_pad((string) (int) $value, 2, '0', STR_PAD_LEFT)
            : $value;
    }

    // Normalize storage numbers to two digits on save (covers form, edit & import).
    public function setNoLajurAttribute($value): void
    {
        $this->attributes['no_lajur'] = self::padStorageNumber($value);
    }

    public function setNoLemariAttribute($value): void
    {
        $this->attributes['no_lemari'] = self::padStorageNumber($value);
    }

    public function setNoLaciAttribute($value): void
    {
        $this->attributes['no_laci'] = self::padStorageNumber($value);
    }

    public function setNoSlotAttribute($value): void
    {
        $this->attributes['no_slot'] = self::padStorageNumber($value);
    }

    public static function generateNextNoRegistrasi(): string
    {
        $lastRecord = self::query()
            ->where('no_registrasi', 'like', 'MGB%')
            ->orderByRaw('CAST(SUBSTRING(no_registrasi, 4) AS UNSIGNED) DESC')
            ->first();

        $nextNumber = 1;
        if ($lastRecord && preg_match('/^MGB(\d+)$/', $lastRecord->no_registrasi, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        $candidate = 'MGB' . str_pad($nextNumber, 8, '0', STR_PAD_LEFT);

        while (self::where('no_registrasi', $candidate)->exists()) {
            $nextNumber++;
            $candidate = 'MGB' . str_pad($nextNumber, 8, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    public static function generateNextNoInventaris(?string $prefix): ?string
    {
        if (empty($prefix)) {
            return null;
        }

        $lastRecord = self::query()
            ->where('no_inventaris', 'like', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING(no_inventaris, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
            ->first();

        $nextNumber = 1;
        if ($lastRecord) {
            $numberStr = substr($lastRecord->no_inventaris, strlen($prefix));
            if (is_numeric($numberStr)) {
                $nextNumber = (int) $numberStr + 1;
            }
        }

        $candidate = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);

        while (self::where('no_inventaris', $candidate)->exists()) {
            $nextNumber++;
            $candidate = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Tentukan verifikator_type berdasarkan kelompok_koleksi_id dan jenis koleksi.
     *
     * Mapping:
     * - Kelompok Batuan & Mineral         → semua jenis  → Verifikator Batuan & Mineral
     * - Kelompok Manfaat & Bencana Geologi → semua jenis → Verifikator Manfaat dan Bencana Geologi
     * - Kelompok Fosil + Vertebrata        → Verifikator Vertebrata
     * - Kelompok Fosil + Invertebrata      → Verifikator Invertebrata & Mikrofosil
     * - Kelompok Fosil + Paleobotani       → Verifikator Paleobotani
     * - Kelompok Fosil + Mikrofosil        → Verifikator Invertebrata & Mikrofosil
     */
    public static function resolveVerifikatorType(?int $kelompokId, ?string $jenisNama): ?string
    {
        if (! $kelompokId) {
            return null;
        }

        $kelompok = KelompokKoleksi::find($kelompokId);
        if (! $kelompok) {
            return null;
        }

        $kelompokName = strtolower($kelompok->name ?? '');

        if (str_contains($kelompokName, 'batuan') || str_contains($kelompokName, 'mineral')) {
            return self::VERIF_BATUAN_MINERAL;
        }

        if (str_contains($kelompokName, 'manfaat') || str_contains($kelompokName, 'bencana')) {
            return self::VERIF_MANFAAT_BENCANA;
        }

        if (str_contains($kelompokName, 'fosil')) {
            $jenis = strtolower($jenisNama ?? '');

            if (str_contains($jenis, 'vertebrata')) {
                return self::VERIF_VERTEBRATA;
            }
            if (str_contains($jenis, 'invertebrata') || str_contains($jenis, 'mikrofosil')) {
                return self::VERIF_INVERTEBRATA_MIKROFOSIL;
            }
            if (str_contains($jenis, 'paleobotani')) {
                return self::VERIF_PALEOBOTANI;
            }
        }

        return null;
    }

    /**
     * Label-label workflow_status yang bisa tampil di UI.
     */
    public static function workflowStatusLabels(): array
    {
        return [
            self::WORKFLOW_DRAFT                    => 'Draft',
            self::WORKFLOW_KURATOR                  => 'Menunggu Kurator',
            self::WORKFLOW_VERIFIKATOR              => 'Menunggu Verifikator',
            self::WORKFLOW_REGISTRAR                => 'Menunggu Registrar',
            self::WORKFLOW_SELESAI                  => 'Selesai',
            self::WORKFLOW_KEMBALI_KE_KURATOR       => 'Dikembalikan ke Kurator',
            self::WORKFLOW_KEMBALI_KE_VERIFIKATOR   => 'Dikembalikan ke Verifikator',
        ];
    }

    /**
     * Badge colors per workflow status.
     */
    public static function workflowStatusColor(string $status): string
    {
        return match ($status) {
            self::WORKFLOW_DRAFT                    => 'gray',
            self::WORKFLOW_KURATOR                  => 'warning',
            self::WORKFLOW_VERIFIKATOR              => 'info',
            self::WORKFLOW_REGISTRAR                => 'primary',
            self::WORKFLOW_SELESAI                  => 'success',
            self::WORKFLOW_KEMBALI_KE_KURATOR,
            self::WORKFLOW_KEMBALI_KE_VERIFIKATOR   => 'danger',
            default                                 => 'gray',
        };
    }
}
