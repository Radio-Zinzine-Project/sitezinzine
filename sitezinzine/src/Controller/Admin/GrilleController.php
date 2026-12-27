<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Categories;
use App\Entity\DiffusionDraft;
use App\Entity\Emission;
use App\Entity\GridSlotArbitration;
use App\Entity\ProgrammationRuleSlot;
use App\Repository\CategoriesRepository;
use App\Repository\EmissionRepository;
use App\Repository\GridSlotArbitrationRepository;
use App\Repository\ProgrammationRuleRepository;
use App\Repository\ProgrammationRuleSlotRepository;
use App\Repository\DiffusionRepository;
use App\Service\WeeklyAnnouncementPrintBuilder;
use App\Service\GridAssignmentService;
use App\Service\GridViewBuilder;
use App\Service\GridUnpublicationService;
use App\Service\GridWeekValidation;
use App\Service\GridWeekProtection;
use App\Service\GridWeekSynchronization;
use App\Service\GridManualValidationService;
use App\Exception\GridPublicationCollision;
use App\Service\LiveEmissionCreator;
use App\Service\ProgrammationGridBuilder;
use App\Service\RadioWeek;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\GridPublicationService;

#[Route('/admin/grille', name: 'admin.grille.')]
#[IsGranted('ROLE_ADMIN')]
class GrilleController extends AbstractController
{
    public function __construct(
        private readonly GridWeekProtection $weekProtection,
        private readonly GridWeekSynchronization $synchronization,
    ) {}

    #[Route('', name: 'index_current', methods: ['GET'])]
    public function indexCurrent(
        GridViewBuilder $gridViewBuilder,
        GridUnpublicationService $gridUnpublicationService,
        GridPublicationService $gridPublicationService,
    ): Response {
        return $this->renderGrid(
            null,
            $gridViewBuilder,
            $gridUnpublicationService,
            $gridPublicationService
        );
    }

