<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DiffusionDraft;
use App\Entity\GridSlotArbitration;
use App\Entity\ProgrammationRule;
use App\Entity\ProgrammationRuleSlot;
use App\Service\GridAssignmentService;
use App\Service\GridPublicationService;
use App\Service\GridUnpublicationService;
use App\Service\GridViewBuilder;
use App\Service\GridWeekValidation;
use App\Tests\Support\FunctionalTestCase;

final class GridManualValidationTest extends FunctionalTestCase
{
    private const WEEK = '2099-08-04';

    public static function weeks(): iterable
    {
        yield 'ADMIN - régulières' => ['ROLE_ADMIN', ['sameSlot', 'sameRule', 'generic']];
        yield 'SUPER_ADMIN - mixte et multiple' => ['ROLE_SUPER_ADMIN', ['mixed', 'multiple']];
        yield 'ADMIN - occupations admissibles' => ['ROLE_ADMIN', ['short', 'resolved']];
        yield 'ADMIN - collision de réutilisation' => ['ROLE_ADMIN', ['linked']];
    }

    /** @dataProvider weeks */
    public function testManualValidationRespectsEffectiveConflicts(string $role, array $cases): void
    {
        $db = $this->entityManager->getConnection();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $db->fetchOne('SELECT DATABASE()'));
        $this->client->loginUser($this->createUser($role));
        $week = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $expected = $observed = [];

        // Un seul kernel par série. Chaque semaine repart du même état transactionnel.
        foreach ($cases as $case) {
            $db->beginTransaction();
            try {
                $times = $this->prepareWeek($case, $week);
                $this->assertOccupations($case, $week);
                $preview = static::getContainer()->get(GridPublicationService::class)->previewWeekPublication($week);
                self::assertCount(count($times), $preview['items'], $case);
                self::assertSame('linked' !== $case, $preview['canPublish'], $case);
                self::assertSame('linked' === $case ? ['diffusion_reserved_by_other_draft'] : [],
                    array_column($preview['conflicts'], 'type'), $case);

                $before = $this->snapshot($week);
                self::assertSame('linked' === $case ? [0, 2] : [], array_map('intval', $before['proof'] ?: []), $case);
                self::assertSame([], $before['published']);
                $url = '/admin/grille/'.self::WEEK;
                $this->client->request('POST', $url.'/publish', [
                    '_token' => $this->csrfToken('publish_grid_week_'.self::WEEK),
                ]);
                self::assertResponseRedirects($url);
                $session = $this->client->getSession();
                $flashes = $session->getFlashBag()->all();
                $session->save();
                $after = $this->snapshot($week);

                if (in_array($case, ['short', 'resolved'], true)) {
                    self::assertArrayHasKey('success', $flashes);
                    self::assertSame([1, 1], array_map('intval', $after['proof']));
                    self::assertSame($times, array_column($after['published'], 'time'));
                    self::assertEqualsCanonicalizing(array_column($after['published'], 'id'),
                        array_column($after['drafts'], 'published_diffusion_id'));
                    continue;
                }

                // Comparer toutes les conséquences avant de signaler les refus manquants de la série.
                $expected[$case] = [
                    ['danger' => ['Impossible de valider la semaine. Des conflits de programmation subsistent dans la grille. Veuillez les résoudre avant de procéder à la validation.']],
                    [], 0, array_map('intval', $before['proof'] ?: []),
                ];
                $observed[$case] = [
                    $flashes,
                    array_keys(array_filter($after, static fn ($value, $key) => $value !== $before[$key], ARRAY_FILTER_USE_BOTH)),
                    count($after['published']),
                    array_map('intval', $after['proof'] ?: []),
                ];
            } finally {
                $db->rollBack();
                $this->entityManager->clear();
            }
        }

