<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\HomeController;
use App\Repository\DiffusionDraftRepository;
use App\Repository\DiffusionRepository;
use App\Service\GridOccurrenceProjectionService;
use App\Service\InfosSoirRssService;
use App\Service\ProgrammationGridBuilder;
use App\Service\PublicScheduleBuilder;
use App\Tests\Support\ControllerActionTestCase;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Complète les tests HTTP existants avec des données déterministes.
 *
 * La programmation publique de l'accueil et de la page /programme
 * repose désormais sur des services finaux :
 *
 * - PublicDailyScheduleBuilder
 * - PublicScheduleBuilder
 *
 * Leur logique métier est couverte par leurs tests dédiés.
 * Les parcours HTTP publics sont couverts par les tests fonctionnels.
 */
class HomeControllerActionTest extends ControllerActionTestCase
{
    /** @dataProvider programmeWeekBoundaries */
    public function testProgrammeUsesPublicPeriod(
        array $query,
        ?string $selected,
        ?string $first = '2026-11-30',
        ?string $publication = '2026-11-30 00:00:00',
        string $instant = '2026-12-16 12:00 UTC',
        string $current = '2026-12-14',
    ): void {
        $clock = $this->createMock(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable($instant));
        $diffusions = $this->createMock(DiffusionRepository::class);
        $diffusions->expects(self::once())->method('earliestPublishedCivilTime')->willReturn($publication);
        $ranges = [];
        $diffusions->method('findPublishedByWeek')->willReturnCallback(
            static function ($start, $end) use (&$ranges): array {
                $ranges[] = [$start->format('Y-m-d H:i e'), $end->format('Y-m-d H:i e')];

                return [];
            }
        );
        $grid = $this->createMock(ProgrammationGridBuilder::class);
        if ($selected !== $current) {
            $grid->expects(self::never())->method('buildForWeek');
        }
        $builder = new PublicScheduleBuilder(
            $diffusions,
            $grid,
            $this->createMock(GridOccurrenceProjectionService::class),
            $this->createMock(DiffusionDraftRepository::class),
        );
        $controller = new HomeController();
        $this->wire($controller);
        $request = Request::create('/programme', 'GET', $query);
        $this->container->get('request_stack')->push($request);
        $response = $controller->programme($builder, $clock, $request, $diffusions);

        if (null === $selected) {
            self::assertTrue($response->isRedirect());
            self::assertSame(['programme', []], $this->redirect);
            self::assertSame('', $this->template);
            self::assertSame([], $ranges);

            return;
        }

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('home/programme.html.twig', $this->template);
        $programme = $this->parameters['programme'];
        self::assertSame($selected, $programme['startOfWeek']->format('Y-m-d'));
        self::assertCount(8, $programme['days']);
        $start = new \DateTimeImmutable("$selected 00:00 Europe/Paris");
        $day = static fn (int $offset): string => $start->modify("$offset days")->format('Y-m-d H:i e');
        self::assertSame($selected === $current
            ? [[$day(-6), $day(1)], [$day(1), $day(8)]]
            : [[$day(0), $day(8)]], $ranges);
        self::assertSame($first ?? $current, $this->parameters['minDate']);
        self::assertSame($current, $this->parameters['currentMonday']);
    }

    public static function programmeWeekBoundaries(): iterable
    {
        yield 'sans date' => [[], '2026-12-14'];
        yield 'dimanche soir Paris' => [[], '2026-12-07', '2026-11-30', '2026-11-30 00:00:00', '2026-12-13 22:59:59 UTC', '2026-12-07'];
        yield 'lundi minuit Paris' => [[], '2026-12-14', '2026-11-30', '2026-11-30 00:00:00', '2026-12-13 23:00 UTC'];
        yield 'été avant lundi' => [[], '2026-08-31', null, null, '2026-09-06 21:59:59 UTC', '2026-08-31'];
        yield 'été lundi minuit' => [[], '2026-09-07', null, null, '2026-09-06 22:00 UTC', '2026-09-07'];
        yield 'dimanche courant' => [['date' => '2026-12-20'], '2026-12-14'];
        yield 'archive intermédiaire vide' => [['date' => '2026-12-10'], '2026-12-07'];
        yield 'premier lundi' => [['date' => '2026-11-30'], '2026-11-30'];
        yield 'dimanche civil tardif' => [['date' => '2026-12-02'], '2026-11-30', '2026-11-30', '2026-12-06 23:45:00'];
        yield 'sans publications' => [[], '2026-12-14', null, null];
        yield 'archive sans publications' => [['date' => '2026-12-07'], null, null, null];
        foreach ([
            'avant premier lundi' => '2026-11-29',
            'lundi final' => '2026-12-21',
            'futur' => '2027-01-01',
            'format' => '14/12/2026',
            'inexistante' => '2026-11-31',
            'vide' => '',
            'tableau' => ['2026-12-14'],
        ] as $case => $value) {
            yield $case => [['date' => $value], null];
        }
    }

    public function testInfosRendersEmptyFeedWithoutNetworkAccess(): void
    {
        $controller = new HomeController();
        $this->wire($controller);

        $rss = $this->createMock(InfosSoirRssService::class);

        $rss
            ->expects(self::once())
            ->method('getLatest')
            ->with(7)
            ->willReturn([]);

        self::assertSame(
            200,
            $controller->infos($rss)->getStatusCode()
        );

        self::assertSame(
            'home/infos.html.twig',
            $this->template
        );

        self::assertSame(
            [],
            $this->parameters['infos']
        );
    }
}
