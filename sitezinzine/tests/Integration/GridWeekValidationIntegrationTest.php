<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\Diffusion;
use App\Entity\DiffusionDraft;
use App\Entity\Emission;
use App\Repository\DiffusionRepository;
use App\Service\GridPublicationService;
use App\Service\GridUnpublicationService;
use App\Service\GridWeekProtection;
use App\Service\GridWeekValidation;
use App\Tests\Support\DoctrineTestTrait;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261123120000;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class GridWeekValidationIntegrationTest extends KernelTestCase
{
    use DoctrineTestTrait;

    public function testProtectionReadsOnlyTheRequestedRadioWeekWithoutChangingStoredState(): void
    {
        $this->bootDoctrine();
        try {
            $db = $this->entityManager->getConnection();
            self::assertSame('test', self::$kernel->getEnvironment());
            self::assertSame('symfony_test', $db->fetchOne('SELECT DATABASE()'));
            $week = new \DateTimeImmutable('2099-03-24 00:00:00', new \DateTimeZone('Europe/Paris'));
            $next = $week->modify('+7 days');
            $active = $week->modify('-4 weeks');
            $unpublished = $week->modify('-3 weeks');
            $draftOnly = $week->modify('-2 weeks');
            $bounds = [$active->format('Y-m-d'), $next->modify('+7 days')->format('Y-m-d')];
            $snapshot = static fn (): array => [
                $db->fetchAllAssociative('SELECT * FROM grid_week_validation WHERE week_start >= ? AND week_start < ? ORDER BY week_start', $bounds),
                $db->fetchAllAssociative('SELECT * FROM diffusion WHERE horaire_diffusion >= ? AND horaire_diffusion < ? ORDER BY id', $bounds),
                $db->fetchAllAssociative('SELECT * FROM diffusion_draft WHERE horaire_diffusion >= ? AND horaire_diffusion < ? ORDER BY id', $bounds),
            ];
            self::assertSame([[], [], []], $snapshot(), 'La période de test doit être vierge.');
            $db->insert('grid_week_validation', ['week_start' => $active->format('Y-m-d'), 'validated' => 1, 'manual_revision' => 7]);
            $db->insert('grid_week_validation', ['week_start' => $unpublished->format('Y-m-d'), 'validated' => 0, 'manual_revision' => 8]);
            $emission = (new Emission())->setTitre('Protection hebdomadaire')->setKeyword('')
                ->setDatepub(new \DateTime('2099-02-01'))->setRef('PHPUNIT')->setDuree(15)->setDescriptif('Test');
            $this->entityManager->persist($emission);
            $this->entityManager->persist((new DiffusionDraft())->setEmission($emission)->setNombreDiffusion(1)
                ->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)->setSchedule($draftOnly, 15));
            foreach ([$unpublished, $week->modify('-1 second'), $next] as $i => $start) {
                $this->entityManager->persist((new Diffusion())->setEmission($emission)->setNombreDiffusion($i + 1)
                    ->setHoraireDiffusion(\DateTime::createFromImmutable($start))
                    ->setPublicationStatus($i === 0 ? Diffusion::STATUS_UNPUBLISHED : Diffusion::STATUS_PUBLISHED));
            }
            $this->entityManager->flush();
            $this->entityManager->clear();

            $before = $snapshot();
            $diffusions = static::getContainer()->get(DiffusionRepository::class);
            $validation = static::getContainer()->get(GridWeekValidation::class);
            // Independent witnesses: publication alone misses P03, proof alone misses P09.
            self::assertTrue($validation->read($active)['validated']);
            self::assertFalse($diffusions->hasDiffusionsBetween($active, $unpublished));
            self::assertFalse($validation->read($next)['validated']);
            self::assertTrue($diffusions->hasDiffusionsBetween($next, $next->modify('+7 days')));
            self::assertFalse($diffusions->hasDiffusionsBetween($week, $next));
            self::assertFalse($diffusions->hasDiffusionsBetween($unpublished, $draftOnly));
            self::assertFalse($diffusions->hasDiffusionsBetween($draftOnly, $week->modify('-1 week')));

            self::assertTrue(class_exists(GridWeekProtection::class), 'Contrat GridWeekProtection::isProtected() absent.');
            $protection = new GridWeekProtection($validation, $diffusions);
            foreach ([
                'P03' => [$active, true],
                'P07' => [$unpublished, false],
                'P08' => [$draftOnly, false],
                'P09' => [$week->modify('-1 second'), true],
                'P10' => [$week, false],
                'P11 Monday' => [$next->modify('-1 second'), false],
                'P11 Tuesday' => [$next, true],
            ] as $case => [$date, $expected]) {
                self::assertSame($expected, $protection->isProtected($date), $case);
                self::assertSame($expected, $protection->isProtected($date), $case . ' repeated');
            }
            self::assertSame($before, $snapshot(), 'P12 : aucune écriture persistée.');
        } finally {
            $this->closeEntityManager();
        }
    }

    public function testManualProofAndRevisionFollowTheExportableGrid(): void
    {
        $this->bootDoctrine();
        $connection = $this->entityManager->getConnection();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertSame('symfony_test', $connection->fetchOne('SELECT DATABASE()'));
        require_once dirname(__DIR__, 2) . '/migrations/Version20261123120000.php';
        $migration = new Version20261123120000($connection, new NullLogger());
        $migration->up(new Schema());
        $ddl = $migration->getSql()[0]->getStatement();
        // Session-local table, even if the real migration has already been applied.
        $connection->executeStatement(str_replace('CREATE TABLE ', 'CREATE TEMPORARY TABLE ', $ddl));

        try {
            $validation = static::getContainer()->get(GridWeekValidation::class);
            $publication = static::getContainer()->get(GridPublicationService::class);
            $unpublication = static::getContainer()->get(GridUnpublicationService::class);
            $week = new \DateTimeImmutable('2099-01-06', new \DateTimeZone('Europe/Paris'));
            $otherWeek = $week->modify('+7 days');
            $other = $validation->read($otherWeek);
            $emission = (new Emission())->setTitre('Synthetic grid validation')
                ->setKeyword('')->setDatepub(new \DateTime('2099-01-08'))->setRef('PHPUNIT')
                ->setDuree(60)->setDescriptif('Original description');
            $draft = (new DiffusionDraft())->setEmission($emission)
                ->setNombreDiffusion(1)->setDraftType(DiffusionDraft::TYPE_MANUAL_SPECIAL)
                ->setSchedule($week->modify('+2 days')->setTime(14, 30), 60)
                ->setAssignmentGroupKey('phpunit_manual_week_validation');
            $this->entityManager->persist($emission);
            $this->entityManager->persist($draft);
            $this->entityManager->flush();

            $publication->publishWeek($week);
            self::assertFalse($validation->read($week)['validated']);
            $unpublication->unpublishWeek($week);
            $validation->changeManually($week, true, $publication->publishWeek(...));
            $initial = $validation->read($week);
            self::assertTrue($initial['validated']);
            self::assertNull($emission->getThumbnailMp3());

            $connection->transactional(static function () use ($unpublication, $publication, $week): void {
                $unpublication->unpublishWeek($week);
                $publication->publishWeek($week);
            });
            self::assertSame($initial, $validation->read($week));

            $emission->setDescriptif('Edited description');
            $this->entityManager->flush();
            self::assertSame($initial, $validation->read($week));
            $emission->setTitre('New radio title');
            $this->entityManager->flush();
            $changed = $validation->read($week);
            self::assertTrue($changed['validated']);
            self::assertNotSame($initial['revision'], $changed['revision']);
            self::assertFalse($validation->isCurrent($week, $initial['revision']));

            $validation->changeManually($week, false, $unpublication->unpublishWeek(...));
            self::assertFalse($validation->read($week)['validated']);
            $publication->publishWeek($week);
            self::assertFalse($validation->read($week)['validated']);
            $unpublication->unpublishWeek($week);
            $validation->changeManually($week, true, $publication->publishWeek(...));
            self::assertTrue($validation->read($week)['validated']);
            self::assertFalse($validation->isCurrent($week, $changed['revision']));
            self::assertSame($other, $validation->read($otherWeek));
            self::assertSame(1, (int) $connection->fetchOne('SELECT COUNT(*) FROM grid_week_validation'));

            $beforeFailure = $validation->read($week);
            try {
                $validation->changeManually($week, false, static function () use ($connection, $emission): array {
                    $connection->executeStatement('UPDATE emission SET titre = ? WHERE id = ?', ['Rejected change', $emission->getId()]);
                    throw new \DomainException('Simulated publication failure after a SQL write');
                });
                self::fail('The failing grid mutation must be rolled back.');
            } catch (\DomainException $failure) {
                self::assertSame('Simulated publication failure after a SQL write', $failure->getMessage());
            }
            self::assertSame($beforeFailure, $validation->read($week));
        } finally {
            try {
                $connection->executeStatement('DROP TEMPORARY TABLE grid_week_validation');
            } finally {
                $this->closeEntityManager();
            }
        }
    }
}
