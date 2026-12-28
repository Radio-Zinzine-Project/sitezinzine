# Index de recherche technique

[Accueil](README.md) · [Cartographie](files.md)

Les noms ci-dessous sont ceux du code, avec synonymes français. Les chemins sont relatifs à la racine Git. Les références ne signifient pas que chaque parcours est branché à une interface ; les limites sont décrites dans les domaines.

## Entrées

### Durée effective et réservation

[RegularSlotOccupancy](../../sitezinzine/src/Service/RegularSlotOccupancy.php) → [GridAssignmentService](../../sitezinzine/src/Service/GridAssignmentService.php) pour les affectations et [ProgrammationAssignmentSynchronizer](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php) pour les modifications de règles. Chercher `durationMinutes`, `originalStartsAt`, `slotId` et `assignmentGroupKey`. Un report déplace l’occupation tout en conservant l’origine.

### Semaines en attente

[GridWeekValidation](../../sitezinzine/src/Service/GridWeekValidation.php) → `weeksAwaitingValidation()` → [AdminController.php](../../sitezinzine/src/Controller/Admin/AdminController.php) → [index.html.twig](../../sitezinzine/templates/admin/index.html.twig). Accès `ROLE_ADMIN`, hérité par `ROLE_SUPER_ADMIN`.

- Semaine passée ou courante avec au moins un brouillon actif au statut `draft`, affecté à une émission et non annulé. La date effective tient compte des reports.
- Ni preuve active ni diffusion publiée dans la semaine. Il faut une révision manuelle positive ou une ancienne diffusion dépubliée liée au brouillon, de même groupe et de même horaire effectif.
- Les semaines futures, vides ou sans cet historique sont exclues. Un conflit laisse la ligne et le lien vers la grille visibles. Le bouton est désactivé et le serveur contrôle à nouveau les conflits. Le formulaire transmet `returnTo=dashboard`.

### Protection et mutations du parc

[GridWeekProtection](../../sitezinzine/src/Service/GridWeekProtection.php) → `isProtected()` pour la semaine d’intervention. [PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php) vérifie `weekStart` lors de la duplication et du retrait. [RegularRebroadcastPlacementService](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php) contrôle la destination datée. Voir aussi [pendingRebroadcasts.js](../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js) et [NonRegularScheduledOccurrences](../../sitezinzine/src/Service/NonRegularScheduledOccurrences.php).

### Programme courant, archives et rediffusions

`/programme?date=AAAA-MM-JJ` → [HomeController.php](../../sitezinzine/src/Controller/HomeController.php) → [PublicProgrammePeriod](../../sitezinzine/src/Service/PublicProgrammePeriod.php) → [PublicScheduleBuilder](../../sitezinzine/src/Service/PublicScheduleBuilder.php) → [programme.html.twig](../../sitezinzine/templates/home/programme.html.twig). Chercher `buildPeriod()`, `fillArchive()`, `addRebroadcasts()` et `findRebroadcastCandidatesByGroupKeys()`. Les deux lundis sont inclus. Les rediffusions publiées ultérieures doivent partager groupe et émission.

### Fiche publique et thème

[EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php) et [show.html.twig](../../sitezinzine/templates/home/show.html.twig) — suppression logique vérifiée avant le thème (404), fiche active accessible sans thème. Le programme conserve les diffusions publiées d’une émission supprimée sans lien vers sa fiche. Les réservations génériques n’affichent aucun thème.

### TinyMCE, GPL et modération

[Distribution 8.12.0, dictionnaire fr-FR et provenance](files.md#ressources-et-provenance) · [AnnonceAdminController.php](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php) pour les jetons CSRF · [AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php) pour le dernier jour de visibilité à Paris · [Tests de consolidation](files.md#consolidation-10139).

### assignmentGroupKey

**Utilisé pour :** Relier des affectations et diffusions d’une même origine, sans entité Groupe. Publication conserve la clé ; les sélections hebdomadaires ne publient pas automatiquement tout le groupe.

**Défini dans :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)

**Manipulé dans :**

- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Tests :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### DiffusionDraft

**Utilisé pour :** Affectation datée, régulière ou manuelle, conservée après publication puis réactivée à la dévalidation.

**Défini dans :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)

**Manipulé dans :**

- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Créé par :** GridAssignmentService, GridDraftController, GridRebroadcastCoverageService, ProgrammationAssignmentSynchronizer et RegularRebroadcastPlacementService. **Lu par :** repository, GridViewBuilder et services du cycle. **Transformé par :** publication et dévalidation modifient ses états, sans recréation dans ce dernier parcours.

**Tests :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### Diffusion

**Utilisé pour :** Ligne de programmation publiée ou dépubliée ; garde son identité lors du cycle de republication.

**Défini dans :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)

**Manipulé dans :**

- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)

**Tests :**

- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### ProgrammationRule

**Utilisé pour :** Définition active/non supprimée, numérotée par catégorie, avec fenêtre de validité.

**Défini dans :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)

**Manipulé dans :**

- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Tests :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleTest.php)
- [sitezinzine/tests/Form/ProgrammationRuleTypeTest.php](../../sitezinzine/tests/Form/ProgrammationRuleTypeTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### ProgrammationRuleSlot

**Utilisé pour :** Jour/heure, durée, rang et récurrence d’un créneau de règle ; pas une occurrence datée.

**Défini dans :**

- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Manipulé dans :**

- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Form/ProgrammationRuleSlotType.php](../../sitezinzine/src/Form/ProgrammationRuleSlotType.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/assets/controllers/programmation_rule_slot_controller.js](../../sitezinzine/assets/controllers/programmation_rule_slot_controller.js)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Tests :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php)
- [sitezinzine/tests/Form/ProgrammationRuleSlotTypeTest.php](../../sitezinzine/tests/Form/ProgrammationRuleSlotTypeTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### nombreDiffusion

**Utilisé pour :** Rang enregistré : 1 première diffusion, 2 rediffusion 1. Copié à la publication ; certaines actions manuelles renumérotent les drafts du groupe.

**Défini dans :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)

**Manipulé dans :**

- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### broadcastRank

**Utilisé pour :** Rang du slot et nom de donnée du rendu ; le getter du draft est un alias du nombreDiffusion.

**Défini dans :**

- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)

**Manipulé dans :**

- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)

**Tests :**

- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### validation

**Utilisé pour :** Enregistrer la décision manuelle avec [GridWeekValidation](../../sitezinzine/src/Service/GridWeekValidation.php). [GridManualValidationService](../../sitezinzine/src/Service/GridManualValidationService.php) refuse les conflits d’occupation avant publication. Voir les [semaines en attente](#semaines-en-attente).

**Défini dans :**

- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)

**Routes :** `POST /admin/grille/{startOfWeek}/publish` (`admin.grille.publish`), jeton `publish_grid_week_{date}`.

**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### dévalidation

**Utilisé pour :** Passer les Diffusion published de la semaine à unpublished et leurs drafts liés à draft ; aucun draft recréé par ce service. Une mutation structurelle peut orchestrer cette transition sur plusieurs semaines avant synchronisation. La dévalidation manuelle peut aussi lever une preuve active seule pour une semaine vide.

**Défini dans :**

- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Routes :** `POST /admin/grille/{startOfWeek}/unpublish` (`admin.grille.unpublish`), jeton `unpublish_grid_week_{date}`.

**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### publication

**Utilisé pour :** Rendre publiques les diffusions éligibles. Une republication technique ne renouvelle pas la validation manuelle. La date éditoriale `datepub` est indépendante.

**Défini dans :**

- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)

**Routes :** `POST /admin/grille/{startOfWeek}/publish` (`admin.grille.publish`), jeton `publish_grid_week_{date}`.

**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### rollback

**Utilisé pour :** Dans le métier grille : dévalidation, pas suppression SQL de la semaine. Dans les tests : rollback de transaction Doctrine. Les deux sens sont distincts.

**Défini dans :**

- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/tests/Support/DoctrineTestTrait.php](../../sitezinzine/tests/Support/DoctrineTestTrait.php)

**Manipulé dans :**

- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)

**Tests :**

- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### rediffusion

**Utilisé pour :** Occurrence de rang supérieur à 1, issue d’un slot régulier ou ajoutée manuellement.

**Défini dans :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Manipulé dans :**

- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/assets/controllers/grid/rebroadcastModal.js](../../sitezinzine/assets/controllers/grid/rebroadcastModal.js)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### rediffusion manuelle

**Utilisé pour :** Draft sans slot de type manual_rebroadcast ; partage émission/groupe et dispose d’un horaire propre.

