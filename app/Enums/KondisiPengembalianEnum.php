<?php

namespace App\Enums;

enum KondisiPengembalianEnum: string
{
    case Baik = 'Baik';
    case Rusak_Ringan = 'Rusak Ringan';
    case Rusak_Berat = 'Rusak Berat';
    case Berkurang = 'Berkurang';
    case Hilang = 'Hilang';

    public static function values(): array
    {
        return array_map(fn ($case) => $case->value, KondisiPengembalianEnum::cases());
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($case) => [$case->value => ucfirst(strtolower($case->name))])->all();
    }
}
