<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Repository\DiffusionRepository;
use App\Service\GridWeekProtection;
use App\Service\GridWeekValidation;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class GridWeekProtectionTest extends TestCase
{
    public static function protectionCases(): iterable
    {
        // DBAL fetchOne returns false for an absent row, 0 for an inactive proof.
        yield 'P01 absent, empty' => [false, false, false];
        yield 'P02 inactive, empty' => [0, false, false];
        yield 'P03 active, empty' => [1, false, true];
        yield 'P04 absent, published' => [false, true, true];
        yield 'P05 inactive, published' => [0, true, true];
        yield 'P06 active, published' => [1, true, true];
        yield 'P02 string zero' => ['0', false, false];
        yield 'P03 string one' => ['1', false, true];
        yield 'P03 boolean true' => [true, false, true];
    }

    /** @dataProvider protectionCases */
    public function testProtectionUsesManualProofOrPublishedDiffusions(int|string|bool $proof, bool $published, bool $expected): void
    {
        // Monday in UTC, Tuesday in Paris. The following Sunday changes to summer time.
        $date = new \DateTimeImmutable('2026-03-23 23:00:00 UTC');
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('executeStatement');
        $db->expects(self::never())->method('fetchAllAssociative');
        $db->expects(self::once())->method('fetchOne')->willReturnCallback(static function (string $sql, array $params) use ($proof) {
            self::assertMatchesRegularExpression('/^SELECT\s+validated\s+FROM\s+grid_week_validation\s+WHERE\s+week_start\s*=\s*\?$/i', trim($sql));
            self::assertContains('2026-03-24', $params);

            return $proof;
        });
        $diffusions = $this->createMock(DiffusionRepository::class);
        $diffusions->expects($proof ? self::never() : self::once())->method('hasDiffusionsBetween')->willReturnCallback(
            static function (\DateTimeImmutable $start, \DateTimeImmutable $end) use ($published): bool {
                self::assertSame('2026-03-24T00:00:00+01:00', $start->format(DATE_ATOM));
                self::assertSame('2026-03-31T00:00:00+02:00', $end->format(DATE_ATOM));

                return $published;
            }
        );

        self::assertTrue(class_exists(GridWeekProtection::class), 'Contrat GridWeekProtection::isProtected() absent.');
        $protection = new GridWeekProtection(new GridWeekValidation($db), $diffusions);
        self::assertSame($expected, $protection->isProtected($date));
    }

    /** @dataProvider protectionCases */
    public function testCompleteStateReadsBothSourcesOnce(int|string|bool $proof, bool $published, bool $expected): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        $db->expects(self::once())->method('fetchOne')
            ->with(self::stringContains('SELECT validated FROM grid_week_validation'), ['2026-03-24'])
            ->willReturn($proof);
        $diffusions = $this->createMock(DiffusionRepository::class);
        $start = new \DateTimeImmutable('2026-03-24', new \DateTimeZone('Europe/Paris'));
        $diffusions->expects(self::once())->method('hasDiffusionsBetween')
            ->with($start, $start->modify('+7 days'))->willReturn($published);

        $protection = new GridWeekProtection(new GridWeekValidation($db), $diffusions);
        self::assertSame([
            'isManuallyValidated' => (bool) $proof,
            'hasPublishedDiffusions' => $published,
            'isProtected' => $expected,
        ], $protection->state(new \DateTimeImmutable('2026-03-23 23:00:00 UTC')));
    }
}
