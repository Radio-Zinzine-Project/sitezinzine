<?php

declare(strict_types=1);

namespace App\Tests\Twig\Admin;

use App\Service\GridConflictDetector;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\Extra\Intl\IntlExtension;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class GridPublicationControlsTest extends TestCase
{
    private const MESSAGE = 'Des conflits doivent être résolus avant de pouvoir valider la semaine.';

    public static function pages(): iterable
    {
        yield 'brouillon libre' => [['libre' => false]];
        yield 'affectation puis annulation' => [['libre' => false, 'régulier' => true, 'annulé' => false]];
        yield 'mixte puis suppression' => [['mixte' => true, 'supprimé' => false]];
        yield 'résolution partielle puis déplacement' => [['multiple' => true, 'mixte' => true, 'déplacé' => false]];
        yield 'publiée' => [['publiée' => false]];
        yield 'historique' => [['historique' => false]];
    }

    /** @dataProvider pages */
    public function testPublicationControlsAfterServerRender(array $pages): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3).'/templates'), ['strict_variables' => true]);
        $twig->getExtension(CoreExtension::class)->setTimezone('Europe/Paris');
        $twig->addExtension(new IntlExtension());
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $params = []) =>
            '/admin/grille/'.($params['startOfWeek'] ?? '').'/'.substr($route, strlen('admin.grille.'))));
        $twig->addFunction(new TwigFunction('csrf_token', static fn (string $id) => 'token-'.$id));
        $template = $twig->load('admin/grille/index.html.twig');
        $expected = $observed = [];

        // Chaque navigation reconstruit tout le document. Examiner aussi les pages suivant un état RED.
        foreach ($pages as $state => $blocked) {
            $published = in_array($state, ['publiée', 'historique'], true);
            $dom = new Crawler($template->renderBlock('body', $this->grid($state, $published)));
            $controls = $dom->filter('.grid-publication-controls');
            self::assertCount(1, $controls);
            $publish = $controls->filter('.grid-publication-btn--publish');
            $unpublish = $controls->filter('.grid-publication-btn--unpublish');
            self::assertCount($published ? 0 : 1, $publish);
            self::assertCount('publiée' === $state ? 1 : 0, $unpublish);
            self::assertCount('historique' === $state ? 1 : 0, $controls->filter('.grid-unpublish-disabled'));
            if ($published) {
                self::assertCount(0, $controls->filter('form[action$="/publish"]'));
                self::assertStringNotContainsString(self::MESSAGE, $controls->text());
                if ('historique' === $state) {
                    continue;
                }
            }

            $action = $published ? 'unpublish' : 'publish';
            $label = $published ? 'Dévalider' : 'Valider';
            $form = $controls->filter('form');
            self::assertCount(1, $form);
            self::assertSame('/admin/grille/2026-09-29/'.$action, $form->attr('action'));
            self::assertSame('post', strtolower($form->attr('method')));
            self::assertSame("return confirm('$label cette semaine ?');", $form->attr('onsubmit'));
            self::assertSame('token-'.$action.'_grid_week_2026-09-29', $form->filter('input[type="hidden"][name="_token"]')->attr('value'));
            $button = $form->filter('button[type="submit"]');
            self::assertSame($label.' la semaine', $button->text());
            self::assertCount(0, $dom->filterXPath('//button[@type="submit" and normalize-space(.)="'.$label.' la semaine"]
                /ancestor-or-self::*[@hidden or @aria-hidden="true"]'));
            if ($published) {
                self::assertNull($button->attr('disabled'));
                continue;
            }

            self::assertSame($blocked, $dom->filter('[data-has-conflict="true"]')->count() > 0);
            if ($blocked) {
                $description = $button->attr('aria-describedby');
                self::assertNotEmpty($description);
                self::assertSame(self::MESSAGE, $controls->filter('#'.$description)->text());
            } else {
                self::assertNull($button->attr('aria-describedby'));
            }
            if (in_array($state, ['mixte', 'multiple'], true)) {
                self::assertCount(1, $dom->filter('[data-is-manual-draft="true"][data-has-conflict="true"]'));
            }
            if ('multiple' === $state) {
                self::assertCount(1, $dom->filter('[data-conflict-count="2"]'));
            }
            $expected[$state] = ['disabled' => $blocked, 'message' => $blocked];
            $observed[$state] = [
                'disabled' => $button->getNode(0)->hasAttribute('disabled'),
                'message' => $dom->filterXPath('//*[normalize-space(.)="'.self::MESSAGE.'"
                    and not(ancestor-or-self::*[@hidden or @aria-hidden="true"])]')->count() > 0,
            ];
        }
        self::assertSame($expected, $observed);
    }

    private function grid(string $state, bool $published): array
    {
        $week = new \DateTimeImmutable('2026-09-29', new \DateTimeZone('Europe/Paris'));
        $regular = $manual = array_fill(0, 7, []);
        $slot = static fn (int $id, int $hour, int $minutes) => [
            'slotId' => $id, 'ruleId' => $id, 'segmentKey' => 'slot-'.$id,
            'startIndex' => $hour * 4, 'duration' => $minutes,
            'startsAt' => $week->setTime($hour, 0)->format('Y-m-d H:i:s'),
            'endsAt' => $week->setTime($hour, 0)->modify("+$minutes minutes")->format('Y-m-d H:i:s'),
        ];
        $duration = match ($state) {
            'libre' => 60,
            'multiple', 'mixte', 'supprimé', 'déplacé' => 120,
            default => 90,
        };
        $regular[0][] = $slot(1, 10, $duration) + ['assigned' => true]
            + ($published ? ['diffusionId' => 11] : ['draftId' => 11]);
        if (in_array($state, ['libre', 'régulier', 'multiple', 'annulé'], true)) {
            $regular[0][] = $slot(2, 11, 'multiple' === $state ? 30 : 60)
                + ['isCancelled' => 'annulé' === $state, 'isBlocking' => 'annulé' !== $state];
        }
        if (in_array($state, ['mixte', 'multiple', 'déplacé'], true)) {
            $manual[0][] = [
                'id' => 12, 'title' => 'Ponctuelle', 'categoryTitle' => 'Test',
                'draftType' => 'manual_special', 'broadcastRank' => 1,
                'duration' => 30, 'startIndex' => 'déplacé' === $state ? 48 : 46,
                'startsAt' => 'déplacé' === $state ? '2026-09-29 12:00:00' : '2026-09-29 11:30:00',
                'endsAt' => 'déplacé' === $state ? '2026-09-29 12:30:00' : '2026-09-29 12:00:00',
            ];
        }
        $mode = $published ? 'diffusion' : 'draft';
        $segments = (new GridConflictDetector())->detectForWeek($regular, $manual, $mode);
        $items = array_merge(...$segments, ...$manual);

        return [
            'gridMode' => $mode, 'startOfWeek' => $week, 'canUnpublish' => 'publiée' === $state,
            'isProtected' => $published, 'hasPublishedDiffusions' => $published, 'isManuallyValidated' => 'publiée' === $state,
            'hasOccupationConflicts' => in_array(true, array_column($items, 'hasConflict'), true),
            'daySegments' => $segments, 'manualDraftsByDay' => $manual, 'specialCategories' => [],
            'hasValidatedWeek' => $published, 'publicationPreview' => $published ? null : ['canPublish' => true],
        ];
    }
}