**Défini dans :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/assets/controllers/grid/drafts.js](../../sitezinzine/assets/controllers/grid/drafts.js)
- [sitezinzine/assets/controllers/grid/sidebar.js](../../sitezinzine/assets/controllers/grid/sidebar.js)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)
- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)


**Routes :** POST `/admin/grid-drafts/rebroadcasts` ; POST `/admin/grid-drafts/regular-rebroadcasts` pour un parent régulier de rang 1 (route sans appel frontend identifié dans cet état local).

**Tests :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### rediffusion régulière

**Utilisé pour :** Draft lié au slot de rediffusion d’une règle ; dates issues de l’origine et du weekOffset. Le service de couverture n’est pas raccordé à une route actuelle.

**Défini dans :**

- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)

**Manipulé dans :**

- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Tests :**

- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### conflit

**Utilisé pour :** Distinguer les conflits structurels des règles, les chevauchements effectifs et les collisions techniques de publication. [GridConflictDetector](../../sitezinzine/src/Service/GridConflictDetector.php) enrichit aussi les deux côtés d’un conflit régulier/manuel. [conflicts.js](../../sitezinzine/assets/controllers/grid/conflicts.js) utilise les références de source et les identifiants de passage pour retrouver les cartes superposées.

**Défini dans :**

- [sitezinzine/src/Service/GridConflictDetector.php](../../sitezinzine/src/Service/GridConflictDetector.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)


**Manipulé dans :**

- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/assets/controllers/grid/conflicts.js](../../sitezinzine/assets/controllers/grid/conflicts.js)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridConflictDetectorTest.php](../../sitezinzine/tests/Service/GridConflictDetectorTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php](../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### arbitrage

**Utilisé pour :** Décision persistée sur une occurrence : annulation/reprogrammation, appliquée aux tableaux de rendu par GridOccurrenceProjectionService et relue séparément par GridPublicationService pour la sélection et la date de publication.

**Défini dans :**

- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)

**Manipulé dans :**

- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/assets/controllers/grid/arbitration.js](../../sitezinzine/assets/controllers/grid/arbitration.js)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Entity/GridSlotArbitrationTest.php](../../sitezinzine/tests/Entity/GridSlotArbitrationTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### arbitrationGroupKey

**Utilisé pour :** Regroupe des décisions d’arbitrage liées ; distinct du groupe d’affectations assignmentGroupKey.

**Défini dans :**

- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Entity/GridSlotArbitrationTest.php](../../sitezinzine/tests/Entity/GridSlotArbitrationTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### grille

**Utilisé pour :** Composition des occurrences, exceptions et affectations puis rendu Twig/Stimulus.

**Défini dans :**

- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/GridConflictDetector.php](../../sitezinzine/src/Service/GridConflictDetector.php)
- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)
- [sitezinzine/templates/admin/grille/_grid.html.twig](../../sitezinzine/templates/admin/grille/_grid.html.twig)
- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Service/GridConflictDetectorTest.php](../../sitezinzine/tests/Service/GridConflictDetectorTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### semaine

**Utilisé pour :** Intervalle du mardi à minuit inclus au mardi suivant exclu à Paris. Les publications déterminent le mode de lecture. La protection est active dès qu’il existe une validation manuelle ou une diffusion publiée.

**Défini dans :**

- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### émission

**Utilisé pour :** Contenu éditorial/audio indépendant de ses passages programmés.

**Défini dans :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Form/EmissionTypeTest.php](../../sitezinzine/tests/Form/EmissionTypeTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)

**À voir aussi :** [domaine emissions](domains/emissions.md).

### catégorie

**Utilisé pour :** Série éditoriale avec code audio, durée, éditeur et personnes associées ; caractère régulier déduit des règles actives.

**Défini dans :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/CategorieControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieControllerTest.php)
- [sitezinzine/tests/Form/CategorieTypeTest.php](../../sitezinzine/tests/Form/CategorieTypeTest.php)
- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php)

**À voir aussi :** [domaine categories](domains/categories.md).

### utilisateur

**Utilisé pour :** Compte username et rôles, vérification email puis approbation administrative, désactivation via deletedAt ; différent d’InviteOldAnimateur.

**Défini dans :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Manipulé dans :**

- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)
- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)
- [sitezinzine/src/Security/UserChecker.php](../../sitezinzine/src/Security/UserChecker.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)
- [sitezinzine/tests/Controller/RegistrationControllerTest.php](../../sitezinzine/tests/Controller/RegistrationControllerTest.php)
- [sitezinzine/tests/Entity/UserTest.php](../../sitezinzine/tests/Entity/UserTest.php)
- [sitezinzine/tests/Functional/AdminUserWorkflowTest.php](../../sitezinzine/tests/Functional/AdminUserWorkflowTest.php)
- [sitezinzine/tests/Functional/RegistrationWorkflowTest.php](../../sitezinzine/tests/Functional/RegistrationWorkflowTest.php)
- [sitezinzine/tests/Repository/UserRepositoryTest.php](../../sitezinzine/tests/Repository/UserRepositoryTest.php)
- [sitezinzine/tests/Security/UserCheckerTest.php](../../sitezinzine/tests/Security/UserCheckerTest.php)
- [sitezinzine/tests/Functional/ProfileWorkflowTest.php](../../sitezinzine/tests/Functional/ProfileWorkflowTest.php)


**À voir aussi :** [domaine users-security](domains/users-security.md).

### autorisation

**Utilisé pour :** Conditions du firewall, rôles hérités, attributs IsGranted et contrôles locaux d’action. Une UI readonly ne protège pas seule une route.

**Défini dans :**

- [sitezinzine/config/packages/security.yaml](../../sitezinzine/config/packages/security.yaml)

**Manipulé dans :**

- [sitezinzine/src/Security/AccessDeniedHandler.php](../../sitezinzine/src/Security/AccessDeniedHandler.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/tests/Functional/AuthorizationTest.php](../../sitezinzine/tests/Functional/AuthorizationTest.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)
- [sitezinzine/tests/Functional/AdminUserWorkflowTest.php](../../sitezinzine/tests/Functional/AdminUserWorkflowTest.php)
- [sitezinzine/tests/Functional/RegistrationWorkflowTest.php](../../sitezinzine/tests/Functional/RegistrationWorkflowTest.php)
- [sitezinzine/tests/Security/AccessDeniedHandlerTest.php](../../sitezinzine/tests/Security/AccessDeniedHandlerTest.php)

**À voir aussi :** [domaine users-security](domains/users-security.md).

### publishedDiffusion

**Utilisé pour :** Lien du draft vers sa Diffusion, conservé à la dévalidation pour réutiliser la même ligne à la republication.

**Défini dans :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)

**Manipulé dans :**

- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)

**Tests :**

- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### weekOffset

**Utilisé pour :** Décalage en semaines du slot par rapport à la semaine radio de l’origine.

**Défini dans :**

- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Manipulé dans :**

- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Tests :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)


**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### sidebar

**Utilisé pour :** Panneau de sélection et groupe chargé via le draftId ; ce panneau n’est pas une table persistée.

**Défini dans :**

- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)

**Manipulé dans :**

- [sitezinzine/assets/controllers/grid/sidebar.js](../../sitezinzine/assets/controllers/grid/sidebar.js)
- [sitezinzine/assets/controllers/grid/emissions.js](../../sitezinzine/assets/controllers/grid/emissions.js)
- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)

**À voir aussi :** [domaine grid](domains/grid.md) · [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft).

### MP3

**Utilisé pour :** Téléversement, tags et rangement par code/année, avec URL persistée sur l’émission.

**Défini dans :**

- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)

**Manipulé dans :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/config/packages/vich_uploader.yaml](../../sitezinzine/config/packages/vich_uploader.yaml)

**Tests :**

- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Entity/CategorieTagImageTest.php](../../sitezinzine/tests/Entity/CategorieTagImageTest.php)
- [sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php](../../sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)

**À voir aussi :** [domaine emissions](domains/emissions.md).

### isApproved

**Utilisé pour :** Approbation administrative indépendante de la confirmation email ; condition de connexion.

**Défini dans :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Manipulé dans :**

- [sitezinzine/src/Security/UserChecker.php](../../sitezinzine/src/Security/UserChecker.php)
- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)
- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)
- [sitezinzine/tests/Controller/RegistrationControllerTest.php](../../sitezinzine/tests/Controller/RegistrationControllerTest.php)
- [sitezinzine/tests/Entity/UserTest.php](../../sitezinzine/tests/Entity/UserTest.php)
- [sitezinzine/tests/Functional/AdminUserWorkflowTest.php](../../sitezinzine/tests/Functional/AdminUserWorkflowTest.php)
- [sitezinzine/tests/Functional/RegistrationWorkflowTest.php](../../sitezinzine/tests/Functional/RegistrationWorkflowTest.php)

