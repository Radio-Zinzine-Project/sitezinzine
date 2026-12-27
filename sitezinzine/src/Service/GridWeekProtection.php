<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\DiffusionRepository;

final readonly class GridWeekProtection
{
    public function __construct(
        private GridWeekValidation $validation,
        private DiffusionRepository $diffusions,
    ) {}

    public function isProtected(\DateTimeImmutable $date): bool
    {
        $start = RadioWeek::start($date->setTimezone(new \DateTimeZone('Europe/Paris')));
        return $this->validation->isManuallyValidated($start) || $this->hasPublications($start);
    }

    /** @return array{isManuallyValidated: bool, hasPublishedDiffusions: bool, isProtected: bool} */
    public function state(\DateTimeImmutable $date): array
    {
        $start = RadioWeek::start($date->setTimezone(new \DateTimeZone('Europe/Paris')));
        $validated = $this->validation->isManuallyValidated($start);
        $published = $this->hasPublications($start);

        return [
            'isManuallyValidated' => $validated,
            'hasPublishedDiffusions' => $published,
            'isProtected' => $validated || $published,
        ];
    }

    private function hasPublications(\DateTimeImmutable $start): bool
    {
        return $this->diffusions->hasDiffusionsBetween($start, $start->modify('+7 days'));
    }
}
