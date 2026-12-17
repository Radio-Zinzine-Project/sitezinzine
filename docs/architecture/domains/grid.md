# Grille de programmation

[Accueil](../README.md) · [Cartographie](../files.md) · [Dictionnaire](../search-index.md)

Chemins relatifs à la racine Git. Analyse du code local du 4 novembre 2026, y compris les tests présents localement hors de l’inventaire Git. Ce document décrit les instructions exécutées, pas seulement les commentaires du code.

## Navigation par workflow

Les noms ci-dessous renvoient aux fichiers liés dans les sections détaillées ; les [fiches de fichiers](../files.md) donnent les routes complètes, méthodes et dépendances statiques. « Aucun » signifie absent du parcours lu, pas fonctionnalité supposée.

| Fonctionnalité / entrée | Chaîne serveur | Formulaire → Twig → JavaScript | Tests et règles |
| --- | --- | --- | --- |
| Liste des règles : `admin_programmationRule_index` → ProgrammationRuleController::index() | ProgrammationRuleRepository::findAllNotDeleted() → ProgrammationRuleConflictChecker → ProgrammationRuleSlotRepository → ProgrammationRule/Slot | Aucun formulaire de lecture → `admin/programmationRule/index.html.twig` ; transitions par formulaires HTML POST, aucun calcul Stimulus | [Comparaison des deux écrans](#affichage-des-conflits-sur-les-deux-écrans) |
| Créneaux d’une règle : `admin_programmationRuleSlot_index` → ProgrammationRuleSlotController::index() | ProgrammationRuleRepository::find() + ProgrammationRuleSlotRepository::findNotDeletedByRule() → checker → paires de slots | Aucun formulaire de lecture → `admin/programmationRuleSlot/index.html.twig` ; conflit rendu côté serveur | [Comparaison des deux écrans](#affichage-des-conflits-sur-les-deux-écrans) |
| Créer/modifier une règle ou un slot | Contrôleurs Rule/Slot → checker selon action → ProgrammationRuleMutationInterface → MutationService → UnpublicationService + AssignmentSynchronizer → repositories Draft/Diffusion/Pending | ProgrammationRuleType / ProgrammationRuleSlotType → dossiers `admin/programmationRule/` et `admin/programmationRuleSlot/` (`create`, `edit`, `_form`) → `programmation_rule_slot_controller.js` pour champs de récurrence | [Table des mutations](#entrées-de-mutation-et-prévisualisations) |
| Afficher la grille : GrilleController::renderGrid() | GridViewBuilder::build() → ProgrammationGridBuilder → projection → GridConflictDetector → repositories Draft/Diffusion/Arbitration → entités correspondantes | Aucun FormType de grille → `admin/grille/index.html.twig`, `_grid.html.twig` → `grid_controller.js`, modules `grid/*` | [Construction](#construction-projection-et-hydratation), [modes](#semaine-draft-et-semaine-affichée-comme-validée), GridViewBuilderTest |
| Affecter / retirer : `/admin/grille/assign`, `/remove` | GrilleController → GridAssignmentService → GridUnpublicationService + GridPublicationService ; repositories Draft/Pending/Arbitration/Diffusion → Draft/Emission/Slot/Pending | POST depuis `grid/emissions.js`, sélection dans sidebar Twig ; pas de FormType | [Affectation](#affecter-une-émission-régulière), GridAssignmentServiceTest |
| Publier / dévalider : `admin.grille.publish`, `admin.grille.unpublish` | GrilleController → GridPublicationService / GridUnpublicationService → repositories Draft/Diffusion/Arbitration → Draft ↔ Diffusion | Formulaires POST et CSRF dans `admin/grille/index.html.twig` ; conversion côté PHP | [Cycle et tests](#flux-draft---diffusion---draft) |
| Parc : `admin.pending_rebroadcast.*` | PendingRebroadcastController → RegularRebroadcastPlacementService → GridPlacementConflictService → repositories Pending/Draft/Arbitration/Rule → Pending, Draft, Emission, occurrences | Aucun FormType → panneau dans `admin/grille/index.html.twig` → `grid_controller.js`, `grid/pendingRebroadcasts.js`, `grid/sidebar.js`, `grid/dragDrop.js` | [Contrat frontend](#contrat-json-et-frontend-du-parc), PendingRebroadcastControllerTest |
| Annuler / déplacer / restaurer une occurrence | GrilleController → transaction + GridAssignmentService::removeCancelledOccurrenceInCurrentUnitOfWork() + GridSlotArbitration ; projection par GridOccurrenceProjectionService puis GridConflictDetector | Sidebar et `grid/arbitration.js`, `grid/rebroadcastModal.js`, `grid/conflicts.js` ; pas de FormType | [Arbitrages](#déplacements-suppressions-et-arbitrages), GrilleControllerTest, GridOccurrenceProjectionServiceTest, GridConflictDetectorTest |

## Repères du modèle

| Fichier | Responsabilité et relations |
| --- | --- |
| [ProgrammationRule.php](../../../sitezinzine/src/Entity/ProgrammationRule.php) | Règle d’une catégorie ; numéro unique dans la catégorie, dates de validité, activation et suppression logique ; collection de slots. |
| [ProgrammationRuleSlot.php](../../../sitezinzine/src/Entity/ProgrammationRuleSlot.php) | Définition récurrente : jour ISO, heure, durée, `broadcastRank`, `weekOffset`, hebdomadaire/mensuel, occurrence mensuelle, intervalle et parité. Ce n’est pas une diffusion datée. |
| [DiffusionDraft.php](../../../sitezinzine/src/Entity/DiffusionDraft.php) | Émission affectée à une date ; slot facultatif ; durée, rang, groupe, état de publication et lien vers une Diffusion. |
| [Diffusion.php](../../../sitezinzine/src/Entity/Diffusion.php) | Ligne de diffusion avec état `published` ou `unpublished`, sans relation directe au slot. |
| [GridSlotArbitration.php](../../../sitezinzine/src/Entity/GridSlotArbitration.php) | Exception sur l’occurrence d’un slot : dates originales/destination, type, action, statut et groupe d’arbitrage. |
| [Emission.php](../../../sitezinzine/src/Entity/Emission.php) | Contenu diffusé ; durée de repli, catégorie, personnes et données audio. |

La semaine radio commence **mardi à 00:00** et finit au mardi suivant, borne exclusive. Le lundi appartient à la semaine précédente. Les grilles utilisent sept jours et des cellules de quinze minutes ; la durée effective d’un élément peut dépasser une cellule.

`DiffusionDraft` possède quatre types : `regular`, `manual_rebroadcast`, `manual_special`, `manual_live`. Ses états `draft`, `published`, `cancelled` et son `deletedAt` sont distincts. L’unicité SQL porte sur `(slot_id, horaire_diffusion)` ; les drafts manuels sans slot ne constituent pas une unicité globale par horaire. `setSchedule()` fixe début, durée et fin ensemble ; les setters isolés contrôlent l’ordre des dates.

`nombreDiffusion` est le rang stocké sur Draft/Diffusion : 1 = première diffusion, 2 = première rediffusion. `broadcastRank` est le rang du slot et un nom de donnée d’affichage ; le getter homonyme du draft renvoie `nombreDiffusion`. Il ne s’agit pas d’un compteur automatiquement recalculé depuis toutes les diffusions historiques d’une émission.

## Construction, projection et hydratation

Entrée HTTP : `GET /admin/grille` ou `GET /admin/grille/{startOfWeek}`, dans [GrilleController.php](../../../sitezinzine/src/Controller/Admin/GrilleController.php), sous `ROLE_ADMIN`.

```mermaid
flowchart TD
    A[GrilleController renderGrid] --> B[GridViewBuilder build]
    B --> C[ProgrammationGridBuilder buildForWeek]
    C --> D[GridOccurrenceProjectionService applyForWeek]
    D --> E[GridConflictDetector detectForWeek]
    E --> F{Au moins une Diffusion published dans la semaine ?}
    F -->|Non| G[Hydratation depuis les drafts]
    F -->|Oui| H[Hydratation depuis les diffusions]
    G --> I[index.html.twig et _grid.html.twig]
    H --> I
    I --> J[grid_controller.js et modules grid]
```

1. [ProgrammationGridBuilder.php](../../../sitezinzine/src/Service/ProgrammationGridBuilder.php) charge les règles via [ProgrammationRuleRepository.php](../../../sitezinzine/src/Repository/ProgrammationRuleRepository.php), puis écarte règles/slots inactifs ou supprimés. Il cherche les occurrences de rang 1 autour de la semaine sur une fenêtre ±8 semaines. Les rediffusions sont calculées à partir de ces occurrences avec le jour, l’heure et le `weekOffset` des slots de rediffusion. Les fenêtres de validité, la parité de semaine radio et la récurrence mensuelle interviennent dans la génération des premières occurrences. Chaque segment reçoit notamment `firstBroadcastStartsAt`.
2. [GridOccurrenceProjectionService.php](../../../sitezinzine/src/Service/GridOccurrenceProjectionService.php) consulte [GridSlotArbitrationRepository.php](../../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php). Une annulation rend l’origine non bloquante ; une reprogrammation conserve une origine fantôme et ajoute la destination. Les arbitrages venant d’une autre semaine peuvent produire un segment de destination même sans segment original dans la semaine affichée. Le repository exclut les décisions de statut `cancelled`, pas uniquement les décisions non résolues.
3. [GridConflictDetector.php](../../../sitezinzine/src/Service/GridConflictDetector.php) recalcule les conflits après projection. Chevauchement : `débutA < finB && finA > débutB`. Types : même slot, même règle, autres règles ou multiple ; sévérités partial/contained/total. Les segments non bloquants sont ignorés. Cette détection travaille par jour pour `detectForWeek()` ; ne pas lui attribuer une garantie générale de détection entre segments rangés sur deux jours différents.
4. [GridViewBuilder.php](../../../sitezinzine/src/Service/GridViewBuilder.php) rattache les drafts réguliers par `(slot, originalStartsAt)` et les manuels par jour. Il recherche aussi les drafts d’origine d’occurrences déplacées depuis une autre semaine. En mode draft, les fantômes recouverts par un draft manuel sont masqués par hideCoveredGhostSegments(). En mode diffusion, hydrateDiffusionGrid() peut rattacher un ghost recouvert à un segment effectif affecté via hasCoveredGhost/coveredGhost avant de retirer sa carte séparée ; sans recouvrement, il reste présent. GridViewBuilderTest vérifie ces deux cas.

**Deux résolutions distinctes :** GridOccurrenceProjectionService projette les tableaux de rendu sans modifier les horaires des drafts. GridPublicationService n’appelle pas ce service ; `resolveEffectivePublishableDrafts()` relit lui-même les arbitrages pour publier à l’horaire effectif, ignorer les annulations et transférer la sélection vers la semaine de destination. Voir [sélection de publication](#1-route-contrôle-daccès-et-sélection).

## Affecter une émission régulière

`GET /admin/grille/candidates` → [GrilleController::candidates()](../../../sitezinzine/src/Controller/Admin/GrilleController.php) → [EmissionRepository::findGridCandidatesByCategory()](../../../sitezinzine/src/Repository/EmissionRepository.php). Paramètres : slotId, startsAt, recherche, extended et catégorie. L’affectation part du rang 1 ; le contrôleur applique les restrictions de candidats et peut réinsérer une fiche automatique.

`POST /admin/grille/assign` → `GrilleController::assign()` → [GridAssignmentService::assign()](../../../sitezinzine/src/Service/GridAssignmentService.php). Pas de FormType ; [grid/emissions.js](../../../sitezinzine/assets/controllers/grid/emissions.js) transmet le formulaire HTTP et recharge si propagated=true.

| Étape | Code / effet |
| --- | --- |
| Identité | Règle obligatoire et slot de rang 1 ; clé `rule_{ruleId}_origin_{Ymd_Hi}` depuis selectedDate. Tous les slots actifs non supprimés de la règle sont traités. |
| Dates/rangs/durée | `computeStartsAtFromAnchor()` : semaine radio de l’origine + jour radio + weekOffset ; upsert via `DiffusionDraftRepository::findOneRegularIncludingDeletedBySlotAndHoraire()` ; restauration du draft supprimé logiquement ou création ; rang du slot, durée slot positive → émission positive, sinon exception, même émission/clé pour tous. |
| Semaines impactées | `getAffectedRadioWeeks()` : semaine d’origine et destination d’un arbitrage actif reschedule via `GridSlotArbitrationRepository::findOneActiveForOccurrence()`, dédupliquées et triées. |
| Prévalidation dans la transaction | `GridUnpublicationService::previewWeek()` sur toutes les semaines ; publishedDiffusionCount=0 : ignorer ; sinon canUnpublish requis, avant toute dévalidation. |
| Écriture | `applyWeekUnpublication()` sur les seules semaines initialement publiées → upsert des drafts → flush pour les requêtes de preview. |
| Republication | Pour ces mêmes semaines : `GridPublicationService::previewWeekPublication()` ; conflit bloquant : exception/rollback ; canPublish=false : rester dévalidée ; sinon `applyWeekPublication()`. Les semaines initialement draft ne sont pas publiées. |

Cette transaction **réutilise** les liens Draft → Diffusion et peut republier tout le contenu d’une semaine concernée, pas seulement le groupe remplacé. Le service ne réexécute pas toutes les conditions de récurrence du générateur ; les dates des drafts restent les origines, les arbitrages servent à sélectionner les semaines et les horaires effectifs lors de la republication. L’upsert ne réinitialise pas seul le statut ; la dévalidation préalable le fait pour les lignes liées retenues.

`POST /admin/grille/remove` → `GridAssignmentService::remove()` : charge le groupe entier (ou le draft seul sans clé), puis collecte les semaines d’origine, de destination d’arbitrage et celles des Diffusion liées. Même prévalidation/dévalidation transactionnelle, suppression physique des drafts et Pending actifs du groupe (dismissed conservés), flush, puis republication des **autres** éléments des seules semaines initialement publiées. Si plus aucun élément publiable : semaine dévalidée. Les Diffusion retirées restent en base unpublished. Sans groupe, le draft est supprimé mais retour false ; sans draft trouvé : false sans mutation.

Ce parcours d’affectation/retrait n’appelle pas `ProgrammationRuleMutationService::isHistoricalGroup()` : ne pas lui attribuer le gel des mutations structurelles. Il conserve les arbitrages existants. La population du Parc est appelée par les republications réussies, au même titre que par le bouton de publication.

Tests avec persistance : [Integration/GridAssignmentServiceTest.php](../../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php), notamment `testAssignRepublishesPublishedRebroadcastWithoutPublishingDraftWeek()`, `testRemoveRepublishesOtherDiffusionsInSameWeek()`, `testRemoveUnpublishesRescheduledRebroadcastInAnotherWeek()`, `testAssignRollsBackAcrossMultipleWeeksWhenRepublicationFails()` et `testRemovePreservesDismissedPendingAndDeletesActivePendingForAssignedGroup()`. Les assertions couvrent identité/rangs, semaines mixtes, réemploi des Diffusion et rollback. La suite d’intégration est l’entrée actuelle pour ce service.

## Directs et programmations ponctuelles

[LiveEmissionCreator.php](../../../sitezinzine/src/Service/LiveEmissionCreator.php) crée des fiches automatiques à compléter, en reprenant catégorie, éditeur et personnes de la catégorie. Le thème par défaut est l’ID 15. Le service persiste et flush lui-même la fiche.

- `POST /admin/grille/create-live` : crée une fiche depuis le slot puis l’affecte avec `GridAssignmentService` ; vérifie l’existence d’une fiche automatique pour ce slot/date.
- `POST /admin/grid-drafts/manual` : crée un draft ponctuel pour une émission existante, avec durée et heure validées. Rang initial 1 ; groupe `manual_{draftId}` pour les types special/live.
- `POST /admin/grid-drafts/manual-live` : crée la fiche depuis la catégorie puis le draft live manuel et son groupe. La fiche est créée **avant** les contrôles de chevauchement du draft ; un refus ultérieur n’est pas présenté ici comme un rollback transactionnel de la fiche.

Ces routes manuelles sont dans [GridDraftController.php](../../../sitezinzine/src/Controller/Admin/GridDraftController.php). Elles délèguent les contrôles de chevauchement à [GridPlacementConflictService.php](../../../sitezinzine/src/Service/GridPlacementConflictService.php) : occurrences régulières projetées et drafts existants. `findBlockingDraftOverlaps()` écarte les drafts réguliers dont l’arbitrage est une annulation/reprogrammation ; cette recherche d’arbitrage ne filtre pas son statut. Les occurrences régulières sont calculées dans la semaine du début demandé : ce contrôle ne garantit pas l’examen d’une seconde semaine traversée par l’intervalle. [GridDraftOverlapService.php](../../../sitezinzine/src/Service/GridDraftOverlapService.php) propose aussi un filtrage des drafts, mais aucun appel applicatif à cette classe n’est identifié.

## Rediffusions, groupes et renumérotation

| Parcours | Implémentation et effet réel |
| --- | --- |
| Rediffusions régulières d’une règle | Créées avec la première affectation par GridAssignmentService ; slot conservé, type regular, rang du slot. |
| Rediffusions d’un ponctuel/live manuel | `POST /admin/grid-drafts/rebroadcasts`, méthode `createRebroadcasts()` : parent manuel hors type rediffusion, même émission/durée/groupe, nouveaux drafts sans slot de type manual_rebroadcast. |
| Rediffusions ponctuelles ajoutées à un groupe régulier | `POST /admin/grid-drafts/regular-rebroadcasts`, méthode `createRegularRebroadcasts()` dans le fichier local actuel : parent regular de rang 1 avec groupe ; dates après la fin de tous les drafts réguliers du groupe ; nouveaux manual_rebroadcast. |
| Lecture des rediffusions manuelles | `GET /admin/grid-drafts/{draftId}/rebroadcasts`, seulement les drafts de type manual_rebroadcast du groupe. |
| Lecture du groupe complet | `GET /admin/grid-drafts/{draftId}/group`, tous les drafts partageant la clé, triés chronologiquement, ou le draft seul sans clé. |

Les méthodes de lecture de groupe ne limitent pas la semaine ni le statut de publication. `assignmentGroupKey` est une chaîne partagée, pas une entité Groupe ni une relation de parenté SQL.

Pour un groupe manuel, `renumberDraftGroupChronologically()` réattribue les rangs depuis 1 dans l’ordre des dates. Après ajout/déplacement d’une rediffusion ponctuelle d’un groupe régulier, `renumberRegularGroupManualRebroadcasts()` conserve les rangs des drafts réguliers et numérote les manuels après leur rang maximal.

**Branchement actuel :** aucun appel à `/admin/grid-drafts/regular-rebroadcasts` n’a été identifié dans les templates/modules JavaScript lus. La présence de cette route backend ne signifie donc pas que son formulaire frontend est déjà raccordé. [drafts.js](../../../sitezinzine/assets/controllers/grid/drafts.js) utilise le parcours `/rebroadcasts` pour sa modale existante.

### Couverture des rediffusions historiques

[GridRebroadcastCoverageService.php](../../../sitezinzine/src/Service/GridRebroadcastCoverageService.php) dispose de `previewWeek()` et `fillMissingRebroadcastsForWeek()` ; **aucun contrôleur actuel ne l’appelle**. Ses tests ne constituent pas un branchement dans la validation.

Le diagnostic classe les slots de rang >1 : `normal`, `override`, `missing`, `pending_source`, `arbitrated`, `source_not_found`, `ambiguous`. La source est recherchée à `firstBroadcastStartsAt` avec `DiffusionRepository::findAllAtHoraire()` : cette méthode ne filtre pas `published`, malgré les formulations « source publiée » rencontrées dans certains commentaires/scénarios.

Le remplissage recalcule le diagnostic dans une transaction, ne crée que les cas `missing` et réutilise le groupe source, ou le reconstruit de manière stable. Pour un cas `normal` legacy, il peut rattacher la source et le draft existant au même groupe sans doublon. Il refuse de choisir arbitrairement entre deux clés déjà différentes. Les cas ambigu, remplacé ou arbitré ne sont pas automatiquement remplis.

## Déplacements, suppressions et arbitrages

Les routes suivantes de [GrilleController.php](../../../sitezinzine/src/Controller/Admin/GrilleController.php) écrivent ou suppriment des `GridSlotArbitration` :

- `/admin/grille/reschedule-week` : déplacement précédent/suivant ; stratégie keep/cancel/move pour les rediffusions liées au rang 1.
- `/admin/grille/reschedule-custom` : date/heure choisies ; stratégie keep/cancel/move/custom et cibles spécifiques par rediffusion.
- `/admin/grille/cancel-occurrence` : annulation d’une occurrence avec éventuel traitement des rediffusions.
- `/admin/grille/clear-reschedule` et `/admin/grille/restore-occurrence` : suppression physique des décisions, éventuellement du groupe d’arbitrage.
- `/admin/grille/linked-rebroadcasts` : consultation des occurrences de rediffusion liées à une première occurrence.

`arbitrationGroupKey` permet de traiter des décisions liées ; il ne remplace pas `assignmentGroupKey` des affectations.

Pour les drafts manuels, `/admin/grid-drafts/move` change directement l’horaire via `setSchedule()`, contrôle les collisions et renumérote le groupe. Dans le cas d’une rediffusion manuelle de groupe régulier, sa nouvelle date doit rester après la fin de tous les réguliers.

`/admin/grid-drafts/delete` accepte `single`, `rebroadcasts` ou `group`, uniquement depuis un draft manuel. Dans un groupe régulier, `group` et `rebroadcasts` suppriment seulement les rediffusions manuelles ; `single` sur une rediffusion manuelle renvoie celle-ci au Parc via `PendingRebroadcastService::restoreToPoolIfEligible()`. Les suppressions collectives ne créent aucun Pending. Les réguliers gardent leurs rangs ; le helper spécialisé renumérote les manuels après leur rang maximal, en excluant les objets en cours de suppression avant le flush. Un groupe entièrement manuel peut être supprimé en entier ou renuméroté depuis 1. Les rangs des Diffusion liées sont également synchronisés lors de la renumérotation ; cette action ne dévalide pas ces lignes ni ne recale leurs horaires.

### Annulation affectée : retrait atomique et restauration vide

POST `/admin/grille/cancel-occurrence` → GrilleController::cancelOccurrence() vérifie slot/occurrence → EntityManager::wrapInTransaction() → GridAssignmentService::removeCancelledOccurrenceInCurrentUnitOfWork() → persist GridSlotArbitration ACTION_CANCEL/STATUS_RESOLVED → flush/commit. Repositories Draft/Pending et liens Diffusion ; aucun FormType ; sidebar et grid/arbitration.js, grid/rebroadcastModal.js ; rendu annulé/restaurable dans admin/grille/_grid.html.twig via GridOccurrenceProjectionService.

| Action | Affectations, rangs et historique |
| --- | --- |
| R1 + cancel (ou move dans cette action) | Tous les drafts du groupe retirés ; Diffusion liées marquées unpublished avant retrait ; Pending actifs retirés, dismissed conservés. |
| R1 + keep, ou annulation isolée de R2 | Seul draft ciblé retiré ; survivants triés par horaire puis ID, renumérotés depuis 1, Diffusion liées au même rang sans modification horaire/ID/statut ; rangs des slots inchangés. |
| Pending après retrait partiel | Actifs retirés si aucun survivant ou option non autorisée ; aucun nouveau Pending remplaçant un régulier. |
| Passé / déjà publié | Aucun gel historique dans ce chemin ; Diffusion annulées conservées unpublished ; pas de dévalidation globale imposée aux autres passages. |
| Échec | Arbitrages, suppressions, rangs et Pending dans une transaction, rollback si le flush échoue. |
| Restauration | restoreOccurrence() retire les arbitrages ciblés/ liés, sans recréer les drafts. |

Distinct de GrilleController::remove() → GridAssignmentService::remove() (retrait du groupe avec prévalidation/dévalidation/republication des semaines initialement publiées), et distinct d’une suppression structurelle de ProgrammationRuleSlot.

[GridOccurrenceCancellationWorkflowTest.php](../../../sitezinzine/tests/Functional/GridOccurrenceCancellationWorkflowTest.php) : vrais POST et persistance ; comparaison retrait préalable/annulation directe, aucun résidu, idempotence, autre groupe/historique inchangés, restauration sans affectation, échec postFlush/rollback, R1 keep/R2 isolée draft ou publiée, passé puis dévalidation/revalidation. Les providers déclinent les cas ; aucun résultat d’exécution revendiqué ici.

### Consultation du groupe depuis un post-it

GET `/admin/grid-drafts/{draftId}/group` → GridDraftController::group() ou GET `/admin/diffusions/{diffusionId}/group` → [GridDiffusionGroupController.php](../../../sitezinzine/src/Controller/Admin/GridDiffusionGroupController.php)::group(), ROLE_ADMIN → [GridGroupConsultation.php](../../../sitezinzine/src/Service/GridGroupConsultation.php)::consult() → DiffusionDraftRepository::findActiveForGroupConsultation() + DiffusionRepository::findByAssignmentGroupKey(). Aucun formulaire/Twig de réponse : JSON rendu par sitezinzine/assets/controllers/grid/sidebar.js.

Fusion par lien Diffusion ID, pas date/rang ; publié lié prioritaire, sinon draft actif ; Diffusion sans draft conservée avec son statut. Contrairement au tooltip Pending, consultation sans filtre par émission. Sans clé : source seule. items : id, draftId, diffusionId, sourceType, label, draftType, nombreDiffusion, publicationStatus, startsAt, endsAt. GridSidebarIdentityTest vérifie les identités des post-it ; sidebar.test.js vérifie les appels/réponses simulés de consultation.

## Parc à rediffusion

### Routes et données persistées

[PendingRebroadcastController.php](../../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php), ROLE_ADMIN ; préfixe `/admin/pending-rebroadcasts`, noms `admin.pending_rebroadcast.*`. Aucun FormType ni CSRF local pour ces actions JSON.

| Action / méthode | Entrée → résultat |
| --- | --- |
| GET index() | success, count, items : Pendings actifs puis émissions non régulières récentes calculées, sans tri global ni pagination |
| POST /{id}/duplicate → duplicate() | Refus HTTP 400 pour toute clé rule_ ; groupes manuels : nouveau Pending même émission/clé et flush ; pas de garde dismissed locale dans cette branche manuelle |
| DELETE /{id} → delete() | dismiss() puis flush, success=true ; ligne conservée en base, masquée du Parc |
| POST /{id}/place → place() | JSON startsAt ; refuse statut non pending, JSON/date absents ou invalides ; RegularRebroadcastPlacementService::place(), DomainException →400 ; success, draftId, assignmentGroupKey, startsAt (Y-m-d H:i:s) |

[PendingRebroadcast.php](../../../sitezinzine/src/Entity/PendingRebroadcast.php) : émission obligatoire (FK cascade), assignmentGroupKey, createdAt, status=pending par défaut ou dismissed ; isPending(), isDismissed(), dismiss(), restore(). Sans horaire, durée, ancien rang ni unicité du groupe. restore() n’a pas de route dédiée ici. Le texte JS « Supprimer définitivement » appelle le DELETE qui conserve cette exclusion.

[PendingRebroadcastRepository.php](../../../sitezinzine/src/Repository/PendingRebroadcastRepository.php) : findAllForPool() joint émission/catégorie, filtre status=pending quelle que soit l’origine du groupe (rule_, ponctuel, exceptionnel ou retour au Parc), tri createdAt puis ID croissants ; aucun filtre de semaine ou suppression logique de l’émission. findByAssignmentGroupKey(), existsForAssignmentGroupKey(), existsForEmission() incluent les dismissed ; findEmissionIdsPresentInPool() ne retient que pending.

### Visibilité selon la semaine affichée et chargement groupé

GET `/admin/pending-rebroadcasts?weekStart=YYYY-MM-DD` → PendingRebroadcastController::index() → [RadioWeek.php](../../../sitezinzine/src/Service/RadioWeek.php)::start() → PendingRebroadcastRepository::findAllForPool() → DiffusionDraftRepository::findForPoolByGroupKeys() + DiffusionRepository::findForPoolByGroupKeys() → [RegularPendingVisibility.php](../../../sitezinzine/src/Service/RegularPendingVisibility.php)::filter(). Chargement des groupes en lot ; drafts supprimés inclus dans les données chargées pour identifier leurs liens, exclus ensuite des passages actifs. Sans paramètre : visibilité historique conservée. Paramètre présent invalide : JSON 400 ; date lue en Europe/Paris, lundi ramené au mardi précédent.

- filter() charge les règles via ProgrammationRuleRepository::findBy() et les arbitrages via GridSlotArbitrationRepository::findActiveForOccurrences(). Pour les clés régulières reconnues et autorisées : dernier début régulier effectif du couple émission/groupe, horaire de Diffusion publiée liée prioritaire, sinon destination d’arbitrage ou origine du draft. Annulations, drafts supprimés/cancelled et supplémentaires manuelles n’allongent pas le calendrier.
- Visible à partir de la semaine radio suivant celle du dernier régulier, selon weekStart affiché, pas now. Aucune écriture. Règle absente, option désactivée, clé hors périmètre ou calendrier incomplet/non identifiable : visibilité antérieure conservée. Une Diffusion du couple non identifiable par un draft conserve aussi cette visibilité ; son rang ne prouve pas son type.
- sitezinzine/assets/controllers/grid/pendingRebroadcasts.js : loadPendingRebroadcasts()/fetchPendingRebroadcasts() transmettent weekStartValue ; cache LoadedWeek et requête liés à la semaine ; pendingRebroadcastWeekChanged() recharge si nécessaire ; réponse dépassée ignorée. Sans semaine : URL historique sans paramètre.
- Les non_regular_emission restent sélectionnées par findRecentNonRegularEmissionsForPool(now), indépendamment de weekStart.

Tests HTTP : [RegularPendingVisibilityTest.php](../../../sitezinzine/tests/Functional/RegularPendingVisibilityTest.php) (calendriers, groupes distincts, publiée/déplacée, annulations, dismissed et navigation) ; [RegularPendingWeekContextTest.php](../../../sitezinzine/tests/Functional/RegularPendingWeekContextTest.php) (400, absence de semaine, lundi, option désactivée et historique partiel). pendingRebroadcasts.test.js vérifie le contexte et les requêtes simulées, sans navigateur natif.

### Premier placement non régulier et suppression du groupe manuel

`POST /admin/grid-drafts/manual` → `GridDraftController::createManual()` : contrôles de durée/horaire, semaine publiée et occupations ; draft rang1 puis groupe manual_{id}. Une transaction DBAL englobe persist/flush pour obtenir ID, groupe, PendingRebroadcastService::createForGroup(), flush/commit ; Throwable → rollback/rethrow. Le test d’éligibilité aux nouvelles émissions récentes est encore calculé avant création, mais la condition finale est maintenant shouldCreatePending **ou draftType=manual_special** : tout nouveau groupe ponctuel special crée donc son Pending immédiatement, même émission ancienne ou déjà affectée ailleurs. manual_live ne suit pas cette création par défaut. Le GET retire la carte des nouvelles émissions si un draft actif existe, et expose le Pending. La population à publication reste une autre entrée, dédupliquée par couple émission/groupe.

`GridDraftController::delete()` : un manual_special ou manual_live de rang1, avec clé et sans regular dans le groupe, supprimé en mode single entraîne maintenant la suppression **de tous les drafts du groupe**. Si un groupe manuel disparaît entièrement (aucun draft restant, comparaison par IDs), tous ses Pending persistés sont supprimés, **y compris dismissed**. Cette purge manuelle diffère de l’invalidation régulière qui conserve dismissed. Retrait single d’un manual_rebroadcast : restoreToPoolIfEligible() conserve son parcours ; suppressions collectives sans restauration. Les Diffusion liées ne sont pas dévalidées par cette action.

Après suppression réussie, `grid/drafts.js::dropOnTrash()` mémorise mode/position puis recharge la page. connect() réinitialise pendingRebroadcastLoaded ; showSpecialMode() recharge le GET. L’émission redevient nouvelle si les critères sont toujours vrais : fenêtre10 jours, aucune Diffusion même unpublished, aucun autre Draft non supprimé, catégorie sans règle active actuellement valide. « Jamais affectée » signifie ici absence d’affectation active, pas absence d’historique.

Tests HTTP dans [PendingRebroadcastControllerTest.php](../../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php) : testFirstManualSpecialPlacementCreatesPendingBeforePublication(), testDeletingFirstManualDiffusionAlsoDeletesRebroadcastsAndPending(), testPlaceManualGroupPendingStartsRebroadcastAtRankTwo(), testPlaceManualGroupPendingRenumbersRebroadcastsChronologically(), testIndexIncludesActiveRegularAndManualPendingRebroadcastsButExcludesDismissed(). Le premier vérifie le Pending sans publishedDiffusion ; celui du rang2 utilise un Pending préparé en fixture : ne pas présenter ces assertions comme un unique parcours navigateur complet.

### Alimentation automatique à la publication

GrilleController::publishWeek() → GridPublicationService::publishWeek()/applyWeekPublication() → premier flush → [PendingRebroadcastPopulatorInterface.php](../../../sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php)::populateFromPublishedDiffusions() → [PendingRebroadcastService.php](../../../sitezinzine/src/Service/PendingRebroadcastService.php) → second flush. Unique implémenteur autowiré, sans alias explicite. Le service ne flush pas lui-même.

| Étape | Calcul actuel |
| --- | --- |
| resolvePendingRebroadcastUpperBound() | ClockInterface::now() → fin exclusive de semaine radio courante, indépendamment de la semaine publiée |
| Sources populateFromPublishedDiffusions() | Trie le lot publié ; ignore non published, émission sans ID, clé vide/absente et **préfixe rule_** ; une source par couple émission/groupe |
| DiffusionRepository::countPublishedBeforeByEmissionAndGroup() | Lignes published avant borne stricte, groupées par émission puis clé ; sans borne inférieure ni filtre de rang ; résultat absent=0 |
| Seuil et exclusions | Compte ≥3 → aucun ajout. Sinon aucun ajout si manual_rebroadcast non supprimé pour cette émission/groupe (tous statuts/liens), ou Pending pending/dismissed du couple, y compris insertions Doctrine en attente |
| Création | createForGroup() : clé non vide, persist sans flush ni déduplication propre. Cache actualisé pour éviter doublons dans le lot |

Le lot source n’est pas lui-même filtré par before : une publication future peut produire un compte zéro. Le seuil ne purge pas les Pending existants, ne limite pas duplicate() ni les retours depuis la grille. GridUnpublicationService ne purge pas le Parc. Les groupes rule_ sont alimentés par l’affectation, pas par cette population.

### Alimentation lors de l’affectation régulière et retours

[GridAssignmentService.php](../../../sitezinzine/src/Service/GridAssignmentService.php)::assign() après upsert des réguliers et propagation de l’émission aux manuels : éligibilité uniquement via **PendingRebroadcastService::regularRuleAllowsAdditionalRebroadcast(rule)** : règle non supprimée et option activée. Une affectation exceptionnelle dans un groupe rule_ ne contourne pas cette garde. Charge tous les Pending du groupe. Si inéligible ou dismissed du couple courant : supprime uniquement les actifs du groupe. Sinon les actifs suivent l’émission choisie en gardant leurs IDs ; crée un Pending si aucun actif et aucune rediffusion manuelle. Les dismissed gardent émission/clé/statut ; ceux d’une autre émission ne bloquent pas la création.

Option false par défaut : ProgrammationRule::hasAdditionalRebroadcast()/setHasAdditionalRebroadcast() → ProgrammationRuleType::buildForm() checkbox → sitezinzine/templates/admin/programmationRule/_form.html.twig. L’édition appelle synchronizeAfterStructuralChange() ; synchronizeGroup() retire les Pending actifs si l’option est désactivée, après le contrôle du gel historique. Les groupes historiques restent gelés ; aucun nettoyage global du Parc n’est effectué.

PendingRebroadcastService::restoreToPoolIfEligible() charge le groupe et les insertions Doctrine non flushées ; compare émission par identité ou ID : dismissed prioritaire → null, pending existant → réutilisé, sinon createForGroup(). Pour rule_, canRestoreRegularGroup() exige une clé complète valide, une règle existante non supprimée avec option activée et aucune supplémentaire manuelle restante ; prend en compte exclusions et suppressions/insertions de l’UnitOfWork. Un actif d’une autre émission du groupe bloque une seconde proposition. Aucun flush. Les groupes manuels gardent leur parcours propre.

Appelants : GridDraftController::delete(), mode single, manual_rebroadcast avec clé, **groupe régulier ou entièrement manuel** ; modes rebroadcasts/group sans retour. ProgrammationAssignmentSynchronizer::synchronizeGroup() l’appelle seulement pour une supplémentaire manuelle devenue trop précoce, après son retrait ; les régulières disparues/incohérentes ne créent pas de Pending. GridAssignmentService::remove() et ProgrammationAssignmentSynchronizer::invalidateWholeGroup() suppriment les Pending actifs et conservent les dismissed, même si le groupe disparaît.

### Éligibilité régulière : tests et portée réelle

| Chemin | Tests existants / assertions |
| --- | --- |
| Affectation, exception et réaffectation | Integration/GridAssignmentServiceTest.php : testAssignExceptionalEmissionDoesNotCreatePendingWithoutAdditionalOption(), testAssignExceptionalEmissionWithAdditionalOptionCreatesOnlyOnePending(), testNewRegularEmissionWithoutOptionHasNoPendingBeforeOrAfterPartialPublication(), testReassignWithoutOptionDoesNotTransferLegacyPendingToExceptionalEmission(). Persistance réelle, pas une validation visuelle. |
| Suppression/incohérence d’un rang régulier | Service/ProgrammationAssignmentSynchronizerTest.php : testRemovedRegularRebroadcastDoesNotCreateAdditionalPending(), testChronologicallyInvalidRegularRankDoesNotCreateAdditionalPending(), testRegularRestoreWithoutAdditionalOptionDoesNotCreatePending(). Collaborateurs simulés selon scénario. |
| Retrait d’une supplémentaire | Controller/Admin/GridDraftControllerTest.php : testDeleteLastManualExtraFromRegularGroupHonorsAdditionalOption(), testDeleteSingleRegularGroupRebroadcastKeepsOtherExtraWithoutNewPendingAndRenumbers(). La route refuse les drafts TYPE_REGULAR ; ce ne sont pas des suppressions de rang structurel. |
| Population et mutation | PendingRebroadcastServiceTest/IntegrationTest, ProgrammationRuleMutationServiceTest : noms de méthodes actuels dans files.md ; seuil manuel distinct de l’option régulière, dismissed et unicité. Aucun taux de couverture déduit de ces listes. |

### Placement et renumérotation

[RegularRebroadcastPlacementService.php](../../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)::place() : pending actif, émission/clé valides, secondes=0 et minutes divisibles par15 ; durée émission positive sinon15. Groupe rule_ exige un draft régulier ; en présence de réguliers, début ≥ fin maximale régulière. Repositories Draft/Diffusion, findPublishedByAssignmentGroupKey(), puis GridPlacementConflictService::hasBlockingRegularOverlap()/hasBlockingDraftOverlap(). Crée manual_rebroadcast sans slot, même groupe ; premier flush, renumberManualRebroadcasts(), suppression physique du seul Pending consommé, second flush. Aucune transaction englobante explicite ici.

Rang initial après max(rangs réguliers, rang du manual_special initial, rangs des rediffusions liées même unpublished, Diffusion actuellement published). Renumérotation date puis ID : manuel avec n’importe quel lien publishedDiffusion reprend son rang positif, sans vérifier le statut actuel de la ligne liée ; autres manuels reçoivent les rangs suivants. Cette méthode diffère des helpers de GridDraftController. Les deux routes de placement refusent désormais côté serveur une semaine contenant une Diffusion publiée : DiffusionRepository::hasDiffusionsBetween(), bornes mardi 00:00 inclus au mardi suivant exclu. createManual() renvoie 409 ; le placement Pending lève DomainException convertie en 400. Aucun déclenchement implicite de dévalidation.

### Contrat JSON et frontend du Parc

Champs communs GET : type, id, emissionId, title, category nullable, durationMinutes (repli15), assignmentGroupKey, createdAt ATOM, previousDiffusions.

| type | Source / données | Interface / parcours |
| --- | --- | --- |
| pending_rebroadcast | ID/clé persistés ; findAllForPool() | Badge Rediffusion à programmer, tooltip, duplication, retrait ; makeDraggable(card, pending-rebroadcast) → dragDrop.js → placePendingRebroadcastFromDrop() → POST /{id}/place → reload page |
| non_regular_emission | id=null, assignmentGroupKey=null, createdAt=datepub, previousDiffusions=[] ; aucun Pending créé par le GET ; création au placement éligible | Badge Nouvelle émission, sans tooltip ; boutons Dupliquer/Supprimer désactivés ; makeDraggable(card, pool), specialItemType=manual_special → dragDrop.js::dropOnDay() → drafts.js::createSpecialDraftFromDrop() → POST /admin/grid-drafts/manual |

[EmissionRepository.php](../../../sitezinzine/src/Repository/EmissionRepository.php)::findRecentNonRegularEmissionsForPool(now) : émission non supprimée, datepub entre now−10 jours et now inclus ; aucune règle active non supprimée de sa catégorie valide **aujourd’hui à 00:00** ; aucune Diffusion (même unpublished), aucun Draft non supprimé (tous types/statuts). Draft supprimé logiquement ne l’exclut plus. Aucun filtre explicite sur URL, active émission/catégorie ou Pending existant. Tri datepub décroissant ; ces cartes suivent les Pending, count comprend les deux types.

index() construit previousDiffusions pour le couple **émission du Pending / assignmentGroupKey** : les repositories sélectionnent la clé, puis le contrôleur compare les IDs d’émission avant toute fusion. Diffusion published/unpublished avec horaire valide, puis drafts non supprimés isDraft() de cette émission. Un lien vers une Diffusion de la même émission remplace date/numéro seulement si la ligne est unpublished et présente dans le groupe ; published conserve son horaire. Un draft lié à une Diffusion d’une autre émission est ajouté avec son horaire/rang actuels, sans réintroduire l’ancienne émission. Pas de dédoublonnage date/rang : deux objets non liés restent distincts. Tri date puis rang ; aucune borne temporelle ni limite. Horaire draft persisté, sans projection d’arbitrage. Deux requêtes par Pending ayant une clé, sans cache par groupe. Dates JSON Y-m-d H:i:s, number=nombreDiffusion.

| Fichier / méthode | Navigation UI |
| --- | --- |
| [admin/grille/index.html.twig](../../../sitezinzine/templates/admin/grille/index.html.twig) | Titre Émissions à diffuser ; panneau, compteur, recherche, statut, liste ; cartes produites par JS ; readonly vient du mode diffusion |
| [grid_controller.js](../../../sitezinzine/assets/controllers/grid_controller.js) | Targets pendingRebroadcast*, état Items/Loaded et délégation ; showSpecialMode() charge le Parc |
| [grid/pendingRebroadcasts.js](../../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js) | togglePendingRebroadcastPool(), aria-expanded ; loadPendingRebroadcasts()/reloadPendingRebroadcasts() GET, erreur/retry, compteur total ; renderPendingRebroadcasts()/searchPendingRebroadcasts() filtre local titre/catégorie sans accents/casse |
| Même module | buildPendingRebroadcastCard() échappe titre/catégorie/clé ; tooltip date/rang formaté fr-FR, texte invalide échappé ; duplicatePendingRebroadcast()/deletePendingRebroadcast() bloquent bouton, requête puis reload liste ; readonly bloque mutations et drag des deux types |
| [grid/dragDrop.js](../../../sitezinzine/assets/controllers/grid/dragDrop.js), [grid/drafts.js](../../../sitezinzine/assets/controllers/grid/drafts.js) | Discrimination des deux sources, getStartsAtFromDrop(), parcours Pending distinct de manual_special ; placement Pending sans post-it optimiste |
| [grid/sidebar.js](../../../sitezinzine/assets/controllers/grid/sidebar.js) | Sélection, loadLinkedDiffusions() GET /admin/grid-drafts/{draftId}/group ; groupe copié sur post-it |

### Réaffectation régulière et historique du Pending

| Besoin | Code à ouvrir / comportement |
| --- | --- |
| Identité stable | [GridAssignmentService.php](../../../sitezinzine/src/Service/GridAssignmentService.php)::buildAssignmentGroupKey() : règle + origine, sans émission. assign() / upsertDraft() remplacent l’émission, conservent ID et lien du draft réutilisé, restaurent les supprimés logiquement. Les Pending actifs suivent la nouvelle émission ; dismissed restent associés à leur émission d’origine. |
| Retrait puis nouvelle affectation | remove() dévalide si nécessaire, supprime physiquement les drafts ; les Diffusion restent unpublished. Une nouvelle affectation du même slot/origine reconstruit la même clé et peut créer des drafts sans lien. La clé seule ne prouve donc pas l’identité d’émission. |
| Publication / dévalidation | [GridUnpublicationService.php](../../../sitezinzine/src/Service/GridUnpublicationService.php)::applyWeekUnpublication() conserve les lignes et liens ; [GridPublicationService.php](../../../sitezinzine/src/Service/GridPublicationService.php)::previewWeekPublication() peut réutiliser une ancienne Diffusion libre ; applyWeekPublication() met son émission à jour depuis le draft. Les unpublished ne sont pas un journal immuable des anciennes émissions. |
| Tooltip du Pending | [PendingRebroadcastController.php](../../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)::index() filtre les deux sources par émission après les chargements groupés findForPoolByGroupKeys(). Ce filtrage est local au GET ; aucun changement de l’historique persistant. buildPendingRebroadcastCard() dans [pendingRebroadcasts.js](../../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js) produit un li par entrée JSON, sans fusion ni multiplication. |
| Tests fonctionnels du tooltip | [PendingRebroadcastControllerTest.php](../../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)::testIndexOnlyIncludesPendingEmissionPassagesWhenRegularGroupIsReassigned() : deux anciennes Diffusion A unpublished + deux drafts B non liés, mêmes dates/rangs ; deux lignes B attendues et relecture des anciennes lignes inchangées. testIndexIncludesCurrentDraftLinkedToAnotherEmissionUnpublishedDiffusion() : le lien historique A ne masque pas l’horaire/rang actuels de B. |
| Tests d’affectation avec persistance | [GridAssignmentServiceTest.php](../../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)::testReassignUpdatesThreeBroadcastsWithoutDuplicates(), testAssignAcrossPublishedAndUnpublishedWeeks(), testReassignUpdatesPendingRebroadcastWithoutDuplicates(), testAssignRestoresSoftDeletedDraftAndPreservesHistoricalDiffusion() : ID/clé conservés, semaines mixtes, Pending transféré et restauration du lien. Le dernier simule la dévalidation ; il ne constitue pas un cycle HTTP complet. |

Limites de couverture : le premier test du tooltip prépare l’état constaté directement, sans reproduire toute la séquence retrait/réaffectation. Pas de test dédié identifié pour un draft d’une autre émission parmi les sources ni pour deux passages distincts de même date/rang. Le code les traite sans dédoublonnage visuel. Un lien de même émission vers un autre groupe reste ignoré par la branche liée : aucun comportement métier supplémentaire n’est inféré. Les seules occurrences projetées ne sont pas ajoutées au JSON.

### Tests du Parc et limites de couverture

| Niveau / fichier sous sitezinzine/tests/ | Assertions réellement présentes |
| --- | --- |
| Unitaire Service/PendingRebroadcastServiceTest.php | persist sans flush, clé vide, seuils2/3/4, couples émission/groupe indépendants, déduplication du lot, dismissed limité au couple, restauration/réemploi, instances émission même ID |
| Unitaire Service/GridPublicationServiceTest.php | Populator simulé : lot transmis, borne horloge et flush → population → flush ; ne démontre pas population réelle positive |
| Unitaire Service/RegularRebroadcastPlacementServiceTest.php | Gardes, groupe rule_ orphelin, groupe manuel accepté, borne régulière, collisions, durée/rangs et Pending conservé avant écriture refusée ; pas atomicité des deux flush face à panne SQL |
| Repository/DiffusionRepositoryTest.php | testCountPublishedBeforeByEmissionAndGroupSeparatesEmissionsAndGroups(), testCountPublishedBeforeByEmissionAndGroupFiltersStatusAndDate(), testCountPublishedBeforeByEmissionAndGroupHandlesEmptyAndDuplicateKeys() : vrai comptage SQL |
| Repository/PendingRebroadcastRepositoryTest.php | Groupe/émission, dismissed inclus pour existence mais exclus findAllForPool()/IDs actifs ; restore réaffiche ; testFindAllForPoolIncludesActiveRegularPendingRebroadcast() couvre actifs réguliers/manuels et dismissed des deux origines ; pas scénario dédié au tri |
| Repository/EmissionRepositoryTest.php | Ancienneté, Diffusion tous statuts, validité/activation règles (dont plusieurs), draft actif exclu, draft supprimé logiquement réadmis |
| Controller/Admin/PendingRebroadcastControllerTest.php, WebTestCase | Duplication, placement/rangs/refus, historique unpublished/futurs sans doublon lié ; GET mixte sans création à la lecture, Pending dès création de chaque nouveau groupe manual_special, retour après suppression, rangs manuels 1/2/3, visibilité des rule_ actifs, historique du couple émission/groupe et lien inter-émissions ; DELETE dismissed conservé/masqué et placement dismissed refusé |
| Controller/Admin/GridDraftControllerTest.php, WebTestCase | Retour single manuel/régulier et renumérotation, Pending réemployé, dismissed prioritaire même si actif existant |
| [Integration/PendingRebroadcastServiceIntegrationTest.php](../../../sitezinzine/tests/Integration/PendingRebroadcastServiceIntegrationTest.php), KernelTestCase | Vrai populator/repositories : seuil séparé émission/groupe, pas de doublon avant flush, dismissed et manual_rebroadcast limités à l’émission ; appel direct du populator, pas publishWeek() |
| [Integration/GridPublicationRollbackTest.php](../../../sitezinzine/tests/Integration/GridPublicationRollbackTest.php), KernelTestCase | Populator remplacé par mock qui lève : rollback via publishWeek(), DBAL vérifie absence de Diffusion et statut draft conservé ; pas création positive |
| Integration/GridAssignmentServiceTest.php | Option/exception catégorielle, remplacements sans doublon, exclusion propre à l’émission, retrait actif/conservation dismissed ; testPublicationDoesNotCreatePendingWhenRuleDoesNotRequestAdditionalRebroadcast() avec vrai service (scénario négatif) |
| Service/ProgrammationAssignmentSynchronizerTest.php, KernelTestCase | Invalidations structurelle/explicite, dismissed conservé, retours non recréés, émission différente, absence de doublon avant flush |
| [js/controllers/grid/pendingRebroadcasts.test.js](../../../sitezinzine/tests/js/controllers/grid/pendingRebroadcasts.test.js), Vitest/jsdom | GET/erreurs/mutations simulés, échappement/historique, recherche, compteur, readonly, confirmation/reload ; carte non régulière, boutons désactivés, sources distinctes et readonly des deux types |

Pas de navigateur natif reliant GET mixte → drag réel → requête PHP → publication réelle → relecture du Parc. Les scénarios négatifs de publication et les mocks du populator ne prouvent pas toute cette chaîne positive. État des migrations appliquées et comportement visuel réel non déduits du code. Les règles ci-dessus sont lisibles ; aucune correction applicative n’est apportée.

## Règles, conflits structurels et synchronisation des affectations

[ProgrammationRuleController.php](../../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php) expose `/admin/programmationRule/`, `/create`, `/{id}/edit`, et les POST `/{id}/activate`, `/{id}/deactivate`, `/{id}/delete` (préfixe `admin_programmationRule_`). Les trois transitions POST contrôlent respectivement `activate_rule_{id}`, `deactivate_rule_{id}`, `delete_rule_{id}`. [ProgrammationRuleType.php](../../../sitezinzine/src/Form/ProgrammationRuleType.php) propose catégorie, dates de validité et hasAdditionalRebroadcast ; la catégorie est figée à l’édition, et `isActive` n’est plus un champ du formulaire. Le numéro est affecté à max+1 dans la catégorie à la création.

[ProgrammationRuleSlotController.php](../../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php) expose liste/création/édition/suppression sous `/admin/programmationRule/{ruleId}/slots` (`admin_programmationRuleSlot_`). Il vérifie l’appartenance du slot à la règle et le CSRF `delete_slot_{id}` pour supprimer. [ProgrammationRuleSlotType.php](../../../sitezinzine/src/Form/ProgrammationRuleSlotType.php) et `validateSlotForm()` portent les contraintes : durée positive, rang 1 à 4, weekOffset 0 à 4, occurrence mensuelle obligatoire ; hebdomadaire remet occurrence à null et intervalle à 1, mensuel efface la parité.

### Affichage des conflits sur les deux écrans

| Étape | Index des règles | Page des créneaux d’une règle |
| --- | --- | --- |
| Route / action | `GET /admin/programmationRule/` → [ProgrammationRuleController::index()](../../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php) | `GET /admin/programmationRule/{ruleId}/slots/` → [ProgrammationRuleSlotController::index()](../../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php) |
| Sélection | `findAllNotDeleted()` ; boucle avec `continue` pour chaque règle active | `find(ruleId)`, 404 si absente/supprimée ; `findNotDeletedByRule()` pour les lignes affichées, y compris slots inactifs |
| Calcul | Seulement pour les règles **inactives** : `hasRuleStructuralConflicts(rule)` → `findRuleStructuralConflicts(rule)` | `findRuleStructuralConflicts(rule)` appelé quelle que soit l’activation de la règle ; seuls les slots actifs non supprimés participent au diagnostic |
| Donnée du contrôleur | `conflictStates[rule.id]` : booléen | `conflictsBySlotId[slot.id]` : liste des slots opposés ; le candidat reçoit l’opposé ; l’opposé reçoit aussi le candidat s’il appartient à la règle consultée |
| Twig | [admin/programmationRule/index.html.twig](../../../sitezinzine/templates/admin/programmationRule/index.html.twig) : `hasConflict = conflictStates[rule.id]\|default(false)` ; priorité au badge **Active**, sinon **Conflit à corriger**, sinon **Peut être réactivée** | [admin/programmationRuleSlot/index.html.twig](../../../sitezinzine/templates/admin/programmationRuleSlot/index.html.twig) : `slotConflicts = conflictsBySlotId[slot.id]\|default([])` ; classe `has-conflict`, bloc de détails et badge **Conflit** |
| Détails / actions | Désactiver si active ; Réactiver seulement si inactive sans conflit ; suppression/édition distinctes | « cette même règle » ou `conflicting.rule.displayName`, rang, jour, heure, durée, récurrence, occurrence mensuelle et weekOffset si applicable |
| Responsive | Même condition dans tableau et cartes mobiles | Même liste dans tableau et cartes mobiles |

**Même moteur, chemins d’affichage différents :** le booléen du listing est un wrapper de la liste de paires du détail, mais le listing saute les règles actives. Un badge « Active » ne certifie donc pas l’absence de conflit sur cet écran. Les templates ne recalculent ni cycles ni chevauchements ; aucun appel à GridConflictDetector/Projection n’intervient dans ces deux actions. Ce constat décrit le code sans résoudre une éventuelle incohérence fonctionnelle.

Appelants applicatifs exhaustifs du checker : `ProgrammationRuleController::index()` et `edit()` → `hasRuleStructuralConflicts()` ; `activate()` → `canActivateRule()` ; `ProgrammationRuleSlotController::index()` → `findRuleStructuralConflicts()`, `create()` et `edit()` → `hasRuleStructuralConflicts()`. Aucun autre service applicatif ne l’appelle. `findStructuralConflicts()` est appelé en interne par le diagnostic de règle. Le repository ne calcule pas le conflit : `findActiveStructuralConflictCandidates()` sélectionne les slots actifs non supprimés de règles actives non supprimées, sans filtre de catégorie ni calcul de calendrier.

Rendu des messages après mutation : les deux index ci-dessus affichent leurs badges/détails ; les avertissements de création/édition et le refus d’activation sont des flashes des contrôleurs, rendus par [partials/flash.html.twig](../../../sitezinzine/templates/partials/flash.html.twig), inclus dans [admin/admin.html.twig](../../../sitezinzine/templates/admin/admin.html.twig), parent des pages Rule/Slot create/edit/index. Les `_form.html.twig` ne recalculent aucun conflit. Les conflits d’occurrences de `admin/grille/_grid.html.twig` et `grid/conflicts.js` viennent du parcours calendrier distinct.

Tests vérifiés : [ProgrammationRuleControllerTest.php](../../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php), `testIndexUsesNonDeletedRules()` et `testIndexMarksInactiveRuleWithStructuralConflict()`, testent les paramètres du rendu par appel direct. [ProgrammationRuleSlotControllerTest.php](../../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php), `testIndexDisplaysSlotsForRequestedRule()`, attend une carte vide de conflits dans son scénario. [ProgrammationRuleWorkflowTest.php](../../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php), `testConflictingSlotDisablesRuleThenConflictCanBeFixedAndRuleReactivated()`, vérifie le texte « Conflit » sur le détail après création, puis la correction/réactivation. Aucun scénario dédié comparant simultanément les deux écrans pour une même règle active conflictuelle n’est identifié ; ces assertions ne certifient pas le rendu visuel des cartes mobiles.

### Diagnostic structurel

[ProgrammationRuleConflictChecker.php](../../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php) utilise `ProgrammationRuleSlotRepository::findActiveStructuralConflictCandidates()`. `findRuleStructuralConflicts()` contrôle les slots actifs non supprimés, les conflits internes même pour une règle inactive et les autres règles actives, puis déduplique les paires. `canActivateRule()` refuse une règle supprimée, déjà active ou en conflit.

- Fenêtres de validité compatibles, même position de jour et intervalles horaires strictement chevauchants ; deux passages adjacents ne sont pas en conflit.
- Premières occurrences hebdomadaires : parités égales ou une parité libre. Mensuelles : même occurrence et même intervalle ; au-delà d’un mois, deux `validFrom` explicites de même phase sont nécessaires.
- Pour deux premières diffusions, hebdomadaire/mensuel, occurrences mensuelles distinctes et intervalles mensuels différents ne sont pas déclarés structurellement incompatibles ; les collisions datées restent du ressort de la grille. Les exceptions liées aux rediffusions suivent la matrice ci-dessous.
- Les cycles des rediffusions suivent les branches ordonnées ci-dessous ; leur position reste `weekOffset * 7 + dayOfWeek`. Ce diagnostic ne remplace pas GridConflictDetector ni les arbitrages datés.

Une création/édition de slot ou édition de règle conflictuelle est enregistrée avec désactivation automatique de la règle, puis **synchronisation**, sans invalidation générale. Une correction ne réactive pas automatiquement : POST activate refait le diagnostic puis remet `isActive=true`. La désactivation explicite et la suppression logique de règle passent au contraire par `invalidateRule()`.

Repères exacts dans le checker pour analyser un cas :

| Cas | Méthodes et décision actuelle |
| --- | --- |
| Hebdomadaire / hebdomadaire, deux premières diffusions | `slotsCanOccurOnSameCycle()` → `weeklyCyclesCanCoincide()` : paire/paire et impaire/impaire compatibles, paire/impaire exclu, null compatible avec les deux ; `positionsCanStructurallyCoincide()` exige même dayOfWeek |
| Mensuelle / mensuelle, deux premières diffusions | `monthlyCyclesCanCoincide()` compare les valeurs exactes de monthlyOccurrence : 1, 2, 3, 4, -1 pour dernière. La 4e et la dernière sont distinctes même lorsqu’elles tombent le même jour dans un mois concret |
| monthInterval | Comparaison de `max(1, interval)` ; intervalles différents exclus du diagnostic structurel. Pour deux intervalles égaux >1, `sameMonthlyPhase()` compare `(année * 12 + mois)` des validFrom modulo l’intervalle ; ancre manquante : false |
| Hebdomadaire / mensuelle, deux premières diffusions | false dans `slotsCanOccurOnSameCycle()` ; les occurrences datées sont calculées séparément par ProgrammationGridBuilder |
| Deux slots mensuels, quels que soient leurs rangs | Première branche de `slotsCanOccurOnSameCycle()` : `monthlyCyclesCanCoincide()` sur les slots eux-mêmes, même en présence de rediffusions |
| Deux rediffusions, hors branche précédente | `findOriginSlot()` retrouve dans chaque règle le premier slot actif non supprimé de rang 1. Si les deux origines sont mensuelles : comparaison des cycles de ces origines. Sinon, si les deux rediffusions sont hebdomadaires : comparaison de leur propre weekParity. Sinon : true |
| Une seule rediffusion, hors paire de slots mensuels | true dans le test de cycle ; pas de comparaison de parité/phase de l’origine dans cette branche |
| Position et weekOffset | `positionsCanStructurallyCoincide()` exige des positions égales ; `structuralDayPosition()` vaut dayOfWeek pour rang 1, `weekOffset * 7 + dayOfWeek` pour rang >1, y compris entre règles différentes. L’offset n’ajuste pas la parité dans le checker |
| Fenêtres de règle | `rulesCanCoexist()` exclut les fenêtres strictement disjointes ; égalité des bornes admise |
| Horaires | `timesOverlap()` en minutes depuis minuit : début A < fin B et fin A > début B ; début manquant ou durée non positive : false. Pas de comparaison générale avec le jour voisin pour un passage traversant minuit |
| Interne / externe | `findRuleStructuralConflicts()` compare les paires de slots internes puis appelle `findStructuralConflicts(..., ignoreCandidateRuleState: true)` contre le repository des règles actives ; `deduplicateRuleConflicts()` déduplique par ID ou identité d’objet |

Pour le calendrier concret, [ProgrammationGridBuilder.php](../../../sitezinzine/src/Service/ProgrammationGridBuilder.php) utilise notamment `weekMatchesParity()`, `monthMatchesInterval()` et `resolveMonthlyOccurrenceDate()` ; ses segments sont ensuite projetés puis contrôlés dans GridViewBuilder. Les deux calculs ont des responsabilités distinctes.

### Entrées de mutation et prévisualisations

| Action de contrôleur | Appels métier après formulaire/CSRF | Effet distinctif |
| --- | --- | --- |
| ProgrammationRuleController::create() | persist + flush de la règle | Numéro par catégorie ; aucun checker ni MutationService appelé à cette création |
| ProgrammationRuleController::edit() | checker → `synchronizeAfterStructuralChange()` | Nouvelle période/structure conservée, désactivation automatique si conflit |
| ProgrammationRuleSlotController::create() | rattachement à la règle → checker → persist du slot sans flush → `synchronizeAfterStructuralChange()` | Le synchroniseur peut travailler avec un nouveau slot sans ID SQL |
| ProgrammationRuleSlotController::edit() | checker → `synchronizeAfterStructuralChange()` | Même chemin structurel, après contrôle du ruleId |
| ProgrammationRuleSlotController::delete() | slot.softDelete() → `synchronizeAfterStructuralChange()` | Origine disparue : groupe invalidé ; régulière disparue : draft retiré sans Pending de remplacement, sous réserve du gel historique |
| ProgrammationRuleController::activate() | `canActivateRule()` → setIsActive(true) → flush | Aucune synchronisation ou recréation de groupe appelée ici |
| ProgrammationRuleController::deactivate() / delete() | setIsActive(false) / softDelete() → `invalidateRule()` | Invalidation explicite des groupes modifiables |

Il n’existe pas de classe Planner dédiée dans ce périmètre. L’analyse préalable est interne à MutationService : `findPublishedWeeksAffectedByStructuralChange()` / `findPublishedWeeksAffectedByExplicitInvalidation()`, puis `GridUnpublicationService::previewWeek()`. Ce sont des calculs appelés par les mutations, pas des endpoints de preview structurelle. La preview de publication `GridPublicationService::previewWeekPublication()` reste un autre parcours.

### Orchestration transactionnelle

[ProgrammationRuleMutationInterface.php](../../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php) est reliée à [ProgrammationRuleMutationService.php](../../../sitezinzine/src/Service/ProgrammationRuleMutationService.php) dans [services.yaml](../../../sitezinzine/config/services.yaml). Ses entrées sont `synchronizeAfterStructuralChange()` et `invalidateRule()`.

1. `DiffusionDraftRepository::findRegularGroupsByRule()` trouve les clés via les slots réguliers, puis tous les drafts de ces groupes, y compris les manuels, sans filtre de semaine/statut/suppression. `DiffusionRepository::findByAssignmentGroupKey()` charge tous les statuts.
2. Le service compare les anciens drafts à la nouvelle structure en mémoire. Un groupe est considéré historique si le plus ancien horaire de ses Diffusion **actuellement published**, quel que soit le rang, est strictement antérieur à `now` ; il est écarté de cette analyse.
3. Pour un draft publié déplacé, la semaine source et la destination déjà publiée sont retenues ; pour un nouveau rang, sa destination déjà publiée ; pour une suppression, la semaine du passage publié. Disparition de l’origine/invalidation explicite : toutes les semaines publiées du groupe. Les semaines sont dédupliquées et triées.
4. Toutes les semaines retenues sont prévalidées par `GridUnpublicationService::previewWeek()` avant transaction. Une semaine legacy sans draft lié bloque l’opération ; une semaine sans published est ignorée.
5. Dans `wrapInTransaction()`, `applyWeekUnpublication()` dévalide les **semaines entières**, puis le synchroniseur modifie les données de travail ; flush final. Les variantes `InCurrentUnitOfWork` et `applyWeekUnpublication()` ne font ni flush ni transaction autonome. Une dévalidation de semaine peut aussi restaurer des drafts d’autres groupes présents cette semaine : le gel par groupe n’est pas un filtre supplémentaire de la dévalidation hebdomadaire.

### Synchronisation et gel historique

[ProgrammationAssignmentSynchronizer.php](../../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php) utilise `ProgrammationGridBuilder::buildRuleOccurrencesForWeek()` : règle fournie, état actif ignoré, mais règle supprimée et slots inactifs/supprimés exclus ; rediffusions conservées même hors semaine. Les nouveaux slots sans ID peuvent être résolus depuis l’objet Doctrine par rang. Les origines sont comparées à la date exacte de première diffusion ; aucune migration arbitraire vers une autre première occurrence.

| Changement dans un groupe modifiable | Effet sur les données de travail |
| --- | --- |
| Première occurrence disparue ou invalidation explicite | Suppression physique de tous les drafts et Pending actifs du groupe, sans nouveau Pending ; dismissed conservés. |
| Rang régulier existant déplacé/durée ou slot changé | Mise à jour du draft par rang, émission et clé conservées. |
| Nouveau rang régulier cohérent | Nouveau draft même émission/groupe ; manuels compatibles renumérotés après max des rangs réguliers valides, Diffusion liées synchronisées même publiées. |
| Rediffusion régulière supprimée ou rang devenu chronologiquement incohérent | Suppression du draft sans Pending de remplacement ; aucun reclassement d’un rang structurel supérieur en rang inférieur. |
| Rediffusion manuelle désormais avant la fin des réguliers valides | Retrait du draft puis restoreToPoolIfEligible() : retour seulement si option activée, aucune autre supplémentaire et aucun dismissed bloquant. |
| Groupe reconnu historique au moment du contrôle | Aucun changement de ses drafts ou Pending par le synchroniseur. |

Repères de frontière historique : `isHistoricalGroup()` est implémentée séparément dans MutationService et AssignmentSynchronizer, avec la même comparaison du minimum des horaires actuellement `published` à `now` (strictement `<`). Elle ne cherche pas spécifiquement `nombreDiffusion=1`. Une date égale à now, un groupe seulement draft, ou des Diffusion passées désormais unpublished ne gèlent pas le groupe. Le `now` optionnel est partagé par l’orchestrateur et son synchroniseur ; à défaut, l’orchestrateur utilise `new DateTimeImmutable()`, pas l’horloge du Parc.

La suppression de rang, le nouveau rang et les retours manuels sont planifiés par `findPublishedWeeksAffectedByStructuralChange()` ; l’invalidation explicite par `findPublishedWeeksAffectedByExplicitInvalidation()`. Un draft déjà existant **non publié** déplacé vers une semaine publiée ne passe pas par la branche de dévalidation de destination réservée à `isDraftCurrentlyPublished()` ; un rang entièrement nouveau la déclenche. Les groupes historiques sont écartés avant cette comparaison. Les opérations directes de drafts/Parc ne passent pas par ces deux méthodes : leur attribuer ce gel serait incorrect.

Le synchroniseur ne dépublie aucune Diffusion, mais peut actualiser le rang des Diffusion liées aux manuels conservés ; son compteur `unpublishedDiffusions` reste à zéro. Ses entrées autonomes `synchronizeRule()`/`invalidateRule()` font un flush, mais l’orchestration des contrôleurs utilise les variantes sans flush. Les Diffusion conservées ne sont pas purgées physiquement par ce mécanisme.

Vues : [admin/programmationRule/index.html.twig](../../../sitezinzine/templates/admin/programmationRule/index.html.twig), [_form.html.twig](../../../sitezinzine/templates/admin/programmationRule/_form.html.twig), [admin/programmationRuleSlot/index.html.twig](../../../sitezinzine/templates/admin/programmationRuleSlot/index.html.twig), formulaires create/edit de ces dossiers. Les listes affichent états/conflits et actions de transition ; [programmation_rule_slot_controller.js](../../../sitezinzine/assets/controllers/programmation_rule_slot_controller.js) adapte les champs de récurrence. Les décisions et mutations restent côté PHP.

## Flux Draft -> Diffusion -> Draft

### Tous les fichiers directement impliqués

Noyau du traitement serveur, à transmettre ensemble :

1. [sitezinzine/src/Controller/Admin/GrilleController.php](../../../sitezinzine/src/Controller/Admin/GrilleController.php)
2. [sitezinzine/src/Service/GridPublicationService.php](../../../sitezinzine/src/Service/GridPublicationService.php)
3. [sitezinzine/src/Service/GridUnpublicationService.php](../../../sitezinzine/src/Service/GridUnpublicationService.php)
4. [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
5. [sitezinzine/src/Repository/DiffusionRepository.php](../../../sitezinzine/src/Repository/DiffusionRepository.php)
6. [sitezinzine/src/Entity/DiffusionDraft.php](../../../sitezinzine/src/Entity/DiffusionDraft.php)
7. [sitezinzine/src/Entity/Diffusion.php](../../../sitezinzine/src/Entity/Diffusion.php)

Déclenchement, garde d’accès et affichage du résultat :

- [sitezinzine/templates/admin/grille/index.html.twig](../../../sitezinzine/templates/admin/grille/index.html.twig) : formulaires POST, CSRF et affichage du diagnostic.
- [sitezinzine/src/Service/GridViewBuilder.php](../../../sitezinzine/src/Service/GridViewBuilder.php) : choix draft/diffusion après redirection.
- [sitezinzine/templates/admin/grille/_grid.html.twig](../../../sitezinzine/templates/admin/grille/_grid.html.twig) : rendu des éléments.
- [sitezinzine/config/packages/security.yaml](../../../sitezinzine/config/packages/security.yaml) : firewall et hiérarchie de rôles.
- [sitezinzine/src/Entity/Emission.php](../../../sitezinzine/src/Entity/Emission.php) : émission source et durée de repli.

Pour analyser la constitution/renumérotation des groupes **avant** ce cycle, ajouter GridAssignmentService, GridDraftController, ProgrammationRule et ProgrammationRuleSlot, liés plus haut. Leurs actions ne sont pas appelées par `publishWeek()` ou `unpublishWeek()`. Les modules Stimulus ne réalisent pas la conversion de publication : les deux boutons sont des formulaires Twig.

### 1. Route, contrôle d’accès et sélection

`POST /admin/grille/{startOfWeek}/publish`, nom `admin.grille.publish`, appelle `GrilleController::publishWeek()`. Le contrôleur est soumis à `ROLE_ADMIN`. Il contrôle le jeton `_token` associé à `publish_grid_week_{startOfWeek}`, lit la date puis appelle `GridPublicationService::publishWeek()` ; DomainException/LogicException deviennent un flash d’erreur et une redirection.

`publishWeek()` ouvre `EntityManagerInterface::wrapInTransaction()` et délègue à **applyWeekPublication()**, qui recalcule previewWeekPublication(). Cette entrée applique les écritures et flush sans ouvrir de transaction : GridAssignmentService l’utilise dans sa propre transaction pour republier. Le diagnostic affiché auparavant n’est pas réutilisé comme décision persistante ; ce recalcul n’est pas un verrou SQL explicite.

`findPublishableByWeek(start,end)` fournit la sélection **brute d’origine** :

- `horaireDiffusion >= mardi 00:00` et `< mardi suivant 00:00` ;
- `deletedAt IS NULL` ;
- `publicationStatus = draft` ;
- émission jointe ; lien `publishedDiffusion` chargé par left join ;
- ordre horaire puis ID.

`resolveEffectivePublishableDrafts()` transforme ensuite cette sélection en paires `{draft, startsAt effectif}` en relisant `GridSlotArbitrationRepository::findRelevantForWeek()` :

| Cas | Sélection effective |
| --- | --- |
| Draft sans slot/ID, ou sans arbitrage | Horaire d’origine conservé. |
| Action cancel | Exclu ; il ne réserve pas sa Diffusion liée pour cette preview. |
| Reschedule dans la même semaine | Début déplacé, draft/slot/lien d’origine conservés. |
| Reschedule hors de la semaine | Exclu de la semaine d’origine. |
| Origine hors semaine, destination dans la semaine | Deuxième passe sur les arbitrages ; `DiffusionDraftRepository::findOneActiveDraftBySlotAndHoraire()` cherche le draft d’origine non supprimé de statut draft, puis ajoute la paire à la date déplacée. Déduplication par identité d’objet. |
| Horaire invalide dans la sélection brute | Conservé pour produire invalid_draft ; destination absente d’un reschedule : exclue. |

Le repository d’arbitrages exclut status=cancelled, pas uniquement les décisions unresolved. La clé utilisée est slotId + horaire d’origine exact. Un draft dévalidé reste sélectionnable avec son lien. Pas de condition de groupe complet : c’est le début **effectif** qui détermine la semaine de publication, pas la fin du passage ni la semaine du draft source.

### 2. Choisir la Diffusion cible

La preview charge `DiffusionRepository::findByWeek()` (tous statuts) et indexe les lignes par horaire exact ; la comparaison utilise les horaires **effectifs**. Elle réserve les IDs déjà liés aux seuls drafts effectivement retenus après arbitrage.

| Situation | Décision |
| --- | --- |
| Le draft possède `publishedDiffusion` | Mettre à jour cette même ligne ; vérifier les autres réservations au même horaire. |
| Sans lien, une diffusion au même horaire est réservée à un autre draft | Conflit bloquant `diffusion_reserved_by_other_draft`. |
| Sans lien, une seule diffusion libre au même horaire | Réutiliser cette ligne et réserver son ID. |
| Sans lien, aucune ou plusieurs diffusions libres | Créer une nouvelle ligne ; ne pas en choisir une arbitrairement parmi plusieurs. |

Un horaire de draft invalide produit un conflit. Une semaine vide n’est pas publiable. La preview collecte aussi les drafts futurs actifs de mêmes groupes depuis la borne de fin via `findFutureDraftsByAssignmentGroupKeys()`.

**Portée des conflits :** cette preview n’appelle pas `GridConflictDetector`. Elle ne constitue pas une validation générale des chevauchements de tous les intervalles. Les anciennes diffusions non utilisées ne sont ni supprimées ni explicitement dépubliées par `publishWeek()` ; leur statut antérieur reste inchangé. Elles restent `unpublished` si elles provenaient effectivement d’une dévalidation.

### 3. Écrire Diffusion et conserver DiffusionDraft

Les éléments sont traités par horaire effectif puis ID. Le service exige une émission persistée et un `nombreDiffusion >= 1`, réutilise/crée la cible puis copie :

| Donnée cible | Origine / traitement |
| --- | --- |
| `emission` | Émission du draft. |
| `nombreDiffusion` | Copie exacte ; pas de recalcul depuis l’historique ni de renumérotation à la publication. |
| `assignmentGroupKey` | Copie exacte, y compris une valeur nulle. |
| `publicationStatus` | `published` via `markAsPublished()`. |
| Horaire et durée | `getEffectiveDurationMinutes()` : durée propre puis durée d’émission. Si positive, `Diffusion::setSchedule()` recalcule la fin depuis le début **effectif** fourni par la preview. Sinon durée et fin sont nulles. |

La fin de Diffusion est recalculée depuis le début effectif et la durée, pas recopiée depuis la fin d’origine du draft. Le draft reste à sa date persistée d’origine, même si sa Diffusion est publiée dans une autre semaine.

Le **draft reste en base**, avec son même ID, son groupe, son rang, son type et son slot. `DiffusionDraft::markAsPublished()` renseigne son lien vers la cible réellement utilisée, son `publishedAt` et son statut `published`. Un premier `flush()` rend les Diffusion visibles au comptage du Parc, puis la population automatique décrite [ci-dessus](#alimentation-automatique-à-la-publication) et un second flush clôturent la transaction. Aucun draft de future rediffusion n’est créé par cette population : elle crée des Pending sans horaire.

### 4. Dévalidation et « restauration »

`POST /admin/grille/{startOfWeek}/unpublish`, nom `admin.grille.unpublish`, appelle `GrilleController::unpublishWeek()` avec le CSRF `unpublish_grid_week_{startOfWeek}` puis `GridUnpublicationService::unpublishWeek()`.

La preview normalise la semaine et utilise `findPublishedByWeek()` pour ne retenir que les Diffusion `published`. Elle retrouve leurs drafts par `findByPublishedDiffusionIds()` ; cette dernière méthode ne filtre pas le statut ni `deletedAt` du draft. **Toute diffusion sélectionnée doit posséder un draft lié.** Sinon `legacy_week_without_drafts` interdit la dévalidation automatique. Zéro diffusion donne `no_published_diffusions`.

Dans la transaction, la preview est recalculée ; pour chaque paire :

1. la Diffusion existante passe à `unpublished` ; elle reste en base ;
2. le draft existant passe à `draft`, son `publishedAt` devient null ;
3. `publishedDiffusion` est **conservé**, comme groupe, rang, slot et données d’affectation ;
4. le service flush les modifications.

« Restaurer un draft » signifie ici **changer l’état d’une ligne existante**, pas recréer une ligne depuis Diffusion. Le service ne copie pas les champs de la diffusion vers le draft et ne remet pas son `deletedAt` à null. Le lien permettra une prochaine mise à jour de la même Diffusion après édition du draft. Une diffusion issue du CRUD direct sans draft ne peut pas être reconstruite automatiquement par ce parcours.

```mermaid
sequenceDiagram
    participant U as Formulaire Twig
    participant C as GrilleController
    participant P as GridPublicationService
    participant D as DiffusionDraft
    participant F as Diffusion
    participant R as GridUnpublicationService
    U->>C: POST publish + CSRF
    C->>P: publishWeek(date)
    P->>P: Transaction et preview recalculée
    P->>F: Créer/réutiliser, copier données, published
    P->>D: published, publishedAt, lien vers F
    U->>C: POST unpublish + CSRF
    C->>R: unpublishWeek(date)
    R->>R: Transaction, vérifier tous les liens
    R->>F: unpublished, ligne conservée
    R->>D: draft, publishedAt null, lien conservé
```

### 5. Groupe réparti sur plusieurs semaines

Exemple : trois drafts de même clé, rang 1 en semaine A et rangs 2/3 en semaine B. Publier A ne publie que le rang 1. Les rangs 2/3 restent drafts et apparaissent dans `futureDraftsLeft` s’ils satisfont les filtres. Publier B copie leurs rangs et leur clé sans reconstruire le groupe.

Dévalider A avec le bouton hebdomadaire ne dévalide pas B : la sélection se fait par dates de Diffusion `published`, pas par clé de groupe. Un groupe peut donc être partiellement publié. En revanche, une mutation structurelle de règle peut dévalider plusieurs semaines dans la même transaction via ProgrammationRuleMutationService, décrit plus haut.

Les placements createManual()/Parc refusent les semaines publiées. Les autres parcours directs GridDraftController (déplacement/retrait manuels) restent différents de GridAssignmentService et des mutations de règle : les helpers de renumérotation et certaines suppressions chargent le groupe sans borne de semaine ni filtre de publication. Ils peuvent atteindre des drafts liés à des Diffusion déjà publiées ; les helpers synchronisent leur rang lié, mais les services de publication/dévalidation ne synchronisent pas automatiquement les autres changements de ces semaines. C’est un point à examiner pour tout changement relatif aux rediffusions, pas une propriété corrigée par cette documentation.

## Semaine draft et semaine affichée comme validée

| Aspect | Mode draft | Mode diffusion |
| --- | --- | --- |
| Déclenchement | Aucune Diffusion published dans la période | Au moins une Diffusion published dans la période |
| Hydratation | `DiffusionDraftRepository::findByWeek()` + recherches d’origines déplacées | `DiffusionRepository::findPublishedByWeek()` |
| Clé de rattachement | `(slotId, originalStartsAt ?? startsAt)` : retrouver le draft conservé à l’origine | `startsAt` effectif uniquement : retrouver la Diffusion publiée à destination |
| Interface | Affectations et actions d’édition | `data-grid-readonly-value=true`, fiches marquées en lecture seule |
| Bouton | Publication et diagnostic | Dévalidation si tous les liens sont disponibles |
| Impression | Refusée par le contrôleur | Autorisée |

L’hydratation administrative en mode diffusion filtre désormais `published`. En mode draft, `findByWeek()` ne restreint pas aux actifs publiables. Le programme public utilise également `findPublishedByWeek()`, avec ses occurrences régulières projetées et créneaux vides, voir [public-site.md](public-site.md). L’état d’une semaine n’est pas porté par une entité Week : c’est une déduction à partir des lignes.

Le verrou de lecture seule visible est côté interface. Ne pas le confondre avec une vérification de semaine publiée dans chacune des routes de mutation : ces contrôleurs n’appellent pas systématiquement `hasDiffusionsBetween()` avant d’écrire.

L’hydratation publiée (`GridViewBuilder::hydrateDiffusionGrid()`) indexe les Diffusion par leur horaire exact `Y-m-d H:i:s`, sans relation slot. Les segments bloquants consomment une ligne au **startsAt effectif**, sans repli sur originalStartsAt. `GridOccurrenceProjectionService::buildProjectedSegment()` fournit ce startsAt à destination et conserve originalStartsAt comme métadonnée ; `GridPublicationService::resolveEffectivePublishableDrafts()` et `applyWeekPublication()` publient à cette même destination. Les lignes restantes deviennent `manualDraftsByDay` avec `draftType=validated_diffusion`, `draftId=null`, `diffusionId`, rang et clé conservés. Plusieurs lignes au même horaire se remplacent dans l’index associatif ; le rattachement ne vérifie toujours ni slot ni groupe/rang.

La recherche par origine reste réservée au mode Draft (`hydrateDraftGrid()`) : le draft n’a pas changé d’horaire après arbitrage. Cette distinction origine/effectif est explicite dans le code actuel ; le diagnostic d’un rattachement publié privilégiant l’origine ne s’applique plus.

Tests de rattachement dans [GridViewBuilderTest.php](../../../sitezinzine/tests/Service/GridViewBuilderTest.php), tous unitaires avec repositories, builder, projection et détecteur simulés :

| Méthode | Assertions réellement présentes |
| --- | --- |
| `testDraftModeLoadsRescheduledDraftUsingOriginalOccurrence()` | Draft recherché par slot/date d’origine, puis affecté au segment déplacé. |
| `testDiffusionModeHydratesRescheduledSegmentAtEffectiveTime()` | Segment 10 h → 14 h : la Diffusion A à 14 h est affectée, avec son ID/émission/groupe ; la Diffusion B à 10 h reste indépendante dans manualDraftsByDay ; A n’y est pas dupliquée. |
| `testDiffusionModeHydratesRescheduledSegmentFromPreviousWeek()` | Origine le 7 octobre, destination le 14 : le segment de destination reçoit la Diffusion, son émission et son groupe ; aucune ligne non rattachée pour cette Diffusion. |

[GridPublicationServiceTest.php](../../../sitezinzine/tests/Service/GridPublicationServiceTest.php), `testPublishWeekUsesEffectiveRescheduledTimeFromPreview()`, vérifie séparément la date de début/fin publiée à destination. Ces assertions couvrent la jonction par des tests isolés, pas un cycle intégré publication réelle → relecture → projection/hydratation réelles → rendu Twig/navigateur. Les cas legacy sans draft lié restent explicitement refusés par la dévalidation, sans reconstruction automatique.

Le badge et le style de ces passages manuels utilisent leur `nombreDiffusion`, même quand le type est `validated_diffusion` : [GridTemplateTest.php](../../../sitezinzine/tests/Twig/Admin/GridTemplateTest.php) rend `_grid.html.twig` et vérifie « 1re diff », « ↺ Rediff 1/2 » et la classe `postit--manual-rebroadcast`. Il ne teste ni le panneau du Parc ni le JavaScript.

## Twig, sidebar et Stimulus

[index.html.twig](../../../sitezinzine/templates/admin/grille/index.html.twig) fournit la semaine, le diagnostic, les formulaires et la sidebar ; [_grid.html.twig](../../../sitezinzine/templates/admin/grille/_grid.html.twig) fournit les éléments et leurs attributs `data-*`. Les impressions sont [print.html.twig](../../../sitezinzine/templates/admin/grille/print.html.twig) et [print_announcements.html.twig](../../../sitezinzine/templates/admin/grille/print_announcements.html.twig), cette dernière alimentée par [WeeklyAnnouncementPrintBuilder.php](../../../sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php).

| Module exact | Fonction |
| --- | --- |
| [sitezinzine/assets/controllers/grid_controller.js](../../../sitezinzine/assets/controllers/grid_controller.js) | Contrôleur principal, état de sélection/recherche/mode et délégation ; gardes readonly. |
| [sitezinzine/assets/controllers/grid/sidebar.js](../../../sitezinzine/assets/controllers/grid/sidebar.js) | Résumé de sélection, informations de programmation et lecture du groupe via draftId. |
| [sitezinzine/assets/controllers/grid/emissions.js](../../../sitezinzine/assets/controllers/grid/emissions.js) | Candidats réguliers/spéciaux, recherche, affectation, directs et retrait. |
| [sitezinzine/assets/controllers/grid/drafts.js](../../../sitezinzine/assets/controllers/grid/drafts.js) | Créations/déplacements/suppressions manuels et modale de rediffusions. |
| [sitezinzine/assets/controllers/grid/pendingRebroadcasts.js](../../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js) | Liste et mutations du Parc ; [contrat et frontend](#contrat-json-et-frontend-du-parc). |
| [sitezinzine/assets/controllers/grid/dragDrop.js](../../../sitezinzine/assets/controllers/grid/dragDrop.js) | Placement depuis jour/cellule et retour au réservoir. |
| [sitezinzine/assets/controllers/grid/arbitration.js](../../../sitezinzine/assets/controllers/grid/arbitration.js) | Appels des routes d’arbitrage et navigation vers la semaine cible. |
| [sitezinzine/assets/controllers/grid/rebroadcastModal.js](../../../sitezinzine/assets/controllers/grid/rebroadcastModal.js) | Choix de traitement des rediffusions liées à une occurrence. |
| [sitezinzine/assets/controllers/grid/conflicts.js](../../../sitezinzine/assets/controllers/grid/conflicts.js) | Résumés et boutons d’arbitrage des conflits. |
| [sitezinzine/assets/controllers/grid/postitRenderer.js](../../../sitezinzine/assets/controllers/grid/postitRenderer.js) | Étiquettes, badges et styles des éléments. |
| [sitezinzine/assets/controllers/grid/api.js](../../../sitezinzine/assets/controllers/grid/api.js) | Requêtes HTTP et réponses JSON. |
| [sitezinzine/assets/controllers/grid/utils.js](../../../sitezinzine/assets/controllers/grid/utils.js) | Lecture de données d’élément, échappement et mise à jour visuelle. |

La sidebar n’est pas la source de vérité du groupe ; elle demande les lignes au backend. Les listes ponctuelles choisissent les requêtes `findSpecialCandidatesForRegularCategory()` ou `findSpecialCandidatesForNonRegularCategory()` selon `ProgrammationRuleRepository::hasActiveRuleForCategory()`.

L’impression `GrilleController::printWeek()` transmet `playlistWeek` calculé par `getPlaylistWeekNumber()` : cycle 1–4, semaine radio du 08/09/2026 = 2, modulo adapté aux semaines antérieures. `ProgrammationGridBuilder` expose `category` et `categoryEditorId` ; l’hydratation publiée de GridViewBuilder marque `isAix` pour l’éditeur de catégorie ID 2, utilisé dans `admin/grille/print.html.twig`.

## Tests par workflow et niveau réel

Tous les chemins ci-dessous sont sous `sitezinzine/tests/`, inventoriés avec leurs méthodes dans [files.md](../files.md#tests). « — » signifie aucun test dédié identifié pour ce niveau dans ce workflow.

| Workflow | Unitaires / doubles | Service avec persistance / repository | Contrôleur / fonctionnel | Limite |
| --- | --- | --- | --- | --- |
| Règles / conflits structurels | `Service/ProgrammationRuleConflictCheckerTest.php`, `Entity/ProgrammationRuleTest.php`, `Entity/ProgrammationRuleSlotTest.php` | `Repository/ProgrammationRuleRepositoryTest.php`, `Repository/ProgrammationRuleSlotRepositoryTest.php` | `Controller/Admin/ProgrammationRuleControllerTest.php`, `ProgrammationRuleSlotControllerTest.php` (actions directes) ; `Functional/ProgrammationRuleWorkflowTest.php` | Absence de comparaison HTTP dédiée des deux écrans pour une règle active conflictuelle. |
| Synchronisation / invalidation | Builder testé avec doubles dans `Service/ProgrammationGridBuilderTest.php` | `Service/ProgrammationAssignmentSynchronizerTest.php` et `ProgrammationRuleMutationServiceTest.php` sont **KernelTestCase avec persistance**, malgré leur dossier Service : déplacement/ajout/retrait, historique, semaines impactées et prévalidation globale | ProgrammationRuleWorkflowTest : conflits corrigés/réactivation, purge future, gel commencé, déplacement publié futur | Les variantes directes de drafts/Parc ne sont pas couvertes par le gel de ces seules suites. |
| Affectation / groupes / retour au Parc | — (aucune suite unitaire autonome d’affectation actuelle) | `Integration/GridAssignmentServiceTest.php`, repositories Draft/Pending | `Controller/Admin/GridDraftControllerTest.php` (WebTestCase) : créations manuelles/régulières, retrait individuel au Parc et renumérotation | Tests JS isolés et vrais cycles Stimulus décrits ci-dessous ; pas de navigateur natif. |
| Publication / dévalidation | `Service/GridPublicationServiceTest.php`, `GridUnpublicationServiceTest.php` | `Integration/GridPublicationServiceTest.php`, `GridUnpublicationServiceTest.php`, `GridPublicationCycleTest.php` ; repositories Draft/Diffusion | `Controller/Admin/GrilleControllerTest.php` (actions directes) | Cycle de lignes/liens/rangs vérifié ; ne démontre pas une validation générale des chevauchements. |
| Hydratation / projections / arbitrages | `Service/GridViewBuilderTest.php`, `GridOccurrenceProjectionServiceTest.php`, `GridConflictDetectorTest.php`, `GridPlacementConflictServiceTest.php` | `Repository/GridSlotArbitrationRepositoryTest.php` | GrilleControllerTest pour décisions ; `Twig/Admin/GridTemplateTest.php` pour badges/classes de rang | Projection de rendu distincte de resolveEffectivePublishableDrafts() ; Service/GridPublicationServiceTest couvre les horaires déplacés publiés. |
| Parc : population / consommation | `Service/PendingRebroadcastServiceTest.php`, `RegularRebroadcastPlacementServiceTest.php`, appel du populator simulé dans GridPublicationServiceTest | `Repository/PendingRebroadcastRepositoryTest.php` : groupe, émission, IDs actifs et dismissed ; DiffusionRepositoryTest : comptage SQL émission/groupe | `Controller/Admin/PendingRebroadcastControllerTest.php` (WebTestCase) : duplication, suppression/404, placement/refus ; GridDraftControllerTest : retour individuel | GET historique/futurs drafts testé et panneau couvert sous jsdom ; vrai populator testé séparément dans PendingRebroadcastServiceIntegrationTest ; pas de scénario positif de toute la chaîne publishWeek() → population réelle → GET identifié. |
| Couverture legacy des rediffusions | `Service/GridRebroadcastCoverageServiceTest.php` | `Integration/GridRebroadcastCoverageServiceTest.php` | — | Le service n’est pas appelé par les contrôleurs ; ne pas attribuer ces tests au cycle de publication. |

## Tests JavaScript et interactions actuelles

Sources et scénarios vérifiés au 4 novembre 2026 ; **18 suites présentes**, sans exécution ni taux de couverture revendiqué dans cette tâche. Vitest/jsdom exécute le JavaScript avec DOM simulé ; KernelBrowser/PHPUnit n’exécute pas ces interactions. Chemins des tests ci-dessous sous `sitezinzine/tests/js/`.

| Workflow | Source → suite | Assertions utiles et limites |
| --- | --- | --- |
| Parc | `assets/controllers/grid/pendingRebroadcasts.js` → [pendingRebroadcasts.test.js](../../../sitezinzine/tests/js/controllers/grid/pendingRebroadcasts.test.js) | GET/mutations simulés, cartes/tooltip échappés, recherche accents/casse, compteur, readonly, retry, bouton, confirmation et reload après placement ; deux types de cartes, sources drag distinctes et boutons non réguliers désactivés. Le GET PHP enrichi est testé séparément par PendingRebroadcastControllerTest. |
| Affecter / retirer | `grid/emissions.js`, `grid/utils.js` → [emissions.test.js](../../../sitezinzine/tests/js/controllers/grid/emissions.test.js), [utils.test.js](../../../sitezinzine/tests/js/controllers/grid/utils.test.js) | Origine avant destination, seuil recherche, direct proposé, affectation, catégorie, retrait et reload pour projection/propagation ; aucune validation des écritures PHP. |
| Dépôt / drafts | `grid/dragDrop.js`, `grid/drafts.js` → [dragDrop.test.js](../../../sitezinzine/tests/js/controllers/grid/dragDrop.test.js), [drafts.test.js](../../../sitezinzine/tests/js/controllers/grid/drafts.test.js) | Dates radio, routage des sources, verrouillage, limites visuelles, POST des créations/déplacements/suppressions et modes single/rebroadcasts/group. La suppression dans la modale lit maintenant startsAt depuis data-delete-rebroadcast-starts-at, puis sauvegarde/recharge ; le test vérifie ce succès. |
| Arbitrer | `grid/arbitration.js`, `grid/rebroadcastModal.js` → [arbitration.test.js](../../../sitezinzine/tests/js/controllers/grid/arbitration.test.js), [rebroadcastModal.test.js](../../../sitezinzine/tests/js/controllers/grid/rebroadcastModal.test.js) | Confirmation d’annulation **avant** demande de stratégie ; week propose keep/move/cancel, custom ajoute custom, cancel propose keep/cancel. Retour/Escape/backdrop renvoient dismiss et interrompent l’appelant sans POST ; la modale de restauration peut aussi être abandonnée sans action. |
| Présenter les conflits | `grid/conflicts.js`, `grid/postitRenderer.js` → [conflicts.test.js](../../../sitezinzine/tests/js/controllers/grid/conflicts.test.js), [postitRenderer.test.js](../../../sitezinzine/tests/js/controllers/grid/postitRenderer.test.js) | Déduplication, badges/rangs, styles, cartes d’arbitrage et échappement. Pas de recalcul des conflits structurels : les deux index Rule/Slot sont toujours du PHP/Twig. |
| Sidebar | `grid/sidebar.js` → [sidebar.test.js](../../../sitezinzine/tests/js/controllers/grid/sidebar.test.js) | Ghost recouvert distinct de l’émission, readonly, sélection manuelle et groupe. Garde anti-réponse tardive dans loadLinkedDiffusions() **et** dans selectSlot() après son await ; ne pas généraliser aux autres fetch de candidats. |
| Cycle de grille | `grid_controller.js` → [grid_controller.test.js](../../../sitezinzine/tests/js/controllers/grid_controller.test.js) | Stimulus réel pour connect/actions/disconnect, readonly, panneaux/session, debounce, timers annulés et reconnexion sans double listener de drop sur les jours. connect() utilise un AbortController pour ses listeners jour/pools/corbeille ; disconnect() abort et clearTimeout, puis retire resize. |
| Créneau de règle | `programmation_rule_slot_controller.js` → [programmation_rule_slot_controller.test.js](../../../sitezinzine/tests/js/controllers/programmation_rule_slot_controller.test.js) | Activation mensuel, remise à zéro hebdo et weekOffset conservé ; validation serveur dans FormType/contrôleur testée séparément. |
| Formulaire d’émission | `emission_form_controller.js` → [emission_form_controller.test.js](../../../sitezinzine/tests/js/controllers/emission_form_controller.test.js) | Defaults, URL/personnes/groupes, erreur HTTP, annulation de requêtes ; pas une preuve de tous les ordres concurrents possibles. |

Autres suites : [carousel_controller.test.js](../../../sitezinzine/tests/js/controllers/carousel_controller.test.js) avec Glide simulé ; [flatpickr_controller.test.js](../../../sitezinzine/tests/js/controllers/flatpickr_controller.test.js) avec Flatpickr/locale simulés ; [turbo_controller.test.js](../../../sitezinzine/tests/js/controllers/turbo_controller.test.js) pour audio/stockage/événements avec média simulé ; [return_controller.test.js](../../../sitezinzine/tests/js/controllers/return_controller.test.js) avec Turbo.visit simulé. Les fiches de [files.md](../files.md#tests) recensent chaque suite.

Le vrai drag & drop, layout, cache Turbo, rechargement et serveur ne sont pas exécutés par ces mocks. Aucune suite dédiée aux contrôleurs TinyMCE, annonces, image modale, troncature, filtres de thèmes ou reset_form ni aux entrées app/bootstrap n’est présente. [setup.js](../../../sitezinzine/tests/js/setup.js) interdit le réseau non simulé et nettoie DOM/stockage/mocks/timers ; [support/dom.js](../../../sitezinzine/tests/js/support/dom.js) gère le cycle Stimulus, promesses contrôlées et Location simulée.

## Tests à transmettre avec le cycle

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php) : actions du contrôleur, rendu, publication/dévalidation, redirections et erreurs.
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../../sitezinzine/tests/Service/GridPublicationServiceTest.php) : preview, bornes radio, choix create/update, réservations, conservation des rangs et drafts futurs.
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php) : preview, refus legacy et transitions.
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../../sitezinzine/tests/Integration/GridPublicationServiceTest.php) : création, réemploi et conflits avec persistance.
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php) : restauration d’état et maintien du lien.
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../../sitezinzine/tests/Integration/GridPublicationCycleTest.php) : cycle publication → dévalidation → édition → republication, identité conservée et champs actualisés.
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php) et [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php) : sélections SQL.
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../../sitezinzine/tests/Entity/DiffusionDraftTest.php) et [sitezinzine/tests/Entity/DiffusionTest.php](../../../sitezinzine/tests/Entity/DiffusionTest.php) : invariants du modèle.

Pour l’amont et le rendu : [GridDraftControllerTest.php](../../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php), [GridAssignmentServiceTest.php](../../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php), [ProgrammationGridBuilderTest.php](../../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php), [GridOccurrenceProjectionServiceTest.php](../../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php), [GridConflictDetectorTest.php](../../../sitezinzine/tests/Service/GridConflictDetectorTest.php), [GridViewBuilderTest.php](../../../sitezinzine/tests/Service/GridViewBuilderTest.php), [GridRebroadcastCoverageServiceTest.php](../../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php). La cartographie fournit toutes les autres fiches et méthodes de test. Les tests n’ont pas été exécutés pour cette tâche documentaire ; leur présence ne vaut pas validation des modifications locales.

Tests des règles et du Parc :

- [ProgrammationRuleConflictCheckerTest.php](../../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php) : adjacence/chevauchement, parités, cycles mensuels et phase, validité, conflits internes et réactivation ; nouveaux scénarios de rediffusions mensuelles (occurrence propre et origine), et de rediffusions hebdomadaires de parités identiques/opposées.
- [ProgrammationAssignmentSynchronizerTest.php](../../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php) : rangs ajoutés/déplacés/supprimés, retour au Parc, disparition d’origine, gel historique et nouveaux slots sans ID.
- [ProgrammationRuleMutationServiceTest.php](../../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php) : semaines source/destination, absence de changement, prévalidation globale, invalidation multi-semaines et groupes historiques.
- [ProgrammationRuleWorkflowTest.php](../../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php) : conflit puis correction/réactivation, désactivation avec purge des données de travail futures, déplacement d’une rediffusion publiée future et conservation d’un groupe commencé.
- [PendingRebroadcastControllerTest.php](../../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php), [PendingRebroadcastRepositoryTest.php](../../../sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php), [PendingRebroadcastTest.php](../../../sitezinzine/tests/Entity/PendingRebroadcastTest.php) : duplication, placement, durée de repli, conflits et suppression d’une seule occurrence ; recherches par groupe/émission et invariants du Pending.
- [GridPlacementConflictServiceTest.php](../../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php) : arbitrages, exclusion du draft déplacé et semaine projetée. GridDraftControllerTest inclut les rediffusions des groupes réguliers et leur retour individuel au Parc ; Integration/GridAssignmentServiceTest.php vérifie le retrait des Pending du seul groupe concerné.

Les suites dédiées à PendingRebroadcastService et RegularRebroadcastPlacementService sont décrites dans la section Parc. [GridDraftOverlapServiceTest.php](../../../sitezinzine/tests/Service/GridDraftOverlapServiceTest.php) teste ses filtres isolés ; aucun appel applicatif au service identifié.

## Limites constatées lors de la revalidation du 4 novembre 2026

Le contrôle de placement partagé est GridPlacementConflictService : builder régulier → projection d’arbitrage → GridConflictDetector ; requête Draft non supprimé, puis exclusion de l’origine régulière annulée/déplacée. findRelevantForWeek() sélectionne origine ou destination dans la semaine ; destination entrante reconstruite par projection. Les conflits structurels du checker restent distincts. La construction du contrôle régulier ne porte que sur la semaine du début du placement : les occupations débordant mardi/minuit sans draft matérialisé ne sont pas couvertes par cette seule fenêtre. Constat de portée du code, aucune correction ici.

Les fichiers de résultats PHPUnit ne constituent pas la preuve d’une exécution de cette tâche. Ni PHPUnit ni Vitest lancés ; assertions lues. Pas de nouvelle règle chronologique inventée pour les rediffusions manuelles : le rang réservé ne crée pas à lui seul une interdiction de placement avant le manual_special. État des migrations déployées et interactions en navigateur natif non établis.

## Numérotation synchronisée, sidebar et impressions : navigation actuelle

| Workflow | Code exécuté | Tests / limites |
| --- | --- | --- |
| Modification structurelle et rangs manuels restants | ProgrammationRuleMutationService::synchronizeAfterStructuralChange() → dévalidation des semaines affectées → ProgrammationAssignmentSynchronizer::synchronizeGroup(). Après ajout/retrait des réguliers et retrait des manuels incompatibles : maximum des rangs structurels valides, tri des manuels compatibles par horaire, numéros successifs dès max+1 ; copie du rang vers toute Diffusion liée. Aucun compactage des rangs réguliers ; groupes historiques gelés. Aucun flush interne ajouté. | Service/ProgrammationRuleMutationServiceTest.php::testAddingRegularRankRenumbersRemainingPublishedManualRebroadcast() vérifie R1/R2/R3 et manuel/Diffusion liée à4, ID/horaire/statut/lien conservés dans une autre semaine. |
| Placement Pending après dévalidation | RegularRebroadcastPlacementService::place() réserve également maxLinkedRebroadcastRank : les liens vers Diffusion unpublished occupent toujours leur rang. renumberManualRebroadcasts() reprend les rangs liés et numérote les autres ; pas recalcul global de l’historique. | Controller/Admin/PendingRebroadcastControllerTest.php::testPlaceManualGroupPendingReservesUnpublishedLinkedRebroadcastRank() ; lire les assertions actuelles, ne pas conserver le statut RED d’une ancienne exécution. |
| Déplacement/retrait/ajout manuel | GridDraftController::renumberRegularGroupManualRebroadcasts(), renumberDraftGroupChronologically() et branche delete : mettent aussi à jour nombreDiffusion de la Diffusion liée. Les horaires/statuts restent ceux du cycle existant. | Controller/Admin/GridDraftControllerTest.php et Integration/GridPublicationCycleTest.php. |
| Tooltip du parc (groupe) | PendingRebroadcastController::index() → findByAssignmentGroupKey() des repos Diffusion/Draft → previousDiffusions → grid/pendingRebroadcasts.js::buildPendingRebroadcastCard(). Filtrage par émission du Pending et clé ; lien inter-émissions affiche le draft courant ; lien de même émission unpublished remplace sa ligne, published reste référence. Aucun filtre temporel, limite ou projection. | testIndexUsesRescheduledDraftDateForUnpublishedLinkedDiffusionWithoutDuplicate(), testIndexKeepsPublishedDiffusionDateWhenLinkedDraftHasDifferentSchedule() dans PendingRebroadcastControllerTest. Les groupes rule_ actifs sont visibles ; les deux tests de réaffectation sont détaillés dans la section Parc. |
| Historique des cartes sidebar (émission) | GrilleController::candidates()/specialCandidates() → DiffusionRepository::findPublishedHistoryForEmissionIds(ids,6). total=COUNT des lignes published par émission, tous groupes et clés nulles inclus, sans filtre date ni calcul par nombreDiffusion ; items=6 derniers par date/ID ; remaining calculé au contrôleur. | Repository/DiffusionRepositoryTest.php::testFindPublishedHistoryForEmissionIdsSeparatesEmissionsAndLimitsHistory() ; Controller/Admin/GrilleControllerTest.php ; JS emissions.test.js. Cet historique est distinct du tooltip de groupe du parc. |
| Compteur Déjà diffusée | EmissionRepository::findSpecialCandidatesForRegularCategory()/findSpecialCandidatesForNonRegularCategory() : COUNT(d.id), LEFT JOIN filtré sur publicationStatus=published, groupé par émission ; normalizeSpecialCandidateRows() → playCount → playLabel. Pas de Draft, pas de MAX(nombreDiffusion), historique sans clé inclus. countSpecialCandidatesFor… compte les émissions candidates, pas leurs passages. | Repository/EmissionRepositoryTest.php ; tests contrôleur du contrat JSON. |
| Rendu tooltips sidebar | assets/controllers/grid/emissions.js::buildEmissionHistoryTooltip() appelé par renderEmissions()/renderSpecialEmissions(). Texte Jamais diffusé ou total publié, dates/rangs, six couleurs de groupes réutilisées localement ; marqueur legacy sans clé et remaining plus anciennes. Données échappées. CSS emission-card__tooltip dans admin/grille/index.html.twig, survol ; pas bibliothèque de placement ni garantie clavier/tactile. | js/controllers/grid/emissions.test.js : historique, aucun publié, ponctuelle et drag inchangé, échappement. |
| Catégorie après reload de placement | grid_controller.js::specialCategoryChanged() mémorise gridSpecialCategoryId ; connect() restaure seulement une option encore disponible ; showSpecialMode() recharge loadSpecialCandidates() si catégorie sélectionnée. Mode gridCurrentMode et position restent distincts. emissions.js reconstruit cartes et listeners via makeDraggable(). | js/controllers/grid_controller.test.js et emissions.test.js ; aucun changement d’affectation régulière impliqué. |
| Grille imprimable | GrilleController::printWeek() → GridViewBuilder (semaine validée) → admin/grille/print.html.twig. isAix : éditeur de catégorie ID2 ; classe print-postit--aix pour réguliers et passages manuels. CSS actuel : fond de base #f2f2f2 (également empty, qui ne change que la bordure pointillée), Aix #d9d9d9. @media print : print-color-adjust/exact et variante Aix affectée ; positions/dimensions inchangées. Bouton window.print(), pas moteur JS de coloration. | Contrôles visuels A4/A3/noir et blanc non exécutés ; réglages navigateur/imprimante peuvent neutraliser les fonds. Le gris de base actuel s’applique aussi à l’aperçu HTML imprimable, distinct de la grille admin. |

Limites conservées : état déployé, migrations appliquées et rendu navigateur non prouvés par ces fichiers. Une occurrence régulière uniquement projetée n’est pas une Diffusion/Draft persistée ; elle n’entre pas automatiquement dans previousDiffusions. Un lien vers une Diffusion d’un autre groupe n’est pas fusionné. Le CSS du parc utilise une liste scrollable : vérifier le JSON/DOM avant d’attribuer une date invisible à un filtre métier. Aucun test lancé pour cette tâche documentaire.

## Zones à ne pas déduire de l’index

- Un historique sans draft identifiable ne permet pas de qualifier sûrement un passage comme régulier ou supplémentaire. RegularPendingVisibility conserve alors la visibilité antérieure ; aucun rapprochement par date/rang n’est inventé.
- La consultation générique du groupe et le tooltip d’un Pending sont deux contrats distincts : le premier peut inclure plusieurs émissions ayant partagé la clé, le second filtre l’émission du Pending.
- Le gel historique concerne les mutations structurelles, pas l’annulation datée. Les tests d’annulation passés couvrent le cycle publication/dévalidation/revalidation ; ils ne prouvent pas toutes les combinaisons ultérieures de mutations structurelles après compactage.
- État de préproduction, migrations réellement appliquées et rendu navigateur natif ne se déterminent pas depuis ce checkout.