**À voir aussi :** [domaine users-security](domains/users-security.md).

### related_emissions

**Utilisé pour :** LiveComponent de thèmes et pagination ; sélection unique et page remise à 1 au changement de thème.

**Défini dans :**

- [sitezinzine/src/Twig/Components/RelatedEmissions.php](../../sitezinzine/src/Twig/Components/RelatedEmissions.php)

**Manipulé dans :**

- [sitezinzine/templates/components/related_emissions.html.twig](../../sitezinzine/templates/components/related_emissions.html.twig)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/assets/bootstrap.js](../../sitezinzine/assets/bootstrap.js)

**Tests :**

- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php](../../sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php)

**À voir aussi :** [domaine public-site](domains/public-site.md).

### PendingRebroadcast

**Utilisé pour :** Parc sans horaire ; émission et assignmentGroupKey, plusieurs occurrences possibles par groupe. Population à la publication pour groupes non rule_, seuil et exclusions par couple émission/groupe ; réguliers alimentés à l’affectation uniquement selon option de la règle non supprimée. DELETE conserve dismissed ; placement consomme physiquement une occurrence.

**Route / contrôleur :** GET index, POST /{id}/duplicate et /{id}/place, DELETE /{id} dans [PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php). Aucune création directe POST à la racine.

**Services / persistance :** [PendingRebroadcastPopulatorInterface.php](../../sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php), [PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php), [RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php), [PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php), [PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php).

**Interface :** [index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig) → [pendingRebroadcasts.js](../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js) → grid_controller.js / dragDrop.js ; aucun FormType dédié.

**Tests :** [PendingRebroadcastServiceTest.php](../../sitezinzine/tests/Service/PendingRebroadcastServiceTest.php), [RegularRebroadcastPlacementServiceTest.php](../../sitezinzine/tests/Service/RegularRebroadcastPlacementServiceTest.php), [PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php), [PendingRebroadcastRepositoryTest.php](../../sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php), GridPublicationServiceTest et [pendingRebroadcasts.test.js](../../sitezinzine/tests/js/controllers/grid/pendingRebroadcasts.test.js) sous jsdom ; pas de navigateur natif.

**À voir aussi :** [contrat frontend](domains/grid.md#contrat-json-et-frontend-du-parc), [population et borne exacte](domains/grid.md#alimentation-automatique-à-la-publication), [retours structurels](domains/grid.md#synchronisation-et-gel-historique).

### conflit structurel / activation de règle

**Utilisé pour :** Diagnostic des cycles de slots et garde de réactivation ; désactivation automatique pour conflit distincte de la désactivation explicite.

**Défini / manipulé dans :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)

**Tests :**

- [sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php](../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/grid.md#diagnostic-structurel).

### mutation structurelle / synchronisation

**Utilisé pour :** Prévalidation de toutes les semaines impactées, dévalidation transactionnelle puis synchronisation ou invalidation des groupes.

**Défini / manipulé dans :**

- [sitezinzine/src/Service/ProgrammationRuleMutationInterface.php](../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)

**Tests :**

- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/grid.md#orchestration-transactionnelle).

### groupe historique / gel

**Utilisé pour :** Groupe dont le plus ancien horaire de Diffusion actuellement published est strictement passé ; écarté des mutations structurelles.

**Défini / manipulé dans :**

- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Tests :**

- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/grid.md#synchronisation-et-gel-historique).

### purge de groupe / retour au Parc

**Utilisé pour :** Disparition de l’origine ou invalidation explicite : retrait des drafts et Pending du groupe modifiable. Retrait d’une rediffusion incohérente : nouveau Pending. Aucune commande générale de purge des Diffusion orphelines identifiée.

**Défini / manipulé dans :**

- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)

**Tests :**

- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/grid.md#synchronisation-et-gel-historique).

### placement / chevauchement

**Utilisé pour :** [GridPlacementConflictService](../../sitezinzine/src/Service/GridPlacementConflictService.php) applique les occupations régulières après projection des arbitrages et contrôle les brouillons bloquants avec exclusion du passage déplacé.

**Défini / manipulé dans :**

- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/GridDraftOverlapService.php](../../sitezinzine/src/Service/GridDraftOverlapService.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)

**Tests :**

- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/grid.md#parc-à-rediffusion).

### désactivation de compte / deletedAt

