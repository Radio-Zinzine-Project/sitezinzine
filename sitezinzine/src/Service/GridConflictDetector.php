<?php

declare(strict_types=1);

namespace App\Service;

class GridConflictDetector
{
    /**
     * @param array<int, array<int, array<string, mixed>>> $daySegments
     * @param array<int, array<int, array<string, mixed>>> $manualDraftsByDay Enrichies sur place, déjà triées par début.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function detectForWeek(array $daySegments, array &$manualDraftsByDay = [], string $source = 'draft'): array
    {
        foreach ($daySegments as $day => &$segments) {
            $mixed = !empty($manualDraftsByDay[$day]);
            $segments = $this->detectForDay($segments, $source);
            if ($mixed) {
                $this->addMixedConflicts($segments, $manualDraftsByDay[$day], $source);
            }
        }
        unset($segments);

        return $daySegments;
    }

    /**
     * @param array<int, array<string, mixed>> $segments
     *
     * @return array<int, array<string, mixed>>
     */
    public function detectForDay(array $segments, ?string $source = null): array
    {
        foreach ($segments as &$segment) {
            $this->resetConflicts($segment);
        }
        unset($segment);

        usort(
            $segments,
            static function (array $a, array $b): int {
                $startsAtComparison = strcmp((string) ($a['startsAt'] ?? ''), (string) ($b['startsAt'] ?? ''));

                if (0 !== $startsAtComparison) {
                    return $startsAtComparison;
                }

                return ((int) ($a['duration'] ?? 0)) <=> ((int) ($b['duration'] ?? 0));
            }
        );

        $count = count($segments);

        for ($i = 0; $i < $count; $i++) {
            if (($segments[$i]['isBlocking'] ?? true) === false) {
                continue;
            }

            $currentStart = new \DateTimeImmutable((string) $segments[$i]['startsAt']);
            $currentEnd = new \DateTimeImmutable((string) $segments[$i]['endsAt']);

            for ($j = $i + 1; $j < $count; $j++) {
                if (($segments[$j]['isBlocking'] ?? true) === false) {
                    continue;
                }

                $nextStart = new \DateTimeImmutable((string) $segments[$j]['startsAt']);
                $nextEnd = new \DateTimeImmutable((string) $segments[$j]['endsAt']);

                if ($nextStart >= $currentEnd) {
                    break;
                }

                if (!$this->segmentsOverlap($currentStart, $currentEnd, $nextStart, $nextEnd)) {
                    continue;
                }

                $conflictType = $this->resolveConflictType($segments[$i], $segments[$j]);
                $conflictSeverity = $this->resolveConflictSeverity($currentStart, $currentEnd, $nextStart, $nextEnd);

                $this->recordConflict(
                    $segments[$i], $this->regularReference($segments[$j], $source), $conflictType, $conflictSeverity, $source
                );
                $this->recordConflict(
                    $segments[$j], $this->regularReference($segments[$i], $source), $conflictType, $conflictSeverity, $source
                );
            }
        }

        return $segments;
    }

    private function resetConflicts(array &$item): void
    {
        $item['hasConflict'] = false;
        $item['conflictType'] = null;
        $item['conflictSeverity'] = null;
        $item['conflictCount'] = 0;
        $item['conflictWith'] = [];
    }

    private function addMixedConflicts(array &$segments, array &$manuals, string $source): void
    {
        foreach ($manuals as &$manual) {
            $this->resetConflicts($manual);
        }
        unset($manual);

        // Les deux listes sont triées par début. Une fin déjà dépassée le restera.
        $first = 0;
        $count = count($manuals);
        $zone = new \DateTimeZone('Europe/Paris');
        foreach ($segments as &$segment) {
            if (false === ($segment['isBlocking'] ?? true) || !empty($segment['isCancelled'])
                || !empty($segment['isRescheduledOrigin'])
            ) {
                continue;
            }

            while ($first < $count && $manuals[$first]['endsAt'] <= $segment['startsAt']) {
                ++$first;
            }
            if ($first === $count) {
                break;
            }

            $start = new \DateTimeImmutable($segment['startsAt'], $zone);
            $end = new \DateTimeImmutable($segment['endsAt'], $zone);
            for ($i = $first; $i < $count && $manuals[$i]['startsAt'] < $segment['endsAt']; ++$i) {
                $manual = $manuals[$i];
                $otherStart = new \DateTimeImmutable($manual['startsAt'], $zone);
                $otherEnd = new \DateTimeImmutable($manual['endsAt'], $zone);
                if (!$this->segmentsOverlap($start, $end, $otherStart, $otherEnd)) {
                    continue;
                }

                $type = 'regular_manual_overlap';
                $severity = $this->resolveConflictSeverity($start, $end, $otherStart, $otherEnd);
                $this->recordConflict($segment, [
                    'kind' => 'manual',
                    'draftId' => 'draft' === $source ? $manual['id'] : null,
                    'diffusionId' => $manual['diffusionId'] ?? null,
                    'draftType' => $manual['draftType'],
                    'title' => $manual['title'],
                    'categoryTitle' => $manual['categoryTitle'],
                    'broadcastRank' => $manual['broadcastRank'],
                    'startsAt' => $manual['startsAt'],
                    'endsAt' => $manual['endsAt'],
                ], $type, $severity, $source);
                $this->recordConflict($manuals[$i], $this->regularReference($segment, $source), $type, $severity, $source);
            }
        }
        unset($segment);
    }

