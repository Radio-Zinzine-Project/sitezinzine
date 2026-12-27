<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DiffusionDraft;
use App\Entity\GridSlotArbitration;
use App\Entity\ProgrammationRule;
use App\Entity\ProgrammationRuleSlot;
use App\Repository\DiffusionRepository;
use App\Service\GridAssignmentService;
use App\Service\GridManualValidationService;
use App\Service\GridPublicationService;
use App\Service\GridUnpublicationService;
use App\Service\GridViewBuilder;
use App\Service\GridWeekProtection;
use App\Service\GridWeekValidation;
use App\Tests\Support\FunctionalTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;

final class GridManualValidationTest extends FunctionalTestCase
{
    private const WEEK = '2099-08-04';

    public static function datedRebroadcastCommands(): iterable
    {
        yield 'F-R01 régulière depuis A' => ['regular-rebroadcasts', 'proofA', 'ROLE_ADMIN', false];
        yield 'F-R02 régulière vers B' => ['regular-rebroadcasts', 'validatedB', 'ROLE_SUPER_ADMIN', true];
        yield 'F-R03 manuelle depuis A' => ['rebroadcasts', 'publishedA', 'ROLE_SUPER_ADMIN', false];
        yield 'F-R04 manuelle vers B' => ['rebroadcasts', 'validatedB', 'ROLE_ADMIN', true];
        yield 'P-T03c échec de republication en B' => ['rebroadcasts', 'validatedB', 'ROLE_ADMIN', true, true];
        yield 'F-R05 individuelle en B' => ['single', 'proofB', 'ROLE_ADMIN', false];
        yield 'F-R06 rediffusions depuis A' => ['rebroadcasts-delete', 'proofA', 'ROLE_SUPER_ADMIN', false];
        yield 'F-R07 groupe depuis A' => ['group', 'validatedB', 'ROLE_ADMIN', true];
        yield 'F-R08 parc régulier vers B' => ['regular-place', 'proofB', 'ROLE_ADMIN', false];
        yield 'F-R09 parc manuel vers B' => ['place', 'publishedB', 'ROLE_SUPER_ADMIN', false];
        yield 'F-R10 parc manuel depuis A validée' => ['place', 'validatedA', 'ROLE_ADMIN', true];
    }

    /** @dataProvider datedRebroadcastCommands */
    public function testDatedRebroadcastCommand(string $action, string $lock, string $role, bool $allowed, bool $failPublication = false): void
    {
        $db = $this->entityManager->getConnection();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $db->fetchOne('SELECT DATABASE()'));
        $this->client->loginUser($this->createUser($role));
        $services = static::getContainer();
        $b = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $a = $b->modify('-7 days');
        $origin = $a->setTime(10, 0);
        $targets = [self::WEEK.' 14:00:00', self::WEEK.' 16:00:00'];
        $category = $this->createCategory();
        $emission = $this->createEmission('Passages', null, $category);
        $slot = null;
        if (str_starts_with($action, 'regular-')) {
            $rule = (new ProgrammationRule())->setCategory($category)->setRuleNumber(1)
                ->setValidFrom($a)->setValidUntil($b->modify('+6 days'))->setHasAdditionalRebroadcast(true);
            $slot = (new ProgrammationRuleSlot())->setDayOfWeek(2)->setStartTime($origin)
                ->setDurationMinutes(60)->setBroadcastRank(1);
            $rule->addSlot($slot);
            $this->entityManager->persist($rule);
            $this->entityManager->persist($slot);
            $this->entityManager->flush();
            self::assertTrue($services->get(GridAssignmentService::class)->assign($slot, $emission, $origin));
        } else {
            $this->client->request('POST', '/admin/grid-drafts/manual', [
                'emissionId' => $emission->getId(), 'startsAt' => $origin->format('Y-m-d H:i:s'),
                'draftType' => DiffusionDraft::TYPE_MANUAL_SPECIAL, 'durationMinutes' => 60,
            ]);
            self::assertResponseIsSuccessful();
        }
        $first = $this->entityManager->getRepository(DiffusionDraft::class)->findOneBy(['emission' => $emission]);
        self::assertInstanceOf(DiffusionDraft::class, $first);
        $group = $first->getAssignmentGroupKey();
        $delete = in_array($action, ['single', 'rebroadcasts-delete', 'group'], true);
        $place = str_ends_with($action, 'place');
        if ($delete) {
            $this->client->jsonRequest('POST', '/admin/grid-drafts/rebroadcasts', [
                'draftId' => $first->getId(), 'rebroadcasts' => [$a->format('Y-m-d').' 15:00:00', $targets[0]],
            ]);
            self::assertResponseIsSuccessful();
        } elseif (in_array($lock, ['publishedB', 'validatedB'], true)) {
            $this->addManual($b->setTime(18, 0));
            $this->entityManager->flush();
        }

        $locked = str_ends_with($lock, 'A') ? $a : $b;
        $publish = $services->get(GridPublicationService::class)->publishWeek(...);
        if (str_starts_with($lock, 'validated')) {
            $services->get(GridWeekValidation::class)->changeManually($locked, true, $publish);
        } elseif (str_starts_with($lock, 'published')) {
            $publish($locked);
        } else {
            $db->insert('grid_week_validation', ['week_start' => $locked->format('Y-m-d'), 'validated' => 1, 'manual_revision' => 7]);
        }

        $snapshot = function () use ($db, $a, $b, $emission, $slot): array {
            $state = $this->snapshot($b);
            $state['proofA'] = $db->fetchNumeric('SELECT validated, manual_revision FROM grid_week_validation WHERE week_start = ?', [$a->format('Y-m-d')]);
            $state['pending'] = $db->fetchAllAssociative('SELECT * FROM pending_rebroadcast WHERE emission_id = ? ORDER BY id', [$emission->getId()]);
            if ($slot) {
                $state['arbitrations'] = $db->fetchAllAssociative('SELECT * FROM grid_slot_arbitration WHERE slot_id = ? ORDER BY id', [$slot->getId()]);
            }

            return $state;
        };
        $this->entityManager->clear();
        $before = $snapshot();
        self::assertSame($locked === $a, $this->protectedWeek($a));
        self::assertSame($locked === $b, $this->protectedWeek($b));
        self::assertCount(str_starts_with($lock, 'proof') ? 0 : 1, $before['published']);
        self::assertSame(str_starts_with($lock, 'published') ? [] : [1, str_starts_with($lock, 'proof') ? 7 : 1],
            array_map('intval', $before[$locked === $a ? 'proofA' : 'proof'] ?: []));
        $members = static fn (array $state) => array_values(array_filter($state['drafts'],
            static fn ($row) => $row['assignment_group_key'] === $group));
        $drafts = $members($before);
        self::assertCount($delete ? 3 : 1, $drafts);
        self::assertSame($origin->format('Y-m-d H:i:s'), $drafts[0]['horaire_diffusion']);
        if ($place) {
            self::assertCount(1, $before['pending']);
            $pendingId = $before['pending'][0]['id'];
            $url = '/admin/pending-rebroadcasts/'.$pendingId.'/place';
            $payload = ['startsAt' => $targets[0]];
        } elseif ($delete) {
            $url = '/admin/grid-drafts/delete';
            $selected = 'single' === $action ? $drafts[2] : $drafts[0];
            self::assertSame('single' === $action ? $targets[0] : $origin->format('Y-m-d H:i:s'), $selected['horaire_diffusion']);
            $payload = ['draftId' => $selected['id'], 'deleteMode' => 'rebroadcasts-delete' === $action ? 'rebroadcasts' : $action];
        } else {
            $url = '/admin/grid-drafts/'.$action;
            $payload = ['draftId' => $first->getId(), 'rebroadcasts' => $targets];
        }
        if ($failPublication) {
            $listener = new class {
                public function onFlush(\Doctrine\ORM\Event\OnFlushEventArgs $event): void
                {
                    foreach ($event->getObjectManager()->getUnitOfWork()->getScheduledEntityInsertions() as $entity) {
                        if ($entity instanceof \App\Entity\Diffusion) {
                            throw new \RuntimeException('Échec simulé de republication en B');
                        }
                    }
                }
            };
            $events = $this->entityManager->getEventManager();
            $events->addEventListener([\Doctrine\ORM\Events::onFlush], $listener);
            $this->client->catchExceptions(false);
            try {
                $this->client->jsonRequest('POST', $url, $payload);
                self::fail('La republication aurait dû échouer.');
            } catch (\RuntimeException $exception) {
                self::assertSame('Échec simulé de republication en B', $exception->getMessage());
            } finally {
                $events->removeEventListener([\Doctrine\ORM\Events::onFlush], $listener);
            }
            self::assertSame($before, $snapshot());

            return;
        }
        $this->client->jsonRequest('POST', $url, $payload);
        $response = $this->client->getResponse();
        $json = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->entityManager->clear();
        $after = $snapshot();
        self::assertTrue($db->isTransactionActive());
        if (!$allowed) {
            ksort($json);
            self::assertSame([409, [
                'error' => 'Cette semaine est protégée et ne peut pas être modifiée.', 'success' => false,
            ], $before], [$response->getStatusCode(), $json, $after]);

            return;
        }

