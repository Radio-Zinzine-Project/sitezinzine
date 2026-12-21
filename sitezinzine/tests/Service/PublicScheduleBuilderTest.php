<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Categories;
use App\Entity\Diffusion;
use App\Entity\DiffusionDraft;
use App\Entity\Emission;
use App\Entity\GridSlotArbitration;
use App\Entity\ProgrammationRuleSlot;
use App\Repository\DiffusionDraftRepository;
use App\Repository\DiffusionRepository;
use App\Repository\GridSlotArbitrationRepository;
use App\Service\GridOccurrenceProjectionService;
use App\Service\ProgrammationGridBuilder;
use App\Service\PublicDailyScheduleBuilder;
use App\Service\PublicScheduleBuilder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class PublicScheduleBuilderTest extends TestCase
{
    private DiffusionRepository&MockObject $diffusionRepository;
    private ProgrammationGridBuilder&MockObject $programmationGridBuilder;
    private GridOccurrenceProjectionService&MockObject $projectionService;

    private PublicScheduleBuilder $builder;

    protected function setUp(): void
    {
        $this->diffusionRepository = $this->createMock(
            DiffusionRepository::class
        );

        $this->programmationGridBuilder = $this->createMock(
            ProgrammationGridBuilder::class
        );

        $this->projectionService = $this->createMock(
            GridOccurrenceProjectionService::class
        );

        $this->builder = new PublicScheduleBuilder(
            $this->diffusionRepository,
            $this->programmationGridBuilder,
            $this->projectionService,
            $this->createMock(DiffusionDraftRepository::class)
        );
    }

    public function testBuildCreatesSevenDaysAndNormalizesStartTime(): void
    {
        $this->programmationGridBuilder
            ->expects(self::once())
            ->method('buildForWeek')
            ->with(
                self::callback(
                    static fn(\DateTimeImmutable $date): bool =>
                    $date->format('Y-m-d H:i:s')
                        === '2026-09-08 00:00:00'
                ),
                self::callback(
                    static fn(\DateTimeImmutable $date): bool =>
                    $date->format('Y-m-d H:i:s')
                        === '2026-09-15 00:00:00'
                )
            )
            ->willReturn($this->emptyWeek());

        $this->projectionService
            ->expects(self::once())
            ->method('applyForWeek')
            ->willReturn($this->emptyWeek());

        $this->diffusionRepository
            ->expects(self::once())
            ->method('findPublishedByWeek')
            ->willReturn([]);

        $this->diffusionRepository
            ->expects(self::never())
            ->method('findByWeek');

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08 15:42:31')
        );

        self::assertSame(
            '2026-09-08 00:00:00',
            $result['startOfWeek']->format('Y-m-d H:i:s')
        );

        self::assertSame(
            '2026-09-14 00:00:00',
            $result['endOfWeek']->format('Y-m-d H:i:s')
        );

        self::assertCount(7, $result['days']);

        foreach ($result['days'] as $day) {
            self::assertSame([], $day['items']);
        }
    }

    public function testBuildCreatesCorrectSevenConsecutiveDays(): void
    {
        $this->configureEmptySchedule();

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        self::assertSame(
            [
                '2026-09-08',
                '2026-09-09',
                '2026-09-10',
                '2026-09-11',
                '2026-09-12',
                '2026-09-13',
                '2026-09-14',
            ],
            array_column($result['days'], 'key')
        );
    }

    public function testEmptyRegularSlotIsVisibleWithItsCategory(): void
    {
        $category = $this->createMock(Categories::class);

        $segments = $this->emptyWeek();

        $segments[0][] = $this->createRegularSegment(
            '2026-09-08 10:00:00',
            '2026-09-08 11:00:00',
            $category
        );

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($segments);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($segments);

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        self::assertCount(1, $result['days'][0]['items']);

        $item = $result['days'][0]['items'][0];

        self::assertSame('empty_regular', $item['type']);
        self::assertSame(
            '2026-09-08 10:00:00',
            $item['startsAt']->format('Y-m-d H:i:s')
        );
        self::assertSame(
            '2026-09-08 11:00:00',
            $item['endsAt']->format('Y-m-d H:i:s')
        );
        self::assertNull($item['emission']);
        self::assertSame($category, $item['category']);
        self::assertNull($item['diffusion']);
        self::assertTrue($item['isRegular']);
    }

    public function testPublishedDiffusionFillsRegularSlot(): void
    {
        $ruleCategory = $this->createMock(Categories::class);
        $emissionCategory = $this->createMock(Categories::class);
        $emission = $this->createMock(Emission::class);
        $diffusion = $this->createMock(Diffusion::class);

        $emission
            ->method('getCategorie')
            ->willReturn($emissionCategory);

        $diffusion
            ->method('getHoraireDiffusion')
            ->willReturn(
                new \DateTimeImmutable('2026-09-08 10:00:00')
            );

        $diffusion
            ->method('getEmission')
            ->willReturn($emission);

        $segments = $this->emptyWeek();

        $segments[0][] = $this->createRegularSegment(
            '2026-09-08 10:00:00',
            '2026-09-08 11:00:00',
            $ruleCategory
        );

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($segments);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($segments);

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([$diffusion]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        self::assertCount(1, $result['days'][0]['items']);

        $item = $result['days'][0]['items'][0];

        self::assertSame('diffusion', $item['type']);
        self::assertSame($emission, $item['emission']);
        self::assertSame($emissionCategory, $item['category']);
        self::assertSame($diffusion, $item['diffusion']);
        self::assertTrue($item['isRegular']);
    }

    public function testUnmatchedPublishedDiffusionIsVisibleAsManualItem(): void
    {
        $category = $this->createMock(Categories::class);
        $emission = $this->createMock(Emission::class);
        $diffusion = $this->createMock(Diffusion::class);

        $emission
            ->method('getCategorie')
            ->willReturn($category);

        $emission
            ->method('getDuree')
            ->willReturn(60);

        $diffusion
            ->method('getHoraireDiffusion')
            ->willReturn(
                new \DateTimeImmutable('2026-09-09 14:30:00')
            );

        $diffusion
            ->method('getEndsAt')
            ->willReturn(
                new \DateTimeImmutable('2026-09-09 15:30:00')
            );

        $diffusion
            ->method('getEmission')
            ->willReturn($emission);

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($this->emptyWeek());

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($this->emptyWeek());

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([$diffusion]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        self::assertCount(1, $result['days'][1]['items']);

        $item = $result['days'][1]['items'][0];

        self::assertSame('diffusion', $item['type']);
        self::assertSame($emission, $item['emission']);
        self::assertSame($category, $item['category']);
        self::assertSame($diffusion, $item['diffusion']);
        self::assertFalse($item['isRegular']);

        self::assertSame(
            '2026-09-09 14:30:00',
            $item['startsAt']->format('Y-m-d H:i:s')
        );

        self::assertSame(
            '2026-09-09 15:30:00',
            $item['endsAt']->format('Y-m-d H:i:s')
        );
    }

    public function testManualDiffusionComputesEndFromDurationWhenEndsAtIsMissing(): void
    {
        $emission = $this->createMock(Emission::class);
        $diffusion = $this->createMock(Diffusion::class);

        $emission
            ->method('getDuree')
            ->willReturn(45);

        $diffusion
            ->method('getHoraireDiffusion')
            ->willReturn(
                new \DateTimeImmutable('2026-09-10 08:00:00')
            );

        $diffusion
            ->method('getEndsAt')
            ->willReturn(null);

        $diffusion
            ->method('getDurationMinutes')
            ->willReturn(null);

        $diffusion
            ->method('getEmission')
            ->willReturn($emission);

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($this->emptyWeek());

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($this->emptyWeek());

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([$diffusion]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        $item = $result['days'][2]['items'][0];

        self::assertSame(
            '2026-09-10 08:45:00',
            $item['endsAt']->format('Y-m-d H:i:s')
        );
    }

    public function testCancelledRegularSlotIsNotVisible(): void
    {
        $category = $this->createMock(Categories::class);

        $theoretical = $this->emptyWeek();

        $theoretical[0][] = $this->createRegularSegment(
            '2026-09-08 10:00:00',
            '2026-09-08 11:00:00',
            $category
        );

        $projected = $theoretical;

        $projected[0][0]['isCancelled'] = true;
        $projected[0][0]['isBlocking'] = false;

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($theoretical);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($projected);

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        self::assertSame([], $result['days'][0]['items']);
    }

    public function testRescheduledOriginIsHiddenAndNewPositionIsVisible(): void
    {
        $category = $this->createMock(Categories::class);

        $theoretical = $this->emptyWeek();

        $theoretical[0][] = $this->createRegularSegment(
            '2026-09-08 10:00:00',
            '2026-09-08 11:00:00',
            $category
        );

        $projected = $this->emptyWeek();

        /*
         * Ancienne position conservée par la projection pour les besoins
         * administratifs, mais invisible sur le programme public.
         */
        $origin = $this->createRegularSegment(
            '2026-09-08 10:00:00',
            '2026-09-08 11:00:00',
            $category
        );

        $origin['isRescheduledOrigin'] = true;
        $origin['isBlocking'] = false;

        $projected[0][] = $origin;

        /*
         * Nouvelle position réellement visible publiquement.
         */
        $rescheduled = $this->createRegularSegment(
            '2026-09-08 12:00:00',
            '2026-09-08 13:00:00',
            $category
        );

        $rescheduled['isProjectedOverride'] = true;
        $rescheduled['isRescheduled'] = true;

        $projected[0][] = $rescheduled;

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($theoretical);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($projected);

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        self::assertCount(1, $result['days'][0]['items']);

        $item = $result['days'][0]['items'][0];

        self::assertSame('empty_regular', $item['type']);

        self::assertSame(
            '2026-09-08 12:00:00',
            $item['startsAt']->format('Y-m-d H:i:s')
        );

        self::assertSame($category, $item['category']);
    }

    public function testItemsAreSortedChronologicallyInsideDay(): void
    {
        $category = $this->createMock(Categories::class);
        $emission = $this->createMock(Emission::class);
        $diffusion = $this->createMock(Diffusion::class);

        $emission
            ->method('getCategorie')
            ->willReturn($category);

        $diffusion
            ->method('getHoraireDiffusion')
            ->willReturn(
                new \DateTimeImmutable('2026-09-08 08:00:00')
            );

        $diffusion
            ->method('getEndsAt')
            ->willReturn(
                new \DateTimeImmutable('2026-09-08 09:00:00')
            );

        $diffusion
            ->method('getEmission')
            ->willReturn($emission);

        $segments = $this->emptyWeek();

        $segments[0][] = $this->createRegularSegment(
            '2026-09-08 18:00:00',
            '2026-09-08 19:00:00',
            $category
        );

        $segments[0][] = $this->createRegularSegment(
            '2026-09-08 12:00:00',
            '2026-09-08 13:00:00',
            $category
        );

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($segments);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($segments);

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([$diffusion]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        $items = $result['days'][0]['items'];

        self::assertCount(3, $items);

        self::assertSame(
            [
                '08:00',
                '12:00',
                '18:00',
            ],
            array_map(
                static fn(array $item): string =>
                $item['startsAt']->format('H:i'),
                $items
            )
        );
    }

    public function testBuildHandlesItemOnLastDayOfWeek(): void
    {
        $category = $this->createMock(Categories::class);

        $segments = $this->emptyWeek();

        $segments[6][] = $this->createRegularSegment(
            '2026-09-14 23:00:00',
            '2026-09-14 23:30:00',
            $category
        );

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($segments);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($segments);

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([]);

        $result = $this->builder->build(
            new \DateTimeImmutable('2026-09-08')
        );

        self::assertCount(1, $result['days'][6]['items']);

        self::assertSame(
            '2026-09-14 23:00:00',
            $result['days'][6]['items'][0]['startsAt']
                ->format('Y-m-d H:i:s')
        );
    }

    public function testPublishedDraftLinkWinsWhenTheRegularStartHasDrifted(): void
    {
        [$builder, $diffusion] = $this->scheduleWithDriftedRegularStart();
        $week = $builder->build(new \DateTimeImmutable('2026-09-08', new \DateTimeZone('Europe/Paris')));
        $items = $week['days'][0]['items'];

        self::assertSame([
            ['diffusion', true, $diffusion->getId(), '09:45:00', '10:30:00'],
        ], array_map(static fn(array $item): array => [
            $item['type'],
            $item['isRegular'],
            $item['diffusion']?->getId(),
            $item['startsAt']->format('H:i:s'),
            $item['endsAt']->format('H:i:s'),
        ], $items));
        self::assertSame($diffusion->getEmission(), $items[0]['emission']);
    }

    public function testPublishedDraftLinkSurvivesAChangeToThePublishedRank(): void
    {
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $published = $this->publishedDiffusion(101, '10:00');
        $draft = $this->publishedDraft($slot, $published);
        $published->setNombreDiffusion(2);
        $segments = $this->emptyWeek();
        $segments[0][] = $this->createRegularSegment(
            '2026-09-08 10:00:00',
            '2026-09-08 10:30:00',
            new Categories()
        ) + ['slotId' => 31];
        $builder = $this->scheduleWithPublishedFixtures($segments, [$published], [$draft]);

        $items = $builder->build(new \DateTimeImmutable('2026-09-08 Europe/Paris'))['days'][0]['items'];

        self::assertSame(['diffusion'], array_column($items, 'type'));
        self::assertTrue($items[0]['isRegular']);
        self::assertSame($published, $items[0]['diffusion']);
        self::assertSame($published->getEmission(), $items[0]['emission']);
        self::assertSame('2026-09-08 10:00:00', $items[0]['startsAt']->format('Y-m-d H:i:s'));
        self::assertSame('2026-09-08 10:30:00', $items[0]['endsAt']->format('Y-m-d H:i:s'));
        self::assertSame(2, $published->getNombreDiffusion());
        self::assertSame(1, $draft->getNombreDiffusion());
    }

    public function testAWeeklyOccurrenceMovedOntoTheNextOccurrenceOfTheSameSlotIsAmbiguous(): void
    {
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $published = $this->publishedDiffusion(101, '10:00');
        $draft = $this->publishedDraft($slot, $published);
        $segments = $this->emptyWeek();
        $segments[0][] = $this->createRegularSegment('2026-09-08 10:00:00', '2026-09-08 10:30:00', new Categories())
            + ['slotId' => 31];
        $arbitration = (new GridSlotArbitration())
            ->setSlot($slot)
            ->setOriginalStartsAt(new \DateTimeImmutable('2026-09-01 10:00:00 Europe/Paris'))
            ->setOriginalEndsAt(new \DateTimeImmutable('2026-09-01 10:30:00 Europe/Paris'))
            ->setRescheduledStartsAt(new \DateTimeImmutable('2026-09-08 10:00:00 Europe/Paris'))
            ->setRescheduledEndsAt(new \DateTimeImmutable('2026-09-08 10:30:00 Europe/Paris'))
            ->setAction(GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM);
        $arbitration->markResolved();
        $builder = $this->scheduleWithPublishedFixtures($segments, [$published], [$draft], [$arbitration]);

        $items = $builder->build(new \DateTimeImmutable('2026-09-08 Europe/Paris'))['days'][0]['items'];
        $diffusions = array_values(array_filter($items, static fn(array $item): bool => $item['type'] === 'diffusion'));
        $fallbacks = array_values(array_filter($items, static fn(array $item): bool => $item['type'] === 'empty_regular'));

        self::assertCount(3, $items);
        self::assertCount(1, $diffusions);
        self::assertSame($published, $diffusions[0]['diffusion']);
        self::assertFalse($diffusions[0]['isRegular']);
        self::assertCount(2, $fallbacks);
        self::assertSame([null, null], array_column($fallbacks, 'diffusion'));
        self::assertSame(['10:00', '10:00'], array_map(
            static fn(array $item): string => $item['startsAt']->format('H:i'),
            $fallbacks,
        ));
    }

    public function testCarouselKeepsThePublishedEmissionCurrentDespiteTheDrift(): void
    {
        [$builder, $diffusion] = $this->scheduleWithDriftedRegularStart();
        $day = (new PublicDailyScheduleBuilder($builder))->build(
            new \DateTimeImmutable('2026-09-08 00:00:00 Europe/Paris'),
            new \DateTimeImmutable('2026-09-08 10:05:00 Europe/Paris'),
        );

        self::assertSame([
            'currentTypes' => ['diffusion'],
            'activeTitle' => $diffusion->getEmission()->getTitre(),
        ], [
            'currentTypes' => array_column(array_filter(
                $day['items'],
                static fn(array $item): bool => $item['isCurrent'],
            ), 'type'),
            'activeTitle' => $day['items'][$day['activeIndex']]['emission']?->getTitre(),
        ]);
    }

    public function testPublishedDiffusionsAtTheSameTimeAreBothKept(): void
    {
        $first = $this->publishedDiffusion(101, '10:00');
        $second = $this->publishedDiffusion(102, '10:00');
        $builder = $this->scheduleWithPublishedFixtures($this->emptyWeek(), [$first, $second], []);
        $week = $builder->build(new \DateTimeImmutable('2026-09-08 Europe/Paris'));

        self::assertEqualsCanonicalizing([101, 102], array_map(
            static fn(array $item): ?int => $item['diffusion']?->getId(),
            $week['days'][0]['items'],
        ));
        self::assertSame([false, false], array_column($week['days'][0]['items'], 'isRegular'));
    }

    /** @dataProvider rescheduledDraftTimes */
    public function testRescheduledPublishedRebroadcastDoesNotFillAnotherSlotAtItsDestination(string $draftTime): void
    {
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $slot->setBroadcastRank(2);
        $published = $this->publishedDiffusion(103, '10:00')->setNombreDiffusion(2)
            ->setAssignmentGroupKey('regular-group');
        $draft = $this->publishedDraft($slot, $published);
        $draft->setSchedule(new \DateTimeImmutable("2026-09-08 $draftTime Europe/Paris"), 30);
        $otherCategory = (new Categories())->setTitre('Créneau indépendant');
        $rebroadcastCategory = (new Categories())->setTitre('Créneau de la rediffusion');
        $published->getEmission()->setCategorie($rebroadcastCategory);
        $segments = $this->emptyWeek();
        $segments[0] = [
            $this->createRegularSegment('2026-09-08 10:00:00', '2026-09-08 10:30:00', $otherCategory) + ['slotId' => 32],
            $this->createRegularSegment('2026-09-08 12:00:00', '2026-09-08 12:30:00', $rebroadcastCategory)
                + ['slotId' => 31, 'broadcastRank' => 2],
        ];
        $arbitration = (new GridSlotArbitration())
            ->setSlot($slot)
            ->setOriginalStartsAt(new \DateTimeImmutable('2026-09-08 12:00:00 Europe/Paris'))
            ->setOriginalEndsAt(new \DateTimeImmutable('2026-09-08 12:30:00 Europe/Paris'))
            ->setRescheduledStartsAt(new \DateTimeImmutable('2026-09-08 10:00:00 Europe/Paris'))
            ->setRescheduledEndsAt(new \DateTimeImmutable('2026-09-08 10:30:00 Europe/Paris'))
            ->setAction(GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM);
        $arbitration->markResolved();

        $builder = $this->scheduleWithPublishedFixtures($segments, [$published], [$draft], [$arbitration]);
        $items = $builder->build(new \DateTimeImmutable('2026-09-08 Europe/Paris'))['days'][0]['items'];
        self::assertCount(2, $items);
        self::assertSame(['10:00', '10:00'], array_map(static fn(array $item): string => $item['startsAt']->format('H:i'), $items));
        $byType = array_column($items, null, 'type');
        self::assertSame($published, $byType['diffusion']['diffusion']);
        self::assertTrue($byType['diffusion']['isRegular']);
        self::assertSame('Créneau indépendant', $byType['empty_regular']['category']->getTitre());
    }

    public static function rescheduledDraftTimes(): iterable
    {
        yield 'projected time' => ['10:00'];
        yield 'original time' => ['12:00'];
    }

    public function testCurrentPublicPeriodKeepsBothMondaysAndOnlyPublishedAssignments(): void
    {
        $monday = new \DateTimeImmutable('2026-12-14 Europe/Paris');
        $before = $week = $this->emptyWeek();
        $category = (new Categories())->setTitre('Concert');
        $before[5][] = $this->createRegularSegment('2026-12-13 09:00:00', '2026-12-13 10:00:00', $category);
        $before[6][] = $this->createRegularSegment('2026-12-14 08:00:00', '2026-12-14 09:00:00', $category);
        $week[3][] = $this->createRegularSegment('2026-12-18 12:30:00', '2026-12-18 13:30:00', $category) + ['slotId' => 31];
        $week[6][] = $this->createRegularSegment('2026-12-21 09:00:00', '2026-12-21 10:00:00', $category);
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $regular = $this->utcHydratedDiffusion(101, '2026-12-18 12:30', 30);
        $manual = $this->utcHydratedDiffusion(102, '2026-12-18 14:00', 30);
        $manual->getEmission()->setTitre('Concert retiré')->setCategorie($category)->softDelete();
        $pending = (new DiffusionDraft())->setEmission((new Emission())->setTitre('Brouillon'))
            ->setSchedule(new \DateTimeImmutable('2026-12-14 08:00 UTC'), 60);
        $shared = $this->utcHydratedDiffusion(105, '2026-12-14 12:00', 30);
        $builder = $this->publicWeeks($before, $week, [
            $this->utcHydratedDiffusion(100, '2026-12-13 09:00', 30),
            $shared,
            $regular,
            $manual,
            $this->utcHydratedDiffusion(103, '2026-12-22 00:00', 30),
        ], [$this->publishedDraft($slot, $regular), $pending]);

        $days = $builder->buildPeriod($monday, $monday)['days'];
        self::assertSame([
            '2026-12-14',
            '2026-12-15',
            '2026-12-16',
            '2026-12-17',
            '2026-12-18',
            '2026-12-19',
            '2026-12-20',
            '2026-12-21'
        ], array_column($days, 'key'));
        self::assertSame([2, 0, 0, 0, 2, 0, 0, 1], array_map('count', array_column($days, 'items')));
        $items = array_merge(...array_column($days, 'items'));
        self::assertSame([null, $shared, $regular, $manual, null], array_column($items, 'diffusion'));
        self::assertSame([null, $shared->getEmission(), $regular->getEmission(), $manual->getEmission(), null], array_column($items, 'emission'));
        self::assertSame([true, false, true, false, true], array_column($items, 'isRegular'));
        self::assertSame(
            ['08:00 Europe/Paris', '12:00 Europe/Paris', '12:30 Europe/Paris', '14:00 Europe/Paris', '09:00 Europe/Paris'],
            array_map(static fn($item) => $item['startsAt']->format('H:i e'), $items)
        );
        self::assertSame('Concert retiré', $items[3]['emission']->getTitre());
        self::assertSame($category, $items[3]['category']);
        self::assertTrue($items[3]['emission']->isDeleted());

        $previous = $builder->buildPeriod($monday->modify('-7 days'), $monday)['days'];
        self::assertSame($days[0]['key'], $previous[7]['key']);
        self::assertSame([$shared], array_column($previous[7]['items'], 'diffusion'));
    }

    public function testCrossWeekMoveKeepsOnlyThePublishedDestination(): void
    {
        $monday = new \DateTimeImmutable('2026-12-14 Europe/Paris');
        $origin = $monday->setTime(12, 0);
        $destination = $monday->modify('+1 day')->setTime(10, 0);
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $before = $this->emptyWeek();
        $before[6][] = $this->createRegularSegment('2026-12-14 12:00:00', '2026-12-14 12:30:00', new Categories()) + ['slotId' => 31];
        $move = (new GridSlotArbitration())->setSlot($slot)
            ->setOriginalStartsAt($origin)->setOriginalEndsAt($origin->modify('+30 minutes'))
            ->setRescheduledStartsAt($destination)->setRescheduledEndsAt($destination->modify('+30 minutes'))
            ->setAction(GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM);
        $move->markResolved();
        $published = $this->utcHydratedDiffusion(104, '2026-12-15 10:00', 30);
        $draft = $this->publishedDraft($slot, $published)->setSchedule($origin, 30);
        $builder = $this->publicWeeks($before, $this->emptyWeek(), [$published], [$draft], [$move]);

        $days = $builder->buildPeriod($monday, $monday)['days'];
        self::assertSame([0, 1, 0, 0, 0, 0, 0, 0], array_map('count', array_column($days, 'items')));
        $item = $days[1]['items'][0];
        self::assertSame($published, $item['diffusion']);
        self::assertTrue($item['isRegular']);
        self::assertEquals($destination, $item['startsAt']);
        self::assertEquals($origin, $draft->getHoraireDiffusion());
    }

    public function testArchivesKeepPublishedRowsAndEmptyWeeksWithoutProjectionOrDrafts(): void
    {
        $current = new \DateTimeImmutable('2026-12-14 Europe/Paris');
        $archive = $current->modify('-7 days');
        $legacy = $this->utcHydratedDiffusion(110, '2026-12-07 00:00', 30)
            ->setDurationMinutes(null)->setEndsAt(null);
        $category = (new Categories())->setTitre('Archives');
        $legacy->getEmission()->setTitre('Ancienne émission')->setCategorie($category)->softDelete();
        $original = $legacy->getHoraireDiffusion();
        $modern = $this->utcHydratedDiffusion(111, '2026-12-07 00:00', 45)->setAssignmentGroupKey('manual_111');
        $shared = $this->utcHydratedDiffusion(112, '2026-12-14 12:00', 30);
        $this->programmationGridBuilder->expects(self::never())->method('buildForWeek');
        $this->projectionService->expects(self::never())->method('applyForWeek');
        $drafts = $this->createMock(DiffusionDraftRepository::class);
        $drafts->expects(self::never())->method('findByPublishedDiffusionIds');
        $this->diffusionRepository->expects(self::exactly(2))->method('findPublishedByWeek')
            ->willReturnCallback(static function ($start, $end) use ($archive, $legacy, $modern, $shared): array {
                self::assertEquals($start->modify('+8 days'), $end);
                return $start == $archive ? [$legacy, $modern, $shared] : [];
            });
        $builder = new PublicScheduleBuilder($this->diffusionRepository, $this->programmationGridBuilder, $this->projectionService, $drafts);
        $days = $builder->buildPeriod($archive, $current)['days'];
        self::assertSame([2, 0, 0, 0, 0, 0, 0, 1], array_map('count', array_column($days, 'items')));
        $byId = [];
        foreach ($days[0]['items'] as $item) {
            $byId[$item['diffusion']->getId()] = $item;
        }
        self::assertSame($modern, $byId[111]['diffusion']);
        self::assertSame('2026-12-07 00:45 Europe/Paris', $byId[111]['endsAt']->format('Y-m-d H:i e'));
        self::assertSame('2026-12-07 00:00 Europe/Paris', $byId[110]['startsAt']->format('Y-m-d H:i e'));
        self::assertSame('Ancienne émission', $byId[110]['emission']->getTitre());
        self::assertTrue($byId[110]['emission']->isDeleted());
        self::assertSame($category, $byId[110]['category']);
        self::assertSame($legacy, $byId[110]['diffusion']);
        self::assertNull($legacy->getAssignmentGroupKey());
        self::assertNull($legacy->getDurationMinutes());
        self::assertNull($legacy->getEndsAt());
        self::assertArrayHasKey('endsAt', $byId[110]);
        self::assertNull($byId[110]['endsAt']);
        self::assertSame($original, $legacy->getHoraireDiffusion());
        self::assertSame('2026-12-07 00:00 UTC', $original->format('Y-m-d H:i e'));
        self::assertSame('2026-12-14', $days[7]['key']);
        self::assertSame($shared, $days[7]['items'][0]['diffusion']);

        $empty = $builder->buildPeriod($archive->modify('-14 days'), $current)['days'];
        self::assertSame('2026-11-23', $empty[0]['key']);
        self::assertSame('2026-11-30', $empty[7]['key']);
        self::assertSame(array_fill(0, 8, []), array_column($empty, 'items'));
    }

    public function testPeriodSearchesOnceForDistinctDisplayedGroupsAcrossBothRadioWeeks(): void
    {
        $monday = new \DateTimeImmutable('2026-12-14 Europe/Paris');
        $this->expectRebroadcastSearch(['a', 'b'], []);
        $builder = $this->publicWeeks($this->emptyWeek(), $this->emptyWeek(), [
            $this->groupedDiffusion(190, '2026-12-13 12:00', 'outside', 41),
            $this->groupedDiffusion(191, '2026-12-14 08:00', 'a', 41),
            $this->groupedDiffusion(192, '2026-12-15 09:00', 'a', 41),
            $this->groupedDiffusion(193, '2026-12-21 10:00', 'b', 41),
            $this->groupedDiffusion(194, '2026-12-21 11:00', '   ', 41),
        ], []);

        $days = $builder->buildPeriod($monday, $monday)['days'];
        self::assertSame([1, 1, 0, 0, 0, 0, 0, 2], array_map('count', array_column($days, 'items')));
    }

    public function testCurrentPeriodDeduplicatesRebroadcastTimesAndKeepsDistinctPublications(): void
    {
        $monday = new \DateTimeImmutable('2026-12-14 Europe/Paris');
        $first = $this->groupedDiffusion(201, '2026-12-14 08:00', 'concert', 41);
        $second = $this->groupedDiffusion(202, '2026-12-15 00:00', 'concert', 41);
        $duplicateTime = $this->groupedDiffusion(203, '2026-12-15 00:00', 'concert', 41);
        $deleted = $this->groupedDiffusion(204, '2026-12-21 23:30', ' special ', 42);
        $deleted->getEmission()->softDelete();
        $nextYear = $this->groupedDiffusion(205, '2027-01-01 00:00', ' special ', 42);
        $nextYear->setEmission($deleted->getEmission());
        $this->expectRebroadcastSearch(['concert', ' special '], [
            $nextYear,
            $duplicateTime,
            $first,
            $second,
            $deleted,
            $this->groupedDiffusion(206, '2027-01-02 00:00', 'special', 42),
        ]);
        $week = $this->emptyWeek();
        $week[6][] = $this->createRegularSegment('2026-12-21 08:00:00', '2026-12-21 09:00:00', new Categories());
        $builder = $this->publicWeeks($this->emptyWeek(), $week, [
            $first,
            $second,
            $duplicateTime,
            $deleted,
        ], []);

        $days = $builder->buildPeriod($monday, $monday)['days'];
        $items = array_merge(...array_column($days, 'items'));
        self::assertSame([$first, $second, $duplicateTime, null, $deleted], array_column($items, 'diffusion'));
        self::assertSame([202, 203], [$second->getId(), $duplicateTime->getId()]);
        self::assertSame('2026-12-15 00:00 UTC', $second->getHoraireDiffusion()->format('Y-m-d H:i e'));
        self::assertSame([], $items[3]['rebroadcasts'] ?? []);
        self::assertSame([
            ['2026-12-15 00:00:00 Europe/Paris'],
            [],
            [],
            [],
            ['2027-01-01 00:00:00 Europe/Paris'],
        ], array_map([$this, 'rebroadcastTimes'], $items));
    }

    public function testArchiveSelectsLaterPublishedTimesByExactGroupAndEmissionRegardlessOfRank(): void
    {
        $archive = new \DateTimeImmutable('2020-07-06 Europe/Paris');
        $current = new \DateTimeImmutable('2026-12-14 Europe/Paris');
        $source = $this->groupedDiffusion(211, '2020-07-06 09:00', 'radio', 51)->setNombreDiffusion(9);
        $middle = $this->groupedDiffusion(212, '2020-07-06 09:00:01', 'radio', 51)->setNombreDiffusion(0);
        $later = $this->groupedDiffusion(213, '2020-07-21 00:00', 'radio', 51)->setNombreDiffusion(2);
        $this->expectRebroadcastSearch(['radio'], [
            $later,
            $this->groupedDiffusion(214, '2020-07-05 13:00', 'radio', 51),
            $this->groupedDiffusion(215, '2020-07-21 01:00', 'radio', 51)->markAsUnpublished(),
            $this->groupedDiffusion(216, '2020-07-21 02:00', 'other', 51),
            $this->groupedDiffusion(217, '2020-07-21 03:00', 'radio', 52),
            $this->groupedDiffusion(218, '2020-07-21 04:00', 'RADIO', 51),
            $this->groupedDiffusion(219, '2020-07-21 05:00', 'rádio', 51),
            $middle,
            $source,
        ]);
        $this->diffusionRepository->expects(self::once())->method('findPublishedByWeek')
            ->with($archive, $archive->modify('+8 days'))->willReturn([$source, $middle]);
        $days = $this->builder->buildPeriod($archive, $current)['days'];
        self::assertNull($source->getEmission()->getTheme());
        self::assertSame([$source, $middle], array_column(array_merge(...array_column($days, 'items')), 'diffusion'));
        self::assertSame([
            ['2020-07-06 09:00:01 Europe/Paris', '2020-07-21 00:00:00 Europe/Paris'],
            ['2020-07-21 00:00:00 Europe/Paris'],
        ], array_map([$this, 'rebroadcastTimes'], $days[0]['items']));
    }

    public function testPeriodWithoutUsableGroupsSkipsRebroadcastSearch(): void
    {
        $monday = new \DateTimeImmutable('2026-12-14 Europe/Paris');
        $this->expectRebroadcastSearch([], []);
        $rows = [
            $this->groupedDiffusion(221, '2026-12-14 08:00', null, 61),
            $this->groupedDiffusion(222, '2026-12-14 09:00', '', 61),
            $this->groupedDiffusion(223, '2026-12-14 10:00', '   ', 61),
        ];
        $outside = $this->groupedDiffusion(220, '2026-12-13 12:00', 'outside', 61);
        $builder = $this->publicWeeks($this->emptyWeek(), $this->emptyWeek(), [$outside, ...$rows], []);
        // The weekly contract used by the home page must not trigger the period search.
        $weekly = $builder->build($monday->modify('-6 days'));
        self::assertSame($outside, $weekly['days'][5]['items'][0]['diffusion']);
        self::assertArrayNotHasKey('rebroadcasts', $weekly['days'][5]['items'][0]);
        $items = $builder->buildPeriod($monday, $monday)['days'][0]['items'];
        self::assertSame($rows, array_column($items, 'diffusion'));
        self::assertSame([[], [], []], array_map([$this, 'rebroadcastTimes'], $items));
    }

    private function groupedDiffusion(int $id, string $time, ?string $group, int $emissionId): Diffusion
    {
        $row = $this->utcHydratedDiffusion($id, $time, 30)->setAssignmentGroupKey($group);
        (new \ReflectionProperty(Emission::class, 'id'))->setValue($row->getEmission(), $emissionId);

        return $row;
    }

    private function rebroadcastTimes(array $item): array
    {
        return array_map(static fn(\DateTimeImmutable $time) => $time->format('Y-m-d H:i:s e'), $item['rebroadcasts'] ?? []);
    }

    /** @param Diffusion[] $candidates */
    private function expectRebroadcastSearch(array $keys, array $candidates): void
    {
        $search = 'findRebroadcastCandidatesByGroupKeys';
        $individual = ['findByAssignmentGroupKey', 'findPublishedByAssignmentGroupKey', 'findLatestByEmission', 'findAllByEmission'];
        $mock = $this->getMockBuilder(DiffusionRepository::class)->disableOriginalConstructor()
            ->onlyMethods(['findPublishedByWeek', 'findForPoolByGroupKeys', ...$individual]);
        // Declare the planned read on the test double only until the repository implements it.
        if (method_exists(DiffusionRepository::class, $search)) {
            $mock->onlyMethods([$search]);
        } else {
            $mock->addMethods([$search]);
        }
        $this->diffusionRepository = $mock->getMock();
        foreach ([...$individual, 'findForPoolByGroupKeys'] as $method) {
            $this->diffusionRepository->expects(self::never())->method($method);
        }
        $this->diffusionRepository->expects($keys ? self::once() : self::never())->method($search)
            ->with(self::callback(static function (array $actual) use ($keys): bool {
                sort($keys, SORT_STRING);
                sort($actual, SORT_STRING);
                self::assertSame($keys, $actual);

                return true;
            }))->willReturn($candidates);
        $this->builder = new PublicScheduleBuilder(
            $this->diffusionRepository,
            $this->programmationGridBuilder,
            $this->projectionService,
            $this->createMock(DiffusionDraftRepository::class)
        );
    }

    private function publicWeeks(array $before, array $week, array $rows, array $drafts, array $moves = []): PublicScheduleBuilder
    {
        $this->programmationGridBuilder->method('buildForWeek')->willReturnCallback(
            static fn($start) => ['2026-12-08' => $before, '2026-12-15' => $week][$start->format('Y-m-d')]
        );
        $this->diffusionRepository->method('findPublishedByWeek')->willReturnCallback(
            static fn($start, $end) => array_values(array_filter($rows, static function (Diffusion $row) use ($start, $end): bool {
                $civil = $row->getHoraireDiffusion()->format('Y-m-d H:i:s');
                return $start->format('Y-m-d H:i:s') <= $civil && $civil < $end->format('Y-m-d H:i:s');
            }))
        );
        $arbitrations = $this->createMock(GridSlotArbitrationRepository::class);
        $arbitrations->method('findRelevantForWeek')->willReturn($moves);
        $links = $this->createMock(DiffusionDraftRepository::class);
        $links->method('findByPublishedDiffusionIds')->willReturnCallback(
            static fn(array $ids) =>
            array_values(array_filter($drafts, static fn($draft) => in_array($draft->getPublishedDiffusion()?->getId(), $ids, true)))
        );
        return new PublicScheduleBuilder(
            $this->diffusionRepository,
            $this->programmationGridBuilder,
            new GridOccurrenceProjectionService($arbitrations),
            $links
        );
    }

    public static function civilFridays(): iterable
    {
        yield 'winter' => ['2026-12-18'];
        yield 'summer' => ['2026-07-17'];
    }

    /** @dataProvider civilFridays */
    public function testPublishedCivilTimesAndGenericSlotsShareParisChronology(string $date): void
    {
        $friday = new \DateTimeImmutable("$date 00:00 Europe/Paris");
        $segments = $this->emptyWeek();
        $infos = (new Categories())->setTitre("Infos d'Aix");
        $jazz = (new Categories())->setTitre('Bulle de Jazz');
        $segments[3][] = $this->createRegularSegment("$date 00:00:00", "$date 01:00:00", $infos);
        $segments[3][] = $this->createRegularSegment("$date 12:30:00", "$date 13:30:00", new Categories()) + ['slotId' => 31];
        $segments[3][] = $this->createRegularSegment("$date 15:00:00", "$date 16:30:00", $jazz);

        $regular = $this->utcHydratedDiffusion(1867539, "$date 12:30", 60);
        $manual = $this->utcHydratedDiffusion(1867540, "$date 14:00", 30);
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $drafts = [
            $this->publishedDraft($slot, $regular)->setSchedule(new \DateTimeImmutable("$date 12:30 UTC"), 60),
            (new DiffusionDraft())->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)
                ->setEmission($manual->getEmission())->setSchedule(new \DateTimeImmutable("$date 14:00 UTC"), 30)
                ->markAsPublished($manual),
        ];
        $sources = [$regular->getHoraireDiffusion(), $regular->getEndsAt(), $manual->getHoraireDiffusion(), $manual->getEndsAt()];
        $snapshot = array_map(static fn(\DateTime $time) => $time->format('c e U'), $sources);
        $builder = $this->scheduleWithPublishedFixtures($segments, [$regular, $manual], $drafts);
        $day = $builder->build($friday->modify('-3 days'))['days'][3];

        self::assertSame($sources, [$regular->getHoraireDiffusion(), $regular->getEndsAt(), $manual->getHoraireDiffusion(), $manual->getEndsAt()]);
        self::assertSame($snapshot, array_map(static fn(\DateTime $time) => $time->format('c e U'), $sources));
        self::assertSame($date, $day['key']);
        self::assertCount(4, $day['items']);
        $actual = [];
        foreach ($day['items'] as $item) {
            $key = $item['diffusion']?->getId() ?? $item['category']->getTitre();
            $actual[$key] = [
                $item['isRegular'],
                $item['startsAt']->format('c e U'),
                $item['endsAt']->format('c e U'),
                ($item['endsAt']->getTimestamp() - $item['startsAt']->getTimestamp()) / 60,
            ];
        }
        $expected = [];
        foreach (
            [
                ["Infos d'Aix", true, '00:00', '01:00', 60],
                [1867539, true, '12:30', '13:30', 60],
                [1867540, false, '14:00', '14:30', 30],
                ['Bulle de Jazz', true, '15:00', '16:30', 90],
            ] as [$key, $isRegular, $start, $end, $minutes]
        ) {
            $expected[$key] = [
                $isRegular,
                (new \DateTimeImmutable("$date $start Europe/Paris"))->format('c e U'),
                (new \DateTimeImmutable("$date $end Europe/Paris"))->format('c e U'),
                $minutes,
            ];
        }
        self::assertSame($expected, $actual);
    }

    public function testPublishedMondayEndingAtMidnightStaysInRadioWeek(): void
    {
        $diffusion = $this->utcHydratedDiffusion(101, '2026-12-21 23:30', 30);
        $builder = $this->scheduleWithPublishedFixtures($this->emptyWeek(), [$diffusion], []);
        $monday = $builder->build(new \DateTimeImmutable('2026-12-15 00:00 Europe/Paris'))['days'][6];

        self::assertSame('2026-12-21', $monday['key']);
        self::assertCount(1, $monday['items']);
        $item = $monday['items'][0];
        self::assertSame($diffusion, $item['diffusion']);
        self::assertSame('2026-12-21 23:30:00 Europe/Paris', $item['startsAt']->format('Y-m-d H:i:s e'));
        self::assertSame('2026-12-22 00:00:00 Europe/Paris', $item['endsAt']->format('Y-m-d H:i:s e'));
        self::assertSame(1800, $item['endsAt']->getTimestamp() - $item['startsAt']->getTimestamp());
    }

    private function utcHydratedDiffusion(int $id, string $civilTime, int $minutes): Diffusion
    {
        // MySQL DATETIME stores the civil clock fields which Doctrine reads in UTC in DEV.
        $diffusion = (new Diffusion())->setEmission(new Emission())->setNombreDiffusion(1)
            ->setSchedule(new \DateTime($civilTime, new \DateTimeZone('UTC')), $minutes)->markAsPublished();
        (new \ReflectionProperty($diffusion, 'id'))->setValue($diffusion, $id);

        return $diffusion;
    }

    /** @dataProvider fallbackTimezones */
    public function testFallbackAndPublishedDiffusionUseTheSameParisInstants(
        string $defaultTimezone,
        string $date,
        string $offset,
    ): void {
        $previousTimezone = date_default_timezone_get();
        date_default_timezone_set($defaultTimezone);
        try {
            $start = new \DateTimeImmutable("$date 10:00:00 Europe/Paris");
            $published = (new Diffusion())->setEmission(new Emission())->setNombreDiffusion(1)->setSchedule($start, 30);
            // Leave both entries visible without relying on their order.
            $segments = $this->emptyWeek();
            $segments[0][] = $this->createRegularSegment("$date 10:00:00", "$date 10:30:00", new Categories()) + ['slotId' => 31];
            $slot = new ProgrammationRuleSlot();
            (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
            (new \ReflectionProperty($published, 'id'))->setValue($published, 101);
            $draft = $this->publishedDraft($slot, $published)->setDeletedAt($start);
            $builder = $this->scheduleWithPublishedFixtures($segments, [$published], [$draft]);

            $items = $builder->build($start)['days'][0]['items'];
            self::assertCount(2, $items);
            $byType = array_column($items, null, 'type');
            $fallback = $byType['empty_regular'];
            $diffusion = $byType['diffusion'];
            self::assertSame("$date 10:00:00 $offset Europe/Paris", $fallback['startsAt']->format('Y-m-d H:i:s P e'));
            self::assertSame("$date 10:30:00 $offset Europe/Paris", $fallback['endsAt']->format('Y-m-d H:i:s P e'));
            self::assertSame($diffusion['startsAt']->getTimestamp(), $fallback['startsAt']->getTimestamp());
            self::assertSame($diffusion['endsAt']->getTimestamp(), $fallback['endsAt']->getTimestamp());
        } finally {
            date_default_timezone_set($previousTimezone);
        }
    }

    public static function fallbackTimezones(): iterable
    {
        foreach (['UTC', 'Europe/Paris'] as $timezone) {
            yield "$timezone summer" => [$timezone, '2026-09-08', '+02:00'];
            yield "$timezone winter" => [$timezone, '2026-01-13', '+01:00'];
        }
    }

    public function testAmbiguousHistoricalTimeDoesNotAssignTheDiffusionToEitherSlot(): void
    {
        $segments = $this->emptyWeek();
        $segment = $this->createRegularSegment('2026-09-08 10:00:00', '2026-09-08 10:30:00', null);
        $segments[0] = [$segment + ['slotId' => 31], $segment + ['slotId' => 32]];
        $published = $this->publishedDiffusion(101, '10:00');
        $builder = $this->scheduleWithPublishedFixtures($segments, [$published], []);

        $items = $builder->build(new \DateTimeImmutable('2026-09-08 Europe/Paris'))['days'][0]['items'];
        self::assertEqualsCanonicalizing(['empty_regular', 'empty_regular', 'diffusion'], array_column($items, 'type'));
        $diffusion = array_column($items, null, 'type')['diffusion'];
        self::assertFalse($diffusion['isRegular']);
        self::assertSame($published, $diffusion['diffusion']);
    }

    public function testDeletedDraftCannotPromoteItsDiffusionByHistoricalTime(): void
    {
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $published = $this->publishedDiffusion(101, '10:00');
        $draft = $this->publishedDraft($slot, $published)->setDeletedAt(new \DateTimeImmutable('2026-09-08 Europe/Paris'));
        $segments = $this->emptyWeek();
        $segments[0][] = $this->createRegularSegment('2026-09-08 10:00:00', '2026-09-08 10:30:00', null)
            + ['slotId' => 31];
        $builder = $this->scheduleWithPublishedFixtures($segments, [$published], [$draft]);

        $items = $builder->build(new \DateTimeImmutable('2026-09-08 Europe/Paris'))['days'][0]['items'];
        self::assertEqualsCanonicalizing(['empty_regular', 'diffusion'], array_column($items, 'type'));
        $diffusion = array_column($items, null, 'type')['diffusion'];
        self::assertFalse($diffusion['isRegular']);
        self::assertSame($published, $diffusion['diffusion']);
    }

    public function testUnpublishedDraftDoesNotReplaceThePublicFallback(): void
    {
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $draft = (new DiffusionDraft())->setSlot($slot)->setEmission((new Emission())->setTitre('Brouillon'))
            ->setSchedule(new \DateTimeImmutable('2026-09-08 10:00:00 Europe/Paris'), 30);
        $category = new Categories();
        $segments = $this->emptyWeek();
        $segments[0][] = $this->createRegularSegment('2026-09-08 10:00:00', '2026-09-08 10:30:00', $category)
            + ['slotId' => 31];

        $builder = $this->scheduleWithPublishedFixtures($segments, [], [$draft]);
        $items = $builder->build(new \DateTimeImmutable('2026-09-08 Europe/Paris'))['days'][0]['items'];

        self::assertSame(['empty_regular'], array_column($items, 'type'));
        self::assertNull($items[0]['emission']);
        self::assertSame($category, $items[0]['category']);
    }

    /** @return array{PublicScheduleBuilder, Diffusion} */
    private function scheduleWithDriftedRegularStart(): array
    {
        $slot = new ProgrammationRuleSlot();
        (new \ReflectionProperty($slot, 'id'))->setValue($slot, 31);
        $slot->setStartTime(new \DateTimeImmutable('2026-09-08 10:00:00 Europe/Paris'));
        $published = $this->publishedDiffusion(101, '10:00');
        $draft = $this->publishedDraft($slot, $published);
        // The direct diffusion edit form updates the start on Diffusion alone.
        $published->setHoraireDiffusion(new \DateTimeImmutable('2026-09-08 09:45:00 Europe/Paris'));
        $segments = $this->emptyWeek();
        $segments[0][] = $this->createRegularSegment(
            '2026-09-08 10:00:00',
            '2026-09-08 10:30:00',
            new Categories()
        ) + ['slotId' => 31];

        return [$this->scheduleWithPublishedFixtures($segments, [$published], [$draft]), $published];
    }

    private function publishedDiffusion(int $id, string $time): Diffusion
    {
        $diffusion = (new Diffusion())->setEmission((new Emission())->setTitre('Émission ' . $id))
            ->setNombreDiffusion(1)
            ->setSchedule(new \DateTimeImmutable("2026-09-08 $time Europe/Paris"), 30);
        (new \ReflectionProperty($diffusion, 'id'))->setValue($diffusion, $id);

        return $diffusion;
    }

    private function publishedDraft(ProgrammationRuleSlot $slot, Diffusion $diffusion): DiffusionDraft
    {
        return (new DiffusionDraft())->setSlot($slot)->setEmission($diffusion->getEmission())
            ->setSchedule(\DateTimeImmutable::createFromInterface($diffusion->getHoraireDiffusion()), 30)
            ->setNombreDiffusion($diffusion->getNombreDiffusion())
            ->setAssignmentGroupKey($diffusion->getAssignmentGroupKey())
            ->markAsPublished($diffusion);
    }

    private function scheduleWithPublishedFixtures(array $segments, array $diffusions, array $drafts, array $arbitrations = []): PublicScheduleBuilder
    {
        $this->programmationGridBuilder->method('buildForWeek')->willReturn($segments);
        $this->diffusionRepository->method('findPublishedByWeek')->willReturn($diffusions);
        $arbitrationRepository = $this->createMock(GridSlotArbitrationRepository::class);
        $arbitrationRepository->method('findRelevantForWeek')->willReturn($arbitrations);
        $draftRepository = $this->createMock(DiffusionDraftRepository::class);
        $draftRepository->method('findByPublishedDiffusionIds')->willReturnCallback(
            static fn(array $ids): array => array_values(array_filter(
                $drafts,
                static fn(DiffusionDraft $draft): bool =>
                in_array($draft->getPublishedDiffusion()?->getId(), $ids, true)
            )),
        );

        return new PublicScheduleBuilder(
            $this->diffusionRepository,
            $this->programmationGridBuilder,
            new GridOccurrenceProjectionService($arbitrationRepository),
            $draftRepository,
        );
    }

    private function configureEmptySchedule(): void
    {
        $emptyWeek = $this->emptyWeek();

        $this->programmationGridBuilder
            ->method('buildForWeek')
            ->willReturn($emptyWeek);

        $this->projectionService
            ->method('applyForWeek')
            ->willReturn($emptyWeek);

        $this->diffusionRepository
            ->method('findPublishedByWeek')
            ->willReturn([]);
    }

    /**
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function emptyWeek(): array
    {
        return array_fill(0, 7, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function createRegularSegment(
        string $startsAt,
        string $endsAt,
        ?Categories $category
    ): array {
        return [
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'category' => $category,
            'isBlocking' => true,
            'isCancelled' => false,
            'isRescheduledOrigin' => false,
        ];
    }
}
