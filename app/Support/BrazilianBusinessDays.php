<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class BrazilianBusinessDays
{
    public static function add(CarbonInterface|string $date, int $days): CarbonImmutable
    {
        $current = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)->startOfDay()
            : CarbonImmutable::parse($date)->startOfDay();

        $remaining = max(0, $days);

        while ($remaining > 0) {
            $current = $current->addDay();

            if (self::isBusinessDay($current)) {
                $remaining--;
            }
        }

        return $current;
    }

    public static function isBusinessDay(CarbonInterface $date): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        return ! self::isNationalHoliday(CarbonImmutable::instance($date)->startOfDay());
    }

    public static function isNationalHoliday(CarbonInterface $date): bool
    {
        $date = CarbonImmutable::instance($date)->startOfDay();
        $year = $date->year;

        $fixed = [
            "{$year}-01-01" => true, // Confraternização Universal
            "{$year}-04-21" => true, // Tiradentes
            "{$year}-05-01" => true, // Dia do Trabalho
            "{$year}-09-07" => true, // Independência
            "{$year}-10-12" => true, // Nossa Senhora Aparecida
            "{$year}-11-02" => true, // Finados
            "{$year}-11-15" => true, // Proclamação da República
            "{$year}-11-20" => true, // Consciência Negra
            "{$year}-12-25" => true, // Natal
        ];

        if (isset($fixed[$date->toDateString()])) {
            return true;
        }

        $easter = self::easterSunday($year);
        $goodFriday = $easter->subDays(2);

        return $date->isSameDay($goodFriday);
    }

    public static function easterSunday(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day)->startOfDay();
    }
}