        self::assertSame([200, true], [$response->getStatusCode(), $json['success']]);
        if ($delete) {
            self::assertSame(3, $json['deletedCount']);
            self::assertSame([], $members($after));
        } else {
            self::assertSame($place ? [$targets[0]] : $targets, array_column(array_slice($members($after), 1), 'horaire_diffusion'));
            if ($place) {
                self::assertNotContains($pendingId, array_column($after['pending'], 'id'));
            } else {
                self::assertSame(2, $json['createdCount']);
            }
        }

        self::assertSame($before['proofA'], $after['proofA']);
        self::assertSame($before['proof'], $after['proof']);
        if ($place) {
            self::assertSame($before['published'], $after['published']);
            self::assertSame($before['diffusions'], $after['diffusions']);
            self::assertSame($before['published'][0]['id'], $members($after)[0]['published_diffusion_id']);
            self::assertFalse($this->protectedWeek($b));

            return;
        }

        self::assertFalse($this->protectedWeek($a));
        if ($delete) {
            self::assertSame([], $after['published']);
            self::assertTrue($this->protectedWeek($b));

            return;
        }

        self::assertSame($before['arbitrations'] ?? [], $after['arbitrations'] ?? []);
        self::assertSame([1, 2, 3], array_column($members($after), 'nombre_diffusion'));
        $this->assertPublishedSchedule($after, [...$targets, self::WEEK.' 18:00:00']);
    }

    private function assertPublishedSchedule(array $state, array $expected): void
    {
        $published = array_filter($state['diffusions'], static fn ($row) => 'published' === $row['publication_status']);
        $times = array_column($published, 'horaire_diffusion');
        sort($times);
        $byId = array_column($published, null, 'id');
        $linked = [];
        $statuses = [];
        $wanted = [];
        foreach ($state['drafts'] as $draft) {
            $time = $draft['horaire_diffusion'];
            $statuses[$time] = $draft['publication_status'];
            $wanted[$time] = in_array($time, $expected, true) ? DiffusionDraft::STATUS_PUBLISHED : DiffusionDraft::STATUS_DRAFT;
            $id = $draft['published_diffusion_id'];
            if (!isset($byId[$id])) {
                continue;
            }
            $linked[] = $byId[$id]['horaire_diffusion'];
            if (!in_array($time, $expected, true)) {
                continue;
            }
            foreach (['emission_id', 'horaire_diffusion', 'ends_at', 'duration_minutes', 'assignment_group_key', 'nombre_diffusion'] as $field) {
                self::assertSame($draft[$field], $byId[$id][$field], $field);
            }
        }
        sort($linked);
        self::assertSame(['published' => $expected, 'linked' => $expected, 'drafts' => $wanted],
            ['published' => $times, 'linked' => $linked, 'drafts' => $statuses]);
    }

    public static function arbitrationSources(): iterable
    {
        yield 'E-R01 preuve' => ['reschedule-week', 'proof', 'ROLE_ADMIN'];
        yield 'E-R02 publication' => ['reschedule-custom', 'published', 'ROLE_SUPER_ADMIN'];
        yield 'E-R03 preuve' => ['cancel-occurrence', 'proof', 'ROLE_SUPER_ADMIN'];
        yield 'E-R04 depuis la projection B publiée' => ['clear-reschedule', 'published', 'ROLE_ADMIN'];
        yield 'E-R05 annulation avec preuve' => ['restore-occurrence', 'proof', 'ROLE_ADMIN'];
        yield 'E-R07 depuis la projection B libre, A protégée' => ['clear-reschedule', 'origin', 'ROLE_SUPER_ADMIN'];
        yield 'E-R06/E-R09 depuis le créneau restaurable A, B validée' => ['restore-occurrence', 'return', 'ROLE_ADMIN'];
    }

    /** @dataProvider arbitrationSources */
    public function testArbitrationUsesInterventionWeek(string $action, string $case, string $role): void
    {
        $db = $this->entityManager->getConnection();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $db->fetchOne('SELECT DATABASE()'));
        $this->client->loginUser($this->createUser($role));
        $b = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $a = $b->modify('-7 days');
        $origin = $a->setTime(10, 0);
        $fromOrigin = 'return' === $case;
        $moved = 'clear-reschedule' === $action || $fromOrigin;
        $cancelled = 'restore-occurrence' === $action && !$fromOrigin;
        $effective = $moved ? $b->setTime(12, 0) : $origin;
        $category = $this->createCategory();
        $rule = (new ProgrammationRule())->setCategory($category)->setRuleNumber(1)
            ->setValidFrom($a)->setValidUntil($b->modify('+6 days'));
        $slot = (new ProgrammationRuleSlot())->setDayOfWeek(2)->setStartTime($origin)
            ->setDurationMinutes(15)->setBroadcastRank(1);
        $rule->addSlot($slot);
        $this->entityManager->persist($rule);
        $this->entityManager->persist($slot);
        if (($moved && !$fromOrigin) || $cancelled) {
            $this->arbitrate($slot, $origin, $cancelled ? null : $effective);
        }
        $emission = $cancelled ? null : $this->createEmission('Arbitrage', null, $category)->setDuree(15);
        $this->entityManager->flush();
        $services = static::getContainer();
        if ($emission) {
            self::assertTrue($services->get(GridAssignmentService::class)->assign($slot, $emission, $origin));
        }
        if ($fromOrigin) {
            $this->client->request('POST', '/admin/grille/reschedule-custom', [
                'slotId' => $slot->getId(), 'startsAt' => $origin->format('Y-m-d H:i:s'),
                'newDate' => self::WEEK, 'newTime' => '12:00', 'rebroadcastStrategy' => 'keep',
                'rebroadcastTargets' => '[]',
            ]);
            self::assertResponseIsSuccessful();
            $this->entityManager->clear();
            // A doit conserver un programme publiable après le déplacement vers B.
            $this->addManual($a->setTime(16, 0));
            $this->addManual($b->setTime(18, 0), $this->marker.'_B');
            $this->entityManager->flush();
            $validation = $services->get(GridWeekValidation::class);
            $publish = $services->get(GridPublicationService::class)->publishWeek(...);
            $validation->changeManually($a, true, $publish);
            $validation->changeManually($b, true, $publish);
            foreach ([$a, $b] as $week) {
                self::assertTrue($validation->isManuallyValidated($week));
            }
            $validation->changeManually($a, false, $services->get(GridUnpublicationService::class)->unpublishWeek(...));
        } elseif ('published' === $case) {
            $services->get(GridPublicationService::class)->publishWeek($moved ? $b : $a);
        } else {
            $db->insert('grid_week_validation', [
                'week_start' => $a->format('Y-m-d'), 'validated' => 1, 'manual_revision' => 7,
            ]);
        }

        $snapshot = function () use ($db, $a, $b, $slot, $emission): array {
            $state = $this->snapshot($b);
            $state['proofA'] = $db->fetchNumeric('SELECT validated, manual_revision FROM grid_week_validation WHERE week_start = ?', [$a->format('Y-m-d')]);
            $state['arbitrations'] = $db->fetchAllAssociative('SELECT * FROM grid_slot_arbitration WHERE slot_id = ? ORDER BY id', [$slot->getId()]);
            if ($emission) {
                $state['pending'] = $db->fetchAllAssociative('SELECT * FROM pending_rebroadcast WHERE emission_id = ? ORDER BY id', [$emission->getId()]);
            }

            return $state;
        };
        $this->entityManager->clear();
        $before = $snapshot();
        self::assertSame(!$moved || 'origin' === $case, $this->protectedWeek($a));
        self::assertSame($moved && 'origin' !== $case, $this->protectedWeek($b));
        if ($fromOrigin) {
            self::assertSame([0, 2], array_map('intval', $before['proofA']));
            self::assertSame([1, 1], array_map('intval', $before['proof']));
        } else {
            self::assertSame('published' === $case ? [] : [1, 7], array_map('intval', $before['proofA'] ?: []));
            self::assertFalse($before['proof']);
        }
        self::assertCount((int) ($moved || $cancelled), $before['arbitrations']);
        self::assertCount($fromOrigin ? 3 : (int) !$cancelled, $before['drafts']);
        if (!$cancelled) {
            self::assertSame($origin->format('Y-m-d H:i:s'), $before['drafts'][0]['horaire_diffusion']);
        }
        if ($moved || $cancelled) {
            $decision = $before['arbitrations'][0];
            self::assertSame($origin->format('Y-m-d H:i:s'), $decision['original_starts_at']);
            self::assertSame($cancelled ? GridSlotArbitration::ACTION_CANCEL : GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM, $decision['action']);
            self::assertSame($cancelled ? null : $effective->format('Y-m-d H:i:s'), $decision['rescheduled_starts_at']);
        }
        $published = 'published' === $case || $fromOrigin;
        self::assertCount($fromOrigin ? 2 : (int) $published, $before['published']);
        if ($published) {
            $diffusion = array_column($before['diffusions'], null, 'id')[$before['published'][0]['id']];
            self::assertSame($effective->format('Y-m-d H:i:s'), $diffusion['horaire_diffusion']);
            self::assertSame($before['published'][0]['id'], $before['drafts'][0]['published_diffusion_id']);
        }

        $segment = function (\DateTimeImmutable $week, \DateTimeImmutable $start) use ($services, $slot): array {
            $grid = $services->get(GridViewBuilder::class)->build($week, $week->modify('+7 days'));
            $rows = array_filter(array_merge(...$grid['daySegments']), static fn ($row) =>
                $row['slotId'] === $slot->getId() && $row['startsAt'] === $start->format('Y-m-d H:i:s'));
            self::assertCount(1, $rows);

            return reset($rows);
        };
        $params = ['slotId' => $slot->getId(), ($moved || $cancelled ? 'originalStartsAt' : 'startsAt') => $origin->format('Y-m-d H:i:s')];
        if ($fromOrigin || 'origin' === $case) {
            $row = $fromOrigin ? $segment($a, $origin) : $segment($b, $effective);
            self::assertTrue($row[$fromOrigin ? 'isRescheduledOrigin' : 'isProjectedOverride']);
            self::assertSame($params['originalStartsAt'], ($row['originalStartsAt'] ?? null) ?: $row['startsAt']);
            $params['restoreLinkedRebroadcasts'] = '0';
        }
        $params += match ($action) {
            'reschedule-week' => ['direction' => 'next'],
            'reschedule-custom' => ['newDate' => self::WEEK, 'newTime' => '13:00'],
            default => [],
        };
        $this->client->request('POST', '/admin/grille/'.$action, $params);
        $response = $this->client->getResponse();
        $json = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->entityManager->clear();
        $after = $snapshot();
        self::assertTrue($db->isTransactionActive());
        if ($fromOrigin) {
            self::assertSame([200, true, []], [$response->getStatusCode(), $json['success'], $after['arbitrations']]);
            $restored = $segment($a, $origin);
            self::assertFalse($restored['isRescheduledOrigin'] ?? false);
            self::assertSame($emission->getId(), $restored['emissionId']);
            self::assertSame($before['proofA'], $after['proofA']);
            self::assertSame($before['proof'], $after['proof']);
            self::assertFalse($this->protectedWeek($a));
            self::assertSame('18:00:00', $before['published'][1]['time']);
            $this->assertPublishedSchedule($after, [self::WEEK.' 18:00:00']);

            return;
        }
        if ('origin' === $case) {
            self::assertSame([200, true, []], [$response->getStatusCode(), $json['success'], $after['arbitrations']]);

            return;
        }

        ksort($json);
        self::assertSame([409, [
            'error' => 'Cette semaine est protégée et ne peut pas être modifiée.', 'success' => false,
        ], $before], [$response->getStatusCode(), $json, $after]);
    }

    public static function manualMoveSources(): iterable
    {
        yield 'D-R01/D-R06 lundi avec preuve' => ['monday', 'ROLE_ADMIN'];
        yield 'D-R02 publication seule' => ['published', 'ROLE_SUPER_ADMIN'];
        yield 'D-R07 mardi libre' => ['tuesday', 'ROLE_ADMIN'];
    }

    /** @dataProvider manualMoveSources */
    public function testMoveUsesPersistedSourceWeek(string $case, string $role): void
    {
        $db = $this->entityManager->getConnection();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $db->fetchOne('SELECT DATABASE()'));
        $this->client->loginUser($this->createUser($role));
        $b = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $a = $b->modify('-7 days');
        $origin = match ($case) {
            'monday' => $b->modify('-15 minutes'),
            'published' => $a->setTime(10, 0),
            'tuesday' => $b,
        };
        $draft = (new DiffusionDraft())->setEmission($this->createEmission('Déplacement')->setDuree(15))
            ->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)->setNombreDiffusion(1)
            ->setAssignmentGroupKey($this->marker)->setSchedule($origin, 15);
        $this->entityManager->persist($draft);
        $this->entityManager->flush();
        if ('published' === $case) {
            static::getContainer()->get(GridPublicationService::class)->publishWeek($a);
        } else {
            $db->insert('grid_week_validation', [
                'week_start' => $a->format('Y-m-d'), 'validated' => 1, 'manual_revision' => 7,
            ]);
        }

        $snapshot = function () use ($db, $a, $b): array {
            return $this->snapshot($b) + ['proofA' => $db->fetchNumeric(
                'SELECT validated, manual_revision FROM grid_week_validation WHERE week_start = ?',
                [$a->format('Y-m-d')]
            )];
        };
        $this->entityManager->clear();
        $before = $snapshot();
        self::assertTrue($this->protectedWeek($a));
        self::assertFalse($this->protectedWeek($b));
        self::assertCount(1, $before['drafts']);
        self::assertSame($origin->format('Y-m-d H:i:s'), $before['drafts'][0]['horaire_diffusion']);
        if ('published' === $case) {
            self::assertFalse($before['proofA']);
            self::assertCount(1, $before['published']);
            self::assertSame($before['published'][0]['id'], $before['drafts'][0]['published_diffusion_id']);
        } else {
            self::assertSame([1, 7], array_map('intval', $before['proofA']));
            self::assertSame([], $before['published']);
        }

        $target = $b->setTime(10, 0)->format('Y-m-d H:i:s');
        $this->client->request('POST', '/admin/grid-drafts/move', ['draftId' => $draft->getId(), 'startsAt' => $target]);
        $response = $this->client->getResponse();
        $json = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->entityManager->clear();
        $after = $snapshot();
        self::assertTrue($db->isTransactionActive());
        if ('tuesday' === $case) {
            self::assertSame([200, true], [$response->getStatusCode(), $json['success']]);
            $before['drafts'][0]['horaire_diffusion'] = $target;
            $before['drafts'][0]['ends_at'] = $b->setTime(10, 15)->format('Y-m-d H:i:s');
            unset($before['drafts'][0]['updated_at'], $after['drafts'][0]['updated_at']);
            self::assertSame($before, $after);

            return;
        }

        ksort($json);
        self::assertSame([409, [
            'error' => 'Cette semaine est protégée et ne peut pas être modifiée.', 'success' => false,
        ], $before], [$response->getStatusCode(), $json, $after]);
    }

    public static function creationCommands(): iterable
    {
        yield 'C-R01 direct, preuve seule' => ['regular', 'proof', 'ROLE_ADMIN'];
        yield 'C-R02 destination protégée' => ['regular', 'destination', 'ROLE_SUPER_ADMIN'];
        yield 'C-R03 origine protégée' => ['regular', 'origin', 'ROLE_ADMIN'];
        yield 'C-R04 / C-R10 lundi 23h45' => ['manual', 'monday', 'ROLE_ADMIN'];
        yield 'C-R05 publication seule' => ['manual', 'published', 'ROLE_SUPER_ADMIN'];
        yield 'C-R06 / C-R10 mardi 00h00' => ['manual', 'tuesday', 'ROLE_ADMIN'];
        yield 'C-R07 direct manuel protégé' => ['live', 'proof', 'ROLE_SUPER_ADMIN'];
        yield 'C-R08 direct manuel libre' => ['live', 'free', 'ROLE_ADMIN'];
        yield 'C-R09 origine incohérente' => ['regular', 'mismatch', 'ROLE_ADMIN'];
        yield 'C-R11 occupation incompatible' => ['live', 'occupied', 'ROLE_ADMIN'];
        yield 'C-R12 direct sur R2' => ['regular', 'second', 'ROLE_ADMIN'];
    }

    /** @dataProvider creationCommands */
    public function testCreationUsesEffectiveWeek(string $kind, string $case, string $role): void
    {
        $db = $this->entityManager->getConnection();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $db->fetchOne('SELECT DATABASE()'));
        $this->client->loginUser($this->createUser($role));
        $b = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $a = $b->modify('-7 days');
        $origin = match ($case) {
            'monday' => $b->modify('-15 minutes'),
            'tuesday' => $b,
            default => $a->setTime(10, 0),
        };
        $moved = in_array($case, ['destination', 'origin', 'mismatch'], true);
        $effective = $moved ? $b->setTime(12, 0) : $origin;
        $category = $this->createCategory();
        $slot = null;
        $params = ['startsAt' => ('mismatch' === $case ? $origin->modify('+15 minutes') : $origin)->format('Y-m-d H:i:s')];
        if ('regular' === $kind) {
            $url = '/admin/grille/create-live';
            $rule = (new ProgrammationRule())->setCategory($category)->setRuleNumber(1)
                ->setValidFrom($a)->setValidUntil($b->modify('+6 days'));
            $slot = (new ProgrammationRuleSlot())->setDayOfWeek(2)->setStartTime($origin)
                ->setDurationMinutes(30)->setBroadcastRank(1)->setWeekOffset(0);
            $rule->addSlot($slot);
            $this->entityManager->persist($rule);
            $this->entityManager->persist($slot);
            if ('second' === $case) {
                $origin = $a->setTime(14, 0);
                $slot = (new ProgrammationRuleSlot())->setDayOfWeek(2)->setStartTime($origin)
                    ->setDurationMinutes(30)->setBroadcastRank(2)->setWeekOffset(0);
                $rule->addSlot($slot);
                $this->entityManager->persist($slot);
                $params['startsAt'] = $origin->format('Y-m-d H:i:s');
            }
            if ($moved) {
                $this->arbitrate($slot, $origin, $effective);
            }
            $this->entityManager->flush();
            $params['slotId'] = $slot->getId();
        } elseif ('manual' === $kind) {
            $url = '/admin/grid-drafts/manual';
            $params['emissionId'] = $this->createEmission('Placement', null, $category)->getId();
            $params['draftType'] = DiffusionDraft::TYPE_MANUAL_SPECIAL;
            $params['durationMinutes'] = 15;
        } else {
            $url = '/admin/grid-drafts/manual-live';
            $params['categoryId'] = $category->getId();
        }

        if ('occupied' === $case) {
            $this->addManual($origin);
            $this->entityManager->flush();
        } elseif ('published' === $case) {
            $this->addManual($a->setTime(16, 0));
            $this->entityManager->flush();
            static::getContainer()->get(GridPublicationService::class)->publishWeek($a);
        } elseif (!in_array($case, ['free', 'second'], true)) {
            $locked = in_array($case, ['destination', 'mismatch'], true) ? $b : $a;
            $db->insert('grid_week_validation', ['week_start' => $locked->format('Y-m-d'), 'validated' => 1, 'manual_revision' => 7]);
        }
        $this->entityManager->clear();
        // La catégorie propre au test permet aussi de trouver une fiche sans aucun draft.
        $snapshot = function () use ($db, $category, $slot, $a, $b): array {
            $state = $this->snapshot($b);
            $state['proofA'] = $db->fetchNumeric('SELECT validated, manual_revision FROM grid_week_validation WHERE week_start = ?', [$a->format('Y-m-d')]);
            $state['emissions'] = $db->fetchAllAssociative('SELECT * FROM emission WHERE categorie_id = ? ORDER BY id', [$category->getId()]);
            $state['pending'] = $db->fetchAllAssociative('SELECT * FROM pending_rebroadcast WHERE emission_id IN
                (SELECT id FROM emission WHERE categorie_id = ?) ORDER BY id', [$category->getId()]);
            $state['arbitrations'] = $slot ? $db->fetchAllAssociative('SELECT * FROM grid_slot_arbitration WHERE slot_id = ? ORDER BY id', [$slot->getId()]) : [];

            return $state;
        };
        $before = $snapshot();
        self::assertCount((int) ('manual' === $kind), $before['emissions']);
        self::assertCount((int) ('published' === $case), $before['published']);
        self::assertCount((int) in_array($case, ['published', 'occupied'], true), $before['drafts']);
        self::assertSame([], $before['pending']);
        self::assertCount((int) $moved, $before['arbitrations']);
        if ($moved) {
            self::assertSame($origin->format('Y-m-d H:i:s'), $before['arbitrations'][0]['original_starts_at']);
            self::assertSame($effective->format('Y-m-d H:i:s'), $before['arbitrations'][0]['rescheduled_starts_at']);
        }
        self::assertSame(!in_array($case, ['destination', 'mismatch', 'free', 'occupied', 'second'], true), $this->protectedWeek($a));
        self::assertSame(in_array($case, ['destination', 'mismatch'], true), $this->protectedWeek($b));
        if ('published' === $case) {
            self::assertFalse($before['proofA']);
            self::assertSame('16:00:00', $before['published'][0]['time']);
        }

        $this->client->request('POST', $url, $params);
        $response = $this->client->getResponse();
        $json = json_decode($response->getContent(), true);
        $this->entityManager->clear();
        $after = $snapshot();
        self::assertTrue($db->isTransactionActive());
        if (!in_array($case, ['origin', 'tuesday', 'free'], true)) {
            $changed = [];
            foreach ($before as $key => $rows) {
                if ($rows !== $after[$key]) {
                    $changed[] = $key;
                }
            }
            $expected = 'mismatch' === $case ? ['error' => 'Créneau invalide']
                : ['error' => 'Cette semaine est protégée et ne peut pas être modifiée.', 'success' => false];
            if ('occupied' === $case) {
                $existing = $before['drafts'][0];
                $expected = ['conflict' => true, 'conflicts' => [[
                    'id' => $existing['id'], 'startsAt' => $params['startsAt'], 'endsAt' => $existing['ends_at'],
                    'emissionTitle' => 'Manuelle', 'draftType' => DiffusionDraft::TYPE_MANUAL_SPECIAL, 'nombreDiffusion' => 1,
                ]], 'error' => 'Ce créneau chevauche déjà une programmation existante.', 'success' => false];
            } elseif ('second' === $case) {
                $expected = ['error' => 'L’affectation doit se faire sur la première diffusion. Les rediffusions sont générées automatiquement.'];
            }
            if (is_array($json)) {
                ksort($json);
            }
            $fields = array_flip(['id', 'titre', 'duree', 'auto_generated_for_slot_id', 'auto_generated_for_starts_at',
                'emission_id', 'draft_type', 'horaire_diffusion', 'duration_minutes', 'assignment_group_key', 'nombre_diffusion']);
            $details = [];
            foreach (['emissions', 'drafts', 'pending'] as $key) {
                $details[$key] = array_map(static fn ($row) => array_intersect_key($row, $fields), $after[$key]);
            }
            self::assertSame([in_array($case, ['mismatch', 'second'], true) ? 400 : 409, $expected, []], [$response->getStatusCode(), $json, $changed],
                date_default_timezone_get().' '.$params['startsAt'].' '.json_encode($details, JSON_UNESCAPED_UNICODE));

            return;
        }

        self::assertSame(200, $response->getStatusCode(), $response->getContent());
        self::assertTrue($json['success']);
        foreach (['proofA', 'proof', 'arbitrations', 'diffusions', 'published'] as $key) {
            self::assertSame($before[$key], $after[$key]);
        }
        self::assertCount(1, $after['emissions']);
        self::assertCount(1, $after['drafts']);
        $emission = $after['emissions'][0];
        $draft = $after['drafts'][0];
        self::assertSame($emission['id'], $draft['emission_id']);
        self::assertSame($json['emissionId'], (int) $emission['id']);
        self::assertSame($origin->format('Y-m-d H:i:s'), $draft['horaire_diffusion']);
        self::assertSame(1, (int) $draft['nombre_diffusion']);
        self::assertSame($slot?->getId(), $draft['slot_id']);
        self::assertSame(match ($kind) {
            'manual' => DiffusionDraft::TYPE_MANUAL_SPECIAL,
            'regular' => DiffusionDraft::TYPE_REGULAR,
            'live' => DiffusionDraft::TYPE_MANUAL_LIVE,
        }, $draft['draft_type']);
        $duration = match ($kind) { 'regular' => 30, 'manual' => 15, 'live' => 60 };
        self::assertSame($duration, (int) $draft['duration_minutes']);
        $group = $slot ? sprintf('rule_%d_origin_%s', $rule->getId(), $origin->format('Ymd_Hi')) : 'manual_'.$draft['id'];
        self::assertSame($group, $draft['assignment_group_key']);
        if ('manual' === $kind) {
            self::assertSame($before['emissions'], $after['emissions']);
            self::assertSame([$group], array_column($after['pending'], 'assignment_group_key'));
        } else {
            self::assertSame([], $after['pending']);
            self::assertSame(1, (int) $emission['is_auto_generated']);
            self::assertSame($slot?->getId(), $emission['auto_generated_for_slot_id']);
            self::assertSame($params['startsAt'], $emission['auto_generated_for_starts_at']);
            self::assertSame($duration, (int) $emission['duree']);
        }
    }

    public static function regularCommands(): iterable
    {
        // Scénario, commande, rôle. A précède B dans la même fenêtre de deux semaines.
        yield 'B-R01 preuve seule' => ['empty', 'assign', 'ROLE_ADMIN'];
        yield 'B-R02 publication technique' => ['published', 'remove', 'ROLE_SUPER_ADMIN'];
        yield 'B-R03 libre' => ['free', 'assign', 'ROLE_ADMIN'];
        yield 'B-R04 propagation vers B' => ['group', 'remove', 'ROLE_ADMIN'];
        yield 'P-R04 conflit effectif en B' => ['conflict', 'assign', 'ROLE_ADMIN'];
        yield 'B-R05 origine protégée' => ['origin', 'assign', 'ROLE_SUPER_ADMIN'];
        yield 'B-R06 remplacement déplacé' => ['effective', 'assign', 'ROLE_SUPER_ADMIN'];
        yield 'B-R06 retrait déplacé' => ['effective', 'remove', 'ROLE_ADMIN'];
        yield 'B-R07 lundi 23h45' => ['monday', 'assign', 'ROLE_ADMIN'];
        yield 'B-R07 mardi 00h00' => ['tuesday', 'assign', 'ROLE_ADMIN'];
        yield 'B-R08 origine incohérente' => ['mismatch', 'assign', 'ROLE_ADMIN'];
        yield 'Validation et publication' => ['validated', 'assign', 'ROLE_ADMIN'];
        yield 'RM19 historique sans draft' => ['history', 'assign', 'ROLE_ADMIN'];
    }

    /** @dataProvider regularCommands */
    public function testRegularCommandUsesEffectiveWeek(string $case, string $action, string $role): void
    {
        $db = $this->entityManager->getConnection();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $db->fetchOne('SELECT DATABASE()'));
        $this->client->loginUser($this->createUser($role));
        $b = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $a = $b->modify('-7 days');
        $origin = match ($case) {
            'monday' => $b->modify('-15 minutes'),
            'tuesday' => $b,
            default => $a->setTime(10, 0),
        };
        $moved = in_array($case, ['origin', 'effective', 'mismatch'], true);
        $effective = $moved ? $b->setTime(12, 0) : $origin;
        $category = $this->createCategory();
        $rule = (new ProgrammationRule())->setCategory($category)->setRuleNumber(1)
            ->setValidFrom($a)->setValidUntil($b->modify('+6 days'));
        $this->entityManager->persist($rule);
        $slot = (new ProgrammationRuleSlot())->setDayOfWeek((int) $origin->format('N'))
            ->setStartTime($origin)->setDurationMinutes(15)->setBroadcastRank(1);
        $rule->addSlot($slot);
        $this->entityManager->persist($slot);
        if (in_array($case, ['group', 'conflict'], true)) {
            $second = (new ProgrammationRuleSlot())->setDayOfWeek(4)->setStartTime($b->setTime(14, 0))
                ->setDurationMinutes(15)->setBroadcastRank(2)->setWeekOffset(1);
            $rule->addSlot($second);
            $this->entityManager->persist($second);
        }
        if ($moved) {
            $this->arbitrate($slot, $origin, $effective);
        }
        $old = $this->createEmission('Initiale', null, $category)->setDuree(15);
        $new = $this->createEmission('Nouvelle', null, $category)->setDuree('conflict' === $case ? 60 : 15);
        $this->entityManager->flush();
        $services = static::getContainer();
        $publication = $services->get(GridPublicationService::class);
        $validation = $services->get(GridWeekValidation::class);
        $snapshot = function () use ($db, $a, $b, $slot, $old, $new): array {
            $state = $this->snapshot($b);
            $state['proofA'] = $db->fetchNumeric('SELECT validated, manual_revision FROM grid_week_validation WHERE week_start = ?', [$a->format('Y-m-d')]);
            $state['arbitrations'] = $db->fetchAllAssociative('SELECT * FROM grid_slot_arbitration WHERE slot_id = ? ORDER BY id', [$slot->getId()]);
            // Les propositions restent observables après disparition du dernier draft.
            $state['pending'] = $db->fetchAllAssociative('SELECT * FROM pending_rebroadcast WHERE emission_id IN (?, ?) ORDER BY id', [$old->getId(), $new->getId()]);

            return $state;
        };
        $initial = $snapshot();
        self::assertSame([false, false, [], []], [$initial['proofA'], $initial['proof'], $initial['drafts'], $initial['diffusions']]);
        $assigned = $moved || in_array($case, ['published', 'validated', 'group', 'history', 'conflict'], true);
        if ($assigned) {
            self::assertTrue($services->get(GridAssignmentService::class)->assign($slot, $old, $origin));
        }
        if ('conflict' === $case) {
            $repeat = $b->modify('+2 days')->setTime(14, 0);
            $this->addManual($repeat->modify('+30 minutes'));
            $this->entityManager->flush();
            $grid = $services->get(GridViewBuilder::class);
            self::assertFalse($grid->hasDraftConflicts($b));
            $services->get(GridManualValidationService::class)->validateWeek($b);
            $this->entityManager->clear();
            $before = $snapshot();
            self::assertFalse($this->protectedWeek($a));
            self::assertTrue($this->protectedWeek($b));
            self::assertTrue($validation->isManuallyValidated($b));
            self::assertSame(['14:00:00', '14:30:00'], array_column($before['published'], 'time'));
            $initialBySlot = array_column($before['drafts'], null, 'slot_id');
            self::assertSame($repeat->modify('+15 minutes')->format('Y-m-d H:i:s'), $initialBySlot[$second->getId()]['ends_at']);
            $this->client->request('POST', '/admin/grille/assign', [
                'slotId' => $slot->getId(), 'startsAt' => $origin->format('Y-m-d H:i:s'), 'emissionId' => $new->getId(),
            ]);
            self::assertResponseIsSuccessful();
            self::assertTrue(json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR)['success']);
            $this->entityManager->clear();
            $after = $snapshot();
            $regular = array_column($after['drafts'], null, 'slot_id');
            self::assertSame($initialBySlot['']['emission_id'], $regular['']['emission_id']);
            self::assertSame($repeat->modify('+30 minutes')->format('Y-m-d H:i:s'), $regular['']['horaire_diffusion']);
            self::assertSame($before['arbitrations'], $after['arbitrations']);
            foreach ([[$slot, $origin, 1], [$second, $repeat, 2]] as [$member, $start, $rank]) {
                $row = $regular[$member->getId()];
                self::assertSame($new->getId(), $row['emission_id']);
                self::assertSame($start->format('Y-m-d H:i:s'), $row['horaire_diffusion']);
                self::assertSame($start->modify('+60 minutes')->format('Y-m-d H:i:s'), $row['ends_at']);
                self::assertSame($rank, $row['nombre_diffusion']);
            }
            self::assertSame($regular[$slot->getId()]['assignment_group_key'], $regular[$second->getId()]['assignment_group_key']);
            self::assertFalse($this->protectedWeek($a));
            self::assertTrue($grid->hasDraftConflicts($b));
            self::assertSame(['publications' => [], 'validated' => false, 'protected' => false], [
                'publications' => $after['published'], 'validated' => $validation->isManuallyValidated($b),
                'protected' => $this->protectedWeek($b),
            ]);
            self::assertSame([1, 1], array_map('intval', $before['proof']));
            self::assertSame([0, 1], array_map('intval', $after['proof']));

            // Résoudre depuis A ne doit pas revalider automatiquement B.
            $this->client->request('POST', '/admin/grille/assign', [
                'slotId' => $slot->getId(), 'startsAt' => $origin->format('Y-m-d H:i:s'), 'emissionId' => $old->getId(),
            ]);
            self::assertResponseIsSuccessful();
            $this->entityManager->clear();
            self::assertFalse($grid->hasDraftConflicts($b));
            self::assertFalse($this->protectedWeek($b));
            self::assertSame($after['proof'], $snapshot()['proof']);
            $services->get(GridManualValidationService::class)->validateWeek($b);
            $this->entityManager->clear();
            $revalidated = $snapshot();
            self::assertSame([1, 2], array_map('intval', $revalidated['proof']));
            self::assertSame(['14:00:00', '14:30:00'], array_column($revalidated['published'], 'time'));

            return;
        }
        if (in_array($case, ['published', 'history', 'group'], true)) {
            $publication->publishWeek('group' === $case ? $b : $a);
            if ('history' === $case) {
                $db->delete('diffusion_draft', ['slot_id' => $slot->getId()]);
            }
        } elseif ('validated' === $case) {
            $validation->changeManually($a, true, $publication->publishWeek(...));
        } elseif ('free' !== $case) {
            $locked = in_array($case, ['effective', 'mismatch'], true) ? $b : $a;
            $db->insert('grid_week_validation', ['week_start' => $locked->format('Y-m-d'), 'validated' => 1, 'manual_revision' => 7]);
        }
        $this->entityManager->clear();
        $before = $snapshot();
        self::assertCount($moved ? 1 : 0, $before['arbitrations']);
        self::assertCount('group' === $case ? 2 : (int) ($assigned && 'history' !== $case), $before['drafts']);
        self::assertCount((int) in_array($case, ['published', 'history', 'validated', 'group'], true), $before['published']);
        $proof = match ($case) {
            'validated' => [1, 1],
            'effective', 'mismatch', 'empty', 'origin', 'monday', 'tuesday' => [1, 7],
            default => [],
        };
        $inB = in_array($case, ['effective', 'mismatch'], true);
        self::assertSame($inB ? [] : $proof, array_map('intval', $before['proofA'] ?: []));
        self::assertSame($inB ? $proof : [], array_map('intval', $before['proof'] ?: []));
        self::assertSame(!in_array($case, ['free', 'group', 'effective', 'mismatch'], true), $this->protectedWeek($a));
        self::assertSame(in_array($case, ['group', 'effective', 'mismatch'], true), $this->protectedWeek($b));
        if ('published' === $case || 'group' === $case) {
            self::assertFalse($before['proofA']);
            self::assertFalse($before['proof']);
            self::assertContains($before['published'][0]['id'], array_column($before['drafts'], 'published_diffusion_id'));
        }

        $segment = function () use ($services, $a, $b, $origin, $effective, $slot): array {
            $week = $effective < $b ? $a : $b;
            $grid = $services->get(GridViewBuilder::class)->build($week, $week->modify('+7 days'));
            $matches = array_filter(array_merge(...$grid['daySegments']), static fn ($row) =>
                $row['slotId'] === $slot->getId() && $row['startsAt'] === $effective->format('Y-m-d H:i:s'));
            self::assertCount(1, $matches);
            $row = reset($matches);
            self::assertSame($origin->format('Y-m-d H:i:s'), $row['originalStartsAt']);

            return $row;
        };
        $row = $segment();
        if ($moved) {
            self::assertTrue($row['isProjectedOverride']);
            self::assertSame($old->getId(), $row['emissionId']);
        }
        $params = ['slotId' => $slot->getId(), 'startsAt' => $row['originalStartsAt']];
        if ('mismatch' === $case) {
            $params['startsAt'] = $origin->modify('+15 minutes')->format('Y-m-d H:i:s');
        }
        if ('assign' === $action) {
            $params['emissionId'] = $new->getId();
        }
        $this->client->request('POST', '/admin/grille/'.$action, $params);
        $response = $this->client->getResponse();
        $json = json_decode($response->getContent(), true);
        $this->entityManager->clear();
        $after = $snapshot();
        if (in_array($case, ['free', 'origin', 'tuesday', 'group'], true)) {
            self::assertResponseIsSuccessful();
            self::assertTrue($json['success']);
            self::assertTrue($json['propagated']);
            foreach (['proof', 'proofA', 'arbitrations'] as $key) {
                self::assertSame($before[$key], $after[$key]);
            }
            if ('group' === $case) {
                self::assertSame([], $after['published']);
                self::assertSame([], $after['drafts']);
                self::assertSame([], $after['pending']);
                self::assertSame([$before['published'][0]['id']], array_column($after['diffusions'], 'id'));
                self::assertSame(['unpublished'], array_column($after['diffusions'], 'publication_status'));

                return;
            }
            self::assertCount(1, $after['drafts']);
            self::assertSame($origin->format('Y-m-d H:i:s'), $after['drafts'][0]['horaire_diffusion']);
            self::assertSame($new->getId(), $segment()['emissionId']);
            if ($assigned) {
                foreach (['id', 'slot_id', 'assignment_group_key'] as $key) {
                    self::assertSame($before['drafts'][0][$key], $after['drafts'][0][$key]);
                }
            }

            return;
        }

        $changed = [];
        foreach ($before as $key => $value) {
            if ($value !== $after[$key]) {
                $changed[] = $key;
            }
        }
        $status = $response->getStatusCode();
        $summary = static function (array $state): array {
            $fields = array_flip(['id', 'horaire_diffusion', 'emission_id', 'assignment_group_key', 'publication_status']);
            $summarize = static fn (array $row) => array_intersect_key($row, $fields);

            return [array_map($summarize, $state['drafts']), array_map($summarize, $state['diffusions'])];
        };
        $diagnostic = sprintf('PHP %s, origine reçue %s, [drafts, diffusions] avant/après %s', date_default_timezone_get(),
            $params['startsAt'], json_encode([$summary($before), $summary($after)]));
        if ('mismatch' === $case && 409 !== $status) {
            self::assertSame([true, []], [in_array($status, [400, 404, 422], true) && !empty($json['error']), $changed], $diagnostic.' HTTP '.$status);

            return;
        }
        $expected = ['error' => 'Cette semaine est protégée et ne peut pas être modifiée.', 'success' => false];
        if (is_array($json)) {
            ksort($json);
        }
        self::assertSame([409, $expected, []], [$status, $json, $changed], $diagnostic);
    }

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

    public static function emptyWeekRequests(): iterable
    {
        yield 'V04 V07 - consultation' => ['GET'];
        yield 'D01 - dévalidation' => ['POST'];
    }

    /** @dataProvider emptyWeekRequests */
    public function testProtectedEmptyWeek(string $method): void
    {
        $week = $this->adminWeek();
        $this->prepareWeek('empty', $week);
        $services = static::getContainer();
        $validation = $services->get(GridWeekValidation::class);
        $validation->changeManually($week, true, $services->get(GridPublicationService::class)->publishWeek(...));
        // État final synthétique : dépublication technique et retrait du seul draft de la fixture.
        $services->get(GridUnpublicationService::class)->unpublishWeek($week);
        $drafts = $this->snapshot($week)['drafts'];
        self::assertCount(1, $drafts);
        $this->entityManager->getConnection()->delete('diffusion_draft', ['id' => $drafts[0]['id']]);
        $this->entityManager->clear();
        $before = $this->snapshot($week);
        self::assertSame([1, 1], array_map('intval', $before['proof']));
        self::assertSame([], $before['published']);
        self::assertSame([], $before['drafts']);
        self::assertSame(['unpublished'], array_column($before['diffusions'], 'publication_status'));
        self::assertTrue($this->protectedWeek($week));
        $url = '/admin/grille/'.self::WEEK;
        if ('GET' === $method) {
            $page = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSame($before, $this->snapshot($week));
            self::assertSame('Cette semaine est validée. La grille est en lecture seule.', $page->filter('.grid-status')->text());
            self::assertCount(1, $page->filter('.postit[data-source-type="draft"][data-slot-id="'.$drafts[0]['slot_id'].'"]'));
            self::assertCount(1, $page->filter('.postit[data-slot-id="'.$drafts[0]['slot_id'].'"]:not(.assigned)'));
            self::assertSame(['true', 1, 0, 0, 1, 0, 0], [
                ...$this->controls($page), $page->filter('.grid-publication-btn--publish')->count(),
            ], 'Stimulus, classe lecture seule, inert, valider actif, dévalider, impressions, valider présent');

            return;
        }

        $this->client->request('POST', $url.'/unpublish', ['_token' => 'invalid']);
        self::assertResponseRedirects('/access-denied');
        self::assertSame($before, $this->snapshot($week));
        $this->client->request('POST', $url.'/unpublish', ['_token' => $this->csrfToken('unpublish_grid_week_'.self::WEEK)]);
        self::assertResponseRedirects($url);
        $after = $this->snapshot($week);
        self::assertSame(array_diff_key($before, ['proof' => true]), array_diff_key($after, ['proof' => true]));
        self::assertSame([[0, 2], false], [array_map('intval', $after['proof'] ?: []), $this->protectedWeek($week)]);
        $page = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSame(['false', 0, 1, 1, 0, 0], $this->controls($page));

        // Une tentative directe sur une autre semaine vierge doit annuler même la réservation de la preuve.
        $next = $week->modify('+7 days')->format('Y-m-d');
        $db = $this->entityManager->getConnection();
        $proof = fn () => $db->fetchOne('SELECT validated FROM grid_week_validation WHERE week_start = ?', [$next]);
        self::assertFalse($proof());
        $this->client->request('POST', '/admin/grille/'.$next.'/unpublish', ['_token' => $this->csrfToken('unpublish_grid_week_'.$next)]);
        self::assertResponseRedirects('/admin/grille/'.$next);
        self::assertNotEmpty($this->client->getSession()->getFlashBag()->peek('danger'));
        self::assertFalse($proof());
    }

    public function testPublishedWeekControlsAndUnpublication(): void
    {
        $week = $this->adminWeek();
        $db = $this->entityManager->getConnection();
        $url = '/admin/grille/'.self::WEEK;
        $this->prepareWeek('resolved', $week);
        $arbitrations = fn () => $db->fetchAllAssociative(
            'SELECT * FROM grid_slot_arbitration WHERE original_starts_at >= ? AND original_starts_at < ? ORDER BY id',
            [self::WEEK, $week->modify('+7 days')->format('Y-m-d')]
        );
        $decisions = $arbitrations();
        self::assertCount(2, $decisions);
        $editable = ['false', 0, 1, 1, 0, 0];
        $published = ['true', 1, 0, 0, 1, 2];
        self::assertFalse($this->protectedWeek($week));
        self::assertSame($editable, $this->controls($this->client->request('GET', $url)));
        $services = static::getContainer();
        $validation = $services->get(GridWeekValidation::class);
        $publication = $services->get(GridPublicationService::class);
        $validation->changeManually($week, true, $publication->publishWeek(...));
        $before = $this->snapshot($week);
        self::assertSame([1, 1], array_map('intval', $before['proof']));
        self::assertCount(2, $before['published']);
        self::assertTrue($this->protectedWeek($week));
        $page = $this->client->request('GET', $url);
        self::assertSame($published, $this->controls($page));
        self::assertCount(2, $page->filter('.assigned[data-source-type="diffusion"]'));

        // Échec SQL réel après dépublication ordinaire dans la transaction de preuve.
        try {
            $validation->changeManually($week, false, function ($start) use ($services, $db): array {
                $result = $services->get(GridUnpublicationService::class)->unpublishWeek($start);
                self::assertSame(2, $result['unpublishedDiffusionCount']);
                $db->insert('grid_week_validation', ['week_start' => self::WEEK, 'validated' => 0, 'manual_revision' => 0]);

                return $result;
            });
            self::fail('La clé de semaine doit être unique.');
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException) {
            $this->entityManager->clear();
            self::assertSame($before, $this->snapshot($week));
        }

        $this->client->request('POST', $url.'/unpublish', ['_token' => $this->csrfToken('unpublish_grid_week_'.self::WEEK)]);
        self::assertResponseRedirects($url);
        $after = $this->snapshot($week);
        self::assertSame([0, 2], array_map('intval', $after['proof']));
        self::assertSame([], $after['published']);
        foreach (['id', 'published_diffusion_id'] as $column) {
            self::assertSame(array_column($before['drafts'], $column), array_column($after['drafts'], $column));
        }
        self::assertSame($decisions, $arbitrations());
        self::assertFalse($this->protectedWeek($week));
        self::assertSame($editable, $this->controls($this->client->followRedirect()));

        $publication->publishWeek($week);
        $technical = $this->snapshot($week);
        self::assertSame($after['proof'], $technical['proof']);
        self::assertSame($before['published'], $technical['published']);
        self::assertTrue($this->protectedWeek($week));
        $page = $this->client->request('GET', $url);
        self::assertSame($published, $this->controls($page));
        $status = $page->filter('.grid-status')->text('');

        // Historique synthétique sans preuve ni brouillons liés.
        foreach ($technical['drafts'] as $draft) {
            $db->delete('diffusion_draft', ['id' => $draft['id']]);
        }
        $db->delete('grid_week_validation', ['week_start' => self::WEEK]);
        $this->entityManager->clear();
        $history = $this->snapshot($week);
        self::assertSame([false, [], $before['published']], [$history['proof'], $history['drafts'], $history['published']]);
        self::assertTrue($this->protectedWeek($week));
        $page = $this->client->request('GET', $url);
        self::assertSame(['true', 1, 0, 0, 0, 2], $this->controls($page));
        self::assertStringContainsString('historique et ne peut pas être dévalidée', $page->filter('.grid-unpublish-disabled')->text());
        $this->client->request('POST', $url.'/unpublish', ['_token' => $this->csrfToken('unpublish_grid_week_'.self::WEEK)]);
        self::assertResponseRedirects($url);
        self::assertSame($history, $this->snapshot($week));
        self::assertSame($decisions, $arbitrations());
        self::assertStringNotContainsString('Cette semaine est validée', $status);
        self::assertSame('Cette semaine contient des diffusions publiées. La grille est en lecture seule.', $status);
    }

    public function testDashboardUsesOnlyEffectiveWeekOfMovedDraft(): void
    {
        $origin = $this->adminWeek();
        $destination = $origin->modify('+7 days');
        $this->prepareWeek('empty', $origin);
        $services = static::getContainer();
        $publication = $services->get(GridPublicationService::class);
        $validation = $services->get(GridWeekValidation::class);
        $db = $this->entityManager->getConnection();
        foreach ([$origin, $destination] as $week) {
            $db->insert('grid_week_validation', [
                'week_start' => $week->format('Y-m-d'), 'validated' => 0, 'manual_revision' => 2,
            ]);
        }
        $draft = $this->snapshot($origin)['drafts'][0];
        $this->arbitrate($this->entityManager->find(ProgrammationRuleSlot::class, $draft['slot_id']),
            $origin->setTime(10, 0), $destination->setTime(14, 0));
        $this->entityManager->flush();
        self::assertFalse($publication->previewWeekPublication($origin)['canPublish']);
        self::assertTrue($publication->previewWeekPublication($destination)['canPublish']);
        $dates = array_map(static fn ($date) => $date->format('Y-m-d'), $validation->weeksAwaitingValidation($destination));
        self::assertNotContains($origin->format('Y-m-d'), $dates);
        self::assertContains($destination->format('Y-m-d'), $dates);
    }

    public function testDashboardRadioWeeksAtParisMidnight(): void
    {
        $week = $this->adminWeek();
        $services = static::getContainer();
        $proof = $services->get(GridWeekValidation::class);
        $publish = $services->get(GridPublicationService::class);
        $unpublish = $services->get(GridUnpublicationService::class);
        $db = $this->entityManager->getConnection();
        $expected = [];
        foreach (['zero', 'history', 'published', 'never', 'empty', 'active', 'legacy', 'past', 'current', 'future'] as $i => $case) {
            $start = $week->modify(($i - 8).' weeks');
            $date = $start->format('Y-m-d');
            $group = $this->marker.'_'.$case;
            $this->addManual($start->setTime(14, 0), $group);
            $this->entityManager->flush();
            if ('zero' === $case) {
                $db->insert('grid_week_validation', ['week_start' => $date, 'validated' => 0, 'manual_revision' => 0]);
                continue;
            }
            if ('never' === $case) {
                continue;
            }
            if (in_array($case, ['history', 'published', 'legacy'], true)) {
                $publish->publishWeek($start);
            } else {
                $services->get(GridManualValidationService::class)->validateWeek($start);
            }
            if ('history' === $case) {
                $db->delete('diffusion_draft', ['assignment_group_key' => $group]);
                $this->entityManager->clear();
                self::assertFalse($unpublish->previewWeek($start)['canUnpublish']);
                continue;
            }
            if ('published' === $case) {
                self::assertFalse($proof->isManuallyValidated($start));
                self::assertTrue($unpublish->previewWeek($start)['canUnpublish']);
                // D1 reste discriminant même en présence d'un autre draft publiable.
                $this->addManual($start->setTime(16, 0), $group.'_other');
                $this->entityManager->flush();
                continue;
            }
            if ('active' === $case) {
                $unpublish->unpublishWeek($start);
                self::assertTrue($proof->isManuallyValidated($start));
                continue;
            }

            $proof->changeManually($start, false, $unpublish->unpublishWeek(...));
            self::assertFalse($this->protectedWeek($start));
            $revision = $db->fetchOne('SELECT manual_revision FROM grid_week_validation WHERE week_start = ?', [$date]);
            self::assertNotFalse($revision);
            self::assertSame('legacy' === $case ? 0 : 2, (int) $revision);
            if ('legacy' === $case) {
                self::assertSame('unpublished', $db->fetchOne(
                    'SELECT d.publication_status FROM diffusion d JOIN diffusion_draft b ON b.published_diffusion_id = d.id
                     WHERE b.assignment_group_key = ? AND d.horaire_diffusion = ?', [$group, $date.' 14:00:00']));
            }
            if ('empty' === $case) {
                $db->delete('diffusion_draft', ['assignment_group_key' => $group]);
                $this->entityManager->clear();
                self::assertFalse($publish->previewWeekPublication($start)['canPublish']);
                continue;
            }
            self::assertTrue($publish->previewWeekPublication($start)['canPublish']);
            $expected[] = '/admin/grille/'.$date;
        }

        $clock = new MockClock($week->modify('+7 days -1 second'));
        $previous = Clock::get();
        Clock::set($clock);
        try {
            $read = function () use ($week): array {
                $page = $this->client->request('GET', '/admin/');
                self::assertResponseIsSuccessful();
                $links = $page->filter('.dashboard-left-column a[href^="/admin/grille/"]')->extract(['href']);

                return array_values(array_filter($links, static fn ($url) =>
                    $url >= '/admin/grille/'.$week->modify('-8 weeks')->format('Y-m-d')
                    && $url <= '/admin/grille/'.$week->modify('+1 week')->format('Y-m-d')));
            };
            $monday = $read();
            self::assertSame('2099-08-10 23:59:59', static::getContainer()->get(\Psr\Clock\ClockInterface::class)
                ->now()->setTimezone($week->getTimezone())->format('Y-m-d H:i:s'));
            $clock->sleep(1);
            self::assertSame([array_slice($expected, 0, 3), $expected], [$monday, $read()]);
        } finally {
            Clock::set($previous);
        }
    }

    public static function dashboardCases(): iterable
    {
        yield 'C-R05 C-R07 ADMIN' => [false, 'ROLE_ADMIN'];
        yield 'C-R03 C-R06 C-R08 SUPER_ADMIN' => [true, 'ROLE_SUPER_ADMIN'];
    }

    /** @dataProvider dashboardCases */
    public function testDashboardWeekValidation(bool $conflict, string $role): void
    {
        $services = static::getContainer();
        $user = $this->createUser($role);
        $this->client->loginUser($user);
        $emission = $this->createEmission($this->marker, $user)->setIsPendingCompletion(true);
        $this->entityManager->flush();
        $week = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $this->prepareWeek('empty', $week);
        $services->get(GridManualValidationService::class)->validateWeek($week);
        if ($conflict) {
            $services->get(\App\Service\GridWeekSynchronization::class)->synchronize(
                $this->entityManager, [$week], function () use ($week): void {
                    $this->addManual($week->setTime(10, 30));
                });
        } else {
            $services->get(GridWeekValidation::class)->changeManually(
                $week, false, $services->get(GridUnpublicationService::class)->unpublishWeek(...));
        }
        $before = $this->snapshot($week);
        self::assertSame([0, $conflict ? 1 : 2], array_map('intval', $before['proof']));
        self::assertSame([], $before['published']);
        self::assertSame($conflict, $services->get(GridViewBuilder::class)->hasDraftConflicts($week));
        self::assertTrue($services->get(GridPublicationService::class)->previewWeekPublication($week)['canPublish']);

        $previous = Clock::get();
        Clock::set(new MockClock($week->modify('+1 day')));
        try {
            $url = '/admin/grille/'.self::WEEK;
            $page = $this->client->request('GET', '/admin/');
            self::assertResponseIsSuccessful();
            $left = $page->filter('.dashboard-left-column');
            $first = $left->filter('.card')->first();
            self::assertStringContainsString('Émissions à finaliser', $first->text());
            self::assertStringContainsString($emission->getTitre(), $first->text());
            self::assertStringContainsString('Finaliser', $first->text());
            self::assertStringContainsString('Retirer de la liste', $first->text());
            self::assertCount(1, $page->filter('.dashboard-right-column #changelog'));
            $card = $left->filter('.card')->eq(1);
            $link = 'a[href="'.$url.'"]';
            $form = $card->filter('form[action="'.$url.'/publish"]');
            $token = $this->csrfToken('publish_grid_week_'.self::WEEK);
            if ($form->count()) {
                $row = $form->closest('li');
                self::assertNotNull($row);
                $token = $form->filter('input[name="_token"]')->attr('value');
                self::assertSame('POST', strtoupper($form->attr('method')));
                self::assertStringContainsString("confirm('Valider cette semaine ?')", $form->attr('onsubmit') ?? '');
                self::assertSame('dashboard', $form->filter('input[name="returnTo"]')->attr('value'));
                self::assertSame('Valider la semaine', $form->filter('button')->text());
                self::assertSame($conflict, $form->filter('button')->matches('[disabled]'));
                self::assertSame('Consulter la grille', $row->filter($link)->text());
                self::assertMatchesRegularExpression('/\b0?4\b.*\b10\b.*2099/u', $row->text());
                $message = 'Conflits de programmation à résoudre';
                self::assertSame($conflict, str_contains($row->text(), $message));
                self::assertStringNotContainsString($this->marker, $row->text());
                self::assertDoesNotMatchRegularExpression('/\d+\s+conflit|overlap|Manuelle|\bR1\b/i', $row->text());
            }
            // Le POST direct vérifie RM18 même si le bouton est désactivé ou encore absent.
            $this->client->request('POST', $url.'/publish', ['_token' => $token, 'returnTo' => 'dashboard']);
            $response = $this->client->getResponse();
            $after = $this->snapshot($week);
            if ($conflict) {
                self::assertSame($before, $after);
            } else {
                self::assertSame([1, 3], array_map('intval', $after['proof']));
                self::assertCount(1, $after['published']);
            }
            $reload = $this->client->request('GET', '/admin/');
            self::assertResponseIsSuccessful();
            self::assertStringContainsString($conflict ? 'Des conflits de programmation subsistent' : 'Semaine validée',
                $reload->filter($conflict ? '.alert-danger' : '.alert-success')->text(''));
            self::assertSame([
                'title' => 'Semaines en attente de validation', 'link' => 1, 'form' => 1,
                'redirect' => '/admin/', 'remaining' => (int) $conflict,
            ], [
                'title' => $card->filter('.card-title')->text(''), 'link' => $card->filter($link)->count(),
                'form' => $form->count(), 'redirect' => $response->headers->get('Location'),
                'remaining' => $reload->filter('.dashboard-left-column '.$link)->count(),
            ]);
        } finally {
            Clock::set($previous);
        }
    }

    public function testDashboardEmptyList(): void
    {
        $this->adminWeek();
        $previous = Clock::get();
        Clock::set(new MockClock('1900-01-02', 'Europe/Paris'));
        try {
            $page = $this->client->request('GET', '/admin/');
            self::assertResponseIsSuccessful();
            $card = $page->filter('.dashboard-left-column .card')->eq(1);
            self::assertSame(['Semaines en attente de validation', 'Aucune semaine en attente de validation.'],
                [$card->filter('.card-title')->text(''), $card->filter('.card-text')->text('')]);
        } finally {
            Clock::set($previous);
        }
    }

    /** @dataProvider gridReturnTargets */
    public function testDashboardReturnFallback(?string $target): void
    {
        $week = $this->adminWeek();
        $this->prepareWeek('empty', $week);
        $url = '/admin/grille/'.self::WEEK;
        $params = ['_token' => $this->csrfToken('publish_grid_week_'.self::WEEK)];
        if (null !== $target) {
            $params['returnTo'] = $target;
        }
        $this->client->request('POST', $url.'/publish', $params);
        self::assertResponseRedirects($url);
        self::assertSame([1, 1], array_map('intval', $this->snapshot($week)['proof']));
    }

    public static function gridReturnTargets(): iterable
    {
        yield 'absent' => [null];
        yield 'unknown' => ['https://example.invalid/'];
    }

    private function adminWeek(): \DateTimeImmutable
    {
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $this->entityManager->getConnection()->fetchOne('SELECT DATABASE()'));
        $this->client->loginUser($this->createUser('ROLE_ADMIN'));
        $week = new \DateTimeImmutable(self::WEEK, new \DateTimeZone('Europe/Paris'));
        $initial = $this->snapshot($week);
        self::assertSame([false, [], []], [$initial['proof'], $initial['drafts'], $initial['diffusions']]);

        return $week;
    }

    private function protectedWeek(\DateTimeImmutable $week): bool
    {
        return (new GridWeekProtection(static::getContainer()->get(GridWeekValidation::class),
            static::getContainer()->get(DiffusionRepository::class)))->isProtected($week);
    }

    private function controls(\Symfony\Component\DomCrawler\Crawler $page): array
    {
        return [
            $page->filter('.schedule-layout')->attr('data-grid-readonly-value'),
            $page->filter('.schedule-layout--readonly')->count(),
            $page->filter('.grid-area[inert]')->count(),
            $page->filter('.grid-publication-btn--publish:not([disabled])')->count(),
            $page->filter('.grid-publication-btn--unpublish:not([disabled])')->count(),
            $page->filter('a.grid-print-btn[href]')->count(),
        ];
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

    private function addManual(\DateTimeImmutable $start, ?string $group = null): void
    {
        $manual = $this->createEmission('Manuelle')->setDuree(30);
        $this->entityManager->persist((new DiffusionDraft())->setEmission($manual)
            ->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)->setNombreDiffusion(1)
            ->setAssignmentGroupKey($group ?? $this->marker)->setSchedule($start, 30));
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
