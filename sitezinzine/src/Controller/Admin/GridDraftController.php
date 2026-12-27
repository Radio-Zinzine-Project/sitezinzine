<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\DiffusionDraft;
use App\Entity\Emission;
use App\Entity\PendingRebroadcast;
use App\Entity\Diffusion;
use App\Repository\PendingRebroadcastRepository;
use App\Repository\CategoriesRepository;
use App\Repository\DiffusionDraftRepository;
use App\Repository\EmissionRepository;
use App\Repository\GridSlotArbitrationRepository;
use App\Service\GridWeekProtection;
use App\Service\GridWeekSynchronization;
use App\Service\LiveEmissionCreator;
use App\Service\GridPlacementConflictService;
use App\Service\PendingRebroadcastService;
use App\Service\GridGroupConsultation;
use App\Service\NonRegularGroupMutation;
use App\Service\GridUnpublicationService;
use App\Service\GridPublicationService;
use App\Service\RadioWeek;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/grid-drafts', name: 'admin.grid_draft.')]
#[IsGranted('ROLE_ADMIN')]
class GridDraftController extends AbstractController
{
    private function manualCreationDate(string $raw): \DateTimeImmutable
    {
        $date = new \DateTimeImmutable($raw);
        if (!date_parse($raw)['is_localtime']) {
            return $date;
        }

        // Un instant zoné est ramené à l'heure civile de Paris avant stockage DATETIME.
        return new \DateTimeImmutable($date->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d H:i:s'));
    }

    private function manualCreationRefusal(\DateTimeImmutable $startsAt, GridWeekProtection $protection): ?JsonResponse
    {
        $civil = new \DateTimeImmutable($startsAt->format('Y-m-d H:i:s'), new \DateTimeZone('Europe/Paris'));
        if (!$protection->isProtected($civil)) {
            return null;
        }

        return $this->json([
            'success' => false,
            'error' => 'Cette semaine est protégée et ne peut pas être modifiée.',
        ], 409);
    }


    #[Route('/manual', name: 'manual_create', methods: ['POST'])]
    public function createManual(
        Request $request,
        EmissionRepository $emissionRepository,
        EntityManagerInterface $em,
        GridPlacementConflictService $placementConflictService,
        GridWeekProtection $protection,
        PendingRebroadcastService $pendingRebroadcastService
    ): JsonResponse {
        $emissionId = $request->request->get('emissionId');
        $startsAtRaw = $request->request->get('startsAt');
        $draftType = $request->request->get(
            'draftType',
            DiffusionDraft::TYPE_MANUAL_SPECIAL
        );
        $durationRaw = $request->request->get('durationMinutes');

        if (!$emissionId || !$startsAtRaw) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        /** @var Emission|null $emission */
        $emission = $emissionRepository->find($emissionId);

        if (!$emission instanceof Emission) {
            return $this->json([
                'success' => false,
                'error' => 'Émission introuvable',
            ], 404);
        }

        try {
            $startsAt = $this->manualCreationDate($startsAtRaw);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        if (!\in_array($draftType, [
            DiffusionDraft::TYPE_MANUAL_SPECIAL,
            DiffusionDraft::TYPE_MANUAL_REBROADCAST,
            DiffusionDraft::TYPE_MANUAL_LIVE,
        ], true)) {
            return $this->json([
                'success' => false,
                'error' => 'Type de draft manuel invalide',
            ], 400);
        }

        $duration = null !== $durationRaw && '' !== $durationRaw
            ? (int) $durationRaw
            : (int) ($emission->getDuree() ?? 0);

        if ($duration < 1) {
            return $this->json([
                'success' => false,
                'error' => 'Durée invalide',
            ], 400);
        }

        $minute = (int) $startsAt->format('i');

        if ($minute % 15 !== 0) {
            return $this->json([
                'success' => false,
                'error' => 'L’heure doit être alignée sur un quart d’heure.',
            ], 400);
        }

        if ($refusal = $this->manualCreationRefusal($startsAt, $protection)) {
            return $refusal;
        }

        /*
        * Vérification des chevauchements
        * avec les programmations régulières.
        */
        $endsAt = $startsAt->modify(
            sprintf('+%d minutes', $duration)
        );

        if ($placementConflictService->hasBlockingRegularOverlap(
            $startsAt,
            $endsAt
        )) {
            return $this->json([
                'success' => false,
                'conflict' => true,
                'error' => 'Ce créneau chevauche déjà une programmation régulière.',
            ], 409);
        }

        /*
        * Vérification des chevauchements
        * avec les drafts existants.
        */
        $overlaps = $placementConflictService->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt
        );

        if (\count($overlaps) > 0) {
            return $this->json([
                'success' => false,
                'conflict' => true,
                'error' => 'Ce créneau chevauche déjà une programmation existante.',
                'conflicts' => array_map(
                    static function (DiffusionDraft $draft): array {
                        return [
                            'id' => $draft->getId(),
                            'startsAt' => $draft->getHoraireDiffusion()
                                ?->format('Y-m-d H:i:s'),
                            'endsAt' => $draft->getEndsAt()
                                ?->format('Y-m-d H:i:s'),
                            'emissionTitle' => $draft->getEmission()
                                ?->getTitre() ?? 'Émission inconnue',
                            'draftType' => $draft->getDraftType(),
                            'nombreDiffusion' => $draft->getNombreDiffusion(),
                        ];
                    },
                    $overlaps
                ),
            ], 409);
        }

        /*
        * Déterminer avant création si l'émission est encore
        * éligible au parcours des nouvelles émissions.
        *
        * On réutilise la sélection métier existante :
        * - émission récente ;
        * - non régulière ;
        * - sans diffusion ;
        * - sans draft actif.
        *
        * Les autres placements manuels restent inchangés.
        */
        $shouldCreatePending = false;

        if (DiffusionDraft::TYPE_MANUAL_SPECIAL === $draftType) {
            $now = new \DateTimeImmutable();

            foreach (
                $emissionRepository->findRecentNonRegularEmissionsForPool($now)
                as $candidate
            ) {
                if ($candidate->getId() === $emission->getId()) {
                    $shouldCreatePending = true;
                    break;
                }
            }
        }

        /*
        * Création du draft manuel.
        */
        $draft = new DiffusionDraft();

        $draft
            ->setEmission($emission)
            ->setDraftType($draftType)
            ->setNombreDiffusion(1)
            ->setSchedule($startsAt, $duration);

        /*
     * Transaction : le draft, son groupe et le Pending
     * doivent être enregistrés ensemble.
     */
        $connection = $em->getConnection();
        $connection->beginTransaction();

        try {
            $em->persist($draft);
            $em->flush();

            /*
         * Les émissions ponctuelles et les directs
         * reçoivent leur propre groupe d'affectation.
         */
            if (\in_array($draft->getDraftType(), [
                DiffusionDraft::TYPE_MANUAL_SPECIAL,
                DiffusionDraft::TYPE_MANUAL_LIVE,
            ], true)) {
                $groupKey = 'manual_' . $draft->getId();

                $draft->setAssignmentGroupKey($groupKey);

                /*
                * Chaque nouveau groupe de diffusion ponctuelle
                * doit disposer de sa rediffusion en attente.
                *
                * Les directs conservent leur comportement actuel.
                */
                if (
                    $shouldCreatePending
                    || DiffusionDraft::TYPE_MANUAL_SPECIAL === $draft->getDraftType()
                ) {
                    $pendingRebroadcastService->createForGroup(
                        $emission,
                        $groupKey
                    );
                }
            }

            $em->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $this->json([
            'success' => true,
            'draftId' => $draft->getId(),
            'emissionId' => $emission->getId(),
            'emissionTitle' => $emission->getTitre(),
            'startsAt' => $draft->getHoraireDiffusion()
                ?->format('Y-m-d H:i:s'),
            'endsAt' => $draft->getEndsAt()
                ?->format('Y-m-d H:i:s'),
            'durationMinutes' => $draft->getDurationMinutes(),
            'draftType' => $draft->getDraftType(),
        ]);
    }

    #[Route('/manual-live', name: 'manual_live_create', methods: ['POST'])]
    public function createManualLive(
        Request $request,
        CategoriesRepository $categoriesRepository,
        LiveEmissionCreator $liveEmissionCreator,
        EntityManagerInterface $em,
        GridWeekProtection $protection,
        GridPlacementConflictService $placementConflictService
    ): JsonResponse {
        $categoryId = $request->request->get('categoryId');
        $startsAtRaw = $request->request->get('startsAt');

        if (!$categoryId || !$startsAtRaw) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        $category = $categoriesRepository->find($categoryId);

        if (!$category || !$category->isActive() || $category->isSoftDelete()) {
            return $this->json([
                'success' => false,
                'error' => 'Catégorie invalide',
            ], 404);
        }

        try {
            $startsAt = $this->manualCreationDate($startsAtRaw);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        $minute = (int) $startsAt->format('i');
        if ($minute % 15 !== 0) {
            return $this->json([
                'success' => false,
                'error' => 'L’heure doit être alignée sur un quart d’heure.',
            ], 400);
        }

        if ($refusal = $this->manualCreationRefusal($startsAt, $protection)) {
            return $refusal;
        }

        $duration = $liveEmissionCreator->resolveManualLiveDuration($category);
        $endsAt = $startsAt->modify(sprintf('+%d minutes', $duration));
        if ($placementConflictService->hasBlockingRegularOverlap(
            $startsAt,
            $endsAt
        )) {
            return $this->json([
                'success' => false,
                'conflict' => true,
                'error' => 'Ce créneau chevauche déjà une programmation régulière.',
            ], 409);
        }
        $overlaps = $placementConflictService->findBlockingDraftOverlaps(
            $startsAt,
            $endsAt
        );

        if (\count($overlaps) > 0) {
            return $this->json([
                'success' => false,
                'conflict' => true,
                'error' => 'Ce créneau chevauche déjà une programmation existante.',
                'conflicts' => array_map(
                    static function (DiffusionDraft $draft): array {
                        return [
                            'id' => $draft->getId(),
                            'startsAt' => $draft->getHoraireDiffusion()?->format('Y-m-d H:i:s'),
                            'endsAt' => $draft->getEndsAt()?->format('Y-m-d H:i:s'),
                            'emissionTitle' => $draft->getEmission()?->getTitre() ?? 'Émission inconnue',
                            'draftType' => $draft->getDraftType(),
                            'nombreDiffusion' => $draft->getNombreDiffusion(),
                        ];
                    },
                    $overlaps
                ),
            ], 409);
        }

        try {
            $emission = $liveEmissionCreator->createManualForCategory($category, $startsAt);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }

        $draft = new DiffusionDraft();
        $draft
            ->setEmission($emission)
            ->setDraftType(DiffusionDraft::TYPE_MANUAL_LIVE)
            ->setNombreDiffusion(1)
            ->setSchedule($startsAt, $duration);

        $em->persist($draft);
        $em->flush();

        $draft->setAssignmentGroupKey(
            'manual_' . $draft->getId()
        );

        $em->flush();

        return $this->json([
            'success' => true,
            'draftId' => $draft->getId(),
            'emissionId' => $emission->getId(),
            'emissionTitle' => $emission->getTitre(),
            'startsAt' => $draft->getHoraireDiffusion()?->format('Y-m-d H:i:s'),
            'endsAt' => $draft->getEndsAt()?->format('Y-m-d H:i:s'),
            'durationMinutes' => $draft->getDurationMinutes(),
            'draftType' => $draft->getDraftType(),
        ]);
    }

    #[Route('/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        Request $request,
        DiffusionDraftRepository $draftRepository,
        PendingRebroadcastRepository $pendingRepository,
        PendingRebroadcastService $pendingRebroadcastService,
        EntityManagerInterface $em,
        NonRegularGroupMutation $groupMutation,
        GridUnpublicationService $unpublicationService,
        GridPublicationService $publicationService,
        GridWeekProtection $protection
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!\is_array($data)) {
            return $this->json([
                'success' => false,
                'error' => 'Payload JSON invalide',
            ], 400);
        }

        $draftId = $data['draftId'] ?? null;
        $deleteMode = $data['deleteMode'] ?? 'single';

        if (null === $draftId || '' === $draftId) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètre draftId manquant',
            ], 400);
        }

        if (!\in_array($deleteMode, [
            'single',
            'rebroadcasts',
            'group',
        ], true)) {
            return $this->json([
                'success' => false,
                'error' => 'Mode de suppression invalide',
            ], 400);
        }

        // Routing only, outside the new transaction; no group state is reused from this read.
        $owner = $em->getConnection()->fetchAssociative(
            'SELECT emission_id, assignment_group_key FROM diffusion_draft WHERE id = ?', [(int) $draftId]
        );
        if ($owner === false) {
            return $this->json(['success' => false, 'error' => 'Draft introuvable'], 404);
        }
        $operation = function (bool $locked = false) use (
            $draftId, $deleteMode, $draftRepository, $pendingRepository, $pendingRebroadcastService, $em, $owner,
            $unpublicationService, $publicationService, $protection
        ): JsonResponse {
            if ($locked) {
                // A binding/routing lookup before the transaction is not authoritative.
                $current = $em->getConnection()->fetchAssociative(
                    'SELECT emission_id, assignment_group_key FROM diffusion_draft WHERE id = ? FOR UPDATE', [(int) $draftId]
                );
                if ($current === false) {
                    return $this->json(['success' => false, 'error' => 'Draft introuvable'], 404);
                }
                if ((int) $current['emission_id'] !== (int) $owner['emission_id']
                    || $current['assignment_group_key'] !== $owner['assignment_group_key']) {
                    return $this->json(['success' => false, 'error' => 'Cette affectation a été modifiée. Rechargez la grille.'], 409);
                }
            }
            $draft = $draftRepository->find((int) $draftId);
            if ($locked && $draft instanceof DiffusionDraft) {
                $em->refresh($draft);
            }

            if (!$draft instanceof DiffusionDraft) {
                return $this->json([
                    'success' => false,
                    'error' => 'Draft introuvable',
                ], 404);
            }

            if (!\in_array($draft->getDraftType(), [
                DiffusionDraft::TYPE_MANUAL_SPECIAL,
                DiffusionDraft::TYPE_MANUAL_REBROADCAST,
                DiffusionDraft::TYPE_MANUAL_LIVE,
            ], true)) {
                return $this->json([
                    'success' => false,
                    'error' => 'Ce draft ne peut pas être supprimé via cette action',
                ], 403);
            }

            if ($refusal = $this->manualCreationRefusal($draft->getHoraireDiffusion(), $protection)) {
                return $refusal;
            }

            $draftsToDelete = [$draft];
            $groupKey = $draft->getAssignmentGroupKey();

            $groupDrafts = [];
            $groupHasRegularDrafts = false;

            if ($groupKey) {
                $groupDrafts = $draftRepository->findBy([
                    'assignmentGroupKey' => $groupKey,
                ]);

                $groupHasRegularDrafts = \count(array_filter(
                    $groupDrafts,
                    static fn(DiffusionDraft $item): bool =>
                    DiffusionDraft::TYPE_REGULAR === $item->getDraftType()
                )) > 0;
            }

            /*
            * Nouvelle règle métier :
            *
            * Supprimer la première diffusion d'un groupe manuel
            * supprime aussi toutes ses rediffusions.
            */
            $isManualFirstDiffusion = (
                null !== $groupKey
                && !$groupHasRegularDrafts
                && \in_array($draft->getDraftType(), [
                    DiffusionDraft::TYPE_MANUAL_SPECIAL,
                    DiffusionDraft::TYPE_MANUAL_LIVE,
                ], true)
                && 1 === (int) $draft->getNombreDiffusion()
            );

            if ($isManualFirstDiffusion && 'single' === $deleteMode) {
                $draftsToDelete = $groupDrafts;
            } elseif ($groupKey && 'single' !== $deleteMode) {
                if ('rebroadcasts' === $deleteMode) {
                    $draftsToDelete = array_values(array_filter(
                        $groupDrafts,
                        static fn(DiffusionDraft $item): bool =>
                        DiffusionDraft::TYPE_MANUAL_REBROADCAST
                            === $item->getDraftType()
                    ));
                }

                if ('group' === $deleteMode) {
                    if ($groupHasRegularDrafts) {
                        /*
                     * Préserver les drafts réguliers.
                     */
                        $draftsToDelete = array_values(array_filter(
                            $groupDrafts,
                            static fn(DiffusionDraft $item): bool =>
                            DiffusionDraft::TYPE_MANUAL_REBROADCAST
                                === $item->getDraftType()
                        ));
                    } else {
                        $draftsToDelete = $groupDrafts;
                    }
                }
            }

            if ([] === $draftsToDelete) {
                return $this->json([
                    'success' => false,
                    'error' => 'Aucun draft à supprimer.',
                ], 400);
            }

            /*
         * Déterminer si le groupe disparaît entièrement.
         *
         * On utilise les identifiants afin de comparer
         * les drafts indépendamment de leur identité Doctrine.
         */
            $deletedIds = [];

            foreach ($draftsToDelete as $item) {
                if ($item instanceof DiffusionDraft && null !== $item->getId()) {
                    $deletedIds[] = $item->getId();
                }
            }

            $remainingGroupDrafts = array_values(array_filter(
                $groupDrafts,
                static fn(DiffusionDraft $item): bool =>
                !\in_array($item->getId(), $deletedIds, true)
            ));

            $manualGroupCompletelyDeleted = (
                null !== $groupKey
                && !$groupHasRegularDrafts
                && [] === $remainingGroupDrafts
            );

            $publishedWeeks = [];
            if ($locked && !$groupHasRegularDrafts) {
                $affectedWeeks = [];
                // Include surviving group members: renumbering can update their linked diffusions.
                foreach (array_merge($draftsToDelete, $groupDrafts) as $member) {
                    foreach ([$member->getHoraireDiffusion(), $member->getPublishedDiffusion()?->getHoraireDiffusion()] as $startsAt) {
                        if ($startsAt instanceof \DateTimeInterface) {
                            $week = RadioWeek::start(\DateTimeImmutable::createFromInterface($startsAt));
                            $affectedWeeks[$week->format('Y-m-d')] = $week;
                        }
                    }
                }
                ksort($affectedWeeks);
                foreach ($affectedWeeks as $week) {
                    $preview = $unpublicationService->previewWeek($week);
                    if (0 === $preview['publishedDiffusionCount']) {
                        continue;
                    }
                    if (!$preview['canUnpublish']) {
                        throw new \DomainException(sprintf(
                            'Impossible de supprimer la programmation : la semaine du %s ne peut pas être dévalidée automatiquement.',
                            $week->format('d/m/Y')
                        ));
                    }
                    $publishedWeeks[] = $week;
                }
                foreach ($publishedWeeks as $week) {
                    $unpublicationService->applyWeekUnpublication($week);
                }
            }

            /*
         * Conserver le parcours de restauration des groupes réguliers.
         * Les non régulières sont synchronisées après suppression et flush.
         */
            if (
                'single' === $deleteMode
                && DiffusionDraft::TYPE_MANUAL_REBROADCAST === $draft->getDraftType()
                && null !== $groupKey
                && ($groupHasRegularDrafts || str_starts_with($groupKey, 'rule_'))
            ) {
                $emission = $draft->getEmission();

                if ($emission instanceof Emission) {
                    $pendingRebroadcastService->restoreToPoolIfEligible(
                        $emission,
                        $groupKey,
                        $draftsToDelete
                    );
                }
            }

            /*
         * Supprimer les Pending associés uniquement si
         * le groupe manuel disparaît entièrement.
         *
         * Les groupes réguliers ne sont pas concernés.
         */
            if ($manualGroupCompletelyDeleted) {
                foreach (
                    $pendingRepository->findByAssignmentGroupKey($groupKey)
                    as $pending
                ) {
                    if ($pending instanceof PendingRebroadcast) {
                        $em->remove($pending);
                    }
                }
            }

            foreach ($draftsToDelete as $item) {
                if ($item instanceof DiffusionDraft) {
                    $em->remove($item);
                }
            }

            /*
         * Renuméroter les drafts restants.
         */
            if ($groupKey) {
                if ($groupHasRegularDrafts) {
                    $this->renumberRegularGroupManualRebroadcasts(
                        $groupKey,
                        $draftRepository,
                        $draftsToDelete
                    );
                } elseif (
                    !$manualGroupCompletelyDeleted
                    && 'group' !== $deleteMode
                ) {
                    $remainingDrafts = $draftRepository->findBy(
                        ['assignmentGroupKey' => $groupKey],
                        ['horaireDiffusion' => 'ASC']
                    );

                    $rank = 1;

                    foreach ($remainingDrafts as $remainingDraft) {
                        if (\in_array($remainingDraft, $draftsToDelete, true)) {
                            continue;
                        }

                        $remainingDraft->setNombreDiffusion($rank);

                        // Synchroniser la diffusion déjà publiée, si elle existe.
                        $publishedDiffusion = $remainingDraft->getPublishedDiffusion();

                        if ($publishedDiffusion instanceof Diffusion) {
                            $publishedDiffusion->setNombreDiffusion($rank);
                        }

                        ++$rank;
                    }
                }
            }

            $em->flush();

            if (
                ('rebroadcasts' === $deleteMode || (
                    'single' === $deleteMode
                    && DiffusionDraft::TYPE_MANUAL_REBROADCAST === $draft->getDraftType()
                ))
                && !$manualGroupCompletelyDeleted
                && !$groupHasRegularDrafts
                && null !== $groupKey
                && !str_starts_with($groupKey, 'rule_')
                && $draft->getEmission() instanceof Emission
            ) {
                // Count the surviving passages after deletion, within the existing transaction.
                $pendingRebroadcastService->proposeNextForNonRegularGroup($draft->getEmission(), $groupKey);
                $em->flush();
            }

            foreach ($publishedWeeks as $week) {
                $preview = $publicationService->previewWeekPublication($week);
                if ($preview['hasBlockingConflicts']) {
                    throw new \DomainException(sprintf(
                        'Impossible de republier la semaine du %s : des conflits bloquants subsistent.',
                        $week->format('d/m/Y')
                    ));
                }
                if ($preview['canPublish']) {
                    $publicationService->applyWeekPublication($week);
                }
            }

            return $this->json([
                'success' => true,
                'draftId' => (int) $draftId,
                'deleteMode' => $deleteMode,
                'deletedCount' => \count($draftsToDelete),
            ]);
        };
        if (!str_starts_with($owner['assignment_group_key'] ?? '', 'rule_')) {
            try {
                return $groupMutation->run((int) $owner['emission_id'], $owner['assignment_group_key'], fn() => $operation(true));
            } catch (\DomainException $exception) {
                return $this->json(['success' => false, 'error' => $exception->getMessage()], 409);
            }
        }
        // Keep the existing regular-group path and its policies unchanged.
        return $operation();
    }

    #[Route('/move', name: 'move', methods: ['POST'])]
    public function move(
        Request $request,
        DiffusionDraftRepository $draftRepository,
        EntityManagerInterface $em,
        GridPlacementConflictService $placementConflictService,
        GridWeekProtection $protection
    ): JsonResponse {
        $draftId = $request->request->getInt('draftId');
        $startsAt = $request->request->get('startsAt');

        if ($draftId <= 0 || !$startsAt) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        $draft = $draftRepository->find($draftId);

        if (!$draft instanceof DiffusionDraft) {
            return $this->json([
                'success' => false,
                'error' => 'Draft introuvable.',
            ], 404);
        }

        if (!$draft->isManual()) {
            return $this->json([
                'success' => false,
                'error' => 'Seules les programmations ponctuelles peuvent être déplacées ici.',
            ], 400);
        }

        try {
            $newStartsAt = new \DateTimeImmutable($startsAt);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide.',
            ], 400);
        }

        if ($refusal = $this->manualCreationRefusal($draft->getHoraireDiffusion(), $protection)) {
            return $refusal;
        }

        $groupKey = $draft->getAssignmentGroupKey();
        $isRegularOriginGroup = false;

        /*
     * Une rediffusion ponctuelle appartenant à un groupe régulier
     * doit toujours rester après toutes les diffusions régulières
     * de ce groupe.
     */
        if (
            DiffusionDraft::TYPE_MANUAL_REBROADCAST === $draft->getDraftType()
            && $groupKey
        ) {
            $groupDrafts = $draftRepository->findByAssignmentGroupKey(
                $groupKey
            );

            $lastRegularEndsAt = null;

            foreach ($groupDrafts as $groupDraft) {
                if (
                    !$groupDraft instanceof DiffusionDraft
                    || DiffusionDraft::TYPE_REGULAR !== $groupDraft->getDraftType()
                ) {
                    continue;
                }

                $isRegularOriginGroup = true;

                $regularEndsAt = $groupDraft->getEndsAt();

                if (
                    $regularEndsAt instanceof \DateTimeImmutable
                    && (
                        null === $lastRegularEndsAt
                        || $regularEndsAt > $lastRegularEndsAt
                    )
                ) {
                    $lastRegularEndsAt = $regularEndsAt;
                }
            }

            if (
                $lastRegularEndsAt instanceof \DateTimeImmutable
                && $newStartsAt < $lastRegularEndsAt
            ) {
                return $this->json([
                    'success' => false,
                    'error' => 'Une rediffusion ponctuelle doit être placée après toutes les diffusions régulières du groupe.',
                ], 400);
            }
        }

        $duration = $draft->getDurationMinutes()
            ?? $draft->getEmission()?->getDuree()
            ?? 15;

        if ($duration < 1) {
            $duration = 15;
        }

        $newEndsAt = $newStartsAt->modify(
            sprintf('+%d minutes', $duration)
        );

        if ($placementConflictService->hasBlockingRegularOverlap(
            $newStartsAt,
            $newEndsAt
        )) {
            return $this->json([
                'success' => false,
                'conflict' => true,
                'error' => 'Ce déplacement chevauche déjà une programmation régulière.',
            ], 409);
        }

        $overlappingDrafts = $placementConflictService->findBlockingDraftOverlaps(
            $newStartsAt,
            $newEndsAt,
            $draft->getId()
        );

        if (\count($overlappingDrafts) > 0) {
            return $this->json([
                'success' => false,
                'error' => 'Ce déplacement chevauche déjà une autre programmation.',
            ], 409);
        }

        $draft->setSchedule($newStartsAt, $duration);

        $em->flush();

        /*
     * Deux politiques différentes :
     *
     * - groupe d'origine régulière :
     *   les rangs réguliers restent intacts et seules les
     *   rediffusions ponctuelles sont renumérotées ;
     *
     * - groupe entièrement ponctuel :
     *   on conserve la renumérotation historique du groupe.
     */
        if ($groupKey) {
            if ($isRegularOriginGroup) {
                $this->renumberRegularGroupManualRebroadcasts(
                    $groupKey,
                    $draftRepository
                );
            } else {
                $this->renumberDraftGroupChronologically(
                    $groupKey,
                    $draftRepository
                );
            }
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'draftId' => $draft->getId(),
            'startsAt' => $draft->getHoraireDiffusion()?->format('Y-m-d H:i:s'),
            'endsAt' => $draft->getEndsAt()?->format('Y-m-d H:i:s'),
        ]);
    }

    #[Route('/regular-rebroadcasts', name: 'regular_rebroadcasts_create', methods: ['POST'])]
    public function createRegularRebroadcasts(
        Request $request,
        DiffusionDraftRepository $draftRepository,
        EntityManagerInterface $em,
        GridPlacementConflictService $placementConflictService,
        GridSlotArbitrationRepository $arbitrations,
        GridWeekProtection $protection,
        GridWeekSynchronization $synchronization
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!\is_array($data)) {
            return $this->json([
                'success' => false,
                'error' => 'Payload JSON invalide.',
            ], 400);
        }

        $draftId = (int) ($data['draftId'] ?? 0);
        $rebroadcasts = $data['rebroadcasts'] ?? [];

        if (
            $draftId <= 0
            || !\is_array($rebroadcasts)
            || [] === $rebroadcasts
        ) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants.',
            ], 400);
        }

        $parentDraft = $draftRepository->find($draftId);

        if (
            !$parentDraft instanceof DiffusionDraft
            || DiffusionDraft::TYPE_REGULAR !== $parentDraft->getDraftType()
            || 1 !== $parentDraft->getNombreDiffusion()
        ) {
            return $this->json([
                'success' => false,
                'error' => 'Première diffusion régulière introuvable.',
            ], 404);
        }

        $groupKey = $parentDraft->getAssignmentGroupKey();

        if (!$groupKey) {
            return $this->json([
                'success' => false,
                'error' => 'Cette diffusion régulière ne possède pas de groupe.',
            ], 400);
        }

        $emission = $parentDraft->getEmission();

        if (!$emission instanceof Emission) {
            return $this->json([
                'success' => false,
                'error' => 'Émission introuvable.',
            ], 404);
        }

        // Seule la représentation active porte le draft de la première diffusion.
        $source = $parentDraft->getHoraireDiffusion();
        $slot = $parentDraft->getSlot();
        if ($slot) {
            $decision = $arbitrations->findOneActiveForOccurrence($slot, $source);
            if ($decision?->isRescheduleAction()) {
                $source = $decision->getRescheduledStartsAt() ?? $source;
            }
        }
        if ($refusal = $this->manualCreationRefusal($source, $protection)) {
            return $refusal;
        }

        $duration = (int) (
            $parentDraft->getDurationMinutes()
            ?? $emission->getDuree()
            ?? 15
        );

        if ($duration < 1) {
            $duration = 15;
        }

        $groupDrafts = $draftRepository->findByAssignmentGroupKey(
            $groupKey
        );

        $maxNombreDiffusion = 0;
        $lastRegularEndsAt = null;

        foreach ($groupDrafts as $groupDraft) {
            if (!$groupDraft instanceof DiffusionDraft) {
                continue;
            }

            $maxNombreDiffusion = max(
                $maxNombreDiffusion,
                (int) $groupDraft->getNombreDiffusion()
            );

            if (DiffusionDraft::TYPE_REGULAR !== $groupDraft->getDraftType()) {
                continue;
            }

            $regularEndsAt = $groupDraft->getEndsAt();

            if (
                $regularEndsAt instanceof \DateTimeImmutable
                && (
                    null === $lastRegularEndsAt
                    || $regularEndsAt > $lastRegularEndsAt
                )
            ) {
                $lastRegularEndsAt = $regularEndsAt;
            }
        }

        $createdDrafts = [];

        foreach ($rebroadcasts as $rawStartsAt) {
            if (
                !\is_string($rawStartsAt)
                || '' === trim($rawStartsAt)
            ) {
                continue;
            }

            try {
                $startsAt = new \DateTimeImmutable($rawStartsAt);
            } catch (\Exception) {
                return $this->json([
                    'success' => false,
                    'error' => 'Date de rediffusion invalide.',
                ], 400);
            }

            $minute = (int) $startsAt->format('i');

            if ($minute % 15 !== 0) {
                return $this->json([
                    'success' => false,
                    'error' => 'Les heures doivent être alignées sur un quart d’heure.',
                ], 400);
            }

            if (
                $lastRegularEndsAt instanceof \DateTimeImmutable
                && $startsAt < $lastRegularEndsAt
            ) {
                return $this->json([
                    'success' => false,
                    'error' => 'Une rediffusion ponctuelle doit être placée après toutes les diffusions régulières du groupe.',
                ], 400);
            }

            $endsAt = $startsAt->modify(
                sprintf('+%d minutes', $duration)
            );

            $regularOverlaps = $placementConflictService->findBlockingRegularOverlaps(
                $startsAt,
                $endsAt
            );

            if (\count($regularOverlaps) > 0) {
                return $this->json([
                    'success' => false,
                    'conflict' => true,
                    'error' => 'Une rediffusion chevauche déjà une programmation régulière.',
                    'debug' => $regularOverlaps,
                ], 409);
            }

            $overlappingDrafts = $placementConflictService->findBlockingDraftOverlaps(
                $startsAt,
                $endsAt
            );

            if (\count($overlappingDrafts) > 0) {
                return $this->json([
                    'success' => false,
                    'conflict' => true,
                    'error' => 'Une rediffusion chevauche déjà une programmation existante.',
                ], 409);
            }

            ++$maxNombreDiffusion;

            $draft = new DiffusionDraft();

            $draft
                ->setEmission($emission)
                ->setDraftType(
                    DiffusionDraft::TYPE_MANUAL_REBROADCAST
                )
                ->setNombreDiffusion($maxNombreDiffusion)
                ->setAssignmentGroupKey($groupKey)
                ->setSchedule($startsAt, $duration);

            $createdDrafts[] = $draft;
        }

        if ([] === $createdDrafts) {
            return $this->json([
                'success' => false,
                'error' => 'Aucune rediffusion valide à créer.',
            ], 400);
        }

        $dates = $this->rebroadcastDates($createdDrafts, $groupDrafts);
        $synchronization->synchronize($em, $dates, function () use ($em, $createdDrafts, $groupKey, $draftRepository): void {
            foreach ($createdDrafts as $draft) {
                $em->persist($draft);
            }
            $em->flush();
            $this->renumberRegularGroupManualRebroadcasts($groupKey, $draftRepository);
        });

        return $this->json([
            'success' => true,
            'createdCount' => \count($createdDrafts),
            'assignmentGroupKey' => $groupKey,
        ]);
    }

    private function renumberRegularGroupManualRebroadcasts(
        string $assignmentGroupKey,
        DiffusionDraftRepository $draftRepository,
        array $draftsToIgnore = []
    ): void {
        $groupDrafts = $draftRepository->findBy(
            ['assignmentGroupKey' => $assignmentGroupKey],
            ['horaireDiffusion' => 'ASC']
        );

        /*
     * On travaille avec les identifiants et non avec l'identité
     * des objets Doctrine.
     *
     * Les Drafts passés à EntityManager::remove() existent encore
     * en base jusqu'au flush final et peuvent donc toujours être
     * retournés par le repository.
     */
        $ignoredDraftIds = [];

        foreach ($draftsToIgnore as $draftToIgnore) {
            if (!$draftToIgnore instanceof DiffusionDraft) {
                continue;
            }

            $ignoredId = $draftToIgnore->getId();

            if (null !== $ignoredId) {
                $ignoredDraftIds[] = $ignoredId;
            }
        }

        $maxRegularRank = 0;
        $manualRebroadcasts = [];

        foreach ($groupDrafts as $groupDraft) {
            if (!$groupDraft instanceof DiffusionDraft) {
                continue;
            }

            $groupDraftId = $groupDraft->getId();

            if (
                null !== $groupDraftId
                && \in_array($groupDraftId, $ignoredDraftIds, true)
            ) {
                continue;
            }

            if (DiffusionDraft::TYPE_REGULAR === $groupDraft->getDraftType()) {
                $maxRegularRank = max(
                    $maxRegularRank,
                    (int) $groupDraft->getNombreDiffusion()
                );

                continue;
            }

            if (
                DiffusionDraft::TYPE_MANUAL_REBROADCAST
                === $groupDraft->getDraftType()
            ) {
                $manualRebroadcasts[] = $groupDraft;
            }
        }

        $rank = $maxRegularRank + 1;

        foreach ($manualRebroadcasts as $manualRebroadcast) {
            $manualRebroadcast->setNombreDiffusion($rank);

            // Synchroniser la diffusion publiée liée, si elle existe.
            $publishedDiffusion = $manualRebroadcast->getPublishedDiffusion();

            if ($publishedDiffusion instanceof Diffusion) {
                $publishedDiffusion->setNombreDiffusion($rank);
            }

            ++$rank;
        }
    }

    /** Les rediffusions déjà programmées après une insertion peuvent changer de rang. */
    private function rebroadcastDates(array $created, array $existing): array
    {
        $dates = array_map(static fn (DiffusionDraft $draft) => $draft->getHoraireDiffusion(), $created);
        $first = min($dates);
        foreach ($existing as $draft) {
            if ($draft->getDraftType() === DiffusionDraft::TYPE_MANUAL_REBROADCAST && $draft->getHoraireDiffusion() >= $first) {
                $dates[] = $draft->getHoraireDiffusion();
            }
        }

        return $dates;
    }

    #[Route('/rebroadcasts', name: 'rebroadcasts_create', methods: ['POST'])]
    public function createRebroadcasts(
        Request $request,
        DiffusionDraftRepository $draftRepository,
        EntityManagerInterface $em,
        GridPlacementConflictService $placementConflictService,
        PendingRebroadcastService $pendingRebroadcastService,
        GridWeekProtection $protection,
        GridWeekSynchronization $synchronization
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!\is_array($data)) {
            return $this->json([
                'success' => false,
                'error' => 'Payload JSON invalide.',
            ], 400);
        }

        $draftId = (int) ($data['draftId'] ?? 0);
        $rebroadcasts = $data['rebroadcasts'] ?? [];

        if ($draftId <= 0 || !\is_array($rebroadcasts) || [] === $rebroadcasts) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants.',
            ], 400);
        }

        $parentDraft = $draftRepository->find($draftId);

        if (!$parentDraft instanceof DiffusionDraft || !$parentDraft->isManual()) {
            return $this->json([
                'success' => false,
                'error' => 'Programmation ponctuelle introuvable.',
            ], 404);
        }

        if (DiffusionDraft::TYPE_MANUAL_REBROADCAST === $parentDraft->getDraftType()) {
            return $this->json([
                'success' => false,
                'error' => 'Impossible d’ajouter des rediffs depuis une rediffusion.',
            ], 400);
        }

        if ($refusal = $this->manualCreationRefusal($parentDraft->getHoraireDiffusion(), $protection)) {
            return $refusal;
        }

        $emission = $parentDraft->getEmission();

        $duration = (int) (
            $parentDraft->getDurationMinutes()
            ?? $emission->getDuree()
        );

        if ($duration < 1) {
            $duration = 15;
        }

        $groupKey = $parentDraft->getAssignmentGroupKey();

        if (!$groupKey) {
            $groupKey = 'manual_' . $parentDraft->getId();
        }

        $existingGroupDrafts = $draftRepository->findBy([
            'assignmentGroupKey' => $groupKey,
        ]);

        $maxNombreDiffusion = 1;

        foreach ($existingGroupDrafts as $groupDraft) {
            $maxNombreDiffusion = max(
                $maxNombreDiffusion,
                (int) $groupDraft->getNombreDiffusion()
            );
        }
        $createdDrafts = [];

        foreach ($rebroadcasts as $rawStartsAt) {
            if (!\is_string($rawStartsAt) || '' === trim($rawStartsAt)) {
                continue;
            }

            try {
                $startsAt = new \DateTimeImmutable($rawStartsAt);
            } catch (\Exception) {
                return $this->json([
                    'success' => false,
                    'error' => 'Date de rediffusion invalide.',
                ], 400);
            }

            $minute = (int) $startsAt->format('i');

            if ($minute % 15 !== 0) {
                return $this->json([
                    'success' => false,
                    'error' => 'Les heures doivent être alignées sur un quart d’heure.',
                ], 400);
            }

            $endsAt = $startsAt->modify(sprintf('+%d minutes', $duration));

            $regularOverlaps = $placementConflictService->findBlockingRegularOverlaps(
                $startsAt,
                $endsAt
            );

            if (\count($regularOverlaps) > 0) {
                return $this->json([
                    'success' => false,
                    'conflict' => true,
                    'error' => 'Une rediffusion chevauche déjà une programmation régulière.',
                    'debug' => $regularOverlaps,
                ], 409);
            }

            $overlappingDrafts = $placementConflictService->findBlockingDraftOverlaps(
                $startsAt,
                $endsAt
            );

            if (\count($overlappingDrafts) > 0) {
                return $this->json([
                    'success' => false,
                    'conflict' => true,
                    'error' => 'Une rediffusion chevauche déjà une programmation ponctuelle.',
                ], 409);
            }

            $maxNombreDiffusion++;

            $draft = new DiffusionDraft();
            $draft
                ->setEmission($emission)
                ->setDraftType(DiffusionDraft::TYPE_MANUAL_REBROADCAST)
                ->setNombreDiffusion($maxNombreDiffusion)
                ->setAssignmentGroupKey($groupKey)
                ->setSchedule($startsAt, $duration);

            $createdDrafts[] = $draft;
        }

        if ([] === $createdDrafts) {
            return $this->json([
                'success' => false,
                'error' => 'Aucune rediffusion valide à créer.',
            ], 400);
        }

        $dates = $this->rebroadcastDates($createdDrafts, $existingGroupDrafts);
        $synchronization->synchronize($em, $dates, function () use (
            $em, $createdDrafts, $parentDraft, $groupKey, $draftRepository, $pendingRebroadcastService, $emission
        ): void {
            if (!$parentDraft->getAssignmentGroupKey()) {
                $parentDraft->setAssignmentGroupKey($groupKey);
            }
            foreach ($createdDrafts as $draft) {
                $em->persist($draft);
            }
            $em->flush();
            $this->renumberDraftGroupChronologically($groupKey, $draftRepository);
            $pendingRebroadcastService->removeRedundantForNonRegularGroup($emission, $groupKey);
        });

        return $this->json([
            'success' => true,
            'createdCount' => \count($createdDrafts),
            'assignmentGroupKey' => $groupKey,
        ]);
    }

    #[Route('/{draftId}/rebroadcasts', name: 'rebroadcasts_list', methods: ['GET'])]
    public function listRebroadcasts(
        int $draftId,
        DiffusionDraftRepository $draftRepository
    ): JsonResponse {
        $draft = $draftRepository->find($draftId);

        if (!$draft instanceof DiffusionDraft) {
            return $this->json([
                'items' => [],
            ], 404);
        }

        $groupKey = $draft->getAssignmentGroupKey();

        if (!$groupKey) {
            return $this->json([
                'items' => [],
            ]);
        }

        $groupDrafts = $draftRepository->findBy(
            ['assignmentGroupKey' => $groupKey],
            ['horaireDiffusion' => 'ASC']
        );

        $items = [];

        foreach ($groupDrafts as $item) {
            if (
                !$item instanceof DiffusionDraft ||
                DiffusionDraft::TYPE_MANUAL_REBROADCAST !== $item->getDraftType()
            ) {
                continue;
            }

            $items[] = [
                'id' => $item->getId(),
                'startsAt' => $item->getHoraireDiffusion()?->format('Y-m-d H:i:s'),
                'endsAt' => $item->getEndsAt()?->format('Y-m-d H:i:s'),
                'number' => max(
                    1,
                    ((int) $item->getNombreDiffusion()) - 1
                ),
            ];
        }

        return $this->json([
            'items' => $items,
        ]);
    }

    #[Route('/{draftId}/group', name: 'group', methods: ['GET'])]
    public function group(
        int $draftId,
        DiffusionDraftRepository $draftRepository,
        GridGroupConsultation $consultation
    ): JsonResponse {
        $draft = $draftRepository->find($draftId);

        if (!$draft instanceof DiffusionDraft || $draft->isDeleted()) {
            return $this->json([
                'success' => false,
                'error' => 'Draft introuvable.',
                'items' => [],
            ], 404);
        }

        return $this->json($consultation->consult($draft));
    }

    private function buildDraftGroupLabel(DiffusionDraft $draft): string
    {
        $nombreDiffusion = (int) ($draft->getNombreDiffusion() ?? 1);

        if ($nombreDiffusion <= 1) {
            return '1re diffusion';
        }

        return sprintf(
            'Rediffusion %d',
            $nombreDiffusion - 1
        );
    }

    private function renumberDraftGroupChronologically(
        string $assignmentGroupKey,
        DiffusionDraftRepository $draftRepository
    ): void {
        $groupDrafts = $draftRepository->findBy(
            ['assignmentGroupKey' => $assignmentGroupKey],
            ['horaireDiffusion' => 'ASC']
        );

        $rank = 1;

        foreach ($groupDrafts as $groupDraft) {
            $groupDraft->setNombreDiffusion($rank);

            // Synchroniser également la diffusion liée,
            // même si elle appartient à une semaine déjà validée.
            $publishedDiffusion = $groupDraft->getPublishedDiffusion();

            if ($publishedDiffusion instanceof Diffusion) {
                $publishedDiffusion->setNombreDiffusion($rank);
            }

            ++$rank;
        }
    }
}
