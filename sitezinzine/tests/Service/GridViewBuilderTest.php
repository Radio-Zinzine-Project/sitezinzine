<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Categories;
use App\Entity\Diffusion;
use App\Entity\DiffusionDraft;
use App\Entity\Emission;
use App\Entity\ProgrammationRuleSlot;
use App\Repository\CategoriesRepository;
use App\Repository\DiffusionDraftRepository;
use App\Repository\DiffusionRepository;
use App\Service\GridConflictDetector;
use App\Service\GridOccurrenceProjectionService;
use App\Service\GridViewBuilder;
use App\Service\GridWeekProtection;
use App\Service\GridWeekValidation;
use Doctrine\DBAL\Connection;
use App\Service\ProgrammationGridBuilder;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class GridViewBuilderTest extends TestCase
{
    private ProgrammationGridBuilder&MockObject $programmationGridBuilder;
    private DiffusionDraftRepository&MockObject $draftRepository;
    private DiffusionRepository&MockObject $diffusionRepository;
    private GridOccurrenceProjectionService&MockObject $projectionService;
    private GridConflictDetector&MockObject $conflictDetector;
    private CategoriesRepository&MockObject $categoriesRepository;

    private GridViewBuilder $service;

    protected function setUp(): void
    {
        $this->programmationGridBuilder = $this->createMock(
            ProgrammationGridBuilder::class
        );

        $this->draftRepository = $this->createMock(
            DiffusionDraftRepository::class
        );

        $this->diffusionRepository = $this->createMock(
            DiffusionRepository::class
        );

        $this->projectionService = $this->createMock(
            GridOccurrenceProjectionService::class
        );

        $this->conflictDetector = $this->createMock(
            GridConflictDetector::class
        );

        $this->categoriesRepository = $this->createMock(
            CategoriesRepository::class
        );

        $this->service = $this->builderWithDetector($this->conflictDetector);
    }

    private function builderWithDetector(GridConflictDetector $detector): GridViewBuilder
    {
        return new GridViewBuilder(
            $this->programmationGridBuilder,
            $this->draftRepository,
            $this->diffusionRepository,
            $this->projectionService,
            $detector,
            $this->categoriesRepository,
            new GridWeekProtection(new GridWeekValidation($this->createMock(Connection::class)), $this->diffusionRepository)
        );
    }

    public function testBuildUsesDraftModeAndReturnsSpecialCategories(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08', new \DateTimeZone('Europe/Paris'));
        $weekEnd = $weekStart->modify('+7 days');

        $segments = $this->emptyWeek();

        $specialCategory = $this->createMock(
            Categories::class
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('hasDiffusionsBetween')
            ->with($weekStart, $weekEnd)
            ->willReturn(false);

        $this->programmationGridBuilder
            ->expects(self::once())
            ->method('buildForWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn($segments);

        $this->projectionService
            ->expects(self::once())
            ->method('applyForWeek')
            ->with($segments, $weekStart, $weekEnd)
            ->willReturn($segments);

        $this->conflictDetector
            ->expects(self::once())
            ->method('detectForWeek')
            ->with($segments)
            ->willReturn($segments);

        $this->draftRepository
            ->expects(self::once())
            ->method('findByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([
            $specialCategory,
        ]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertFalse($result['hasOccupationConflicts']);
        self::assertFalse(
            $result['hasValidatedWeek']
        );

        self::assertSame(
            'draft',
            $result['gridMode']
        );

        self::assertSame(
            $segments,
            $result['daySegments']
        );

        self::assertSame(
            $this->emptyWeek(),
            $result['manualDraftsByDay']
        );

        self::assertSame(
            [$specialCategory],
            $result['specialCategories']
        );
    }

    public function testBuildUsesDiffusionModeForValidatedWeek(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = $this->emptyWeek();

        $this->prepareBuild(
            true,
            $segments
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([]);

        /*
     * findByWeek() reste destiné notamment au mécanisme
     * de publication/revalidation, mais ne doit plus être utilisé
     * pour hydrater l'affichage d'une grille validée.
     */
        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->draftRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertTrue(
            $result['hasValidatedWeek']
        );

        self::assertSame(
            'diffusion',
            $result['gridMode']
        );

        self::assertSame(
            $this->emptyWeek(),
            $result['manualDraftsByDay']
        );
    }

    public function testUnassignedRegularSegmentKeepsReservationAfterRemoval(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08', new \DateTimeZone('Europe/Paris'));
        $segments = $this->emptyWeek();
        $segments[1][] = [
            'slotId' => 10,
            'startsAt' => '2026-09-09 10:00:00',
            'originalStartsAt' => '2026-09-09 10:00:00',
            'startIndex' => 40,
            'duration' => 60,
            'endsAt' => '2026-09-09 11:00:00',
        ];
        $this->prepareBuild(false, $segments);
        $this->draftRepository->method('findByWeek')->willReturn([]);
        $this->prepareSpecialCategories([]);

        $result = $this->service->build($weekStart, $weekStart->modify('+7 days'));
        $segment = $result['daySegments'][1][0];
        self::assertFalse($segment['assigned']);
        self::assertNull($segment['draftId']);
        self::assertNull($segment['emissionId']);
        self::assertSame('2026-09-09 10:00:00', $segment['startsAt']);
        self::assertSame(60, $segment['duration']);
        self::assertSame('2026-09-09 11:00:00', $segment['endsAt']);
    }

    public static function regularOccupations(): array
    {
        return [
            'courte' => [42, 45, '10:45:00'],
            'longue' => [80, 90, '11:30:00'],
        ];
    }

    /** @dataProvider regularOccupations */
    public function testDraftModeHydratesRegularDraft(int $minutes, int $occupation, string $endTime): void
    {
        $zone = new \DateTimeZone('Europe/Paris');
        $weekStart = new \DateTimeImmutable('2026-09-08', $zone);
        $weekEnd = $weekStart->modify('+7 days');

        $segments = $this->emptyWeek();
        $segments[1][] = [
            'slotId' => 10,
            'broadcastRank' => 1,
            'startIndex' => 40,
            'duration' => 60,
            'endsAt' => '2026-09-09 11:00:00',
            'startsAt' => '2026-09-09 10:00:00',
            'originalStartsAt' => '2026-09-09 10:00:00',
            'title' => 'Créneau régulier',
            'categoryTitle' => 'Catégorie originale',
            'categorySlug' => 'ORI',
        ];
        $segments[4][] = [
            'slotId' => 11,
            'broadcastRank' => 2,
            'startIndex' => 40,
            'duration' => 120,
            'startsAt' => '2026-09-12 10:00:00',
            'originalStartsAt' => '2026-09-12 10:00:00',
            'endsAt' => '2026-09-12 12:00:00',
        ];

        $category = $this->createMock(
            Categories::class
        );

        $category
            ->method('getTitre')
            ->willReturn('Musique');

        $category
            ->method('getSlug')
            ->willReturn('MUS');

        $emission = $this->createEmission(
            20,
            'Mon émission',
            $category,
            true
        );

        $emission->method('getDuree')->willReturn($minutes);
        $emission->expects(self::never())->method('setDuree');
        $drafts = [];
        foreach ([1, 4] as $day) {
            $item = $segments[$day][0];
            $slot = $this->createSlot($item['slotId']);
            $slot->method('getDurationMinutes')->willReturn($item['duration']);
            $slot->expects(self::never())->method('setDurationMinutes');
            $start = new \DateTimeImmutable($item['startsAt'], $zone);
            $draft = $this->createRegularDraft(29 + $item['broadcastRank'], $slot, $start, $emission);
            $draft->method('getNombreDiffusion')->willReturn($item['broadcastRank']);
            $draft->method('getAssignmentGroupKey')->willReturn('rule_1_origin_20260909_1000');
            $draft->method('getDurationMinutes')->willReturn($occupation);
            $draft->method('getEndsAt')->willReturn($start->modify("+$occupation minutes"));
            $drafts[] = $draft;
        }

        $this->prepareBuild(
            false,
            $segments
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn($drafts);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $segment = $result['daySegments'][1][0];
        $repeat = $result['daySegments'][4][0];

        self::assertTrue(
            $segment['assigned']
        );

        self::assertSame(
            30,
            $segment['draftId']
        );

        self::assertSame(
            20,
            $segment['emissionId']
        );

        self::assertSame(
            'Mon émission',
            $segment['emissionTitle']
        );

        self::assertSame(
            'Mon émission',
            $segment['displayTitle']
        );

        self::assertTrue(
            $segment['emissionIsAutoGenerated']
        );

        self::assertSame(
            'Musique',
            $segment['categoryTitle']
        );

        self::assertSame(
            'MUS',
            $segment['categorySlug']
        );
        self::assertSame(31, $repeat['draftId']);
        self::assertSame(20, $repeat['emissionId']);
        self::assertSame([1, 2], [$segment['broadcastRank'], $repeat['broadcastRank']]);
        self::assertSame($minutes, $emission->getDuree());
        self::assertSame(60, $drafts[0]->getSlot()->getDurationMinutes());
        self::assertSame(120, $drafts[1]->getSlot()->getDurationMinutes());
        self::assertSame([
            ['2026-09-09 10:00:00', 40, $occupation, '2026-09-09 ' . $endTime],
            ['2026-09-12 10:00:00', 40, $occupation, '2026-09-12 ' . $endTime],
        ], [
            [$segment['startsAt'], $segment['startIndex'], $segment['duration'], $segment['endsAt']],
            [$repeat['startsAt'], $repeat['startIndex'], $repeat['duration'], $repeat['endsAt']],
        ]);
    }

    public static function regularConflictCases(): array
    {
        return [
            'A1 prolongation' => [60, 120, '12:00:00', 'contained'],
            'A2 réduction' => [120, 60, '11:00:00', null],
        ];
    }

    /** @dataProvider regularConflictCases */
    public function testRegularConflictsFollowDraftOccupation(
        int $reservation,
        int $occupation,
        string $endTime,
        ?string $severity
    ): void {
        $weekStart = new \DateTimeImmutable('2026-09-08', new \DateTimeZone('Europe/Paris'));
        $start = $weekStart->modify('+1 day')->setTime(10, 0);
        $slot = $this->createSlot(10);
        $slot->method('getDurationMinutes')->willReturn($reservation);
        $slot->expects(self::never())->method('setDurationMinutes');
        $emission = $this->createEmission(20, 'Émission régulière');
        $emission->method('getDuree')->willReturn($occupation);
        $emission->expects(self::never())->method('setDuree');
        $draft = (new DiffusionDraft())->setSlot($slot)->setEmission($emission)
            ->setDraftType(DiffusionDraft::TYPE_REGULAR)->setNombreDiffusion(1)
            ->setSchedule($start, $occupation);
        $before = clone $draft;

        $segments = $this->emptyWeek();
        $segments[1][] = [
            'segmentKey' => '10_20260909100000', 'slotId' => 10, 'ruleId' => 1,
            'broadcastRank' => 1, 'startIndex' => 40, 'duration' => $reservation,
            'originalStartsAt' => '2026-09-09 10:00:00', 'startsAt' => '2026-09-09 10:00:00',
            'endsAt' => $start->modify("+$reservation minutes")->format('Y-m-d H:i:s'),
        ];
        $segments[1][] = $this->freeNeighbour($start->setTime(11, 0));
        $this->prepareBuild(false, $segments);
        $this->draftRepository->method('findByWeek')->willReturn([$draft]);
        $this->prepareSpecialCategories([]);

        $builder = $this->builderWithDetector(new GridConflictDetector());
        $result = $builder->build($weekStart, $weekStart->modify('+7 days'));
        self::assertSame(null !== $severity, $result['hasOccupationConflicts']);
        self::assertSame($result['hasOccupationConflicts'], $builder->hasDraftConflicts($weekStart));

        [$a, $b] = $result['daySegments'][1];
        self::assertTrue($a['assigned']);
        self::assertSame(
            ['2026-09-09 10:00:00', '2026-09-09 ' . $endTime, $occupation],
            [$a['startsAt'], $a['endsAt'], $a['duration']]
        );
        self::assertSame($reservation, $slot->getDurationMinutes());
        self::assertSame($occupation, $emission->getDuree());
        self::assertEquals($before, $draft);
        $this->assertRegularPair($a, $b, $segments[1][1], $severity);
    }

    /**
     * @testWith [false]
     *           [true]
     */
    public function testOnlyEffectiveDestinationsBlockValidationAfterArbitration(bool $blocked): void
    {
        $week = new \DateTimeImmutable('2026-09-08', new \DateTimeZone('Europe/Paris'));
        $origin = $this->freeNeighbour($week->setTime(8, 0));
        $cancelled = array_replace($this->freeNeighbour($week->setTime(8, 15)), [
            'slotId' => 12, 'isCancelled' => true, 'isBlocking' => false,
        ]);
        $destination = array_replace($this->freeNeighbour($week->setTime(10, 0)), [
            'originalStartsAt' => $origin['startsAt'], 'isProjectedOverride' => true,
        ]);
        $days = $this->emptyWeek();
        $days[0] = [
            $origin + ['isRescheduledOrigin' => true, 'isBlocking' => false],
            $cancelled,
            array_replace($this->freeNeighbour($week->setTime(8, 30)), ['slotId' => 13]),
            $destination,
        ];
        if ($blocked) {
            foreach ([15, 30] as $minute) {
                $days[0][] = array_replace($this->freeNeighbour($week->setTime(10, $minute)), [
                    'slotId' => $minute, 'ruleId' => $minute,
                ]);
            }
        }
        $this->prepareBuild(false, $days);
        $this->prepareSpecialCategories([]);
        $builder = $this->builderWithDetector(new GridConflictDetector());
        $view = $builder->build($week, $week->modify('+7 days'));
        self::assertSame($blocked, $view['hasOccupationConflicts']);
        self::assertSame($blocked, $builder->hasDraftConflicts($week));
        self::assertSame($blocked ? 2 : 0, $view['daySegments'][0][3]['conflictCount']);
    }

    private function freeNeighbour(\DateTimeImmutable $start): array
    {
        return [
            'segmentKey' => '11_' . $start->format('YmdHis'), 'slotId' => 11, 'ruleId' => 2,
            'broadcastRank' => 1, 'duration' => 60,
            'startIndex' => (int) $start->format('H') * 4 + intdiv((int) $start->format('i'), 15),
            'originalStartsAt' => $start->format('Y-m-d H:i:s'),
            'startsAt' => $start->format('Y-m-d H:i:s'),
            'endsAt' => $start->modify('+60 minutes')->format('Y-m-d H:i:s'),
        ];
    }

    private function assertRegularPair(array $a, array $b, array $neighbour, ?string $severity): void
    {
        self::assertFalse($b['assigned']);
        self::assertSame(
            [$neighbour['startsAt'], $neighbour['endsAt'], 60],
            [$b['startsAt'], $b['endsAt'], $b['duration']]
        );
        $overlap = $a['startsAt'] < $b['endsAt'] && $a['endsAt'] > $b['startsAt'];
        self::assertSame(null !== $severity, $overlap);
        self::assertSame([$overlap, $overlap], [$a['hasConflict'], $b['hasConflict']]);

        foreach ([[$a, $b], [$b, $a]] as [$segment, $other]) {
            self::assertSame($overlap ? 1 : 0, $segment['conflictCount']);
            self::assertSame($overlap ? 'rule_overlap' : null, $segment['conflictType']);
            self::assertSame($severity, $segment['conflictSeverity']);
            if (!$overlap) {
                self::assertSame([], $segment['conflictWith']);
                continue;
            }

            self::assertCount(1, $segment['conflictWith']);
            foreach (['slotId', 'segmentKey', 'originalStartsAt', 'startsAt', 'endsAt'] as $field) {
                self::assertSame($other[$field], $segment['conflictWith'][0][$field]);
            }
        }
    }

    public function testDraftModeLoadsRescheduledDraftUsingOriginalOccurrence(): void
    {
        $zone = new \DateTimeZone('Europe/Paris');
        $weekStart = new \DateTimeImmutable('2026-09-08', $zone);
        $weekEnd = $weekStart->modify('+7 days');

        $segments = $this->emptyWeek();
        $segments[2][] = [
            'slotId' => 10,
            'segmentKey' => '10_20260910140000',
            'startsAt' => '2026-09-10 14:00:00',
            'originalStartsAt' => '2026-09-10 14:00:00',
            'endsAt' => '2026-09-10 15:00:00',
            'duration' => 60,
            'isRescheduledOrigin' => true,
            'isBlocking' => false,
            'rescheduledStartsAt' => '2026-09-11 12:00:00',
            'rescheduledEndsAt' => '2026-09-11 13:00:00',
        ];
        $segments[3][] = [
            'slotId' => 10,
            'ruleId' => 1,
            'segmentKey' => '10_projected_20260911120000',
            'startsAt' => '2026-09-11 12:00:00',
            'originalStartsAt' => '2026-09-10 14:00:00',
            'startIndex' => 48,
            'duration' => 60,
            'endsAt' => '2026-09-11 13:00:00',
            'title' => 'Créneau déplacé',
            'isProjectedOverride' => true,
            'isBlocking' => true,
        ];

        $segments[3][] = $this->freeNeighbour(new \DateTimeImmutable('2026-09-11 13:00:00', $zone));
        $slot = $this->createSlot(10);
        $slot->method('getDurationMinutes')->willReturn(60);
        $slot->expects(self::never())->method('setDurationMinutes');

        $emission = $this->createEmission(
            20,
            'Émission déplacée'
        );
        $emission->method('getDuree')->willReturn(80);
        $emission->expects(self::never())->method('setDuree');

        /*
         * Le draft reste attaché à son occurrence d'origine.
         */
        $draft = $this->createRegularDraft(
            30,
            $slot,
            new \DateTimeImmutable('2026-09-10 14:00:00', $zone),
            $emission
        );
        $draft->method('getDurationMinutes')->willReturn(90);
        $draft->method('getEndsAt')->willReturn(new \DateTimeImmutable('2026-09-10 15:30:00', $zone));
        $draft->expects(self::never())->method('setSchedule');

        $this->prepareBuild(
            false,
            $segments
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$draft]);

        $this->draftRepository
            ->expects(self::once())
            ->method(
                'findRegularDraftsBySlotAndStartsAtPairs'
            )
            ->with(
                self::callback(
                    static function (array $pairs): bool {
                        if (1 !== count($pairs)) {
                            return false;
                        }

                        $pair = $pairs[0];

                        return 10 === $pair['slotId']
                            && $pair['startsAt']
                            instanceof \DateTimeImmutable
                            && '2026-09-10 14:00:00'
                            === $pair['startsAt']->format(
                                'Y-m-d H:i:s'
                            );
                    }
                )
            )
            ->willReturn([$draft]);

        $this->prepareSpecialCategories([]);

        $result = $this->builderWithDetector(new GridConflictDetector())->build(
            $weekStart,
            $weekEnd
        );

        $origin = $result['daySegments'][2][0];
        self::assertFalse($origin['assigned']);
        self::assertFalse($origin['isBlocking']);
        self::assertTrue($origin['isRescheduledOrigin']);
        self::assertSame('2026-09-10 15:00:00', $origin['endsAt']);
        $segment = $result['daySegments'][3][0];
        self::assertSame('10_projected_20260911120000', $segment['segmentKey']);
        self::assertSame('2026-09-10 14:00:00', $segment['originalStartsAt']);
        self::assertSame(10, $segment['slotId']);
        self::assertSame(20, $segment['emissionId']);
        self::assertSame(60, $slot->getDurationMinutes());
        self::assertSame(80, $emission->getDuree());

        self::assertTrue(
            $segment['assigned']
        );

        self::assertSame(
            30,
            $segment['draftId']
        );

        self::assertSame(
            'Émission déplacée',
            $segment['displayTitle']
        );
        self::assertSame(
            ['2026-09-11 12:00:00', 48, 90, '2026-09-11 13:30:00'],
            [$segment['startsAt'], $segment['startIndex'], $segment['duration'], $segment['endsAt']]
        );
        self::assertSame($segments[2][0], array_intersect_key($origin, $segments[2][0]));
        self::assertFalse($origin['hasConflict']);
        self::assertSame([], $origin['conflictWith']);
        self::assertSame(90, $draft->getDurationMinutes());
        self::assertSame('2026-09-10 14:00:00', $draft->getHoraireDiffusion()->format('Y-m-d H:i:s'));
        $this->assertRegularPair($segment, $result['daySegments'][3][1], $segments[3][1], 'partial');
    }

    public function testDraftModeAddsManualDraftToCorrectDay(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $emission = $this->createEmission(
            20,
            'Émission spéciale'
        );

        $draft = $this->createManualDraft(
            30,
            new \DateTimeImmutable(
                '2026-09-10 14:30:00'
            ),
            new \DateTimeImmutable(
                '2026-09-10 15:15:00'
            ),
            $emission,
            45
        );

        $this->prepareBuild(
            false,
            $this->emptyWeek()
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$draft]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        /*
         * Mardi 0
         * Mercredi 1
         * Jeudi 2
         */
        self::assertCount(
            1,
            $result['manualDraftsByDay'][2]
        );

        $manual =
            $result['manualDraftsByDay'][2][0];

        self::assertSame(
            30,
            $manual['id']
        );

        self::assertSame(
            58,
            $manual['startIndex']
        );

        self::assertSame(
            45,
            $manual['duration']
        );

        self::assertSame(
            '2026-09-10 14:30:00',
            $manual['startsAt']
        );

        self::assertSame(
            '2026-09-10 15:15:00',
            $manual['endsAt']
        );

        self::assertSame(
            'Émission spéciale',
            $manual['title']
        );

        self::assertTrue(
            $manual['assigned']
        );

        self::assertTrue(
            $manual['isManualDraft']
        );

        self::assertSame(
            'manual_special',
            $manual['draftType']
        );

        self::assertSame(
            'manual_group',
            $manual['assignmentGroupKey']
        );
    }

    public function testDraftModeUsesFifteenMinutesForInvalidManualDuration(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $emission = $this->createEmission(
            20,
            'Émission spéciale'
        );

        $draft = $this->createManualDraft(
            30,
            new \DateTimeImmutable(
                '2026-09-08 00:00:00'
            ),
            new \DateTimeImmutable(
                '2026-09-08 00:17:00'
            ),
            $emission,
            0
        );

        $this->prepareBuild(
            false,
            $this->emptyWeek()
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$draft]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $manual =
            $result['manualDraftsByDay'][0][0];
        // Une fin enregistrée reste prioritaire sur les quinze minutes de repli.
        self::assertSame('2026-09-08 00:17:00', $manual['endsAt']);

        self::assertSame(
            15,
            $manual['duration']
        );

        self::assertSame(
            0,
            $manual['startIndex']
        );
    }

    public function testDraftModeIgnoresManualDraftOutsideWeek(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $draft = $this->createManualDraft(
            30,
            new \DateTimeImmutable(
                '2026-09-15 10:00:00'
            ),
            new \DateTimeImmutable(
                '2026-09-15 11:00:00'
            ),
            $this->createEmission(
                20,
                'Hors semaine'
            ),
            60
        );

        $this->prepareBuild(
            false,
            $this->emptyWeek()
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$draft]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertSame(
            $this->emptyWeek(),
            $result['manualDraftsByDay']
        );
    }

    public function testDraftModeSortsManualDraftsByStartTime(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $emission = $this->createEmission(
            20,
            'Manuelle'
        );

        $later = $this->createManualDraft(
            31,
            new \DateTimeImmutable(
                '2026-09-10 18:00:00'
            ),
            new \DateTimeImmutable(
                '2026-09-10 19:00:00'
            ),
            $emission,
            60
        );

        $earlier = $this->createManualDraft(
            30,
            new \DateTimeImmutable(
                '2026-09-10 09:00:00'
            ),
            new \DateTimeImmutable(
                '2026-09-10 10:00:00'
            ),
            $emission,
            60
        );

        $this->prepareBuild(
            false,
            $this->emptyWeek()
        );

        /*
         * Ordre volontairement inverse.
         */
        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([
                $later,
                $earlier,
            ]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertCount(
            2,
            $result['manualDraftsByDay'][2]
        );

        self::assertSame(
            30,
            $result['manualDraftsByDay'][2][0]['id']
        );

        self::assertSame(
            31,
            $result['manualDraftsByDay'][2][1]['id']
        );
    }

    public function testDraftModeDoesNotAssignCancelledSegment(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = [[[
            'slotId' => 10,
            'startsAt' => '2026-09-09 10:00:00',
            'originalStartsAt' => '2026-09-09 10:00:00',
            'title' => 'Créneau',
            'isCancelled' => true,
        ]]];

        $slot = $this->createSlot(10);

        $draft = $this->createRegularDraft(
            30,
            $slot,
            new \DateTimeImmutable(
                '2026-09-09 10:00:00'
            ),
            $this->createEmission(
                20,
                'Émission'
            )
        );

        $this->prepareBuild(
            false,
            $segments
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$draft]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $segment = $result['daySegments'][0][0];

        self::assertFalse(
            $segment['assigned']
        );

        self::assertNull(
            $segment['draftId']
        );

        self::assertNull(
            $segment['emissionId']
        );
    }

    public function testManualDraftHidesOverlappingCancelledGhost(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = [
            [],
            [],
            [
                [
                    'slotId' => 10,
                    'startsAt' => '2026-09-10 14:00:00',
                    'originalStartsAt' => '2026-09-10 14:00:00',
                    'endsAt' => '2026-09-10 15:00:00',
                    'title' => 'Fantôme',
                    'isCancelled' => true,
                ],
            ],
            [],
            [],
            [],
            [],
        ];

        $manualDraft = $this->createManualDraft(
            30,
            new \DateTimeImmutable(
                '2026-09-10 14:30:00'
            ),
            null,
            $this->createEmission(
                20,
                'Remplacement'
            ),
            60
        );

        $this->prepareBuild(
            false,
            $segments
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$manualDraft]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertSame(
            [],
            $result['daySegments'][2]
        );

        self::assertCount(
            1,
            $result['manualDraftsByDay'][2]
        );
        self::assertSame('2026-09-10 15:30:00', $result['manualDraftsByDay'][2][0]['endsAt']);
        self::assertNull($manualDraft->getEndsAt());
    }

    public function testGhostRemainsWhenManualDraftOnlyTouchesBoundary(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = [
            [],
            [],
            [
                [
                    'slotId' => 10,
                    'startsAt' => '2026-09-10 14:00:00',
                    'originalStartsAt' => '2026-09-10 14:00:00',
                    'endsAt' => '2026-09-10 15:00:00',
                    'title' => 'Fantôme',
                    'isCancelled' => true,
                ],
            ],
            [],
            [],
            [],
            [],
        ];

        /*
         * Commence exactement lorsque le fantôme finit.
         * Il n'y a donc pas chevauchement.
         */
        $manualDraft = $this->createManualDraft(
            30,
            new \DateTimeImmutable(
                '2026-09-10 15:00:00'
            ),
            new \DateTimeImmutable(
                '2026-09-10 16:00:00'
            ),
            $this->createEmission(
                20,
                'Après'
            ),
            60
        );

        $this->prepareBuild(
            false,
            $segments
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$manualDraft]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertCount(
            1,
            $result['daySegments'][2]
        );
    }

    public function testNormalSegmentRemainsEvenWhenManualDraftOverlaps(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = [
            [],
            [],
            [
                [
                    'slotId' => 10,
                    'segmentKey' => '10_20260910140000',
                    'ruleId' => 1,
                    'duration' => 60,
                    'startsAt' => '2026-09-10 14:00:00',
                    'originalStartsAt' => '2026-09-10 14:00:00',
                    'endsAt' => '2026-09-10 15:00:00',
                    'title' => 'Créneau normal',
                    'isCancelled' => false,
                    'isRescheduledOrigin' => false,
                ],
            ],
            [],
            [],
            [],
            [],
        ];

        $manualDraft = $this->createManualDraft(
            30,
            new \DateTimeImmutable(
                '2026-09-10 14:30:00'
            ),
            null,
            $this->createEmission(20, 'Manuelle'),
            37
        );
        $manualDraft->expects(self::never())->method('setEndsAt');
        $manualDraft->expects(self::never())->method('setSchedule');

        $this->prepareBuild(
            false,
            $segments
        );

        $this->draftRepository
            ->method('findByWeek')
            ->willReturn([$manualDraft]);

        $this->prepareSpecialCategories([]);

        $result = $this->builderWithDetector(new GridConflictDetector())->build(
            $weekStart,
            $weekEnd
        );

        self::assertCount(
            1,
            $result['daySegments'][2]
        );

        self::assertSame(
            'Créneau normal',
            $result['daySegments'][2][0]['displayTitle']
        );
        $manual = $result['manualDraftsByDay'][2][0];
        self::assertSame([37, '2026-09-10 15:07:00'], [$manual['duration'], $manual['endsAt']]);
        self::assertNull($manualDraft->getEndsAt());
        $this->assertMixedConflict($result['daySegments'][2][0], $manual);
    }

    public static function mixedOccupations(): array
    {
        return [
            'M1 prolongation après placement manuel' => [80, 90, '11:30:00', 30],
            'M2 borne commune' => [60, 60, '11:00:00', 0],
        ];
    }

    /** @dataProvider mixedOccupations */
    public function testManualAndRegularConflictsFollowStoredOccupation(
        int $minutes, int $occupation, string $endTime, int $overlap
    ): void {
        $week = new \DateTimeImmutable('2026-09-08', new \DateTimeZone('Europe/Paris'));
        $start = $week->modify('+1 day')->setTime(10, 0);
        $boundary = $start->modify('+60 minutes');
        $slot = $this->createSlot(10);
        $slot->method('getDurationMinutes')->willReturn(60);
        $slot->expects(self::never())->method('setDurationMinutes');
        $segments = $this->emptyWeek();
        $segments[1][] = [
            'slotId' => 10, 'ruleId' => 1, 'segmentKey' => '10_20260909100000',
            'startIndex' => 40, 'duration' => 60, 'broadcastRank' => 1,
            'startsAt' => '2026-09-09 10:00:00', 'originalStartsAt' => '2026-09-09 10:00:00',
            'endsAt' => $boundary->format('Y-m-d H:i:s'),
        ];

        // La ponctuelle commence à la fin de la réservation encore libre.
        $manual = new class extends DiffusionDraft {
            public function getId(): ?int
            {
                return 30;
            }
        };
        $manual->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)->setNombreDiffusion(1)
            ->setEmission($this->createEmission(21, 'Manuelle'))->setSchedule($boundary, 60);
        $emission = $this->createEmission(20, 'Régulière');
        $emission->method('getDuree')->willReturn($minutes);
        $emission->expects(self::never())->method('setDuree');
        $regular = (new DiffusionDraft())->setSlot($slot)->setEmission($emission)
            ->setDraftType(DiffusionDraft::TYPE_REGULAR)->setNombreDiffusion(1)
            ->setSchedule($start, $occupation);
        $before = [clone $regular, clone $manual];
        $this->prepareBuild(false, $segments);
        $this->draftRepository->method('findByWeek')->willReturn([$regular, $manual]);
        $this->prepareSpecialCategories([]);

        $builder = $this->builderWithDetector(new GridConflictDetector());
        $result = $builder->build($week, $week->modify('+7 days'));
        self::assertSame($overlap > 0, $result['hasOccupationConflicts']);
        self::assertSame($result['hasOccupationConflicts'], $builder->hasDraftConflicts($week));

        self::assertSame('draft', $result['gridMode']);
        self::assertCount(1, array_merge(...$result['daySegments']));
        self::assertCount(1, array_merge(...$result['manualDraftsByDay']));
        $a = $result['daySegments'][1][0];
        $b = $result['manualDraftsByDay'][1][0];
        self::assertEquals($before, [$regular, $manual]);
        self::assertSame([60, $minutes, $occupation], [
            $slot->getDurationMinutes(), $emission->getDuree(), $regular->getDurationMinutes(),
        ]);
        self::assertSame([10, '10_20260909100000', 20, true], [$a['slotId'], $a['segmentKey'], $a['emissionId'], $a['assigned']]);
        self::assertSame([30, 'manual_special', 21, true], [$b['id'], $b['draftType'], $b['emissionId'], $b['isManualDraft']]);
        self::assertSame(['2026-09-09 10:00:00', '2026-09-09 ' . $endTime, $occupation], [$a['startsAt'], $a['endsAt'], $a['duration']]);
        self::assertSame(['2026-09-09 11:00:00', '2026-09-09 12:00:00', 60], [$b['startsAt'], $b['endsAt'], $b['duration']]);
        self::assertSame($overlap * 60, $regular->getEndsAt()->getTimestamp() - $manual->getHoraireDiffusion()->getTimestamp());

        if (0 === $overlap) {
            foreach ([$a, $b] as $item) {
                self::assertFalse($item['hasConflict'] ?? false);
                self::assertSame(0, $item['conflictCount'] ?? 0);
                self::assertSame([], $item['conflictWith'] ?? []);
                self::assertNull($item['conflictType'] ?? null);
                self::assertNull($item['conflictSeverity'] ?? null);
            }
            return;
        }

        $this->assertMixedConflict($a, $b);
    }

    private function assertMixedConflict(array $regular, array $manual): void
    {
        $state = static fn (array $item): array => [
            'signalé' => array_key_exists('hasConflict', $item) ? $item['hasConflict'] : 'absent',
            'compteur' => $item['conflictCount'] ?? 'absent',
            'références' => isset($item['conflictWith']) ? count($item['conflictWith']) : 'absentes',
        ];
        $expected = ['signalé' => true, 'compteur' => 1, 'références' => 1];
        self::assertSame(
            ['régulière' => $expected, 'manuelle' => $expected],
            ['régulière' => $state($regular), 'manuelle' => $state($manual)]
        );
        $published = isset($manual['diffusionId']);
        foreach ([[$regular, $manual, 'manual'], [$manual, $regular, 'regular']] as [$item, $other, $kind]) {
            self::assertSame('regular_manual_overlap', $item['conflictType']);
            self::assertSame('partial', $item['conflictSeverity']);
            $ref = $item['conflictWith'][0];
            self::assertSame($kind, $ref['kind']);
            self::assertSame($published ? 'diffusion' : 'draft', $ref['sourceType']);
            self::assertSame($item['conflictType'], $ref['conflictType']);
            self::assertSame($item['conflictSeverity'], $ref['conflictSeverity']);
            self::assertSame([$other['startsAt'], $other['endsAt']], [$ref['startsAt'], $ref['endsAt']]);
        }
        self::assertSame($regular['segmentKey'], $manual['conflictWith'][0]['segmentKey']);
        $regularRef = $manual['conflictWith'][0];
        self::assertSame(10, $regularRef['slotId']);
        self::assertSame(1, $regularRef['ruleId']);
        self::assertSame($regular['originalStartsAt'], $regularRef['originalStartsAt']);
        if ($published) {
            self::assertSame(41, $regularRef['diffusionId']);
            self::assertNull($regularRef['draftId']);
        }

        $ref = $regular['conflictWith'][0];
        self::assertSame($manual['id'], $ref[$published ? 'diffusionId' : 'draftId']);
        self::assertNull($ref[$published ? 'draftId' : 'diffusionId']);
        self::assertSame($manual['draftType'], $ref['draftType']);
        foreach (['slotId', 'ruleId', 'segmentKey'] as $field) {
            self::assertNull($ref[$field] ?? null);
        }
    }

    public static function simultaneousPublications(): array
    {
        // Slot => diffusion (null si libre), diffusion manuelle => minutes, ordre inverse.
        return [
            'P1 libre et manuelle' => [[10 => null], [42 => 30], false],
            'P2 régulière puis manuelle' => [[10 => 41], [42 => 90], false],
            'P2 manuelle puis régulière' => [[10 => 41], [42 => 90], true],
            'P3 régulières 41 puis 43' => [[10 => 41, 11 => 43], [], false],
            'P3 régulières 43 puis 41' => [[10 => 41, 11 => 43], [], true],
            'P4 deux manuelles' => [[], [42 => 30, 44 => 60], false],
        ];
    }

    /** @dataProvider simultaneousPublications */
    public function testPublishedIdentitiesAtSameStart(array $regular, array $manual, bool $reverse): void
    {
        $week = new \DateTimeImmutable('2026-09-08', new \DateTimeZone('Europe/Paris'));
        $start = $week->modify('+1 day')->setTime(10, 0);
        $segments = $this->emptyWeek();
        $origins = [10 => $start->setTime(9, 0), 11 => $start->setTime(8, 0)];
        $slots = [];
        $durations = [];
        foreach ($regular as $slotId => $id) {
            $segments[1][] = [
                'slotId' => $slotId, 'ruleId' => $slotId - 9,
                'segmentKey' => $slotId . '_projected_20260909100000',
                'originalStartsAt' => $origins[$slotId]->format('Y-m-d H:i:s'),
                'startsAt' => '2026-09-09 10:00:00', 'endsAt' => '2026-09-09 11:00:00',
                'duration' => 60, 'startIndex' => 40, 'broadcastRank' => 1,
                'isProjectedOverride' => true, 'isBlocking' => true,
            ];
            if (null !== $id) {
                $slots[$id] = $this->createSlot($slotId);
                $slots[$id]->method('getDurationMinutes')->willReturn(60);
                $durations[$id] = 41 === $id ? 90 : 45;
            }
        }

        $diffusions = $drafts = [];
        foreach ($durations + $manual as $id => $minutes) {
            $category = $this->createMock(Categories::class);
            $category->method('getTitre')->willReturn("Catégorie $id");
            $emission = $this->createEmission($id + 100, "Émission $id", $category);
            $emission->method('getDuree')->willReturn($minutes);
            $end = $start->modify("+$minutes minutes");
            $diffusion = $this->createDiffusion($id, $start, $emission, $minutes, 1, "g$id", $end);
            $slot = $slots[$id] ?? null;
            $draft = new class($id + 200) extends DiffusionDraft {
                public function __construct(private int $draftId)
                {
                    parent::__construct();
                }

                public function getId(): ?int
                {
                    return $this->draftId;
                }
            };
            $draft->setSlot($slot)->setEmission($emission)->setNombreDiffusion(1)
                ->setDraftType($slot ? DiffusionDraft::TYPE_REGULAR : DiffusionDraft::TYPE_MANUAL_SPECIAL)
                ->setSchedule($slot ? $origins[$slot->getId()] : $start, $minutes)
                ->setAssignmentGroupKey("g$id")->markAsPublished($diffusion, $week);
            $drafts[] = $draft;
            $diffusions[] = $diffusion;
        }

        $this->prepareBuild(true, $segments);
        $this->prepareSpecialCategories([]);
        $this->diffusionRepository->method('findPublishedByWeek')
            ->willReturn($reverse ? array_reverse($diffusions) : $diffusions);
        $this->draftRepository->method('findByPublishedDiffusionIds')->willReturn($drafts);
        $grid = $this->builderWithDetector(new GridConflictDetector())->build($week, $week->modify('+7 days'));

        self::assertSame('diffusion', $grid['gridMode']);
        $rows = $grid['daySegments'][1];
        $items = $grid['manualDraftsByDay'][1];
        self::assertCount(count($regular), $rows);
        $bySlot = array_column($rows, null, 'slotId');
        $actual = array_column($rows, 'diffusionId', 'slotId');
        ksort($actual);
        $ids = array_column($items, 'diffusionId');
        sort($ids);
        self::assertSame([$regular, array_keys($manual)], [$actual, $ids]);

        $published = [];
        foreach ($regular as $slotId => $id) {
            $row = $bySlot[$slotId];
            self::assertSame([$slotId - 9, $slotId . '_projected_20260909100000', $origins[$slotId]->format('Y-m-d H:i:s')],
                [$row['ruleId'], $row['segmentKey'], $row['originalStartsAt']]);
            if (null === $id) {
                self::assertSame([false, null, 60, '2026-09-09 10:00:00', '2026-09-09 11:00:00'],
                    [$row['assigned'], $row['emissionId'], $row['duration'], $row['startsAt'], $row['endsAt']]);
            } else {
                $published[$id] = $row;
            }
        }
        foreach ($items as $item) {
            $id = $item['diffusionId'];
            self::assertSame([$id, 'validated_diffusion', null, null],
                [$item['id'], $item['draftType'], $item['slotId'] ?? null, $item['ruleId'] ?? null]);
            $published[$id] = $item;
        }
        foreach ($published as $id => $item) {
            $minutes = $durations[$id] ?? $manual[$id];
            self::assertSame([true, true, true, 'diffusion', null], [
                $item['assigned'], $item['isReadonly'], $item['isValidatedDiffusion'], $item['sourceType'], $item['draftId'],
            ]);
            self::assertSame([$id + 100, "Émission $id", "Catégorie $id", "g$id", 1], [
                $item['emissionId'], $item[isset($manual[$id]) ? 'title' : 'emissionTitle'],
                $item['categoryTitle'], $item['assignmentGroupKey'], $item['broadcastRank'],
            ]);
            self::assertSame(['2026-09-09 10:00:00', $start->modify("+$minutes minutes")->format('Y-m-d H:i:s'), $minutes],
                [$item['startsAt'], $item['endsAt'], $item['duration']]);
        }

        if ([] !== $regular) {
            $type = [] === $manual ? 'rule_overlap' : 'regular_manual_overlap';
            $severity = [42 => 90] === $manual ? 'total' : 'contained';
            $this->assertPublishedPair($bySlot[10], $bySlot[11] ?? $items[0], $type, $severity);
        }
    }

    private function assertPublishedPair(array $a, array $b, string $type, string $severity): void
    {
        foreach ([[$a, $b], [$b, $a]] as [$item, $other]) {
            self::assertSame([true, 1, $type, $severity], [
                $item['hasConflict'], $item['conflictCount'], $item['conflictType'], $item['conflictSeverity'],
            ]);
            self::assertCount(1, $item['conflictWith']);
            $ref = $item['conflictWith'][0];
            $kind = isset($other['slotId']) ? 'regular' : 'manual';
            self::assertSame([$kind, 'diffusion', $other['diffusionId'], null, $type, $severity], [
                $ref['kind'], $ref['sourceType'], $ref['diffusionId'], $ref['draftId'], $ref['conflictType'], $ref['conflictSeverity'],
            ]);
            self::assertSame([$other['startsAt'], $other['endsAt']], [$ref['startsAt'], $ref['endsAt']]);
            foreach (['slotId', 'ruleId', 'segmentKey', 'originalStartsAt', 'draftType'] as $field) {
                self::assertSame($other[$field] ?? null, $ref[$field] ?? null);
            }
        }
    }

    public function testDiffusionModeMarksEmptyRegularAixSegmentAsAix(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = [[[
            'slotId' => 10,
            'startsAt' => '2026-09-09 10:00:00',
            'originalStartsAt' => '2026-09-09 10:00:00',
            'title' => 'Créneau Aix',
            'categoryTitle' => 'Infos d\'Aix',
            'categorySlug' => 'IFA',
            'categoryEditorId' => 2,
        ]]];

        $this->prepareBuild(
            true,
            $segments
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $segment = $result['daySegments'][0][0];

        self::assertFalse(
            $segment['assigned']
        );

        self::assertTrue(
            $segment['isAix']
        );

        self::assertSame(
            2,
            $segment['categoryEditorId']
        );

        self::assertSame(
            'empty',
            $segment['sourceType']
        );
    }

    public function testDiffusionModeHydratesRegularValidatedSegment(): void
    {
        $zone = new \DateTimeZone('Europe/Paris');
        $weekStart = new \DateTimeImmutable('2026-09-08', $zone);
        $weekEnd = $weekStart->modify('+7 days');

        $segments = $this->emptyWeek();
        $segments[1][] = [
            'segmentKey' => '10_20260909100000',
            'ruleId' => 1,
            'slotId' => 10,
            'startIndex' => 40,
            'duration' => 60,
            'endsAt' => '2026-09-09 11:00:00',
            'startsAt' => '2026-09-09 10:00:00',
            'originalStartsAt' => '2026-09-09 10:00:00',
            'title' => 'Créneau',
            'categoryTitle' => 'Catégorie',
            'categorySlug' => 'CAT',
        ];

        $segments[1][] = $this->freeNeighbour(new \DateTimeImmutable('2026-09-09 10:45:00', $zone));
        $emission = $this->createEmission(
            20,
            'Émission validée'
        );
        $emission->method('getDuree')->willReturn(42);
        $emission->expects(self::never())->method('setDuree');

        $diffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable('2026-09-09 10:00:00', $zone),
            $emission,
            45,
            2,
            'group_1',
            new \DateTimeImmutable('2026-09-09 10:45:00', $zone)
        );

        $this->prepareBuild(
            true,
            $segments
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->builderWithDetector(new GridConflictDetector())->build(
            $weekStart,
            $weekEnd
        );

        $segment = $result['daySegments'][1][0];

        self::assertTrue(
            $segment['assigned']
        );

        self::assertSame(
            40,
            $segment['diffusionId']
        );

        self::assertNull(
            $segment['draftId']
        );

        self::assertSame(
            20,
            $segment['emissionId']
        );

        self::assertSame(
            'Émission validée',
            $segment['emissionTitle']
        );

        self::assertSame(
            2,
            $segment['broadcastRank']
        );

        self::assertSame(
            2,
            $segment['nombreDiffusion']
        );

        self::assertSame(
            'group_1',
            $segment['assignmentGroupKey']
        );

        self::assertTrue(
            $segment['isValidatedDiffusion']
        );

        self::assertTrue(
            $segment['isReadonly']
        );

        self::assertSame(
            'diffusion',
            $segment['sourceType']
        );
        self::assertSame(42, $emission->getDuree());
        self::assertSame(
            ['2026-09-09 10:00:00', 40, 45, '2026-09-09 10:45:00'],
            [$segment['startsAt'], $segment['startIndex'], $segment['duration'], $segment['endsAt']]
        );
        self::assertSame('diffusion', $result['gridMode']);
        $this->assertRegularPair($segment, $result['daySegments'][1][1], $segments[1][1], null);
    }

    public function testDiffusionModeAssociatesCoveredRescheduledGhostWithEffectiveSegment(): void
    {
        $weekStart = new \DateTimeImmutable('2026-10-06 00:00:00');
        $weekEnd = new \DateTimeImmutable('2026-10-13 00:00:00');

        /*
     * Mercredi 07/10 à 17h :
     *
     * - slot 100 = ancien emplacement de "Sortir ce mois-ci",
     *   déplacé au 30/09 à 17h ;
     *
     * - slot 57 = créneau réellement occupé par
     *   "Le nucléaire et son monde".
     */
        $segments = [
            [],
            [
                [
                    'segmentKey' => '100_20261007170000',
                    'slotId' => 100,
                    'startsAt' => '2026-10-07 17:00:00',
                    'endsAt' => '2026-10-07 18:00:00',
                    'originalStartsAt' => '2026-10-07 17:00:00',
                    'rescheduledStartsAt' => '2026-09-30 17:00:00',
                    'rescheduledEndsAt' => '2026-09-30 18:00:00',
                    'duration' => 60,
                    'startIndex' => 68,
                    'title' => 'Sortir ce mois-ci',
                    'categoryTitle' => 'Sortir ce mois-ci',
                    'categorySlug' => 'SOR',
                    'isRescheduledOrigin' => true,
                    'isCancelled' => false,
                    'isBlocking' => false,
                    'canRestore' => true,
                ],
                [
                    'segmentKey' => '57_20261007170000',
                    'slotId' => 57,
                    'startsAt' => '2026-10-07 17:00:00',
                    'endsAt' => '2026-10-07 18:00:00',
                    'originalStartsAt' => '2026-10-07 17:00:00',
                    'duration' => 60,
                    'startIndex' => 68,
                    'title' => 'Le nucléaire et son monde',
                    'categoryTitle' => 'Nucléaire',
                    'categorySlug' => 'NUC',
                    'isRescheduledOrigin' => false,
                    'isCancelled' => false,
                    'isBlocking' => true,
                ],
            ],
            [],
            [],
            [],
            [],
            [],
        ];

        $category = $this->createMock(Categories::class);

        $category
            ->method('getTitre')
            ->willReturn('Nucléaire');

        $category
            ->method('getSlug')
            ->willReturn('NUC');

        $emission = $this->createEmission(
            9811,
            'Le nucléaire et son monde',
            $category
        );

        $diffusion = $this->createDiffusion(
            1867219,
            new \DateTimeImmutable('2026-10-07 17:00:00'),
            $emission,
            60,
            1,
            'rule_25_origin_20261002_1230',
            new \DateTimeImmutable('2026-10-07 18:00:00')
        );

        $this->prepareBuild(
            true,
            $segments
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        /*
     * Le contenu principal du créneau doit être l'émission
     * réellement diffusée.
     *
     * Le ghost ne doit plus rester un second segment concurrent
     * au même emplacement.
     */
        self::assertCount(
            1,
            $result['daySegments'][1]
        );

        $segment = $result['daySegments'][1][0];

        self::assertTrue(
            $segment['assigned']
        );

        self::assertSame(
            1867219,
            $segment['diffusionId']
        );

        self::assertSame(
            9811,
            $segment['emissionId']
        );

        self::assertSame(
            'Le nucléaire et son monde',
            $segment['emissionTitle']
        );

        self::assertSame(
            1,
            $segment['broadcastRank']
        );

        /*
     * Mais l'information administrative concernant
     * l'occurrence déplacée doit être conservée sur
     * le segment effectif.
     */
        self::assertTrue(
            $segment['hasCoveredGhost']
        );

        self::assertSame(
            'Sortir ce mois-ci',
            $segment['coveredGhost']['title']
        );

        self::assertSame(
            100,
            $segment['coveredGhost']['slotId']
        );

        self::assertTrue(
            $segment['coveredGhost']['isRescheduledOrigin']
        );

        self::assertSame(
            '2026-10-07 17:00:00',
            $segment['coveredGhost']['originalStartsAt']
        );

        self::assertSame(
            '2026-09-30 17:00:00',
            $segment['coveredGhost']['rescheduledStartsAt']
        );

        self::assertSame(
            '2026-09-30 18:00:00',
            $segment['coveredGhost']['rescheduledEndsAt']
        );

        self::assertTrue(
            $segment['coveredGhost']['canRestore']
        );

        self::assertFalse(
            $segment['coveredGhost']['isBlocking']
        );
    }

    public function testDiffusionModeDoesNotHydrateCancelledSegment(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = [[[
            'slotId' => 10,
            'startsAt' => '2026-09-09 10:00:00',
            'originalStartsAt' => '2026-09-09 10:00:00',
            'title' => 'Créneau',
            'isCancelled' => true,
        ]]];

        $diffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable(
                '2026-09-09 10:00:00'
            ),
            $this->createEmission(
                20,
                'Émission validée'
            ),
            60,
            1,
            'group_1'
        );

        $this->prepareBuild(
            true,
            $segments
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $segment = $result['daySegments'][0][0];

        self::assertFalse(
            $segment['assigned']
        );

        self::assertFalse(
            $segment['isValidatedDiffusion']
        );

        self::assertFalse(
            $segment['isReadonly']
        );

        self::assertSame(
            'empty',
            $segment['sourceType']
        );

        /*
     * La diffusion publiée n'a pas été consommée par
     * le segment annulé : elle ressort donc comme
     * diffusion manuelle validée.
     */
        self::assertCount(
            1,
            $result['manualDraftsByDay'][1]
        );
    }

    public function testDiffusionModeAddsUnmatchedDiffusionAsReadonlyManualItem(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $diffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable(
                '2026-09-11 18:00:00'
            ),
            $this->createEmission(
                20,
                'Ponctuelle validée'
            ),
            60,
            1,
            'group_manual',
            new \DateTimeImmutable(
                '2026-09-11 19:00:00'
            )
        );

        $segments = $this->emptyWeek();
        $segments[3][] = [
            'slotId' => 10, 'segmentKey' => '10_20260911170000', 'ruleId' => 1,
            'startIndex' => 68, 'duration' => 60, 'broadcastRank' => 1,
            'startsAt' => '2026-09-11 17:00:00', 'originalStartsAt' => '2026-09-11 17:00:00',
            'endsAt' => '2026-09-11 18:00:00',
        ];
        $emission = $this->createEmission(21, 'Régulière publiée');
        $emission->method('getDuree')->willReturn(80);
        $published = $this->createDiffusion(
            41, new \DateTimeImmutable('2026-09-11 17:00:00'), $emission, 90, 1, 'group_regular',
            new \DateTimeImmutable('2026-09-11 18:30:00')
        );
        $this->prepareBuild(true, $segments);

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$published, $diffusion]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->builderWithDetector(new GridConflictDetector())->build(
            $weekStart,
            $weekEnd
        );

        /*
     * Vendredi = index 3.
     */
        self::assertCount(
            1,
            $result['manualDraftsByDay'][3]
        );

        $manual =
            $result['manualDraftsByDay'][3][0];

        self::assertSame(
            40,
            $manual['id']
        );

        self::assertSame(
            40,
            $manual['diffusionId']
        );

        self::assertNull(
            $manual['draftId']
        );

        self::assertSame(
            72,
            $manual['startIndex']
        );

        self::assertSame(
            60,
            $manual['duration']
        );

        self::assertSame(
            'validated_diffusion',
            $manual['draftType']
        );

        self::assertFalse(
            $manual['isManualDraft']
        );

        self::assertTrue(
            $manual['isValidatedDiffusion']
        );

        self::assertTrue(
            $manual['isReadonly']
        );

        self::assertSame(
            'diffusion',
            $manual['sourceType']
        );

        self::assertSame(
            'group_manual',
            $manual['assignmentGroupKey']
        );
        self::assertTrue($result['hasValidatedWeek']);
        self::assertSame('diffusion', $result['gridMode']);
        self::assertCount(1, $result['daySegments'][3]);
        $regular = $result['daySegments'][3][0];
        self::assertSame([41, null, true, true], [
            $regular['diffusionId'], $regular['draftId'], $regular['isReadonly'], $regular['isValidatedDiffusion'],
        ]);
        self::assertSame(['2026-09-11 17:00:00', '2026-09-11 18:30:00'], [$regular['startsAt'], $regular['endsAt']]);
        self::assertSame(['2026-09-11 18:00:00', '2026-09-11 19:00:00'], [$manual['startsAt'], $manual['endsAt']]);
        $this->assertMixedConflict($regular, $manual);
    }

    public function testDiffusionModeMarksUnmatchedAixDiffusionAsAix(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $editor = $this->createMock(\App\Entity\Editeur::class);

        $editor
            ->method('getId')
            ->willReturn(2);

        $category = $this->createMock(Categories::class);

        $category
            ->method('getTitre')
            ->willReturn('Peuple d’Orion (le) - Aix');

        $category
            ->method('getSlug')
            ->willReturn('PPO');

        $category
            ->method('getEditeur')
            ->willReturn($editor);

        $emission = $this->createEmission(
            20,
            'Le peuple d\'Orion',
            $category
        );

        $diffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable('2026-09-11 18:00:00'),
            $emission,
            60,
            1,
            null
        );

        $this->prepareBuild(
            true,
            $this->emptyWeek()
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $manual = $result['manualDraftsByDay'][3][0];

        self::assertSame(
            40,
            $manual['diffusionId']
        );

        self::assertSame(
            'Le peuple d\'Orion',
            $manual['title']
        );

        self::assertTrue(
            $manual['isAix']
        );
    }

    public function testDiffusionModeUsesFifteenMinutesForInvalidDuration(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $start = new \DateTime('2026-09-08 23:45:00');
        $before = clone $start;
        $diffusion = $this->createDiffusion(
            40,
            $start,
            $this->createEmission(
                20,
                'Ponctuelle'
            ),
            0,
            1,
            null
        );
        $diffusion->expects(self::never())->method('setEndsAt');
        $diffusion->expects(self::never())->method('setSchedule');
        $diffusion->expects(self::never())->method('setHoraireDiffusion');

        $this->prepareBuild(
            true,
            $this->emptyWeek()
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $manual =
            $result['manualDraftsByDay'][0][0];
        self::assertSame('2026-09-09 00:00:00', $manual['endsAt']);
        self::assertEquals($before, $start);
        self::assertNull($diffusion->getEndsAt());

        self::assertSame(
            15,
            $manual['duration']
        );

        self::assertSame(
            95,
            $manual['startIndex']
        );
    }

    public function testDiffusionModeSortsManualDiffusionsByStartTime(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $emission = $this->createEmission(
            20,
            'Ponctuelle'
        );

        $later = $this->createDiffusion(
            41,
            new \DateTimeImmutable(
                '2026-09-11 18:00:00'
            ),
            $emission,
            60
        );

        $earlier = $this->createDiffusion(
            40,
            new \DateTimeImmutable(
                '2026-09-11 09:00:00'
            ),
            $emission,
            60
        );

        $this->prepareBuild(
            true,
            $this->emptyWeek()
        );

        /*
     * Ordre volontairement inverse afin de vérifier
     * le tri effectué par GridViewBuilder.
     */
        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([
                $later,
                $earlier,
            ]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertCount(
            2,
            $result['manualDraftsByDay'][3]
        );

        self::assertSame(
            40,
            $result['manualDraftsByDay'][3][0]['diffusionId']
        );

        self::assertSame(
            41,
            $result['manualDraftsByDay'][3][1]['diffusionId']
        );
    }

    public function testDiffusionOutsideWeekIsIgnoredAsManualItem(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $diffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable(
                '2026-09-15 10:00:00'
            ),
            $this->createEmission(
                20,
                'Hors semaine'
            ),
            60
        );

        $this->prepareBuild(
            true,
            $this->emptyWeek()
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertSame(
            $this->emptyWeek(),
            $result['manualDraftsByDay']
        );
    }

    public function testDiffusionModeDoesNotHydrateUnpublishedDiffusion(): void
    {
        $weekStart = new \DateTimeImmutable('2026-09-08');
        $weekEnd = new \DateTimeImmutable('2026-09-15');

        $segments = [[[
            'slotId' => 10,
            'startsAt' => '2026-09-09 10:00:00',
            'originalStartsAt' => '2026-09-09 10:00:00',
            'title' => 'Créneau',
            'categoryTitle' => 'Catégorie',
            'categorySlug' => 'CAT',
        ]]];

        $publishedEmission = $this->createEmission(
            20,
            'Émission publiée'
        );

        $unpublishedEmission = $this->createEmission(
            21,
            'Ancienne émission dévalidée'
        );

        /*
     * Cette diffusion publiée suffit à placer la semaine
     * en mode "diffusion".
     *
     * Elle est volontairement placée à un autre horaire.
     */
        $publishedDiffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable('2026-09-10 12:00:00'),
            $publishedEmission,
            60,
            1,
            'published_group'
        );

        $publishedDiffusion
            ->method('getPublicationStatus')
            ->willReturn(Diffusion::STATUS_PUBLISHED);

        /*
     * Cette ancienne diffusion appartient à une version
     * dévalidée de la grille.
     *
     * Elle doit rester en base afin de pouvoir être réutilisée
     * lors d'une future revalidation, mais elle ne doit plus
     * hydrater la grille actuellement validée.
     */
        $unpublishedDiffusion = $this->createDiffusion(
            41,
            new \DateTimeImmutable('2026-09-09 10:00:00'),
            $unpublishedEmission,
            60,
            1,
            'unpublished_group'
        );

        $unpublishedDiffusion
            ->method('getPublicationStatus')
            ->willReturn(Diffusion::STATUS_UNPUBLISHED);

        $this->prepareBuild(
            true,
            $segments
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([
                $publishedDiffusion,
            ]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertTrue(
            $result['hasValidatedWeek']
        );

        self::assertSame(
            'diffusion',
            $result['gridMode']
        );

        $segment = $result['daySegments'][0][0];

        self::assertFalse(
            $segment['assigned']
        );

        self::assertNull(
            $segment['diffusionId']
        );

        self::assertNull(
            $segment['emissionId']
        );

        self::assertFalse(
            $segment['isValidatedDiffusion']
        );

        self::assertFalse(
            $segment['isReadonly']
        );

        self::assertSame(
            'empty',
            $segment['sourceType']
        );

        /*
     * Aucune diffusion unpublished ne doit non plus ressortir
     * dans les diffusions manuelles affichées.
     *
     * Seule la diffusion publiée située le 10/09 à 12h
     * peut apparaître dans cette collection.
     */
        $manualDiffusions = array_merge(
            ...$result['manualDraftsByDay']
        );

        self::assertCount(
            1,
            $manualDiffusions
        );

        self::assertSame(
            40,
            $manualDiffusions[0]['diffusionId']
        );
    }

    public function testDiffusionModeKeepsRescheduledGhostWhenEffectiveSegmentDoesNotOverlapIt(): void
    {
        $weekStart = new \DateTimeImmutable('2026-10-06 00:00:00');
        $weekEnd = new \DateTimeImmutable('2026-10-13 00:00:00');

        $segments = [
            [],
            [
                [
                    'segmentKey' => '100_20261007170000',
                    'slotId' => 100,
                    'startsAt' => '2026-10-07 17:00:00',
                    'endsAt' => '2026-10-07 18:00:00',
                    'originalStartsAt' => '2026-10-07 17:00:00',
                    'rescheduledStartsAt' => '2026-09-30 17:00:00',
                    'rescheduledEndsAt' => '2026-09-30 18:00:00',
                    'duration' => 60,
                    'startIndex' => 68,
                    'title' => 'Sortir ce mois-ci',
                    'categoryTitle' => 'Sortir ce mois-ci',
                    'categorySlug' => 'SOR',
                    'isRescheduledOrigin' => true,
                    'isCancelled' => false,
                    'isBlocking' => false,
                    'canRestore' => true,
                ],
                [
                    'segmentKey' => '57_20261007190000',
                    'slotId' => 57,
                    'startsAt' => '2026-10-07 19:00:00',
                    'endsAt' => '2026-10-07 20:00:00',
                    'originalStartsAt' => '2026-10-07 19:00:00',
                    'duration' => 60,
                    'startIndex' => 76,
                    'title' => 'Autre émission',
                    'categoryTitle' => 'Autre catégorie',
                    'categorySlug' => 'AUT',
                    'isRescheduledOrigin' => false,
                    'isCancelled' => false,
                    'isBlocking' => true,
                ],
            ],
            [],
            [],
            [],
            [],
            [],
        ];

        $category = $this->createMock(
            Categories::class
        );

        $category
            ->method('getTitre')
            ->willReturn('Autre catégorie');

        $category
            ->method('getSlug')
            ->willReturn('AUT');

        $emission = $this->createEmission(
            9811,
            'Autre émission',
            $category
        );

        $diffusion = $this->createDiffusion(
            1867219,
            new \DateTimeImmutable(
                '2026-10-07 19:00:00'
            ),
            $emission,
            60,
            1,
            'rule_25_origin_20261007_1900',
            new \DateTimeImmutable(
                '2026-10-07 20:00:00'
            )
        );

        $this->prepareBuild(
            true,
            $segments
        );

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        self::assertCount(
            2,
            $result['daySegments'][1]
        );

        $ghost = $result['daySegments'][1][0];
        $effectiveSegment = $result['daySegments'][1][1];

        self::assertTrue(
            $ghost['isRescheduledOrigin']
        );

        self::assertFalse(
            $ghost['assigned']
        );

        self::assertSame(
            'Sortir ce mois-ci',
            $ghost['title']
        );

        self::assertTrue(
            $effectiveSegment['assigned']
        );

        self::assertSame(
            1867219,
            $effectiveSegment['diffusionId']
        );

        self::assertSame(
            'Autre émission',
            $effectiveSegment['emissionTitle']
        );

        self::assertFalse(
            $effectiveSegment['hasCoveredGhost']
        );

        self::assertNull(
            $effectiveSegment['coveredGhost']
        );
    }


    public static function publishedGhostIntervals(): array
    {
        return [
            'fin au début du fantôme' => [42, 45, '16:45:00', '16:45:00', '17:45:00', false],
            'occupation prolongée sur le fantôme' => [80, 90, '17:30:00', '17:00:00', '18:00:00', true],
        ];
    }

    /** @dataProvider publishedGhostIntervals */
    public function testPublishedOccupationDeterminesRescheduledGhostCoverage(
        int $minutes,
        int $occupation,
        string $end,
        string $ghostStart,
        string $ghostEnd,
        bool $covered
    ): void {
        $zone = new \DateTimeZone('Europe/Paris');
        $weekStart = new \DateTimeImmutable('2026-10-06', $zone);
        $segments = $this->emptyWeek();
        // Une diffusion déplacée depuis la semaine précédente et une origine libérée.
        $segments[1][] = [
            'slotId' => 10,
            'segmentKey' => '10_projected_20261007160000',
            'originalStartsAt' => '2026-09-30 14:00:00',
            'startsAt' => '2026-10-07 16:00:00',
            'endsAt' => '2026-10-07 17:00:00',
            'duration' => 60,
            'startIndex' => 64,
            'isProjectedOverride' => true,
            'isBlocking' => true,
        ];
        $segments[1][] = [
            'slotId' => 11,
            'originalStartsAt' => '2026-10-07 ' . $ghostStart,
            'startsAt' => '2026-10-07 ' . $ghostStart,
            'endsAt' => '2026-10-07 ' . $ghostEnd,
            'rescheduledStartsAt' => '2026-10-14 ' . $ghostStart,
            'rescheduledEndsAt' => '2026-10-14 ' . $ghostEnd,
            'duration' => 60,
            'isRescheduledOrigin' => true,
            'isBlocking' => false,
        ];
        $emission = $this->createEmission(20, 'Émission déplacée');
        $emission->method('getDuree')->willReturn($minutes);
        $diffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable('2026-10-07 16:00:00', $zone),
            $emission,
            $occupation,
            1,
            'rule_1_origin_20260930_1400',
            new \DateTimeImmutable('2026-10-07 ' . $end, $zone)
        );
        $this->prepareBuild(true, $segments);
        $this->diffusionRepository->method('findPublishedByWeek')->willReturn([$diffusion]);
        $this->prepareSpecialCategories([]);

        $result = $this->service->build($weekStart, $weekStart->modify('+7 days'));
        $day = $result['daySegments'][1];
        self::assertSame(40, $day[0]['diffusionId']);
        self::assertSame($covered, $day[0]['hasCoveredGhost']);
        self::assertCount($covered ? 1 : 2, $day);
        $ghost = $covered ? $day[0]['coveredGhost'] : $day[1];
        self::assertSame(11, $ghost['slotId']);
        self::assertTrue($ghost['isRescheduledOrigin']);
        self::assertFalse($ghost['isBlocking']);
    }

    public function testDiffusionModeHydratesRescheduledSegmentAtEffectiveTime(): void
    {
        $zone = new \DateTimeZone('Europe/Paris');
        $weekStart = new \DateTimeImmutable('2026-10-06', $zone);
        $weekEnd = $weekStart->modify('+7 days');

        $segments = [
            [],
            [
                [
                    'slotId' => 10,
                    'segmentKey' => '10_20261007100000',
                    'startsAt' => '2026-10-07 10:00:00',
                    'originalStartsAt' => '2026-10-07 10:00:00',
                    'endsAt' => '2026-10-07 11:00:00',
                    'duration' => 60,
                    'isBlocking' => false,
                    'isRescheduledOrigin' => true,
                    'rescheduledStartsAt' => '2026-10-07 12:00:00',
                    'rescheduledEndsAt' => '2026-10-07 13:00:00',
                ],
                [
                    'slotId' => 10,
                    'segmentKey' => '10_projected_20261007120000',
                    'startsAt' => '2026-10-07 12:00:00',
                    'originalStartsAt' => '2026-10-07 10:00:00',
                    'endsAt' => '2026-10-07 13:00:00',
                    'startIndex' => 48,
                    'duration' => 60,
                    'title' => 'Créneau déplacé',
                    'isProjectedOverride' => true,
                    'isBlocking' => true,
                ],
            ],
            [],
            [],
            [],
            [],
            [],
        ];

        $emissionA = $this->createEmission(
            20,
            'Émission A déplacée'
        );
        $emissionA->method('getDuree')->willReturn(42);
        $emissionA->expects(self::never())->method('getDuree');

        $emissionB = $this->createEmission(
            21,
            'Émission B à l’origine'
        );

        $diffusionA = $this->createDiffusion(
            40,
            new \DateTimeImmutable('2026-10-07 12:00:00', $zone),
            $emissionA,
            45,
            1,
            'group_A',
            new \DateTimeImmutable('2026-10-07 12:45:00', $zone)
        );
        $diffusionA->expects(self::never())->method('setSchedule');

        $diffusionB = $this->createDiffusion(
            41,
            new \DateTimeImmutable('2026-10-07 10:00:00'),
            $emissionB,
            60,
            1,
            'group_B'
        );

        $this->prepareBuild(true, $segments);

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusionA, $diffusionB]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $origin = $result['daySegments'][1][0];
        self::assertFalse($origin['isBlocking']);
        self::assertFalse($origin['assigned']);
        $segment = $result['daySegments'][1][1];
        self::assertSame('10_projected_20261007120000', $segment['segmentKey']);
        self::assertSame('2026-10-07 10:00:00', $segment['originalStartsAt']);
        self::assertSame(1, $segment['broadcastRank']);
        self::assertTrue($segment['isValidatedDiffusion']);
        self::assertTrue($segment['isReadonly']);
        self::assertSame('diffusion', $segment['sourceType']);

        self::assertTrue($segment['assigned']);

        self::assertSame(40, $segment['diffusionId']);
        self::assertSame(20, $segment['emissionId']);
        self::assertSame(
            'Émission A déplacée',
            $segment['displayTitle']
        );

        self::assertSame(
            'group_A',
            $segment['assignmentGroupKey']
        );

        // A doit être rattachée au segment déplacé,
        // et ne doit pas apparaître une deuxième fois.
        $manualDiffusions = $result['manualDraftsByDay'][1];

        self::assertCount(1, $manualDiffusions);

        // B reste indépendante du segment déplacé.
        self::assertSame(41, $manualDiffusions[0]['diffusionId']);
        self::assertSame(21, $manualDiffusions[0]['emissionId']);
        self::assertSame(
            ['2026-10-07 12:00:00', 48, 45, '2026-10-07 12:45:00'],
            [$segment['startsAt'], $segment['startIndex'], $segment['duration'], $segment['endsAt']]
        );
    }


    public function testDiffusionModeHydratesRescheduledSegmentFromPreviousWeek(): void
    {
        // Semaine radio de destination : mardi 13 → lundi 19 octobre.
        $zone = new \DateTimeZone('Europe/Paris');
        $weekStart = new \DateTimeImmutable('2026-10-13', $zone);
        $weekEnd = $weekStart->modify('+7 days');

        $segments = [
            [],
            [
                [
                    'slotId' => 10,
                    'startsAt' => '2026-10-14 14:00:00',
                    'segmentKey' => '10_projected_20261014140000',
                    'startIndex' => 56,
                    'duration' => 60,
                    'originalStartsAt' => '2026-10-07 10:00:00',
                    'endsAt' => '2026-10-14 15:00:00',
                    'title' => 'Créneau déplacé depuis la semaine précédente',
                    'isProjectedOverride' => true,
                    'isBlocking' => true,
                ],
            ],
            [],
            [],
            [],
            [],
            [],
        ];

        $emission = $this->createEmission(
            20,
            'Émission déplacée entre semaines'
        );
        $emission->method('getDuree')->willReturn(80);

        $diffusion = $this->createDiffusion(
            40,
            new \DateTimeImmutable('2026-10-14 14:00:00', $zone),
            $emission,
            90,
            1,
            'group_interweek',
            new \DateTimeImmutable('2026-10-14 15:30:00', $zone)
        );

        $this->prepareBuild(true, $segments);

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->with($weekStart, $weekEnd)
            ->willReturn([$diffusion]);

        $this->prepareSpecialCategories([]);

        $result = $this->service->build(
            $weekStart,
            $weekEnd
        );

        $segment = $result['daySegments'][1][0];

        self::assertTrue($segment['assigned']);
        self::assertSame(40, $segment['diffusionId']);
        self::assertSame(20, $segment['emissionId']);
        self::assertSame(
            'Émission déplacée entre semaines',
            $segment['displayTitle']
        );
        self::assertSame(
            'group_interweek',
            $segment['assignmentGroupKey']
        );

        // La Diffusion doit être représentée une seule fois.
        self::assertSame(
            [],
            $result['manualDraftsByDay'][1]
        );
        self::assertCount(1, array_merge(...$result['daySegments']));
        self::assertSame('10_projected_20261014140000', $segment['segmentKey']);
        self::assertSame('2026-10-07 10:00:00', $segment['originalStartsAt']);
        self::assertSame(
            ['2026-10-14 14:00:00', 56, 90, '2026-10-14 15:30:00'],
            [$segment['startsAt'], $segment['startIndex'], $segment['duration'], $segment['endsAt']]
        );
    }

    private function prepareBuild(
        bool $validated,
        array $segments
    ): void {
        $this->diffusionRepository
            ->method('hasDiffusionsBetween')
            ->willReturn($validated);

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($segments);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($segments);

        $this->conflictDetector
            ->method('detectForWeek')
            ->willReturnArgument(0);
    }

    private function prepareSpecialCategories(
        array $categories
    ): void {
        $query = $this->createMock(
            Query::class
        );

        $query
            ->method('getResult')
            ->willReturn($categories);

        $queryBuilder = $this->createMock(
            QueryBuilder::class
        );

        $queryBuilder
            ->method('andWhere')
            ->willReturnSelf();

        $queryBuilder
            ->method('setParameter')
            ->willReturnSelf();

        $queryBuilder
            ->method('orderBy')
            ->willReturnSelf();

        $queryBuilder
            ->method('getQuery')
            ->willReturn($query);

        $this->categoriesRepository
            ->method('createQueryBuilder')
            ->with('c')
            ->willReturn($queryBuilder);
    }

    private function createSlot(
        int $id
    ): ProgrammationRuleSlot&MockObject {
        $slot = $this->createMock(
            ProgrammationRuleSlot::class
        );

        $slot
            ->method('getId')
            ->willReturn($id);

        return $slot;
    }

    private function createEmission(
        int $id,
        string $title,
        ?Categories $category = null,
        bool $autoGenerated = false
    ): Emission&MockObject {
        $emission = $this->createMock(
            Emission::class
        );

        $emission
            ->method('getId')
            ->willReturn($id);

        $emission
            ->method('getTitre')
            ->willReturn($title);

        $emission
            ->method('getCategorie')
            ->willReturn($category);

        $emission
            ->method('isAutoGenerated')
            ->willReturn($autoGenerated);

        return $emission;
    }

    private function createRegularDraft(
        int $id,
        ProgrammationRuleSlot $slot,
        \DateTimeImmutable $startsAt,
        Emission $emission
    ): DiffusionDraft&MockObject {
        $draft = $this->createMock(
            DiffusionDraft::class
        );

        $draft
            ->method('getId')
            ->willReturn($id);

        $draft
            ->method('getSlot')
            ->willReturn($slot);

        $draft
            ->method('getHoraireDiffusion')
            ->willReturn($startsAt);

        $draft
            ->method('getEmission')
            ->willReturn($emission);

        return $draft;
    }

    private function createManualDraft(
        int $id,
        \DateTimeImmutable $startsAt,
        ?\DateTimeImmutable $endsAt,
        Emission $emission,
        ?int $duration
    ): DiffusionDraft&MockObject {
        $draft = $this->createMock(
            DiffusionDraft::class
        );

        $draft
            ->method('getId')
            ->willReturn($id);

        $draft
            ->method('getSlot')
            ->willReturn(null);

        $draft
            ->method('getHoraireDiffusion')
            ->willReturn($startsAt);

        $draft
            ->method('getEndsAt')
            ->willReturn($endsAt);

        $draft
            ->method('getEmission')
            ->willReturn($emission);

        $draft
            ->method('getDurationMinutes')
            ->willReturn($duration);

        $draft
            ->method('getDraftType')
            ->willReturn('manual_special');

        $draft
            ->method('getNombreDiffusion')
            ->willReturn(1);

        $draft
            ->method('getAssignmentGroupKey')
            ->willReturn('manual_group');

        return $draft;
    }

    private function createDiffusion(
        int $id,
        \DateTimeInterface $startsAt,
        Emission $emission,
        ?int $duration = null,
        int $nombreDiffusion = 1,
        ?string $assignmentGroupKey = null,
        ?\DateTimeImmutable $endsAt = null
    ): Diffusion&MockObject {
        $diffusion = $this->createMock(
            Diffusion::class
        );

        $diffusion
            ->method('getId')
            ->willReturn($id);

        $diffusion
            ->method('getHoraireDiffusion')
            ->willReturn($startsAt);

        $diffusion
            ->method('getEmission')
            ->willReturn($emission);

        $diffusion
            ->method('getDurationMinutes')
            ->willReturn($duration);

        $diffusion
            ->method('getEndsAt')
            ->willReturn($endsAt);

        $diffusion
            ->method('getNombreDiffusion')
            ->willReturn($nombreDiffusion);

        $diffusion
            ->method('getAssignmentGroupKey')
            ->willReturn($assignmentGroupKey);

        return $diffusion;
    }

    /**
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function emptyWeek(): array
    {
        return array_fill(
            0,
            7,
            []
        );
    }
}