    private function segmentsOverlap(
        \DateTimeImmutable $startA,
        \DateTimeImmutable $endA,
        \DateTimeImmutable $startB,
        \DateTimeImmutable $endB
    ): bool {
        return $startA < $endB && $endA > $startB;
    }

    /**
     * @param array<string, mixed> $segmentA
     * @param array<string, mixed> $segmentB
     */
    private function resolveConflictType(array $segmentA, array $segmentB): string
    {
        if (($segmentA['slotId'] ?? null) === ($segmentB['slotId'] ?? null)) {
            return 'same_slot_overlap';
        }

        if (($segmentA['ruleId'] ?? null) === ($segmentB['ruleId'] ?? null)) {
            return 'same_rule_overlap';
        }

        return 'rule_overlap';
    }

    private function resolveConflictSeverity(
        \DateTimeImmutable $startA,
        \DateTimeImmutable $endA,
        \DateTimeImmutable $startB,
        \DateTimeImmutable $endB
    ): string {
        $sameStart = $startA == $startB;
        $sameEnd = $endA == $endB;

        if ($sameStart && $sameEnd) {
            return 'total';
        }

        if (($startA <= $startB && $endA >= $endB) || ($startB <= $startA && $endB >= $endA)) {
            return 'contained';
        }

        return 'partial';
    }

    private function mergeConflictType(?string $currentType, string $newType): string
    {
        if (null === $currentType) {
            return $newType;
        }

        if ($currentType === $newType) {
            return $currentType;
        }

        return 'multiple';
    }

    private function mergeConflictSeverity(?string $currentSeverity, string $newSeverity): string
    {
        if (null === $currentSeverity) {
            return $newSeverity;
        }

        if ($currentSeverity === $newSeverity) {
            return $currentSeverity;
        }

        $priority = [
            'partial' => 1,
            'contained' => 2,
            'total' => 3,
        ];

        return ($priority[$newSeverity] ?? 0) > ($priority[$currentSeverity] ?? 0)
            ? $newSeverity
            : $currentSeverity;
    }

    private function regularReference(array $other, ?string $source): array
    {
        $reference = [
            'segmentKey' => $other['segmentKey'] ?? null,
            'slotId' => $other['slotId'] ?? null,
            'ruleId' => $other['ruleId'] ?? null,
            'ruleNumber' => $other['ruleNumber'] ?? null,
            'ruleDisplayName' => $other['ruleDisplayName'] ?? null,
            'categoryTitle' => $other['categoryTitle'] ?? null,
            'broadcastRank' => $other['broadcastRank'] ?? null,
            'originalStartsAt' => $other['originalStartsAt'] ?? null,
            'startsAt' => $other['startsAt'] ?? null,
            'endsAt' => $other['endsAt'] ?? null,
            'isProjectedOverride' => $other['isProjectedOverride'] ?? false,
            'projectionType' => $other['projectionType'] ?? null,
        ];
        if (null !== $source) {
            $reference['draftId'] = $other['draftId'] ?? null;
            $reference['diffusionId'] = $other['diffusionId'] ?? null;
        }

        return $reference;
    }

    private function recordConflict(array &$item, array $reference, string $type, string $severity, ?string $source): void
    {
        $item['hasConflict'] = true;
        $item['conflictType'] = $this->mergeConflictType($item['conflictType'], $type);
        $item['conflictSeverity'] = $this->mergeConflictSeverity($item['conflictSeverity'], $severity);

        // Conserver le type de chaque paire même si le résumé passe à « multiple ».
        if (null !== $source) {
            $reference['kind'] ??= 'regular';
            $reference['sourceType'] = $source;
            $reference['conflictType'] = $type;
            $reference['conflictSeverity'] = $severity;
        }

        foreach ($item['conflictWith'] as $existing) {
            if (($existing['kind'] ?? 'regular') !== ($reference['kind'] ?? 'regular')) {
                continue;
            }
            if ('manual' === ($reference['kind'] ?? null)) {
                if ($existing['draftId'] === $reference['draftId'] && $existing['diffusionId'] === $reference['diffusionId']) {
                    return;
                }
            } elseif (($existing['segmentKey'] ?? null) === $reference['segmentKey']) {
                return;
            }
        }

        $item['conflictWith'][] = $reference;
        $item['conflictCount'] = count($item['conflictWith']);
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $daySegments
     *
     * @return array<int, array<string, mixed>>
     */
    public function findBlockingOverlapsForRange(
        array $daySegments,
        \DateTimeImmutable $startsAt,
        \DateTimeImmutable $endsAt
    ): array {
        $overlaps = [];

        foreach ($daySegments as $segments) {
            foreach ($segments as $segment) {
                if (($segment['isBlocking'] ?? true) === false) {
                    continue;
                }

                if (($segment['isCancelled'] ?? false) === true) {
                    continue;
                }

                if (empty($segment['startsAt']) || empty($segment['endsAt'])) {
                    continue;
                }

                $segmentStart = new \DateTimeImmutable((string) $segment['startsAt']);
                $segmentEnd = new \DateTimeImmutable((string) $segment['endsAt']);

                if ($this->segmentsOverlap($startsAt, $endsAt, $segmentStart, $segmentEnd)) {
                    $overlaps[] = $segment;
                }
            }
        }

        return $overlaps;
    }
}