    #[Route(
        '/{startOfWeek}',
        name: 'index',
        methods: ['GET'],
        requirements: ['startOfWeek' => '\d{4}-\d{2}-\d{2}']
    )]
    public function index(
        string $startOfWeek,
        GridViewBuilder $gridViewBuilder,
        GridUnpublicationService $gridUnpublicationService,
        GridPublicationService $gridPublicationService,
    ): Response {
        return $this->renderGrid(
            $startOfWeek,
            $gridViewBuilder,
            $gridUnpublicationService,
            $gridPublicationService
        );
    }

    #[Route(
        '/{startOfWeek}/print',
        name: 'print',
        methods: ['GET'],
        requirements: ['startOfWeek' => '\d{4}-\d{2}-\d{2}']
    )]
    public function printWeek(
        string $startOfWeek,
        GridViewBuilder $gridViewBuilder,
    ): Response {
        $startDate = \DateTimeImmutable::createFromFormat(
            'Y-m-d',
            $startOfWeek
        );

        if (!$startDate) {
            throw $this->createNotFoundException(
                'Date de semaine invalide.'
            );
        }

        /*
     * La semaine radio commence le mardi.
     *
     * Important : un lundi appartient encore à la semaine
     * commencée le mardi précédent.
     */
        $startImmutable = $this->getRadioWeekStart(
            $startDate
        );

        $endImmutable = $startImmutable
            ->modify('+7 days');

        $startOfWeekDate = \DateTime::createFromImmutable(
            $startImmutable
        );

        $gridView = $gridViewBuilder->build(
            $startImmutable,
            $endImmutable
        );

        if (($gridView['gridMode'] ?? null) !== 'diffusion') {
            $this->addFlash(
                'warning',
                'La grille doit être validée avant de pouvoir être imprimée.'
            );

            return $this->redirectToRoute(
                'admin.grille.index',
                [
                    'startOfWeek' => $startImmutable->format('Y-m-d'),
                ]
            );
        }

        $jours = [];

        for ($i = 0; $i < 7; $i++) {
            $jours[] = \DateTime::createFromImmutable(
                $startImmutable->modify("+{$i} days")
            );
        }

        $playlistWeek = $this->getPlaylistWeekNumber(
            $startImmutable
        );

        return $this->render(
            'admin/grille/print.html.twig',
            [
                'startOfWeek' => $startOfWeekDate,
                'jours' => $jours,
                'playlistWeek' => $playlistWeek,
                ...$gridView,
            ]
        );
    }

    #[Route(
        '/{startOfWeek}/annonces/print',
        name: 'print_announcements',
        methods: ['GET'],
        requirements: ['startOfWeek' => '\d{4}-\d{2}-\d{2}']
    )]
    public function printAnnouncements(
        string $startOfWeek,
        GridViewBuilder $gridViewBuilder,
        WeeklyAnnouncementPrintBuilder $weeklyAnnouncementPrintBuilder,
    ): Response {
        $startDate = \DateTimeImmutable::createFromFormat(
            'Y-m-d',
            $startOfWeek
        );

        if (!$startDate) {
            throw $this->createNotFoundException(
                'Date de semaine invalide.'
            );
        }

        /*
     * La semaine radio commence le mardi.
     *
     * On utilise la même règle partout afin qu'un lundi
     * soit rattaché au mardi précédent.
     */
        $startImmutable = $this->getRadioWeekStart(
            $startDate
        );

        $endImmutable = $startImmutable
            ->modify('+7 days');

        $startOfWeekDate = \DateTime::createFromImmutable(
            $startImmutable
        );

        /*
     * On garde la même règle que pour l'impression
     * de la grille : seule une semaine validée peut
     * être imprimée.
     */
        $gridView = $gridViewBuilder->build(
            $startImmutable,
            $endImmutable
        );

        if (($gridView['gridMode'] ?? null) !== 'diffusion') {
            $this->addFlash(
                'warning',
                'La grille doit être validée avant de pouvoir imprimer les émissions à annoncer.'
            );

            return $this->redirectToRoute(
                'admin.grille.index',
                [
                    'startOfWeek' => $startImmutable->format('Y-m-d'),
                ]
            );
        }

        $items = $weeklyAnnouncementPrintBuilder->build(
            $startImmutable,
            $endImmutable
        );

        return $this->render(
            'admin/grille/print_announcements.html.twig',
            [
                'startOfWeek' => $startOfWeekDate,
                'items' => $items,
            ]
        );
    }

    private function renderGrid(
        ?string $startOfWeek,
        GridViewBuilder $gridViewBuilder,
        GridUnpublicationService $gridUnpublicationService,
        GridPublicationService $gridPublicationService,
    ): Response {
        if ($startOfWeek !== null) {
            $startDate = \DateTimeImmutable::createFromFormat(
                'Y-m-d',
                $startOfWeek
            );

            if (!$startDate) {
                throw $this->createNotFoundException(
                    'Date de semaine invalide.'
                );
            }
        } else {
            $startDate = new \DateTimeImmutable();
        }

        /*
     * La semaine radio commence le mardi et se termine
     * le lundi suivant.
     *
     * On passe systématiquement par getRadioWeekStart()
     * afin qu'un lundi reste rattaché au mardi précédent.
     */
        $startImmutable = $this->getRadioWeekStart(
            $startDate
        );

        $endImmutable = $startImmutable
            ->modify('+7 days');

        /*
     * Les templates utilisent actuellement des DateTime
     * mutables pour startOfWeek et jours.
     */
        $startOfWeekDate = \DateTime::createFromImmutable(
            $startImmutable
        );

        $jours = [];

        for ($i = 0; $i < 7; $i++) {
            $jours[] = \DateTime::createFromImmutable(
                $startImmutable->modify("+{$i} days")
            );
        }

        $gridView = $gridViewBuilder->build(
            $startImmutable,
            $endImmutable
        );

        /*
     * ==========================================================
     * DÉVALIDATION
     * ==========================================================
     *
     * Une semaine affichée depuis Diffusion peut éventuellement
     * être dévalidée si toutes les Diffusions possèdent encore
     * leur Draft lié.
     */
        $canUnpublish = $gridView['isManuallyValidated'];

        if ($gridView['hasPublishedDiffusions']) {
            $unpublicationPreview = $gridUnpublicationService->previewWeek(
                $startImmutable
            );

            $canUnpublish = (bool) (
                $unpublicationPreview['canUnpublish']
                ?? false
            );
        }

        /*
     * ==========================================================
     * PRÉVALIDATION / DIAGNOSTIC
     * ==========================================================
     *
     * Pour une semaine brouillon, on calcule la preview exacte
     * utilisée par GridPublicationService avant publication.
     *
     * Cette preview permettra au Twig d'afficher les conflits
     * qui empêchent la validation au lieu de ne montrer qu'un
     * message d'erreur après clic sur "Valider la semaine".
     */
        $publicationPreview = null;

        if (!$gridView['isProtected']) {
            $publicationPreview = $gridPublicationService->previewWeekPublication(
                $startImmutable
            );
        }

        return $this->render(
            'admin/grille/index.html.twig',
            [
                'startOfWeek' => $startOfWeekDate,
                'jours' => $jours,
                'canUnpublish' => $canUnpublish,
                'publicationPreview' => $publicationPreview,
                ...$gridView,
            ]
        );
    }

    #[Route(
        '/{startOfWeek}/publish',
        name: 'publish',
        methods: ['POST'],
        requirements: ['startOfWeek' => '\d{4}-\d{2}-\d{2}']
    )]
    public function publishWeek(
        string $startOfWeek,
        Request $request,
        GridManualValidationService $validation,
    ): Response {
        if (!$this->isCsrfTokenValid(
            'publish_grid_week_' . $startOfWeek,
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $weekStart = new \DateTimeImmutable($startOfWeek, new \DateTimeZone('Europe/Paris'));
        } catch (\Exception) {
            throw $this->createNotFoundException('Date de semaine invalide.');
        }

        $returnToDashboard = 'dashboard' === ($request->request->all()['returnTo'] ?? null);
        try {
            $result = $validation->validateWeek($weekStart);
        } catch (\DomainException | \LogicException $e) {
            $this->addFlash('danger', $e instanceof GridPublicationCollision
                ? 'Impossible de valider la semaine. Un conflit technique de publication empêche la validation des diffusions.'
                : $e->getMessage());

            if ($returnToDashboard) {
                return $this->redirectToRoute('admin.index');
            }

            return $this->redirectToRoute('admin.grille.index', [
                'startOfWeek' => $startOfWeek,
            ]);
        }

        $this->addFlash(
            'success',
            sprintf(
                'Semaine validée : %d diffusion(s) créée(s), %d mise(s) à jour.',
                $result['createdCount'],
                $result['updatedCount']
            )
        );

        if ($returnToDashboard) {
            return $this->redirectToRoute('admin.index');
        }

        return $this->redirectToRoute('admin.grille.index', [
            'startOfWeek' => $result['weekStart']->format('Y-m-d'),
        ]);
    }

    #[Route('/candidates', name: 'candidates', methods: ['GET'])]
    public function candidates(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        EmissionRepository $emissionRepository,
        CategoriesRepository $categoriesRepository,
        DiffusionRepository $diffusionRepository
    ): JsonResponse {
        $slotId = $request->query->getInt('slotId');
        $startsAt = $request->query->get('startsAt');
        $extended = filter_var(
            $request->query->get('extended', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $search = trim((string) $request->query->get('q', ''));
        $overrideCategoryId = $request->query->getInt('categoryId');

        if ($slotId <= 0 || !$startsAt) {
            return $this->json(['items' => []], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (
            !$slot instanceof ProgrammationRuleSlot
            || $slot->isDeleted()
            || !$slot->isActive()
        ) {
            return $this->json(['items' => []], 404);
        }

        try {
            $selectedDate = new \DateTimeImmutable($startsAt);
        } catch (\Exception) {
            return $this->json(['items' => []], 400);
        }

        $rule = $slot->getRule();
        $category = $rule?->getCategory();
        $broadcastRank = $slot->getBroadcastRank();
        $isOverrideCategory = false;

        if ($overrideCategoryId > 0) {
            $overrideCategory = $categoriesRepository->find(
                $overrideCategoryId
            );

            if (
                $overrideCategory instanceof Categories
                && true === $overrideCategory->isActive()
                && false === $overrideCategory->isSoftDelete()
            ) {
                $category = $overrideCategory;
                $isOverrideCategory = true;
            }
        }

        if (
            null === $category
            || true !== $category->isActive()
            || false !== $category->isSoftDelete()
        ) {
            return $this->json(['items' => []]);
        }

        if (null === $broadcastRank || $broadcastRank < 1) {
            return $this->json(['items' => []], 400);
        }

        $emissions = [];

        if (1 === $broadcastRank) {
            $limit = $extended || $isOverrideCategory ? 80 : 20;
            $titleSearch = mb_strlen($search) >= 3 ? $search : null;

            $candidateEmissions = $emissionRepository
                ->findGridCandidatesByCategory(
                    $category,
                    $titleSearch,
                    $extended || $isOverrideCategory,
                    $limit
                );

            if (
                !$extended
                && !$isOverrideCategory
                && null === $titleSearch
            ) {
                $candidateEmissions = array_values(array_filter(
                    $candidateEmissions,
                    static fn(Emission $emission): bool =>
                    $emission->getDiffusions()->isEmpty()
                ));

                $candidateEmissions = array_slice(
                    $candidateEmissions,
                    0,
                    10
                );
            }

            $emissions = $candidateEmissions;
        }

        $autoGeneratedForCurrentSlot = $emissionRepository
            ->findAutoGeneratedForSlotAndStartsAt(
                $slot,
                $selectedDate
            );

        if (
            !$isOverrideCategory
            && $autoGeneratedForCurrentSlot instanceof Emission
        ) {
            $alreadyPresent = false;

            foreach ($emissions as $candidateEmission) {
                if (
                    $candidateEmission->getId()
                    === $autoGeneratedForCurrentSlot->getId()
                ) {
                    $alreadyPresent = true;
                    break;
                }
            }

            if (!$alreadyPresent) {
                array_unshift(
                    $emissions,
                    $autoGeneratedForCurrentSlot
                );
            }
        }

        // Récupération groupée des historiques publiés.
        // Elle intervient après l'ajout éventuel du direct automatique.
        $emissionIds = array_map(
            static fn(Emission $emission): int => $emission->getId(),
            $emissions
        );

        $histories = [] !== $emissionIds
            ? $diffusionRepository->findPublishedHistoryForEmissionIds(
                $emissionIds,
                6
            )
            : [];

        $items = [];

        foreach ($emissions as $emission) {
            $history = $histories[$emission->getId()] ?? [
                'total' => 0,
                'items' => [],
            ];

            $historyItems = [];

            foreach ($history['items'] as $diffusion) {
                $historyItems[] = [
                    'date' => $diffusion
                        ->getHoraireDiffusion()
                        ->format('Y-m-d H:i:s'),
                    'nombreDiffusion' => $diffusion
                        ->getNombreDiffusion(),
                    'assignmentGroupKey' => $diffusion
                        ->getAssignmentGroupKey(),
                ];
            }

            $items[] = [
                'id' => $emission->getId(),
                'title' => $emission->getTitre(),
                'meta' => sprintf(
                    '%s • %d min • %s',
                    $emission->getDatepub()?->format('d/m/Y')
                        ?? 'date inconnue',
                    $emission->getDuree() ?? 0,
                    $emission->getCategorie()?->getTitre()
                        ?? 'catégorie inconnue'
                ),
                'durationMinutes' => $emission->getDuree(),
                'isAutoGenerated' => $emission->isAutoGenerated(),
                'diffusionHistory' => [
                    'total' => $history['total'],
                    'items' => $historyItems,
                    'remaining' => max(
                        0,
                        $history['total'] - count($historyItems)
                    ),
                ],
            ];
        }

        return $this->json([
            'items' => $items,
            'extended' => $extended,
            'search' => $search,
            'categoryId' => $category->getId(),
            'categoryTitle' => $category->getTitre(),
            'isOverrideCategory' => $isOverrideCategory,
        ]);
    }

    #[Route('/special-candidates', name: 'special_candidates', methods: ['GET'])]
    public function specialCandidates(
        Request $request,
        CategoriesRepository $categoriesRepository,
        EmissionRepository $emissionRepository,
        ProgrammationRuleRepository $programmationRuleRepository,
        DiffusionRepository $diffusionRepository
    ): JsonResponse {
        $categoryId = $request->query->getInt('categoryId');
        $showAll = filter_var($request->query->get('all', false), FILTER_VALIDATE_BOOLEAN);
        $search = trim((string) $request->query->get('q', ''));
        $limit = $showAll ? null : 20;

        if ($categoryId <= 0) {
            return $this->json([
                'items' => [],
                'total' => 0,
                'hasMore' => false,
            ], 400);
        }

        $category = $categoriesRepository->find($categoryId);

        if (!$category || !$category->isActive() || $category->isSoftDelete()) {
            return $this->json([
                'items' => [],
                'total' => 0,
                'hasMore' => false,
            ], 404);
        }

        $isRegularCategory = $programmationRuleRepository->hasActiveRuleForCategory($category);

        if ($isRegularCategory) {
            $rows = $emissionRepository->findSpecialCandidatesForRegularCategory(
                $category,
                $limit,
                $search
            );

            $total = $emissionRepository->countSpecialCandidatesForRegularCategory(
                $category,
                $search
            );
        } else {
            $rows = $emissionRepository->findSpecialCandidatesForNonRegularCategory(
                $category,
                $limit,
                $search
            );

            $total = $emissionRepository->countSpecialCandidatesForNonRegularCategory(
                $category,
                $search
            );
        }

        $emissionIds = array_map(
            static fn(array $row): int => $row['emission']->getId(),
            $rows
        );

        $histories = $diffusionRepository->findPublishedHistoryForEmissionIds(
            $emissionIds,
            6
        );


        $items = array_map(
            static function (array $row) use ($histories): array {
                /** @var Emission $emission */
                $emission = $row['emission'];

                $playCount = isset($row['playCount'])
                    ? (int) $row['playCount']
                    : 0;

                $history = $histories[$emission->getId()] ?? [
                    'total' => 0,
                    'items' => [],
                ];

                $historyItems = [];

                foreach ($history['items'] as $diffusion) {
                    $historyItems[] = [
                        'date' => $diffusion->getHoraireDiffusion()
                            ->format('Y-m-d H:i:s'),
                        'nombreDiffusion' => $diffusion->getNombreDiffusion(),
                        'assignmentGroupKey' => $diffusion->getAssignmentGroupKey(),
                    ];
                }

                $historyTotal = $history['total'];

                return [
                    'id' => $emission->getId(),
                    'title' => $emission->getTitre(),
                    'meta' => sprintf(
                        '%s • %d min',
                        $emission->getDatepub()?->format('d/m/Y')
                            ?? 'date inconnue',
                        $emission->getDuree() ?? 0
                    ),
                    'durationMinutes' => $emission->getDuree(),
                    'playCount' => $playCount,
                    'playLabel' => 0 === $playCount
                        ? 'Jamais diffusée'
                        : sprintf('Déjà diffusée %d fois', $playCount),
                    'diffusionHistory' => [
                        'total' => $historyTotal,
                        'items' => $historyItems,
                        'remaining' => max(0, $historyTotal - 6),
                    ],
                ];
            },
            $rows
        );


        return $this->json([
            'items' => $items,
            'total' => $total,
            'hasMore' => null !== $limit && $total > $limit,
        ]);
    }

    #[Route('/assign', name: 'assign', methods: ['POST'])]
    public function assign(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        EmissionRepository $emissionRepository,
        GridAssignmentService $gridAssignmentService,
        ProgrammationGridBuilder $builder,
        GridSlotArbitrationRepository $arbitrations,
        GridWeekProtection $protection,
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $emissionId = $request->request->get('emissionId');
        $startsAt = $request->request->get('startsAt');

        if (!$slotId || !$emissionId || !$startsAt) {
            return $this->json(['error' => 'Paramètres manquants'], 400);
        }

        $slot = $slotRepository->find($slotId);
        $emission = $emissionRepository->find($emissionId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive() || !$emission instanceof Emission) {
            return $this->json(['error' => 'Données invalides'], 404);
        }

        try {
            $selectedDate = $this->regularCommandOrigin($slot, $startsAt, true, $builder, $arbitrations, $protection);
            if ($selectedDate instanceof JsonResponse) {
                return $selectedDate;
            }

            $propagated = $gridAssignmentService->assign($slot, $emission, $selectedDate);
        } catch (\Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }

        return $this->json([
            'success' => true,
            'emissionTitle' => $emission->getTitre(),
            'propagated' => $propagated,
            'emissionCategoryTitle' => $emission->getCategorie()?->getTitre(),
            'emissionCategorySlug' => $emission->getCategorie()?->getSlug(),
        ]);
    }

    #[Route('/create-live', name: 'create_live', methods: ['POST'])]
    public function createLive(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        EmissionRepository $emissionRepository,
        LiveEmissionCreator $liveCreator,
        GridAssignmentService $gridAssignmentService,
        ProgrammationGridBuilder $builder,
        GridSlotArbitrationRepository $arbitrations,
        GridWeekProtection $protection,
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $startsAt = $request->request->get('startsAt');

        if (!$slotId || !$startsAt) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json([
                'success' => false,
                'error' => 'Créneau invalide',
            ], 404);
        }

        $parsed = date_parse($startsAt);
        if ($parsed['error_count'] || $parsed['warning_count'] || isset($parsed['relative'])
            || false === $parsed['year'] || false === $parsed['hour'] || $parsed['fraction'] > 0) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        if ($parsed['is_localtime']) {
            $startsAt = (new \DateTimeImmutable($startsAt))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d H:i:s');
        }
        $date = $this->regularCommandOrigin($slot, $startsAt, true, $builder, $arbitrations, $protection);
        if ($date instanceof JsonResponse) {
            return $date;
        }

        $existingAutoGenerated = $emissionRepository->findAutoGeneratedForSlotAndStartsAt($slot, $date);

        if ($existingAutoGenerated instanceof Emission) {
            return $this->json([
                'success' => false,
                'error' => 'Une fiche de direct existe déjà pour ce créneau.',
            ], 409);
        }

        try {
            $emission = $liveCreator->createFromSlot($slot, $date);
            $propagated = $gridAssignmentService->assign($slot, $emission, $date);

            return $this->json([
                'success' => true,
                'emissionId' => $emission->getId(),
                'emissionTitle' => $emission->getTitre(),
                'propagated' => $propagated,
            ]);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    #[Route('/remove', name: 'remove', methods: ['POST'])]
    public function remove(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        GridAssignmentService $gridAssignmentService,
        ProgrammationGridBuilder $builder,
        GridSlotArbitrationRepository $arbitrations,
        GridWeekProtection $protection,
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $startsAt = $request->request->get('startsAt');

        if (!$slotId || !$startsAt) {
            return $this->json(['error' => 'Paramètres manquants'], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json(['error' => 'Créneau invalide'], 404);
        }

        try {
            $date = $this->regularCommandOrigin($slot, $startsAt, false, $builder, $arbitrations, $protection);
            if ($date instanceof JsonResponse) {
                return $date;
            }

            $propagated = $gridAssignmentService->remove($slot, $date);
        } catch (\Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }

        return $this->json([
            'success' => true,
            'propagated' => $propagated,
        ]);
    }

    private function regularCommandOrigin(
        ProgrammationRuleSlot $slot,
        string $startsAt,
        bool $assign,
        ProgrammationGridBuilder $builder,
        GridSlotArbitrationRepository $arbitrations,
        GridWeekProtection $protection,
    ): \DateTimeImmutable|JsonResponse {
        // Même représentation civile que les DATETIME de la règle et des drafts.
        $origin = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $startsAt);
        if (!$origin || $origin->format('Y-m-d H:i:s') !== $startsAt) {
            return $this->json(['error' => 'Date invalide'], 400);
        }

        $rule = $slot->getRule();
        if (!$rule) {
            return $this->json(['error' => 'Règle introuvable.'], 400);
        }
        if ($assign && 1 !== $slot->getBroadcastRank()) {
            return $this->json(['error' => 'L’affectation doit se faire sur la première diffusion. Les rediffusions sont générées automatiquement.'], 400);
        }

        // assign() réapplique le décalage à la semaine de la première diffusion.
        $week = RadioWeek::start($origin);
        if (!$rule->isActive() || ($assign && 0 !== $slot->getWeekOffset())) {
            return $this->json(['error' => 'Créneau invalide'], 400);
        }
        foreach ($builder->buildRuleOccurrencesForWeek($rule, $week, $week->modify('+7 days')) as $occurrence) {
            if ($occurrence['slotId'] !== $slot->getId() || $occurrence['startsAt'] !== $startsAt) {
                continue;
            }

            $arbitration = $arbitrations->findOneActiveForOccurrence($slot, $origin);
            $moved = $arbitration?->isRescheduleAction() ? $arbitration->getRescheduledStartsAt() : null;
            // Relire les composantes civiles en heure de Paris, sans décalage UTC.
            $effective = new \DateTimeImmutable(($moved ?? $origin)->format('Y-m-d H:i:s'), new \DateTimeZone('Europe/Paris'));
            if ($protection->isProtected($effective)) {
                return $this->json([
                    'success' => false,
                    'error' => 'Cette semaine est protégée et ne peut pas être modifiée.',
                ], 409);
            }

            return $origin;
        }

        return $this->json(['error' => 'Créneau invalide'], 400);
    }

    private function arbitrationRefusal(\DateTimeImmutable $origin, ?GridSlotArbitration $active = null): ?JsonResponse
    {
        // Dans les conflits, seule la projection est bloquante. La restauration
        // depuis le créneau d'origine appelle cette garde sans projection.
        $projection = $active?->isRescheduleAction() ? $active->getRescheduledStartsAt() : null;
        $civil = new \DateTimeImmutable(($projection ?? $origin)->format('Y-m-d H:i:s'), new \DateTimeZone('Europe/Paris'));
        if (!$this->weekProtection->isProtected($civil)) {
            return null;
        }

        return $this->json([
            'success' => false,
            'error' => 'Cette semaine est protégée et ne peut pas être modifiée.',
        ], 409);
    }

    #[Route('/reschedule-week', name: 'reschedule_week', methods: ['POST'])]
    public function rescheduleWeek(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        GridSlotArbitrationRepository $gridSlotArbitrationRepository,
        EntityManagerInterface $em,
        ProgrammationGridBuilder $programmationGridBuilder
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $startsAt = $request->request->get('startsAt');
        $direction = $request->request->get('direction');
        $rebroadcastStrategy = $request->request->get('rebroadcastStrategy', 'keep');

        if (!$slotId || !$startsAt || !\in_array($direction, ['previous', 'next'], true)) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres invalides',
            ], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json([
                'success' => false,
                'error' => 'Créneau invalide',
            ], 404);
        }

        try {
            $originalStartsAt = new \DateTimeImmutable($startsAt);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        if (!$this->occurrenceExistsForSlot($slot, $originalStartsAt, $programmationGridBuilder)) {
            return $this->json([
                'success' => false,
                'error' => 'Cette occurrence n’existe pas pour ce créneau.',
            ], 400);
        }

        $rule = $slot->getRule();

        if (null === $rule || null === $rule->getId()) {
            return $this->json([
                'success' => false,
                'error' => 'Règle introuvable pour ce créneau.',
            ], 400);
        }

        $active = $gridSlotArbitrationRepository->findOneActiveForOccurrence($slot, $originalStartsAt);
        if ($refusal = $this->arbitrationRefusal($originalStartsAt, $active)) {
            return $refusal;
        }

        $action = 'previous' === $direction
            ? GridSlotArbitration::ACTION_RESCHEDULE_PREVIOUS_WEEK
            : GridSlotArbitration::ACTION_RESCHEDULE_NEXT_WEEK;

        $clickedWeekOffset = $slot->getWeekOffset() ?? 0;
        $anchorWeekStart = $this->getRadioWeekStart($originalStartsAt)
            ->modify(sprintf('-%d weeks', $clickedWeekOffset));

        $arbitrationGroupKey = sprintf(
            'rule_%d_reschedule_%s',
            $rule->getId(),
            $anchorWeekStart->format('Ymd_His')
        );

        $slotsToHandle = [$slot];

        if (
            (int) ($slot->getBroadcastRank() ?? 1) === 1
            && \in_array($rebroadcastStrategy, ['cancel', 'move'], true)
        ) {
            $slotsToHandle = $slotRepository->findActiveByRule($rule);
        }

        $rescheduledPrimaryStartsAt = 'previous' === $direction
            ? $originalStartsAt->modify('-7 days')
            : $originalStartsAt->modify('+7 days');

        $operations = [];

        foreach ($slotsToHandle as $slotToHandle) {
            if (!$slotToHandle instanceof ProgrammationRuleSlot) {
                continue;
            }

            $linkedStartsAt = $slotToHandle === $slot
                ? $originalStartsAt
                : $this->buildStartsAtForLinkedSlot($slotToHandle, $anchorWeekStart);

            if (!$this->occurrenceExistsForSlot($slotToHandle, $linkedStartsAt, $programmationGridBuilder)) {
                continue;
            }

            $duration = $slotToHandle->getDurationMinutes() ?? 15;

            if ($duration <= 0) {
                $duration = 15;
            }

            $linkedEndsAt = $linkedStartsAt->modify(sprintf('+%d minutes', $duration));

            $targetStartsAt = null;
            $targetEndsAt = null;
            $operationAction = GridSlotArbitration::ACTION_CANCEL;

            if ($slotToHandle === $slot || 'cancel' !== $rebroadcastStrategy) {
                $targetStartsAt = $slotToHandle === $slot
                    ? $rescheduledPrimaryStartsAt
                    : ('previous' === $direction ? $linkedStartsAt->modify('-7 days') : $linkedStartsAt->modify('+7 days'));

                $targetEndsAt = $targetStartsAt->modify(sprintf('+%d minutes', $duration));

                $operationAction = $action;
            }

            $operations[] = [$slotToHandle, $linkedStartsAt, $linkedEndsAt, $operationAction, $targetStartsAt, $targetEndsAt];
        }

        if (null !== $refusal = $this->checkRescheduleDestinations($operations, $em)) {
            return $refusal;
        }

        $this->applyRescheduleOperations($operations, $arbitrationGroupKey, $gridSlotArbitrationRepository, $em, $slot, $active);
        $em->flush();

        return $this->json([
            'success' => true,
            'changedCount' => \count($operations),
            'arbitrationGroupKey' => $arbitrationGroupKey,
            'targetWeekStart' => $this->getRadioWeekStart($rescheduledPrimaryStartsAt)->format('Y-m-d'),
        ]);
    }

    #[Route('/reschedule-custom', name: 'reschedule_custom', methods: ['POST'])]
    public function rescheduleCustom(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        GridSlotArbitrationRepository $gridSlotArbitrationRepository,
        EntityManagerInterface $em,
        ProgrammationGridBuilder $programmationGridBuilder
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $startsAt = $request->request->get('startsAt');
        $newDate = $request->request->get('newDate');
        $newTime = $request->request->get('newTime');
        $rebroadcastStrategy = $request->request->get('rebroadcastStrategy', 'keep');
        $rebroadcastTargetsRaw = $request->request->get('rebroadcastTargets');

        if (!$slotId || !$startsAt || !$newDate || !$newTime) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        if (!\in_array($rebroadcastStrategy, ['keep', 'cancel', 'move', 'custom'], true)) {
            return $this->json([
                'success' => false,
                'error' => 'Stratégie de rediffusion invalide.',
            ], 400);
        }

        $rebroadcastTargets = [];

        if ('custom' === $rebroadcastStrategy) {
            if (!$rebroadcastTargetsRaw) {
                return $this->json([
                    'success' => false,
                    'error' => 'Cibles de rediffusion manquantes.',
                ], 400);
            }

            $decodedTargets = json_decode((string) $rebroadcastTargetsRaw, true);

            if (!\is_array($decodedTargets)) {
                return $this->json([
                    'success' => false,
                    'error' => 'Format des cibles de rediffusion invalide.',
                ], 400);
            }

            $rebroadcastTargets = $decodedTargets;
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json([
                'success' => false,
                'error' => 'Créneau invalide',
            ], 404);
        }

        try {
            $originalStartsAt = new \DateTimeImmutable($startsAt);
            $rescheduledStartsAt = new \DateTimeImmutable(sprintf('%s %s:00', $newDate, $newTime));
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        if (!$this->occurrenceExistsForSlot($slot, $originalStartsAt, $programmationGridBuilder)) {
            return $this->json([
                'success' => false,
                'error' => 'Cette occurrence n’existe pas pour ce créneau.',
            ], 400);
        }

        $minute = (int) $rescheduledStartsAt->format('i');

        if ($minute % 15 !== 0) {
            return $this->json([
                'success' => false,
                'error' => 'L’heure doit être alignée sur un quart d’heure.',
            ], 400);
        }

        $rule = $slot->getRule();

        if (null === $rule || null === $rule->getId()) {
            return $this->json([
                'success' => false,
                'error' => 'Règle introuvable pour ce créneau.',
            ], 400);
        }

        $active = $gridSlotArbitrationRepository->findOneActiveForOccurrence($slot, $originalStartsAt);
        if ($refusal = $this->arbitrationRefusal($originalStartsAt, $active)) {
            return $refusal;
        }

        $clickedWeekOffset = $slot->getWeekOffset() ?? 0;
        $anchorWeekStart = $this->getRadioWeekStart($originalStartsAt)
            ->modify(sprintf('-%d weeks', $clickedWeekOffset));

        $arbitrationGroupKey = sprintf(
            'rule_%d_reschedule_%s',
            $rule->getId(),
            $anchorWeekStart->format('Ymd_His')
        );

        $slotsToHandle = [$slot];

        if (
            (int) ($slot->getBroadcastRank() ?? 1) === 1
            && \in_array($rebroadcastStrategy, ['cancel', 'move', 'custom'], true)
        ) {
            $slotsToHandle = $slotRepository->findActiveByRule($rule);
        }

        $deltaSeconds = $rescheduledStartsAt->getTimestamp() - $originalStartsAt->getTimestamp();
        $operations = [];

        foreach ($slotsToHandle as $slotToHandle) {
            if (!$slotToHandle instanceof ProgrammationRuleSlot) {
                continue;
            }

            $linkedStartsAt = $slotToHandle === $slot
                ? $originalStartsAt
                : $this->buildStartsAtForLinkedSlot($slotToHandle, $anchorWeekStart);

            if (!$this->occurrenceExistsForSlot($slotToHandle, $linkedStartsAt, $programmationGridBuilder)) {
                continue;
            }

            $duration = $slotToHandle->getDurationMinutes() ?? 15;

            if ($duration <= 0) {
                $duration = 15;
            }

            $linkedEndsAt = $linkedStartsAt->modify(sprintf('+%d minutes', $duration));

            $targetStartsAt = null;
            $targetEndsAt = null;
            $operationAction = GridSlotArbitration::ACTION_CANCEL;

            if ($slotToHandle === $slot || 'cancel' !== $rebroadcastStrategy) {
                if ($slotToHandle === $slot) {
                    $targetStartsAt = $rescheduledStartsAt;
                } elseif ('custom' === $rebroadcastStrategy) {
                    $target = null;

                    foreach ($rebroadcastTargets as $candidate) {
                        if (!\is_array($candidate)) {
                            continue;
                        }

                        if ((int) ($candidate['slotId'] ?? 0) === (int) $slotToHandle->getId()) {
                            $target = $candidate;
                            break;
                        }
                    }

                    if (null === $target) {
                        continue;
                    }

                    $targetNewDate = $target['newDate'] ?? null;
                    $targetNewTime = $target['newTime'] ?? null;

                    if (!$targetNewDate || !$targetNewTime) {
                        continue;
                    }

                    try {
                        $targetStartsAt = new \DateTimeImmutable(sprintf('%s %s:00', $targetNewDate, $targetNewTime));
                    } catch (\Exception) {
                        continue;
                    }

                    $targetMinute = (int) $targetStartsAt->format('i');

                    if ($targetMinute % 15 !== 0) {
                        continue;
                    }
                } else {
                    $targetStartsAt = $linkedStartsAt->modify(sprintf('%+d seconds', $deltaSeconds));
                }

                $targetEndsAt = $targetStartsAt->modify(sprintf('+%d minutes', $duration));

                $operationAction = GridSlotArbitration::ACTION_RESCHEDULE_CUSTOM;
            }

            $operations[] = [$slotToHandle, $linkedStartsAt, $linkedEndsAt, $operationAction, $targetStartsAt, $targetEndsAt];
        }

        if (null !== $refusal = $this->checkRescheduleDestinations($operations, $em)) {
            return $refusal;
        }

        $this->applyRescheduleOperations($operations, $arbitrationGroupKey, $gridSlotArbitrationRepository, $em, $slot, $active);
        $em->flush();

        return $this->json([
            'success' => true,
            'changedCount' => \count($operations),
            'arbitrationGroupKey' => $arbitrationGroupKey,
            'rescheduledStartsAt' => $rescheduledStartsAt->format('Y-m-d H:i:s'),
            'targetWeekStart' => $this->getRadioWeekStart($rescheduledStartsAt)->format('Y-m-d'),
        ]);
    }

    /**
     * @param list<array{ProgrammationRuleSlot, \DateTimeImmutable, \DateTimeImmutable, string, ?\DateTimeImmutable, ?\DateTimeImmutable}> $operations
     */
    private function checkRescheduleDestinations(array $operations, EntityManagerInterface $em): ?JsonResponse
    {
        $pairs = [];
        foreach ($operations as [$slot, $origin, , , $target]) {
            if (null !== $target) {
                $pairs[] = ['slotId' => $slot->getId(), 'startsAt' => $origin];
            }
        }
        if ([] === $pairs) {
            return null;
        }

        $drafts = $em->getRepository(DiffusionDraft::class)->findRegularDraftsBySlotAndStartsAtPairs($pairs);
        $durations = [];
        foreach ($drafts as $draft) {
            $start = $draft->getHoraireDiffusion();
            $duration = $draft->getDurationMinutes();
            $end = $draft->getEndsAt();
            // Comme dans la projection, ignorer les calendriers incomplets ou incohérents.
            if (null === $start || null === $duration || $duration < 1 || null === $end
                || $start->modify("+$duration minutes")->format('Y-m-d H:i:s') !== $end->format('Y-m-d H:i:s')
            ) {
                continue;
            }
            $durations[$draft->getSlot()->getId()][$start->format('Y-m-d H:i:s')] = $duration;
        }

        foreach ($operations as [$slot, $origin, , , $target, $reservedEnd]) {
            if (null === $target || null === $reservedEnd) {
                continue;
            }
            $duration = $durations[$slot->getId()][$origin->format('Y-m-d H:i:s')] ?? null;
            $effectiveEnd = null === $duration ? $reservedEnd : $target->modify("+$duration minutes");
            if (null !== $refusal = $this->rejectNocturnalDestination($target, $effectiveEnd)) {
                return $refusal;
            }
        }

        return null;
    }

    private function rejectNocturnalDestination(\DateTimeImmutable $start, \DateTimeImmutable $end): ?JsonResponse
    {
        for ($day = $start->setTime(0, 0); $day < $end; $day = $day->modify('+1 day')->setTime(0, 0)) {
            if ($start < $day->setTime(6, 30) && $end > $day->setTime(1, 0)) {
                return $this->json([
                    'success' => false,
                    'error' => 'Cette programmation empiète sur la plage sans programmation de 01:00 à 06:30.',
                ], 422);
            }
        }

        return null;
    }

    /**
     * @param list<array{ProgrammationRuleSlot, \DateTimeImmutable, \DateTimeImmutable, string, ?\DateTimeImmutable, ?\DateTimeImmutable}> $operations
     */
    private function applyRescheduleOperations(
        array $operations,
        string $arbitrationGroupKey,
        GridSlotArbitrationRepository $repository,
        EntityManagerInterface $em,
        ProgrammationRuleSlot $selected,
        ?GridSlotArbitration $active
    ): void {
        foreach ($operations as [$slot, $originalStart, $originalEnd, $action, $targetStart, $targetEnd]) {
            $arbitration = $slot === $selected ? $active : $repository->findOneActiveForOccurrence($slot, $originalStart);
            $arbitration ??= new GridSlotArbitration();

            $arbitration
                ->setSlot($slot)
                ->setOriginalStartsAt($originalStart)
                ->setOriginalEndsAt($originalEnd)
                ->setType(GridSlotArbitration::TYPE_CALENDAR_ADJUSTMENT)
                ->setAction($action)
                ->setRescheduledStartsAt($targetStart)
                ->setRescheduledEndsAt($targetEnd)
                ->setStatus(GridSlotArbitration::STATUS_RESOLVED)
                ->setArbitrationGroupKey($arbitrationGroupKey);

            $arbitration->markResolved();
            $em->persist($arbitration);
        }
    }

    #[Route('/cancel-occurrence', name: 'cancel_occurrence', methods: ['POST'])]
    public function cancelOccurrence(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        GridSlotArbitrationRepository $gridSlotArbitrationRepository,
        EntityManagerInterface $em,
        ProgrammationGridBuilder $programmationGridBuilder,
        GridAssignmentService $assignmentService
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $startsAt = $request->request->get('startsAt');
        $rebroadcastStrategy = $request->request->get('rebroadcastStrategy', 'keep');

        if (!$slotId || !$startsAt) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json([
                'success' => false,
                'error' => 'Créneau invalide',
            ], 404);
        }

        try {
            $originalStartsAt = new \DateTimeImmutable($startsAt);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        if (!$this->occurrenceExistsForSlot($slot, $originalStartsAt, $programmationGridBuilder)) {
            return $this->json([
                'success' => false,
                'error' => 'Cette occurrence n’existe pas pour ce créneau.',
            ], 400);
        }

        $rule = $slot->getRule();

        if (null === $rule || null === $rule->getId()) {
            return $this->json([
                'success' => false,
                'error' => 'Règle introuvable pour ce créneau.',
            ], 400);
        }

        $active = $gridSlotArbitrationRepository->findOneActiveForOccurrence($slot, $originalStartsAt);
        if ($refusal = $this->arbitrationRefusal($originalStartsAt, $active)) {
            return $refusal;
        }

        $clickedWeekOffset = $slot->getWeekOffset() ?? 0;
        $anchorWeekStart = $this->getRadioWeekStart($originalStartsAt)
            ->modify(sprintf('-%d weeks', $clickedWeekOffset));

        $arbitrationGroupKey = sprintf(
            'rule_%d_cancel_%s',
            $rule->getId(),
            $anchorWeekStart->format('Ymd_His')
        );

        $slotsToCancel = [$slot];

        if (
            (int) ($slot->getBroadcastRank() ?? 1) === 1
            && \in_array($rebroadcastStrategy, ['cancel', 'move'], true)
        ) {
            $slotsToCancel = $slotRepository->findActiveByRule($rule);
        }

        $cancelledCount = $em->wrapInTransaction(function () use (
            $slotsToCancel, $slot, $originalStartsAt, $anchorWeekStart, $active,
            $programmationGridBuilder, $gridSlotArbitrationRepository,
            $arbitrationGroupKey, $rebroadcastStrategy, $assignmentService, $em
        ): int {
            $cancelledCount = 0;

            $assignmentService->removeCancelledOccurrenceInCurrentUnitOfWork(
                $slot,
                $originalStartsAt,
                1 === (int) ($slot->getBroadcastRank() ?? 1)
                    && \in_array($rebroadcastStrategy, ['cancel', 'move'], true)
            );

            foreach ($slotsToCancel as $slotToCancel) {
                if (!$slotToCancel instanceof ProgrammationRuleSlot) {
                    continue;
                }

                if ($slotToCancel->isDeleted() || !$slotToCancel->isActive()) {
                    continue;
                }

                $linkedStartsAt = $slotToCancel === $slot
                    ? $originalStartsAt
                    : $this->buildStartsAtForLinkedSlot($slotToCancel, $anchorWeekStart);

                if (!$this->occurrenceExistsForSlot($slotToCancel, $linkedStartsAt, $programmationGridBuilder)) {
                    continue;
                }

                $duration = $slotToCancel->getDurationMinutes() ?? 15;

                if ($duration <= 0) {
                    $duration = 15;
                }

                $linkedEndsAt = $linkedStartsAt->modify(sprintf('+%d minutes', $duration));

                $arbitration = $slotToCancel === $slot ? $active
                    : $gridSlotArbitrationRepository->findOneActiveForOccurrence($slotToCancel, $linkedStartsAt);
                $arbitration ??= new GridSlotArbitration();

                $arbitration
                    ->setSlot($slotToCancel)
                    ->setOriginalStartsAt($linkedStartsAt)
                    ->setOriginalEndsAt($linkedEndsAt)
                    ->setType(GridSlotArbitration::TYPE_CALENDAR_ADJUSTMENT)
                    ->setAction(GridSlotArbitration::ACTION_CANCEL)
                    ->setRescheduledStartsAt(null)
                    ->setRescheduledEndsAt(null)
                    ->setStatus(GridSlotArbitration::STATUS_RESOLVED)
                    ->setArbitrationGroupKey($arbitrationGroupKey);

                $arbitration->markResolved();

                $em->persist($arbitration);
                $cancelledCount++;
            }

            return $cancelledCount;
        });

        return $this->json([
            'success' => true,
            'cancelledCount' => $cancelledCount,
            'arbitrationGroupKey' => $arbitrationGroupKey,
        ]);
    }

    private function buildStartsAtForLinkedSlot(
        ProgrammationRuleSlot $slot,
        \DateTimeImmutable $anchorWeekStart
    ): \DateTimeImmutable {
        $weekOffset = $slot->getWeekOffset() ?? 0;
        $dayIndex = $this->radioDayIndexFromDayOfWeek((int) $slot->getDayOfWeek());
        $startTime = $slot->getStartTime();

        $startsAt = $anchorWeekStart
            ->modify(sprintf('+%d weeks', $weekOffset))
            ->modify(sprintf('+%d days', $dayIndex));

        if ($startTime instanceof \DateTimeInterface) {
            $startsAt = $startsAt->setTime(
                (int) $startTime->format('H'),
                (int) $startTime->format('i'),
                0
            );
        }

        return $startsAt;
    }

    private function computeStartsAtFromAnchor(
        \DateTimeImmutable $anchorDate,
        ProgrammationRuleSlot $slot
    ): \DateTimeImmutable {
        $anchorWeekStart = $this->getRadioWeekStart($anchorDate);

        $targetDate = $anchorWeekStart
            ->modify(sprintf('+%d days', $this->radioDayIndexFromDayOfWeek($slot->getDayOfWeek())))
            ->modify(sprintf('+%d days', $slot->getWeekOffset() * 7));

        $startTime = $slot->getStartTime();

        if (null === $startTime) {
            return $targetDate->setTime(0, 0, 0);
        }

        return $targetDate->setTime(
            (int) $startTime->format('H'),
            (int) $startTime->format('i'),
            0
        );
    }

    private function occurrenceExistsForSlot(
        ProgrammationRuleSlot $slot,
        \DateTimeImmutable $startsAt,
        ProgrammationGridBuilder $programmationGridBuilder
    ): bool {
        $weekStart = $this->getRadioWeekStart($startsAt);
        $weekEnd = $weekStart->modify('+7 days');

        $daySegments = $programmationGridBuilder->buildForWeek($weekStart, $weekEnd);

        foreach ($daySegments as $segments) {
            foreach ($segments as $segment) {
                if (
                    ($segment['slotId'] ?? null) === $slot->getId()
                    && ($segment['startsAt'] ?? null) === $startsAt->format('Y-m-d H:i:s')
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function getRadioWeekStart(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return \App\Service\RadioWeek::start($date);
    }

    private function radioDayIndexFromDayOfWeek(?int $dayOfWeek): int
    {
        return match ($dayOfWeek) {
            2 => 0,
            3 => 1,
            4 => 2,
            5 => 3,
            6 => 4,
            7 => 5,
            1 => 6,
            default => 0,
        };
    }

    #[Route('/goto', name: 'goto', methods: ['GET'])]
    public function gotoWeek(Request $request): Response
    {
        $date = $request->query->get('date');

        if (!$date) {
            return $this->redirectToRoute('admin.grille.index_current');
        }

        try {
            $selectedDate = new \DateTimeImmutable($date);
        } catch (\Exception) {
            return $this->redirectToRoute('admin.grille.index_current');
        }

        $startOfWeek = $this->getRadioWeekStart($selectedDate);

        return $this->redirectToRoute('admin.grille.index', [
            'startOfWeek' => $startOfWeek->format('Y-m-d'),
        ]);
    }

    #[Route('/clear-reschedule', name: 'clear_reschedule', methods: ['POST'])]
    public function clearReschedule(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        GridSlotArbitrationRepository $gridSlotArbitrationRepository,
        EntityManagerInterface $em
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $originalStartsAt = $request->request->get('originalStartsAt');
        $restoreLinkedRebroadcasts = $request->request->getBoolean('restoreLinkedRebroadcasts', false);

        if (!$slotId || !$originalStartsAt) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json([
                'success' => false,
                'error' => 'Créneau invalide',
            ], 404);
        }

        try {
            $originalDate = new \DateTimeImmutable($originalStartsAt);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        $arbitration = $gridSlotArbitrationRepository->findOneActiveForOccurrence($slot, $originalDate);

        if (!$arbitration instanceof GridSlotArbitration) {
            return $this->json([
                'success' => false,
                'error' => 'Aucune exception à annuler.',
            ], 404);
        }

        if ($refusal = $this->arbitrationRefusal($originalDate, $arbitration)) {
            return $refusal;
        }

        $arbitrationsToRemove = [$arbitration];

        if ($restoreLinkedRebroadcasts) {
            $groupKey = $arbitration->getArbitrationGroupKey();

            if ($groupKey) {
                $arbitrationsToRemove = $gridSlotArbitrationRepository->findBy([
                    'arbitrationGroupKey' => $groupKey,
                ]);
            }
        }

        foreach ($arbitrationsToRemove as $item) {
            if ($item instanceof GridSlotArbitration) {
                $em->remove($item);
            }
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'restoredStartsAt' => $originalDate->format('Y-m-d H:i:s'),
            'restoredCount' => count($arbitrationsToRemove),
            'restoredLinkedRebroadcasts' => $restoreLinkedRebroadcasts,
            'targetWeekStart' => $this->getRadioWeekStart($originalDate)->format('Y-m-d'),
        ]);
    }

    private function resolveDurationMinutes(ProgrammationRuleSlot $slot, Emission $emission): int
    {
        $slotDuration = $slot->getDurationMinutes();

        if (\is_int($slotDuration) && $slotDuration > 0) {
            return $slotDuration;
        }

        $emissionDuration = $emission->getDuree();

        if (\is_int($emissionDuration) && $emissionDuration > 0) {
            return $emissionDuration;
        }

        return 15;
    }

    #[Route('/restore-occurrence', name: 'restore_occurrence', methods: ['POST'])]
    public function restoreOccurrence(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        GridSlotArbitrationRepository $gridSlotArbitrationRepository,
        EntityManagerInterface $em
    ): JsonResponse {
        $slotId = $request->request->get('slotId');
        $originalStartsAt = $request->request->get('originalStartsAt');
        $restoreLinkedRebroadcasts = $request->request->getBoolean('restoreLinkedRebroadcasts', false);

        if (!$slotId || !$originalStartsAt) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json([
                'success' => false,
                'error' => 'Créneau invalide',
            ], 404);
        }

        try {
            $originalDate = new \DateTimeImmutable($originalStartsAt);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        $arbitration = $gridSlotArbitrationRepository->findOneActiveForOccurrence($slot, $originalDate);

        if (!$arbitration instanceof GridSlotArbitration) {
            return $this->json([
                'success' => false,
                'error' => 'Aucune exception à restaurer.',
            ], 404);
        }

        if ($refusal = $this->arbitrationRefusal($originalDate)) {
            return $refusal;
        }

        $arbitrationsToRestore = [$arbitration];

        if ($restoreLinkedRebroadcasts) {
            $groupKey = $arbitration->getArbitrationGroupKey();

            if ($groupKey) {
                $arbitrationsToRestore = $gridSlotArbitrationRepository->findBy([
                    'arbitrationGroupKey' => $groupKey,
                ]);
            }
        }

        $dates = [];
        $moved = [];
        foreach ($arbitrationsToRestore as $item) {
            if (!$item instanceof GridSlotArbitration || !$item->getOriginalStartsAt()) {
                continue;
            }
            $dates[] = $item->getOriginalStartsAt();
            if ($item->isRescheduleAction() && $item->getRescheduledStartsAt()) {
                $dates[] = $item->getRescheduledStartsAt();
                $moved[] = ['slotId' => $item->getSlot()->getId(), 'startsAt' => $item->getOriginalStartsAt()];
            }
        }

        $this->synchronization->synchronize($em, $dates, static function () use ($em, $arbitrationsToRestore, $moved): void {
            if ($moved) {
                $drafts = $em->getRepository(DiffusionDraft::class)->findRegularDraftsBySlotAndStartsAtPairs($moved);
                foreach ($drafts as $draft) {
                    $draft->setPublishedDiffusion(null);
                }
            }
            foreach ($arbitrationsToRestore as $item) {
                if ($item instanceof GridSlotArbitration) {
                    $em->remove($item);
                }
            }
        });

        return $this->json([
            'success' => true,
            'restoredStartsAt' => $originalDate->format('Y-m-d H:i:s'),
            'restoredCount' => count($arbitrationsToRestore),
            'restoredLinkedRebroadcasts' => $restoreLinkedRebroadcasts,
            'targetWeekStart' => $this->getRadioWeekStart($originalDate)->format('Y-m-d'),
        ]);
    }

    #[Route('/linked-rebroadcasts', name: 'linked_rebroadcasts', methods: ['GET'])]
    public function linkedRebroadcasts(
        Request $request,
        ProgrammationRuleSlotRepository $slotRepository,
        ProgrammationGridBuilder $programmationGridBuilder
    ): JsonResponse {
        $slotId = $request->query->get('slotId');
        $startsAt = $request->query->get('startsAt');

        if (!$slotId || !$startsAt) {
            return $this->json([
                'success' => false,
                'error' => 'Paramètres manquants',
            ], 400);
        }

        $slot = $slotRepository->find($slotId);

        if (!$slot instanceof ProgrammationRuleSlot || $slot->isDeleted() || !$slot->isActive()) {
            return $this->json([
                'success' => false,
                'error' => 'Créneau invalide',
            ], 404);
        }

        try {
            $originalStartsAt = new \DateTimeImmutable($startsAt);
        } catch (\Exception) {
            return $this->json([
                'success' => false,
                'error' => 'Date invalide',
            ], 400);
        }

        if ((int) ($slot->getBroadcastRank() ?? 1) !== 1) {
            return $this->json([
                'success' => true,
                'items' => [],
            ]);
        }

        if (!$this->occurrenceExistsForSlot($slot, $originalStartsAt, $programmationGridBuilder)) {
            return $this->json([
                'success' => false,
                'error' => 'Cette occurrence n’existe pas pour ce créneau.',
            ], 400);
        }

        $rule = $slot->getRule();

        if (null === $rule || null === $rule->getId()) {
            return $this->json([
                'success' => false,
                'error' => 'Règle introuvable pour ce créneau.',
            ], 400);
        }

        $clickedWeekOffset = $slot->getWeekOffset() ?? 0;

        $anchorWeekStart = $this->getRadioWeekStart($originalStartsAt)
            ->modify(sprintf('-%d weeks', $clickedWeekOffset));

        $items = [];

        foreach ($slotRepository->findActiveByRule($rule) as $linkedSlot) {
            if (!$linkedSlot instanceof ProgrammationRuleSlot) {
                continue;
            }

            $broadcastRank = (int) ($linkedSlot->getBroadcastRank() ?? 1);

            if ($broadcastRank <= 1) {
                continue;
            }

            $linkedStartsAt = $this->buildStartsAtForLinkedSlot(
                $linkedSlot,
                $anchorWeekStart
            );

            if (!$this->occurrenceExistsForSlot($linkedSlot, $linkedStartsAt, $programmationGridBuilder)) {
                continue;
            }

            $duration = $linkedSlot->getDurationMinutes() ?? 15;

            if ($duration <= 0) {
                $duration = 15;
            }

            $items[] = [
                'slotId' => $linkedSlot->getId(),
                'broadcastRank' => $broadcastRank,
                'startsAt' => $linkedStartsAt->format('Y-m-d H:i:s'),
                'duration' => $duration,
                'label' => sprintf('Rediffusion %d', $broadcastRank - 1),
            ];
        }

        return $this->json([
            'success' => true,
            'items' => $items,
        ]);
    }

    #[Route(
        '/{startOfWeek}/unpublish',
        name: 'unpublish',
        methods: ['POST'],
        requirements: ['startOfWeek' => '\d{4}-\d{2}-\d{2}']
    )]
    public function unpublishWeek(
        string $startOfWeek,
        Request $request,
        GridUnpublicationService $gridUnpublicationService,
        GridWeekValidation $validation,
        GridWeekProtection $protection,
    ): Response {
        if (!$this->isCsrfTokenValid(
            'unpublish_grid_week_' . $startOfWeek,
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $weekStart = new \DateTimeImmutable($startOfWeek, new \DateTimeZone('Europe/Paris'));
        } catch (\Exception) {
            throw $this->createNotFoundException('Date de semaine invalide.');
        }

        try {
            $result = $validation->changeManually($weekStart, false, static function (\DateTimeImmutable $week) use ($protection, $gridUnpublicationService): array {
                $state = $protection->state($week);
                if ($state['isManuallyValidated'] && !$state['hasPublishedDiffusions']) {
                    return ['weekStart' => $week, 'unpublishedDiffusionCount' => 0, 'restoredDraftCount' => 0];
                }

                return $gridUnpublicationService->unpublishWeek($week);
            });
        } catch (\DomainException | \LogicException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('admin.grille.index', [
                'startOfWeek' => $startOfWeek,
            ]);
        }

        $this->addFlash(
            'success',
            sprintf(
                'Semaine dévalidée : %d diffusion(s) désactivée(s), %d draft(s) restauré(s).',
                $result['unpublishedDiffusionCount'],
                $result['restoredDraftCount']
            )
        );

        return $this->redirectToRoute('admin.grille.index', [
            'startOfWeek' => $result['weekStart']->format('Y-m-d'),
        ]);
    }

    private function getPlaylistWeekNumber(
        \DateTimeImmutable $radioWeekStart
    ): int {
        /*
     * Référence connue :
     * la semaine radio commençant le mardi 08/09/2026
     * correspond à la semaine playlist n°2.
     *
     * Le cycle est :
     * 1 -> 2 -> 3 -> 4 -> 1...
     */
        $referenceWeekStart = new \DateTimeImmutable('2026-09-08');
        $referencePlaylistWeek = 2;

        $daysDifference = (int) $referenceWeekStart
            ->diff($radioWeekStart)
            ->format('%r%a');

        $weeksDifference = intdiv($daysDifference, 7);

        /*
     * Double modulo pour gérer également correctement
     * les semaines antérieures à la semaine de référence.
     */
        return (
            (
                ($referencePlaylistWeek - 1 + $weeksDifference) % 4
                + 4
            ) % 4
        ) + 1;
    }
}
