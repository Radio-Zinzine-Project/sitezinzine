<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Tests\Support\TwigHtmlReference;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

final class EditorialTemplatesTest extends KernelTestCase
{
    /** @dataProvider descriptions */
    public function testCategorySeparatesPlainTitleFromEditorialHtmlAndHandlesMissingContent(?string $description): void
    {
        self::bootKernel(['debug' => false]);
        $container = self::getContainer();
        $requestStack = $container->get('request_stack');
        $requestStack->push(Request::create('/categorie/42'));
        try {
            $title = 'Écoutes & récits <em>du soir</em>';
            $html = $container->get(Environment::class)->render('home/showCat.html.twig', [
                'categorie' => ['titre' => $title, 'descriptif' => $description, 'thumbnail' => null],
                'emissions' => [],
            ]);
        } finally {
            $requestStack->pop();
        }

        TwigHtmlReference::check($description === null ? 'categorie-vide' : 'categorie-contenu', $html);
        $page = new Crawler($html);
        self::assertSame($title, $page->filter('.bloc-texte h1')->text());
        self::assertCount(0, $page->filter('.bloc-texte h1 em'));
        self::assertSame('/', $page->filter('.btn-back')->attr('href'));
        self::assertCount(1, $page->filter('.bloc-image img[src="/images/emission-zinzine.jpg"]'));
        self::assertCount(1, $page->filter('.more-link a[href="/emission/recherche"]'));
        self::assertSame('Aucune émission trouvée dans cette catégorie.', $page->filter('.no-results')->text());

        $body = $page->filter('.bloc-texte .descriptif');
        if ($description === null) {
            self::assertSame('', $body->text());
        } else {
            self::assertSame('À réécouter', $body->filter('a[href="/archives?theme=radio&annee=2026"] strong')->text());
            self::assertSame('À réécouter & partager', $body->text());
        }
    }

    public static function descriptions(): iterable
    {
        yield 'HTML éditorial autorisé' => ['<p><a href="/archives?theme=radio&amp;annee=2026"><strong>À réécouter</strong></a> &amp; partager</p>'];
        yield 'descriptif facultatif absent' => [null];
    }
}
