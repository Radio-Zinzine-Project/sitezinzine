<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\DiffusionDraft;
use App\Entity\GridSlotArbitration;
use App\Repository\DiffusionDraftRepository;
use App\Repository\GridSlotArbitrationRepository;

class GridPlacementConflictService
{
    public function __construct(
        private readonly DiffusionDraftRepository $draftRepository,
        private readonly GridSlotArbitrationRepository $arbitrationRepository,
        private readonly ProgrammationGridBuilder $programmationGridBuilder,
        private readonly GridOccurrenceProjectionService $gridOccurrenceProjectionService,
        private readonly GridConflictDetector $gridConflictDetector
    ) {
    }

    /**
     * @return DiffusionDraft[]
     */
    public function findBlockingDraftOverlaps(
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt,
        ?int $excludeDraftId = null
    ): array {
        $drafts = $this->draftRepository->findOverlappingDrafts(
            $startsAt,
            $endsAt,
            $excludeDraftId
        );

        return array_values(array_filter(
            $drafts,
            function (DiffusionDraft $draft): bool {
                if (DiffusionDraft::TYPE_REGULAR !== $draft->getDraftType()) {
                    return true;
                }

                $slot = $draft->getSlot();
                $draftStartsAt = $draft->getHoraireDiffusion();

                if (
                    null === $slot
                    || null === $slot->getId()
                    || !$draftStartsAt instanceof \DateTimeImmutable
                ) {
                    return true;
                }

                $arbitration = $this->arbitrationRepository->findOneBy([
                    'slot' => $slot,
                    'originalStartsAt' => $draftStartsAt,
                ]);

                if (!$arbitration instanceof GridSlotArbitration) {
                    return true;
                }

                return !(
                    $arbitration->isCancelAction()
                    || $arbitration->isRescheduleAction()
                );
            }
        ));
    }

    public function hasBlockingDraftOverlap(
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt,
        ?int $excludeDraftId = null
    ): bool {
        return [] !== $this->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt,
            $excludeDraftId
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findBlockingRegularOverlaps(
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt
    ): array {
        $weekStart = $this->getRadioWeekStart($startsAt);
        $weekEnd = $weekStart->modify('+7 days');

        $daySegments = $this->programmationGridBuilder->buildForWeek(
            $weekStart,
            $weekEnd
        );

        $daySegments = $this->gridOccurrenceProjectionService->applyForWeek(
            $daySegments,
            $weekStart,
            $weekEnd
        );

        $this->applyRegularOccupations($daySegments);

        return $this->gridConflictDetector->findBlockingOverlapsForRange(
            $daySegments,
            $startsAt,
            $endsAt
        );
    }

    private function applyRegularOccupations(array &$daySegments): void
    {
        $zone = new \DateTimeZone('Europe/Paris');
        $format = 'Y-m-d H:i:s';
        $pairs = [];
        $targets = [];

        // Une prolongation peut atteindre le candidat même si la réservation ne le touche pas.
        foreach ($daySegments as $day => $segments) {
            foreach ($segments as $index => $segment) {
                if (false === ($segment['isBlocking'] ?? true) || true === ($segment['isCancelled'] ?? false)) {
                    continue;
                }

                $slotId = $segment['slotId'] ?? null;
                $start = $segment['startsAt'] ?? null;
                $origin = $segment['originalStartsAt'] ?? $start;
                if (null === $slotId || !is_string($start) || !is_string($origin)) {
                    continue;
                }

                $original = \DateTimeImmutable::createFromFormat($format, $origin, $zone);
                $effective = $start === $origin ? $original : \DateTimeImmutable::createFromFormat($format, $start, $zone);
                if (!$original || $original->format($format) !== $origin
                    || !$effective || $effective->format($format) !== $start
                ) {
                    continue;
                }

                // Le draft reste à l'origine, même si le segment est projeté ailleurs.
                $key = $slotId . '_' . $origin;
                $pairs[$key] = ['slotId' => $slotId, 'startsAt' => $original];
                $targets[$key][] = [$day, $index, $effective];
            }
        }

        if ([] === $pairs) {
            return;
        }

        $drafts = $this->draftRepository->findRegularDraftsBySlotAndStartsAtPairs(array_values($pairs));
        foreach ($drafts as $draft) {
            $start = $draft->getHoraireDiffusion();
            $duration = $draft->getDurationMinutes();
            $end = $draft->getEndsAt();
            if (null === $start || null === $duration || $duration < 1 || null === $end
                || $start->modify("+$duration minutes")->format($format) !== $end->format($format)
            ) {
                continue;
            }

            $key = $draft->getSlot()->getId() . '_' . $start->format($format);
            foreach ($targets[$key] ?? [] as [$day, $index, $effective]) {
                $daySegments[$day][$index]['duration'] = $duration;
                $daySegments[$day][$index]['endsAt'] = $effective->modify("+$duration minutes")->format($format);
            }
        }
    }

    public function hasBlockingRegularOverlap(
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt
    ): bool {
        return [] !== $this->findBlockingRegularOverlaps(
            $startsAt,
            $endsAt
        );
    }

    public function hasBlockingOverlap(
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt,
        ?int $excludeDraftId = null
    ): bool {
        if ($this->hasBlockingRegularOverlap($startsAt, $endsAt)) {
            return true;
        }

        return $this->hasBlockingDraftOverlap(
            $startsAt,
            $endsAt,
            $excludeDraftId
        );
    }

    private function getRadioWeekStart(
        \DateTimeImmutable $date
    ): \DateTimeImmutable {
        $dayOfWeek = (int) $date->format('N');
        $daysSinceTuesday = ($dayOfWeek + 5) % 7;

        return $date
            ->modify(sprintf('-%d days', $daysSinceTuesday))
            ->setTime(0, 0);
    }
}
