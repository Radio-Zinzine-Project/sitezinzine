<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;

/** Synchronisation des semaines protégées dans la transaction de la commande. */
final readonly class GridWeekSynchronization
{
    public function __construct(
        private GridWeekProtection $protection,
        private GridWeekValidation $validation,
        private GridUnpublicationService $unpublication,
        private GridPublicationService $publication,
        private GridViewBuilder $grid,
    ) {}

    /** @param iterable<\DateTimeImmutable> $dates
     *  @return list<\DateTimeImmutable>
     */
    public function unpublishAffected(iterable $dates): array
    {
        $weeks = [];
        foreach ($dates as $date) {
            $week = RadioWeek::start($date);
            $weeks[$week->format('Y-m-d')] = $week;
        }
        ksort($weeks);

        $protected = [];
        foreach ($weeks as $week) {
            $state = $this->protection->state($week);
            if ($state['hasPublishedDiffusions']) {
                // Refuse également les semaines historiques sans drafts exploitables.
                $this->unpublication->applyWeekUnpublication($week);
            }
            if ($state['isProtected']) {
                $protected[] = $week;
            }
        }

        return $protected;
    }

    /** @param list<\DateTimeImmutable> $weeks Semaines dépubliées ou validées à vide. */
    public function republishAfterFlush(array $weeks): void
    {
        foreach ($weeks as $week) {
            $preview = $this->publication->previewWeekPublication($week);
            if ($preview['hasBlockingConflicts']) {
                // Une collision de publication doit interrompre la transaction.
                throw new \App\Exception\GridPublicationCollision(sprintf(
                    'Impossible de republier la semaine du %s : des conflits bloquants subsistent.',
                    $week->format('d/m/Y')
                ));
            }
            if ($this->grid->hasDraftConflicts($week)) {
                $this->validation->revokeForConflict($week);
            } elseif ($preview['canPublish']) {
                $this->publication->applyWeekPublication($week);
            }
        }
    }

    /** @param list<\DateTimeImmutable> $dates */
    public function synchronize(EntityManagerInterface $em, array $dates, \Closure $change): void
    {
        $em->wrapInTransaction(function () use ($em, $dates, $change): void {
            $weeks = $this->unpublishAffected($dates);
            $change();
            $em->flush();
            $this->republishAfterFlush($weeks);
        });
    }
}
