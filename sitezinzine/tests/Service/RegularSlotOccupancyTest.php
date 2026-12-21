<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\RegularSlotOccupancy;
use PHPUnit\Framework\TestCase;

final class RegularSlotOccupancyTest extends TestCase
{
    /** @dataProvider freeSlots */
    public function testFreeSlotKeepsExactReservation(int $reservedMinutes): void
    {
        self::assertSame($reservedMinutes, RegularSlotOccupancy::durationMinutes($reservedMinutes, null));
    }

    public static function freeSlots(): iterable
    {
        foreach ([15, 45, 52, 60, 90, 120] as $reservedMinutes) {
            yield "$reservedMinutes min reserved" => [$reservedMinutes];
        }
    }

    /** @dataProvider assignedSlots */
    public function testAssignedSlotRoundsEmissionUpToQuarterHour(int $emissionMinutes, int $expectedMinutes): void
    {
        self::assertSame($expectedMinutes, RegularSlotOccupancy::durationMinutes(60, $emissionMinutes));
    }

    public static function assignedSlots(): iterable
    {
        yield '1 min' => [1, 15];
        yield '14 min' => [14, 15];
        yield '15 min' => [15, 15];
        yield '16 min' => [16, 30];
        yield '25 min' => [25, 30];
        yield '30 min' => [30, 30];
        yield '52 min' => [52, 60];
        yield '59 min' => [59, 60];
        yield '60 min' => [60, 60];
        yield '61 min' => [61, 75];
        yield '90 min' => [90, 90];
        yield '110 min' => [110, 120];
        yield '120 min' => [120, 120];
        yield '239 min' => [239, 240];
    }

    /** @dataProvider differentReservations */
    public function testAssignedOccupancyIsIndependentOfReservation(int $reservedMinutes): void
    {
        self::assertSame(60, RegularSlotOccupancy::durationMinutes($reservedMinutes, 52));
    }

    public static function differentReservations(): iterable
    {
        foreach ([30, 45, 60, 90, 120] as $reservedMinutes) {
            yield "$reservedMinutes min reserved" => [$reservedMinutes];
        }
    }
}
