<?php

namespace App\Enums;

enum LoanStatusEnum: string
{
    case Baru = 'Baru';
    case Diproses = 'Diproses';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';
    case Dikembalikan = 'Dikembalikan';

    public static function values(): array
    {
        return array_map(fn($case) => $case->value, LoanStatusEnum::cases());
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn($case) => [$case->value => ucfirst(strtolower($case->name))])->all();
    }
}
