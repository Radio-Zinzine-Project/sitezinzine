<?php

declare(strict_types=1);

namespace App\Service;

final class RegularSlotOccupancy
{
    public static function durationMinutes(int $reservedMinutes, ?int $emissionMinutes): int
    {
        if ($emissionMinutes === null) {
            return $reservedMinutes;
        }

        return intdiv($emissionMinutes + 14, 15) * 15;
    }
}
