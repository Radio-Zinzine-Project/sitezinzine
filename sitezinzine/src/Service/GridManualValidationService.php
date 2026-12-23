<?php

declare(strict_types=1);

namespace App\Service;

final readonly class GridManualValidationService
{
    public function __construct(
        private GridWeekValidation $validation,
        private GridViewBuilder $grid,
        private GridPublicationService $publication,
    ) {}

    public function validateWeek(\DateTimeImmutable $date): array
    {
        return $this->validation->changeManually($date, true, function (\DateTimeImmutable $week): array {
            if ($this->grid->hasDraftConflicts($week)) {
                throw new \DomainException(
                    'Impossible de valider la semaine. Des conflits de programmation subsistent dans la grille. Veuillez les résoudre avant de procéder à la validation.'
                );
            }

            return $this->publication->publishWeek($week);
        });
    }
}
