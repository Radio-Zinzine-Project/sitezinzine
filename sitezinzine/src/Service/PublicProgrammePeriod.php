<?php

declare(strict_types=1);

namespace App\Service;

final readonly class PublicProgrammePeriod
{
    public \DateTimeImmutable $endExclusive;

    private function __construct(public \DateTimeImmutable $start)
    {
        $this->endExclusive = $start->modify('+8 days');
    }

    public static function containing(\DateTimeImmutable $date): self
    {
        $local = $date->setTimezone(new \DateTimeZone('Europe/Paris'));

        return new self($local->modify('monday this week')->setTime(0, 0));
    }

    /** @return list<\DateTimeImmutable> */
    public function dates(): array
    {
        $dates = [];
        for ($date = $this->start; $date < $this->endExclusive; $date = $date->modify('+1 day')) {
            $dates[] = $date;
        }

        return $dates;
    }

    public function previous(): self
    {
        return new self($this->start->modify('-7 days'));
    }

    public function next(): self
    {
        return new self($this->start->modify('+7 days'));
    }

    public function isHistorical(self $current): bool
    {
        return $this->start < $current->start;
    }

    public function isAccessible(?self $first, self $current): bool
    {
        return $this->start == $current->start
            || (null !== $first && $this->start >= $first->start && $this->isHistorical($current));
    }
}
