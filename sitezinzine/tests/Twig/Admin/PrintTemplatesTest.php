<?php

declare(strict_types=1);

namespace App\Tests\Twig\Admin;

use App\Service\RadioWeek;
use App\Tests\Support\TwigHtmlReference;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

final class PrintTemplatesTest extends KernelTestCase
{
    private const LONG_TITLE = 'Émission spéciale : mémoire des vallées, témoignages & archives sonores <édition intégrale>';

    /** @dataProvider formats */
    public function testGridPrintsTheRadioWeekAndDiffusionDetails(?string $format, string $expected): void
    {
        $start = $this->weekStart();
        $days = [];
        for ($offset = 0; $offset < 7; ++$offset) {
            $days[] = $start->modify("+$offset days");
        }

        $first = [
            'assigned' => true,
            'duration' => 60,
            'startIndex' => 28,
            'startsAt' => $start->setTime(12, 0),
            'categoryTitle' => 'Archives',
            'emissionTitle' => self::LONG_TITLE,
            'broadcastRank' => 1,
        ];
        $second = array_replace($first, [
            'startIndex' => 36,
            'startsAt' => $start->setTime(14, 0),
            'emissionTitle' => 'Rediffusion du journal',
            'broadcastRank' => 2,
        ]);
        $empty = array_replace($first, [
            'assigned' => false,
            'startIndex' => 44,
            'startsAt' => $start->setTime(16, 0),
        ]);

        $page = $this->render('print', [
            'startOfWeek' => $start,
            'jours' => $days,
            'playlistWeek' => 48,
            'daySegments' => [[$first, $second, $empty]],
            'manualDraftsByDay' => [],
        ], "grille-$expected", $format);

        self::assertCount(1, $page->filter("body.print-$expected main.print-document .print-grid"));
        self::assertStringContainsString('24/11/2026 au 30/11/2026', $page->filter('.print-subtitle')->text());
        self::assertSame(['mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche', 'lundi'], $this->texts($page->filter('.print-head__day')));
        self::assertSame(strtoupper($expected).' paysage', $page->filter('.print-toolbar a.is-active')->text());
        self::assertCount(1, $page->filter('.print-toolbar button[onclick="window.print()"]'));
        self::assertSame([self::LONG_TITLE, 'Rediffusion du journal'], $this->texts($page->filter('.print-postit__title')));
        self::assertSame(['12:00', '14:00', '16:00'], $this->texts($page->filter('.print-postit__time')));
        self::assertSame(['1re diff', '1re rediff'], $this->texts($page->filter('.print-postit__order')));
        self::assertSame('ARCHIVES', $page->filter('.print-postit__category')->first()->text());
        self::assertCount(1, $page->filter('.print-postit--empty[data-slots="4"]'));
    }

    public static function formats(): iterable
    {
        yield 'A4 par défaut' => [null, 'a4'];
        yield 'A3 explicite' => ['a3', 'a3'];
    }

    public function testAnnouncementsPreserveRichDescriptionAndOrderedParisTimes(): void
    {
        $page = $this->render('print_announcements', [
            'startOfWeek' => $this->weekStart(),
            'items' => [[
                'emission' => [
                    'titre' => self::LONG_TITLE,
                    'categorie' => ['titre' => 'Histoire & mémoire'],
                    'descriptif' => '<p>Écouter <a href="/archives"><strong>les archives</strong></a>.</p>',
                ],
                'users' => [['pseudo' => null, 'username' => 'Élodie <studio>']],
                'anciensAnimateurs' => [],
                'diffusions' => [
                    ['horaireDiffusion' => new \DateTimeImmutable('2026-11-24T11:00:00Z')],
                    ['horaireDiffusion' => new \DateTimeImmutable('2026-11-26T17:15:00Z')],
                ],
            ]],
        ], 'annonces-contenu');

        self::assertCount(1, $page->filter('main.print-document article.announcement'));
        self::assertSame(self::LONG_TITLE, $page->filter('h2.announcement__title')->text());
        self::assertStringContainsString('Histoire & mémoire', $page->filter('.announcement__meta-line')->text());
        self::assertStringContainsString('Élodie <studio>', $page->filter('.announcement__meta-line')->text());
        self::assertCount(0, $page->filter('studio'));
        self::assertSame('les archives', $page->filter('.announcement__description a[href="/archives"] strong')->text());
        self::assertSame(['mardi 24 novembre à 12h00', 'jeudi 26 novembre à 18h15'], $this->texts($page->filter('.announcement__diffusion')));
        self::assertSame('/admin/grille/2026-11-24', $page->filter('.print-toolbar a')->attr('href'));
    }

    public function testAnnouncementsShowAnEmptyStateWithoutArticles(): void
    {
        $page = $this->render('print_announcements', ['startOfWeek' => $this->weekStart(), 'items' => []], 'annonces-vide');
        self::assertStringContainsString('Aucune émission avec descriptif', $page->filter('main .empty-state')->text());
        self::assertCount(0, $page->filter('article.announcement'));
    }

    private function render(string $template, array $context, string $reference, ?string $format = null): Crawler
    {
        self::bootKernel(['debug' => false]);
        $container = self::getContainer();
        $requestStack = $container->get('request_stack');
        $requestStack->push(Request::create('/admin/grille/2026-11-24/print', 'GET', $format === null ? [] : ['format' => $format]));
        try {
            $html = $container->get(Environment::class)->render("admin/grille/$template.html.twig", $context);
            TwigHtmlReference::check($reference, $html);

            return new Crawler($html);
        } finally {
            $requestStack->pop();
        }
    }

    private function weekStart(): \DateTimeImmutable
    {
        // The controller parses the route date in PHP's default timezone.
        return RadioWeek::start(new \DateTimeImmutable('2026-11-30'));
    }

    private function texts(Crawler $nodes): array
    {
        return $nodes->each(static fn (Crawler $node): string => $node->text());
    }
}