**Utilisé pour :** DELETE admin.user.delete appelle deactivate(), conserve les associations et bloque la connexion via UserChecker. reactivate() est une méthode d’entité sans route dédiée.

**Défini / manipulé dans :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/src/Security/UserChecker.php](../../sitezinzine/src/Security/UserChecker.php)

**Tests :**

- [sitezinzine/tests/Entity/UserTest.php](../../sitezinzine/tests/Entity/UserTest.php)
- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)
- [sitezinzine/tests/Security/UserCheckerTest.php](../../sitezinzine/tests/Security/UserCheckerTest.php)
- [sitezinzine/tests/Functional/AdminUserWorkflowTest.php](../../sitezinzine/tests/Functional/AdminUserWorkflowTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/users-security.md#administration-des-rôles-et-profil).

### renvoi de confirmation / rate limiter

**Utilisé pour :** GET|POST /verify/email/resend ; CSRF puis limiteur IP+username, 3 demandes/15 minutes ; réponse neutre. Signature email valable 24 h.

**Défini / manipulé dans :**

- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)

**Tests :**

- [sitezinzine/tests/Controller/RegistrationControllerTest.php](../../sitezinzine/tests/Controller/RegistrationControllerTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/users-security.md#inscription-et-première-connexion).

### pendingEmail / changement d’adresse

**Utilisé pour :** L’adresse actuelle reste vérifiée pendant l’attente ; confirmation de l’adresse exacte sous authentification complète avant promotion.

**Défini / manipulé dans :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)
- [sitezinzine/src/Form/ProfileType.php](../../sitezinzine/src/Form/ProfileType.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Tests :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)
- [sitezinzine/tests/Functional/ProfileWorkflowTest.php](../../sitezinzine/tests/Functional/ProfileWorkflowTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/users-security.md#administration-des-rôles-et-profil).

### mot de passe / changement et réinitialisation

**Utilisé pour :** Profil connecté : ancien mot de passe vérifié puis nouveau répété. Oubli : jeton persistant valable 1 h, anciens jetons invalidés et token consommé après usage.

**Défini / manipulé dans :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)
- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)
- [sitezinzine/src/Form/ChangePasswordType.php](../../sitezinzine/src/Form/ChangePasswordType.php)
- [sitezinzine/src/Form/ForgotPasswordRequestType.php](../../sitezinzine/src/Form/ForgotPasswordRequestType.php)
- [sitezinzine/src/Form/ResetPasswordType.php](../../sitezinzine/src/Form/ResetPasswordType.php)
- [sitezinzine/src/Entity/PasswordResetToken.php](../../sitezinzine/src/Entity/PasswordResetToken.php)

**Tests :**

- [sitezinzine/tests/Form/ChangePasswordTypeTest.php](../../sitezinzine/tests/Form/ChangePasswordTypeTest.php)
- [sitezinzine/tests/Functional/ProfileWorkflowTest.php](../../sitezinzine/tests/Functional/ProfileWorkflowTest.php)
- [sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php](../../sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php)
- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)

