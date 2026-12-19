<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Format
{
    public static function rupiah(int|float|string|null $amount): string
    {
        return 'Rp'.number_format((int) $amount, 0, ',', '.');
    }

    public static function date(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '—';
        }

        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $date->day.' '.$months[$date->month].' '.$date->year;
    }
}
