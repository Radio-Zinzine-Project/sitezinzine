<?php

declare(strict_types=1);

namespace App\Service;

use SortDirection;

use App\Entity\Diffusion;
use App\Entity\DiffusionDraft;
use App\Entity\Emission;
use App\Entity\ProgrammationRuleSlot;
use App\Repository\CategoriesRepository;
use App\Repository\DiffusionDraftRepository;
use App\Repository\DiffusionRepository;

final class GridViewBuilder
{

    private const AIX_EDITOR_ID = 2;

    public function __construct(
        private readonly ProgrammationGridBuilder $programmationGridBuilder,
        private readonly DiffusionDraftRepository $draftRepository,
        private readonly DiffusionRepository $diffusionRepository,
        private readonly GridOccurrenceProjectionService $gridOccurrenceProjectionService,
        private readonly GridConflictDetector $gridConflictDetector,
        private readonly CategoriesRepository $categoriesRepository,
        private readonly GridWeekProtection $protection,
    ) {}

    public function build(\DateTimeImmutable $weekStart, \DateTimeImmutable $weekEnd): array
    {
        $state = $this->protection->state($weekStart);
        $mode = $state['hasPublishedDiffusions'] ? 'diffusion' : 'draft';

        $grid = $this->prepareOccupations($weekStart, $weekEnd, $mode);

        return $grid + $state + [
            'hasOccupationConflicts' => $this->hasOccupationConflicts($grid['daySegments'], $grid['manualDraftsByDay']),
            'specialCategories' => $this->findSpecialCategories(),
            // Clé historique : présence de publications, indépendamment de la preuve manuelle.
            'hasValidatedWeek' => $state['hasPublishedDiffusions'],
            'gridMode' => $mode,
        ];
    }

    public function hasDraftConflicts(\DateTimeImmutable $weekStart): bool
    {
        $grid = $this->prepareOccupations($weekStart, $weekStart->modify('+7 days'), 'draft');

        return $this->hasOccupationConflicts($grid['daySegments'], $grid['manualDraftsByDay']);
    }

