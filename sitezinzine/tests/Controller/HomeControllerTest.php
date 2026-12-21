<?php

namespace App\Tests\Controller;

use App\Entity\Evenement;
use App\Entity\Page;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\Extra\Intl\IntlExtension;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        // The isolated programme rendering needs neither the kernel nor the static pages.
        if (str_starts_with($this->getName(false), 'testProgrammeRenders')) {
            return;
        }

        $this->client = static::createClient();

        $this->entityManager = static::getContainer()
            ->get('doctrine')
            ->getManager();

        $this->entityManager->beginTransaction();

        $this->createStaticPages();
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager) && $this->entityManager->getConnection()->isTransactionActive()) {
            $this->entityManager->rollback();
        }

        parent::tearDown();
    }

    public function testIndex(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertPageTitleContains('Radio Zinzine, radio libre !');

        // partials/lastEmissions.html.twig
        $this->assertSelectorExists('div.bodylast');

        // partials/ondes.html.twig
        $this->assertSelectorExists('div.ondes-section');

        // partials/vagues.html.twig
        $this->assertSelectorExists('div.vagues');

        // partials/evenement.html.twig
        $this->assertSelectorExists('div.evenements-section');
    }

    public function testShowEvenement(): void
    {
        $evenement = new Evenement();
        $presentation = '<h2>Programme fictif</h2><p>Une <em>rencontre</em> ouverte à tous.</p>';

        $evenement
            ->setTitre('Test Event')
            ->setOrganisateur('Test Organisateur')
            ->setVille('Test Ville')
            ->setDepartement('01')
            ->setAdresse('123 Test Street')
            ->setDateDebut(new \DateTime('now'))
            ->setDateFin(new \DateTime('tomorrow'))
            ->setHoraire('10:00 AM')
            ->setPrix('Free')
            ->setPresentation($presentation)
            ->setContact('contact@test.com')
            ->setType('Public')
            ->setValid(true)
            ->setUpdateAt(new \DateTime('now'))
            ->setSoftDelete(false);

        $this->entityManager->persist($evenement);
        $this->entityManager->flush();

        $page = $this->client->request(
            'GET',
            '/' . $evenement->getId()
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.evenement');
        $this->assertSelectorTextContains(
            'h1.evenement-titre',
            'Test Event'
        );
        $this->assertSelectorTextContains('div.evenement h2', 'Programme fictif');
        $this->assertSelectorTextContains('div.evenement p > em', 'rencontre');
        $wrapped = '<p>'.$presentation.'</p>';
        $heading = $page->filter('div.evenement h2')->getNode(0);
        $this->assertFalse(
            str_contains((string) $this->client->getResponse()->getContent(), $wrapped),
            sprintf('HTML invalide émis : %s. Le parseur a placé le titre sous <%s>.',
                $wrapped, $heading->parentNode->nodeName),
        );
    }

    public function testRadio(): void
    {
        $this->assertStaticPage('/radio', 'Radio');
    }

    public function testProgramme(): void
    {
        $this->client->request('GET', '/programme');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.bodyprogramme');
    }

    private function renderProgramme(
        string $monday,
        bool $empty = false,
        bool $deleted = false,
        bool $withThemes = false,
        array $rebroadcasts = [],
    ): Crawler
    {
        $twig = new Environment(new ChainLoader([
            new ArrayLoader(['base.html.twig' => '<html><body>{% block body %}{% endblock %}</body></html>']),
            new FilesystemLoader(dirname(__DIR__, 2).'/templates'),
        ]));
        $twig->addExtension(new IntlExtension());
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $params = []): string => match ($route) {
            'emission.show' => '/emission/'.$params['id'],
            'programme' => '/programme'.($params ? '?'.http_build_query($params) : ''),
        }));
        $twig->getExtension(CoreExtension::class)->setTimezone('UTC');

        $start = new \DateTimeImmutable("$monday 00:00 Europe/Paris");
        $days = [];
        for ($i = 0; $i < 8; ++$i) {
            $date = $start->modify("+$i days");
            $days[] = ['key' => $date->format('Y-m-d'), 'date' => $date, 'items' => []];
        }
        foreach ([
            [0, 0, "Infos d'Aix", null],
            [12, 30, '32 - Juin', 11685],
            [14, 0, 'Programme du 4 au 9 novembre', 12110],
            [15, 0, 'Bulle de Jazz', null],
        ] as [$hour, $minute, $title, $id]) {
            if ($empty || (null === $id && '2026-12-14' !== $monday)) {
                continue;
            }
            $removed = $deleted && 12110 === $id;
            $theme = $withThemes ? match ($id) {
                11685 => ['name' => 'Arts & <em>sons</em>'],
                12110 => ['name' => 'Archives'],
                default => null,
            } : (!$deleted && 11685 === $id ? ['name' => ''] : null);
            $days[4]['items'][] = [
                'isRegular' => '2026-12-14' === $monday && 12110 !== $id,
                'diffusion' => null === $id ? null : ['nombreDiffusion' => 12110 === $id ? 2 : 1],
                'startsAt' => $days[4]['date']->setTime($hour, $minute),
                'rebroadcasts' => 12110 === $id ? $rebroadcasts : [],
                'emission' => null === $id ? null : ['id' => $id, 'titre' => $title, 'deleted' => $removed,
                    'deletedAt' => $removed ? $start : null, 'isAutoGenerated' => false,
                    'theme' => $theme, 'descriptif' => 12110 === $id ? 'Entretien en studio' : null],
                'category' => match ($id) {
                    null => ['titre' => $title, 'descriptif' => null],
                    12110 => ['titre' => 'Magazine'],
                    default => null,
                },
            ];
        }
        $html = $twig->render('home/programme.html.twig', ['minDate' => '2026-11-23', 'currentMonday' => '2026-12-14', 'programme' => [
            'startOfWeek' => $start,
            'endOfWeek' => $days[7]['date'],
            'days' => $days,
        ]]);
        $page = new Crawler();
        $page->addHtmlContent($html, 'UTF-8');

        return $page;
    }

    /** @dataProvider programmePeriods */
    public function testProgrammeRendersDays(string $monday, array $links): void
    {
        $page = $this->renderProgramme($monday);
        $start = new \DateTimeImmutable("$monday Europe/Paris");
        $ids = array_map(static fn ($n) => 'jour-'.$start->modify("+$n days")->format('Y-m-d'), range(0, 7));
        self::assertSame($ids, $page->filter('section.programme-day')->extract(['id']));
        self::assertSame(array_map(static fn ($id) => '#'.$id, $ids), $page->filter('.programme-days a')->extract(['href']));
        foreach ($ids as $id) {
            self::assertCount(1, $page->filter('#'.$id));
            self::assertCount(1, $page->filter('#'.$id.' header h2'));
        }
        self::assertCount(1, $page->filter('#'.$ids[4].' header ~ .programme-list article:first-child'));
        self::assertCount(7, $page->filter('section .programme-empty'));
    }

    public static function programmePeriods(): iterable
    {
        yield 'courante' => ['2026-12-14', ['/programme?date=2026-12-07']];
        yield 'intermédiaire' => ['2026-11-30', ['/programme?date=2026-11-23', '/programme?date=2026-12-07', '/programme']];
        yield 'première' => ['2026-11-23', ['/programme?date=2026-11-30', '/programme']];
    }

    /** @dataProvider programmePeriods */
    public function testProgrammeRendersNavigation(string $monday, array $links): void
    {
        $page = $this->renderProgramme($monday, '2026-11-30' === $monday);
        self::assertEqualsCanonicalizing($links, $page->filter('main a[href^="/programme"]')->extract(['href']));
    }

    public function testProgrammeRendersEmptyArchive(): void
    {
        $page = $this->renderProgramme('2026-11-30', true);
        self::assertCount(8, $page->filter('section.programme-day'));
        self::assertCount(0, $page->filter('article'));
        self::assertStringContainsString('Aucune diffusion enregistrée', $page->filter('main')->text());
    }

    public function testProgrammeRendersCalendar(): void
    {
        $input = $this->renderProgramme('2026-12-14')->filter('form[action="/programme"] input[name="date"][data-controller~="flatpickr"]');
        self::assertCount(1, $input);
        self::assertSame('2026-11-23', $input->attr('data-flatpickr-min-date-value'));
        self::assertSame('2026-12-20', $input->attr('data-flatpickr-max-date-value'));
    }

    /** @dataProvider emissionPeriods */
    public function testProgrammeRendersDeletedEmission(string $monday): void
    {
        $page = $this->renderProgramme($monday, false, true);
        $active = $page->filter('article')->reduce(static fn (Crawler $a) => str_contains($a->text(), '32 - Juin'));
        self::assertCount(1, $active->filter('a[href="/emission/11685"]'));
        self::assertStringNotContainsString('Émission supprimée', $active->text());
        self::assertSame('12h30 32 - Juin', $active->text());
        if ('2026-12-14' === $monday) {
            $generic = $page->filter('article')->first();
            self::assertSame("Infos d'Aix", $generic->filter('h3')->text());
            self::assertSame("00h00 Infos d'Aix", $generic->text());
            self::assertStringNotContainsString('Émission supprimée', $generic->text());
        }
        $removed = $page->filter('article')->reduce(static fn (Crawler $a) => str_contains($a->text(), 'Programme du 4 au 9 novembre'));
        self::assertCount(1, $removed);
        self::assertSame('14h00 Programme du 4 au 9 novembre Émission supprimée Magazine Entretien en studio', $removed->text());
        self::assertSame([true, 0, 0], [
            str_contains($removed->text(), 'Émission supprimée'),
            $removed->filter('a')->count(),
            $page->filter('a[href="/emission/12110"]')->count(),
        ]);
    }

    /** @dataProvider emissionPeriods */
    public function testProgrammeRendersPublishedThemes(string $monday): void
    {
        $page = $this->renderProgramme($monday, deleted: true, withThemes: true);
        $active = $page->filter('article')->reduce(static fn (Crawler $a) => '32 - Juin' === $a->filter('h3')->text());
        $removed = $page->filter('article')->reduce(static fn (Crawler $a) => 'Programme du 4 au 9 novembre' === $a->filter('h3')->text());
        self::assertCount(1, $active);
        self::assertCount(1, $removed);
        self::assertSame(['/emission/11685'], $active->filter('a')->extract(['href']));
        self::assertCount(0, $active->filter('em'));
        self::assertCount(0, $removed->filter('a'));
        self::assertStringContainsString('Émission supprimée Magazine', $removed->text());
        self::assertStringContainsString('Entretien en studio', $removed->text());
        if ('2026-12-14' === $monday) {
            self::assertSame("00h00 Infos d'Aix", $page->filter('article')->first()->text());
        }

        self::assertSame([
            'active sans catégorie' => '12h30 32 - Juin Thème : Arts & <em>sons</em>',
            'supprimée' => '14h00 Programme du 4 au 9 novembre Émission supprimée Magazine Thème : Archives Entretien en studio',
        ], [
            'active sans catégorie' => $active->text(),
            'supprimée' => $removed->text(),
        ]);
    }

    public static function emissionPeriods(): iterable
    {
        yield 'courante' => ['2026-12-14'];
        yield 'archive' => ['2026-12-07'];
    }

    public static function programmeRebroadcasts(): iterable
    {
        yield 'courante, une rediffusion estivale' => ['2026-12-14', false, true, [
            ['2027-07-01 00:15:00', '1 juillet 2027', '00h15'],
        ]];
        yield 'courante, émission supprimée, changement d’année' => ['2026-12-14', true, true, [
            ['2026-12-19 09:30:00', '19 décembre 2026', '09h30'],
            ['2027-01-01 00:00:00', '1 janvier 2027', '00h00'],
            ['2027-01-01 00:00:30', '1 janvier 2027', '00h00'],
        ]];
        yield 'archive, sans thème, rediffusion passée' => ['2026-11-23', false, false, [
            ['2026-11-28 08:05:00', '28 novembre 2026', '08h05'],
            ['2026-12-02 23:45:00', '2 décembre 2026', '23h45'],
        ]];
    }

    /** @dataProvider programmeRebroadcasts */
    public function testProgrammeRendersRebroadcasts(string $monday, bool $deleted, bool $withThemes, array $times): void
    {
        $dates = array_map(static fn (array $row) => new \DateTimeImmutable($row[0], new \DateTimeZone('Europe/Paris')), $times);
        $page = $this->renderProgramme($monday, deleted: $deleted, withThemes: $withThemes, rebroadcasts: $dates);
        $cards = $page->filter('article.programme-emission');
        $card = $cards->reduce(static fn (Crawler $item) => 'Programme du 4 au 9 novembre' === $item->filter('h3')->text());
        self::assertCount(1, $card);
        self::assertSame('14h00', $card->filter('.programme-time')->text());
        self::assertSame('Entretien en studio', $card->filter('.programme-description')->text());
        self::assertSame($withThemes ? ['Magazine', 'Thème : Archives'] : ['Magazine'],
            $card->filter('.programme-category')->each(static fn (Crawler $node) => $node->text()));
        self::assertSame($deleted, str_contains($card->text(), 'Émission supprimée'));
        self::assertSame($deleted ? [] : ['/emission/12110'], $card->filter('a')->extract(['href']));
        self::assertCount(8, $page->filter('section.programme-day'));
        self::assertSame('2026-12-14' === $monday ? ['/programme?date=2026-12-07'] : ['/programme', '/programme?date=2026-11-30'],
            $page->filter('main a[href^="/programme"]')->extract(['href']));
        foreach ($cards as $node) {
            if (!$node->isSameNode($card->getNode(0))) {
                self::assertStringNotContainsStringIgnoringCase('rediffusion', $node->textContent);
            }
        }

        $label = count($times) === 1 ? 'Rediffusion' : 'Rediffusions';
        self::assertStringContainsString($label, $card->text());
        self::assertCount(1, $page->filter('.programme-rebroadcasts'));
        $block = $card->filter('.programme-rebroadcasts');
        self::assertCount(1, $block);
        self::assertMatchesRegularExpression('/^'.$label.'\b/u', $block->text());
        self::assertCount(0, $block->filter('a, button, [role="link"], [role="button"], [href]'));
        $entries = $block->filter('li');
        self::assertCount(count($times), $entries);
        foreach ($times as $index => [, $date, $hour]) {
            $text = $entries->eq($index)->text();
            self::assertMatchesRegularExpression('/\b0?'.preg_quote($date, '/').'\b/u', $text);
            self::assertMatchesRegularExpression('/\b'.$hour.'\b/u', $text);
        }
    }

    public function testProgrammeRendersParisCivilTimes(): void
    {
        $page = $this->renderProgramme('2026-12-14');
        self::assertSame(['/emission/11685', '/emission/12110'], $page->filter('article h3 a')->extract(['href']));
        self::assertSame('12h30 32 - Juin', $page->filter('article')->eq(1)->text());
        self::assertStringNotContainsStringIgnoringCase('rediffusion', $page->filter('main')->text());
        self::assertCount(0, $page->filter('.programme-rebroadcasts'));
        foreach ($page->filter('article.programme-emission') as $card) {
            self::assertSame(2, $card->childElementCount, 'Aucune troisième zone vide sur une carte sans rediffusion.');
        }
        $link = $page->filter('a[href="#jour-2026-12-18"]');
        $section = $page->filter('section#jour-2026-12-18');
        self::assertCount(1, $link);
        self::assertCount(1, $section);
        self::assertSame([
            'period' => 'Du 14 décembre 2026 au 21 décembre 2026',
            'navigation' => ['vendredi', '18'],
            'heading' => ['vendredi', '18 décembre'],
            'items' => [
                ["Infos d'Aix", '00h00'],
                ['32 - Juin', '12h30'],
                ['Programme du 4 au 9 novembre', '14h00'],
                ['Bulle de Jazz', '15h00'],
            ],
        ], [
            'period' => $page->filter('.programme-period')->text(),
            'navigation' => [$link->filter('.programme-day-name')->text(), $link->filter('.programme-day-number')->text()],
            'heading' => [$section->filter('header h2')->text(), $section->filter('header span')->text()],
            'items' => $section->filter('article.programme-emission')->each(static fn (Crawler $item): array => [
                $item->filter('h3')->text(), $item->filter('.programme-time')->text(),
            ]),
        ]);
    }

    public function testInfos(): void
    {
        $this->client->request('GET', '/infos');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('div.bodyinfos');
    }

    public function testZone(): void
    {
        $this->assertStaticPage('/zone', 'Zone');
    }

    public function testAide(): void
    {
        $this->assertStaticPage('/aide', 'Aide');
    }

    public function testAmis(): void
    {
        $this->assertStaticPage('/amis', 'Amis');
    }

    public function testMentions(): void
    {
        $this->assertStaticPage('/mentions', 'Mentions');
    }

    public function testContacts(): void
    {
        $this->assertStaticPage('/contacts', 'Contacts');
    }

    public function testDon(): void
    {
        $this->assertStaticPage('/don', 'Don');
    }

    public function testNewsletter(): void
    {
        $this->assertStaticPage('/newsletter', 'Newsletter');
    }

    private function assertStaticPage(
        string $url,
        string $title
    ): void {
        $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();

        $this->assertSelectorExists(
            'div.page-card'
        );

        $this->assertSelectorTextContains(
            'h1.page-title',
            'Page de test ' . $title
        );
    }

    private function createStaticPages(): void
    {
        $pages = [
            'radio',
            'zone',
            'aide',
            'amis',
            'mentions',
            'contacts',
            'don',
            'newsletter',
        ];

        foreach ($pages as $slug) {
            $page = new Page();

            $page
                ->setSlug($slug)
                ->setTitle(
                    'Page de test ' . ucfirst($slug)
                )
                ->setContent(
                    '<p>Contenu de test pour '
                        . $slug
                        . '</p>'
                );

            $this->entityManager->persist($page);
        }

        $this->entityManager->flush();
    }

    /**
     * @dataProvider staticPageNotFoundProvider
     */
    public function testStaticPageReturns404WhenPageDoesNotExist(
        string $slug,
        string $url
    ): void {
        $page = $this->entityManager
            ->getRepository(Page::class)
            ->findOneBy(['slug' => $slug]);

        $this->assertNotNull($page);

        $this->entityManager->remove($page);
        $this->entityManager->flush();

        $this->client->request('GET', $url);

        $this->assertResponseStatusCodeSame(404);
    }

    public static function staticPageNotFoundProvider(): array
    {
        return [
            'radio' => ['radio', '/radio'],
            'zone' => ['zone', '/zone'],
            'aide' => ['aide', '/aide'],
            'amis' => ['amis', '/amis'],
            'mentions' => ['mentions', '/mentions'],
            'contacts' => ['contacts', '/contacts'],
            'don' => ['don', '/don'],
            'newsletter' => ['newsletter', '/newsletter'],
        ];
    }
}
