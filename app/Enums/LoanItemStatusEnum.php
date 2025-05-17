<?php

namespace App\Enums;

enum LoanItemStatusEnum: string
{
    case Diproses = 'Diproses';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';

    public static function values(): array
    {
        return array_map(fn($case) => $case->value, self::cases());
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn($case) => [$case->value => $case->value])->all();
    }
}