**À voir aussi :** [Flux et limites du domaine](domains/users-security.md#administration-des-rôles-et-profil).

### conflictStates / conflictsBySlotId / badges de conflit

**Utilisé pour :** Retrouver exactement l’origine d’un badge de conflit ou sa différence entre listing et détail.

- Listing : [ProgrammationRuleController::index()](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php) → `hasRuleStructuralConflicts()` → `conflictStates` → [Twig des règles](../../sitezinzine/templates/admin/programmationRule/index.html.twig). Seules les règles inactives sont diagnostiquées.
- Détail : [ProgrammationRuleSlotController::index()](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php) → `findRuleStructuralConflicts()` → `conflictsBySlotId` → [Twig des créneaux](../../sitezinzine/templates/admin/programmationRuleSlot/index.html.twig). Diagnostic même si règle active.
- Moteur commun : [ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php) ; aucun recalcul JavaScript.

**À voir aussi :** [Comparaison et tests précis](domains/grid.md#affichage-des-conflits-sur-les-deux-écrans).

### frontend du Parc / contrat JSON

**Utilisé pour :** Retrouver le panneau actuel, les routes JSON et les actions de chargement, recherche, duplication, suppression et placement.

**À voir aussi :** [Contrat du Parc](domains/grid.md#contrat-json-et-frontend-du-parc) et [PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php). Interface : [admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig) → [grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js) → [grid/pendingRebroadcasts.js](../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js), avec sidebar.js et dragDrop.js.

### findAllForPool / liste du Parc

**Utilisé pour :** GET `/admin/pending-rebroadcasts` → PendingRebroadcastController::index() → [PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php), jointures émission/catégorie et tri création/ID. [Contrat JSON et frontend](domains/grid.md#contrat-json-et-frontend-du-parc). PendingRebroadcastControllerTest vérifie le GET, les lignes unpublished et les futurs drafts sans doublon. previousDiffusions inclut ces deux sources ; voir le contrat du Parc.

### PublicDailyScheduleBuilder / empty_regular / playlist_day / playlist_night

**Utilisé pour :** Accueil → [HomeController.php](../../sitezinzine/src/Controller/HomeController.php) → [PublicDailyScheduleBuilder.php](../../sitezinzine/src/Service/PublicDailyScheduleBuilder.php) → [PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php) → occurrences projetées et `findPublishedByWeek()` ; cartes et playlists virtuelles dans [ondes.html.twig](../../sitezinzine/templates/partials/ondes.html.twig), [carousel_controller.js](../../sitezinzine/assets/controllers/carousel_controller.js). [Flux et règles](domains/public-site.md#flux-du-programme).

**Tests :** [PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php), [PublicDailyScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php), sans exécuter le JS ; carousel_controller.test.js teste séparément l’intégration avec Glide simulé.

### SiteImage / images du site

**Utilisé pour :** Images configurables des playlists ; [SiteImageController.php](../../sitezinzine/src/Controller/Admin/SiteImageController.php) → [SiteImageType.php](../../sitezinzine/src/Form/SiteImageType.php) → [SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php) / [SiteImageRepository.php](../../sitezinzine/src/Repository/SiteImageRepository.php), mapping Vich `site_images` ; [workflow, permissions et tests](domains/editorial.md#images-configurables-du-site).

### public_only / catégories de recherche publique

**Utilisé pour :** Option de [EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php), activée par EmissionShowController::search(), false par défaut ; catégorie avec émission non supprimée et URL audio non vide. [Visibilité](domains/emissions.md#recherche-et-visibilité), [EmissionSearchTypeTest.php](../../sitezinzine/tests/Form/EmissionSearchTypeTest.php).

### findOriginSlot / conflits de rediffusions

**Utilisé pour :** Branche de [ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php) comparant les origines mensuelles de deux rediffusions ; priorité préalable aux cycles de deux slots eux-mêmes mensuels. Sinon parités propres des rediffusions hebdomadaires ; [matrice complète](domains/grid.md#diagnostic-structurel), [comparaison listing/détail](domains/grid.md#affichage-des-conflits-sur-les-deux-écrans).

### playlistWeek / isAix / impression de grille

**Utilisé pour :** `GrilleController::getPlaylistWeekNumber()` (cycle de quatre semaines) et marqueur éditeur de catégorie ID 2 dans GridViewBuilder → [print.html.twig](../../sitezinzine/templates/admin/grille/print.html.twig). [Domaine grille](domains/grid.md).

### publication effective / applyWeekPublication / déplacement inter-semaines

`GrilleController::publishWeek()` → `GridManualValidationService::validateWeek()` → `GridWeekValidation::changeManually()` → contrôle des conflits → `GridPublicationService::publishWeek()`. La sélection effective exclut les annulations et retrouve les brouillons déplacés par leur origine.

[GridViewBuilder](../../sitezinzine/src/Service/GridViewBuilder.php) → `prepareOccupations()` → projection, hydratation, détection. En lecture publiée, `matchPublishedDiffusions()` vérifie origine et horaire effectif pour un lien régulier unique. Le rapprochement par horaire seul est réservé aux publications sans brouillon et aux correspondances non ambiguës.

### remplacement d’affectation / republication transactionnelle

`GridAssignmentService::assign()` et `remove()` → [GridWeekSynchronization](../../sitezinzine/src/Service/GridWeekSynchronization.php) → `unpublishAffected()` → écriture et flush → `republishAfterFlush()`. Une semaine protégée sans conflit conserve la validation et sa révision. Un conflit effectif entraîne `revokeForConflict()` sans incrément. Une collision technique bloquante provoque un rollback.

### previousDiffusions / rangs du Parc / dismiss

PendingRebroadcastController::index() fusionne Diffusion tous statuts + drafts actifs non liés, sans borne temporelle. RegularRebroadcastPlacementService réserve max(rangs réguliers, manual_special initial, Diffusion currently published), conserve les rangs des drafts manuels liés et numérote les autres. [Parc](domains/grid.md#parc-à-rediffusion). Les modales de stratégie utilisent week/custom/cancel ; Retour/Escape/backdrop=dismiss, donc abandon de l’action. [JS et tests](domains/grid.md#tests-javascript-et-interactions-actuelles).

### hasAdditionalRebroadcast / affectation exceptionnelle / dismissed

ProgrammationRule → ProgrammationRuleType → programmationRule/_form.html.twig ; GridAssignmentService::assign() autorise le Pending uniquement si règle non supprimée et option activée, conserve les exclusions par émission/groupe. PendingRebroadcastController::delete() appelle dismiss(), pas remove(). PendingRebroadcastService::restoreToPoolIfEligible() réemploie pending et donne priorité à dismissed. [Flux exact](domains/grid.md#alimentation-lors-de-laffectation-régulière-et-retours).

### non_regular_emission / pending_rebroadcast / Parc mixte

PendingRebroadcastController::index() → PendingRebroadcastRepository::findAllForPool() + EmissionRepository::findRecentNonRegularEmissionsForPool(). Cartes calculées non régulières récentes sans Pending à la lecture ; premier placement éligible crée un Pending dans la transaction du draft ; source drag pool/manual_special, boutons désactivés, placement par GridDraftController::createManual(). Pending persisté : source pending-rebroadcast et route /{id}/place. [Contrat UI/API et tests](domains/grid.md#contrat-json-et-frontend-du-parc).

### Émissions à diffuser / Pending immédiat / suppression première diffusion manuelle

GridDraftController::createManual() → éligibilité EmissionRepository avant création → transaction draft rang1 + groupe manual_{id} + PendingRebroadcastService::createForGroup(). RegularRebroadcastPlacementService réserve le rang du manual_special avant de numéroter les rediffusions. GridDraftController::delete(single) sur special/live rang1 sans régulier supprime tout le groupe manuel et ses Pending persistés. findAllForPool() affiche tous les Pending actifs, y compris rule_, et masque dismissed ; previousDiffusions est limité au couple émission/groupe, avec traitement du lien vers une autre émission. [Flux et tests actuels](domains/grid.md#premier-placement-non-régulier-et-suppression-du-groupe-manuel).

### diffusionHistory / playCount / tooltips sidebar / rangs liés

[Navigation actuelle](domains/grid.md#numérotation-synchronisée-sidebar-et-impressions--navigation-actuelle) : historique global published par émission (limite6 détails), différent de previousDiffusions par groupe ; compteurs LEFT JOIN published ; rangs manuels synchronisés avec Diffusion liée ; restauration gridSpecialCategoryId ; impression grise et Aix.

### annulation affectée / keep / cancel / restauration

GrilleController::cancelOccurrence() → transaction → GridAssignmentService::removeCancelledOccurrenceInCurrentUnitOfWork() ; rangs concrets compactés, slots inchangés, Diffusion annulées conservées unpublished, dismissed conservés. [Workflow et tests](domains/grid.md#annulation-affectée--retrait-atomique-et-restauration-vide).

### weekStart / visibilité du Parc / RadioWeek

PendingRebroadcastController::index() → RegularPendingVisibility::filter() → RadioWeek::start(). Repositories chargés en lot ; semaine affichée suivant la dernière régulière effective ; repli historique si données ambiguës. [Parcours et exceptions](domains/grid.md#visibilité-selon-la-semaine-affichée-et-chargement-groupé).

### consultation du groupe / identité Draft et Diffusion

GridDraftController::group() ou GridDiffusionGroupController::group() → GridGroupConsultation::consult() → sidebar.js ; distinct du tooltip du Pending filtré par émission. [Parcours](domains/grid.md#consultation-du-groupe-depuis-un-post-it).

### remplacement MP3 / reprise d’incident

EmissionController::edit() → Mp3Replacement::replace()/reprocess() → Mp3Processor::prepare()/publish() ; Mp3UploadGuard bloque l’upload Vich brut ; Mp3IncidentReporter rapporte les échecs et décide du message de reprise. [Domaine émissions](domains/emissions.md#mp3-et-images), fiches des composants et tests Mp3* dans files.md. Aucun export studio n’est branché à la publication de grille.