        if ($expected) {
            self::assertSame($expected, $observed, 'Refus, données modifiées, publications, [validation, révision manuelle]');
        }
    }

    private function snapshot(\DateTimeImmutable $week): array
    {
        $db = $this->entityManager->getConnection();
        $bounds = [$week->modify('-7 days')->format('Y-m-d'), $week->modify('+7 days')->format('Y-m-d')];
        $range = ' WHERE horaire_diffusion >= ? AND horaire_diffusion < ?';

        return [
            'proof' => $db->fetchNumeric('SELECT validated, manual_revision FROM grid_week_validation WHERE week_start = ?', [self::WEEK]),
            'drafts' => $db->fetchAllAssociative('SELECT * FROM diffusion_draft'.$range.' ORDER BY id', $bounds),
            'diffusions' => $db->fetchAllAssociative('SELECT * FROM diffusion'.$range.' ORDER BY id', $bounds),
            'pending' => $db->fetchAllAssociative('SELECT * FROM pending_rebroadcast WHERE assignment_group_key IN
                (SELECT assignment_group_key FROM diffusion_draft'.$range.') ORDER BY id', $bounds),
            'published' => $db->fetchAllAssociative("SELECT id, TIME(horaire_diffusion) AS time FROM diffusion".$range."
                AND publication_status = 'published' ORDER BY horaire_diffusion, id", $bounds),
        ];
    }

    /** @return list<string> Horaires des brouillons effectivement publiables après arbitrage. */
    private function prepareWeek(string $case, \DateTimeImmutable $week): array
    {
        $category = $this->createCategory();
        $slot = function (int $number, int $hour, int $minute, int $duration, ?ProgrammationRule $rule = null) use ($category, $week) {
            $rank = $rule ? 2 : 1;
            $rule ??= (new ProgrammationRule())->setCategory($category)->setRuleNumber($number)
                ->setValidFrom($week->modify('-7 days'))->setValidUntil($week->modify('+6 days'));
            $slot = (new ProgrammationRuleSlot())->setDayOfWeek(2)->setStartTime($week->setTime($hour, $minute))
                ->setDurationMinutes($duration)->setBroadcastRank($rank);
            $rule->addSlot($slot);
            $this->entityManager->persist($rule);
            $this->entityManager->persist($slot);

            return $slot;
        };
        $first = $slot(1, 10, 0, 60);
        $duration = match ($case) {
            'sameRule' => 61,
            'generic', 'mixed' => 76,
            'multiple', 'resolved' => 106,
            'short' => 16,
            default => 60,
        };
        $emission = $this->createEmission('R1', null, $category)->setDuree($duration);
        $times = ['10:00:00'];
        if ('sameRule' === $case) {
            $slot(1, 11, 0, 60, $first->getRule());
            $times[] = '11:00:00';
        }
        if (in_array($case, ['generic', 'multiple'], true)) {
            $slot(2, 11, 'generic' === $case ? 0 : 30, 30);
        }
        if (in_array($case, ['mixed', 'multiple'], true)) {
            // Le passage manuel est adjacent à la réservation avant son allongement.
            $this->addManual($week->setTime(11, 0));
            $times[] = '11:00:00';
        }
        $this->entityManager->flush();
        $assign = static::getContainer()->get(GridAssignmentService::class);
        $start = $week->setTime(10, 0);
        self::assertTrue($assign->assign($first, $emission, $start));
        self::assertSame(60, $first->getDurationMinutes());
        self::assertSame($duration, $emission->getDuree());

        if ('short' === $case) {
            // La place à 10 h 30 n'est libre qu'après affectation de l'émission courte.
            $this->addManual($week->setTime(10, 30));
            $times[] = '10:30:00';
        }

        if (in_array($case, ['sameSlot', 'linked'], true)) {
            $previous = $start->modify('-7 days');
            self::assertTrue($assign->assign($first, $this->createEmission('Semaine précédente', null, $category), $previous));
            if ('linked' === $case) {
                // Une vraie dévalidation conserve la liaison de la diffusion initiale.
                $validation = static::getContainer()->get(GridWeekValidation::class);
                $validation->changeManually($week, true, static::getContainer()->get(GridPublicationService::class)->publishWeek(...));
                $validation->changeManually($week, false, static::getContainer()->get(GridUnpublicationService::class)->unpublishWeek(...));
            }
            $this->arbitrate($first, $previous, $start);
            $times[] = '10:00:00';
        }
        if ('resolved' === $case) {
            $moved = $slot(2, 11, 0, 30);
            $cancelled = $slot(3, 11, 30, 30);
            $other = $this->createEmission('Déplacée', null, $category)->setDuree(30);
            $this->entityManager->flush();
            self::assertTrue($assign->assign($moved, $other, $week->setTime(11, 0)));
            $before = static::getContainer()->get(GridViewBuilder::class)->build($week, $week->modify('+7 days'));
            self::assertSame(2, $before['daySegments'][0][0]['conflictCount']);
            $this->arbitrate($moved, $week->setTime(11, 0), $week->setTime(12, 0));
            $this->arbitrate($cancelled, $week->setTime(11, 30), null);
            $times[] = '12:00:00';
        }
        $this->entityManager->flush();

        return $times;
    }

    private function addManual(\DateTimeImmutable $start): void
    {
        $manual = $this->createEmission('Manuelle')->setDuree(30);
        $this->entityManager->persist((new DiffusionDraft())->setEmission($manual)
            ->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)->setNombreDiffusion(1)
            ->setAssignmentGroupKey($this->marker)->setSchedule($start, 30));
    }

    private function arbitrate(ProgrammationRuleSlot $slot, \DateTimeImmutable $origin, ?\DateTimeImmutable $destination): void
    {
        $duration = '+'.$slot->getDurationMinutes().' minutes';
        $decision = (new GridSlotArbitration())->setSlot($slot)->setOriginalStartsAt($origin)
            ->setOriginalEndsAt($origin->modify($duration))->setStatus(GridSlotArbitration::STATUS_RESOLVED)
            ->setAction($destination ? GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM : GridSlotArbitration::ACTION_CANCEL)
            ->setRescheduledStartsAt($destination)->setRescheduledEndsAt($destination?->modify($duration));
        $this->entityManager->persist($decision);
    }

    private function assertOccupations(string $case, \DateTimeImmutable $week): void
    {
        $view = static::getContainer()->get(GridViewBuilder::class)->build($week, $week->modify('+7 days'));
        self::assertSame('draft', $view['gridMode']);
        $segments = $view['daySegments'][0];
        $manuals = $view['manualDraftsByDay'][0];
        $active = array_values(array_filter($segments, static fn (array $s) => $s['isBlocking']));
        $intervals = array_map(static fn (array $s) => substr($s['startsAt'], 11, 5).'-'.substr($s['endsAt'], 11, 5),
            [...$active, ...$manuals]);
        self::assertSame(match ($case) {
            'sameSlot', 'linked' => ['10:00-11:00', '10:00-11:00'],
            'sameRule' => ['10:00-11:15', '11:00-12:15'],
            'generic', 'mixed' => ['10:00-11:30', '11:00-11:30'],
            'multiple' => ['10:00-12:00', '11:30-12:00', '11:00-11:30'],
            'short' => ['10:00-10:30', '10:30-11:00'],
            'resolved' => ['10:00-12:00', '12:00-12:30'],
        }, $intervals, $case);

        $pairs = match ($case) {
            'sameSlot', 'linked' => ['same_slot_overlap:total'],
            'sameRule' => ['same_rule_overlap:partial'],
            'generic' => ['rule_overlap:contained'],
            'mixed' => ['regular_manual_overlap:contained'],
            'multiple' => ['rule_overlap:contained', 'regular_manual_overlap:contained'],
            'short', 'resolved' => [],
        };
        $references = [];
        foreach ([...$segments, ...$manuals] as $item) {
            foreach ($item['conflictWith'] as $ref) {
                $references[] = $ref['conflictType'].':'.$ref['conflictSeverity'];
            }
        }
        self::assertEqualsCanonicalizing([...$pairs, ...$pairs], $references, $case);
        self::assertSame(count($pairs), $active[0]['conflictCount']);
        if (in_array($case, ['sameSlot', 'linked'], true)) {
            self::assertNotSame($active[0]['draftId'], $active[1]['draftId']);
            self::assertNotSame($active[0]['originalStartsAt'], $active[1]['originalStartsAt']);
            self::assertContains(true, array_column($active, 'isProjectedOverride'));
        }
        if (in_array($case, ['generic', 'multiple'], true)) {
            self::assertNull($active[1]['draftId']);
        }
        if ('resolved' === $case) {
            self::assertCount(4, $segments);
            self::assertTrue($segments[1]['isRescheduledOrigin']);
            self::assertFalse($segments[1]['isBlocking']);
            self::assertTrue($segments[2]['isCancelled']);
            self::assertFalse($segments[2]['isBlocking']);
        }
    }
}
