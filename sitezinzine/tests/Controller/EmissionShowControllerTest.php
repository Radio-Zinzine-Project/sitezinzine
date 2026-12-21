<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\EmissionShowController;
use App\Entity\Categories;
use App\Entity\Diffusion;
use App\Entity\Emission;
use App\Entity\Theme;
use App\Form\EmissionSearchType;
use App\Repository\DiffusionRepository;
use App\Repository\EmissionRepository;
use App\Repository\ThemeRepository;
use App\Tests\Support\PublicControllerActionTestCase;
use Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Extra\Intl\IntlExtension;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

class EmissionShowControllerTest extends PublicControllerActionTestCase
{
    /** @dataProvider themes */
    public function testShowSelectsRelatedThemesAndLatestDiffusions(?int $themeId, array $expectedIds): void
    {
        $controller = new EmissionShowController();
        $this->wire($controller);

        $emission = new Emission();
        $this->identify($emission, 42);
        $theme = null;

        if ($themeId !== null) {
            $theme = new Theme();
            $this->identify($theme, $themeId);
            $emission->setTheme($theme);
        }

        $repo = $this->createMock(EmissionRepository::class);
        $groupCalls = 0;
        $repo->method('getThemeGroups')->willReturnCallback(static function () use (&$groupCalls): array {
            ++$groupCalls;

            return ['first' => [1, 7], 'second' => [2, 9]];
        });

        $themes = $this->createMock(ThemeRepository::class);
        $diffusions = $this->createMock(DiffusionRepository::class);
        $pagination = $this->createMock(PaginationInterface::class);

        $themes
            ->expects($theme ? self::once() : self::never())
            ->method('findBy')
            ->with(['id' => $expectedIds])
            ->willReturn($theme ? [$theme] : []);

        $repo
            ->expects($theme ? self::once() : self::never())
            ->method('paginateEmissionsByThemeGroup')
            ->with($expectedIds, 2)
            ->willReturn($pagination);

        $latest = [(new Diffusion())->setEmission($emission)->markAsPublished()];

        $diffusions
            ->expects(self::once())
            ->method('findLatestByEmission')
            ->with($emission, 6)
            ->willReturn($latest);

        try {
            $response = $controller->show(
                $emission,
                $repo,
                $themes,
                $diffusions,
                $this->createMock(PaginatorInterface::class),
                Request::create('/emission/42?page=2')
            );
        } catch (NotFoundHttpException $error) {
            self::fail(sprintf('Fiche active refusée en 404 (%d appel aux groupes) : %s', $groupCalls, $error->getMessage()));
        }

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($theme ? 1 : 0, $groupCalls);
        self::assertSame($theme, $emission->getTheme());
        self::assertSame('/home/show.html.twig', $this->template);
        self::assertSame([
            'emission' => $emission,
            'theme' => $theme,
            'themesInGroup' => $theme ? [$theme] : [],
            'relatedEmissions' => $theme ? $pagination : null,
            'latestDiffusions' => $latest,
        ], $this->parameters);
    }

    public static function themes(): iterable
    {
        yield 'premier groupe' => [7, [1, 7]];
        yield 'second groupe' => [9, [2, 9]];
        yield 'hors groupe' => [99, []];
        yield 'sans thème' => [null, []];
    }

