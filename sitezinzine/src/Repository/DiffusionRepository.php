<?php

namespace App\Repository;

use SortDirection;

use App\Entity\Diffusion;
use App\Entity\Emission;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Diffusion>
 */
class DiffusionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Diffusion::class);
    }


    public function earliestPublishedCivilTime(): ?string
    {
        return $this->createQueryBuilder('d')
            ->select('MIN(d.horaireDiffusion)')
            ->join('d.emission', 'e')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findLatest(int $limit = 10): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('d.id', SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findByWeek(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('e')
            ->join('d.emission', 'e')
            ->andWhere('d.horaireDiffusion >= :start')
            ->andWhere('d.horaireDiffusion < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('d.horaireDiffusion', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function hasDiffusionsBetween(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end
    ): bool {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.horaireDiffusion >= :start')
            ->andWhere('d.horaireDiffusion < :end')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * Retourne toutes les diffusions présentes exactement à cet horaire.
     *
     * On retourne un tableau plutôt qu’une seule Diffusion afin que la preview
     * puisse signaler proprement une éventuelle anomalie contenant plusieurs lignes.
     *
     * @return Diffusion[]
     */
    public function findAllAtHoraire(\DateTimeInterface $horaire): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('e')
            ->join('d.emission', 'e')
            ->andWhere('d.horaireDiffusion = :horaire')
            ->setParameter('horaire', $horaire)
            ->orderBy('d.id', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne, pour chaque émission demandée, le dernier nombreDiffusion
     * enregistré avant le début de la semaine publiée.
     *
     * @param int[] $emissionIds
     *
     * @return array<int, int> Tableau sous la forme [emissionId => maxNombreDiffusion]
     */
    public function findMaxNumbersBeforeForEmissionIds(
        array $emissionIds,
        \DateTimeInterface $before
    ): array {
        $emissionIds = array_values(array_unique(array_filter(
            array_map('intval', $emissionIds),
            static fn(int $id): bool => $id > 0
        )));

        if ([] === $emissionIds) {
            return [];
        }

        $rows = $this->createQueryBuilder('d')
            ->select('IDENTITY(d.emission) AS emissionId')
            ->addSelect('MAX(d.nombreDiffusion) AS maxNombreDiffusion')
            ->andWhere('d.emission IN (:emissionIds)')
            ->andWhere('d.horaireDiffusion < :before')
            ->setParameter('emissionIds', $emissionIds)
            ->setParameter('before', $before)
            ->groupBy('d.emission')
            ->getQuery()
            ->getArrayResult();

        $result = [];

        foreach ($rows as $row) {
            $emissionId = (int) ($row['emissionId'] ?? 0);

            if ($emissionId <= 0) {
                continue;
            }

            $result[$emissionId] = (int) ($row['maxNombreDiffusion'] ?? 0);
        }

        return $result;
    }

    /**
     * Retourne, pour chaque émission demandée, le nombre de diffusions publiées
     * dont l'horaire est strictement antérieur à la borne fournie.
     *
     * Cette méthode est destinée aux règles métier qui doivent raisonner sur
     * les passages réellement publiés jusqu'à une date donnée.
     *
     * Les diffusions non publiées sont volontairement exclues.
     * Les émissions sans diffusion publiée ne sont pas présentes dans le résultat.
     *
     * @param int[] $emissionIds
     *
     * @return array<int, int> Tableau sous la forme [emissionId => nombreDeDiffusions]
     */
    public function countPublishedBeforeForEmissionIds(
        array $emissionIds,
        \DateTimeInterface $before
    ): array {
        $emissionIds = array_values(array_unique(array_filter(
            array_map('intval', $emissionIds),
            static fn(int $id): bool => $id > 0
        )));

        if ([] === $emissionIds) {
            return [];
        }

        $rows = $this->createQueryBuilder('d')
            ->select('IDENTITY(d.emission) AS emissionId')
            ->addSelect('COUNT(d.id) AS diffusionCount')
            ->andWhere('d.emission IN (:emissionIds)')
            ->andWhere('d.horaireDiffusion < :before')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('emissionIds', $emissionIds)
            ->setParameter('before', $before)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->groupBy('d.emission')
            ->getQuery()
            ->getArrayResult();

        $result = [];

        foreach ($rows as $row) {
            $emissionId = (int) ($row['emissionId'] ?? 0);

            if ($emissionId <= 0) {
                continue;
            }

            $result[$emissionId] = (int) ($row['diffusionCount'] ?? 0);
        }

        return $result;
    }

    /**
     * @return Diffusion[]
     */
    public function findPublishedByWeek(
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): array {
        return $this->createQueryBuilder('d')
            ->addSelect('e', 'c', 't')
            ->join('d.emission', 'e')
            ->leftJoin('e.categorie', 'c')
            ->leftJoin('e.theme', 't')
            ->andWhere('d.horaireDiffusion >= :start')
            ->andWhere('d.horaireDiffusion < :end')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->orderBy('d.horaireDiffusion', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Diffusion[]
     */
    public function findLatestByEmission(
        \App\Entity\Emission $emission,
        int $limit = 6
    ): array {
        return $this->createQueryBuilder('d')
            ->andWhere('d.emission = :emission')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('emission', $emission)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->orderBy('d.horaireDiffusion', SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne toutes les diffusions publiées d'une émission.
     *
     * @return Diffusion[]
     */
    public function findAllByEmission(Emission $emission): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.emission = :emission')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('emission', $emission)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->orderBy('d.horaireDiffusion', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne toutes les Diffusion d'un groupe, quel que soit leur statut.
     *
     * Les Diffusion non publiées sont volontairement incluses :
     * elles font partie du cycle publication → dévalidation → republication.
     *
     * @return Diffusion[]
     */
    public function findForPoolByGroupKeys(array $groupKeys): array
    {
        if ($groupKeys === []) {
            return [];
        }
        return $this->createQueryBuilder('d')
            ->andWhere('d.assignmentGroupKey IN (:keys)')->setParameter('keys', $groupKeys)
            ->orderBy('d.horaireDiffusion', SortDirection::Ascending)
            ->addOrderBy('d.id', SortDirection::Ascending)
            ->getQuery()->getResult();
    }

    /**
     * La collation SQL peut inclure des clés voisines. Le programme vérifie ensuite
     * la clé exacte et l'identifiant de l'émission pour chaque candidat.
     *
     * @return Diffusion[]
     */
    public function findRebroadcastCandidatesByGroupKeys(array $groupKeys): array
    {
        $keys = array_unique(array_filter($groupKeys, static fn ($key) => is_string($key) && trim($key) !== ''));
        if (!$keys) {
            return [];
        }

        return $this->createQueryBuilder('d')
            ->andWhere('d.assignmentGroupKey IN (:keys)')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->setParameter('keys', array_values($keys))
            ->getQuery()->getResult();
    }

    /** @return Diffusion[] */
    public function findByAssignmentGroupKey(
        string $assignmentGroupKey
    ): array {
        return $this->createQueryBuilder('d')
            ->addSelect('e')
            ->join('d.emission', 'e')
            ->andWhere('d.assignmentGroupKey = :assignmentGroupKey')
            ->setParameter('assignmentGroupKey', $assignmentGroupKey)
            ->orderBy('d.horaireDiffusion', SortDirection::Ascending)
            ->addOrderBy('d.id', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne toutes les diffusions publiées d'un groupe.
     *
     * @return Diffusion[]
     */
    public function findPublishedByAssignmentGroupKey(
        string $assignmentGroupKey
    ): array {
        return $this->createQueryBuilder('d')
            ->andWhere('d.assignmentGroupKey = :assignmentGroupKey')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('assignmentGroupKey', $assignmentGroupKey)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->orderBy('d.horaireDiffusion', SortDirection::Descending)
            ->addOrderBy('d.id', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne, pour chaque groupe demandé, le nombre de diffusions publiées
     * dont l'horaire est strictement antérieur à la borne fournie.
     *
     * @param string[] $assignmentGroupKeys
     *
     * @return array<string, int>
     */
    public function countPublishedBeforeForAssignmentGroupKeys(
        array $assignmentGroupKeys,
        \DateTimeInterface $before
    ): array {
        $assignmentGroupKeys = array_values(array_unique(array_filter(
            array_map('trim', $assignmentGroupKeys),
            static fn(string $key): bool => '' !== $key
        )));

        if ([] === $assignmentGroupKeys) {
            return [];
        }

        $rows = $this->createQueryBuilder('d')
            ->select('d.assignmentGroupKey AS assignmentGroupKey')
            ->addSelect('COUNT(d.id) AS diffusionCount')
            ->andWhere('d.assignmentGroupKey IN (:assignmentGroupKeys)')
            ->andWhere('d.horaireDiffusion < :before')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('assignmentGroupKeys', $assignmentGroupKeys)
            ->setParameter('before', $before)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->groupBy('d.assignmentGroupKey')
            ->getQuery()
            ->getArrayResult();

        $result = [];

        foreach ($rows as $row) {
            $assignmentGroupKey = (string) ($row['assignmentGroupKey'] ?? '');

            if ('' === $assignmentGroupKey) {
                continue;
            }

            $result[$assignmentGroupKey] =
                (int) ($row['diffusionCount'] ?? 0);
        }

        return $result;
    }

    /**
     * @param string[] $assignmentGroupKeys
     *
     * @return array<int, array<string, int>>
     *         [emissionId][assignmentGroupKey] => nombre
     */
    public function countPublishedBeforeByEmissionAndGroup(
        array $assignmentGroupKeys,
        \DateTimeInterface $before
    ): array {
        $assignmentGroupKeys = array_values(array_unique(array_filter(
            array_map('trim', $assignmentGroupKeys),
            static fn(string $key): bool => '' !== $key
        )));

        if ([] === $assignmentGroupKeys) {
            return [];
        }

        $rows = $this->createQueryBuilder('d')
            ->select('IDENTITY(d.emission) AS emissionId')
            ->addSelect('d.assignmentGroupKey AS assignmentGroupKey')
            ->addSelect('COUNT(d.id) AS diffusionCount')
            ->andWhere('d.assignmentGroupKey IN (:assignmentGroupKeys)')
            ->andWhere('d.horaireDiffusion < :before')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('assignmentGroupKeys', $assignmentGroupKeys)
            ->setParameter('before', $before)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->groupBy('d.emission')
            ->addGroupBy('d.assignmentGroupKey')
            ->getQuery()
            ->getArrayResult();

        $result = [];

        foreach ($rows as $row) {
            $emissionId = (int) $row['emissionId'];
            $groupKey = (string) $row['assignmentGroupKey'];

            $result[$emissionId][$groupKey] =
                (int) $row['diffusionCount'];
        }

        return $result;
    }

    public function countPublishedByEmission(Emission $emission): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.emission = :emission')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('emission', $emission)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->getQuery()
            ->getSingleScalarResult();
    }


    /**
     * @param int[] $emissionIds
     * @return array<int, array{total: int, items: Diffusion[]}>
     */
    public function findPublishedHistoryForEmissionIds(
        array $emissionIds,
        int $limit = 6
    ): array {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $emissionIds),
            static fn(int $id): bool => $id > 0
        )));

        if ([] === $ids) {
            return [];
        }

        if ($limit < 1) {
            throw new \InvalidArgumentException(
                'La limite doit être supérieure à zéro.'
            );
        }

        $history = [];

        foreach ($ids as $id) {
            $history[$id] = [
                'total' => 0,
                'items' => [],
            ];
        }

        // 1. Compter les diffusions publiées par émission.
        $counts = $this->createQueryBuilder('d')
            ->select('IDENTITY(d.emission) AS emissionId')
            ->addSelect('COUNT(d.id) AS total')
            ->andWhere('d.emission IN (:ids)')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('ids', $ids)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->groupBy('d.emission')
            ->getQuery()
            ->getArrayResult();

        foreach ($counts as $row) {
            $history[(int) $row['emissionId']]['total'] = (int) $row['total'];
        }

        // 2. Récupérer les diffusions publiées de toutes les émissions.
        $diffusions = $this->createQueryBuilder('d')
            ->andWhere('d.emission IN (:ids)')
            ->andWhere('d.publicationStatus = :status')
            ->setParameter('ids', $ids)
            ->setParameter('status', Diffusion::STATUS_PUBLISHED)
            ->orderBy('d.horaireDiffusion', SortDirection::Descending)
            ->addOrderBy('d.id', SortDirection::Descending)
            ->getQuery()
            ->getResult();

        // La limite s'applique individuellement à chaque émission.
        foreach ($diffusions as $diffusion) {
            $emissionId = $diffusion->getEmission()?->getId();

            if (null === $emissionId) {
                continue;
            }

            if (count($history[$emissionId]['items']) >= $limit) {
                continue;
            }

            $history[$emissionId]['items'][] = $diffusion;
        }

        return $history;
    }
}
