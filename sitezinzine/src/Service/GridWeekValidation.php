<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Diffusion;
use App\Entity\DiffusionDraft;
use App\Entity\GridSlotArbitration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;

final readonly class GridWeekValidation
{
    public function __construct(private Connection $connection) {}

    /** @return list<\DateTimeImmutable> */
    public function weeksAwaitingValidation(\DateTimeImmutable $now): array
    {
        $current = self::week($now);
        // Même clé d'occurrence et mêmes actions que resolveEffectivePublishableDrafts().
        // Un conflit ne retire pas le contenu de la liste des semaines à traiter.
        $dates = $this->connection->fetchFirstColumn(<<<'SQL'
            WITH effective AS (
                SELECT b.published_diffusion_id, b.assignment_group_key,
                       CASE WHEN a.action IN (?, ?, ?) THEN a.rescheduled_starts_at
                            ELSE b.horaire_diffusion END AS starts_at
                FROM diffusion_draft b
                LEFT JOIN grid_slot_arbitration a ON a.slot_id = b.slot_id
                    AND a.original_starts_at = b.horaire_diffusion AND a.status <> ?
                WHERE b.deleted_at IS NULL AND b.publication_status = ? AND b.emission_id IS NOT NULL
                  AND (a.action IS NULL OR a.action <> ?)
            ), candidates AS (
                SELECT DISTINCT DATE_SUB(DATE(starts_at), INTERVAL MOD(WEEKDAY(starts_at) + 6, 7) DAY) AS week_start
                FROM effective WHERE starts_at < ?
            )
            SELECT c.week_start
            FROM candidates c
            LEFT JOIN grid_week_validation v ON v.week_start = c.week_start
            WHERE COALESCE(v.validated, 0) = 0
              AND NOT EXISTS (
                  SELECT 1 FROM diffusion p WHERE p.publication_status = ?
                    AND p.horaire_diffusion >= c.week_start
                    AND p.horaire_diffusion < c.week_start + INTERVAL 7 DAY
              )
              AND (v.manual_revision > 0 OR EXISTS (
                  SELECT 1 FROM effective b
                  JOIN diffusion d ON d.id = b.published_diffusion_id
                    AND d.assignment_group_key = b.assignment_group_key
                    AND d.horaire_diffusion = b.starts_at AND d.publication_status = ?
                  WHERE b.starts_at >= c.week_start AND b.starts_at < c.week_start + INTERVAL 7 DAY
              ))
            ORDER BY c.week_start
            SQL, [
                GridSlotArbitration::ACTION_RESCHEDULE_PREVIOUS_WEEK,
                GridSlotArbitration::ACTION_RESCHEDULE_NEXT_WEEK,
                GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM,
                GridSlotArbitration::STATUS_CANCELLED, DiffusionDraft::STATUS_DRAFT,
                GridSlotArbitration::ACTION_CANCEL, $current->modify('+7 days')->format('Y-m-d'),
                Diffusion::STATUS_PUBLISHED, Diffusion::STATUS_UNPUBLISHED,
            ]);

        return array_map(static fn (string $day) => new \DateTimeImmutable($day, $current->getTimezone()), $dates);
    }

    public function revokeForConflict(\DateTimeImmutable $date): void
    {
        $this->connection->executeStatement(
            'UPDATE grid_week_validation SET validated = 0 WHERE week_start = ? AND validated = 1',
            [self::week($date)->format('Y-m-d')]
        );
    }

    public function isManuallyValidated(\DateTimeImmutable $date): bool
    {
        $validated = $this->connection->fetchOne(
            'SELECT validated FROM grid_week_validation WHERE week_start = ?',
            [self::week($date)->format('Y-m-d')]
        );

        return in_array($validated, [true, 1, '1'], true);
    }

    /** @param callable(\DateTimeImmutable): array $change Existing grid operation on this connection. */
    public function changeManually(\DateTimeImmutable $date, bool $validated, callable $change): array
    {
        $week = self::week($date);
        $key = $week->format('Y-m-d');

        return $this->connection->transactional(function () use ($week, $key, $validated, $change): array {
            // InnoDB serializes manual commands for the same week, including its first validation.
            $this->connection->executeStatement(
                'INSERT INTO grid_week_validation (week_start, validated, manual_revision) VALUES (?, 0, 0)
                    ON DUPLICATE KEY UPDATE week_start = week_start',
                [$key]
            );

            $result = $change($week);
            $this->connection->executeStatement(
                'UPDATE grid_week_validation SET manual_revision = manual_revision + 1, validated = ?
                    WHERE week_start = ? AND validated <> ?',
                [(int) $validated, $key, (int) $validated]
            );

            return $result;
        });
    }

    /**
     * Reads both values from one SQL snapshot, without ORM identity-map reuse.
     *
     * @return array{validated: bool, revision: string}
     */
    public function read(\DateTimeImmutable $date): array
    {
        $state = $this->snapshot($date);

        return ['validated' => $state['validated'], 'revision' => $state['revision']];
    }

    /** Reads proof, revision and export rows together from the primary, outside any caller transaction. */
    public function captureForExport(\DateTimeImmutable $date): array
    {
        if ($this->connection->isTransactionActive() || !$this->connection->isAutoCommit()) {
            throw new \LogicException('Radio export requires an autocommit connection outside any transaction.');
        }
        if ($this->connection instanceof PrimaryReadReplicaConnection) {
            $this->connection->ensureConnectedToPrimary();
        }

        return $this->snapshot($date);
    }

    private function snapshot(\DateTimeImmutable $date): array
    {
        $week = self::week($date);
        $key = $week->format('Y-m-d');
        $rows = $this->connection->fetchAllAssociative(<<<'SQL'
            SELECT v.validated, v.manual_revision,
                   d.id AS diffusion_id, d.horaire_diffusion, e.id AS emission_id,
                   e.titre AS emission_title, c.slug AS category_code, e.thumbnail_mp3, e.url,
                   e.is_live, (e.deleted_at IS NOT NULL) AS deleted
              FROM (SELECT ? AS week_start) w
              LEFT JOIN grid_week_validation v ON v.week_start = w.week_start
              LEFT JOIN diffusion d ON d.horaire_diffusion >= ? AND d.horaire_diffusion < ?
                                   AND d.publication_status = ?
              LEFT JOIN emission e ON e.id = d.emission_id
              LEFT JOIN categories c ON c.id = e.categorie_id
             ORDER BY d.id
            SQL, [
            $key,
            $week->format('Y-m-d H:i:s'),
            $week->modify('+7 days')->format('Y-m-d H:i:s'),
            \App\Entity\Diffusion::STATUS_PUBLISHED,
        ]);

        // A content revision deliberately ignores intermediate unpublish/republish writes,
        // unpublished drafts, editorial fields and timestamps unrelated to the export.
        $validated = (bool) $rows[0]['validated'];
        $manualRevision = (string) ($rows[0]['manual_revision'] ?? '0');
        $occurrences = [];
        foreach ($rows as $row) {
            if ($row['diffusion_id'] !== null) {
                unset($row['validated'], $row['manual_revision']);
                $occurrences[] = $row;
            }
        }

        return [
            'weekStart' => $week,
            'rows' => $occurrences,
            'validated' => $validated,
            'revision' => hash('sha256', serialize([$key, $manualRevision, $occurrences])),
        ];
    }

    public function isCurrent(\DateTimeImmutable $date, string $revision): bool
    {
        $state = $this->read($date);

        return $state['validated'] && hash_equals($state['revision'], $revision);
    }

    private static function week(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return RadioWeek::start($date->setTimezone(new \DateTimeZone('Europe/Paris')));
    }
}
