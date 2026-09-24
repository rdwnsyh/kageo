<?php

namespace App\Models;

use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\SyncsPostgresSequence;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class UmurGeologi extends Model
{
    use Blameable, HasFactory, HasPublicUuid, SoftDeletes, SyncsPostgresSequence;

    protected $table = 'umur_geologis';

    protected $fillable = [
        'urutan',
        'kala',
        'batas_bawah',
        'batas_atas',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'batas_bawah' => 'decimal:4',
        'batas_atas' => 'decimal:4',
    ];

    /**
     * Label opsi untuk select: "4. Pleistosen Atas".
     */
    public function getLabelAttribute(): string
    {
        return "{$this->urutan}. {$this->kala}";
    }

    public function dataKoleksiBawah(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'umur_geologi_bawah_id');
    }

    public function dataKoleksiAtas(): HasMany
    {
        return $this->hasMany(DataKoleksi::class, 'umur_geologi_atas_id');
    }

    /**
     * Cache seluruh Kala (31 baris) untuk pemetaan saat impor.
     */
    protected static ?Collection $cache = null;

    public static function cached(): Collection
    {
        return static::$cache ??= static::query()->orderBy('urutan')->get();
    }

    public static function clearCache(): void
    {
        static::$cache = null;
    }

    /**
     * Cari id Kala dari nilai impor yang fleksibel (kolom eksplisit):
     *  - nomor urut (mis. "6"),
     *  - nama Kala tanpa peduli kapital / spasi berlebih (mis. "pleistosen  bawah").
     *
     * Mengembalikan null jika kosong atau tidak ditemukan.
     */
    public static function resolveId($value): ?int
    {
        if (blank($value)) {
            return null;
        }

        $value = trim((string) $value);

        // Nomor urut (bilangan bulat 1..N).
        if (ctype_digit($value)) {
            return static::cached()->firstWhere('urutan', (int) $value)?->id;
        }

        // Nama Kala — normalisasi kapital & spasi berlebih.
        $needle = self::normalize($value);

        return static::cached()
            ->first(fn (self $item) => self::normalize($item->kala) === $needle)
            ?->id;
    }

    /**
     * Uraikan teks umur geologi legacy (kolom `umur_geologi` lama) menjadi
     * pasangan Batas Bawah & Batas Atas. Menangani:
     *  - rentang dalam satu sel ("Pleistosen Bawah - Pleistosen Tengah"),
     *  - nama epoch tanpa sub ("Plistosen" → seluruh rentang Pleistosen),
     *  - nama Kala tunggal ("Pleistosen Bawah" → kedua batas = Kala itu),
     *  - salah ketik ringan ("Plistosen" → "Pleistosen") via fuzzy match.
     *
     * Batas Bawah selalu Kala tertua (urutan terbesar), Batas Atas termuda.
     *
     * @return array{bawah_id: ?int, atas_id: ?int, matched: bool}
     */
    public static function parseUmurGeologi($text): array
    {
        $result = ['bawah_id' => null, 'atas_id' => null, 'matched' => false];

        if (blank($text)) {
            return $result;
        }

        $text = trim((string) $text);

        // Pecah rentang: "A - B", "A – B", "A s/d B", "A sampai B", "A hingga B".
        $parts = preg_split('/\s*(?:–|—|-|\/|s\.?\/?d\.?|sampai|hingga)\s*/iu', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));

        $ids = [];
        foreach ($parts as $part) {
            [$low, $high] = self::resolveToken($part);
            if ($low !== null) {
                $ids[] = $low;
            }
            if ($high !== null) {
                $ids[] = $high;
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));

        if (empty($ids)) {
            return $result;
        }

        $rows = static::cached()->whereIn('id', $ids);
        $oldest = $rows->sortByDesc('urutan')->first(); // tertua → Batas Bawah
        $youngest = $rows->sortBy('urutan')->first();   // termuda → Batas Atas

        // Hanya satu Kala (mis. "Pleistosen Bawah") → cukup Batas Bawah,
        // Batas Atas dikosongkan.
        if ($oldest->id === $youngest->id) {
            return ['bawah_id' => $oldest->id, 'atas_id' => null, 'matched' => true];
        }

        return [
            'bawah_id' => $oldest->id,
            'atas_id' => $youngest->id,
            'matched' => true,
        ];
    }

    /**
     * Petakan satu token teks ke [idTertua, idTermuda].
     *  - Kala spesifik → [id, id].
     *  - Epoch saja → [sub tertua, sub termuda].
     *  - Tidak dikenali → [null, null].
     *
     * @return array{0: ?int, 1: ?int}
     */
    private static function resolveToken(string $token): array
    {
        $token = trim($token);

        if ($token === '') {
            return [null, null];
        }

        if (ctype_digit($token)) {
            $id = static::cached()->firstWhere('urutan', (int) $token)?->id;

            return [$id, $id];
        }

        $needle = self::normalize($token);
        $all = static::cached();

        // 1. Cocok persis (setelah normalisasi) dengan nama Kala.
        $exact = $all->first(fn (self $i) => self::normalize($i->kala) === $needle);
        if ($exact) {
            return [$exact->id, $exact->id];
        }

        // 2. Fuzzy nama Kala lengkap — hanya untuk token bermakna >1 kata
        //    (mis. "plistosen bawah" → "pleistosen bawah"). Token 1 kata
        //    ditangani jalur epoch agar tak salah tebak sub-divisi.
        if (str_contains($needle, ' ')) {
            $best = null;
            $bestDist = PHP_INT_MAX;
            foreach ($all as $i) {
                $d = levenshtein($needle, self::normalize($i->kala));
                if ($d < $bestDist) {
                    $bestDist = $d;
                    $best = $i;
                }
            }
            if ($best && $bestDist <= self::fuzzyThreshold($needle) && $bestDist < mb_strlen($needle)) {
                return [$best->id, $best->id];
            }
        }

        // 3. Epoch saja (mis. "plistosen" → seluruh Pleistosen).
        $group = self::matchEpoch($needle);
        if ($group && $group->isNotEmpty()) {
            $sorted = $group->sortBy('urutan');

            return [$sorted->last()->id, $sorted->first()->id]; // [tertua, termuda]
        }

        return [null, null];
    }

    /**
     * Cari grup epoch (mis. semua "Pleistosen ...") dari kata pertama token,
     * toleran salah ketik ringan.
     */
    private static function matchEpoch(string $needle): ?Collection
    {
        $firstWord = explode(' ', $needle)[0] ?? '';

        if ($firstWord === '') {
            return null;
        }

        $groups = static::cached()->groupBy(fn (self $i) => explode(' ', self::normalize($i->kala))[0]);

        if ($groups->has($firstWord)) {
            return $groups->get($firstWord);
        }

        $best = null;
        $bestDist = PHP_INT_MAX;
        foreach ($groups->keys() as $key) {
            $d = levenshtein($firstWord, (string) $key);
            if ($d < $bestDist) {
                $bestDist = $d;
                $best = $key;
            }
        }

        if ($best !== null && $bestDist <= self::fuzzyThreshold($firstWord) && $bestDist < mb_strlen($firstWord)) {
            return $groups->get($best);
        }

        return null;
    }

    /**
     * Ambang jarak Levenshtein yang diperbolehkan menurut panjang kata.
     */
    private static function fuzzyThreshold(string $s): int
    {
        return match (true) {
            mb_strlen($s) <= 4 => 1,
            mb_strlen($s) <= 8 => 2,
            default => 3,
        };
    }

    private static function normalize(string $text): string
    {
        // Buang sufiks tanda kurung (mis. "(Chibanian)") agar "Pleistosen Tengah"
        // tetap cocok dengan "Pleistosen Tengah (Chibanian)".
        $text = preg_replace('/\([^)]*\)/', ' ', $text);

        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $text)));
    }

    /**
     * Data seed master Kala umur geologi (urutan termuda → tertua).
     * Nilai dalam Juta Tahun Lalu (Jtl).
     *
     * @return array<int, array{urutan: int, kala: string, batas_bawah: float, batas_atas: float}>
     */
    public static function seedData(): array
    {
        return [
            ['urutan' => 1,  'kala' => 'Holosen Atas (Meghalayan)',      'batas_bawah' => 0.0042,  'batas_atas' => 0.000],
            ['urutan' => 2,  'kala' => 'Holosen Tengah (Northgrippian)', 'batas_bawah' => 0.0082,  'batas_atas' => 0.004],
            ['urutan' => 3,  'kala' => 'Holosen Bawah (Greenlandian)',   'batas_bawah' => 0.0117,  'batas_atas' => 0.008],
            ['urutan' => 4,  'kala' => 'Pleistosen Atas',                'batas_bawah' => 0.0129,  'batas_atas' => 0.012],
            ['urutan' => 5,  'kala' => 'Pleistosen Tengah (Chibanian)',  'batas_bawah' => 0.774,   'batas_atas' => 0.013],
            ['urutan' => 6,  'kala' => 'Pleistosen Bawah',               'batas_bawah' => 2.58,    'batas_atas' => 0.774],
            ['urutan' => 7,  'kala' => 'Pliosen Atas (Piacenzian)',      'batas_bawah' => 3.6,     'batas_atas' => 2.58],
            ['urutan' => 8,  'kala' => 'Pliosen Bawah (Zanclean)',       'batas_bawah' => 5.33,    'batas_atas' => 4],
            ['urutan' => 9,  'kala' => 'Miosen Atas',                    'batas_bawah' => 11.63,   'batas_atas' => 5.3],
            ['urutan' => 10, 'kala' => 'Miosen Tengah',                  'batas_bawah' => 15.97,   'batas_atas' => 11.63],
            ['urutan' => 11, 'kala' => 'Miosen Bawah',                   'batas_bawah' => 23.04,   'batas_atas' => 15.97],
            ['urutan' => 12, 'kala' => 'Oligosen',                       'batas_bawah' => 33.9,    'batas_atas' => 23],
            ['urutan' => 13, 'kala' => 'Eosen',                          'batas_bawah' => 56.0,    'batas_atas' => 33.9],
            ['urutan' => 14, 'kala' => 'Paleosen',                       'batas_bawah' => 66.0,    'batas_atas' => 56.0],
            ['urutan' => 15, 'kala' => 'Kapur Atas',                     'batas_bawah' => 100.5,   'batas_atas' => 66.0],
            ['urutan' => 16, 'kala' => 'Kapur Bawah',                    'batas_bawah' => 143.1,   'batas_atas' => 101],
            ['urutan' => 17, 'kala' => 'Jura Atas',                      'batas_bawah' => 161.5,   'batas_atas' => 143],
            ['urutan' => 18, 'kala' => 'Jura Tengah',                    'batas_bawah' => 174.7,   'batas_atas' => 162],
            ['urutan' => 19, 'kala' => 'Jura Bawah',                     'batas_bawah' => 201.4,   'batas_atas' => 175],
            ['urutan' => 20, 'kala' => 'Trias Atas',                     'batas_bawah' => 237,     'batas_atas' => 201],
            ['urutan' => 21, 'kala' => 'Trias Tengah',                   'batas_bawah' => 246.7,   'batas_atas' => 237],
            ['urutan' => 22, 'kala' => 'Trias Bawah',                    'batas_bawah' => 251.902, 'batas_atas' => 247],
            ['urutan' => 23, 'kala' => 'Perem Lopingian',                'batas_bawah' => 259.51,  'batas_atas' => 252],
            ['urutan' => 24, 'kala' => 'Perem Guadalupian',              'batas_bawah' => 274.4,   'batas_atas' => 260],
            ['urutan' => 25, 'kala' => 'Perem Cisuralian',               'batas_bawah' => 298.9,   'batas_atas' => 274],
            ['urutan' => 26, 'kala' => 'Karbon',                         'batas_bawah' => 358.86,  'batas_atas' => 299],
            ['urutan' => 27, 'kala' => 'Devon',                          'batas_bawah' => 419.62,  'batas_atas' => 359],
            ['urutan' => 28, 'kala' => 'Silur',                          'batas_bawah' => 443.1,   'batas_atas' => 420],
            ['urutan' => 29, 'kala' => 'Ordovisium',                     'batas_bawah' => 486.85,  'batas_atas' => 443],
            ['urutan' => 30, 'kala' => 'Kambrium',                       'batas_bawah' => 538.8,   'batas_atas' => 487],
            ['urutan' => 31, 'kala' => 'Prekambrium',                    'batas_bawah' => 4567,    'batas_atas' => 539],
        ];
    }
}
