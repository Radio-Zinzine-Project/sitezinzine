<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\DiffusionDraft;
use App\Entity\Emission;
use App\Entity\GridSlotArbitration;
use App\Entity\ProgrammationRuleSlot;
use App\Repository\DiffusionDraftRepository;
use App\Repository\GridSlotArbitrationRepository;
use App\Service\GridConflictDetector;
use App\Service\GridOccurrenceProjectionService;
use App\Service\GridPlacementConflictService;
use App\Service\ProgrammationGridBuilder;
use PHPUnit\Framework\TestCase;

class GridPlacementConflictServiceTest extends TestCase
{
    public function testFindBlockingDraftOverlapsKeepsNonRegularDraft(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $draft = new DiffusionDraft();
        $draft->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL);
        $draft->setSchedule($startsAt, 60);

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->expects($this->once())
            ->method('findOverlappingDrafts')
            ->with($startsAt, $endsAt, null)
            ->willReturn([$draft]);

        $arbitrationRepository = $this->createMock(
            GridSlotArbitrationRepository::class
        );

        $arbitrationRepository
            ->expects($this->never())
            ->method('findOneBy');

        $service = $this->createService(
            $draftRepository,
            $arbitrationRepository
        );

        $result = $service->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt
        );

        $this->assertCount(1, $result);
        $this->assertSame($draft, $result[0]);
    }

    public function testFindBlockingDraftOverlapsKeepsRegularDraftWithoutArbitration(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $slot = $this->createMock(ProgrammationRuleSlot::class);

        $slot
            ->method('getId')
            ->willReturn(123);

        $draft = new DiffusionDraft();
        $draft->setDraftType(DiffusionDraft::TYPE_REGULAR);
        $draft->setSlot($slot);
        $draft->setSchedule($startsAt, 60);

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->expects($this->once())
            ->method('findOverlappingDrafts')
            ->with($startsAt, $endsAt, null)
            ->willReturn([$draft]);

        $arbitrationRepository = $this->createMock(
            GridSlotArbitrationRepository::class
        );

        $arbitrationRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with([
                'slot' => $slot,
                'originalStartsAt' => $startsAt,
            ])
            ->willReturn(null);

        $service = $this->createService(
            $draftRepository,
            $arbitrationRepository
        );

        $result = $service->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt
        );

        $this->assertCount(1, $result);
        $this->assertSame($draft, $result[0]);
    }

    public function testFindBlockingDraftOverlapsIgnoresCancelledRegularDraft(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $slot = $this->createMock(ProgrammationRuleSlot::class);

        $slot
            ->method('getId')
            ->willReturn(123);

        $draft = new DiffusionDraft();
        $draft->setDraftType(DiffusionDraft::TYPE_REGULAR);
        $draft->setSlot($slot);
        $draft->setSchedule($startsAt, 60);

        $arbitration = $this->createMock(
            GridSlotArbitration::class
        );

        $arbitration
            ->method('isCancelAction')
            ->willReturn(true);

        $arbitration
            ->method('isRescheduleAction')
            ->willReturn(false);

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->method('findOverlappingDrafts')
            ->willReturn([$draft]);

        $arbitrationRepository = $this->createMock(
            GridSlotArbitrationRepository::class
        );

        $arbitrationRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->willReturn($arbitration);

        $service = $this->createService(
            $draftRepository,
            $arbitrationRepository
        );

        $result = $service->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt
        );

        $this->assertSame([], $result);
    }

    public function testFindBlockingDraftOverlapsIgnoresRescheduledRegularDraft(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $slot = $this->createMock(ProgrammationRuleSlot::class);

        $slot
            ->method('getId')
            ->willReturn(123);

        $draft = new DiffusionDraft();
        $draft->setDraftType(DiffusionDraft::TYPE_REGULAR);
        $draft->setSlot($slot);
        $draft->setSchedule($startsAt, 60);

        $arbitration = $this->createMock(
            GridSlotArbitration::class
        );

        $arbitration
            ->method('isCancelAction')
            ->willReturn(false);

        $arbitration
            ->method('isRescheduleAction')
            ->willReturn(true);

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->method('findOverlappingDrafts')
            ->willReturn([$draft]);

        $arbitrationRepository = $this->createMock(
            GridSlotArbitrationRepository::class
        );

        $arbitrationRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->willReturn($arbitration);

        $service = $this->createService(
            $draftRepository,
            $arbitrationRepository
        );

        $result = $service->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt
        );

        $this->assertSame([], $result);
    }

    public function testFindBlockingDraftOverlapsKeepsRegularDraftWhenArbitrationDoesNotCancelOrReschedule(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $slot = $this->createMock(ProgrammationRuleSlot::class);

        $slot
            ->method('getId')
            ->willReturn(123);

        $draft = new DiffusionDraft();
        $draft->setDraftType(DiffusionDraft::TYPE_REGULAR);
        $draft->setSlot($slot);
        $draft->setSchedule($startsAt, 60);

        $arbitration = $this->createMock(
            GridSlotArbitration::class
        );

        $arbitration
            ->method('isCancelAction')
            ->willReturn(false);

        $arbitration
            ->method('isRescheduleAction')
            ->willReturn(false);

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->method('findOverlappingDrafts')
            ->willReturn([$draft]);

        $arbitrationRepository = $this->createMock(
            GridSlotArbitrationRepository::class
        );

        $arbitrationRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with([
                'slot' => $slot,
                'originalStartsAt' => $startsAt,
            ])
            ->willReturn($arbitration);

        $service = $this->createService(
            $draftRepository,
            $arbitrationRepository
        );

        $result = $service->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt
        );

        $this->assertCount(1, $result);
        $this->assertSame($draft, $result[0]);
    }

    public function testFindBlockingDraftOverlapsPassesExcludedDraftIdToRepository(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->expects($this->once())
            ->method('findOverlappingDrafts')
            ->with($startsAt, $endsAt, 42)
            ->willReturn([]);

        $service = $this->createService($draftRepository);

        $result = $service->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt,
            42
        );

        $this->assertSame([], $result);
    }

    public function testFindBlockingRegularOverlapsUsesProjectedRadioWeek(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-22 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-22 15:00:00');

        $weekStart = new \DateTimeImmutable('2026-10-20 00:00:00');
        $weekEnd = new \DateTimeImmutable('2026-10-27 00:00:00');

        $builtSegments = [
            [
                [
                    'startsAt' => '2026-10-22 14:00:00',
                    'endsAt' => '2026-10-22 15:00:00',
                ],
            ],
        ];

        $projectedSegments = [
            [
                [
                    'startsAt' => '2026-10-22 14:00:00',
                    'endsAt' => '2026-10-22 15:00:00',
                    'isBlocking' => true,
                ],
            ],
        ];

        $expectedOverlaps = [
            [
                'startsAt' => '2026-10-22 14:00:00',
                'endsAt' => '2026-10-22 15:00:00',
                'isBlocking' => true,
            ],
        ];

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );
        $draftRepository->expects(self::never())->method('findRegularDraftsBySlotAndStartsAtPairs');

        $arbitrationRepository = $this->createMock(
            GridSlotArbitrationRepository::class
        );

        $gridBuilder = $this->createMock(
            ProgrammationGridBuilder::class
        );

        $gridBuilder
            ->expects($this->once())
            ->method('buildForWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn($builtSegments);

        $projectionService = $this->createMock(
            GridOccurrenceProjectionService::class
        );

        $projectionService
            ->expects($this->once())
            ->method('applyForWeek')
            ->with($builtSegments, $weekStart, $weekEnd)
            ->willReturn($projectedSegments);

        $conflictDetector = $this->createMock(
            GridConflictDetector::class
        );

        $conflictDetector
            ->expects($this->once())
            ->method('findBlockingOverlapsForRange')
            ->with(
                $projectedSegments,
                $startsAt,
                $endsAt
            )
            ->willReturn($expectedOverlaps);

        $service = new GridPlacementConflictService(
            $draftRepository,
            $arbitrationRepository,
            $gridBuilder,
            $projectionService,
            $conflictDetector
        );

        $result = $service->findBlockingRegularOverlaps(
            $startsAt,
            $endsAt
        );

        $this->assertSame($expectedOverlaps, $result);
    }

    public function testHasBlockingDraftOverlapReturnsTrueWhenBlockingDraftExists(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $draft = new DiffusionDraft();
        $draft->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL);
        $draft->setSchedule($startsAt, 60);

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->method('findOverlappingDrafts')
            ->willReturn([$draft]);

        $service = $this->createService($draftRepository);

        $this->assertTrue(
            $service->hasBlockingDraftOverlap(
                $startsAt,
                $endsAt
            )
        );
    }

    public function testHasBlockingDraftOverlapReturnsFalseWithoutBlockingDraft(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->method('findOverlappingDrafts')
            ->willReturn([]);

        $service = $this->createService($draftRepository);

        $this->assertFalse(
            $service->hasBlockingDraftOverlap(
                $startsAt,
                $endsAt
            )
        );
    }

    public function testHasBlockingOverlapReturnsTrueImmediatelyWhenRegularOverlapExists(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $weekStart = new \DateTimeImmutable('2026-10-20 00:00:00');
        $weekEnd = new \DateTimeImmutable('2026-10-27 00:00:00');

        $builtSegments = [
            [
                [
                    'startsAt' => '2026-10-20 14:00:00',
                    'endsAt' => '2026-10-20 15:00:00',
                ],
            ],
        ];

        $projectedSegments = [
            [
                [
                    'startsAt' => '2026-10-20 14:00:00',
                    'endsAt' => '2026-10-20 15:00:00',
                    'isBlocking' => true,
                ],
            ],
        ];

        $regularOverlaps = [
            [
                'startsAt' => '2026-10-20 14:00:00',
                'endsAt' => '2026-10-20 15:00:00',
                'isBlocking' => true,
            ],
        ];

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->expects($this->never())
            ->method('findOverlappingDrafts');

        $gridBuilder = $this->createMock(
            ProgrammationGridBuilder::class
        );

        $gridBuilder
            ->expects($this->once())
            ->method('buildForWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn($builtSegments);

        $projectionService = $this->createMock(
            GridOccurrenceProjectionService::class
        );

        $projectionService
            ->expects($this->once())
            ->method('applyForWeek')
            ->with(
                $builtSegments,
                $weekStart,
                $weekEnd
            )
            ->willReturn($projectedSegments);

        $conflictDetector = $this->createMock(
            GridConflictDetector::class
        );

        $conflictDetector
            ->expects($this->once())
            ->method('findBlockingOverlapsForRange')
            ->with(
                $projectedSegments,
                $startsAt,
                $endsAt
            )
            ->willReturn($regularOverlaps);

        $service = $this->createService(
            $draftRepository,
            null,
            $gridBuilder,
            $projectionService,
            $conflictDetector
        );

        self::assertTrue(
            $service->hasBlockingOverlap(
                $startsAt,
                $endsAt,
                42
            )
        );
    }

    public function testHasBlockingOverlapFallsBackToDraftOverlapWhenNoRegularOverlapExists(): void
    {
        $startsAt = new \DateTimeImmutable('2026-10-20 14:00:00');
        $endsAt = new \DateTimeImmutable('2026-10-20 15:00:00');

        $weekStart = new \DateTimeImmutable('2026-10-20 00:00:00');
        $weekEnd = new \DateTimeImmutable('2026-10-27 00:00:00');

        $builtSegments = [[]];
        $projectedSegments = [[]];

        $blockingDraft = new DiffusionDraft();

        $blockingDraft
            ->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)
            ->setSchedule($startsAt, 60);

        $draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $draftRepository
            ->expects($this->once())
            ->method('findOverlappingDrafts')
            ->with(
                $startsAt,
                $endsAt,
                42
            )
            ->willReturn([$blockingDraft]);

        $gridBuilder = $this->createMock(
            ProgrammationGridBuilder::class
        );

        $gridBuilder
            ->expects($this->once())
            ->method('buildForWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn($builtSegments);

        $projectionService = $this->createMock(
            GridOccurrenceProjectionService::class
        );

        $projectionService
            ->expects($this->once())
            ->method('applyForWeek')
            ->with(
                $builtSegments,
                $weekStart,
                $weekEnd
            )
            ->willReturn($projectedSegments);

        $conflictDetector = $this->createMock(
            GridConflictDetector::class
        );

        $conflictDetector
            ->expects($this->once())
            ->method('findBlockingOverlapsForRange')
            ->with(
                $projectedSegments,
                $startsAt,
                $endsAt
            )
            ->willReturn([]);

        $service = $this->createService(
            $draftRepository,
            null,
            $gridBuilder,
            $projectionService,
            $conflictDetector
        );

        self::assertTrue(
            $service->hasBlockingOverlap(
                $startsAt,
                $endsAt,
                42
            )
        );
    }

    public static function regularPlacementCases(): iterable
    {
        yield 'P1 réservation raccourcie' => [
            '2026-09-09 10:00', 120, 60, 60, null, '2026-09-09 11:15', '11:00', false,
        ];
        yield 'P2 destination prolongée' => [
            '2026-09-10 14:00', 60, 80, 90, '2026-09-11 12:00', '2026-09-11 13:15', '13:30', true,
        ];
    }

    /** @dataProvider regularPlacementCases */
    public function testPlacementUsesStoredRegularOccupation(
        string $originalTime,
        int $reservation,
        int $minutes,
        int $occupation,
        ?string $destination,
        string $candidateTime,
        string $expectedEnd,
        bool $expectedBlocked
    ): void {
        $zone = new \DateTimeZone('Europe/Paris');
        $week = new \DateTimeImmutable('2026-09-08', $zone);
        $origin = new \DateTimeImmutable($originalTime, $zone);
        $originalEnd = $origin->modify("+$reservation minutes");
        $start = new \DateTimeImmutable($candidateTime, $zone);
        $end = $start->modify('+15 minutes');
        $slot = $this->createMock(ProgrammationRuleSlot::class);
        $slot->method('getId')->willReturn(10);
        $slot->method('getDurationMinutes')->willReturn($reservation);
        $slot->expects(self::never())->method('setDurationMinutes');
        $emission = new class extends Emission {
            public int $durationReads = 0;

            public function getDuree(): ?int
            {
                ++$this->durationReads;

                return parent::getDuree();
            }
        };
        $emission->setDuree($minutes);
        $draft = (new DiffusionDraft())->setSlot($slot)->setEmission($emission)
            ->setDraftType(DiffusionDraft::TYPE_REGULAR)->setNombreDiffusion(1)
            ->setSchedule($origin, $occupation);
        $draftBefore = clone $draft;

        $segments = array_fill(0, 7, []);
        $segments[$week->diff($origin)->days][] = [
            'slotId' => 10, 'segmentKey' => '10_' . $origin->format('YmdHis'),
            'startsAt' => $origin->format('Y-m-d H:i:s'),
            'endsAt' => $originalEnd->format('Y-m-d H:i:s'),
            'duration' => $reservation, 'broadcastRank' => 1,
        ];
        // Une seconde réservation libre permet de distinguer un lot de deux recherches individuelles.
        $free = $start->setTime(8, 0);
        $segments[$week->diff($free)->days][] = [
            'slotId' => 11, 'segmentKey' => '11_' . $free->format('YmdHis'),
            'startsAt' => $free->format('Y-m-d H:i:s'),
            'endsAt' => $free->setTime(9, 0)->format('Y-m-d H:i:s'),
            'duration' => 60, 'broadcastRank' => 1,
        ];
        $builder = $this->createMock(ProgrammationGridBuilder::class);
        $builder->method('buildForWeek')->with($week, $week->modify('+7 days'))->willReturn($segments);
        $decisions = [];
        $effectiveStart = $origin;
        if (null !== $destination) {
            $effectiveStart = new \DateTimeImmutable($destination, $zone);
            $move = (new GridSlotArbitration())->setSlot($slot)
                ->setType(GridSlotArbitration::TYPE_CALENDAR_ADJUSTMENT)
                ->setAction(GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM)
                ->setOriginalStartsAt($origin)->setOriginalEndsAt($originalEnd)
                ->setRescheduledStartsAt($effectiveStart)
                ->setRescheduledEndsAt($effectiveStart->modify("+$reservation minutes"));
            $move->markResolved();
            $decisions[] = $move;
            $moveBefore = clone $move;
        }
        $arbitrations = $this->createMock(GridSlotArbitrationRepository::class);
        $arbitrations->method('findRelevantForWeek')->with($week, $week->modify('+7 days'))->willReturn($decisions);

        $drafts = $this->createMock(DiffusionDraftRepository::class);
        foreach (['findOneBy', 'findOneBySlotAndHoraire', 'findOneRegularBySlotAndHoraire',
            'findOneRegularIncludingDeletedBySlotAndHoraire', 'findOneActiveDraftBySlotAndHoraire'] as $method) {
            $drafts->expects(self::never())->method($method);
        }
        $drafts->expects(self::exactly(2))->method('findRegularDraftsBySlotAndStartsAtPairs')
            ->with(self::callback(static function (array $pairs) use ($origin, $free): bool {
                self::assertCount(2, $pairs);
                self::assertContainsEquals(['slotId' => 10, 'startsAt' => $origin], $pairs);
                self::assertContainsEquals(['slotId' => 11, 'startsAt' => $free], $pairs);

                return true;
            }))->willReturnCallback(
            static function (array $pairs) use ($draft): array {
                foreach ($pairs as $pair) {
                    if ($pair['slotId'] === $draft->getSlot()->getId() && $pair['startsAt'] == $draft->getHoraireDiffusion()) {
                        return [$draft];
                    }
                }

                return [];
            }
        );
        // Le repository compare le calendrier enregistré à l'origine, même après déplacement.
        $drafts->method('findOverlappingDrafts')->willReturnCallback(
            static fn ($from, $to) => $draft->getHoraireDiffusion() < $to && $draft->getEndsAt() > $from
                ? [$draft] : []
        );
        $service = $this->createService(
            $drafts, $arbitrations, $builder,
            new GridOccurrenceProjectionService($arbitrations),
            new GridConflictDetector()
        );

        $effectiveEnd = $effectiveStart->modify("+$occupation minutes");
        self::assertSame($expectedEnd, $effectiveEnd->format('H:i'));
        self::assertSame($expectedBlocked, $effectiveStart < $end && $effectiveEnd > $start);
        $previousTimezone = date_default_timezone_get();
        $readsBefore = $emission->durationReads;
        date_default_timezone_set('Europe/Paris');
        try {
            self::assertSame([], $service->findBlockingDraftOverlaps($start, $end));
            $regular = $service->findBlockingRegularOverlaps($start, $end);
            $blocked = $service->hasBlockingOverlap($start, $end);
        } finally {
            date_default_timezone_set($previousTimezone);
        }

        self::assertSame($readsBefore, $emission->durationReads);
        self::assertSame($reservation, $slot->getDurationMinutes());
        self::assertSame($minutes, $emission->getDuree());
        self::assertSame($occupation, $draft->getDurationMinutes());
        self::assertEquals($origin->modify("+$occupation minutes"), $draft->getEndsAt());
        self::assertEquals($draftBefore, $draft);
        if (null !== $destination) {
            self::assertEquals($moveBefore, $move);
        }
        self::assertSame(
            [$expectedBlocked ? [[$effectiveStart->format('Y-m-d H:i:s'), $effectiveEnd->format('Y-m-d H:i:s')]] : [], $expectedBlocked],
            [array_map(static fn (array $item) => [$item['startsAt'], $item['endsAt']], $regular), $blocked]
        );
        if ($expectedBlocked) {
            self::assertCount(1, $regular);
            self::assertSame(10, $regular[0]['slotId']);
            self::assertSame('10_projected_20260911120000', $regular[0]['segmentKey']);
            self::assertSame($origin->format('Y-m-d H:i:s'), $regular[0]['originalStartsAt']);
            self::assertSame($effectiveStart->format('Y-m-d H:i:s'), $regular[0]['startsAt']);
        }
    }

    private function createService(
        ?DiffusionDraftRepository $draftRepository = null,
        ?GridSlotArbitrationRepository $arbitrationRepository = null,
        ?ProgrammationGridBuilder $gridBuilder = null,
        ?GridOccurrenceProjectionService $projectionService = null,
        ?GridConflictDetector $conflictDetector = null
    ): GridPlacementConflictService {
        return new GridPlacementConflictService(
            $draftRepository
                ?? $this->createMock(DiffusionDraftRepository::class),
            $arbitrationRepository
                ?? $this->createMock(GridSlotArbitrationRepository::class),
            $gridBuilder
                ?? $this->createMock(ProgrammationGridBuilder::class),
            $projectionService
                ?? $this->createMock(GridOccurrenceProjectionService::class),
            $conflictDetector
                ?? $this->createMock(GridConflictDetector::class)
        );
    }
}