    private function hasOccupationConflicts(array $daySegments, array $manualDraftsByDay): bool
    {
        foreach ([$daySegments, $manualDraftsByDay] as $days) {
            foreach ($days as $items) {
                foreach ($items as $item) {
                    if (!empty($item['hasConflict'])) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function prepareOccupations(
        \DateTimeImmutable $weekStart,
        \DateTimeImmutable $weekEnd,
        string $mode,
    ): array {
        $daySegments = $this->programmationGridBuilder->buildForWeek($weekStart, $weekEnd);

        $daySegments = $this->gridOccurrenceProjectionService->applyForWeek(
            $daySegments,
            $weekStart,
            $weekEnd
        );

        $hydratedGrid = 'diffusion' === $mode
            ? $this->hydrateDiffusionGrid($daySegments, $weekStart, $weekEnd)
            : $this->hydrateDraftGrid($daySegments, $weekStart, $weekEnd);

        $daySegments = $this->gridConflictDetector->detectForWeek(
            $hydratedGrid['daySegments'],
            $hydratedGrid['manualDraftsByDay'],
            $mode
        );

        return [
            'daySegments' => $daySegments,
            'manualDraftsByDay' => $hydratedGrid['manualDraftsByDay'],
        ];
    }

    private function hydrateDraftGrid(
        array $daySegments,
        \DateTimeImmutable $weekStart,
        \DateTimeImmutable $weekEnd
    ): array {
        $drafts = $this->draftRepository->findByWeek($weekStart, $weekEnd);

        $extraDraftLookupPairs = [];

        foreach ($daySegments as $segments) {
            foreach ($segments as $seg) {
                $slotId = $seg['slotId'] ?? null;
                $originalStartsAt = $seg['originalStartsAt'] ?? null;
                $startsAt = $seg['startsAt'] ?? null;

                if (!$slotId || !$originalStartsAt || !$startsAt) {
                    continue;
                }

                if ($originalStartsAt === $startsAt) {
                    continue;
                }

                $originalDate = $originalStartsAt instanceof \DateTimeInterface
                    ? \DateTimeImmutable::createFromInterface($originalStartsAt)
                    : new \DateTimeImmutable((string) $originalStartsAt);

                $key = sprintf('%d|%s', (int) $slotId, $originalDate->format('Y-m-d H:i:s'));

                $extraDraftLookupPairs[$key] = [
                    'slotId' => (int) $slotId,
                    'startsAt' => $originalDate,
                ];
            }
        }

        if ([] !== $extraDraftLookupPairs) {
            $extraDrafts = $this->draftRepository->findRegularDraftsBySlotAndStartsAtPairs(
                array_values($extraDraftLookupPairs)
            );

            $drafts = array_merge($drafts, $extraDrafts);
        }

        $draftIndex = [];
        $manualDraftsByDay = array_fill(0, 7, []);

        foreach ($drafts as $draft) {
            if (!$draft instanceof DiffusionDraft) {
                continue;
            }

            $startsAt = $draft->getHoraireDiffusion();

            if (!$startsAt instanceof \DateTimeInterface) {
                continue;
            }

            if ($draft->getSlot() instanceof ProgrammationRuleSlot) {
                $key = $this->buildDraftKey(
                    $draft->getSlot()->getId(),
                    $startsAt
                );

                if (null !== $key) {
                    $draftIndex[$key] = $draft;
                }

                continue;
            }

            $dayIndex = $this->getManualDraftDayIndex($startsAt, $weekStart, $weekEnd);

            if (null === $dayIndex) {
                continue;
            }

            $duration = $draft->getDurationMinutes() ?? $draft->getEmission()?->getDuree() ?? 15;

            if ($duration < 1) {
                $duration = 15;
            }

            $minutesFromMidnight = ((int) $startsAt->format('H') * 60) + (int) $startsAt->format('i');
            $startIndex = max(0, min(95, (int) floor($minutesFromMidnight / 15)));

            $manualDraftsByDay[$dayIndex][] = [
                'id' => $draft->getId(),
                'startIndex' => $startIndex,
                'duration' => $duration,
                'startsAt' => $startsAt->format('Y-m-d H:i:s'),
                'endsAt' => $this->manualEnd($startsAt, $draft->getEndsAt(), $duration),
                'title' => $draft->getEmission()?->getTitre() ?? 'Émission',
                'categoryTitle' => $draft->getEmission()?->getCategorie()?->getTitre() ?? 'Hors règle',
                'categorySlug' => $draft->getEmission()?->getCategorie()?->getSlug() ?? '',
                'draftType' => $draft->getDraftType(),
                'emissionId' => $draft->getEmission()?->getId(),
                'assigned' => true,
                'isManualDraft' => true,
                'emissionIsAutoGenerated' => $draft->getEmission()?->isAutoGenerated() ?? false,
                'broadcastRank' => $draft->getNombreDiffusion(),
                'nombreDiffusion' => $draft->getNombreDiffusion(),
                'assignmentGroupKey' => $draft->getAssignmentGroupKey(),
            ];
        }

        foreach ($manualDraftsByDay as &$draftsForDay) {
            usort(
                $draftsForDay,
                static fn(array $a, array $b): int => strcmp($a['startsAt'], $b['startsAt'])
            );
        }
        unset($draftsForDay);

        $daySegments = $this->hideCoveredGhostSegments(
            $daySegments,
            $manualDraftsByDay
        );

        foreach ($daySegments as &$segments) {
            foreach ($segments as &$seg) {
                $seg['assigned'] = false;
                $seg['emissionId'] = null;
                $seg['emissionTitle'] = null;
                $seg['emissionIsAutoGenerated'] = false;
                $seg['draftId'] = null;
                $seg['categoryTitle'] = $seg['categoryTitle'] ?? ($seg['title'] ?? 'Catégorie inconnue');
                $seg['categorySlug'] = $seg['categorySlug'] ?? null;
                $seg['displayTitle'] = $seg['title'] ?? 'Créneau';

                $slotId = $seg['slotId'] ?? null;
                $startsAt = $seg['originalStartsAt'] ?? $seg['startsAt'] ?? null;

                if (!$slotId || !$startsAt) {
                    continue;
                }

                if (
                    ($seg['isBlocking'] ?? true) === false ||
                    ($seg['isCancelled'] ?? false) === true ||
                    ($seg['isRescheduledOrigin'] ?? false) === true
                ) {
                    continue;
                }

                $startsAtDate = $startsAt instanceof \DateTimeInterface
                    ? \DateTimeImmutable::createFromInterface($startsAt)
                    : new \DateTimeImmutable((string) $startsAt);

                $key = $this->buildDraftKey((int) $slotId, $startsAtDate);

                if (!isset($draftIndex[$key])) {
                    continue;
                }

                $draft = $draftIndex[$key];
                $emission = $draft->getEmission();

                if ($emission instanceof Emission) {
                    $seg['assigned'] = true;
                    $seg['draftId'] = $draft->getId();
                    $this->applyRegularSchedule($seg, $draft);

                    $seg['emissionId'] = $emission->getId();
                    $seg['emissionTitle'] = $emission->getTitre();
                    $seg['displayTitle'] = $emission->getTitre();
                    $seg['emissionIsAutoGenerated'] = $emission->isAutoGenerated();

                    $seg['categoryTitle'] = $emission->getCategorie()?->getTitre()
                        ?? $seg['categoryTitle'];

                    $seg['categorySlug'] = $emission->getCategorie()?->getSlug()
                        ?? $seg['categorySlug'];
                }
            }
        }
        unset($segments, $seg);

        return [
            'daySegments' => $daySegments,
            'manualDraftsByDay' => $manualDraftsByDay,
        ];
    }

    private function hydrateDiffusionGrid(
        array $daySegments,
        \DateTimeImmutable $weekStart,
        \DateTimeImmutable $weekEnd
    ): array {
        /*
     * La grille validée ne doit afficher que les Diffusion
     * actuellement publiées.
     *
     * Les Diffusion "unpublished" restent volontairement en base :
     * elles peuvent être réutilisées lors d'une future revalidation
     * de la semaine, mais ne représentent plus l'état validé courant.
     */
        $diffusions = $this->diffusionRepository->findPublishedByWeek(
            $weekStart,
            $weekEnd
        );

        $diffusionIndex = [];
        $manualDiffusionsByDay = array_fill(0, 7, []);

        foreach ($diffusions as $diffusion) {
            $startsAt = $diffusion->getHoraireDiffusion();

            if (!$startsAt instanceof \DateTimeInterface) {
                continue;
            }

            $diffusionIndex[$diffusion->getId()] = $diffusion;
        }

        $matches = $this->matchPublishedDiffusions($diffusionIndex, $daySegments);
        foreach ($daySegments as $day => &$segments) {
            foreach ($segments as $index => &$seg) {
                $seg['assigned'] = false;
                $seg['emissionId'] = null;
                $seg['emissionTitle'] = null;
                $seg['emissionIsAutoGenerated'] = false;
                $seg['isAix'] = ($seg['categoryEditorId'] ?? null)
                    === self::AIX_EDITOR_ID;
                $seg['draftId'] = null;
                $seg['diffusionId'] = null;
                $seg['categoryTitle'] = $seg['categoryTitle']
                    ?? ($seg['title'] ?? 'Catégorie inconnue');
                $seg['categorySlug'] = $seg['categorySlug'] ?? null;
                $seg['displayTitle'] = $seg['title'] ?? 'Créneau';
                $seg['isValidatedDiffusion'] = false;
                $seg['isReadonly'] = false;
                $seg['sourceType'] = 'empty';
                $seg['hasCoveredGhost'] = false;
                $seg['coveredGhost'] = null;

                $id = $matches[$day][$index] ?? null;
                if (null === $id) {
                    continue;
                }

                $diffusion = $diffusionIndex[$id];
                $emission = $diffusion->getEmission();

                if (!$emission instanceof Emission) {
                    continue;
                }

                $seg['assigned'] = true;
                $seg['draftId'] = null;
                $seg['diffusionId'] = $diffusion->getId();

                $seg['emissionId'] = $emission->getId();
                $seg['emissionTitle'] = $emission->getTitre();
                $seg['displayTitle'] = $emission->getTitre();
                $seg['emissionIsAutoGenerated'] = $emission->isAutoGenerated();

                $seg['categoryTitle'] = $emission->getCategorie()?->getTitre()
                    ?? $seg['categoryTitle'];

                $seg['categorySlug'] = $emission->getCategorie()?->getSlug()
                    ?? $seg['categorySlug'];

                $seg['broadcastRank'] = $diffusion->getNombreDiffusion();
                $seg['nombreDiffusion'] = $diffusion->getNombreDiffusion();
                $seg['assignmentGroupKey'] = $diffusion->getAssignmentGroupKey();

                $seg['isValidatedDiffusion'] = true;
                $seg['isReadonly'] = true;
                $seg['sourceType'] = 'diffusion';

                $this->applyRegularSchedule($seg, $diffusion);
                unset($diffusionIndex[$id]);
            }
        }
        unset($segments, $seg);

        /*
     * Un ancien emplacement annulé ou déplacé peut être recouvert
     * par une émission réellement publiée.
     *
     * Dans ce cas, le ghost ne doit pas rester un second segment
     * graphique concurrent au même emplacement.
     *
     * On conserve néanmoins toutes ses métadonnées sur le segment
     * effectif afin que l'administration puisse afficher l'exception
     * et, le cas échéant, proposer sa restauration.
     */
        foreach ($daySegments as $dayIndex => $segments) {
            $coveredGhostIndexes = [];

            foreach ($segments as $ghostIndex => $ghost) {
                $isGhost =
                    ($ghost['isCancelled'] ?? false) === true
                    || ($ghost['isRescheduledOrigin'] ?? false) === true;

                if (!$isGhost) {
                    continue;
                }

                $ghostStartsAtRaw = $ghost['originalStartsAt']
                    ?? $ghost['startsAt']
                    ?? null;

                $ghostEndsAtRaw = $ghost['endsAt'] ?? null;

                if (!$ghostStartsAtRaw || !$ghostEndsAtRaw) {
                    continue;
                }

                $ghostStartsAt = $ghostStartsAtRaw instanceof \DateTimeInterface
                    ? \DateTimeImmutable::createFromInterface($ghostStartsAtRaw)
                    : new \DateTimeImmutable((string) $ghostStartsAtRaw);

                $ghostEndsAt = $ghostEndsAtRaw instanceof \DateTimeInterface
                    ? \DateTimeImmutable::createFromInterface($ghostEndsAtRaw)
                    : new \DateTimeImmutable((string) $ghostEndsAtRaw);

                foreach ($segments as $effectiveIndex => $effectiveSegment) {
                    if ($effectiveIndex === $ghostIndex) {
                        continue;
                    }

                    if (($effectiveSegment['assigned'] ?? false) !== true) {
                        continue;
                    }

                    if (($effectiveSegment['isBlocking'] ?? true) === false) {
                        continue;
                    }

                    if (
                        ($effectiveSegment['isCancelled'] ?? false) === true
                        || ($effectiveSegment['isRescheduledOrigin'] ?? false) === true
                    ) {
                        continue;
                    }

                    $effectiveStartsAtRaw = $effectiveSegment['startsAt'] ?? null;
                    $effectiveEndsAtRaw = $effectiveSegment['endsAt'] ?? null;

                    if (!$effectiveStartsAtRaw || !$effectiveEndsAtRaw) {
                        continue;
                    }

                    $effectiveStartsAt = $effectiveStartsAtRaw instanceof \DateTimeInterface
                        ? \DateTimeImmutable::createFromInterface($effectiveStartsAtRaw)
                        : new \DateTimeImmutable((string) $effectiveStartsAtRaw);

                    $effectiveEndsAt = $effectiveEndsAtRaw instanceof \DateTimeInterface
                        ? \DateTimeImmutable::createFromInterface($effectiveEndsAtRaw)
                        : new \DateTimeImmutable((string) $effectiveEndsAtRaw);

                    $overlaps =
                        $effectiveStartsAt < $ghostEndsAt
                        && $effectiveEndsAt > $ghostStartsAt;

                    if (!$overlaps) {
                        continue;
                    }

                    $daySegments[$dayIndex][$effectiveIndex]['hasCoveredGhost'] = true;

                    $daySegments[$dayIndex][$effectiveIndex]['coveredGhost'] = [
                        'segmentKey' => $ghost['segmentKey'] ?? null,
                        'slotId' => $ghost['slotId'] ?? null,
                        'ruleId' => $ghost['ruleId'] ?? null,
                        'ruleNumber' => $ghost['ruleNumber'] ?? null,
                        'ruleDisplayName' => $ghost['ruleDisplayName'] ?? null,
                        'title' => $ghost['title']
                            ?? $ghost['categoryTitle']
                            ?? 'Créneau',
                        'categoryTitle' => $ghost['categoryTitle']
                            ?? $ghost['title']
                            ?? 'Catégorie inconnue',
                        'categorySlug' => $ghost['categorySlug'] ?? null,
                        'startsAt' => $ghost['startsAt'] ?? null,
                        'endsAt' => $ghost['endsAt'] ?? null,
                        'originalStartsAt' => $ghost['originalStartsAt']
                            ?? $ghost['startsAt']
                            ?? null,
                        'rescheduledStartsAt' => $ghost['rescheduledStartsAt'] ?? null,
                        'rescheduledEndsAt' => $ghost['rescheduledEndsAt'] ?? null,
                        'projectionType' => $ghost['projectionType'] ?? null,
                        'isCancelled' => ($ghost['isCancelled'] ?? false) === true,
                        'isRescheduledOrigin' => ($ghost['isRescheduledOrigin'] ?? false) === true,
                        'canRestore' => ($ghost['canRestore'] ?? false) === true,
                        'isBlocking' => ($ghost['isBlocking'] ?? true) === true,
                    ];

                    $coveredGhostIndexes[$ghostIndex] = true;

                    break;
                }
            }

            if ([] !== $coveredGhostIndexes) {
                $daySegments[$dayIndex] = array_values(
                    array_filter(
                        $daySegments[$dayIndex],
                        static fn(
                            array $segment,
                            int $index
                        ): bool => !isset($coveredGhostIndexes[$index]),
                        ARRAY_FILTER_USE_BOTH
                    )
                );
            }
        }

        foreach ($diffusionIndex as $diffusion) {
            $startsAt = $diffusion->getHoraireDiffusion();

            if (!$startsAt instanceof \DateTimeInterface) {
                continue;
            }

            $dayIndex = $this->getManualDraftDayIndex(
                $startsAt,
                $weekStart,
                $weekEnd
            );

            if (null === $dayIndex) {
                continue;
            }

            $duration = $diffusion->getDurationMinutes()
                ?? $diffusion->getEmission()?->getDuree()
                ?? 15;

            if ($duration < 1) {
                $duration = 15;
            }

            $minutesFromMidnight =
                ((int) $startsAt->format('H') * 60)
                + (int) $startsAt->format('i');

            $startIndex = max(
                0,
                min(
                    95,
                    (int) floor($minutesFromMidnight / 15)
                )
            );

            $emission = $diffusion->getEmission();

            $isAix = $emission
                ?->getCategorie()
                ?->getEditeur()
                ?->getId() === self::AIX_EDITOR_ID;

            $manualDiffusionsByDay[$dayIndex][] = [
                'id' => $diffusion->getId(),
                'diffusionId' => $diffusion->getId(),
                'draftId' => null,
                'startIndex' => $startIndex,
                'duration' => $duration,
                'startsAt' => $startsAt->format('Y-m-d H:i:s'),
                'endsAt' => $this->manualEnd($startsAt, $diffusion->getEndsAt(), $duration),
                'title' => $diffusion->getEmission()?->getTitre() ?? 'Émission',
                'categoryTitle' => $diffusion->getEmission()?->getCategorie()?->getTitre() ?? 'Hors règle',
                'categorySlug' => $diffusion->getEmission()?->getCategorie()?->getSlug() ?? '',
                'isAix' => $isAix,
                'draftType' => 'validated_diffusion',
                'emissionId' => $diffusion->getEmission()?->getId(),
                'assigned' => true,
                'isManualDraft' => false,
                'isValidatedDiffusion' => true,
                'isReadonly' => true,
                'sourceType' => 'diffusion',
                'emissionIsAutoGenerated' => $diffusion->getEmission()?->isAutoGenerated() ?? false,
                'broadcastRank' => $diffusion->getNombreDiffusion(),
                'nombreDiffusion' => $diffusion->getNombreDiffusion(),
                'assignmentGroupKey' => $diffusion->getAssignmentGroupKey(),
            ];
        }

        foreach ($manualDiffusionsByDay as &$diffusionsForDay) {
            usort(
                $diffusionsForDay,
                static fn(array $a, array $b): int => strcmp(
                    $a['startsAt'],
                    $b['startsAt']
                )
            );
        }
        unset($diffusionsForDay);

        return [
            'daySegments' => $daySegments,
            'manualDraftsByDay' => $manualDiffusionsByDay,
        ];
    }

    /**
     * @param array<int, Diffusion> $diffusions
     * @return array<int, array<int, int>> Identifiants par jour et position du segment.
     */
    private function matchPublishedDiffusions(array $diffusions, array $daySegments): array
    {
        if ([] === $diffusions) {
            return [];
        }

        $links = [];
        foreach ($this->draftRepository->findByPublishedDiffusionIds(array_keys($diffusions)) as $draft) {
            $links[$draft->getPublishedDiffusion()->getId()][] = $draft;
        }

        $candidates = [];
        foreach ($diffusions as $id => $diffusion) {
            $time = $diffusion->getHoraireDiffusion()->format('Y-m-d H:i:s');
            $drafts = $links[$id] ?? [];
            if ([] === $drafts) {
                // Seules les publications sans draft sont candidates par horaire seul.
                $candidates[$time][] = $id;
                continue;
            }

            if (1 !== count($drafts) || !$drafts[0]->isRegular()) {
                continue;
            }

            $draft = $drafts[0];
            $origin = $this->buildDraftKey($draft->getSlot()?->getId(), $draft->getHoraireDiffusion());
            if (null !== $origin) {
                $candidates[$origin . '|' . $time][] = $id;
            }
        }

        $targets = [];
        foreach ($daySegments as $day => $segments) {
            foreach ($segments as $index => $seg) {
                $start = $seg['startsAt'] ?? null;
                if (!$start || false === ($seg['isBlocking'] ?? true)
                    || true === ($seg['isCancelled'] ?? false)
                    || true === ($seg['isRescheduledOrigin'] ?? false)
                ) {
                    continue;
                }

                $time = $start instanceof \DateTimeInterface ? $start->format('Y-m-d H:i:s') : $start;
                $original = $seg['originalStartsAt'] ?? $start;
                $origin = $this->buildDraftKey(
                    $seg['slotId'] ?? null,
                    $original instanceof \DateTimeInterface ? $original : new \DateTimeImmutable($original)
                );
                $key = $origin . '|' . $time;
                if (!isset($candidates[$key])) {
                    $key = $time;
                }
                if (isset($candidates[$key])) {
                    $targets[$key][] = [$day, $index];
                }
            }
        }

        // Sans correspondance unique dans les deux sens, conserver la diffusion indépendante.
        $matches = [];
        foreach ($targets as $key => $positions) {
            if (1 === count($positions) && 1 === count($candidates[$key])) {
                [$day, $index] = $positions[0];
                $matches[$day][$index] = $candidates[$key][0];
            }
        }

        return $matches;
    }

    private function manualEnd(\DateTimeInterface $start, ?\DateTimeInterface $end, int $duration): string
    {
        $end ??= \DateTimeImmutable::createFromInterface($start)->modify("+$duration minutes");

        return $end->format('Y-m-d H:i:s');
    }

    private function applyRegularSchedule(array &$segment, DiffusionDraft|Diffusion $assignment): void
    {
        $start = $segment['startsAt'] ?? null;
        if (!is_string($start)) {
            return;
        }

        // Le draft est indexé à l'origine, la diffusion à son horaire publié.
        $storedStart = $assignment instanceof DiffusionDraft
            ? ($segment['originalStartsAt'] ?? $start)
            : $start;
        $startsAt = $assignment->getHoraireDiffusion();
        $duration = $assignment->getDurationMinutes();
        $endsAt = $assignment->getEndsAt();
        if (null === $startsAt || null === $duration || $duration < 1 || null === $endsAt
            || $startsAt->format('Y-m-d H:i:s') !== $storedStart
        ) {
            return;
        }

        // Garder la réservation intacte si le calendrier enregistré est incohérent.
        $expectedEnd = \DateTimeImmutable::createFromInterface($startsAt)->modify("+$duration minutes");
        if ($expectedEnd->format('Y-m-d H:i:s') !== $endsAt->format('Y-m-d H:i:s')) {
            return;
        }

        if ($storedStart !== $start) {
            $destination = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $start, new \DateTimeZone('Europe/Paris'));
            if (!$destination || $destination->format('Y-m-d H:i:s') !== $start) {
                return;
            }

            $endsAt = $destination->modify("+$duration minutes");
        }

        $segment['duration'] = $duration;
        $segment['endsAt'] = $endsAt->format('Y-m-d H:i:s');
    }

    private function getManualDraftDayIndex(
        \DateTimeInterface $startsAt,
        \DateTimeImmutable $weekStart,
        \DateTimeImmutable $weekEnd
    ): ?int {
        $date = \DateTimeImmutable::createFromInterface($startsAt);

        if ($date < $weekStart || $date >= $weekEnd) {
            return null;
        }

        $diffDays = $weekStart->diff($date->setTime(0, 0, 0))->days;

        if (false === $diffDays || $diffDays < 0 || $diffDays > 6) {
            return null;
        }

        return $diffDays;
    }

    private function buildDraftKey(?int $slotId, ?\DateTimeInterface $horaire): ?string
    {
        if (null === $slotId || null === $horaire) {
            return null;
        }

        return $slotId . '|' . $horaire->format('Y-m-d H:i:s');
    }

    private function findSpecialCategories(): array
    {
        return $this->categoriesRepository->createQueryBuilder('c')
            ->andWhere('c.active = :active')
            ->andWhere('c.softDelete = :softDelete')
            ->setParameter('active', true)
            ->setParameter('softDelete', false)
            ->orderBy('c.titre', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Masque les représentations fantômes des occurrences régulières
     * annulées ou déplacées lorsqu'un draft manuel les recouvre.
     *
     * Important :
     * cette méthode ne modifie aucune donnée persistée.
     * L'arbitrage reste intact en base.
     *
     * Si le draft manuel est supprimé, le fantôme sera donc de nouveau
     * présent lors de la prochaine construction de la grille et pourra
     * être restauré.
     *
     * @param array<int, array<int, array<string, mixed>>> $daySegments
     * @param array<int, array<int, array<string, mixed>>> $manualDraftsByDay
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function hideCoveredGhostSegments(
        array $daySegments,
        array $manualDraftsByDay
    ): array {
        foreach ($daySegments as $dayIndex => $segments) {
            $manualDrafts = $manualDraftsByDay[$dayIndex] ?? [];

            if ([] === $manualDrafts) {
                continue;
            }

            $daySegments[$dayIndex] = array_values(
                array_filter(
                    $segments,
                    static function (array $segment) use ($manualDrafts): bool {
                        $isGhost =
                            ($segment['isCancelled'] ?? false) === true
                            || ($segment['isRescheduledOrigin'] ?? false) === true;

                        /*
                     * Un segment régulier normal ou un segment réellement
                     * déplacé reste totalement inchangé.
                     */
                        if (!$isGhost) {
                            return true;
                        }

                        $segmentStartsAtRaw =
                            $segment['originalStartsAt']
                            ?? $segment['startsAt']
                            ?? null;

                        $segmentEndsAtRaw =
                            $segment['endsAt']
                            ?? null;

                        if (!$segmentStartsAtRaw || !$segmentEndsAtRaw) {
                            return true;
                        }

                        $segmentStartsAt =
                            $segmentStartsAtRaw instanceof \DateTimeInterface
                            ? \DateTimeImmutable::createFromInterface(
                                $segmentStartsAtRaw
                            )
                            : new \DateTimeImmutable(
                                (string) $segmentStartsAtRaw
                            );

                        $segmentEndsAt =
                            $segmentEndsAtRaw instanceof \DateTimeInterface
                            ? \DateTimeImmutable::createFromInterface(
                                $segmentEndsAtRaw
                            )
                            : new \DateTimeImmutable(
                                (string) $segmentEndsAtRaw
                            );

                        foreach ($manualDrafts as $manualDraft) {
                            $manualStartsAtRaw =
                                $manualDraft['startsAt'] ?? null;

                            $manualEndsAtRaw =
                                $manualDraft['endsAt'] ?? null;

                            if (!$manualStartsAtRaw || !$manualEndsAtRaw) {
                                continue;
                            }

                            $manualStartsAt =
                                $manualStartsAtRaw instanceof \DateTimeInterface
                                ? \DateTimeImmutable::createFromInterface(
                                    $manualStartsAtRaw
                                )
                                : new \DateTimeImmutable(
                                    (string) $manualStartsAtRaw
                                );

                            $manualEndsAt =
                                $manualEndsAtRaw instanceof \DateTimeInterface
                                ? \DateTimeImmutable::createFromInterface(
                                    $manualEndsAtRaw
                                )
                                : new \DateTimeImmutable(
                                    (string) $manualEndsAtRaw
                                );

                            /*
                         * Chevauchement réel entre deux intervalles :
                         *
                         * manuel :   [----------]
                         * fantôme :       [----------]
                         *
                         * Les bornes qui se touchent seulement ne sont
                         * pas considérées comme un chevauchement.
                         */
                            if (
                                $manualStartsAt < $segmentEndsAt
                                && $manualEndsAt > $segmentStartsAt
                            ) {
                                return false;
                            }
                        }

                        return true;
                    }
                )
            );
        }

        return $daySegments;
    }
}
