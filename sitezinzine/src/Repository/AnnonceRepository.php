<?php

namespace App\Repository;

use SortDirection;

use App\Entity\Annonce;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Annonce>
 */
class AnnonceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Annonce::class);
    }

    /**
     * @return Annonce[] Returns an array of Annonce objects
     */
    public function findUpcomingAnnonces(): array
    {
        return $this->findUpcomingAnnoncesQuery()->getResult();
    }

    public function findUpcomingAnnoncesQuery(): Query
    {
        return $this->publicVisibilityQueryBuilder()
            ->orderBy('a.dateDebut', SortDirection::Ascending)
            ->getQuery();
    }

    public function findPublicById(int $id): ?Annonce
    {
        return $this->publicVisibilityQueryBuilder()
            ->andWhere('a.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    private function publicVisibilityQueryBuilder(): QueryBuilder
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));

        return $this->createQueryBuilder('a')
            ->where('a.valid = :valid')
            ->andWhere('a.softDelete = :softDelete')
            ->andWhere('a.dateFin >= :today')
            ->setParameter('valid', true)
            ->setParameter('softDelete', false)
            ->setParameter('today', $today);
    }


    public function findAllDesc(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.softDelete = 0')
            ->orderBy('a.id', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    

public function findAllDescQuery(): Query
{
    return $this->createQueryBuilder('a')
        ->andWhere('a.softDelete = :softDelete')
        ->setParameter('softDelete', false)
        ->orderBy('a.updateAt', SortDirection::Descending)
        ->addOrderBy('a.id', SortDirection::Descending)
        ->getQuery();
}

    public function findOldAnnonces(\DateTimeImmutable $dateLimit): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.dateFin < :dateLimit')
            ->setParameter('dateLimit', $dateLimit)
            ->getQuery()
            ->getResult();
    }

}
