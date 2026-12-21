<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\PublicProgrammePeriod;
use App\Service\RadioWeek;
use PHPUnit\Framework\TestCase;

final class PublicProgrammePeriodTest extends TestCase
{
    public static function civilWeeks(): iterable
    {
        yield 'Sunday evening' => ['2026-12-20 22:59 UTC', '2026-12-14', '2026-12-22', 192];
        yield 'Monday midnight in Paris' => ['2026-12-20 23:00 UTC', '2026-12-21', '2026-12-29', 192];
        yield 'new year' => ['2027-01-01 12:00 UTC', '2026-12-28', '2027-01-05', 192];
        yield 'leap day' => ['2024-02-29 12:00 UTC', '2024-02-26', '2024-03-05', 192];
        yield 'spring' => ['2026-03-29 12:00 UTC', '2026-03-23', '2026-03-31', 191];
        yield 'autumn' => ['2026-10-25 12:00 UTC', '2026-10-19', '2026-10-27', 193];
    }

    /** @dataProvider civilWeeks */
    public function testCivilDatesAndSharedMonday(string $instant, string $first, string $end, int $hours): void
    {
        $monday = new \DateTimeImmutable("$first 00:00 Europe/Paris");
        self::assertEquals($monday->modify('-6 days'), RadioWeek::start($monday));
        $period = PublicProgrammePeriod::containing(new \DateTimeImmutable($instant));
        $dates = $period->dates();
        self::assertCount(8, $dates);
        foreach (range(0, 7) as $i) {
            self::assertSame($monday->modify("+$i days")->format('c e'), $dates[$i]->format('c e'));
        }
        self::assertSame("$end 00:00:00 Europe/Paris", $period->endExclusive->format('Y-m-d H:i:s e'));
        self::assertSame($hours * 3600, $period->endExclusive->getTimestamp() - $period->start->getTimestamp());
        self::assertEquals($monday, $period->start);
        self::assertEquals($dates[7], $period->next()->start);
        self::assertEquals($monday->modify('-7 days'), $period->previous()->start);
        self::assertEquals($monday, $period->previous()->dates()[7]);
    }

    public function testAccessiblePeriodsStartWithTheCivilWeekOfTheFirstPublication(): void
    {
        $current = PublicProgrammePeriod::containing(new \DateTimeImmutable('2026-12-20 Europe/Paris'));
        $first = PublicProgrammePeriod::containing(new \DateTimeImmutable('2026-12-07 12:30 Europe/Paris'));
        self::assertSame('2026-12-07', $first->start->format('Y-m-d'));
        self::assertTrue($first->isHistorical($current));
        self::assertFalse($current->isHistorical($current));
        self::assertFalse($current->next()->isHistorical($current));
        self::assertTrue($first->isAccessible($first, $current));
        self::assertFalse($first->previous()->isAccessible($first, $current));
        self::assertTrue($current->isAccessible($first, $current));
        self::assertFalse($current->next()->isAccessible($first, $current));
        self::assertTrue($current->isAccessible(null, $current));
        self::assertFalse($first->isAccessible(null, $current));
    }
}