    /** @dataProvider deletedEmissions */
    public function testShowRejectsDeletedEmissionBeforeBuildingPage(bool $withTheme): void
    {
        $controller = new EmissionShowController();
        $this->wire($controller);
        $emission = (new Emission())->softDelete();
        $this->identify($emission, 42);
        $latest = [];
        if ($withTheme) {
            $theme = (new Theme())->setName('Musique');
            $this->identify($theme, 7);
            $emission->setTheme($theme)->setUrl('/direct.mp3');
            $latest[] = (new Diffusion())->setEmission($emission)->markAsPublished();
        }

        // Observer tous les traitements, même si le contrôleur finit par lever une 404.
        $repo = $this->createMock(EmissionRepository::class);
        $themes = $this->createMock(ThemeRepository::class);
        $diffusions = $this->createMock(DiffusionRepository::class);
        $calls = [];
        $record = static function (string $method, mixed $result) use (&$calls): callable {
            return static function () use (&$calls, $method, $result) {
                $calls[] = $method;

                return $result;
            };
        };
        $repo->method('getThemeGroups')->willReturnCallback($record('groupes', ['musique' => [7]]));
        $themes->method('findBy')->willReturnCallback($record('thèmes', []));
        $repo->method('paginateEmissionsByThemeGroup')->willReturnCallback(
            $record('recommandations', $this->createMock(PaginationInterface::class))
        );
        $diffusions->method('findLatestByEmission')->willReturnCallback($record('diffusions', $latest));
        $exception = false;
        try {
            $status = $controller->show(
                $emission, $repo, $themes, $diffusions,
                $this->createMock(PaginatorInterface::class), Request::create('/emission/42')
            )->getStatusCode();
        } catch (NotFoundHttpException $error) {
            $exception = true;
            $status = $error->getStatusCode();
        }

        self::assertTrue($emission->isDeleted());
        self::assertSame([true, 404, [], ''], [$exception, $status, $calls, $this->template]);
    }

    public static function deletedEmissions(): iterable
    {
        yield 'avec thème, audio et publication' => [true];
        yield 'sans thème, audio ni publication' => [false];
    }

    /** @dataProvider showTemplates */
    public function testShowRendersPublicInformation(bool $withTheme, bool $strict): void
    {
        $category = (new Categories())->setTitre('Journal')->setDescriptif('Actualité locale');
        $this->identify($category, 8);
        $emission = (new Emission())->setTitre('Sur les ondes')->setDescriptif('Reportage en studio')
            ->setCategorie($category)->setUrl('/reportage.mp3');
        $this->identify($emission, 42);
        $theme = null;
        if ($withTheme) {
            $theme = (new Theme())->setName('Musique')->setThumbnail('musique.jpg');
            $this->identify($theme, 7);
            $emission->setTheme($theme);
        }

        $twig = new Environment(new ChainLoader([
            new ArrayLoader(['base.html.twig' => '{% block body %}{% endblock %}']),
            new FilesystemLoader(dirname(__DIR__, 2).'/templates'),
        ]), ['strict_variables' => $strict]);
        $twig->addExtension(new IntlExtension());
        $twig->addGlobal('app', ['request' => Request::create('/emission/42')]);
        $twig->addFunction(new TwigFunction('path', static fn ($route, $params) => '/'.$route.'/'.$params['id']));
        $twig->addFunction(new TwigFunction('url', static fn ($route, $params) => 'https://radio.test/'.$route.'/'.$params['id']));
        $twig->addFunction(new TwigFunction('vich_uploader_asset', static fn ($entity) => '/images/'.$entity->getThumbnail()));
        $components = [];
        $twig->addFunction(new TwigFunction('component', static function ($name, $props) use (&$components) {
            $components[] = [$name, $props['groupIds']];

            return '';
        }));

        $context = [
            'emission' => $emission,
            'theme' => $theme,
            'themesInGroup' => $theme ? [$theme] : [],
            'relatedEmissions' => null,
            'latestDiffusions' => [(new Diffusion())->setEmission($emission)->markAsPublished()
                ->setHoraireDiffusion(new \DateTime('2026-03-23 12:00 Europe/Paris'))],
        ];
        $render = static function () use ($twig, $context): Crawler {
            $page = new Crawler();
            $page->addHtmlContent($twig->render('home/show.html.twig', $context), 'UTF-8');

            return $page;
        };
        try {
            $page = $render();
        } catch (RuntimeError $error) {
            if ($withTheme || !str_contains($error->getMessage(), '("name") on a null')) {
                throw $error;
            }
            self::fail($error->getMessage());
        }

        self::assertSame('Sur les ondes', $page->filter('.bloc-texte h1')->text());
        self::assertStringContainsString('Reportage en studio', $page->filter('.bloc-texte')->text());
        self::assertSame('Journal', $page->filter('a[href="/categorie.show/8"]')->text());
        self::assertStringContainsString('23 mars 2026', $page->filter('.table-infos')->text());
        self::assertCount(1, $page->filter('a[href="/reportage.mp3"]:not([download])'));
        self::assertCount(1, $page->filter('a[href="/reportage.mp3"][download]'));
        self::assertCount(1, $page->filter('button[data-share-url="https://radio.test/emission.show/42"]'));
        self::assertSame($withTheme ? '/images/musique.jpg' : '/images/emission-zinzine.jpg', $page->filter('.bloc-image img')->attr('src'));
        if (!$withTheme) {
            self::assertCount(0, $page->filter('a[href*="theme"]'));
            self::assertStringNotContainsString('Émissions liées', $page->filter('.bodyemission')->text());
            if (!$strict) {
                // Exercées même si le rendu strict s'interrompt avant la fin de la fiche.
                $category->setThumbnail('journal.jpg');
                self::assertSame('/images/journal.jpg', $render()->filter('.bloc-image img')->attr('src'));
                $emission->setThumbnail('reportage.jpg');
                self::assertSame('/images/reportage.jpg', $render()->filter('.bloc-image img')->attr('src'));
            }
        }
        $infos = $page->filter('.table-infos')->text();
        self::assertSame($withTheme ? [true, true, [['related_emissions', [7]]]] : [false, false, []], [
            str_contains($infos, 'Thème'),
            str_contains($infos, 'Musique'),
            $components,
        ]);
    }

    public static function showTemplates(): iterable
    {
        yield 'avec thème' => [true, true];
        yield 'sans thème, Twig strict' => [false, true];
        yield 'sans thème, contrôle des blocs en mode permissif' => [false, false];
    }

    /** @dataProvider formStates */
    public function testSearchIgnoresInvalidCriteriaAndEnrichesResults(
        bool $submitted,
        bool $valid
    ): void {
        $controller = new EmissionShowController();
        $this->wire($controller);

        $criteria = ['titre' => 'radio'];

        $this->unmappedForm(
            EmissionSearchType::class,
            $submitted,
            $valid,
            $criteria,
            $criteria,
            ['public_only' => true]
        );

        $first = new Emission();
        $second = new Emission();

        $this->identify($first, 10);
        $this->identify($second, 11);

        $pagination = new SlidingPagination([]);
        $pagination->setItems([$first, $second]);

        $repo = $this->createMock(EmissionRepository::class);

        $repo
            ->expects(self::once())
            ->method('findBySearch')
            ->with(
                $submitted && $valid ? $criteria : [],
                3,
                'R'
            )
            ->willReturn($pagination);

        $date = new \DateTimeImmutable('2026-09-01');

        $repo
            ->expects(self::exactly(2))
            ->method('findLastDiffusionDate')
            ->willReturnMap([
                [10, $date],
                [11, null],
            ]);

        self::assertSame(
            200,
            $controller
                ->search(
                    Request::create('/?page=3&initiale=%20r%20'),
                    $repo
                )
                ->getStatusCode()
        );

        self::assertSame($date, $first->getLastDiffusion());
        self::assertNull($second->getLastDiffusion());

        self::assertSame(
            'home/recherche.html.twig',
            $this->template
        );

        self::assertSame(
            $pagination,
            $this->parameters['emissions']
        );

        self::assertSame(
            'radio',
            $this->parameters['searchTerm']
        );

        self::assertSame(
            'R',
            $this->parameters['initiale']
        );

        self::assertSame(
            range('A', 'Z'),
            $this->parameters['alphabet']
        );
    }

    public function testEmptySearchResultsRenderNormally(): void
    {
        $controller = new EmissionShowController();
        $this->wire($controller);

        $this->unmappedForm(
            EmissionSearchType::class,
            false,
            false,
            ['titre' => null],
            [],
            ['public_only' => true]
        );

        $pagination = new SlidingPagination([]);
        $pagination->setItems([]);

        $repo = $this->createMock(EmissionRepository::class);

        $repo
            ->expects(self::once())
            ->method('findBySearch')
            ->with([], 1, '')
            ->willReturn($pagination);

        $repo
            ->expects(self::never())
            ->method('findLastDiffusionDate');

        self::assertSame(
            200,
            $controller
                ->search(
                    Request::create('/'),
                    $repo
                )
                ->getStatusCode()
        );

        self::assertSame(
            '',
            $this->parameters['initiale']
        );

        self::assertNull(
            $this->parameters['searchTerm']
        );
    }
}
