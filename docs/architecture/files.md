# Cartographie des fichiers

[Accueil](README.md) · [Dictionnaire](search-index.md)

Chemins relatifs à la racine Git. Révision ciblée de la version 1.0.139 (`52feda2`). Les dépendances et les appelants sont des repères statiques. Les tests cités peuvent utiliser une classe comme fixture. L’inventaire est sélectif.

## Controllers

### sitezinzine/src/Controller/Admin/AdminController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/AdminController.php)

**Rôle :** Construit le tableau de bord administratif.

**Fonctionnalités principales :**

- Préfixe de classe `/admin`, préfixe de nom `admin.`.
- `/admin/` — `admin.index` ; méthodes HTTP non restreintes → `AdminController::index()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- `ROLE_USER` donne accès à l’accueil. Les fiches à finaliser sont limitées à l’utilisateur, sauf pour le super-administrateur. Pour `ROLE_ADMIN` et les rôles qui en héritent, `index()` complète les semaines de `weeksAwaitingValidation()` avec `hasDraftConflicts()`. [index.html.twig](../../sitezinzine/templates/admin/index.html.twig) conserve le journal et les fiches à finaliser, ouvre la grille et propose la validation avec `returnTo=dashboard`. Un conflit laisse la semaine visible et désactive le bouton.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/AdminControllerTest.php](../../sitezinzine/tests/Controller/Admin/AdminControllerTest.php)

### sitezinzine/src/Controller/Admin/AnnonceAdminController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php)

**Rôle :** Liste, édite, valide et masque les annonces soumises.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/annonce`, préfixe de nom `admin.annonce.`.
- `/admin/annonce/` — `admin.annonce.index` ; GET → `AnnonceAdminController::index()`.
- `/admin/annonce/{id}/edit` — `admin.annonce.edit` ; GET, POST → `AnnonceAdminController::edit()`.
- `/admin/annonce/{id}` — `admin.annonce.show` ; GET → `AnnonceAdminController::show()`.
- `/admin/annonce/{id}` — `admin.annonce.softDelete` ; DELETE → `AnnonceAdminController::remove()`.
- `/admin/annonce/{id}/valid` — `admin.annonce.valid` ; POST → `AnnonceAdminController::valid()`.
- `/admin/annonce/{id}/unvalid` — `admin.annonce.unvalid` ; POST → `AnnonceAdminController::unvalid()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)
- [sitezinzine/src/Form/AnnonceType.php](../../sitezinzine/src/Form/AnnonceType.php)
- [sitezinzine/src/Repository/AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- `ROLE_EDITOR`. La modération vérifie un jeton CSRF propre à l’action et à l’annonce pour valider, invalider ou supprimer logiquement.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php](../../sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php)

### sitezinzine/src/Controller/Admin/CategorieController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/CategorieController.php)

**Rôle :** Gère les listes, fiches et formulaires de catégories.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/categorie`, préfixe de nom `admin.categorie.`.
- `/admin/categorie/{id}` — `admin.categorie.show` ; GET → `CategorieController::show()`.
- `/admin/categorie/{id}/edit` — `admin.categorie.edit` ; GET, POST → `CategorieController::edit()`.
- `/admin/categorie/create` — `admin.categorie.create` ; GET, POST → `CategorieController::create()`.
- `/admin/categorie/{id}` — `admin.categorie.softDelete` ; DELETE → `CategorieController::remove()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_USER en entrée ; création ROLE_ADMIN ; édition/suppression selon administrateur ou titulaire ; code slug restauré pour les non-super-admins.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/CategorieControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieControllerTest.php)

### sitezinzine/src/Controller/Admin/CategorieTagImageController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php)

**Rôle :** Administre les images annuelles de tags MP3.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/categorieTagImage`, préfixe de nom `admin_categorieTagImage_`.
- `/admin/categorieTagImage/` — `admin_categorieTagImage_index` ; GET → `CategorieTagImageController::index()`.
- `/admin/categorieTagImage/create` — `admin_categorieTagImage_create` ; GET, POST → `CategorieTagImageController::create()`.
- `/admin/categorieTagImage/{id}/edit` — `admin_categorieTagImage_edit` ; GET, POST → `CategorieTagImageController::edit()`.
- `/admin/categorieTagImage/{id}/delete` — `admin_categorieTagImage_delete` ; POST → `CategorieTagImageController::delete()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Form/CategorieTagImageType.php](../../sitezinzine/src/Form/CategorieTagImageType.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Persistance et suppression physique ; CSRF pour supprimer ; accès minimal /admin fourni par security.yaml, sans IsGranted supplémentaire dans cette classe.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php)

### sitezinzine/src/Controller/Admin/EditeurController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/EditeurController.php)

**Rôle :** CRUD des éditeurs et consultation de leurs émissions.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/editeur`, préfixe de nom `admin.editeur.`.
- `/admin/editeur/` — `admin.editeur.index` ; méthodes HTTP non restreintes → `EditeurController::index()`.
- `/admin/editeur/{id}` — `admin.editeur.show` ; GET → `EditeurController::show()`.
- `/admin/editeur/{id}/edit` — `admin.editeur.edit` ; GET, POST → `EditeurController::edit()`.
- `/admin/editeur/create` — `admin.editeur.create` ; méthodes HTTP non restreintes → `EditeurController::create()`.
- `/admin/editeur/{id}` — `admin.editeur.delete` ; DELETE → `EditeurController::remove()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Form/EditeurType.php](../../sitezinzine/src/Form/EditeurType.php)
- [sitezinzine/src/Repository/EditeurRepository.php](../../sitezinzine/src/Repository/EditeurRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Les attributs ROLE_ADMIN et ROLE_SUPER_ADMIN sont cumulatifs ; suppression physique.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/EditeurControllerTest.php](../../sitezinzine/tests/Controller/Admin/EditeurControllerTest.php)

### sitezinzine/src/Controller/Admin/EmissionController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/EmissionController.php)

**Rôle :** Gère les émissions personnelles, la recherche globale, les formulaires et les uploads audio.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/emission`, préfixe de nom `admin.emission.`.
- `/admin/emission/` — `admin.emission.index` ; méthodes HTTP non restreintes → `EmissionController::index()`.
- `/admin/emission/{id}` — `admin.emission.show` ; GET → `EmissionController::show()`.
- `/admin/emission/create` — `admin.emission.create` ; méthodes HTTP non restreintes → `EmissionController::create()`.
- `/admin/emission/{id}/edit` — `admin.emission.edit` ; GET, POST → `EmissionController::edit()`.
- `/admin/emission/{id}` — `admin.emission.delete` ; DELETE → `EmissionController::delete()`.
- `/admin/emission/rechercheadmin` — `admin.emission.rechercheadmin` ; méthodes HTTP non restreintes → `EmissionController::search()`.
- `/admin/emission/{id}/mark-completed` — `admin.emission.mark_completed` ; POST → `EmissionController::markCompleted()`.
- `/admin/emission/users-for-category/{id}` — `admin.emission.users_for_category` ; GET → `EmissionController::usersForCategory()`.


**Dépend principalement de :**

- [sitezinzine/src/Controller/Traits/ReturnToTrait.php](../../sitezinzine/src/Controller/Traits/ReturnToTrait.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Exception/Mp3OperationFailure.php](../../sitezinzine/src/Exception/Mp3OperationFailure.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Service/EmissionUserChoicesProvider.php](../../sitezinzine/src/Service/EmissionUserChoicesProvider.php)
- [sitezinzine/src/Service/Mp3IncidentReporter.php](../../sitezinzine/src/Service/Mp3IncidentReporter.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)
- [sitezinzine/src/Service/Mp3Replacement.php](../../sitezinzine/src/Service/Mp3Replacement.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

edit() : replace() pour nouvel upload, reprocess() si état éditorial MP3 changé, sinon flush simple ; Mp3OperationFailure réaffiche le formulaire en 422 ou 409 via Mp3IncidentReporter. Règles de droits conservées : admin ou personne associée pour les mutations d’émission.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)

### sitezinzine/src/Controller/Admin/EvenementController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/EvenementController.php)

**Rôle :** Administre les événements et leur validation.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/evenement`, préfixe de nom `admin.evenement.`.
- `/admin/evenement/` — `admin.evenement.index` ; GET → `EvenementController::index()`.
- `/admin/evenement/create` — `admin.evenement.create` ; méthodes HTTP non restreintes → `EvenementController::create()`.
- `/admin/evenement/{id}/edit` — `admin.evenement.edit` ; GET, POST → `EvenementController::edit()`.
- `/admin/evenement/{id}` — `admin.evenement.show` ; GET → `EvenementController::show()`.
- `/admin/evenement/{id}` — `admin.evenement.softDelete` ; DELETE → `EvenementController::remove()`.
- `/admin/evenement/{id}/valid` — `admin.evenement.valid` ; POST → `EvenementController::valid()`.
- `/admin/evenement/{id}/unvalid` — `admin.evenement.unvalid` ; POST → `EvenementController::unvalid()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Form/EvenementType.php](../../sitezinzine/src/Form/EvenementType.php)
- [sitezinzine/src/Repository/EvenementRepository.php](../../sitezinzine/src/Repository/EvenementRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_EDITOR ; attribution à un utilisateur ; valid et softDelete distincts.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/EvenementControllerTest.php](../../sitezinzine/tests/Controller/Admin/EvenementControllerTest.php)

### sitezinzine/src/Controller/Admin/GridDraftController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/GridDraftController.php)

**Rôle :** Expose les opérations JSON/formulaire sur programmations manuelles et groupes de rediffusions.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/grid-drafts`, préfixe de nom `admin.grid_draft.`.
- `/admin/grid-drafts/manual` — `admin.grid_draft.manual_create` ; POST → `GridDraftController::createManual()`.
- `/admin/grid-drafts/manual-live` — `admin.grid_draft.manual_live_create` ; POST → `GridDraftController::createManualLive()`.
- `/admin/grid-drafts/delete` — `admin.grid_draft.delete` ; POST → `GridDraftController::delete()`.
- `/admin/grid-drafts/move` — `admin.grid_draft.move` ; POST → `GridDraftController::move()`.
- `/admin/grid-drafts/regular-rebroadcasts` — `admin.grid_draft.regular_rebroadcasts_create` ; POST → `GridDraftController::createRegularRebroadcasts()`.
- `/admin/grid-drafts/rebroadcasts` — `admin.grid_draft.rebroadcasts_create` ; POST → `GridDraftController::createRebroadcasts()`.
- `/admin/grid-drafts/{draftId}/rebroadcasts` — `admin.grid_draft.rebroadcasts_list` ; GET → `GridDraftController::listRebroadcasts()`.
- `/admin/grid-drafts/{draftId}/group` — `admin.grid_draft.group` ; GET → `GridDraftController::group()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Service/GridGroupConsultation.php](../../sitezinzine/src/Service/GridGroupConsultation.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

group() délègue à GridGroupConsultation, partagé avec la route Diffusion. delete() refuse TYPE_REGULAR ; single d’une supplémentaire délègue restoreToPoolIfEligible() avec exclusions. Gardes et groupes manuels décrits dans le domaine grille. Le contrôle direct porte sur le passage sélectionné pour supprimer ou déplacer, et sur la source pour ajouter des rediffusions. Les créations de rediffusions appellent `GridWeekSynchronization`. La suppression non régulière gère séparément les semaines du groupe, dépublie puis republie les survivants éligibles.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)

### sitezinzine/src/Controller/Admin/GrilleController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/GrilleController.php)

**Rôle :** Orchestre affichage, affectation régulière, arbitrages et publication/dévalidation de la grille.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/grille`, préfixe de nom `admin.grille.`.
- `/admin/grille` — `admin.grille.index_current` ; GET → `GrilleController::indexCurrent()`.
- `/admin/grille/{startOfWeek}` — `admin.grille.index` ; GET → `GrilleController::index()`.
- `/admin/grille/{startOfWeek}/print` — `admin.grille.print` ; GET → `GrilleController::printWeek()`.
- `/admin/grille/{startOfWeek}/annonces/print` — `admin.grille.print_announcements` ; GET → `GrilleController::printAnnouncements()`.
- `/admin/grille/{startOfWeek}/publish` — `admin.grille.publish` ; POST → `GrilleController::publishWeek()`.
- `/admin/grille/candidates` — `admin.grille.candidates` ; GET → `GrilleController::candidates()`.
- `/admin/grille/special-candidates` — `admin.grille.special_candidates` ; GET → `GrilleController::specialCandidates()`.
- `/admin/grille/assign` — `admin.grille.assign` ; POST → `GrilleController::assign()`.
- `/admin/grille/create-live` — `admin.grille.create_live` ; POST → `GrilleController::createLive()`.
- `/admin/grille/remove` — `admin.grille.remove` ; POST → `GrilleController::remove()`.
- `/admin/grille/reschedule-week` — `admin.grille.reschedule_week` ; POST → `GrilleController::rescheduleWeek()`.
- `/admin/grille/reschedule-custom` — `admin.grille.reschedule_custom` ; POST → `GrilleController::rescheduleCustom()`.
- `/admin/grille/cancel-occurrence` — `admin.grille.cancel_occurrence` ; POST → `GrilleController::cancelOccurrence()`.
- `/admin/grille/goto` — `admin.grille.goto` ; GET → `GrilleController::gotoWeek()`.
- `/admin/grille/clear-reschedule` — `admin.grille.clear_reschedule` ; POST → `GrilleController::clearReschedule()`.
- `/admin/grille/restore-occurrence` — `admin.grille.restore_occurrence` ; POST → `GrilleController::restoreOccurrence()`.
- `/admin/grille/linked-rebroadcasts` — `admin.grille.linked_rebroadcasts` ; GET → `GrilleController::linkedRebroadcasts()`.
- `/admin/grille/{startOfWeek}/unpublish` — `admin.grille.unpublish` ; POST → `GrilleController::unpublishWeek()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php](../../sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

`ROLE_ADMIN`. Les arbitrages contrôlent la semaine effective du report actif ou celle de l’origine. Une intervention directe protégée renvoie 409. `cancelOccurrence()` retire les affectations et écrit les arbitrages dans la même transaction. L’annulation collective de R1 dépublie aussi les passages liés. Une annulation isolée compacte les rangs concrets sans modifier les slots. La restauration de l’occurrence ne recrée pas l’affectation.

`publishWeek()` et `unpublishWeek()` vérifient le jeton CSRF. La première délègue à `GridManualValidationService`. La seconde passe par `GridWeekValidation::changeManually()` et peut lever une validation vide sans demander la dépublication de lignes inexistantes.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)

### sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)

**Rôle :** CRUD des personnes invitées et anciens animateurs avec liste filtrée.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/InviteOldAnimateur`, préfixe de nom `admin.InviteOldAnimateur.`.
- `/admin/InviteOldAnimateur/` — `admin.InviteOldAnimateur.index` ; GET → `InviteOldAnimateurController::index()`.
- `/admin/InviteOldAnimateur/{id}` — `admin.InviteOldAnimateur.show` ; GET → `InviteOldAnimateurController::show()`.
- `/admin/InviteOldAnimateur/{id}/edit` — `admin.InviteOldAnimateur.edit` ; GET, POST → `InviteOldAnimateurController::edit()`.
- `/admin/InviteOldAnimateur/create` — `admin.InviteOldAnimateur.create` ; GET, POST → `InviteOldAnimateurController::create()`.
- `/admin/InviteOldAnimateur/{id}` — `admin.InviteOldAnimateur.delete` ; DELETE → `InviteOldAnimateurController::remove()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Form/InviteOldAnimateurType.php](../../sitezinzine/src/Form/InviteOldAnimateurType.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_USER ; suppression physique des personnes, à distinguer des comptes User.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php](../../sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php)

### sitezinzine/src/Controller/Admin/PageController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/PageController.php)

**Rôle :** Crée et édite les contenus éditoriaux des pages.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/page`, préfixe de nom `admin.page.`.
- `/admin/page/` — `admin.page.index` ; GET → `PageController::index()`.
- `/admin/page/create` — `admin.page.create` ; GET, POST → `PageController::create()`.
- `/admin/page/{id}/edit` — `admin.page.edit` ; GET, POST → `PageController::edit()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)
- [sitezinzine/src/Form/PageType.php](../../sitezinzine/src/Form/PageType.php)
- [sitezinzine/src/Repository/PageRepository.php](../../sitezinzine/src/Repository/PageRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Accès /admin via security.yaml ; slug figé par formulaire lors de l’édition ; gestion de l’image principale.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PageControllerTest.php](../../sitezinzine/tests/Controller/Admin/PageControllerTest.php)

### sitezinzine/src/Controller/Admin/PendingRebroadcastController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)

**Rôle :**

Expose lecture, duplication, placement et suppression JSON du Parc à rediffusion.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/pending-rebroadcasts`, préfixe de nom `admin.pending_rebroadcast.`.
- `/admin/pending-rebroadcasts` — `admin.pending_rebroadcast.index` ; GET → `PendingRebroadcastController::index()`.
- `/admin/pending-rebroadcasts/{id}/duplicate` — `admin.pending_rebroadcast.duplicate` ; POST → `PendingRebroadcastController::duplicate()`.
- `/admin/pending-rebroadcasts/{id}/place` — `admin.pending_rebroadcast.place` ; POST → `PendingRebroadcastController::place()`.
- `/admin/pending-rebroadcasts/{id}` — `admin.pending_rebroadcast.delete` ; DELETE → `PendingRebroadcastController::delete()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Service/RadioWeek.php](../../sitezinzine/src/Service/RadioWeek.php)
- [sitezinzine/src/Service/RegularPendingVisibility.php](../../sitezinzine/src/Service/RegularPendingVisibility.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

index() charge les groupes en lot, contrôle weekStart explicite et appelle RegularPendingVisibility et NonRegularPendingVisibility si contexte présent. previousDiffusions filtre le couple émission/groupe, priorité published liée puis draft courant pour unpublished ; aucun dédoublonnage date/rang. duplicate() refuse rule_. DELETE conserve dismissed. Pour `duplicate()` et `delete()`, `checkMutationWeek()` exige la semaine affichée dans `weekStart` (400 si invalide, 409 si protégée). Le placement daté contrôle sa destination dans `RegularRebroadcastPlacementService`.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)

- [sitezinzine/tests/Functional/RegularPendingVisibilityTest.php](../../sitezinzine/tests/Functional/RegularPendingVisibilityTest.php)


### sitezinzine/src/Controller/Admin/ProfileController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/ProfileController.php)

**Rôle :**

Modifie le profil, confirme la nouvelle adresse email et change le mot de passe connecté.


**Fonctionnalités principales :**

- `/admin/profil` — `app_profile_edit` ; méthodes HTTP non restreintes → `ProfileController::edit()`.
- `/profil/verify-email` — `app_profile_verify_new_email` ; méthodes HTTP non restreintes → `ProfileController::verifyNewEmail()`.
- `/admin/profil/password` — `app_profile_change_password` ; GET, POST → `ProfileController::changePassword()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/ChangePasswordType.php](../../sitezinzine/src/Form/ChangePasswordType.php)
- [sitezinzine/src/Form/ProfileType.php](../../sitezinzine/src/Form/ProfileType.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- pendingEmail ne désactive pas l’adresse actuelle vérifiée. Confirmation sous authentification complète de l’adresse exacte en attente. Changement de mot de passe après contrôle de l’ancien, sans déconnexion explicite ; voir [comptes](domains/users-security.md).


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)

### sitezinzine/src/Controller/Admin/ProgrammationRuleController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)

**Rôle :** Administre les règles par catégorie.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/programmationRule`, préfixe de nom `admin_programmationRule_`.
- `/admin/programmationRule/` — `admin_programmationRule_index` ; GET → `ProgrammationRuleController::index()`.
- `/admin/programmationRule/create` — `admin_programmationRule_create` ; GET, POST → `ProgrammationRuleController::create()`.
- `/admin/programmationRule/{id}/edit` — `admin_programmationRule_edit` ; GET, POST → `ProgrammationRuleController::edit()`.
- `/admin/programmationRule/{id}/activate` — `admin_programmationRule_activate` ; POST → `ProgrammationRuleController::activate()`.
- `/admin/programmationRule/{id}/deactivate` — `admin_programmationRule_deactivate` ; POST → `ProgrammationRuleController::deactivate()`.
- `/admin/programmationRule/{id}/delete` — `admin_programmationRule_delete` ; POST → `ProgrammationRuleController::delete()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationInterface.php](../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_ADMIN ; numéro max+1 par catégorie ; conflit à l’édition : désactivation automatique puis synchronisation. POST activate sous CSRF et nouveau diagnostic ; deactivate/delete sous CSRF puis invalidation explicite via ProgrammationRuleMutationInterface. Voir [grille](domains/grid.md#règles-conflits-structurels-et-synchronisation-des-affectations).

- index() remplit conflictStates seulement pour les règles inactives via hasRuleStructuralConflicts(). Le badge Active du listing ne résulte pas d’un diagnostic. [Chaîne des deux écrans](domains/grid.md#affichage-des-conflits-sur-les-deux-écrans).


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)

### sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)

**Rôle :** Administre les créneaux d’une règle.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/programmationRule/{ruleId}/slots`, préfixe de nom `admin_programmationRuleSlot_`.
- `/admin/programmationRule/{ruleId}/slots/` — `admin_programmationRuleSlot_index` ; GET → `ProgrammationRuleSlotController::index()`.
- `/admin/programmationRule/{ruleId}/slots/create` — `admin_programmationRuleSlot_create` ; GET, POST → `ProgrammationRuleSlotController::create()`.
- `/admin/programmationRule/{ruleId}/slots/{id}/edit` — `admin_programmationRuleSlot_edit` ; GET, POST → `ProgrammationRuleSlotController::edit()`.
- `/admin/programmationRule/{ruleId}/slots/{id}/delete` — `admin_programmationRuleSlot_delete` ; POST → `ProgrammationRuleSlotController::delete()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Form/ProgrammationRuleSlotType.php](../../sitezinzine/src/Form/ProgrammationRuleSlotType.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationInterface.php](../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_ADMIN ; appartenance au ruleId, contraintes complémentaires de récurrence/rang/durée. Création/édition conflictuelle : règle désactivée puis synchronisée. Suppression logique avec CSRF suivie d’orchestration structurelle ; aucun flush préalable du nouveau slot.

- index() appelle findRuleStructuralConflicts() même si la règle est active, puis construit conflictsBySlotId ; indexation symétrique des paires internes. [Chaîne des deux écrans](domains/grid.md#affichage-des-conflits-sur-les-deux-écrans).


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)

### sitezinzine/src/Controller/Admin/SiteImageController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/SiteImageController.php)

**Rôle :** Liste, crée et édite les images configurables du site.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/site-image`, préfixe de nom `admin_siteImage_`.
- `/admin/site-image/` — `admin_siteImage_index` ; GET → `SiteImageController::index()`.
- `/admin/site-image/create` — `admin_siteImage_create` ; GET, POST → `SiteImageController::create()`.
- `/admin/site-image/{id}/edit` — `admin_siteImage_edit` ; GET, POST → `SiteImageController::edit()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php)
- [sitezinzine/src/Form/SiteImageType.php](../../sitezinzine/src/Form/SiteImageType.php)
- [sitezinzine/src/Repository/SiteImageRepository.php](../../sitezinzine/src/Repository/SiteImageRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_USER via /admin ; aucun IsGranted supplémentaire, menu sous ROLE_ADMIN. Pas de suppression.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/src/Controller/Admin/ThemeController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/ThemeController.php)

**Rôle :** CRUD des thèmes et consultation des émissions rattachées.

**Fonctionnalités principales :**

- Préfixe de classe `/admin/theme`, préfixe de nom `admin.theme.`.
- `/admin/theme/` — `admin.theme.index` ; méthodes HTTP non restreintes → `ThemeController::index()`.
- `/admin/theme/{id}` — `admin.theme.show` ; GET → `ThemeController::show()`.
- `/admin/theme/{id}/edit` — `admin.theme.edit` ; GET, POST → `ThemeController::edit()`.
- `/admin/theme/create` — `admin.theme.create` ; méthodes HTTP non restreintes → `ThemeController::create()`.
- `/admin/theme/{id}` — `admin.theme.delete` ; DELETE → `ThemeController::remove()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Form/ThemeType.php](../../sitezinzine/src/Form/ThemeType.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_ADMIN et ROLE_SUPER_ADMIN cumulés ; upload d’image et suppression physique.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ThemeControllerTest.php](../../sitezinzine/tests/Controller/Admin/ThemeControllerTest.php)

### sitezinzine/src/Controller/Admin/TinyMCEController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/TinyMCEController.php)

**Rôle :** Reçoit les images intégrées aux textes riches administratifs.

**Fonctionnalités principales :**

- `/admin/tinymce/upload` — `admin.tinymce.upload` ; POST → `TinyMCEController::upload()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Écrit un fichier dans public/uploads/tinymce et renvoie sa location JSON ; endpoint distinct de l’upload public.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/TinyMCEControllerTest.php](../../sitezinzine/tests/Controller/Admin/TinyMCEControllerTest.php)

### sitezinzine/src/Controller/Admin/UserController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/UserController.php)

**Rôle :**

Liste les comptes, modifie les rôles, approuve les inscriptions et désactive les comptes.


**Fonctionnalités principales :**

- Préfixe de classe `/admin/user`, préfixe de nom `admin.user.`.
- `/admin/user/` — `admin.user.index` ; GET → `UserController::index()`.
- `/admin/user/{id}/edit` — `admin.user.edit` ; GET, POST → `UserController::edit()`.
- `/admin/user/{id}/approve` — `admin.user.approve` ; POST → `UserController::approve()`.
- `/admin/user/{id}` — `admin.user.delete` ; POST → `UserController::delete()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/UserRolesType.php](../../sitezinzine/src/Form/UserRolesType.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- ROLE_ADMIN ; approbation après vérification email et CSRF. DELETE réservé au super-admin, CSRF delete-user-ID, puis deactivate() sans remove(). Garde-fous du rôle super-admin conservés ; aucune route de réactivation identifiée.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)

### sitezinzine/src/Controller/AnnonceController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/AnnonceController.php)

**Rôle :** Affiche les annonces publiques et reçoit de nouvelles propositions.

**Fonctionnalités principales :**

- Préfixe de classe `/annonce`, préfixe de nom `annonce.`.
- `/annonce/` — `annonce.index` ; méthodes HTTP non restreintes → `AnnonceController::index()`.
- `/annonce/create` — `annonce.create` ; méthodes HTTP non restreintes → `AnnonceController::create()`.
- `/annonce/{id}` — `annonce.show` ; GET → `AnnonceController::annonceShow()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)
- [sitezinzine/src/Form/AnnonceType.php](../../sitezinzine/src/Form/AnnonceType.php)
- [sitezinzine/src/Repository/AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Une proposition est créée non validée et non supprimée ; la modération est séparée. Liste et détail appliquent le même prédicat de [AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php) sur la validité, la suppression logique et la date de fin, inclusive jusqu’à la fin du dernier jour civil parisien.

**Tests associés :**

- [sitezinzine/tests/Controller/AnnonceControllerTest.php](../../sitezinzine/tests/Controller/AnnonceControllerTest.php)

### sitezinzine/src/Controller/API/CategoriesController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/API/CategoriesController.php)

**Rôle :** Retourne les catégories en JSON avec groupes de sérialisation.

**Fonctionnalités principales :**

- `/api/categories` — `` ; méthodes HTTP non restreintes → `CategoriesController::index()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Utilise findAll ; ne pas déduire les filtres du site public pour cette API.

**Tests associés :**

- [sitezinzine/tests/Controller/API/CategoriesControllerTest.php](../../sitezinzine/tests/Controller/API/CategoriesControllerTest.php)

### sitezinzine/src/Controller/API/EmissionsController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/API/EmissionsController.php)

**Rôle :** Expose listes et fiche d’émission JSON et une ébauche de création.

**Fonctionnalités principales :**

- `/api/emissions` — `` ; GET → `EmissionsController::index()`.
- `/api/emissions/{id}` — `` ; méthodes HTTP non restreintes → `EmissionsController::show()`.
- `/api/emissions` — `` ; POST → `EmissionsController::create()`.
- `/api/lastemissions` — `` ; GET → `EmissionsController::lastEmissions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- POST create termine par dd() après désérialisation : aucun persist/flush. lastEmissions appelle une méthode absente d’EmissionRepository actuel ; ne pas présenter cet endpoint comme fonctionnel.

**Tests associés :**

- [sitezinzine/tests/Controller/API/EmissionsControllerTest.php](../../sitezinzine/tests/Controller/API/EmissionsControllerTest.php)

### sitezinzine/src/Controller/CategoriesShowsController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/CategoriesShowsController.php)

**Rôle :** Affiche une catégorie et ses émissions côté public.

**Fonctionnalités principales :**

- Préfixe de classe `/categorie`, préfixe de nom `categorie.`.
- `/categorie/{id}` — `categorie.show` ; GET → `CategoriesShowsController::show()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Récupération par identifiant ; pagination de la liste associée.

**Tests associés :**

- [sitezinzine/tests/Controller/CategoriesShowsControllerTest.php](../../sitezinzine/tests/Controller/CategoriesShowsControllerTest.php)

### sitezinzine/src/Controller/EmissionShowController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/EmissionShowController.php)

**Rôle :** Rend les fiches et la recherche publique d’émissions.

**Fonctionnalités principales :**

- Préfixe de classe `/emission`, préfixe de nom `emission.`.
- `/emission/{id}` — `emission.show` ; GET → `EmissionShowController::show()`.
- `/emission/recherche` — `emission.recherche` ; méthodes HTTP non restreintes → `EmissionShowController::search()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- `show()` refuse d’abord une émission supprimée (404). Une émission active sans thème garde sa fiche, ses six dernières diffusions au maximum, le partage et les contrôles audio disponibles. [show.html.twig](../../sitezinzine/templates/home/show.html.twig) omet le thème et les recommandations associées en son absence. Ordre des images : émission, catégorie, thème, puis `emission-zinzine.jpg`.

**Tests associés :**

- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)

### sitezinzine/src/Controller/HomeController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/HomeController.php)

**Rôle :** Rend l’accueil, le programme, les pages éditoriales, les événements et Infos Soir. Pour `/programme?date=AAAA-MM-JJ`, `programme()` normalise la période à Paris et borne les archives par `earliestPublishedCivilTime()`. Une date invalide ou une période inaccessible redirige vers le programme courant.

**Fonctionnalités principales :**

- `/` — `home` ; méthodes HTTP non restreintes → `HomeController::index()`.
- `/{id}` — `showEvenement` ; GET → `HomeController::showEvenement()`.
- `/radio` — `radio` ; méthodes HTTP non restreintes → `HomeController::radio()`.
- `/programme` — `programme` ; méthodes HTTP non restreintes → `HomeController::programme()`.
- `/infos` — `infos` ; méthodes HTTP non restreintes → `HomeController::infos()`.
- `/zone` — `zone` ; méthodes HTTP non restreintes → `HomeController::zone()`.
- `/aide` — `aide` ; méthodes HTTP non restreintes → `HomeController::aide()`.
- `/amis` — `amis` ; méthodes HTTP non restreintes → `HomeController::amis()`.
- `/mentions` — `mentions` ; méthodes HTTP non restreintes → `HomeController::mentions()`.
- `/contacts` — `contacts` ; méthodes HTTP non restreintes → `HomeController::contacts()`.
- `/don` — `don` ; méthodes HTTP non restreintes → `HomeController::don()`.
- `/newsletter` — `newsletter` ; méthodes HTTP non restreintes → `HomeController::newsletter()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/EvenementRepository.php](../../sitezinzine/src/Repository/EvenementRepository.php)
- [sitezinzine/src/Repository/PageRepository.php](../../sitezinzine/src/Repository/PageRepository.php)
- [sitezinzine/src/Repository/SiteImageRepository.php](../../sitezinzine/src/Repository/SiteImageRepository.php)
- [sitezinzine/src/Service/InfosSoirRssService.php](../../sitezinzine/src/Service/InfosSoirRssService.php)
- [sitezinzine/src/Service/PublicDailyScheduleBuilder.php](../../sitezinzine/src/Service/PublicDailyScheduleBuilder.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- L’accueil utilise `PublicDailyScheduleBuilder` et `SiteImageRepository` pour les playlists. Le programme utilise `PublicScheduleBuilder::buildPeriod()` sur huit jours civils.

**Tests associés :**

- [sitezinzine/tests/Controller/HomeControllerActionTest.php](../../sitezinzine/tests/Controller/HomeControllerActionTest.php)
- [sitezinzine/tests/Controller/HomeControllerTest.php](../../sitezinzine/tests/Controller/HomeControllerTest.php)

### sitezinzine/src/Controller/RegistrationController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/RegistrationController.php)

**Rôle :** Crée le compte et traite la confirmation email.

**Fonctionnalités principales :**

- `/register` — `app_register` ; GET, POST → `RegistrationController::register()`.
- `/verify/email` — `app_verify_email` ; GET → `RegistrationController::verifyUserEmail()`.
- `/verify/email/resend` — `app_resend_verification_email` ; GET, POST → `RegistrationController::resendVerificationEmail()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/RegistrationFormType.php](../../sitezinzine/src/Form/RegistrationFormType.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Création verified=false/approved=false, sans connexion automatique. Vérification GET par id/signature ; renvoi GET/POST avec CSRF, réponse neutre et limiteur IP+username : 3 demandes/15 minutes. Voir [comptes](domains/users-security.md).


**Tests associés :**

- [sitezinzine/tests/Controller/RegistrationControllerActionTest.php](../../sitezinzine/tests/Controller/RegistrationControllerActionTest.php)
- [sitezinzine/tests/Controller/RegistrationControllerTest.php](../../sitezinzine/tests/Controller/RegistrationControllerTest.php)

### sitezinzine/src/Controller/ResetPasswordController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/ResetPasswordController.php)

**Rôle :** Émet et consomme les jetons de réinitialisation de mot de passe.

**Fonctionnalités principales :**

- `/reset-password` — `app_forgot_password_request` ; méthodes HTTP non restreintes → `ResetPasswordController::request()`.
- `/reset-password/{token}` — `app_reset_password` ; méthodes HTTP non restreintes → `ResetPasswordController::reset()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/PasswordResetToken.php](../../sitezinzine/src/Entity/PasswordResetToken.php)
- [sitezinzine/src/Form/ForgotPasswordRequestType.php](../../sitezinzine/src/Form/ForgotPasswordRequestType.php)
- [sitezinzine/src/Form/ResetPasswordType.php](../../sitezinzine/src/Form/ResetPasswordType.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Réponse neutre ; ancienne série de jetons supprimée avant création ; token aléatoire 32 octets encodés hex, expiration 1 h, URL absolue. Jeton expiré supprimé ; hash changé et jeton consommé après mots de passe concordants.


**Tests associés :**

- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)

### sitezinzine/src/Controller/SecurityController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/SecurityController.php)

**Rôle :** Affiche connexion et accès refusé, expose la route de déconnexion interceptée par le firewall.

**Fonctionnalités principales :**

- `/login` — `app_login` ; méthodes HTTP non restreintes → `SecurityController::login()`.
- `/logout` — `app_logout` ; méthodes HTTP non restreintes → `SecurityController::logout()`.
- `/access-denied` — `access_denied` ; méthodes HTTP non restreintes → `SecurityController::accessDenied()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Authentification effective configurée dans security.yaml ; la méthode logout ne réalise pas elle-même le traitement.

**Tests associés :**

- [sitezinzine/tests/Controller/SecurityControllerTest.php](../../sitezinzine/tests/Controller/SecurityControllerTest.php)

### sitezinzine/src/Controller/TinyMCEPublicController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/TinyMCEPublicController.php)

**Rôle :** Reçoit les images pour les textes riches publics.

**Fonctionnalités principales :**

- `/tinymce/upload` — `public.tinymce.upload` ; POST → `TinyMCEPublicController::upload()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- Routage HTTP : [routes.yaml](../../sitezinzine/config/routes.yaml) et attributs de la classe.


**Points importants :**

- Valide une liste MIME, génère un nom et déplace le fichier ; aucun plafond applicatif actif dans le bloc commenté de taille.

**Tests associés :**

- [sitezinzine/tests/Controller/TinyMCEPublicControllerTest.php](../../sitezinzine/tests/Controller/TinyMCEPublicControllerTest.php)

### sitezinzine/src/Controller/Traits/ReturnToTrait.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Traits/ReturnToTrait.php)

**Rôle :** Mémorise une URL de retour en session et redirige après un formulaire.

**Fonctionnalités principales :**

- Points d’entrée : `storeReturnTo()`, `redirectToReturnTo()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)


**Points importants :**

- Accepte les chaînes commençant par / et consomme return_to_url ; ne pas en déduire une validation complète d’URL.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/src/Controller/Admin/GridDiffusionGroupController.php

[Ouvrir le fichier](../../sitezinzine/src/Controller/Admin/GridDiffusionGroupController.php)

**Rôle :** Route GET /admin/diffusions/{diffusionId}/group (admin.diffusion_group), ROLE_ADMIN ; find(diffusionId), 404 si absent, puis GridGroupConsultation::consult().

**Fonctionnalités principales :**

- `group()`

**Dépend principalement de :**

- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Service/GridGroupConsultation.php](../../sitezinzine/src/Service/GridGroupConsultation.php)


## Entities

### sitezinzine/src/Entity/Annonce.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Annonce.php)

**Rôle :** Annonce publique soumise à validation, avec dates, contenu et image.

**Fonctionnalités principales :**

- Annonce publique soumise à validation, avec dates, contenu et image.

**Dépend principalement de :**

- [sitezinzine/src/Repository/AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AnnonceAdminController.php](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php)
- [sitezinzine/src/Controller/AnnonceController.php](../../sitezinzine/src/Controller/AnnonceController.php)
- [sitezinzine/src/Form/AnnonceType.php](../../sitezinzine/src/Form/AnnonceType.php)
- [sitezinzine/src/Repository/AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php)


**Points importants :**

- Champs valid et softDelete ; nettoyage physique des anciennes annonces par la commande dédiée.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php](../../sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php)
- [sitezinzine/tests/Controller/AnnonceControllerTest.php](../../sitezinzine/tests/Controller/AnnonceControllerTest.php)
- [sitezinzine/tests/Entity/AnnonceTest.php](../../sitezinzine/tests/Entity/AnnonceTest.php)
- [sitezinzine/tests/Form/AnnonceTypeTest.php](../../sitezinzine/tests/Form/AnnonceTypeTest.php)
- [sitezinzine/tests/Repository/AnnonceRepositoryTest.php](../../sitezinzine/tests/Repository/AnnonceRepositoryTest.php)

### sitezinzine/src/Entity/Categories.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Categories.php)

**Rôle :** Série/catégorie éditoriale avec code, durée, éditeur et personnes associées.

**Fonctionnalités principales :**

- Points d’entrée : `getId()`, `getTitre()`, `setTitre()`, `getOldid()`, `setOldid()`, `getEditeur()`, `setEditeur()`, `getDuree()`, `setDuree()`, `getDescriptif()`, `setDescriptif()`, `getEmissions()`, `addEmission()`, `removeEmission()`, `getThumbnail()`, `setThumbnail()`, `getThumbnailFile()`, `setThumbnailFile()`, `getUpdatedAt()`, `setUpdatedAt()`, `isActive()`, `setActive()`, `isSoftDelete()`, `setSoftDelete()`, `getUsers()`, `addUser()`, `removeUser()`, `getInviteOldAnimateurs()`, `addInviteOldAnimateur()`, `removeInviteOldAnimateur()`, `validateAtLeastOneOwner()`, `getSlug()`, `setSlug()`, `getTagImages()`, `addTagImage()`, `removeTagImage()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/CategorieTagImageType.php](../../sitezinzine/src/Form/CategorieTagImageType.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Service/EmissionUserChoicesProvider.php](../../sitezinzine/src/Service/EmissionUserChoicesProvider.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)


**Points importants :**

- Code catégorie utilisé pour les MP3 ; états active/softDelete ; validation des titulaires dans le groupe admin ; images de tags par année.

**Tests associés :**

- [sitezinzine/tests/Controller/API/CategoriesControllerTest.php](../../sitezinzine/tests/Controller/API/CategoriesControllerTest.php)
- [sitezinzine/tests/Controller/Admin/CategorieControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieControllerTest.php)
- [sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php)
- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Controller/CategoriesShowsControllerTest.php](../../sitezinzine/tests/Controller/CategoriesShowsControllerTest.php)
- [sitezinzine/tests/Entity/CategorieTagImageTest.php](../../sitezinzine/tests/Entity/CategorieTagImageTest.php)
- [sitezinzine/tests/Entity/CategorieTest.php](../../sitezinzine/tests/Entity/CategorieTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Entity/InviteOldAnimateurTest.php](../../sitezinzine/tests/Entity/InviteOldAnimateurTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleTest.php)
- [sitezinzine/tests/Entity/UserTest.php](../../sitezinzine/tests/Entity/UserTest.php)
- [sitezinzine/tests/Form/CategorieTypeTest.php](../../sitezinzine/tests/Form/CategorieTypeTest.php)
- [sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php](../../sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php](../../sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php)
- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)
- [sitezinzine/tests/Support/FunctionalTestCase.php](../../sitezinzine/tests/Support/FunctionalTestCase.php)

### sitezinzine/src/Entity/CategorieTagImage.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/CategorieTagImage.php)

**Rôle :** Image de couverture pour les tags MP3 d’une catégorie et d’une année.

**Fonctionnalités principales :**

- Points d’entrée : `getId()`, `getCategorie()`, `setCategorie()`, `getAnnee()`, `setAnnee()`, `getImage()`, `setImage()`, `getImageFile()`, `setImageFile()`, `getUpdatedAt()`, `setUpdatedAt()`, `__toString()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieTagImageController.php](../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Form/CategorieTagImageType.php](../../sitezinzine/src/Form/CategorieTagImageType.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)


**Points importants :**

- Unicité SQL catégorie/année ; upload Vich et mise à jour de l’horodatage.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php)
- [sitezinzine/tests/Entity/CategorieTagImageTest.php](../../sitezinzine/tests/Entity/CategorieTagImageTest.php)
- [sitezinzine/tests/Entity/CategorieTest.php](../../sitezinzine/tests/Entity/CategorieTest.php)
- [sitezinzine/tests/Form/CategorieTagImageTypeTest.php](../../sitezinzine/tests/Form/CategorieTagImageTypeTest.php)
- [sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php](../../sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)

### sitezinzine/src/Entity/Diffusion.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Diffusion.php)

**Rôle :** Ligne de diffusion avec émission, horaire, rang, durée et groupe.

**Fonctionnalités principales :**

- Points d’entrée : `getId()`, `getEmission()`, `setEmission()`, `getHoraireDiffusion()`, `setHoraireDiffusion()`, `getNombreDiffusion()`, `setNombreDiffusion()`, `getDurationMinutes()`, `setDurationMinutes()`, `getEndsAt()`, `setEndsAt()`, `setSchedule()`, `getAssignmentGroupKey()`, `setAssignmentGroupKey()`, `getCreatedAt()`, `setCreatedAt()`, `getUpdatedAt()`, `setUpdatedAt()`, `touch()`, `getPublicationStatus()`, `setPublicationStatus()`, `isPublished()`, `isUnpublished()`, `markAsPublished()`, `markAsUnpublished()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)


**Points importants :**

- Statut published par défaut ou unpublished ; pas de relation au slot. setSchedule() convertit le début en DateTime mutable et calcule endsAt sur un clone distinct ; durée positive.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)
- [sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php](../../sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php)

### sitezinzine/src/Entity/DiffusionDraft.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/DiffusionDraft.php)

**Rôle :** Affectation préparatoire d’une émission à une date, avec slot optionnel.

**Fonctionnalités principales :**

- Points d’entrée : `getId()`, `getEmission()`, `setEmission()`, `getSlot()`, `setSlot()`, `hasSlot()`, `getHoraireDiffusion()`, `setHoraireDiffusion()`, `getNombreDiffusion()`, `setNombreDiffusion()`, `getDraftType()`, `setDraftType()`, `isRegular()`, `isManual()`, `isManualRebroadcast()`, `isManualSpecial()`, `isManualLive()`, `getDurationMinutes()`, `setDurationMinutes()`, `getEffectiveDurationMinutes()`, `getEndsAt()`, `setEndsAt()`, `computeEndsAtFromDuration()`, `setSchedule()`, `getCreatedAt()`, `setCreatedAt()`, `getUpdatedAt()`, `setUpdatedAt()`, `getRule()`, `getBroadcastRank()`, `touch()`, `getAssignmentGroupKey()`, `setAssignmentGroupKey()`, `getPublicationStatus()`, `setPublicationStatus()`, `isPublished()`, `isCancelled()`, `isDraft()`, `getPublishedAt()`, `setPublishedAt()`, `getPublishedDiffusion()`, `setPublishedDiffusion()`, `markAsPublished()`, `getDeletedAt()`, `setDeletedAt()`, `softDelete()`, `restore()`, `isDeleted()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridDraftOverlapService.php](../../sitezinzine/src/Service/GridDraftOverlapService.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)


**Points importants :**

- Unicité slot/horaire ; quatre types ; rang >=1 ; durée positive ; statuts draft/published/cancelled, suppression logique et lien publishedDiffusion conservé lors de la dévalidation.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Entity/Editeur.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Editeur.php)

**Rôle :** Éditeur associé aux émissions, avec coordonnées.

**Fonctionnalités principales :**

- Points d’entrée : `__toString()`, `getId()`, `getName()`, `setName()`, `getMail()`, `setMail()`, `getPhone()`, `setPhone()`, `getUpdateAt()`, `setUpdateAt()`, `getEmissions()`, `addEmission()`, `removeEmission()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/EditeurRepository.php](../../sitezinzine/src/Repository/EditeurRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EditeurController.php](../../sitezinzine/src/Controller/Admin/EditeurController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Form/EditeurType.php](../../sitezinzine/src/Form/EditeurType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Repository/EditeurRepository.php](../../sitezinzine/src/Repository/EditeurRepository.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)


**Points importants :**

- Utilisé aussi comme éditeur de catégorie ; ne pas confondre cette entité avec le rôle de sécurité ROLE_EDITOR.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/CategorieControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieControllerTest.php)
- [sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php)
- [sitezinzine/tests/Controller/Admin/EditeurControllerTest.php](../../sitezinzine/tests/Controller/Admin/EditeurControllerTest.php)
- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Entity/CategorieTest.php](../../sitezinzine/tests/Entity/CategorieTest.php)
- [sitezinzine/tests/Entity/EditeurTest.php](../../sitezinzine/tests/Entity/EditeurTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Form/EditeurTypeTest.php](../../sitezinzine/tests/Form/EditeurTypeTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php](../../sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php)
- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Repository/EditeurRepositoryTest.php](../../sitezinzine/tests/Repository/EditeurRepositoryTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)
- [sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php](../../sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php)
- [sitezinzine/tests/Repository/ThemeRepositoryTest.php](../../sitezinzine/tests/Repository/ThemeRepositoryTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Support/FunctionalTestCase.php](../../sitezinzine/tests/Support/FunctionalTestCase.php)

### sitezinzine/src/Entity/Emission.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Emission.php)

**Rôle :** Fiche éditoriale et audio, reliée aux catégories, personnes, thèmes et diffusions.

**Fonctionnalités principales :**

- Points d’entrée : `getId()`, `getTitre()`, `setTitre()`, `getKeyword()`, `setKeyword()`, `getDatepub()`, `setDatepub()`, `getRef()`, `setRef()`, `getDuree()`, `setDuree()`, `getUrl()`, `setUrl()`, `getDescriptif()`, `setDescriptif()`, `isAutoGenerated()`, `setIsAutoGenerated()`, `isPendingCompletion()`, `setIsPendingCompletion()`, `markAsAutoGenerated()`, `markAsCompleted()`, `getCategorie()`, `setCategorie()`, `getThumbnail()`, `setThumbnail()`, `getThumbnailFile()`, `setThumbnailFile()`, `getUpdatedat()`, `setUpdatedat()`, `getTheme()`, `setTheme()`, `getUsers()`, `addUser()`, `removeUser()`, `getUser()`, `setUser()`, `getEditeur()`, `setEditeur()`, `getInviteOldAnimateurs()`, `addInviteOldAnimateur()`, `removeInviteOldAnimateur()`, `getThumbnailMp3()`, `setThumbnailMp3()`, `getThumbnailFileMp3()`, `setThumbnailFileMp3()`, `getDiffusions()`, `addDiffusion()`, `removeDiffusion()`, `getLastDiffusion()`, `setLastDiffusion()`, `getDerniereDiffusion()`, `getNextDiffusion()`, `setNextDiffusion()`, `validateOwnerOrFormerHost()`, `getAutoGeneratedForSlot()`, `setAutoGeneratedForSlot()`, `getAutoGeneratedForStartsAt()`, `setAutoGeneratedForStartsAt()`, `getDeletedAt()`, `isDeleted()`, `softDelete()`, `restore()`, `isLive()`, `setIsLive()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/API/EmissionsController.php](../../sitezinzine/src/Controller/API/EmissionsController.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)
- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Normalizer/PaginationNormalizer.php](../../sitezinzine/src/Normalizer/PaginationNormalizer.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EditeurRepository.php](../../sitezinzine/src/Repository/EditeurRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)
- [sitezinzine/src/Service/EmissionUserChoicesProvider.php](../../sitezinzine/src/Service/EmissionUserChoicesProvider.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)
- [sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php](../../sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php)


**Points importants :**

- Uploads image/MP3 ; suppression logique deletedAt ; fiches automatiques à compléter et indicateur isLive. Validation d’au moins un propriétaire ou ancien animateur.

**Tests associés :**

- [sitezinzine/tests/Controller/API/EmissionsControllerTest.php](../../sitezinzine/tests/Controller/API/EmissionsControllerTest.php)
- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)
- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Entity/CategorieTest.php](../../sitezinzine/tests/Entity/CategorieTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/DiffusionTest.php](../../sitezinzine/tests/Entity/DiffusionTest.php)
- [sitezinzine/tests/Entity/EditeurTest.php](../../sitezinzine/tests/Entity/EditeurTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Entity/InviteOldAnimateurTest.php](../../sitezinzine/tests/Entity/InviteOldAnimateurTest.php)
- [sitezinzine/tests/Entity/PendingRebroadcastTest.php](../../sitezinzine/tests/Entity/PendingRebroadcastTest.php)
- [sitezinzine/tests/Entity/ThemeTest.php](../../sitezinzine/tests/Entity/ThemeTest.php)
- [sitezinzine/tests/Entity/UserTest.php](../../sitezinzine/tests/Entity/UserTest.php)
- [sitezinzine/tests/Form/EmissionTypeTest.php](../../sitezinzine/tests/Form/EmissionTypeTest.php)
- [sitezinzine/tests/Functional/AuthorizationTest.php](../../sitezinzine/tests/Functional/AuthorizationTest.php)
- [sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php](../../sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)
- [sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php](../../sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Repository/EditeurRepositoryTest.php](../../sitezinzine/tests/Repository/EditeurRepositoryTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php](../../sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php)
- [sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php](../../sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php)
- [sitezinzine/tests/Repository/ThemeRepositoryTest.php](../../sitezinzine/tests/Repository/ThemeRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)
- [sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php](../../sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php)
- [sitezinzine/tests/Support/FunctionalTestCase.php](../../sitezinzine/tests/Support/FunctionalTestCase.php)

### sitezinzine/src/Entity/Evenement.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Evenement.php)

**Rôle :** Événement éditorial lié à un utilisateur, avec dates et image.

**Fonctionnalités principales :**

- Événement éditorial lié à un utilisateur, avec dates et image.

**Dépend principalement de :**

- [sitezinzine/src/Repository/EvenementRepository.php](../../sitezinzine/src/Repository/EvenementRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EvenementController.php](../../sitezinzine/src/Controller/Admin/EvenementController.php)
- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/EvenementType.php](../../sitezinzine/src/Form/EvenementType.php)
- [sitezinzine/src/Repository/EvenementRepository.php](../../sitezinzine/src/Repository/EvenementRepository.php)


**Points importants :**

- Validation éditoriale et suppression logique ; date de fin validée par rapport au début.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/EvenementControllerTest.php](../../sitezinzine/tests/Controller/Admin/EvenementControllerTest.php)
- [sitezinzine/tests/Controller/HomeControllerTest.php](../../sitezinzine/tests/Controller/HomeControllerTest.php)
- [sitezinzine/tests/Entity/EvenementTest.php](../../sitezinzine/tests/Entity/EvenementTest.php)
- [sitezinzine/tests/Entity/UserTest.php](../../sitezinzine/tests/Entity/UserTest.php)
- [sitezinzine/tests/Form/EvenementTypeTest.php](../../sitezinzine/tests/Form/EvenementTypeTest.php)
- [sitezinzine/tests/Repository/EvenementRepositoryTest.php](../../sitezinzine/tests/Repository/EvenementRepositoryTest.php)

### sitezinzine/src/Entity/GridSlotArbitration.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/GridSlotArbitration.php)

**Rôle :** Décision sur une occurrence de slot : conserver, annuler ou reprogrammer notamment.

**Fonctionnalités principales :**

- Points d’entrée : `touch()`, `markResolved()`, `markPending()`, `markCancelled()`, `isRescheduleAction()`, `isCancelAction()`, `isActiveDecision()`, `getId()`, `getSlot()`, `setSlot()`, `getOriginalStartsAt()`, `setOriginalStartsAt()`, `getOriginalEndsAt()`, `setOriginalEndsAt()`, `getType()`, `setType()`, `getStatus()`, `setStatus()`, `getAction()`, `setAction()`, `getRescheduledStartsAt()`, `setRescheduledStartsAt()`, `getRescheduledEndsAt()`, `setRescheduledEndsAt()`, `getNotes()`, `setNotes()`, `getCreatedAt()`, `getUpdatedAt()`, `getResolvedAt()`, `getArbitrationGroupKey()`, `setArbitrationGroupKey()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Service/GridDraftOverlapService.php](../../sitezinzine/src/Service/GridDraftOverlapService.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)


**Points importants :**

- Dates originales et déplacées séparées ; états pending/resolved/cancelled ; arbitrationGroupKey distinct de assignmentGroupKey. Une constante ne prouve pas un parcours UI disponible.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Entity/GridSlotArbitrationTest.php](../../sitezinzine/tests/Entity/GridSlotArbitrationTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)

### sitezinzine/src/Entity/InviteOldAnimateur.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/InviteOldAnimateur.php)

**Rôle :** Personne invitée ou ancien animateur, sans compte de connexion.

**Fonctionnalités principales :**

- Points d’entrée : `__toString()`, `getId()`, `getFirstName()`, `setFirstName()`, `getLastName()`, `setLastName()`, `getPhoneNumber()`, `setPhoneNumber()`, `getMail()`, `setMail()`, `isAncienanimateur()`, `setAncienanimateur()`, `getEmissions()`, `addEmission()`, `removeEmission()`, `getCategories()`, `addCategory()`, `removeCategory()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Form/InviteOldAnimateurType.php](../../sitezinzine/src/Form/InviteOldAnimateurType.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)


**Points importants :**

- Associations multiples aux émissions et catégories ; indicateur ancienanimateur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/CategorieControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieControllerTest.php)
- [sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php](../../sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php)
- [sitezinzine/tests/Entity/CategorieTest.php](../../sitezinzine/tests/Entity/CategorieTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Entity/InviteOldAnimateurTest.php](../../sitezinzine/tests/Entity/InviteOldAnimateurTest.php)
- [sitezinzine/tests/Form/InviteOldAnimateurTypeTest.php](../../sitezinzine/tests/Form/InviteOldAnimateurTypeTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php](../../sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)
- [sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php](../../sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php)

### sitezinzine/src/Entity/Page.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Page.php)

**Rôle :** Contenu éditorial retrouvé par slug, avec titre, texte riche et image principale.

**Fonctionnalités principales :**

- Points d’entrée : `__toString()`, `getId()`, `getSlug()`, `setSlug()`, `getTitle()`, `setTitle()`, `getContent()`, `setContent()`, `getMainImageName()`, `setMainImageName()`, `getMainImageFile()`, `setMainImageFile()`, `getUpdatedAt()`, `setUpdatedAt()`, `getDeleteMainImage()`, `setDeleteMainImage()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/PageRepository.php](../../sitezinzine/src/Repository/PageRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PageController.php](../../sitezinzine/src/Controller/Admin/PageController.php)
- [sitezinzine/src/Form/PageType.php](../../sitezinzine/src/Form/PageType.php)
- [sitezinzine/src/Repository/PageRepository.php](../../sitezinzine/src/Repository/PageRepository.php)


**Points importants :**

- Champ de demande de suppression d’image distinct du nom persisté ; rendu des pages publiques géré par HomeController.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PageControllerTest.php](../../sitezinzine/tests/Controller/Admin/PageControllerTest.php)
- [sitezinzine/tests/Controller/HomeControllerTest.php](../../sitezinzine/tests/Controller/HomeControllerTest.php)
- [sitezinzine/tests/Entity/PageTest.php](../../sitezinzine/tests/Entity/PageTest.php)
- [sitezinzine/tests/Form/PageTypeTest.php](../../sitezinzine/tests/Form/PageTypeTest.php)
- [sitezinzine/tests/Repository/PageRepositoryTest.php](../../sitezinzine/tests/Repository/PageRepositoryTest.php)

### sitezinzine/src/Entity/PasswordResetToken.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/PasswordResetToken.php)

**Rôle :** Jeton persistant de réinitialisation lié à un utilisateur et à une expiration.

**Fonctionnalités principales :**

- Jeton persistant de réinitialisation lié à un utilisateur et à une expiration.

**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)


**Points importants :**

- isExpired() compare l’expiration à l’heure courante ; retrait du jeton par le contrôleur après utilisation.

**Tests associés :**

- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)
- [sitezinzine/tests/Entity/PasswordResetTokenTest.php](../../sitezinzine/tests/Entity/PasswordResetTokenTest.php)
- [sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php](../../sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php)

### sitezinzine/src/Entity/PendingRebroadcast.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/PendingRebroadcast.php)

**Rôle :**

Occurrence en attente de placement : émission, groupe et date de création, sans horaire.

**Dépend principalement de :**

- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)


**Points importants :**

- Occurrence sans horaire : émission/clé/création et status pending ou dismissed ; isPending(), isDismissed(), dismiss(), restore(). DELETE du Parc conserve une exclusion dismissed ; placement réussi supprime physiquement le Pending consommé. Pas d’unicité SQL sur le groupe.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)
- [sitezinzine/tests/Entity/PendingRebroadcastTest.php](../../sitezinzine/tests/Entity/PendingRebroadcastTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)
- [sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php](../../sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Entity/ProgrammationRule.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/ProgrammationRule.php)

**Rôle :** Règle de programmation d’une catégorie, numérotée et bornée dans le temps.

**Fonctionnalités principales :**

- Points d’entrée : `__toString()`, `getDisplayName()`, `getId()`, `getCategory()`, `setCategory()`, `getRuleNumber()`, `setRuleNumber()`, `getValidFrom()`, `setValidFrom()`, `getValidUntil()`, `setValidUntil()`, `isActive()`, `getIsActive()`, `setIsActive()`, `getDeletedAt()`, `setDeletedAt()`, `getCreatedAt()`, `setCreatedAt()`, `getUpdatedAt()`, `setUpdatedAt()`, `getSlots()`, `addSlot()`, `removeSlot()`, `softDelete()`, `restore()`, `isDeleted()`, `isCurrentlyValid()`, `touch()`, `getActiveSlotsCount()`, `hasAdditionalRebroadcast()`, `setHasAdditionalRebroadcast()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationInterface.php](../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)


**Points importants :**

- hasAdditionalRebroadcast() / setHasAdditionalRebroadcast() : option false par défaut, seule autorisation d’une supplémentaire régulière via PendingRebroadcastService::regularRuleAllowsAdditionalRebroadcast(). Pas de dérogation pour catégorie exceptionnelle. synchronizeGroup() purge les actifs inéligibles des groupes modifiables, après le gel historique ; aucun nettoyage global de l’historique.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleTest.php)
- [sitezinzine/tests/Form/ProgrammationRuleTypeTest.php](../../sitezinzine/tests/Form/ProgrammationRuleTypeTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php](../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Entity/ProgrammationRuleSlot.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Rôle :** Décrit un créneau récurrent d’une règle, pas une occurrence datée.

**Fonctionnalités principales :**

- Points d’entrée : `__toString()`, `getId()`, `getRule()`, `setRule()`, `getDayOfWeek()`, `setDayOfWeek()`, `getStartTime()`, `setStartTime()`, `getDurationMinutes()`, `setDurationMinutes()`, `getBroadcastRank()`, `setBroadcastRank()`, `getWeekOffset()`, `setWeekOffset()`, `getRecurrenceType()`, `setRecurrenceType()`, `getMonthlyOccurrence()`, `setMonthlyOccurrence()`, `getMonthInterval()`, `setMonthInterval()`, `getWeekParity()`, `setWeekParity()`, `getWeekParityLabel()`, `getMonthIntervalLabel()`, `isActive()`, `getIsActive()`, `setIsActive()`, `getDeletedAt()`, `setDeletedAt()`, `getCreatedAt()`, `setCreatedAt()`, `getUpdatedAt()`, `setUpdatedAt()`, `softDelete()`, `restore()`, `isDeleted()`, `getBroadcastLabel()`, `getWeekOffsetLabel()`, `getRecurrenceLabel()`, `getMonthlyOccurrenceLabel()`, `getDayLabel()`, `getRadioDayLabel()`, `getEndTime()`, `isWeekly()`, `isMonthly()`, `touch()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Form/ProgrammationRuleSlotType.php](../../sitezinzine/src/Form/ProgrammationRuleSlotType.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)


**Points importants :**

- Jour ISO, heure, durée, broadcastRank, weekOffset, périodicité mensuelle/hebdomadaire et parité ; activation et suppression logique.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)
- [sitezinzine/tests/Entity/DiffusionDraftTest.php](../../sitezinzine/tests/Entity/DiffusionDraftTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Entity/GridSlotArbitrationTest.php](../../sitezinzine/tests/Entity/GridSlotArbitrationTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php)
- [sitezinzine/tests/Entity/ProgrammationRuleTest.php](../../sitezinzine/tests/Entity/ProgrammationRuleTest.php)
- [sitezinzine/tests/Form/ProgrammationRuleSlotTypeTest.php](../../sitezinzine/tests/Form/ProgrammationRuleSlotTypeTest.php)
- [sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)
- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php](../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Entity/SiteImage.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/SiteImage.php)

**Rôle :** Image configurable identifiée par une clé technique unique.

**Fonctionnalités principales :**

- Points d’entrée : `getId()`, `getKey()`, `setKey()`, `getLabel()`, `setLabel()`, `getDescription()`, `setDescription()`, `getThumbnail()`, `setThumbnail()`, `getThumbnailFile()`, `setThumbnailFile()`, `getUpdatedAt()`, `setUpdatedAt()`, `__toString()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/SiteImageRepository.php](../../sitezinzine/src/Repository/SiteImageRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/SiteImageController.php](../../sitezinzine/src/Controller/Admin/SiteImageController.php)
- [sitezinzine/src/Form/SiteImageType.php](../../sitezinzine/src/Form/SiteImageType.php)
- [sitezinzine/src/Repository/SiteImageRepository.php](../../sitezinzine/src/Repository/SiteImageRepository.php)


**Points importants :**

- image_key unique (100), label obligatoire (255), description/thumbnail/updatedAt nullable ; Vich site_images, JPEG/PNG/WEBP ≤2 Mo ; fichier non nul actualise updatedAt.

**Tests associés :**

- [sitezinzine/tests/Entity/SiteImageTest.php](../../sitezinzine/tests/Entity/SiteImageTest.php)
- [sitezinzine/tests/Form/SiteImageTypeTest.php](../../sitezinzine/tests/Form/SiteImageTypeTest.php)
- [sitezinzine/tests/Repository/SiteImageRepositoryTest.php](../../sitezinzine/tests/Repository/SiteImageRepositoryTest.php)

### sitezinzine/src/Entity/Theme.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/Theme.php)

**Rôle :** Thème de classement d’émissions avec image.

**Fonctionnalités principales :**

- Thème de classement d’émissions avec image.

**Dépend principalement de :**

- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Form/ThemeType.php](../../sitezinzine/src/Form/ThemeType.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)


**Points importants :**

- Relation avec les émissions ; upload Vich. Les regroupements de thèmes sont aussi définis dans EmissionRepository.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ThemeControllerTest.php](../../sitezinzine/tests/Controller/Admin/ThemeControllerTest.php)
- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Entity/ThemeTest.php](../../sitezinzine/tests/Entity/ThemeTest.php)
- [sitezinzine/tests/Form/ThemeTypeTest.php](../../sitezinzine/tests/Form/ThemeTypeTest.php)
- [sitezinzine/tests/Integration/ThemeDoctrineTest.php](../../sitezinzine/tests/Integration/ThemeDoctrineTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/ThemeRepositoryTest.php](../../sitezinzine/tests/Repository/ThemeRepositoryTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Support/FunctionalTestCase.php](../../sitezinzine/tests/Support/FunctionalTestCase.php)
- [sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php](../../sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php)

### sitezinzine/src/Entity/User.php

[Ouvrir le fichier](../../sitezinzine/src/Entity/User.php)

**Rôle :** Compte de connexion avec rôles, email, pseudo et relations éditoriales.

**Fonctionnalités principales :**

- Points d’entrée : `getId()`, `getUsername()`, `setUsername()`, `getUserIdentifier()`, `getRoles()`, `setRoles()`, `getPassword()`, `setPassword()`, `eraseCredentials()`, `getEmail()`, `setEmail()`, `isVerified()`, `setVerified()`, `getEmissions()`, `addEmission()`, `removeEmission()`, `getEvenements()`, `addEvenement()`, `removeEvenement()`, `getCategories()`, `addCategory()`, `removeCategory()`, `getPseudo()`, `setPseudo()`, `getDisplayName()`, `getPendingEmail()`, `setPendingEmail()`, `isApproved()`, `setApproved()`, `getDeletedAt()`, `setDeletedAt()`, `isDeleted()`, `deactivate()`, `reactivate()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AdminController.php](../../sitezinzine/src/Controller/Admin/AdminController.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)
- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Entity/PasswordResetToken.php](../../sitezinzine/src/Entity/PasswordResetToken.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Form/ProfileType.php](../../sitezinzine/src/Form/ProfileType.php)
- [sitezinzine/src/Form/RegistrationFormType.php](../../sitezinzine/src/Form/RegistrationFormType.php)
- [sitezinzine/src/Form/UserRolesType.php](../../sitezinzine/src/Form/UserRolesType.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)
- [sitezinzine/src/Security/UserChecker.php](../../sitezinzine/src/Security/UserChecker.php)
- [sitezinzine/src/Service/EmissionUserChoicesProvider.php](../../sitezinzine/src/Service/EmissionUserChoicesProvider.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)
- [sitezinzine/config/packages/security.yaml](../../sitezinzine/config/packages/security.yaml)


**Points importants :**

- Identifiant username ; ROLE_USER systématique, ROLE_VERIFIED si vérifié ; verified/approved distincts. deletedAt bloque la connexion ; deactivate() idempotent, reactivate() efface la date. Associations conservées.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/AdminControllerTest.php](../../sitezinzine/tests/Controller/Admin/AdminControllerTest.php)
- [sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php](../../sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php)
- [sitezinzine/tests/Controller/Admin/CategorieControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieControllerTest.php)
- [sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php](../../sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php)
- [sitezinzine/tests/Controller/Admin/EditeurControllerTest.php](../../sitezinzine/tests/Controller/Admin/EditeurControllerTest.php)
- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php)
- [sitezinzine/tests/Controller/Admin/EvenementControllerTest.php](../../sitezinzine/tests/Controller/Admin/EvenementControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)
- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)
- [sitezinzine/tests/Controller/RegistrationControllerTest.php](../../sitezinzine/tests/Controller/RegistrationControllerTest.php)
- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)
- [sitezinzine/tests/Controller/SecurityControllerTest.php](../../sitezinzine/tests/Controller/SecurityControllerTest.php)
- [sitezinzine/tests/Entity/CategorieTest.php](../../sitezinzine/tests/Entity/CategorieTest.php)
- [sitezinzine/tests/Entity/EmissionTest.php](../../sitezinzine/tests/Entity/EmissionTest.php)
- [sitezinzine/tests/Entity/EvenementTest.php](../../sitezinzine/tests/Entity/EvenementTest.php)
- [sitezinzine/tests/Entity/PasswordResetTokenTest.php](../../sitezinzine/tests/Entity/PasswordResetTokenTest.php)
- [sitezinzine/tests/Entity/UserTest.php](../../sitezinzine/tests/Entity/UserTest.php)
- [sitezinzine/tests/Form/RegistrationFormTypeTest.php](../../sitezinzine/tests/Form/RegistrationFormTypeTest.php)
- [sitezinzine/tests/Functional/AdminUserWorkflowTest.php](../../sitezinzine/tests/Functional/AdminUserWorkflowTest.php)
- [sitezinzine/tests/Functional/AuthorizationTest.php](../../sitezinzine/tests/Functional/AuthorizationTest.php)
- [sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php](../../sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php)
- [sitezinzine/tests/Functional/ProfileWorkflowTest.php](../../sitezinzine/tests/Functional/ProfileWorkflowTest.php)
- [sitezinzine/tests/Functional/RegistrationWorkflowTest.php](../../sitezinzine/tests/Functional/RegistrationWorkflowTest.php)
- [sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php](../../sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php)
- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Repository/UserRepositoryTest.php](../../sitezinzine/tests/Repository/UserRepositoryTest.php)
- [sitezinzine/tests/Security/EmailVerifierTest.php](../../sitezinzine/tests/Security/EmailVerifierTest.php)
- [sitezinzine/tests/Security/UserCheckerTest.php](../../sitezinzine/tests/Security/UserCheckerTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)
- [sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php](../../sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php)
- [sitezinzine/tests/Support/FunctionalTestCase.php](../../sitezinzine/tests/Support/FunctionalTestCase.php)

## Repositories

### sitezinzine/src/Repository/AnnonceRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/AnnonceRepository.php)

**Rôle :** Sélectionne les annonces à venir, les listes administratives et les anciennes annonces.

**Fonctionnalités principales :**

- Méthodes déclarées : `findUpcomingAnnonces()`, `findUpcomingAnnoncesQuery()`, `findPublicById()`, `publicVisibilityQueryBuilder()`, `findAllDesc()`, `findAllDescQuery()`, `findOldAnnonces()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)

**Utilisé notamment par :**

- [sitezinzine/src/Command/DeleteOldAnnoncesCommand.php](../../sitezinzine/src/Command/DeleteOldAnnoncesCommand.php)
- [sitezinzine/src/Controller/Admin/AnnonceAdminController.php](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php)
- [sitezinzine/src/Controller/AnnonceController.php](../../sitezinzine/src/Controller/AnnonceController.php)
- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)


**Points importants :**

- Les variantes de liste ont des filtres distincts ; findOldAnnonces alimente la suppression définitive.

**Tests associés :**

- [sitezinzine/tests/Controller/AnnonceControllerTest.php](../../sitezinzine/tests/Controller/AnnonceControllerTest.php)
- [sitezinzine/tests/Repository/AnnonceRepositoryTest.php](../../sitezinzine/tests/Repository/AnnonceRepositoryTest.php)

### sitezinzine/src/Repository/CategoriesRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/CategoriesRepository.php)

**Rôle :** Liste et pagine les catégories avec comptage d’émissions et filtres de personnes/initiales.

**Fonctionnalités principales :**

- Méthodes déclarées : `paginateCategoriesWithCount()`, `findAllAsc()`, `findAllWithCount()`, `findLatestEmissions()`, `findDistinctEditeursWithNames()`, `createActiveOrCurrentQueryBuilder()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/API/CategoriesController.php](../../sitezinzine/src/Controller/API/CategoriesController.php)
- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Controller/CategoriesShowsController.php](../../sitezinzine/src/Controller/CategoriesShowsController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Form/CategorieTagImageType.php](../../sitezinzine/src/Form/CategorieTagImageType.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)


**Points importants :**

- Requêtes de catégories actives ou catégorie courante pour conserver une ancienne association de formulaire.

**Tests associés :**

- [sitezinzine/tests/Controller/API/CategoriesControllerTest.php](../../sitezinzine/tests/Controller/API/CategoriesControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/CategoriesShowsControllerTest.php](../../sitezinzine/tests/Controller/CategoriesShowsControllerTest.php)
- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)

### sitezinzine/src/Repository/CategorieTagImageRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)

**Rôle :** Retrouve les couvertures annuelles par catégorie et année.

**Fonctionnalités principales :**

- Méthodes déclarées : `findOneByCategorieAndYear()`, `findByCategorieOrderedByYearDesc()`, `findAllOrdered()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieTagImageController.php](../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php)
- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)


**Points importants :**

- Consulté lors de l’écriture des tags MP3 ; propose également les listes triées.

**Tests associés :**

- [sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php](../../sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php)
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)

### sitezinzine/src/Repository/DiffusionDraftRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)

**Rôle :** Recherche les drafts par semaine, slot, chevauchement, groupe et lien de publication.

**Fonctionnalités principales :**

- Méthodes déclarées : `findOneBySlotAndHoraire()`, `findByWeek()`, `findOverlappingDrafts()`, `findActiveForGroupConsultation()`, `findForPoolByGroupKeys()`, `findByAssignmentGroupKey()`, `findOneRegularIncludingDeletedBySlotAndHoraire()`, `findOneRegularBySlotAndHoraire()`, `findRegularDraftsBySlotAndStartsAtPairs()`, `findPublishableByWeek()`, `findFutureDraftsByAssignmentGroupKeys()`, `findOneActiveDraftBySlotAndHoraire()`, `findByPublishedDiffusionIds()`, `findRegularGroupsByRule()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridDraftOverlapService.php](../../sitezinzine/src/Service/GridDraftOverlapService.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)


**Points importants :**

- findByAssignmentGroupKey() filtre deletedAt IS NULL et trie horaire, sans filtre de statut/type. Le populator filtre ensuite manual_rebroadcast et émission ; le contrôleur Parc filtre isDraft() et absence de lien pour son historique.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Repository/DiffusionRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Rôle :** Recherche les diffusions par semaine, émission, horaire ou statut.

**Fonctionnalités principales :**

- Méthodes déclarées : `earliestPublishedCivilTime()`, `findLatest()`, `findByWeek()`, `hasDiffusionsBetween()`, `findAllAtHoraire()`, `findMaxNumbersBeforeForEmissionIds()`, `countPublishedBeforeForEmissionIds()`, `findPublishedByWeek()`, `findLatestByEmission()`, `findAllByEmission()`, `findForPoolByGroupKeys()`, `findRebroadcastCandidatesByGroupKeys()`, `findByAssignmentGroupKey()`, `findPublishedByAssignmentGroupKey()`, `countPublishedBeforeForAssignmentGroupKeys()`, `countPublishedBeforeByEmissionAndGroup()`, `countPublishedByEmission()`, `findPublishedHistoryForEmissionIds()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)
- [sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php](../../sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)


**Points importants :**

- findPublishedHistoryForEmissionIds(ids,limit=6) : total COUNT published par émission, tous groupes y compris null, sans borne temporelle ni MAX du rang ; items limités par émission après tri date/ID décroissants. Utilisé par les deux endpoints de candidats, distinct de findByAssignmentGroupKey() du parc.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Repository/DiffusionRepositoryTest.php](../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)
- [sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php](../../sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php)

### sitezinzine/src/Repository/EditeurRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/EditeurRepository.php)

**Rôle :** Pagine les émissions rattachées à un éditeur.

**Fonctionnalités principales :**

- Méthodes déclarées : `paginateEmissions()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EditeurController.php](../../sitezinzine/src/Controller/Admin/EditeurController.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)


**Points importants :**

- Filtrage par initiale et accès Doctrine standard à Editeur.

**Tests associés :**

- [sitezinzine/tests/Repository/EditeurRepositoryTest.php](../../sitezinzine/tests/Repository/EditeurRepositoryTest.php)

### sitezinzine/src/Repository/EmissionRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/EmissionRepository.php)

**Rôle :** Centralise les recherches, paginations, candidats de grille et données de programme des émissions.

**Fonctionnalités principales :**

- Méthodes déclarées : `paginateEmissionsAdmin()`, `paginateEmissions()`, `findEmissionsByDate()`, `getThemeGroups()`, `findEmissionsByThemeGroup()`, `paginateEmissionsByThemeGroup()`, `getLastDiffusion()`, `getNextDiffusion()`, `lastEmissionsByGroupTheme()`, `findBySearchAdmin()`, `findBySearch()`, `findLastDiffusionDate()`, `findLatestByCategory()`, `findWithDureeLowerThan()`, `createLatestByCategoryQueryBuilder()`, `findAssignableForCategory()`, `findLatestFirstPassCandidatesByCategory()`, `findSpecialCandidatesForRegularCategory()`, `countSpecialCandidatesForRegularCategory()`, `findSpecialCandidatesForNonRegularCategory()`, `countSpecialCandidatesForNonRegularCategory()`, `normalizeSpecialCandidateRows()`, `findAutoGeneratedForSlotAndStartsAt()`, `findPendingCompletionForUser()`, `countPendingCompletionForUser()`, `findAllPendingCompletion()`, `countAllPendingCompletion()`, `findGridCandidatesByCategory()`, `findProgramForDate()`, `findCategoriesForUser()`, `findThemesForUser()`, `buildWordSearchRegex()`, `findRecentNonRegularEmissionsForPool()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/API/EmissionsController.php](../../sitezinzine/src/Controller/API/EmissionsController.php)
- [sitezinzine/src/Controller/Admin/AdminController.php](../../sitezinzine/src/Controller/Admin/AdminController.php)
- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Controller/CategoriesShowsController.php](../../sitezinzine/src/Controller/CategoriesShowsController.php)
- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)
- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Twig/Components/RelatedEmissions.php](../../sitezinzine/src/Twig/Components/RelatedEmissions.php)


**Points importants :**

- findSpecialCandidatesForRegularCategory()/findSpecialCandidatesForNonRegularCategory() calculent playCount par LEFT JOIN filtré published. findRecentNonRegularEmissionsForPool() reste la sélection des nouvelles émissions : dix jours, pas de Diffusion ni Draft actif, sans règle active valide.


**Tests associés :**

- [sitezinzine/tests/Controller/API/EmissionsControllerTest.php](../../sitezinzine/tests/Controller/API/EmissionsControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/CategoriesShowsControllerTest.php](../../sitezinzine/tests/Controller/CategoriesShowsControllerTest.php)
- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php](../../sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php)
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../sitezinzine/tests/Repository/EmissionRepositoryTest.php)
- [sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php](../../sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php)

### sitezinzine/src/Repository/EvenementRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/EvenementRepository.php)

**Rôle :** Sélectionne les événements à venir, récents publics ou anciens.

**Fonctionnalités principales :**

- Méthodes déclarées : `findUpcomingEvenements()`, `findLatestPublicEvenements()`, `findAllDesc()`, `findOldEvenements()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EvenementController.php](../../sitezinzine/src/Controller/Admin/EvenementController.php)
- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)
- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)


**Points importants :**

- findLatestPublicEvenements exclut softDelete ; ne pas généraliser ce filtre à toutes les autres méthodes.

**Tests associés :**

- [sitezinzine/tests/Repository/EvenementRepositoryTest.php](../../sitezinzine/tests/Repository/EvenementRepositoryTest.php)

### sitezinzine/src/Repository/GridSlotArbitrationRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Rôle :** Charge les décisions applicables à une semaine ou à une occurrence.

**Fonctionnalités principales :**

- Méthodes déclarées : `findRelevantForWeek()`, `findActiveForOccurrences()`, `findOneActiveForOccurrence()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Service/GridDraftOverlapService.php](../../sitezinzine/src/Service/GridDraftOverlapService.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)


**Points importants :**

- Tient compte des horaires originaux et déplacés ; exclut le statut cancelled, pas uniquement les décisions resolved.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php](../../sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)

### sitezinzine/src/Repository/InviteOldAnimateurRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)

**Rôle :** Recherche les personnes invitées/anciennes et leurs émissions.

**Fonctionnalités principales :**

- Méthodes déclarées : `findFiltered()`, `paginateEmissions()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)


**Points importants :**

- Filtres initiale et ancienanimateur ; pagination des émissions associées.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php](../../sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php)
- [sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php](../../sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php)

### sitezinzine/src/Repository/PageRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/PageRepository.php)

**Rôle :** Accès aux contenus de pages par slug.

**Fonctionnalités principales :**

- Méthodes déclarées : `findOneBySlug()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PageController.php](../../sitezinzine/src/Controller/Admin/PageController.php)
- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)
- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)


**Points importants :**

- findOneBySlug complète les méthodes Doctrine standard ; aucun rendu HTML ici.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PageControllerTest.php](../../sitezinzine/tests/Controller/Admin/PageControllerTest.php)
- [sitezinzine/tests/Repository/PageRepositoryTest.php](../../sitezinzine/tests/Repository/PageRepositoryTest.php)

### sitezinzine/src/Repository/PendingRebroadcastRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)

**Rôle :**

Liste globale du Parc avec émission/catégorie jointes, recherches et existence par groupe.

**Fonctionnalités principales :**

- Méthodes déclarées : `findAllForPool()`, `findByAssignmentGroupKey()`, `existsForAssignmentGroupKey()`, `existsForEmission()`, `findEmissionIdsPresentInPool()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Points importants :**

- findAllForPool() : tous les status=pending, y compris groupes rule_, joint émission/catégorie, tri création/ID. Le commentaire PHP décrit encore une ancienne exclusion ; la requête exécutée ne la contient plus. Les autres recherches par groupe/émission restent inchangées et peuvent inclure dismissed/réguliers ; findEmissionIdsPresentInPool() filtre pending.


**Tests associés :**

- [sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php](../../sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Repository/ProgrammationRuleRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)

**Rôle :** Accès aux règles actives, supprimées, valides à une date et numéros par catégorie.

**Fonctionnalités principales :**

- Méthodes déclarées : `save()`, `remove()`, `createNotDeletedQueryBuilder()`, `createActiveQueryBuilder()`, `findAllNotDeleted()`, `findDeletedRules()`, `findActiveRules()`, `findActiveRulesForDate()`, `findMaxRuleNumberByCategory()`, `hasActiveRuleForCategory()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)


**Points importants :**

- hasActiveRuleForCategory définit le choix régulier/non régulier des candidats ponctuels ; save/remove peuvent persister/supprimer.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)

**Rôle :** Accès aux slots actifs/non supprimés par règle ou jour.

**Fonctionnalités principales :**

- Méthodes déclarées : `save()`, `remove()`, `createNotDeletedQueryBuilder()`, `createActiveQueryBuilder()`, `findNotDeletedByRule()`, `findActiveByRule()`, `findActiveByDay()`, `findActiveStructuralConflictCandidates()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)


**Points importants :**

- findActiveStructuralConflictCandidates() charge slots actifs non supprimés et règles actives non supprimées ; le diagnostic appartient à ProgrammationRuleConflictChecker.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)
- [sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php](../../sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php](../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php)

### sitezinzine/src/Repository/SiteImageRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/SiteImageRepository.php)

**Rôle :** Recherche des images configurables par clé.

**Fonctionnalités principales :**

- Méthodes déclarées : `findOneByKey()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/SiteImageController.php](../../sitezinzine/src/Controller/Admin/SiteImageController.php)
- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)
- [sitezinzine/src/Entity/SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php)


**Points importants :**

- findOneByKey() délègue à findOneBy ; playlist_day / playlist_night utilisés à l’accueil.

**Tests associés :**

- [sitezinzine/tests/Repository/SiteImageRepositoryTest.php](../../sitezinzine/tests/Repository/SiteImageRepositoryTest.php)

### sitezinzine/src/Repository/ThemeRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/ThemeRepository.php)

**Rôle :** Pagine les émissions rattachées à un thème.

**Fonctionnalités principales :**

- Méthodes déclarées : `paginateEmissions()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)
- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)
- [sitezinzine/src/Twig/Components/RelatedEmissions.php](../../sitezinzine/src/Twig/Components/RelatedEmissions.php)


**Points importants :**

- Filtrage par initiale ; les groupes de thèmes ne sont pas définis ici.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ThemeControllerTest.php](../../sitezinzine/tests/Controller/Admin/ThemeControllerTest.php)
- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Repository/ThemeRepositoryTest.php](../../sitezinzine/tests/Repository/ThemeRepositoryTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)
- [sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php](../../sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php)

### sitezinzine/src/Repository/UserRepository.php

[Ouvrir le fichier](../../sitezinzine/src/Repository/UserRepository.php)

**Rôle :** Accès Doctrine aux comptes et mise à niveau des mots de passe.

**Fonctionnalités principales :**

- Méthodes déclarées : `upgradePassword()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AdminController.php](../../sitezinzine/src/Controller/Admin/AdminController.php)
- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)
- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Service/EmissionUserChoicesProvider.php](../../sitezinzine/src/Service/EmissionUserChoicesProvider.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)


**Points importants :**

- upgradePassword persiste le nouveau hash ; le contrôle verified/approved appartient à UserChecker.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)
- [sitezinzine/tests/Controller/RegistrationControllerActionTest.php](../../sitezinzine/tests/Controller/RegistrationControllerActionTest.php)
- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)
- [sitezinzine/tests/Repository/UserRepositoryTest.php](../../sitezinzine/tests/Repository/UserRepositoryTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)

## Services

### sitezinzine/src/Service/RegularSlotOccupancy.php

[Ouvrir le fichier](../../sitezinzine/src/Service/RegularSlotOccupancy.php)

**Rôle :** `durationMinutes()` conserve la réservation si la durée de l’émission est nulle au sens de `null`. Sinon elle arrondit au multiple de 15 minutes supérieur ou égal. Les rangs réguliers utilisent cette occupation sans réécriture de la règle.

### sitezinzine/src/Service/GridWeekProtection.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridWeekProtection.php)

**Rôle :** `state()` distingue preuve manuelle, publications et protection. `isProtected()` retient leur union, même pour une validation devenue vide ou une publication ancienne sans preuve.

### sitezinzine/src/Service/GridWeekValidation.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridWeekValidation.php)

**Rôle :** Lit et écrit [GridWeekValidationState.php](../../sitezinzine/src/Entity/GridWeekValidationState.php) via DBAL. Dans `changeManually()`, seule une transition de l’état validé incrémente la révision. `revokeForConflict()` retire la preuve sans incrément. [Sélection du tableau de bord](search-index.md#semaines-en-attente).

### sitezinzine/src/Service/GridManualValidationService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridManualValidationService.php)

**Rôle :** `validateWeek()` appelle `changeManually()`, contrôle les conflits des brouillons puis demande la publication. Le serveur applique ce contrôle même en cas de soumission directe.

### sitezinzine/src/Service/GridWeekSynchronization.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridWeekSynchronization.php)

**Rôle :** Déduplique les semaines affectées, dépublie celles qui ont des publications et retient toutes les semaines protégées. Après le flush, une collision technique bloquante lève [GridPublicationCollision.php](../../sitezinzine/src/Exception/GridPublicationCollision.php). Un conflit effectif révoque la validation sans annuler les modifications. Sinon, les semaines publiables sont republiées à révision constante. Le service intervient dans les transactions des parcours qui l’appellent.

### sitezinzine/src/Service/NonRegularGroupMutation.php

[Ouvrir le fichier](../../sitezinzine/src/Service/NonRegularGroupMutation.php)

**Rôle :** Encadre dans une transaction les opérations de groupe non régulier qui utilisent `run()`.

### sitezinzine/src/Service/NonRegularScheduledOccurrences.php

[Ouvrir le fichier](../../sitezinzine/src/Service/NonRegularScheduledOccurrences.php)

**Rôle :** `summarize()` compte les passages par émission et groupe sans compter deux fois une diffusion et son brouillon lié. Le parc utilise ce résultat pour décider du maintien de la proposition.

### sitezinzine/src/Service/NonRegularPendingVisibility.php

[Ouvrir le fichier](../../sitezinzine/src/Service/NonRegularPendingVisibility.php)

**Rôle :** Filtre les propositions non régulières selon la semaine affichée et les passages du groupe. Les émissions nouvelles sans proposition suivent une sélection distincte.

### sitezinzine/src/Service/PublicProgrammePeriod.php

[Ouvrir le fichier](../../sitezinzine/src/Service/PublicProgrammePeriod.php)

**Rôle :** `containing()` ramène une date au lundi à minuit à Paris. La borne exclusive est huit jours plus tard. `previous()` et `next()` décalent de sept jours. `isAccessible()` autorise la période courante et les archives comprises entre la première période publiée et la période courante.

### sitezinzine/src/Service/EmissionUserChoicesProvider.php

[Ouvrir le fichier](../../sitezinzine/src/Service/EmissionUserChoicesProvider.php)

**Rôle :** Construit les choix de titulaires d’une émission selon catégorie, associations historiques et permissions.

**Fonctionnalités principales :**

- Méthodes déclarées : `getChoices()`, `getStatus()`, `getLabel()`, `getGroupLabel()`, `isCurrentCategoryUser()`, `getCategoryUsers()`, `getHistoricalUsers()`, `mergeUniqueUsers()`, `resolveStatus()`, `compareUsers()`, `statusRank()`, `containsUser()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)


**Points importants :**

- Classe current/historical/outside ; conserve les anciennes associations ; tous les utilisateurs seulement si l’option l’autorise.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/src/Service/GridAssignmentService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridAssignmentService.php)

**Rôle :** Affecte une émission au rang 1 et crée ou met à jour les drafts des créneaux actifs de sa règle.

**Fonctionnalités principales :**

- Méthodes déclarées : `assign()`, `removeCancelledOccurrenceInCurrentUnitOfWork()`, `remove()`, `upsertDraft()`, `buildAssignmentGroupKey()`, `resolveDurationMinutes()`, `computeStartsAtFromAnchor()`, `getRadioWeekStart()`, `radioDayIndexFromDayOfWeek()`, `getAffectedRadioWeeks()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :**

assign() : seuls regularRuleAllowsAdditionalRebroadcast() et les exclusions autorisent une proposition régulière ; exception de catégorie supprimée. remove() orchestre retrait complet et dévalidation/republication. removeCancelledOccurrenceInCurrentUnitOfWork() retire le groupe ou le seul passage, conserve les Diffusion annulées unpublished et compacte les survivants avec leurs liens ; transaction et flush détenus par cancelOccurrence(). Aucun rang de slot modifié. Les deux parcours `assign()` et `remove()` encadrent leurs écritures par `unpublishAffected()` et `republishAfterFlush()`, en tenant compte des destinations arbitrées.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Integration/GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php)

- [sitezinzine/tests/Functional/GridOccurrenceCancellationWorkflowTest.php](../../sitezinzine/tests/Functional/GridOccurrenceCancellationWorkflowTest.php)


### sitezinzine/src/Service/GridConflictDetector.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridConflictDetector.php)

**Rôle :** Compare les intervalles des segments et enrichit leur diagnostic de chevauchement.

**Fonctionnalités principales :**

- Méthodes déclarées : `detectForWeek()`, `detectForDay()`, `resetConflicts()`, `addMixedConflicts()`, `segmentsOverlap()`, `resolveConflictType()`, `resolveConflictSeverity()`, `mergeConflictType()`, `mergeConflictSeverity()`, `regularReference()`, `recordConflict()`, `findBlockingOverlapsForRange()`.

**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)


**Points importants :**

- Compare les intervalles bloquants après hydratation. Deux bornes adjacentes sont compatibles. Le diagnostic mixte marque les deux occupations et fournit des références avec type de source, identité, horaires et sévérité. Le panneau peut ainsi retrouver une carte masquée.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)
- [sitezinzine/tests/Service/GridConflictDetectorTest.php](../../sitezinzine/tests/Service/GridConflictDetectorTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)

### sitezinzine/src/Service/GridDraftOverlapService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridDraftOverlapService.php)

**Rôle :**

Filtre les chevauchements de drafts selon les arbitrages ; aucun appel applicatif identifié.

**Fonctionnalités principales :**

- Méthodes déclarées : `findBlockingOverlaps()`, `hasBlockingOverlap()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :**

- Ignore les drafts réguliers associés à une action cancel/reschedule, sans filtrer le statut de cet arbitrage. Variante sans projection régulière ; aucun appelant applicatif identifié.

**Tests associés :**

- [sitezinzine/tests/Service/GridDraftOverlapServiceTest.php](../../sitezinzine/tests/Service/GridDraftOverlapServiceTest.php) : non-réguliers bloquants, slots absents/non persistés, arbitrages cancel/reschedule exclus, keep conservé, excludeDraftId et booléen. Aucun appel applicatif au service identifié.

### sitezinzine/src/Service/GridOccurrenceProjectionService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)

**Rôle :** Applique les arbitrages aux occurrences théoriques pour l’affichage.

**Fonctionnalités principales :**

- Méthodes déclarées : `applyForWeek()`, `buildProjectedSegment()`, `buildFallbackSegmentFromArbitration()`, `buildOccurrenceKey()`, `withDefaultProjectionFlags()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)


**Points importants :**

- Conserve une origine non bloquante et injecte la destination d’un déplacement, y compris depuis une autre semaine. Ne déplace pas les lignes DiffusionDraft.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)
- [sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php](../../sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)

### sitezinzine/src/Service/GridPlacementConflictService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridPlacementConflictService.php)

**Rôle :**

Contrôle les collisions de placement avec les drafts et les occurrences régulières projetées.

**Fonctionnalités principales :**

- Méthodes déclarées : `findBlockingDraftOverlaps()`, `hasBlockingDraftOverlap()`, `findBlockingRegularOverlaps()`, `applyRegularOccupations()`, `hasBlockingRegularOverlap()`, `hasBlockingOverlap()`, `getRadioWeekStart()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)


**Points importants :**

- Projette la semaine radio du début demandé, applique les occupations effectives avec `applyRegularOccupations()` puis contrôle les réguliers via GridConflictDetector ; filtre les drafts associés à cancel/reschedule. excludeDraftId permet le déplacement. Pas de contrôle général de toutes les semaines traversées.

**Tests associés :**

- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)

### sitezinzine/src/Service/GridPublicationService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridPublicationService.php)

**Rôle :** Prévisualise et publie les passages éligibles à leur horaire effectif. Réutilise la diffusion liée quand elle est admissible. La publication technique seule ne crée aucune preuve de validation manuelle.

**Fonctionnalités principales :**

- Méthodes déclarées : `previewWeekPublication()`, `resolveRadioWeekBounds()`, `indexDiffusionsByHoraire()`, `buildHoraireKey()`, `publishWeek()`, `applyWeekPublication()`, `resolvePendingRebroadcastUpperBound()`, `resolveEffectivePublishableDrafts()`, `buildOccurrenceKey()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :**

- publishWeek() ouvre la transaction ; applyWeekPublication() applique les écritures/flush dans la transaction appelante et recalcule la preview. resolveEffectivePublishableDrafts() lit les arbitrages : annulations exclues, déplacements sélectionnés à la date effective, origines inter-semaines retrouvées par findOneActiveDraftBySlotAndHoraire(). Le Draft conserve sa date d’origine, la Diffusion reçoit la date effective. Deux flush autour de la population du Parc. Voir [cycle](domains/grid.md#flux-draft---diffusion---draft).


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridPublicationServiceTest.php](../../sitezinzine/tests/Integration/GridPublicationServiceTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)

### sitezinzine/src/Service/GridRebroadcastCoverageService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)

**Rôle :** Diagnostique les rediffusions régulières et complète celles dont la source est identifiable.

**Fonctionnalités principales :**

- Méthodes déclarées : `previewWeek()`, `analyseRebroadcastSegment()`, `buildItem()`, `toImmutable()`, `getRadioWeekStart()`, `fillMissingRebroadcastsForWeek()`, `buildAssignmentGroupKey()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)

**Utilisé notamment par :**

- [sitezinzine/config/services_test.yaml](../../sitezinzine/config/services_test.yaml)


**Points importants :**

- Crée seulement les cas missing ; peut réparer un groupe legacy non ambigu. Aucun appel depuis les contrôleurs actuels identifié ; tests unitaires et intégration présents.

**Tests associés :**

- [sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)

### sitezinzine/src/Service/GridUnpublicationService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridUnpublicationService.php)

**Rôle :** Dépublie les diffusions de la semaine et réactive les brouillons liés. L’ancienneté seule n’interdit pas la dépublication.

**Fonctionnalités principales :**

- Méthodes déclarées : `previewWeek()`, `unpublishWeek()`, `applyWeekUnpublication()`, `getRadioWeekStart()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)


**Points importants :**

- Refuse une semaine vide ou sans tous les drafts liés ; conserve les liens et ne recrée aucun draft. unpublishWeek() ouvre une transaction et flush ; applyWeekUnpublication() laisse ces responsabilités à l’appelant.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Integration/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Integration/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/GridUnpublicationServiceTest.php](../../sitezinzine/tests/Service/GridUnpublicationServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Service/GridViewBuilder.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridViewBuilder.php)

**Rôle :** Assemble projection, conflits et données affectées pour le rendu de grille.

**Fonctionnalités principales :**

- Méthodes déclarées : `build()`, `hasDraftConflicts()`, `hasOccupationConflicts()`, `prepareOccupations()`, `hydrateDraftGrid()`, `hydrateDiffusionGrid()`, `matchPublishedDiffusions()`, `manualEnd()`, `applyRegularSchedule()`, `getManualDraftDayIndex()`, `buildDraftKey()`, `findSpecialCategories()`, `hideCoveredGhostSegments()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :**

- `prepareOccupations()` projette les arbitrages, hydrate les passages puis appelle `detectForWeek()`. `hasDraftConflicts()` vérifie les occupations des brouillons même si la vue présente les publications. `hasValidatedWeek` reflète les publications présentes. La preuve manuelle est distincte.
- `matchPublishedDiffusions()` rapproche un brouillon régulier lié par son slot et son début d’origine, en vérifiant aussi l’horaire effectif. Seules les publications sans lien sont candidates par heure seule. Une correspondance ambiguë ne suffit pas.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)

### sitezinzine/src/Service/InfosSoirRssService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/InfosSoirRssService.php)

**Rôle :** Charge et met en cache le flux audio Infos Soir.

**Fonctionnalités principales :**

- Méthodes déclarées : `getLatest()`, `loadFeed()`.

**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :**

- URL fixée dans le code, cache 900 secondes, timeout HTTP 10 secondes ; erreurs journalisées et résultat vide en repli.

**Tests associés :**

- [sitezinzine/tests/Controller/HomeControllerActionTest.php](../../sitezinzine/tests/Controller/HomeControllerActionTest.php)
- [sitezinzine/tests/Service/InfosSoirRssServiceTest.php](../../sitezinzine/tests/Service/InfosSoirRssServiceTest.php)

### sitezinzine/src/Service/LiveEmissionCreator.php

[Ouvrir le fichier](../../sitezinzine/src/Service/LiveEmissionCreator.php)

**Rôle :** Crée une fiche d’émission à compléter depuis un créneau ou une catégorie.

**Fonctionnalités principales :**

- Méthodes déclarées : `createFromSlot()`, `createManualForCategory()`, `findUsersForCategory()`, `resolveDefaultTheme()`, `resolveEditorForCategory()`, `resolveManualLiveDuration()`, `buildTitle()`, `buildManualLiveTitle()`, `buildDescription()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :**

- Écrit immédiatement en base ; thème par défaut ID 15 ; utilisateurs lus via categories_user ; durée de catégorie ou 60 min pour un direct manuel.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Service/LiveEmissionCreatorTest.php](../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php)

### sitezinzine/src/Service/Mp3Processor.php

[Ouvrir le fichier](../../sitezinzine/src/Service/Mp3Processor.php)

**Rôle :** Range le MP3 téléversé, écrit ses tags et actualise le chemin/URL de l’émission.

**Fonctionnalités principales :**

- Méthodes déclarées : `process()`, `categoryCode()`, `prepare()`, `prepareCandidate()`, `editorialState()`, `editorialMembers()`, `existingFile()`, `publish()`, `publishCandidate()`, `publicUrl()`, `storedFileHash()`, `storedFileIdentity()`, `inspectStoredFile()`, `analyze()`, `nonEmptyTagValues()`, `workRoot()`, `release()`, `storedPath()`, `consumeUpload()`, `removeObsolete()`, `writeTags()`, `resolveCoverPath()`, `trimComment()`, `buildArtist()`, `artistFrom()`, `delete()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Enum/Mp3FailureStage.php](../../sitezinzine/src/Enum/Mp3FailureStage.php)
- [sitezinzine/src/Exception/Mp3OperationFailure.php](../../sitezinzine/src/Exception/Mp3OperationFailure.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/ValueObject/PreparedMp3.php](../../sitezinzine/src/ValueObject/PreparedMp3.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/config/services.yaml](../../sitezinzine/config/services.yaml)


**Points importants :**

prepare()/publish() manipulent un candidat privé, distinct de l’original ; tags vérifiés avant publication. Mp3Replacement coordonne replace()/reprocess() et SQL. Les méthodes de libération/consommation/nettoyage sont déclarées ci-dessus ; ne pas confondre cette préparation d’upload avec un export studio, absent du cycle de grille.


**Tests associés :**

- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../sitezinzine/tests/Service/Mp3ProcessorTest.php)

### sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php

[Ouvrir le fichier](../../sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php)

**Rôle :**

Contrat de population du Parc dans la transaction de publication.

**Fonctionnalités principales :**

- Méthodes déclarées : `populateFromPublishedDiffusions()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)

**Utilisé notamment par :**

[sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php) ; implémenté par PendingRebroadcastService, autowiring du seul implémenteur.

**Points importants :**

- populateFromPublishedDiffusions(diffusions, before) retourne les Pending créés ; l’appelant gère le flush.

**Tests associés :**

- [sitezinzine/tests/Service/PendingRebroadcastServiceTest.php](../../sitezinzine/tests/Service/PendingRebroadcastServiceTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)

### sitezinzine/src/Service/PendingRebroadcastService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/PendingRebroadcastService.php)

**Rôle :**

Crée des Pending sans flush et alimente le Parc par couple émission/groupe après publication.


**Fonctionnalités principales :**

- Méthodes déclarées : `regularRuleAllowsAdditionalRebroadcast()`, `createForGroup()`, `persistForGroup()`, `populateFromPublishedDiffusions()`, `restoreToPoolIfEligible()`, `canRestoreRegularGroup()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)


**Points importants :**

createForGroup() passe par l’éligibilité régulière pour rule_ ; populateFromPublishedDiffusions() exclut rule_ (seuil historique des groupes manuels inchangé). restoreToPoolIfEligible() préserve dismissed, tient compte des insertions/suppressions/exclusions UOW, exige option autorisée et aucune supplémentaire manuelle restante ; une proposition active au maximum par groupe régulier. Aucun flush.


**Tests associés :**

- [sitezinzine/tests/Service/PendingRebroadcastServiceTest.php](../../sitezinzine/tests/Service/PendingRebroadcastServiceTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/GridPublicationServiceTest.php](../../sitezinzine/tests/Service/GridPublicationServiceTest.php)

### sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php

[Ouvrir le fichier](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)

**Rôle :**

Synchronise ou invalide les données de travail des groupes réguliers après changement structurel.

**Fonctionnalités principales :**

- Méthodes déclarées : `synchronizeRule()`, `synchronizeRuleInCurrentUnitOfWork()`, `doSynchronizeRule()`, `invalidateRule()`, `invalidateRuleInCurrentUnitOfWork()`, `doInvalidateRule()`, `synchronizeGroup()`, `invalidateWholeGroup()`, `isHistoricalGroup()`, `groupDraftsByAssignmentGroupKey()`, `findFirstRegularDraft()`, `findSegmentsForOrigin()`, `containsFirstBroadcast()`, `indexExpectedSegmentsByRank()`, `indexRegularDraftsByRank()`, `indexRuleSlotsById()`, `findRuleSlotByBroadcastRank()`, `resolveChronologicallyValidRanks()`, `regularDraftNeedsUpdate()`, `updateRegularDraftFromSegment()`, `resolveSlotFromSegment()`, `segmentDate()`, `regularDraftDuration()`, `segmentDuration()`, `findLastValidRegularEnd()`, `resolveRadioWeekBounds()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)


**Points importants :**

synchronizeGroup() préserve le gel historique ; pour un groupe modifiable, retire les Pending actifs si option désactivée. Un régulier supprimé/invalide est retiré sans remplacement au Parc. Manuel incompatible : retrait puis restauration conditionnelle. Manuels conservés renumérotés après max des rangs réguliers valides, Diffusion liées synchronisées. Aucun flush interne ; variantes autonomes flushent.


**Tests associés :**

- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Service/ProgrammationGridBuilder.php

[Ouvrir le fichier](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)

**Rôle :** Construit les occurrences théoriques des règles, réparties sur les sept jours radio.

**Fonctionnalités principales :**

- Méthodes déclarées : `buildForWeek()`, `generateSlotOccurrencesForWeekWithLookAround()`, `computeStartsAtFromAnchor()`, `radioDayIndexFromDayOfWeek()`, `addSegment()`, `detectConflictsForDay()`, `segmentsOverlap()`, `resolveConflictType()`, `resolveConflictSeverity()`, `mergeConflictType()`, `mergeConflictSeverity()`, `appendConflictReference()`, `buildSegmentKey()`, `weeklyOccurrenceMatchesRule()`, `weekMatchesParity()`, `getRadioWeekStart()`, `dateMatchesRuleWindow()`, `findDayInDisplayedWeek()`, `applyTime()`, `monthMatchesInterval()`, `resolveMonthlyOccurrenceDate()`, `toImmutableStartOfDay()`, `toImmutableEndOfDay()`, `buildRuleOccurrencesForWeek()`, `buildRuleOccurrenceSegment()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)


**Points importants :**

- Les segments exposent category et categoryEditorId, utilisés par le programme public et le rendu imprimé.

- buildForWeek() : occurrences actives pour affichage, récurrences et fenêtre ±8 semaines. buildRuleOccurrencesForWeek() : règle fournie même inactive, slots actifs non supprimés, rediffusions hors semaine conservées ; utilisé par la synchronisation. Aucun draft persisté.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)
- [sitezinzine/tests/Service/GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)
- [sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php](../../sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php)
- [sitezinzine/tests/Service/GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)
- [sitezinzine/tests/Service/ProgrammationGridBuilderTest.php](../../sitezinzine/tests/Service/ProgrammationGridBuilderTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)

### sitezinzine/src/Service/ProgrammationRuleConflictChecker.php

[Ouvrir le fichier](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)

**Rôle :**

Diagnostique les incompatibilités structurelles des slots et la possibilité de réactivation.

**Fonctionnalités principales :**

- Méthodes déclarées : `findStructuralConflicts()`, `findRuleStructuralConflicts()`, `hasRuleStructuralConflicts()`, `canActivateRule()`, `isSamePersistedSlot()`, `rulesCanCoexist()`, `slotsCanOccurOnSameCycle()`, `weeklyCyclesCanCoincide()`, `monthlyCyclesCanCoincide()`, `sameMonthlyPhase()`, `positionsCanStructurallyCoincide()`, `structuralDayPosition()`, `timesOverlap()`, `minutesSinceMidnight()`, `findOriginSlot()`, `isRebroadcast()`, `deduplicateRuleConflicts()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)


**Points importants :**

- slotsCanOccurOnSameCycle() compare d’abord les deux slots mensuels, puis les origines mensuelles de deux rediffusions via findOriginSlot(), sinon leur parité hebdomadaire ; une seule rediffusion hors paire mensuelle garde true. Voir [matrice](domains/grid.md#diagnostic-structurel).

- Conflits internes même règle inactive et conflits avec les autres règles actives ; validité, parité, phase mensuelle, position relative des rediffusions et intervalles stricts. Diagnostic distinct des collisions datées et de publication.
- Appelants applicatifs : index/edit/activate de ProgrammationRuleController et index/create/edit de ProgrammationRuleSlotController. hasRuleStructuralConflicts() réduit findRuleStructuralConflicts() à un booléen ; voir [matrice des cas](domains/grid.md#diagnostic-structurel).


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)
- [sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php](../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php)

### sitezinzine/src/Service/ProgrammationRuleMutationInterface.php

[Ouvrir le fichier](../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php)

**Rôle :**

Contrat des mutations structurelles et de l’invalidation explicite des règles.

**Fonctionnalités principales :**

- Méthodes déclarées : `synchronizeAfterStructuralChange()`, `invalidateRule()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [sitezinzine/config/services.yaml](../../sitezinzine/config/services.yaml)


**Points importants :**

- Alias vers ProgrammationRuleMutationService dans config/services.yaml ; deux entrées avec now optionnel pour synchronisation et invalidation.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)

### sitezinzine/src/Service/ProgrammationRuleMutationService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)

**Rôle :**

Orchestre dévalidation des semaines et synchronisation des groupes dans une transaction. Les comparaisons de durée et la synchronisation des affectations régulières utilisent `RegularSlotOccupancy`.

**Fonctionnalités principales :**

- Méthodes déclarées : `synchronizeAfterStructuralChange()`, `invalidateRule()`, `findPublishedWeeksAffectedByExplicitInvalidation()`, `findPublishedWeeksAffectedByStructuralChange()`, `isHistoricalGroup()`, `groupDraftsByAssignmentGroupKey()`, `findFirstRegularDraft()`, `findSegmentsForOrigin()`, `containsFirstBroadcast()`, `indexExpectedSegmentsByRank()`, `indexRegularDraftsByRank()`, `resolveChronologicallyValidRanks()`, `regularDraftNeedsUpdate()`, `segmentDate()`, `segmentDuration()`, `findLastValidRegularEnd()`, `isDraftCurrentlyPublished()`, `addPublishedDiffusionWeeks()`, `addWeekIfPublished()`, `addWeek()`, `resolveRadioWeekBounds()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/config/services.yaml](../../sitezinzine/config/services.yaml)


**Points importants :**

- Analyse les anciennes affectations et la nouvelle structure ; prévalide toutes les semaines puis dévalide les semaines entières et synchronise dans wrapInTransaction. Bloque sur semaine legacy non dévalidable. Voir [orchestration](domains/grid.md#orchestration-transactionnelle).
- Analyse préalable interne : findPublishedWeeksAffectedByStructuralChange() / findPublishedWeeksAffectedByExplicitInvalidation(), puis GridUnpublicationService::previewWeek(). Aucun Planner distinct ni endpoint de preview structurelle identifié. [Entrées](domains/grid.md#entrées-de-mutation-et-prévisualisations).


**Tests associés :**

- [sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

### sitezinzine/src/Service/PublicDailyScheduleBuilder.php

[Ouvrir le fichier](../../sitezinzine/src/Service/PublicDailyScheduleBuilder.php)

**Rôle :** Transforme le programme hebdomadaire en cartes quotidiennes et playlists virtuelles.

**Fonctionnalités principales :**

- Méthodes déclarées : `build()`, `buildFromWeeklySchedule()`, `extractDayItems()`, `fillPlaylistGaps()`, `createNightPlaylistItem()`, `createPlaylistItemsForGap()`, `createPlaylistItem()`, `resolveActiveIndex()`, `toLocalImmutable()`.

**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :**

- build() calcule le mardi ; buildFromWeeklySchedule() limite à la journée Europe/Paris, remplit les trous 01:00–06:30 avec playlist_night puis playlist_day ; rien entre minuit et 01:00. Voir [programme](domains/public-site.md#flux-du-programme).

**Tests associés :**

- [sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php)

### sitezinzine/src/Service/PublicScheduleBuilder.php

[Ouvrir le fichier](../../sitezinzine/src/Service/PublicScheduleBuilder.php)

**Rôle :** Construit une semaine radio via `build()` et les huit dates publiques via `buildPeriod()`.

**Fonctionnalités principales :**

- Méthodes déclarées : `build()`, `buildPeriod()`, `addRebroadcasts()`, `fillArchive()`, `diffusionItem()`, `getDayIndex()`, `toImmutableDate()`, `resolveDiffusionDuration()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)
- [sitezinzine/src/Service/PublicDailyScheduleBuilder.php](../../sitezinzine/src/Service/PublicDailyScheduleBuilder.php)


**Points importants :**

- Période courante : deux semaines radio projetées, limitées aux dates demandées. Les brouillons liés identifient les publications régulières par origine, émission et horaire effectif. Une ancienne publication sans lien ne remplit qu’un créneau restant non ambigu. Les réservations sans émission restent génériques.
- Archives : `fillArchive()` utilise uniquement les diffusions publiées dans la période, sans reconstruire les réservations. `addRebroadcasts()` regroupe les candidats publiés par clé non vide et émission. Les horaires strictement postérieurs au passage, même hors période, sont dédoublonnés et triés par ordre croissant.

**Tests associés :**

- [sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php)
- [sitezinzine/tests/Service/PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php)

### sitezinzine/src/Service/RegularRebroadcastPlacementService.php

[Ouvrir le fichier](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)

**Rôle :**

Transforme une occurrence du Parc en rediffusion manuelle datée du groupe régulier.

**Fonctionnalités principales :**

- Méthodes déclarées : `place()`, `renumberManualRebroadcasts()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)


**Points importants :**

- place() réserve aussi les rangs liés à des Diffusion unpublished ; renumérotation des nouveaux manuels après rangs réservés. Voir domains/grid.md : numérotation synchronisée.


**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/src/Service/SafeFilenameNamer.php

[Ouvrir le fichier](../../sitezinzine/src/Service/SafeFilenameNamer.php)

**Rôle :** Produit le nom de fichier utilisé par les mappings Vich.

**Fonctionnalités principales :**

- Méthodes déclarées : `configure()`, `name()`, `slugify()`.

**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/config/packages/vich_uploader.yaml](../../sitezinzine/config/packages/vich_uploader.yaml)
- [sitezinzine/config/services.yaml](../../sitezinzine/config/services.yaml)


**Points importants :**

- Propriété configurable, slug ASCII, identifiant et extension ; lève une erreur pour une propriété absente/vide.

**Tests associés :**

- [sitezinzine/tests/Service/SafeFilenameNamerTest.php](../../sitezinzine/tests/Service/SafeFilenameNamerTest.php)

### sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php

[Ouvrir le fichier](../../sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php)

**Rôle :** Prépare les émissions à annoncer pour une semaine imprimable.

**Fonctionnalités principales :**

- Méthodes déclarées : `build()`, `hasRealDescription()`.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :**

- Lit seulement les diffusions published, regroupe par émission et écarte les descriptions vides ou automatiques.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)
- [sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php](../../sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php)

### sitezinzine/src/Service/GridGroupConsultation.php

[Ouvrir le fichier](../../sitezinzine/src/Service/GridGroupConsultation.php)

**Rôle :** consult() : fusion Draft/Diffusion par lien ID, priorité à la Diffusion publiée, sinon draft actif ; pas de filtre par émission ; JSON du groupe pour sidebar.js.

**Fonctionnalités principales :**

- `consult()`
- `item()`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)


### sitezinzine/src/Service/Mp3IncidentReporter.php

[Ouvrir le fichier](../../sitezinzine/src/Service/Mp3IncidentReporter.php)

**Rôle :** report() : incident identifié, message de reprise et diagnostic journalisé, sans exposer les détails bruts dans le formulaire.

**Fonctionnalités principales :**

- `report()`
- `exceptionContext()`
- `safeDiagnostic()`

**Dépend principalement de :**

- [sitezinzine/src/Enum/Mp3FailureStage.php](../../sitezinzine/src/Enum/Mp3FailureStage.php)
- [sitezinzine/src/Exception/Mp3OperationFailure.php](../../sitezinzine/src/Exception/Mp3OperationFailure.php)
- [sitezinzine/src/ValueObject/Mp3Incident.php](../../sitezinzine/src/ValueObject/Mp3Incident.php)


### sitezinzine/src/Service/Mp3Replacement.php

[Ouvrir le fichier](../../sitezinzine/src/Service/Mp3Replacement.php)

**Rôle :** replace()/reprocess() : candidat privé, verrou SQL de l’émission, flush/commit et compensation ; conserve les fichiers si commit incertain ; ancien fichier retiré seulement après commit durable et absence de référence.

**Fonctionnalités principales :**

- `replace()`
- `reprocess()`
- `execute()`
- `onFlush()`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Enum/Mp3FailureStage.php](../../sitezinzine/src/Enum/Mp3FailureStage.php)
- [sitezinzine/src/Exception/Mp3OperationFailure.php](../../sitezinzine/src/Exception/Mp3OperationFailure.php)


### sitezinzine/src/Service/RadioWeek.php

[Ouvrir le fichier](../../sitezinzine/src/Service/RadioWeek.php)

**Rôle :** start() normalise au mardi 00:00 ; lundi appartient à la semaine précédente ; ne charge aucune donnée.

**Fonctionnalités principales :**

- `start()`

**Dépend principalement de :**




### sitezinzine/src/Service/RegularPendingVisibility.php

[Ouvrir le fichier](../../sitezinzine/src/Service/RegularPendingVisibility.php)

**Rôle :** filter() : lecture seule selon semaine affichée ; règles/slots/arbitrages et groupe de l’émission du Pending. Dernière régulière effective, semaine suivante ; repli historique pour données incomplètes ou hors périmètre. Voir domaine grille.

**Fonctionnalités principales :**

- `filter()`

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)


## Forms

### sitezinzine/src/Form/AnnonceType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/AnnonceType.php)

**Rôle :** Définit le formulaire Symfony AnnonceType : titre, organisateur, type, autreType, ville, departement, adresse, dateDebut, dateFin, horaire, prix, presentation, contact, thumbnailFile, valid.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AnnonceAdminController.php](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php)
- [sitezinzine/src/Controller/AnnonceController.php](../../sitezinzine/src/Controller/AnnonceController.php)


**Points importants :**

- Choix Autre et champ libre non mappé ; champ valid conditionnel via show_valid.

**Tests associés :**

- [sitezinzine/tests/Controller/AnnonceControllerTest.php](../../sitezinzine/tests/Controller/AnnonceControllerTest.php)
- [sitezinzine/tests/Form/AnnonceTypeTest.php](../../sitezinzine/tests/Form/AnnonceTypeTest.php)

### sitezinzine/src/Form/CategorieTagImageType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/CategorieTagImageType.php)

**Rôle :** Définit le formulaire Symfony CategorieTagImageType : categorie, annee, imageFile.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieTagImageController.php](../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php)


**Points importants :**

- Catégorie, année et image pour la couverture des tags MP3.

**Tests associés :**

- [sitezinzine/tests/Form/CategorieTagImageTypeTest.php](../../sitezinzine/tests/Form/CategorieTagImageTypeTest.php)

### sitezinzine/src/Form/CategorieType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/CategorieType.php)

**Rôle :** Définit le formulaire Symfony CategorieType : titre, slug, editeur, duree, descriptif, users, inviteOldAnimateurs, thumbnailFile, active, Sauvegarder.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/EditeurRepository.php](../../sitezinzine/src/Repository/EditeurRepository.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)


**Points importants :**

- Normalise les données avant soumission, verrouille le slug selon les droits et active les groupes de validation Default/admin.

**Tests associés :**

- [sitezinzine/tests/Form/CategorieTypeTest.php](../../sitezinzine/tests/Form/CategorieTypeTest.php)

### sitezinzine/src/Form/ChangePasswordType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/ChangePasswordType.php)

**Rôle :**

Formulaire du mot de passe courant et du nouveau mot de passe répété.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.

**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)


**Points importants :**

- Champs non mappés currentPassword et newPassword répété ; NotBlank, longueur 6 à 4096, CSRF change_password. Vérification de l’ancien mot de passe dans ProfileController.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)
- [sitezinzine/tests/Form/ChangePasswordTypeTest.php](../../sitezinzine/tests/Form/ChangePasswordTypeTest.php)

### sitezinzine/src/Form/EditeurType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/EditeurType.php)

**Rôle :** Définit le formulaire Symfony EditeurType : name, mail, phone, Sauvegarder.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EditeurController.php](../../sitezinzine/src/Controller/Admin/EditeurController.php)


**Points importants :**

- Lie les champs à la donnée configurée et porte les contraintes/options de saisie ; la persistance reste dans le contrôleur appelant.

**Tests associés :**

- [sitezinzine/tests/Form/EditeurTypeTest.php](../../sitezinzine/tests/Form/EditeurTypeTest.php)

### sitezinzine/src/Form/EmissionSearchType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/EmissionSearchType.php)

**Rôle :** Définit le formulaire Symfony EmissionSearchType : titre, dateDebut, dateFin, categorie, theme, personne.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `buildPeopleChoices()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)


**Points importants :**

- Option booléenne public_only, false par défaut : si true, catégories avec émission non supprimée et URL non vide. Activée par EmissionShowController::search().

- Formulaire GET sans CSRF ; recherche par texte, dates, catégorie, thème et personne (compte ou ancien animateur).

**Tests associés :**

- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)
- [sitezinzine/tests/Form/EmissionSearchTypeTest.php](../../sitezinzine/tests/Form/EmissionSearchTypeTest.php)

### sitezinzine/src/Form/EmissionType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/EmissionType.php)

**Rôle :** Définit le formulaire Symfony EmissionType : categorie, theme, editeur, invites, inviteOldAnimateurs, titre, keyword, ref, duree, isLive, url, descriptif, thumbnailFile, thumbnailFileMp3, deleteMp3, markAsCompleted, Sauvegarder, users.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `addUsersField()`, `autoKeyword()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)
- [sitezinzine/src/Service/EmissionUserChoicesProvider.php](../../sitezinzine/src/Service/EmissionUserChoicesProvider.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)


**Points importants :**

- Événements POST_SET_DATA/PRE_SUBMIT/SUBMIT : choix de personnes dépendant de la catégorie, maintien des associations historiques, génération de mots-clés, fichiers MP3 optionnels et complétion.

**Tests associés :**

- [sitezinzine/tests/Form/EmissionTypeTest.php](../../sitezinzine/tests/Form/EmissionTypeTest.php)

### sitezinzine/src/Form/EvenementType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/EvenementType.php)

**Rôle :** Définit le formulaire Symfony EvenementType : titre, organisateur, ville, departement, adresse, dateDebut, dateFin, horaire, prix, presentation, contact, type, autreType, thumbnailFile, valid, Sauvegarder.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EvenementController.php](../../sitezinzine/src/Controller/Admin/EvenementController.php)


**Points importants :**

- Normalise les types prédéfinis/personnalisés via événement de formulaire ; validation visible selon show_valid.

**Tests associés :**

- [sitezinzine/tests/Form/EvenementTypeTest.php](../../sitezinzine/tests/Form/EvenementTypeTest.php)

### sitezinzine/src/Form/ForgotPasswordRequestType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/ForgotPasswordRequestType.php)

**Rôle :** Définit le formulaire Symfony ForgotPasswordRequestType : email.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)


**Points importants :**

- Lie les champs à la donnée configurée et porte les contraintes/options de saisie ; la persistance reste dans le contrôleur appelant.

**Tests associés :**

- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)
- [sitezinzine/tests/Form/ForgotPasswordRequestTypeTest.php](../../sitezinzine/tests/Form/ForgotPasswordRequestTypeTest.php)

### sitezinzine/src/Form/InviteOldAnimateurType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/InviteOldAnimateurType.php)

**Rôle :** Définit le formulaire Symfony InviteOldAnimateurType : firstName, lastName, phoneNumber, mail, ancienanimateur, Sauvegarder.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)


**Points importants :**

- Lie les champs à la donnée configurée et porte les contraintes/options de saisie ; la persistance reste dans le contrôleur appelant.

**Tests associés :**

- [sitezinzine/tests/Form/InviteOldAnimateurTypeTest.php](../../sitezinzine/tests/Form/InviteOldAnimateurTypeTest.php)

### sitezinzine/src/Form/PageType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/PageType.php)

**Rôle :** Définit le formulaire Symfony PageType : slug, title, content, mainImageFile, deleteMainImage.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PageController.php](../../sitezinzine/src/Controller/Admin/PageController.php)


**Points importants :**

- Slug désactivé après création ; option de suppression d’image non mappée.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PageControllerTest.php](../../sitezinzine/tests/Controller/Admin/PageControllerTest.php)
- [sitezinzine/tests/Form/PageTypeTest.php](../../sitezinzine/tests/Form/PageTypeTest.php)

### sitezinzine/src/Form/ProfileType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/ProfileType.php)

**Rôle :** Définit le formulaire Symfony ProfileType : pseudo, newEmail.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)


**Points importants :**

- Pseudo et newEmail non mappé ; la confirmation est orchestrée par ProfileController.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)
- [sitezinzine/tests/Form/ProfileTypeTest.php](../../sitezinzine/tests/Form/ProfileTypeTest.php)

### sitezinzine/src/Form/ProgrammationRuleSlotType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/ProgrammationRuleSlotType.php)

**Rôle :** Définit le formulaire Symfony ProgrammationRuleSlotType : recurrenceType, monthlyOccurrence, monthInterval, dayOfWeek, startTime, durationMinutes, broadcastRank, weekOffset, weekParity, isActive, Sauvegarder.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)


**Points importants :**

- Récurrence, rang et décalage de semaine ; le contrôleur ajoute des vérifications de cohérence.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)
- [sitezinzine/tests/Form/ProgrammationRuleSlotTypeTest.php](../../sitezinzine/tests/Form/ProgrammationRuleSlotTypeTest.php)

### sitezinzine/src/Form/ProgrammationRuleType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/ProgrammationRuleType.php)

**Rôle :**

Formulaire category, validFrom, validUntil et save ; catégorie désactivée à l’édition, sans champ isActive.


**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)


**Points importants :**

- buildForm() : catégorie (désactivée en édition), validFrom, validUntil, checkbox hasAdditionalRebroadcast ; rendu templates/admin/programmationRule/_form.html.twig. isActive ne fait pas partie du formulaire.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)
- [sitezinzine/tests/Form/ProgrammationRuleTypeTest.php](../../sitezinzine/tests/Form/ProgrammationRuleTypeTest.php)

### sitezinzine/src/Form/RegistrationFormType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/RegistrationFormType.php)

**Rôle :** Définit le formulaire Symfony RegistrationFormType : username, email, plainPassword, agreeTerms, submit.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)


**Points importants :**

- Inscription avec mot de passe non mappé ; le hash et les états du compte sont fixés dans le contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/RegistrationControllerActionTest.php](../../sitezinzine/tests/Controller/RegistrationControllerActionTest.php)
- [sitezinzine/tests/Form/RegistrationFormTypeTest.php](../../sitezinzine/tests/Form/RegistrationFormTypeTest.php)

### sitezinzine/src/Form/ResetPasswordType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/ResetPasswordType.php)

**Rôle :** Définit le formulaire Symfony ResetPasswordType : password, passwordConfirm.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)


**Points importants :**

- Lie les champs à la donnée configurée et porte les contraintes/options de saisie ; la persistance reste dans le contrôleur appelant.

**Tests associés :**

- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)
- [sitezinzine/tests/Form/ResetPasswordTypeTest.php](../../sitezinzine/tests/Form/ResetPasswordTypeTest.php)

### sitezinzine/src/Form/SiteImageType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/SiteImageType.php)

**Rôle :** Formulaire des images configurables.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/SiteImageController.php](../../sitezinzine/src/Controller/Admin/SiteImageController.php)


**Points importants :**

- key, label, description et thumbnailFile ; clé désactivée en édition, image facultative.

**Tests associés :**

- [sitezinzine/tests/Form/SiteImageTypeTest.php](../../sitezinzine/tests/Form/SiteImageTypeTest.php)

### sitezinzine/src/Form/ThemeType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/ThemeType.php)

**Rôle :** Définit le formulaire Symfony ThemeType : name, thumbnailFile, Sauvegarder.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)


**Points importants :**

- Lie les champs à la donnée configurée et porte les contraintes/options de saisie ; la persistance reste dans le contrôleur appelant.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ThemeControllerTest.php](../../sitezinzine/tests/Controller/Admin/ThemeControllerTest.php)
- [sitezinzine/tests/Form/ThemeTypeTest.php](../../sitezinzine/tests/Form/ThemeTypeTest.php)

### sitezinzine/src/Form/UserRolesType.php

[Ouvrir le fichier](../../sitezinzine/src/Form/UserRolesType.php)

**Rôle :** Définit le formulaire Symfony UserRolesType : roles.

**Fonctionnalités principales :**

- Points d’entrée : `buildForm()`, `configureOptions()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)


**Points importants :**

- Options de rôles selon can_manage_super_admin ; choix côté formulaire complétés par les garde-fous du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)
- [sitezinzine/tests/Form/UserRolesTypeTest.php](../../sitezinzine/tests/Form/UserRolesTypeTest.php)

## Security

### sitezinzine/src/Security/AccessDeniedHandler.php

[Ouvrir le fichier](../../sitezinzine/src/Security/AccessDeniedHandler.php)

**Rôle :** Redirige les accès interdits vers la page dédiée.

**Fonctionnalités principales :**

- Points d’entrée : `handle()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/config/packages/security.yaml](../../sitezinzine/config/packages/security.yaml)


**Points importants :**

- Mémorise le rôle requis en session et retourne une redirection, pas directement une réponse 403.

**Tests associés :**

- [sitezinzine/tests/Security/AccessDeniedHandlerTest.php](../../sitezinzine/tests/Security/AccessDeniedHandlerTest.php)

### sitezinzine/src/Security/EmailVerifier.php

[Ouvrir le fichier](../../sitezinzine/src/Security/EmailVerifier.php)

**Rôle :** Génère/valide les liens signés de confirmation email et envoie le message.

**Fonctionnalités principales :**

- Points d’entrée : `sendEmailConfirmation()`, `handleEmailConfirmation()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)
- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)


**Points importants :**

- Signature de l’email actuel ou explicitement fourni ; validation puis isVerified=true et flush. Expéditeur Radio Zinzine <noreply@radiozinzine.com>, durée 24 h configurée dans verify_email.yaml ; aucune approbation administrative.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)
- [sitezinzine/tests/Controller/RegistrationControllerActionTest.php](../../sitezinzine/tests/Controller/RegistrationControllerActionTest.php)
- [sitezinzine/tests/Controller/RegistrationControllerTest.php](../../sitezinzine/tests/Controller/RegistrationControllerTest.php)
- [sitezinzine/tests/Security/EmailVerifierTest.php](../../sitezinzine/tests/Security/EmailVerifierTest.php)

### sitezinzine/src/Security/UserChecker.php

[Ouvrir le fichier](../../sitezinzine/src/Security/UserChecker.php)

**Rôle :**

Refuse successivement les comptes désactivés, non vérifiés et non approuvés.


**Fonctionnalités principales :**

- Points d’entrée : `checkPreAuth()`, `checkPostAuth()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

- [sitezinzine/config/packages/security.yaml](../../sitezinzine/config/packages/security.yaml)


**Points importants :**

- Branché dans main : deletedAt vérifié avant verified puis approved ; checkPostAuth vide. Test dédié UserCheckerTest présent.


**Tests associés :**

- [sitezinzine/tests/Security/UserCheckerTest.php](../../sitezinzine/tests/Security/UserCheckerTest.php)

## Commands

### sitezinzine/src/Command/DeleteOldAnnoncesCommand.php

[Ouvrir le fichier](../../sitezinzine/src/Command/DeleteOldAnnoncesCommand.php)

**Rôle :** Commande app:cleanup-annonces de suppression des anciennes annonces.

**Fonctionnalités principales :**

- Commande app:cleanup-annonces de suppression des anciennes annonces.

**Dépend principalement de :**

- [sitezinzine/src/Repository/AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php)

**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :**

- Supprime physiquement les lignes retenues par le repository avec une limite d’un an ; existence de la commande ne prouve pas sa planification serveur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

## Twig PHP

### sitezinzine/src/Twig/AppExtension.php

[Ouvrir le fichier](../../sitezinzine/src/Twig/AppExtension.php)

**Rôle :** Expose le filtre highlight pour surligner un terme de recherche.

**Fonctionnalités principales :**

- Points d’entrée : `getFilters()`, `highlightText()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/config/services.yaml](../../sitezinzine/config/services.yaml)


**Points importants :**

- Échappe le motif regex ; résultat déclaré HTML sûr mais texte source non échappé par cette méthode.

**Tests associés :**

- [sitezinzine/tests/Twig/AppExtensionTest.php](../../sitezinzine/tests/Twig/AppExtensionTest.php)

### sitezinzine/src/Twig/Components/RelatedEmissions.php

[Ouvrir le fichier](../../sitezinzine/src/Twig/Components/RelatedEmissions.php)

**Rôle :** LiveComponent de pagination et sélection d’un thème dans un groupe.

**Fonctionnalités principales :**

- Points d’entrée : `mount()`, `getThemesInGroup()`, `getRelatedEmissions()`, `goToPage()`, `toggleTheme()`.


**Dépend principalement de :**

- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)

**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :**

- Sélection unique à mount(), bascule d’un thème et retour à la page 1 ; selected vide signifie tout le groupe.

**Tests associés :**

- [sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php](../../sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php)

## Autres composants PHP

### sitezinzine/src/Doctrine/RegexpFunction.php

[Ouvrir le fichier](../../sitezinzine/src/Doctrine/RegexpFunction.php)

**Rôle :** Traduit l’expression DQL REGEXP vers MySQL.

**Fonctionnalités principales :**

- Points d’entrée : `parse()`, `getSql()`.


**Dépend principalement de :**



**Utilisé notamment par :**

- [sitezinzine/config/packages/doctrine.yaml](../../sitezinzine/config/packages/doctrine.yaml)


**Points importants :**

- Enregistrement dans doctrine.yaml ; utilisé pour les recherches par mots et initiales.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/src/DTO/CategoriesWithCountDTO.php

[Ouvrir le fichier](../../sitezinzine/src/DTO/CategoriesWithCountDTO.php)

**Rôle :** Structure de transport id/titre/image/descriptif/compteur pour une catégorie.

**Fonctionnalités principales :**

- Structure de transport id/titre/image/descriptif/compteur pour une catégorie.

**Dépend principalement de :**



**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :**

- Responsabilité définie par ses propriétés readonly ; usage actif à vérifier dans les références listées, sans lui attribuer une logique de requête.

**Tests associés :**

- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php)

### sitezinzine/src/Kernel.php

[Ouvrir le fichier](../../sitezinzine/src/Kernel.php)

**Rôle :** Noyau Symfony utilisant MicroKernelTrait.

**Fonctionnalités principales :**

- Noyau Symfony utilisant MicroKernelTrait.

**Dépend principalement de :**



**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :**

- Charge la configuration et les routes de l’application ; pas de logique métier dans cette classe.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/src/Normalizer/PaginationNormalizer.php

[Ouvrir le fichier](../../sitezinzine/src/Normalizer/PaginationNormalizer.php)

**Rôle :** Convertit une pagination Knp en réponse JSON items/total/page/lastPage.

**Fonctionnalités principales :**

- Points d’entrée : `normalize()`, `supportsNormalization()`, `getSupportedTypes()`.


**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)

**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :**

- Normalise des Emission avec le normaliseur objet ; ne convient pas automatiquement à toute autre pagination malgré son interface générique.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/src/Enum/Mp3FailureStage.php

[Ouvrir le fichier](../../sitezinzine/src/Enum/Mp3FailureStage.php)

**Rôle :** Enum des étapes d’échec MP3, utilisée par le workflow et son rapporteur.

**Fonctionnalités principales :**

- `publicDescription()`

**Dépend principalement de :**




### sitezinzine/src/Exception/Mp3OperationFailure.php

[Ouvrir le fichier](../../sitezinzine/src/Exception/Mp3OperationFailure.php)

**Rôle :** Exception métier MP3 : étape, cause et possibilité de reprise ; pas un service de programmation.

**Fonctionnalités principales :**

- `at()`

**Dépend principalement de :**

- [sitezinzine/src/Enum/Mp3FailureStage.php](../../sitezinzine/src/Enum/Mp3FailureStage.php)


### sitezinzine/src/ValueObject/Mp3Incident.php

[Ouvrir le fichier](../../sitezinzine/src/ValueObject/Mp3Incident.php)

**Rôle :** Résultat readonly du diagnostic d’incident et des décisions de présentation/reprise.

**Fonctionnalités principales :**

Objet de données / support sans méthode autonome.

**Dépend principalement de :**




### sitezinzine/src/ValueObject/PreparedMp3.php

[Ouvrir le fichier](../../sitezinzine/src/ValueObject/PreparedMp3.php)

**Rôle :** Reçu readonly du candidat privé (directory, path, code, year, basename).

**Fonctionnalités principales :**

Objet de données / support sans méthode autonome.

**Dépend principalement de :**




## Event subscribers et listeners

Aucun subscriber/listener applicatif autonome identifié dans `sitezinzine/src`. Les listeners de formulaire sont intégrés à EmissionType, CategorieType, PageType et EvenementType ; ils figurent dans leurs fiches. Ne pas les confondre avec les listeners des dépendances externes.

### sitezinzine/src/EventListener/Mp3UploadGuard.php

[Ouvrir le fichier](../../sitezinzine/src/EventListener/Mp3UploadGuard.php)

**Rôle :** Listener PRE_UPLOAD Vich, __invoke() refuse le mapping emissionsMp3 brut contournant la préparation sécurisée.

**Fonctionnalités principales :**

- `__invoke()`

**Dépend principalement de :**




## Ressources et provenance

- [package.json](../../sitezinzine/package.json) et [composer.json](../../sitezinzine/composer.json) déclarent GPL-3.0-or-later pour le projet. Voir [LICENSE](../../sitezinzine/LICENSE) et [THIRD-PARTY-NOTICES.md](../../sitezinzine/THIRD-PARTY-NOTICES.md) pour les licences et mentions.
- [tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js) importe TinyMCE 8.12.0, les plugins et le thème Silver. `license_key` vaut `gpl`. [webpack.config.js](../../sitezinzine/webpack.config.js) copie skins, icônes, thèmes, plugins, modèles et [fr-FR.js](../../sitezinzine/assets/tinymce/langs/fr-FR.js). L’éditeur utilise `fr-FR` et `/build/langs/fr-FR.js`.
- [source-allowlist.json](../../sitezinzine/source-allowlist.json) et [source-provenance.json](../../sitezinzine/source-provenance.json) documentent les entrées autorisées et les preuves par version. Le dictionnaire local est vérifié. Pour TinyMCE 8.12.0, la correspondance des fichiers npm ne démontre pas la reconstruction du paquet à partir du tag amont.
- [selection.py](../../tools/source_archive/selection.py) et [eligibility.py](../../tools/source_archive/eligibility.py) traitent la sélection et l’éligibilité des sources. Le job manuel `prepare-sources` de [docker-publish.yml](../../.github/workflows/docker-publish.yml) utilise [prepare.py](../../release-sources/prepare.py) pour préparer un candidat. Il ne conditionne pas le job de publication sur push de tag.
- L’envoi public d’image et l’envoi administratif sont distincts. Le premier accepte un visiteur anonyme, le second requiert une authentification. Ne pas généraliser à la route publique la limite de taille du contrôleur administratif.

## Stimulus et JavaScript

Aucune suite de tests JavaScript dédiée identifiée. Les tests PHPUnit de templates/HTTP ne simulent pas automatiquement l’exécution de Stimulus dans un navigateur.

### sitezinzine/assets/app.js

**Rôle :** Entrée Encore : styles, bootstrap Stimulus et réinitialisation TinyMCE après turbo:load.

**Fonctionnalités principales :** .

**Dépend principalement de :**

- [sitezinzine/assets/bootstrap.js](../../sitezinzine/assets/bootstrap.js)


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/bootstrap.js

**Rôle :** Démarre Stimulus, enregistre LiveController et charge les controllers locaux via require.context.

**Fonctionnalités principales :** .

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/assets/app.js](../../sitezinzine/assets/app.js)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/annonce_form_controller.js

**Rôle :** Affiche le type personnalisé et applique les limites de longueur des champs.

**Fonctionnalités principales :** `connect`, `disconnect`, `_enforceMaxLength`, `_getMax`, `_ensureLimitMessage`, `_updateLimitMessage`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/annonce/edit.html.twig](../../sitezinzine/templates/admin/annonce/edit.html.twig)
- [sitezinzine/templates/home/annoncesCreate.html.twig](../../sitezinzine/templates/home/annoncesCreate.html.twig)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/carousel_controller.js

**Rôle :** Initialise/détruit le carrousel Glide.

**Fonctionnalités principales :** `connect`, `disconnect`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/partials/ondes.html.twig](../../sitezinzine/templates/partials/ondes.html.twig)


**Points importants :**

- Glide : index de la slide live prioritaire, sinon data-carousel-start-index ; focusAt 1 sur grand écran, breakpoints 1400/1024/768/480, autoplay et rewind désactivés. effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/carousel_controller.test.js](../../sitezinzine/tests/js/controllers/carousel_controller.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/descriptif_controller.js

**Rôle :** Déplie/replie le descriptif en fonction de sa troncature.

**Fonctionnalités principales :** `connect`, `checkTruncation`, `toggle`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/partials/_emission_card.html.twig](../../sitezinzine/templates/partials/_emission_card.html.twig)
- [sitezinzine/templates/partials/list.html.twig](../../sitezinzine/templates/partials/list.html.twig)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/description_toggle_controller.js

**Rôle :** Déplie/replie une description selon la hauteur affichée.

**Fonctionnalités principales :** `connect`, `checkTruncation`, `toggle`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/emission_form_controller.js

**Rôle :** Actualise éditeur/durée et liste des utilisateurs lorsque la catégorie change ; requêtes annulables.

**Fonctionnalités principales :** `connect`, `disconnect`, `categoryChanged`, `syncCategoryDefaults`, `refreshUsers`, `buildUsersUrl`, `populateUsers`, `createUserOption`, `abortPendingRequest`, `dispatchNativeChange`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/emission_form_controller.test.js](../../sitezinzine/tests/js/controllers/emission_form_controller.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/flatpickr_controller.js

**Rôle :** Initialise les champs de date/heure en français et détruit leurs instances.

**Fonctionnalités principales :** `connect`, `disconnect`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/flatpickr_controller.test.js](../../sitezinzine/tests/js/controllers/flatpickr_controller.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/api.js

**Rôle :** Transport fetch GET JSON, POST formulaire et POST JSON ; traitement des réponses pour les modules de grille.

**Fonctionnalités principales :** `getJson`, `postForm`, `postJson`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid/arbitration.js](../../sitezinzine/assets/controllers/grid/arbitration.js)
- [sitezinzine/assets/controllers/grid/drafts.js](../../sitezinzine/assets/controllers/grid/drafts.js)
- [sitezinzine/assets/controllers/grid/emissions.js](../../sitezinzine/assets/controllers/grid/emissions.js)
- [sitezinzine/assets/controllers/grid/rebroadcastModal.js](../../sitezinzine/assets/controllers/grid/rebroadcastModal.js)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/api.test.js](../../sitezinzine/tests/js/controllers/grid/api.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/arbitration.js

**Rôle :** Actions de déplacement/annulation/restauration des occurrences via les routes de GrilleController.

**Fonctionnalités principales :** `cancelOccurrence`, `restoreOccurrence`, `submitWeekReschedule`, `submitCustomReschedule`, `clearReschedule`, `callConflictReschedule`, `callConflictCancel`.

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/api.js](../../sitezinzine/assets/controllers/grid/api.js)
- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/arbitration.test.js](../../sitezinzine/tests/js/controllers/grid/arbitration.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/conflicts.js

**Rôle :** Construit les résumés et commandes UI des conflits déjà calculés côté serveur.

**Fonctionnalités principales :** `getConflictSeverityLabel`, `getConflictTypeLabel`, `parseConflictWith`, `buildConflictSummary`, `buildConflictActionButton`, `buildConflictHeader`, `buildConflictArbitrationUI`, `matchesConflictPostit`, `buildConflictGroup`, `buildOccurrenceTypeLabel`.

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :** `matchesConflictPostit()` rapproche une référence de conflit et une carte. Les actions du panneau permettent d’accéder aux passages superposés. Les contrôles métier restent côté serveur.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/conflicts.test.js](../../sitezinzine/tests/js/controllers/grid/conflicts.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/drafts.js

**Rôle :** Drag-and-drop manuel, suppression, déplacement et saisie de rediffusions via GridDraftController.

**Fonctionnalités principales :** `dropOnTrash`, `moveManualDraftFromDrop`, `createSpecialDraftFromDrop`, `canDropInTrash`, `openRebroadcastModal`.

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/api.js](../../sitezinzine/assets/controllers/grid/api.js)


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/drafts.test.js](../../sitezinzine/tests/js/controllers/grid/drafts.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/dragDrop.js

**Rôle :** Interactions de glisser-déposer, calcul de position et date depuis la grille.

**Fonctionnalités principales :**

- Méthodes/fonctions : `makeDraggable`, `dropOnDay`, `placePostIt`, `getStartsAtFromDrop`, `dropBackToPool`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :**

- dropOnDay() distingue la source pending-rebroadcast et appelle placePendingRebroadcastFromDrop(), puis reload de page après succès serveur. effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/dragDrop.test.js](../../sitezinzine/tests/js/controllers/grid/dragDrop.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/emissions.js

**Rôle :** Charge les candidats, affecte une émission, crée un direct et retire une affectation.

**Fonctionnalités principales :** `loadSpecialCandidates`, `loadAllSpecialCandidates`, `loadCandidatesForSelectedPostit`, `selectEmission`, `createLiveEmission`, `renderEmissions`, `renderSpecialEmissions`, `removeAssignment`, `clearRegularSearch`, `clearSpecialSearch`.

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/api.js](../../sitezinzine/assets/controllers/grid/api.js)
- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :**

- buildEmissionHistoryTooltip() réutilisé par les deux rendus de cartes, historique publié global avec marqueurs de groupes, legacy sans clé, total/items/remaining et échappement. Ponctuelles : drag pool ; régulières : click selectEmission. Ne pas fusionner cet historique avec le tooltip du parc.


**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/emissions.test.js](../../sitezinzine/tests/js/controllers/grid/emissions.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/pendingRebroadcasts.js

[Ouvrir le fichier](../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js)

**Rôle :** Charge et manipule le Parc dans la sidebar de grille.

**Fonctionnalités principales :**

- Points d’entrée : `togglePendingRebroadcastPool()`, `updatePendingRebroadcastToggle()`, `loadPendingRebroadcasts()`, `reloadPendingRebroadcasts()`, `searchPendingRebroadcasts()`, `renderPendingRebroadcasts()`, `placePendingRebroadcastFromDrop()`, `updatePendingRebroadcastCount()`, `duplicatePendingRebroadcast()`, `deletePendingRebroadcast()`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :**

- Titre UI Émissions à diffuser dans Twig. buildPendingRebroadcastCard() : badges Nouvelle émission / Rediffusion à programmer. Non régulière calculée → source pool/manual_special → /admin/grid-drafts/manual ; Pending → source pending-rebroadcast → /{id}/place. Recherche locale, échappement, readonly, erreurs et reload de succès ; boutons duplicate/delete désactivés pour nouvelles émissions. Les requêtes de duplication et de suppression transmettent la semaine affichée dans `weekStart`.


**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/pendingRebroadcasts.test.js](../../sitezinzine/tests/js/controllers/grid/pendingRebroadcasts.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/postitRenderer.js

**Rôle :** Rendu des étiquettes de créneau, badges, variantes et infobulles.

**Fonctionnalités principales :** `applyPostitVariant`, `applyConflictState`, `getPostitLabels`, `getBadgeText`, `updatePostitTooltip`, `renderPostitContent`.

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/postitRenderer.test.js](../../sitezinzine/tests/js/controllers/grid/postitRenderer.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/rebroadcastModal.js

**Rôle :** Demande la stratégie à appliquer aux rediffusions lors d’un arbitrage/restauration.

**Fonctionnalités principales :** `askRebroadcastStrategy`, `askRestoreRebroadcastStrategy`.

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/api.js](../../sitezinzine/assets/controllers/grid/api.js)
- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/rebroadcastModal.test.js](../../sitezinzine/tests/js/controllers/grid/rebroadcastModal.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/sidebar.js

**Rôle :** Sélection de créneau, résumé et chargement du groupe de drafts pour la sidebar.

**Fonctionnalités principales :**

- Méthodes/fonctions : `getStatusLabel`, `buildSlotSummary`, `buildSpecialSlotSummary`, `selectSlot`, `loadLinkedDiffusions`, `formatSidebarDate`.


**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :**

- loadLinkedDiffusions() transmet assignmentGroupKey depuis le GET groupe ; sélection protégée contre une réponse tardive ; selectSlot() charge le Parc et actualise l’action d’envoi. effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/sidebar.test.js](../../sitezinzine/tests/js/controllers/grid/sidebar.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid/utils.js

**Rôle :** Utilitaires de données de créneau et échappement HTML ; mise à jour des éléments affectés.

**Fonctionnalités principales :** `escapeHtml`, `getSlotData`, `validateSlotData`, `updateAssignedPostit`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/assets/controllers/grid/arbitration.js](../../sitezinzine/assets/controllers/grid/arbitration.js)
- [sitezinzine/assets/controllers/grid/conflicts.js](../../sitezinzine/assets/controllers/grid/conflicts.js)
- [sitezinzine/assets/controllers/grid/emissions.js](../../sitezinzine/assets/controllers/grid/emissions.js)
- [sitezinzine/assets/controllers/grid/postitRenderer.js](../../sitezinzine/assets/controllers/grid/postitRenderer.js)
- [sitezinzine/assets/controllers/grid/rebroadcastModal.js](../../sitezinzine/assets/controllers/grid/rebroadcastModal.js)
- [sitezinzine/assets/controllers/grid/sidebar.js](../../sitezinzine/assets/controllers/grid/sidebar.js)
- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/grid/utils.test.js](../../sitezinzine/tests/js/controllers/grid/utils.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/grid_controller.js

**Rôle :** Contrôleur Stimulus principal : état du mode, sélection, recherche, sidebar et délégation aux modules grid. readonly provient du Twig ; certaines méthodes sont redéclarées, la dernière définition JavaScript prévaut.

**Fonctionnalités principales :**

- Méthodes/fonctions : `isReadonly`, `connect`, `saveScrollTarget`, `restoreScrollTarget`, `disconnect`, `syncSidebarHeight`, `regularSearch`, `specialSearch`, `toggleRegularExtended`, `getSlotHeight`, `getWeekStart`, `getCurrentEmissionsListTarget`, `setEmissionsListHtml`, `showRegularMode`, `showSpecialMode`, `specialCategoryChanged`, `durationToCells`, `durationToPx`, `makeDraggable`, `dropOnDay`, `canDropInTrash`, `dropOnTrash`, `escapeHtml`, `getStatusLabel`, `applyPostitVariant`, `applyConflictState`, `getConflictSeverityLabel`, `getConflictTypeLabel`, `parseConflictWith`, `buildConflictSummary`, `buildProjectionSummary`, `buildSlotSummary`, `buildSpecialSlotSummary`, `buildCreateLiveButton`, `buildArbitrationActions`, `buildConflictGroup`, `buildOccurrenceTypeLabel`, `buildConflictActionButton`, `buildConflictHeader`, `buildConflictArbitrationUI`, `getPostitLabels`, `getBadgeText`, `renderPostitContent`, `placePostIt`, `getStartsAtFromDrop`, `createSpecialDraftFromDrop`, `moveManualDraftFromDrop`, `dropBackToPool`, `selectSlot`, `renderEmissions`, `renderSpecialEmissions`, `loadSpecialCandidates`, `loadAllSpecialCandidates`, `createSpecialLive`, `createLiveEmission`, `removeAssignment`, `loadCandidatesForSelectedPostit`, `toggleCustomRescheduleForm`, `reschedulePreviousWeek`, `rescheduleNextWeek`, `submitWeekReschedule`, `submitCustomReschedule`, `cancelOccurrence`, `restoreOccurrence`, `clearReschedule`, `getConflictItem`, `arbitratePreviousWeek`, `arbitrateNextWeek`, `arbitrateCancel`, `callConflictReschedule`, `callConflictCancel`, `togglePendingRebroadcastPool`, `loadPendingRebroadcasts`, `reloadPendingRebroadcasts`, `searchPendingRebroadcasts`, `renderPendingRebroadcasts`, `updatePendingRebroadcastCount`, `updatePendingRebroadcastToggle`, `saveCurrentMode`, `getSavedMode`, `toggleRegularOtherCategory`, `regularCategoryChanged`, `askRebroadcastStrategy`, `askRestoreRebroadcastStrategy`, `selectEmission`, `openRebroadcastModal`, `duplicatePendingRebroadcast`, `deletePendingRebroadcast`, `placePendingRebroadcastFromDrop`, `loadLinkedDiffusions`, `clearRegularSearch`, `clearSpecialSearch`.


**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/arbitration.js](../../sitezinzine/assets/controllers/grid/arbitration.js)
- [sitezinzine/assets/controllers/grid/conflicts.js](../../sitezinzine/assets/controllers/grid/conflicts.js)
- [sitezinzine/assets/controllers/grid/drafts.js](../../sitezinzine/assets/controllers/grid/drafts.js)
- [sitezinzine/assets/controllers/grid/dragDrop.js](../../sitezinzine/assets/controllers/grid/dragDrop.js)
- [sitezinzine/assets/controllers/grid/emissions.js](../../sitezinzine/assets/controllers/grid/emissions.js)
- [sitezinzine/assets/controllers/grid/pendingRebroadcasts.js](../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js)
- [sitezinzine/assets/controllers/grid/postitRenderer.js](../../sitezinzine/assets/controllers/grid/postitRenderer.js)
- [sitezinzine/assets/controllers/grid/rebroadcastModal.js](../../sitezinzine/assets/controllers/grid/rebroadcastModal.js)
- [sitezinzine/assets/controllers/grid/sidebar.js](../../sitezinzine/assets/controllers/grid/sidebar.js)
- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)


**Utilisé notamment par :**

- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)


**Points importants :**

- Restaure gridSpecialCategoryId si option disponible, puis showSpecialMode() recharge les candidats ; mode et scroll stockés séparément. Listes dynamiques reconstruites par emissions.js, drag attaché aux nouvelles cartes.


**Tests associés :**

- [sitezinzine/tests/js/controllers/grid_controller.test.js](../../sitezinzine/tests/js/controllers/grid_controller.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/hello_controller.js

**Rôle :** Contrôleur de démonstration Stimulus ; aucune fonctionnalité métier établie.

**Fonctionnalités principales :** `connect`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/image_modal_controller.js

**Rôle :** Ouvre/ferme une image en modale et gère le verrouillage du défilement.

**Fonctionnalités principales :** `connect`, `disconnect`, `open`, `close`, `backdropClick`, `onKeydown`, `_lockScroll`, `_unlockScroll`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/home/annonceShow.html.twig](../../sitezinzine/templates/home/annonceShow.html.twig)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/programmation_rule_slot_controller.js

**Rôle :** Affiche/masque les champs de récurrence hebdomadaire ou mensuelle.

**Fonctionnalités principales :** `connect`, `toggleRecurrenceFields`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/programmation_rule_slot_controller.test.js](../../sitezinzine/tests/js/controllers/programmation_rule_slot_controller.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/reset_form_controller.js

**Rôle :** Réinitialise la recherche en naviguant vers l’URL configurée.

**Fonctionnalités principales :** `reset`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/recherche.html.twig](../../sitezinzine/templates/admin/recherche.html.twig)
- [sitezinzine/templates/home/recherche.html.twig](../../sitezinzine/templates/home/recherche.html.twig)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/return_controller.js

**Rôle :** Navigation avec returnTo et confirmation avant soumission.

**Fonctionnalités principales :** `redirectWithReturnTo`, `confirmBeforeSubmit`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/annonce/index.html.twig](../../sitezinzine/templates/admin/annonce/index.html.twig)
- [sitezinzine/templates/admin/annonce/show.html.twig](../../sitezinzine/templates/admin/annonce/show.html.twig)
- [sitezinzine/templates/admin/categorie/index.html.twig](../../sitezinzine/templates/admin/categorie/index.html.twig)
- [sitezinzine/templates/admin/editeur/index.html.twig](../../sitezinzine/templates/admin/editeur/index.html.twig)
- [sitezinzine/templates/admin/emission/show.html.twig](../../sitezinzine/templates/admin/emission/show.html.twig)
- [sitezinzine/templates/admin/evenement/index.html.twig](../../sitezinzine/templates/admin/evenement/index.html.twig)
- [sitezinzine/templates/admin/evenement/show.html.twig](../../sitezinzine/templates/admin/evenement/show.html.twig)
- [sitezinzine/templates/partials/_emission_card.html.twig](../../sitezinzine/templates/partials/_emission_card.html.twig)
- [sitezinzine/templates/partials/list.html.twig](../../sitezinzine/templates/partials/list.html.twig)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/return_controller.test.js](../../sitezinzine/tests/js/controllers/return_controller.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/controllers/theme_filter_controller.js

**Rôle :** Filtre les éléments d’émission selon les thèmes sélectionnés dans le DOM.

**Fonctionnalités principales :** `connect`, `toggleFilter`, `updateVisibleEmissions`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/tinymce_controller.js

**Rôle :** Initialise et détruit les éditeurs TinyMCE ; configurable pour uploads publics ou administratifs.

**Fonctionnalités principales :** `connect`, `disconnect`, `_removeEditor`, `init`.

**Dépend principalement de :**

Le paquet npm et les ressources locales sont décrits dans [Ressources et provenance](#ressources-et-provenance).


**Utilisé notamment par :**

- [sitezinzine/templates/admin/annonce/edit.html.twig](../../sitezinzine/templates/admin/annonce/edit.html.twig)
- [sitezinzine/templates/admin/categorie/create.html.twig](../../sitezinzine/templates/admin/categorie/create.html.twig)
- [sitezinzine/templates/admin/categorie/edit.html.twig](../../sitezinzine/templates/admin/categorie/edit.html.twig)
- [sitezinzine/templates/admin/emission/create.html.twig](../../sitezinzine/templates/admin/emission/create.html.twig)
- [sitezinzine/templates/admin/emission/edit.html.twig](../../sitezinzine/templates/admin/emission/edit.html.twig)
- [sitezinzine/templates/admin/evenement/create.html.twig](../../sitezinzine/templates/admin/evenement/create.html.twig)
- [sitezinzine/templates/admin/evenement/edit.html.twig](../../sitezinzine/templates/admin/evenement/edit.html.twig)
- [sitezinzine/templates/admin/page/create.html.twig](../../sitezinzine/templates/admin/page/create.html.twig)
- [sitezinzine/templates/admin/page/edit.html.twig](../../sitezinzine/templates/admin/page/edit.html.twig)
- [sitezinzine/templates/home/annoncesCreate.html.twig](../../sitezinzine/templates/home/annoncesCreate.html.twig)


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/assets/controllers/turbo_controller.js

**Rôle :** Contrôle le lecteur audio, lecture/pause et volume.

**Fonctionnalités principales :** `connect`, `disconnect`, `togglePlayPause`, `_updatePlayPauseButton`.

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

- [sitezinzine/tests/js/controllers/turbo_controller.test.js](../../sitezinzine/tests/js/controllers/turbo_controller.test.js)
- Voir [scénarios JS et limites](domains/grid.md#tests-javascript-et-interactions-actuelles).

### sitezinzine/assets/js/themeFilter.js

**Rôle :** Script autonome de filtre de thèmes ; chargement effectif à vérifier dans ses références, distinct du LiveComponent.

**Fonctionnalités principales :** .

**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** effets sur le DOM et, pour les modules de grille/formulaire, appels HTTP ; la persistance reste côté PHP.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

## Templates Twig

Les fiches suivantes couvrent les templates applicatifs, sans les fichiers générés. Le rendu de formulaires/listes ne prouve pas une permission serveur.

### sitezinzine/templates/admin/admin.html.twig

**Rôle :** Vue admin/admin.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `stylesheets`, `javascripts`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/navbar.html.twig](../../sitezinzine/templates/admin/navbar.html.twig)
- [sitezinzine/templates/partials/flash.html.twig](../../sitezinzine/templates/partials/flash.html.twig)


**Utilisé notamment par :**

- [sitezinzine/templates/admin/InviteOldAnimateur/create.html.twig](../../sitezinzine/templates/admin/InviteOldAnimateur/create.html.twig)
- [sitezinzine/templates/admin/InviteOldAnimateur/edit.html.twig](../../sitezinzine/templates/admin/InviteOldAnimateur/edit.html.twig)
- [sitezinzine/templates/admin/InviteOldAnimateur/index.html.twig](../../sitezinzine/templates/admin/InviteOldAnimateur/index.html.twig)
- [sitezinzine/templates/admin/InviteOldAnimateur/show.html.twig](../../sitezinzine/templates/admin/InviteOldAnimateur/show.html.twig)
- [sitezinzine/templates/admin/annonce/edit.html.twig](../../sitezinzine/templates/admin/annonce/edit.html.twig)
- [sitezinzine/templates/admin/annonce/index.html.twig](../../sitezinzine/templates/admin/annonce/index.html.twig)
- [sitezinzine/templates/admin/annonce/show.html.twig](../../sitezinzine/templates/admin/annonce/show.html.twig)
- [sitezinzine/templates/admin/categorie/create.html.twig](../../sitezinzine/templates/admin/categorie/create.html.twig)
- [sitezinzine/templates/admin/categorie/edit.html.twig](../../sitezinzine/templates/admin/categorie/edit.html.twig)
- [sitezinzine/templates/admin/categorie/index.html.twig](../../sitezinzine/templates/admin/categorie/index.html.twig)
- [sitezinzine/templates/admin/categorie/show.html.twig](../../sitezinzine/templates/admin/categorie/show.html.twig)
- [sitezinzine/templates/admin/categorieTagImage/create.html.twig](../../sitezinzine/templates/admin/categorieTagImage/create.html.twig)
- [sitezinzine/templates/admin/categorieTagImage/edit.html.twig](../../sitezinzine/templates/admin/categorieTagImage/edit.html.twig)
- [sitezinzine/templates/admin/categorieTagImage/index.html.twig](../../sitezinzine/templates/admin/categorieTagImage/index.html.twig)
- [sitezinzine/templates/admin/editeur/create.html.twig](../../sitezinzine/templates/admin/editeur/create.html.twig)
- [sitezinzine/templates/admin/editeur/edit.html.twig](../../sitezinzine/templates/admin/editeur/edit.html.twig)
- [sitezinzine/templates/admin/editeur/index.html.twig](../../sitezinzine/templates/admin/editeur/index.html.twig)
- [sitezinzine/templates/admin/editeur/show.html.twig](../../sitezinzine/templates/admin/editeur/show.html.twig)
- [sitezinzine/templates/admin/emission/create.html.twig](../../sitezinzine/templates/admin/emission/create.html.twig)
- [sitezinzine/templates/admin/emission/edit.html.twig](../../sitezinzine/templates/admin/emission/edit.html.twig)
- [sitezinzine/templates/admin/emission/index.html.twig](../../sitezinzine/templates/admin/emission/index.html.twig)
- [sitezinzine/templates/admin/emission/show.html.twig](../../sitezinzine/templates/admin/emission/show.html.twig)
- [sitezinzine/templates/admin/evenement/create.html.twig](../../sitezinzine/templates/admin/evenement/create.html.twig)
- [sitezinzine/templates/admin/evenement/edit.html.twig](../../sitezinzine/templates/admin/evenement/edit.html.twig)
- [sitezinzine/templates/admin/evenement/index.html.twig](../../sitezinzine/templates/admin/evenement/index.html.twig)
- [sitezinzine/templates/admin/evenement/show.html.twig](../../sitezinzine/templates/admin/evenement/show.html.twig)
- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)
- [sitezinzine/templates/admin/index.html.twig](../../sitezinzine/templates/admin/index.html.twig)
- [sitezinzine/templates/admin/page/create.html.twig](../../sitezinzine/templates/admin/page/create.html.twig)
- [sitezinzine/templates/admin/page/edit.html.twig](../../sitezinzine/templates/admin/page/edit.html.twig)
- [sitezinzine/templates/admin/page/index.html.twig](../../sitezinzine/templates/admin/page/index.html.twig)
- [sitezinzine/templates/admin/profile/change_password.html.twig](../../sitezinzine/templates/admin/profile/change_password.html.twig)
- [sitezinzine/templates/admin/profile/edit.html.twig](../../sitezinzine/templates/admin/profile/edit.html.twig)
- [sitezinzine/templates/admin/programmationRule/create.html.twig](../../sitezinzine/templates/admin/programmationRule/create.html.twig)
- [sitezinzine/templates/admin/programmationRule/edit.html.twig](../../sitezinzine/templates/admin/programmationRule/edit.html.twig)
- [sitezinzine/templates/admin/programmationRule/index.html.twig](../../sitezinzine/templates/admin/programmationRule/index.html.twig)
- [sitezinzine/templates/admin/programmationRuleSlot/create.html.twig](../../sitezinzine/templates/admin/programmationRuleSlot/create.html.twig)
- [sitezinzine/templates/admin/programmationRuleSlot/edit.html.twig](../../sitezinzine/templates/admin/programmationRuleSlot/edit.html.twig)
- [sitezinzine/templates/admin/programmationRuleSlot/index.html.twig](../../sitezinzine/templates/admin/programmationRuleSlot/index.html.twig)
- [sitezinzine/templates/admin/recherche.html.twig](../../sitezinzine/templates/admin/recherche.html.twig)
- [sitezinzine/templates/admin/siteImage/create.html.twig](../../sitezinzine/templates/admin/siteImage/create.html.twig)
- [sitezinzine/templates/admin/siteImage/edit.html.twig](../../sitezinzine/templates/admin/siteImage/edit.html.twig)
- [sitezinzine/templates/admin/siteImage/index.html.twig](../../sitezinzine/templates/admin/siteImage/index.html.twig)
- [sitezinzine/templates/admin/theme/create.html.twig](../../sitezinzine/templates/admin/theme/create.html.twig)
- [sitezinzine/templates/admin/theme/edit.html.twig](../../sitezinzine/templates/admin/theme/edit.html.twig)
- [sitezinzine/templates/admin/theme/index.html.twig](../../sitezinzine/templates/admin/theme/index.html.twig)
- [sitezinzine/templates/admin/theme/show.html.twig](../../sitezinzine/templates/admin/theme/show.html.twig)
- [sitezinzine/templates/admin/user/edit.html.twig](../../sitezinzine/templates/admin/user/edit.html.twig)
- [sitezinzine/templates/admin/user/index.html.twig](../../sitezinzine/templates/admin/user/index.html.twig)
- [sitezinzine/templates/security/access_denied.html.twig](../../sitezinzine/templates/security/access_denied.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/annonce/edit.html.twig

**Rôle :** Vue admin/annonce/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.tinymce.upload`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/annonce_form_controller.js](../../sitezinzine/assets/controllers/annonce_form_controller.js)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AnnonceAdminController.php](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/annonce/index.html.twig

**Rôle :** Vue admin/annonce/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.annonce.show`, `admin.annonce.edit`, `admin.annonce.unvalid`, `admin.annonce.valid`, `admin.annonce.softDelete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AnnonceAdminController.php](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/annonce/show.html.twig

**Rôle :** Vue admin/annonce/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.annonce.index`, `admin.annonce.edit`, `admin.annonce.softDelete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AnnonceAdminController.php](../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorie/create.html.twig

**Rôle :** Vue admin/categorie/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorie/edit.html.twig

**Rôle :** Vue admin/categorie/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorie/index.html.twig

**Rôle :** Vue admin/categorie/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.categorie.create`, `admin.categorie.index`, `admin.categorie.show`, `admin.categorie.edit`, `admin.categorie.softDelete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorie/show.html.twig

**Rôle :** Vue admin/categorie/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.categorie.index`, `admin.emission.index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorieTagImage/_form.html.twig

**Rôle :** Vue admin/categorieTagImage/_form.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/categorieTagImage/create.html.twig](../../sitezinzine/templates/admin/categorieTagImage/create.html.twig)
- [sitezinzine/templates/admin/categorieTagImage/edit.html.twig](../../sitezinzine/templates/admin/categorieTagImage/edit.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorieTagImage/create.html.twig

**Rôle :** Vue admin/categorieTagImage/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_categorieTagImage_index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/categorieTagImage/_form.html.twig](../../sitezinzine/templates/admin/categorieTagImage/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieTagImageController.php](../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorieTagImage/edit.html.twig

**Rôle :** Vue admin/categorieTagImage/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_categorieTagImage_index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/categorieTagImage/_form.html.twig](../../sitezinzine/templates/admin/categorieTagImage/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieTagImageController.php](../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/categorieTagImage/index.html.twig

**Rôle :** Vue admin/categorieTagImage/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_categorieTagImage_create`, `admin_categorieTagImage_edit`, `admin_categorieTagImage_delete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/CategorieTagImageController.php](../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/editeur/create.html.twig

**Rôle :** Vue admin/editeur/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EditeurController.php](../../sitezinzine/src/Controller/Admin/EditeurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/editeur/edit.html.twig

**Rôle :** Vue admin/editeur/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EditeurController.php](../../sitezinzine/src/Controller/Admin/EditeurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/editeur/index.html.twig

**Rôle :** Vue admin/editeur/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.editeur.create`, `admin.editeur.show`, `admin.editeur.edit`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EditeurController.php](../../sitezinzine/src/Controller/Admin/EditeurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/editeur/show.html.twig

**Rôle :** Vue admin/editeur/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.editeur.show`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EditeurController.php](../../sitezinzine/src/Controller/Admin/EditeurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/emission/create.html.twig

**Rôle :** Vue admin/emission/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.emission.users_for_category`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/emission/edit.html.twig

**Rôle :** Vue admin/emission/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.emission.users_for_category`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/emission/index.html.twig

**Rôle :** Vue admin/emission/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.emission.create`, `admin.emission.index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/emission/show.html.twig

**Rôle :** Vue admin/emission/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.emission.index`, `admin.emission.edit`, `admin.categorie.edit`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/evenement/create.html.twig

**Rôle :** Vue admin/evenement/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EvenementController.php](../../sitezinzine/src/Controller/Admin/EvenementController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/evenement/edit.html.twig

**Rôle :** Vue admin/evenement/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EvenementController.php](../../sitezinzine/src/Controller/Admin/EvenementController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/evenement/index.html.twig

**Rôle :** Vue admin/evenement/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.evenement.create`, `admin.evenement.show`, `admin.evenement.edit`, `admin.evenement.unvalid`, `admin.evenement.valid`, `admin.evenement.softDelete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EvenementController.php](../../sitezinzine/src/Controller/Admin/EvenementController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/evenement/show.html.twig

**Rôle :** Vue admin/evenement/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.evenement.index`, `admin.evenement.edit`, `admin.evenement.softDelete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EvenementController.php](../../sitezinzine/src/Controller/Admin/EvenementController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/grille/_grid.html.twig

**Rôle :** Grille visuelle : segments réguliers et programmations manuelles avec données embarquées pour Stimulus.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/grille/index.html.twig

**Rôle :** Page de grille : navigation, formulaires publish/unpublish, diagnostic et sidebar Stimulus.

**Fonctionnalités principales :**

Blocs `title`, `stylesheets`, `body`. Liens/actions vers `admin.grille.index`, `admin.grille.index_current`, `admin.grille.goto`, `admin.grille.unpublish`, `admin.grille.publish`, `admin.grille.print`, `admin.grille.print_announcements`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/grille/_grid.html.twig](../../sitezinzine/templates/admin/grille/_grid.html.twig)
- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :**

- Stimulus remplit le panneau Émissions à diffuser. La lecture seule dépend de `isProtected`, y compris si la semaine validée est vide. En édition, `hasOccupationConflicts` désactive la validation et affiche une explication.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)

### sitezinzine/templates/admin/grille/print.html.twig

**Rôle :** Version imprimable de la grille.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `admin.grille.print`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :**

- Grille validée imprimable : print-postit fond #f2f2f2 (empty compris, bordure pointillée), Aix #d9d9d9 ; print-color-adjust exact au print. isAix par éditeur catégorie ID2 ; aperçu HTML imprimable également grisé. Aucun contrôle navigateur réalisé.


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)

### sitezinzine/templates/admin/grille/print_announcements.html.twig

**Rôle :** Version imprimable des émissions à annoncer.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `admin.grille.index`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php)

### sitezinzine/templates/admin/index.html.twig

**Rôle :** Vue admin/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`, `javascripts`. Liens/actions vers `app_profile_edit`, `app_logout`, `admin.emission.edit`, `admin.emission.mark_completed`, `admin.emission.index`, `admin.grille.index` et `admin.grille.publish`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/AdminController.php](../../sitezinzine/src/Controller/Admin/AdminController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/InviteOldAnimateur/create.html.twig

**Rôle :** Vue admin/InviteOldAnimateur/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/InviteOldAnimateur/edit.html.twig

**Rôle :** Vue admin/InviteOldAnimateur/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/InviteOldAnimateur/index.html.twig

**Rôle :** Vue admin/InviteOldAnimateur/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.InviteOldAnimateur.create`, `admin.InviteOldAnimateur.index`, `admin.InviteOldAnimateur.show`, `admin.InviteOldAnimateur.edit`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php](../../sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php)

### sitezinzine/templates/admin/InviteOldAnimateur/show.html.twig

**Rôle :** Vue admin/InviteOldAnimateur/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.InviteOldAnimateur.show`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php](../../sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php)

### sitezinzine/templates/admin/navbar.html.twig

**Rôle :** Vue admin/navbar.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `admin.index`, `admin.emission.index`, `admin.InviteOldAnimateur.index`, `admin.categorie.index`, `admin.theme.index`, `admin.editeur.index`, `admin.annonce.index`, `admin.evenement.index`, `admin.page.index`, `admin.user.index`, `admin_programmationRule_index`, `admin.grille.index_current`, `admin_categorieTagImage_index`, `admin_siteImage_index`, `admin.emission.rechercheadmin`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Points importants :**

- Lien admin_siteImage_index dans le bloc ROLE_ADMIN ; cette visibilité ne renforce pas la permission globale du contrôleur. rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/page/create.html.twig

**Rôle :** Vue admin/page/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `styles`, `title`, `body`. Liens/actions vers `admin.page.index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PageController.php](../../sitezinzine/src/Controller/Admin/PageController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PageControllerTest.php](../../sitezinzine/tests/Controller/Admin/PageControllerTest.php)

### sitezinzine/templates/admin/page/edit.html.twig

**Rôle :** Vue admin/page/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.page.index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PageController.php](../../sitezinzine/src/Controller/Admin/PageController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PageControllerTest.php](../../sitezinzine/tests/Controller/Admin/PageControllerTest.php)

### sitezinzine/templates/admin/page/index.html.twig

**Rôle :** Vue admin/page/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.page.create`, `admin.page.edit`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/PageController.php](../../sitezinzine/src/Controller/Admin/PageController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/PageControllerTest.php](../../sitezinzine/tests/Controller/Admin/PageControllerTest.php)

### sitezinzine/templates/admin/profile/change_password.html.twig

[Ouvrir le fichier](../../sitezinzine/templates/admin/profile/change_password.html.twig)

**Rôle :**

Vue admin/profile/change_password.html.twig, rendue par les appelants ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `app_profile_edit`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)


**Points importants :**

Rendu HTML ; décisions métier dans le contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)

### sitezinzine/templates/admin/profile/confirm_new_email.html.twig

[Ouvrir le fichier](../../sitezinzine/templates/admin/profile/confirm_new_email.html.twig)

**Rôle :**

Vue admin/profile/confirm_new_email.html.twig, rendue par les appelants ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)


**Points importants :**

Rendu HTML ; décisions métier dans le contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)

### sitezinzine/templates/admin/profile/edit.html.twig

**Rôle :** Vue admin/profile/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `app_profile_change_password`, `admin.index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProfileControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php)

### sitezinzine/templates/admin/programmationRule/_form.html.twig

**Rôle :** Vue admin/programmationRule/_form.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `admin_programmationRule_index`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/programmationRule/create.html.twig](../../sitezinzine/templates/admin/programmationRule/create.html.twig)
- [sitezinzine/templates/admin/programmationRule/edit.html.twig](../../sitezinzine/templates/admin/programmationRule/edit.html.twig)


**Points importants :**

- Rend notamment la nouvelle checkbox hasAdditionalRebroadcast ; false par défaut dans ProgrammationRule, éligibilité traitée à l’affectation par GridAssignmentService.


**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/programmationRule/create.html.twig

**Rôle :** Vue admin/programmationRule/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/programmationRule/_form.html.twig](../../sitezinzine/templates/admin/programmationRule/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)

### sitezinzine/templates/admin/programmationRule/edit.html.twig

**Rôle :** Vue admin/programmationRule/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/programmationRule/_form.html.twig](../../sitezinzine/templates/admin/programmationRule/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)

### sitezinzine/templates/admin/programmationRule/index.html.twig

**Rôle :** Vue admin/programmationRule/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_programmationRule_create`, `admin_programmationRule_edit`, `admin_programmationRuleSlot_index`, `admin_programmationRule_deactivate`, `admin_programmationRule_activate`, `admin_programmationRule_delete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.
- conflictStates[rule.id]|default(false) alimente hasConflict. Tableau et cartes : Active en priorité, sinon Conflit à corriger ou Peut être réactivée ; bouton Réactiver seulement si inactive sans conflit. [Origine des données](domains/grid.md#affichage-des-conflits-sur-les-deux-écrans).


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php)

### sitezinzine/templates/admin/programmationRuleSlot/_form.html.twig

**Rôle :** Vue admin/programmationRuleSlot/_form.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `admin_programmationRuleSlot_index`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/programmationRuleSlot/create.html.twig](../../sitezinzine/templates/admin/programmationRuleSlot/create.html.twig)
- [sitezinzine/templates/admin/programmationRuleSlot/edit.html.twig](../../sitezinzine/templates/admin/programmationRuleSlot/edit.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/programmationRuleSlot/create.html.twig

**Rôle :** Vue admin/programmationRuleSlot/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/programmationRuleSlot/_form.html.twig](../../sitezinzine/templates/admin/programmationRuleSlot/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)

### sitezinzine/templates/admin/programmationRuleSlot/edit.html.twig

**Rôle :** Vue admin/programmationRuleSlot/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/programmationRuleSlot/_form.html.twig](../../sitezinzine/templates/admin/programmationRuleSlot/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/programmationRuleSlot/index.html.twig

**Rôle :** Vue admin/programmationRuleSlot/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_programmationRuleSlot_create`, `admin_programmationRule_index`, `admin_programmationRuleSlot_edit`, `admin_programmationRuleSlot_delete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.
- conflictsBySlotId[slot.id]|default([]) alimente slotConflicts, has-conflict et les détails de chaque slot opposé ; distingue cette même règle et le nom d’une autre règle. Aucun calcul de conflit dans Twig. [Origine des données](domains/grid.md#affichage-des-conflits-sur-les-deux-écrans).


**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php](../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php)

### sitezinzine/templates/admin/recherche.html.twig

**Rôle :** Vue admin/recherche.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.emission.rechercheadmin`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)
- [sitezinzine/assets/controllers/reset_form_controller.js](../../sitezinzine/assets/controllers/reset_form_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/siteImage/_form.html.twig

[Ouvrir le fichier](../../sitezinzine/templates/admin/siteImage/_form.html.twig)

**Rôle :** Vue de gestion des images configurables.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/siteImage/create.html.twig](../../sitezinzine/templates/admin/siteImage/create.html.twig)
- [sitezinzine/templates/admin/siteImage/edit.html.twig](../../sitezinzine/templates/admin/siteImage/edit.html.twig)


**Points importants :**

- SiteImageController / SiteImageType ; [workflow](domains/editorial.md#images-configurables-du-site).

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/siteImage/create.html.twig

[Ouvrir le fichier](../../sitezinzine/templates/admin/siteImage/create.html.twig)

**Rôle :** Vue de gestion des images configurables.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_siteImage_index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/siteImage/_form.html.twig](../../sitezinzine/templates/admin/siteImage/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/SiteImageController.php](../../sitezinzine/src/Controller/Admin/SiteImageController.php)


**Points importants :**

- SiteImageController / SiteImageType ; [workflow](domains/editorial.md#images-configurables-du-site).

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/siteImage/edit.html.twig

[Ouvrir le fichier](../../sitezinzine/templates/admin/siteImage/edit.html.twig)

**Rôle :** Vue de gestion des images configurables.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_siteImage_index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/admin/siteImage/_form.html.twig](../../sitezinzine/templates/admin/siteImage/_form.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/SiteImageController.php](../../sitezinzine/src/Controller/Admin/SiteImageController.php)


**Points importants :**

- SiteImageController / SiteImageType ; [workflow](domains/editorial.md#images-configurables-du-site).

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/siteImage/index.html.twig

[Ouvrir le fichier](../../sitezinzine/templates/admin/siteImage/index.html.twig)

**Rôle :** Vue de gestion des images configurables.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin_siteImage_create`, `admin_siteImage_edit`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/SiteImageController.php](../../sitezinzine/src/Controller/Admin/SiteImageController.php)


**Points importants :**

- SiteImageController / SiteImageType ; [workflow](domains/editorial.md#images-configurables-du-site).

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/theme/create.html.twig

**Rôle :** Vue admin/theme/create.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/theme/edit.html.twig

**Rôle :** Vue admin/theme/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/admin/theme/index.html.twig

**Rôle :** Vue admin/theme/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.theme.create`, `admin.theme.show`, `admin.theme.edit`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ThemeControllerTest.php](../../sitezinzine/tests/Controller/Admin/ThemeControllerTest.php)

### sitezinzine/templates/admin/theme/show.html.twig

**Rôle :** Vue admin/theme/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.theme.show`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/ThemeControllerTest.php](../../sitezinzine/tests/Controller/Admin/ThemeControllerTest.php)

### sitezinzine/templates/admin/user/edit.html.twig

**Rôle :** Vue admin/user/edit.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`, `javascripts`. Liens/actions vers `admin.user.index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)

### sitezinzine/templates/admin/user/index.html.twig

**Rôle :** Vue admin/user/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.user.index`, `admin.user.edit`, `admin.user.approve`, `admin.user.delete`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/Admin/UserControllerTest.php](../../sitezinzine/tests/Controller/Admin/UserControllerTest.php)

### sitezinzine/templates/base.html.twig

**Rôle :** Vue base.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `stylesheets`, `javascripts`, `body`. Liens/actions vers `https://fonts.googleapis.com/css2?family=Karla:ital,wght@0,200..800;1,200..800&family=Montserrat+Alternates:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap`, `https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap`.


**Dépend principalement de :**

- [sitezinzine/templates/footer.html.twig](../../sitezinzine/templates/footer.html.twig)
- [sitezinzine/templates/navbar.html.twig](../../sitezinzine/templates/navbar.html.twig)
- [sitezinzine/templates/partials/lecteur.html.twig](../../sitezinzine/templates/partials/lecteur.html.twig)


**Utilisé notamment par :**

- [sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig](../../sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig)
- [sitezinzine/templates/home/aide.html.twig](../../sitezinzine/templates/home/aide.html.twig)
- [sitezinzine/templates/home/amis.html.twig](../../sitezinzine/templates/home/amis.html.twig)
- [sitezinzine/templates/home/annonceShow.html.twig](../../sitezinzine/templates/home/annonceShow.html.twig)
- [sitezinzine/templates/home/annonces.html.twig](../../sitezinzine/templates/home/annonces.html.twig)
- [sitezinzine/templates/home/annoncesCreate.html.twig](../../sitezinzine/templates/home/annoncesCreate.html.twig)
- [sitezinzine/templates/home/contacts.html.twig](../../sitezinzine/templates/home/contacts.html.twig)
- [sitezinzine/templates/home/don.html.twig](../../sitezinzine/templates/home/don.html.twig)
- [sitezinzine/templates/home/emissions.html.twig](../../sitezinzine/templates/home/emissions.html.twig)
- [sitezinzine/templates/home/index.html.twig](../../sitezinzine/templates/home/index.html.twig)
- [sitezinzine/templates/home/infos.html.twig](../../sitezinzine/templates/home/infos.html.twig)
- [sitezinzine/templates/home/mentions.html.twig](../../sitezinzine/templates/home/mentions.html.twig)
- [sitezinzine/templates/home/newsletter.html.twig](../../sitezinzine/templates/home/newsletter.html.twig)
- [sitezinzine/templates/home/programme.html.twig](../../sitezinzine/templates/home/programme.html.twig)
- [sitezinzine/templates/home/radio.html.twig](../../sitezinzine/templates/home/radio.html.twig)
- [sitezinzine/templates/home/recherche.html.twig](../../sitezinzine/templates/home/recherche.html.twig)
- [sitezinzine/templates/home/show.html.twig](../../sitezinzine/templates/home/show.html.twig)
- [sitezinzine/templates/home/showCat.html.twig](../../sitezinzine/templates/home/showCat.html.twig)
- [sitezinzine/templates/home/showEvenement.html.twig](../../sitezinzine/templates/home/showEvenement.html.twig)
- [sitezinzine/templates/home/zoneecoute.html.twig](../../sitezinzine/templates/home/zoneecoute.html.twig)
- [sitezinzine/templates/registration/register.html.twig](../../sitezinzine/templates/registration/register.html.twig)
- [sitezinzine/templates/registration/resend_verification_email.html.twig](../../sitezinzine/templates/registration/resend_verification_email.html.twig)
- [sitezinzine/templates/security/forgot_password_request.html.twig](../../sitezinzine/templates/security/forgot_password_request.html.twig)
- [sitezinzine/templates/security/login.html.twig](../../sitezinzine/templates/security/login.html.twig)
- [sitezinzine/templates/security/reset_password.html.twig](../../sitezinzine/templates/security/reset_password.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig

**Rôle :** Vue bundles/TwigBundle/Exception/error.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`, `error_code`, `error_title`, `error_heading`, `error_message`, `error_actions`. Liens/actions vers `home`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/templates/bundles/TwigBundle/Exception/error403.html.twig](../../sitezinzine/templates/bundles/TwigBundle/Exception/error403.html.twig)
- [sitezinzine/templates/bundles/TwigBundle/Exception/error404.html.twig](../../sitezinzine/templates/bundles/TwigBundle/Exception/error404.html.twig)
- [sitezinzine/templates/bundles/TwigBundle/Exception/error500.html.twig](../../sitezinzine/templates/bundles/TwigBundle/Exception/error500.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Twig/ErrorPagesTest.php](../../sitezinzine/tests/Twig/ErrorPagesTest.php)

### sitezinzine/templates/bundles/TwigBundle/Exception/error403.html.twig

**Rôle :** Vue bundles/TwigBundle/Exception/error403.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `error_code`, `error_title`, `error_heading`, `error_message`.


**Dépend principalement de :**

- [sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig](../../sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig)


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Twig/ErrorPagesTest.php](../../sitezinzine/tests/Twig/ErrorPagesTest.php)

### sitezinzine/templates/bundles/TwigBundle/Exception/error404.html.twig

**Rôle :** Vue bundles/TwigBundle/Exception/error404.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `error_code`, `error_title`, `error_heading`, `error_message`.


**Dépend principalement de :**

- [sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig](../../sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig)


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Twig/ErrorPagesTest.php](../../sitezinzine/tests/Twig/ErrorPagesTest.php)

### sitezinzine/templates/bundles/TwigBundle/Exception/error500.html.twig

**Rôle :** Vue bundles/TwigBundle/Exception/error500.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `error_code`, `error_title`, `error_heading`, `error_message`.


**Dépend principalement de :**

- [sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig](../../sitezinzine/templates/bundles/TwigBundle/Exception/error.html.twig)


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Twig/ErrorPagesTest.php](../../sitezinzine/tests/Twig/ErrorPagesTest.php)

### sitezinzine/templates/components/related_emissions.html.twig

**Rôle :** Vue components/related_emissions.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `{{ theme.thumbnail
                      ? vich_uploader_asset(theme, `.


**Dépend principalement de :**

- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/footer.html.twig

**Rôle :** Vue footer.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `contacts`, `mentions`, `amis`, `aide`, `zone`, `admin.index`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/aide.html.twig

**Rôle :** Vue home/aide.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/amis.html.twig

**Rôle :** Vue home/amis.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/annonces.html.twig

**Rôle :** Vue home/annonces.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `annonce.create`, `annonce.show`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/AnnonceController.php](../../sitezinzine/src/Controller/AnnonceController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/AnnonceControllerTest.php](../../sitezinzine/tests/Controller/AnnonceControllerTest.php)

### sitezinzine/templates/home/annoncesCreate.html.twig

**Rôle :** Vue home/annoncesCreate.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `public.tinymce.upload`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)
- [sitezinzine/assets/controllers/annonce_form_controller.js](../../sitezinzine/assets/controllers/annonce_form_controller.js)
- [sitezinzine/assets/controllers/tinymce_controller.js](../../sitezinzine/assets/controllers/tinymce_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/AnnonceController.php](../../sitezinzine/src/Controller/AnnonceController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/AnnonceControllerTest.php](../../sitezinzine/tests/Controller/AnnonceControllerTest.php)

### sitezinzine/templates/home/annonceShow.html.twig

**Rôle :** Vue home/annonceShow.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)
- [sitezinzine/assets/controllers/image_modal_controller.js](../../sitezinzine/assets/controllers/image_modal_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/AnnonceController.php](../../sitezinzine/src/Controller/AnnonceController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/AnnonceControllerTest.php](../../sitezinzine/tests/Controller/AnnonceControllerTest.php)

### sitezinzine/templates/home/contacts.html.twig

**Rôle :** Vue home/contacts.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/don.html.twig

**Rôle :** Vue home/don.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/emissions.html.twig

**Rôle :** Vue home/emissions.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)
- [sitezinzine/templates/partials/list.html.twig](../../sitezinzine/templates/partials/list.html.twig)


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/index.html.twig

**Rôle :** Vue home/index.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)
- [sitezinzine/templates/partials/evenement.html.twig](../../sitezinzine/templates/partials/evenement.html.twig)
- [sitezinzine/templates/partials/lastEmissions.html.twig](../../sitezinzine/templates/partials/lastEmissions.html.twig)
- [sitezinzine/templates/partials/ondes.html.twig](../../sitezinzine/templates/partials/ondes.html.twig)
- [sitezinzine/templates/partials/vagues.html.twig](../../sitezinzine/templates/partials/vagues.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/infos.html.twig

**Rôle :** Vue home/infos.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/HomeControllerActionTest.php](../../sitezinzine/tests/Controller/HomeControllerActionTest.php)

### sitezinzine/templates/home/mentions.html.twig

**Rôle :** Vue home/mentions.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/newsletter.html.twig

**Rôle :** Vue home/newsletter.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/programme.html.twig

**Rôle :** Vue home/programme.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Navigation par dates et ancres, retour au programme courant et rediffusions en heure de Paris. Une émission supprimée conserve ses informations disponibles et la mention de suppression sans lien vers sa fiche. Seule une émission publiée avec un thème renseigné affiche ce thème, y compris en archive.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/radio.html.twig

**Rôle :** Vue home/radio.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/recherche.html.twig

**Rôle :** Vue home/recherche.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `emission.recherche`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)
- [sitezinzine/assets/controllers/reset_form_controller.js](../../sitezinzine/assets/controllers/reset_form_controller.js)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)

### sitezinzine/templates/home/show.html.twig

**Rôle :** Vue home/show.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `emission.show`, `categorie.show`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php)

### sitezinzine/templates/home/showCat.html.twig

**Rôle :** Vue home/showCat.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `emission.recherche`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)
- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/CategoriesShowsController.php](../../sitezinzine/src/Controller/CategoriesShowsController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/CategoriesShowsControllerTest.php](../../sitezinzine/tests/Controller/CategoriesShowsControllerTest.php)

### sitezinzine/templates/home/showEvenement.html.twig

**Rôle :** Vue home/showEvenement.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `home`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/home/zoneecoute.html.twig

**Rôle :** Vue home/zoneecoute.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/navbar.html.twig

**Rôle :** Vue navbar.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `don`, `home`, `radio`, `emission.recherche`, `infos`, `programme`, `annonce.index`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/_admin_card.html.twig

**Rôle :** Vue partials/_admin_card.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

Aucun appelant statique identifié dans cet inventaire ; autowiring, découverte Stimulus et références dynamiques à distinguer.


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/_emission_card.html.twig

**Rôle :** Vue partials/_emission_card.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

- [sitezinzine/assets/controllers/descriptif_controller.js](../../sitezinzine/assets/controllers/descriptif_controller.js)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/templates/partials/_emission_results.html.twig](../../sitezinzine/templates/partials/_emission_results.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/_emission_results.html.twig

**Rôle :** Vue partials/_emission_results.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

- [sitezinzine/templates/partials/_emission_card.html.twig](../../sitezinzine/templates/partials/_emission_card.html.twig)


**Utilisé notamment par :**

- [sitezinzine/templates/admin/InviteOldAnimateur/show.html.twig](../../sitezinzine/templates/admin/InviteOldAnimateur/show.html.twig)
- [sitezinzine/templates/admin/categorie/show.html.twig](../../sitezinzine/templates/admin/categorie/show.html.twig)
- [sitezinzine/templates/admin/editeur/show.html.twig](../../sitezinzine/templates/admin/editeur/show.html.twig)
- [sitezinzine/templates/admin/emission/index.html.twig](../../sitezinzine/templates/admin/emission/index.html.twig)
- [sitezinzine/templates/admin/emission/show.html.twig](../../sitezinzine/templates/admin/emission/show.html.twig)
- [sitezinzine/templates/admin/recherche.html.twig](../../sitezinzine/templates/admin/recherche.html.twig)
- [sitezinzine/templates/admin/theme/show.html.twig](../../sitezinzine/templates/admin/theme/show.html.twig)
- [sitezinzine/templates/components/related_emissions.html.twig](../../sitezinzine/templates/components/related_emissions.html.twig)
- [sitezinzine/templates/home/recherche.html.twig](../../sitezinzine/templates/home/recherche.html.twig)
- [sitezinzine/templates/home/showCat.html.twig](../../sitezinzine/templates/home/showCat.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/evenement.html.twig

**Rôle :** Vue partials/evenement.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `showEvenement`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/home/index.html.twig](../../sitezinzine/templates/home/index.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/flash.html.twig

**Rôle :** Vue partials/flash.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/lastEmissions.html.twig

**Rôle :** Vue partials/lastEmissions.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `{{ bgImage }}`, `emission.show`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/home/index.html.twig](../../sitezinzine/templates/home/index.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/lecteur.html.twig

**Rôle :** Vue partials/lecteur.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `${isPlaying ? pauseIcon : playIcon}`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/list.html.twig

**Rôle :** Vue partials/list.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `emission.show`, `admin.emission.edit`, `admin.emission.delete`.


**Dépend principalement de :**

- [sitezinzine/assets/controllers/descriptif_controller.js](../../sitezinzine/assets/controllers/descriptif_controller.js)
- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)


**Utilisé notamment par :**

- [sitezinzine/templates/home/emissions.html.twig](../../sitezinzine/templates/home/emissions.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/ondes.html.twig

**Rôle :** Vue partials/ondes.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `emission.show`.


**Dépend principalement de :**

- [sitezinzine/assets/controllers/carousel_controller.js](../../sitezinzine/assets/controllers/carousel_controller.js)


**Utilisé notamment par :**

- [sitezinzine/templates/home/index.html.twig](../../sitezinzine/templates/home/index.html.twig)


**Points importants :**

- Trois types : diffusion, empty_regular et playlist ; images SiteImage par playlistKey, repli image ; données de PublicDailyScheduleBuilder et HomeController. rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/partials/vagues.html.twig

**Rôle :** Vue partials/vagues.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé. Liens/actions vers `/images/motif.jpg`, `don`, `annonce.index`, `newsletter`.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/templates/home/index.html.twig](../../sitezinzine/templates/home/index.html.twig)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/registration/confirmation_email.html.twig

**Rôle :** Vue registration/confirmation_email.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/RegistrationControllerTest.php](../../sitezinzine/tests/Controller/RegistrationControllerTest.php)
- [sitezinzine/tests/Security/EmailVerifierTest.php](../../sitezinzine/tests/Security/EmailVerifierTest.php)

### sitezinzine/templates/registration/register.html.twig

**Rôle :** Vue registration/register.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/RegistrationControllerActionTest.php](../../sitezinzine/tests/Controller/RegistrationControllerActionTest.php)

### sitezinzine/templates/registration/resend_verification_email.html.twig

[Ouvrir le fichier](../../sitezinzine/templates/registration/resend_verification_email.html.twig)

**Rôle :**

Vue registration/resend_verification_email.html.twig, rendue par les appelants ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `app_resend_verification_email`, `app_login`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)


**Points importants :**

Rendu HTML ; décisions métier dans le contrôleur.

**Tests associés :**

Aucun test direct ou référence statique de test identifié ; consulter les couvertures indirectes du domaine.

### sitezinzine/templates/security/access_denied.html.twig

**Rôle :** Vue security/access_denied.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `admin.index`.


**Dépend principalement de :**

- [sitezinzine/templates/admin/admin.html.twig](../../sitezinzine/templates/admin/admin.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/SecurityController.php](../../sitezinzine/src/Controller/SecurityController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/SecurityControllerTest.php](../../sitezinzine/tests/Controller/SecurityControllerTest.php)

### sitezinzine/templates/security/forgot_password_request.html.twig

**Rôle :** Vue security/forgot_password_request.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `app_login`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)

### sitezinzine/templates/security/login.html.twig

**Rôle :** Vue security/login.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`. Liens/actions vers `app_login`, `app_logout`, `app_forgot_password_request`, `app_resend_verification_email`, `app_register`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/SecurityController.php](../../sitezinzine/src/Controller/SecurityController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/SecurityControllerTest.php](../../sitezinzine/tests/Controller/SecurityControllerTest.php)

### sitezinzine/templates/security/reset_password.html.twig

**Rôle :** Vue security/reset_password.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Blocs `title`, `body`.


**Dépend principalement de :**

- [sitezinzine/templates/base.html.twig](../../sitezinzine/templates/base.html.twig)


**Utilisé notamment par :**

- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)

### sitezinzine/templates/security/reset_password_email.html.twig

**Rôle :** Vue security/reset_password_email.html.twig, composée par les appelants listés ci-dessous.

**Fonctionnalités principales :**

Fragment ou vue sans bloc nommé.


**Dépend principalement de :**

Aucune référence locale explicite identifiée ; dépendances de framework à lire dans le fichier.


**Utilisé notamment par :**

- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)


**Points importants :** rendu HTML ; inclusions et données restent dépendantes du contrôleur.

**Tests associés :**

- [sitezinzine/tests/Controller/ResetPasswordControllerTest.php](../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php)

## Tests

### Consolidation 1.0.139

Le commit `52feda2` adapte six fichiers de tests sans changer le code applicatif.

- [GrilleControllerTest.php](../../sitezinzine/tests/Controller/Admin/GrilleControllerTest.php), [GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php) — simulation du repository des brouillons et dédoublonnage d’une rediffusion publiée depuis un parent modifiable.
- [GridOccurrenceCancellationWorkflowTest.php](../../sitezinzine/tests/Functional/GridOccurrenceCancellationWorkflowTest.php), [NonRegularPendingWorkflowTest.php](../../sitezinzine/tests/Functional/NonRegularPendingWorkflowTest.php) — annulations après dévalidation, propagation intersemaine, revalidation de semaines passées avec brouillons liés, politique des propositions et rollback en cours de republication.
- [AnnonceVisibilityTest.php](../../sitezinzine/tests/Functional/AnnonceVisibilityTest.php), [GridAssignmentServiceTest.php](../../sitezinzine/tests/Integration/GridAssignmentServiceTest.php) — jour civil parisien et réaffectation sans conflit parasite, avec conservation des identifiants de publication.

### Tests complémentaires par parcours

- Validation et tableau de bord — [GridWeekProtectionTest.php](../../sitezinzine/tests/Service/GridWeekProtectionTest.php), [GridWeekValidationIntegrationTest.php](../../sitezinzine/tests/Integration/GridWeekValidationIntegrationTest.php), [GridManualValidationTest.php](../../sitezinzine/tests/Functional/GridManualValidationTest.php), [AdminControllerTest.php](../../sitezinzine/tests/Controller/Admin/AdminControllerTest.php), [GridPublicationControlsTest.php](../../sitezinzine/tests/Twig/Admin/GridPublicationControlsTest.php).
- Durées et conflits — [RegularSlotOccupancyTest.php](../../sitezinzine/tests/Service/RegularSlotOccupancyTest.php), [GridConflictDetectorTest.php](../../sitezinzine/tests/Service/GridConflictDetectorTest.php), [GridPlacementConflictServiceTest.php](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php), [GridViewBuilderTest.php](../../sitezinzine/tests/Service/GridViewBuilderTest.php), [conflicts.test.js](../../sitezinzine/tests/js/controllers/grid/conflicts.test.js).
- Parc — [NonRegularPendingConcurrencyTest.php](../../sitezinzine/tests/Functional/NonRegularPendingConcurrencyTest.php), [NonRegularPendingVisibilityTest.php](../../sitezinzine/tests/Service/NonRegularPendingVisibilityTest.php), [RegularPendingVisibilityTest.php](../../sitezinzine/tests/Functional/RegularPendingVisibilityTest.php).
- Programme et fiches — [PublicProgrammePeriodTest.php](../../sitezinzine/tests/Service/PublicProgrammePeriodTest.php), [PublicScheduleBuilderTest.php](../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php), [HomeControllerActionTest.php](../../sitezinzine/tests/Controller/HomeControllerActionTest.php), [EmissionShowControllerTest.php](../../sitezinzine/tests/Controller/EmissionShowControllerTest.php).
- Édition — [EditorialImageUploadTest.php](../../sitezinzine/tests/Functional/EditorialImageUploadTest.php), [EditorialPageWorkflowTest.php](../../sitezinzine/tests/Functional/EditorialPageWorkflowTest.php), [tinymce_controller.test.js](../../sitezinzine/tests/js/controllers/tinymce_controller.test.js), [tinymce_fr_FR.test.js](../../sitezinzine/tests/js/tinymce_fr_FR.test.js), [tinymce-fr-FR-keys.json](../../sitezinzine/tests/js/fixtures/tinymce-fr-FR-keys.json).

Les scénarios ci-dessous sont extraits des méthodes réellement présentes. Leur inventaire ne signifie pas qu’ils ont été exécutés lors de cette tâche documentaire. Les fichiers de support fournissent les bases et fixtures ; ils ne sont pas eux-mêmes des suites métier.

### sitezinzine/tests/Controller/API/CategoriesControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexUsesPublicSerializationGroup`

**Dépend principalement de :**

- [sitezinzine/src/Controller/API/CategoriesController.php](../../sitezinzine/src/Controller/API/CategoriesController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/API/EmissionsControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexUsesRequestedPageAndPublicGroup`
- `testShowSerializesResolvedEmission`

**Dépend principalement de :**

- [sitezinzine/src/Controller/API/EmissionsController.php](../../sitezinzine/src/Controller/API/EmissionsController.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/AdminControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testAdminPageAccessibleToLoggedInUser`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexPageIsAccessible`
- `testCanEditAnnonce`
- `testCanValidateAnnonce`
- `testCanUnvalidateAnnonce`
- `testCanSoftDeleteAnnonce`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/CategorieControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexRequiresAuthentication`
- `testIndexIsAccessibleForUser`
- `testIndexAcceptsInitialFilter`
- `testIndexAcceptsPageParameter`
- `testShowCategory`
- `testShowCategoryAcceptsPageParameter`
- `testShowDeletedCategoryRedirectsToIndex`
- `testEditPageIsAccessibleForAdmin`
- `testEditPageIsAccessibleForCategoryOwner`
- `testEditDeniedForUnrelatedUser`
- `testEditDeletedCategoryRedirectsToIndex`
- `testEditCategoryAsAdmin`
- `testEditPreservesSlugForNormalUser`
- `testEditSuperAdminCanChangeSlug`
- `testEditRedirectsToReturnTo`
- `testCreateRequiresAdmin`
- `testCreatePageIsAccessibleForAdmin`
- `testCreateCategory`
- `testCreateRedirectsToReturnTo`
- `testRemoveCategoryAsAdmin`
- `testRemoveCategoryAsOwner`
- `testRemoveDeniedForUnrelatedUser`
- `testRemoveWithInvalidCsrfDoesNotDeleteCategory`
- `testRemoveRedirectsToReturnTo`
- `testCreateAddsCurrentUserWhenOnlyOldAnimatorIsSelected`
- `testEditCanDeleteThumbnail`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexIsAccessible`
- `testIndexDisplaysCategorieTagImages`
- `testCreatePageIsAccessible`
- `testCreateCategorieTagImage`
- `testCreateDuplicateCategorieAndYearDoesNotCreateSecondEntry`
- `testEditPageIsAccessible`
- `testEditCategorieTagImage`
- `testEditDuplicateCategorieAndYearDisplaysFormAgain`
- `testEditUnknownCategorieTagImageReturns404`
- `testDeleteCategorieTagImage`
- `testDeleteWithInvalidCsrfDoesNotDeleteCategorieTagImage`

**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/EditeurControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexRequiresAuthentication`
- `testAdminWithoutSuperAdminCannotAccessIndex`
- `testSuperAdminCanAccessIndex`
- `testIndexDisplaysEditors`
- `testShowEditor`
- `testShowEditorWithPageAndInitiale`
- `testShowUnknownEditorReturns404`
- `testEditPage`
- `testEditEditor`
- `testEditUnknownEditorReturns404`
- `testCreatePage`
- `testCreateEditor`
- `testDeleteEditor`
- `testDeleteUnknownEditorReturns404`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/EmissionControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexPageIsSecured`
- `testIndexWithAdminUser`
- `testEditEmissionWithNullRef`
- `testIndexCanFilterByCategoryWithEmptyTheme`
- `testIndexCanFilterByThemeWithEmptyCategory`
- `testIndexAcceptsEmptyCategoryAndThemeFilters`
- `testCreateEmission`
- `testCreateEmissionAssignsCurrentUserAndSetsRefWhenMissing`
- `testDeleteEmissionSoftDeletesEmission`
- `testShowEmissionWithCategory`
- `testShowEmissionWithoutCategory`
- `testSearchPageIsAccessible`
- `testSearchEmissionByTitle`
- `testSearchEmissionByInitial`
- `testSearchEmissionWithLastDiffusion`
- `testMarkCompletedSuccessfully`
- `testEditEmission`
- `testEditEmissionCanMarkPendingEmissionAsCompleted`
- `testEditEmissionRefusesInconsistentMp3References`
- `testEditEmissionCanDeleteThumbnail`
- `testEditEmissionAccessDeniedForUnrelatedUser`
- `testEditEmissionCanUploadAndProcessMp3`
- `testMarkCompletedDeniedForUserNotLinkedToEmission`
- `testMarkCompletedDeniedWithInvalidCsrfToken`
- `testDeleteEmissionWithInvalidCsrfToken`
- `testDeleteEmissionRedirectsToReturnTo`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/EvenementControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexRequiresAuthentication`
- `testUserWithoutEditorRoleCannotAccessIndex`
- `testEditorCanAccessIndex`
- `testIndexDisplaysEvents`
- `testCreatePage`
- `testCreateEvent`
- `testEditPage`
- `testEditEvent`
- `testEditAssignsCurrentUserWhenEventHasNoUser`
- `testEditCustomTypeStoresOtherType`
- `testEditUnknownEventReturns404`
- `testShowEvent`
- `testShowUnknownEventReturns404`
- `testSoftDeleteEvent`
- `testSoftDeleteRejectsInvalidCsrfToken`
- `testValidateEvent`
- `testValidateRejectsInvalidCsrfToken`
- `testUnvalidateEvent`
- `testUnvalidateRejectsInvalidCsrfToken`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testAnonymousUserCannotCreateManualDraft`
- `testRoleUserCannotCreateManualDraft`
- `testCreateManualReturnsBadRequestWhenParametersAreMissing`
- `testCreateManualReturnsNotFoundWhenEmissionDoesNotExist`
- `testCreateManualReturnsBadRequestForInvalidDate`
- `testCreateManualReturnsBadRequestForInvalidDraftType`
- `testCreateManualReturnsBadRequestForInvalidDuration`
- `testCreateManualReturnsBadRequestWhenTimeIsNotAlignedOnQuarterHour`
- `testDeleteReturnsBadRequestForInvalidJson`
- `testDeleteReturnsBadRequestWhenDraftIdIsMissing`
- `testDeleteReturnsBadRequestForInvalidDeleteMode`
- `testDeleteReturnsNotFoundWhenDraftDoesNotExist`
- `testDeleteRefusesRegularDraft`
- `testDeleteCanDeleteSingleManualDraft`
- `testMoveReturnsBadRequestWhenParametersAreMissing`
- `testMoveReturnsNotFoundWhenDraftDoesNotExist`
- `testMoveRefusesRegularDraft`
- `testMoveReturnsBadRequestForInvalidDate`
- `testCreateRebroadcastsReturnsBadRequestForInvalidJson`
- `testCreateRebroadcastsReturnsBadRequestWhenParametersAreMissing`
- `testCreateRebroadcastsReturnsNotFoundWhenParentDoesNotExist`
- `testCreateRebroadcastsRefusesRegularParent`
- `testCreateRebroadcastsRefusesRebroadcastAsParent`
- `testListRebroadcastsReturnsNotFoundForUnknownDraft`
- `testListRebroadcastsReturnsEmptyItemsWithoutGroup`
- `testSidebarGroupReturnsDistinctOccurrencesWithoutMutation`
- `testSidebarGroupDoesNotMergeUnrelatedRowsWithSameNumericId`
- `testSidebarGroupCanBeConsultedFromEveryDiffusionSource`
- `testSidebarDiffusionWithoutGroupReturnsOnlyItself`
- `testSidebarUnknownDiffusionReturnsJsonNotFound`
- `testSidebarKeepsDiffusionLinkedToDeletedDraftWithoutRestoringDraft`
- `testSidebarGroupPreservesAccessRestrictions`
- `testSidebarRenderedGridUsesTypedRouteAndReturnsTheWholeGroup`
- `testGroupReturnsNotFoundForUnknownDraft`
- `testGroupReturnsSingleDraftWithoutGroupKey`
- `testCreateManualCanCreateManualSpecialDraft`
- `testCreateManualRejectsValidatedWeekWithoutCreatingDraft`
- `testCreateManualAllowsUnpublishedHistoricalDiffusion`
- `testCreateManualAllowsPlacementWhenAnotherWeekIsValidated`
- `testListRebroadcastsReturnsOnlyRebroadcastsFromGroup`
- `testGroupReturnsAllDraftsFromSameGroup`
- `testDeleteFirstManualDiffusionDeletesEntireGroup`
- `testDeleteCanDeleteWholeManualGroup`
- `testDeleteSingleDraftRenumbersRemainingGroupChronologically`
- `testMoveCanMoveManualDraft`
- `testMoveRenumbersGroupChronologically`
- `testMoveManualRebroadcastRenumbersAlreadyPublishedDiffusion`
- `testDeleteManualRebroadcastRenumbersAlreadyPublishedDiffusion`
- `testMoveRegularGroupRebroadcastRenumbersPublishedDiffusion`
- `testCreateRebroadcastsCreatesAndRenumbersGroup`
- `testCreateRebroadcastsRejectsInvalidDate`
- `testCreateRebroadcastsRejectsStartOutsideQuarterHour`
- `testCreateRebroadcastsIgnoresEmptyAndNonStringValues`
- `testCreateRebroadcastsUsesExistingGroupAndContinuesNumbering`
- `testCreateRebroadcastsRenumbersWholeGroupChronologically`
- `testCreateManualLiveRejectsMissingParameters`
- `testCreateManualLiveRejectsUnknownCategory`
- `testCreateManualLiveRejectsInactiveCategory`
- `testCreateManualLiveRejectsSoftDeletedCategory`
- `testCreateManualLiveRejectsInvalidDate`
- `testCreateManualLiveRejectsStartOutsideQuarterHour`
- `testCreateManualLiveReturnsErrorWhenLiveEmissionCreationFails`
- `testCreateManualLiveCreatesDraftSuccessfully`
- `testCreateManualRejectsOverlapWithExistingManualDraft`
- `testCreateManualUsesEmissionDurationWhenDurationIsMissing`
- `testCreateManualRebroadcastDoesNotCreateAutomaticGroupKey`
- `testMoveRejectsOverlapWithAnotherManualDraft`
- `testMoveDoesNotConflictWithItself`
- `testCreateRebroadcastsRejectsOverlapWithExistingManualDraft`
- `testCreateManualLiveRejectsOverlapWithExistingManualDraft`
- `testCreateManualRejectsOverlapWithRegularProgramming`
- `testCreateManualAllowsPlacementOnCancelledRegularOccurrence`
- `testCreateManualAllowsPlacementOnRescheduledRegularOrigin`
- `testCreateManualRejectsPlacementOnRescheduledRegularDestination`
- `testCreateManualLiveRejectsOverlapWithRegularProgramming`
- `testMoveRejectsOverlapWithRegularProgramming`
- `testCreateRebroadcastsRejectsOverlapWithRegularProgramming`
- `testCreateManualTreatsRegularDraftWithoutSlotAsBlocking`
- `testCreateManualLiveUsesSixtyMinutesWhenEmissionDurationIsZero`
- `testMoveUsesFifteenMinutesWhenDraftDurationIsNullAndEmissionDurationIsZero`
- `testCreateRebroadcastsUsesFifteenMinutesWhenParentDurationIsNullAndEmissionDurationIsZero`
- `testDeleteRebroadcastsReturns400WhenGroupContainsNoRebroadcast`
- `testCreateRegularRebroadcastCreatesManualRebroadcastAfterRegularRanks`
- `testCreateRegularRebroadcastRefusesDateBeforeLastRegularEndsAt`
- `testCreateRegularRebroadcastRenumbersManualRebroadcastsChronologically`
- `testMoveRegularGroupManualRebroadcastRenumbersOnlyManualRebroadcastsChronologically`
- `testMoveRegularGroupManualRebroadcastRefusesDateBeforeLastRegularEndsAt`
- `testDeleteRegularGroupManualRebroadcastRenumbersOnlyRemainingManualRebroadcasts`
- `testDeleteRegularGroupFromManualRebroadcastDeletesOnlyManualRebroadcasts`
- `testDeleteSingleRegularGroupRebroadcastKeepsOtherExtraWithoutNewPendingAndRenumbers`
- `testDeleteLastManualExtraFromRegularGroupHonorsAdditionalOption`
- `testDeleteSingleManualRebroadcastFromManualGroupReturnsItToPendingPool`
- `testDeleteSingleRebroadcastDoesNotDuplicateExistingPending`
- `testDeleteSingleRebroadcastDoesNotRecreateDismissedPending`
- `testDeleteSingleRebroadcastPrioritizesDismissedOverActivePending`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/GrilleControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testCandidatesReturns400WhenParametersAreMissing`
- `testCandidatesReturns404WhenSlotDoesNotExist`
- `testCandidatesReturns400WhenDateIsInvalid`
- `testCandidatesReturnsEmptyItemsWhenSlotHasNoCategory`
- `testCandidatesReturns400WhenBroadcastRankIsInvalid`
- `testCandidatesReturnsEmptyItemsWhenCategoryIsInactive`
- `testCandidatesReturnsRegularCandidatesAndFiltersAlreadyDiffusedEmissions`
- `testCandidatesUsesOverrideCategoryAndSearch`
- `testCandidatesDoesNotDuplicateCurrentAutoGeneratedEmission`
- `testSpecialCandidatesReturns400WithoutCategoryId`
- `testSpecialCandidatesReturns404WhenCategoryDoesNotExist`
- `testSpecialCandidatesReturnsRegularCandidates`
- `testSpecialCandidatesReturnsSixLatestPublishedDiffusionsWithGroups`
- `testSpecialCandidatesReturnsNonRegularCandidates`
- `testSpecialCandidatesReturnsEmptyHistoryForNeverPublishedEmission`
- `testSpecialCandidatesIncludesPublishedDiffusionWithoutAssignmentGroupKey`
- `testIndexCurrentRendersGrid`
- `testIndexRendersGridForSpecifiedWeek`
- `testIndexThrows404ForInvalidDate`
- `testPrintWeekThrows404ForInvalidDate`
- `testPrintWeekRedirectsWhenGridIsNotValidated`
- `testPrintWeekRendersValidatedGrid`
- `testPrintAnnouncementsThrows404ForInvalidDate`
- `testPrintAnnouncementsRedirectsWhenGridIsNotValidated`
- `testPrintAnnouncementsRendersValidatedWeek`
- `testPublishWeekRejectsInvalidCsrfToken`
- `testPublishWeekThrows404ForInvalidDate`
- `testUnpublishWeekRejectsInvalidCsrfToken`
- `testUnpublishWeekThrows404ForInvalidDate`
- `testIndexUsesPreviousTuesdayWhenRequestedDateIsMonday`
- `testPrintWeekUsesPreviousTuesdayWhenRequestedDateIsMonday`
- `testPrintAnnouncementsUsesPreviousTuesdayWhenRequestedDateIsMonday`
- `testAssignReturns400WhenParametersAreMissing`
- `testAssignReturns404WhenSlotOrEmissionIsInvalid`
- `testAssignReturns400WhenDateIsInvalid`
- `testAssignReturns400WhenServiceThrows`
- `testAssignReturnsSuccessfulAssignment`
- `testCreateLiveReturns400WhenParametersAreMissing`
- `testCreateLiveReturns404ForInvalidSlot`
- `testCreateLiveReturns400WhenDateIsInvalid`
- `testCreateLiveReturns409WhenLiveEmissionAlreadyExists`
- `testCreateLiveReturns500WhenCreationFails`
- `testCreateLiveReturnsSuccess`
- `testRemoveReturns400WhenParametersAreMissing`
- `testRemoveReturns404ForInvalidSlot`
- `testRemoveReturns400WhenDateIsInvalid`
- `testRemoveReturns400WhenServiceThrows`
- `testRemoveReturnsSuccess`
- `testRescheduleWeekReturns400ForInvalidParameters`
- `testRescheduleWeekReturns404ForInvalidSlot`
- `testRescheduleWeekReturns400WhenDateIsInvalid`
- `testRescheduleWeekReturns400WhenOccurrenceDoesNotExist`
- `testRescheduleWeekCreatesArbitration`
- `testRescheduleWeekReturns400WhenRuleIsMissing`
- `testRescheduleWeekCancelsLinkedRebroadcasts`
- `testRescheduleWeekMovesLinkedRebroadcastsToPreviousWeek`
- `testRescheduleCustomReturns400WhenParametersAreMissing`
- `testRescheduleCustomReturns400ForInvalidStrategy`
- `testRescheduleCustomRequiresTargetsForCustomStrategy`
- `testRescheduleCustomRejectsInvalidTargetJson`
- `testRescheduleCustomRejectsNonQuarterHour`
- `testRescheduleCustomCreatesArbitration`
- `testRescheduleCustomReturns400WhenRuleIsMissing`
- `testRescheduleCustomMovesLinkedRebroadcasts`
- `testRescheduleCustomCancelsLinkedRebroadcasts`
- `testRescheduleCustomUsesTargetForLinkedRebroadcast`
- `testCancelOccurrenceReturns400WhenParametersAreMissing`
- `testCancelOccurrenceReturns404ForInvalidSlot`
- `testCancelOccurrenceReturns400WhenOccurrenceDoesNotExist`
- `testCancelOccurrenceCreatesArbitration`
- `testCancelOccurrenceReturns400WhenDateIsInvalid`
- `testCancelOccurrenceReturns400WhenRuleIsMissing`
- `testCancelOccurrenceCancelsLinkedRebroadcasts`
- `testGotoWeekRedirectsToCurrentWeekWithoutDate`
- `testGotoWeekRedirectsToCurrentWeekForInvalidDate`
- `testGotoWeekRedirectsToRadioWeek`
- `testClearRescheduleReturns400WhenParametersAreMissing`
- `testClearRescheduleReturns404WhenArbitrationDoesNotExist`
- `testClearRescheduleRemovesArbitration`
- `testClearRescheduleReturns404ForInvalidSlot`
- `testClearRescheduleReturns400WhenDateIsInvalid`
- `testClearRescheduleRemovesWholeArbitrationGroup`
- `testRestoreOccurrenceReturns400WhenParametersAreMissing`
- `testRestoreOccurrenceReturns404WhenArbitrationDoesNotExist`
- `testRestoreOccurrenceRemovesArbitration`
- `testRestoreOccurrenceReturns404ForInvalidSlot`
- `testRestoreOccurrenceReturns400WhenDateIsInvalid`
- `testRestoreOccurrenceRemovesWholeArbitrationGroup`
- `testLinkedRebroadcastsReturns400WhenParametersAreMissing`
- `testLinkedRebroadcastsReturns404ForInvalidSlot`
- `testLinkedRebroadcastsReturnsEmptyForNonFirstBroadcast`
- `testLinkedRebroadcastsReturns400WhenOccurrenceDoesNotExist`
- `testLinkedRebroadcastsReturns400WhenDateIsInvalid`
- `testLinkedRebroadcastsReturns400WhenRuleIsMissing`
- `testLinkedRebroadcastsReturnsLinkedItems`
- `testGetRadioWeekStartForEveryDayOfWeek`
- `testRadioDayIndexFromDayOfWeek`
- `testBuildStartsAtForLinkedSlotUsesSlotTime`
- `testComputeStartsAtFromAnchorUsesSlotTime`
- `testOccurrenceExistsForSlotReturnsTrue`
- `testOccurrenceExistsForSlotReturnsFalse`
- `testPublicationActionsReportCountsAndRedirectToNormalizedWeek`
- `testPublicationActionsDisplayBusinessErrorWithoutWriting`
- `testValidatedGridPassesUnpublicationAvailabilityAndWeekDaysToView`
- `testCustomRescheduleSkipsInvalidLinkedTargetAndPreservesPrimaryChange`
- `testCalendarActionsDoNotChangeNonexistentLinkedOccurrences`
- `testCustomRescheduleRejectsInvalidSlotDateOrMissingOccurrence`
- `testResolveDurationMinutesUsesSlotDurationFirst`
- `testResolveDurationMinutesFallsBackToEmissionDuration`
- `testResolveDurationMinutesFallsBackToFifteenMinutes`
- `testPrintTemplateDoesNotRenderAdministrativeGhosts`
- `testPrintTemplateDoesNotRenderCancelledRegularOccurrence`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridConflictDetector.php](../../sitezinzine/src/Service/GridConflictDetector.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)
- [sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php](../../sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php](../../sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/InviteOldAnimateurControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexPassesNormalizedFiltersAndResultsToTemplate`
- `testIndexAcceptsEmptyResults`
- `testShowPassesPaginationAndNormalizedInitialToRepository`
- `testGetDisplaysFormWithoutWriting`
- `testValidFormSavesValuesAndRedirects`
- `testInvalidFormDoesNotWriteAndDisplaysErrors`
- `testRemoveDeletesRequestedGuestAndRedirectsWithFlash`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php](../../sitezinzine/src/Controller/Admin/InviteOldAnimateurController.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/PageControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexDisplaysRepositoryResults`
- `testCreatePersistsOnlyAValidSubmission`
- `testEditControlsImageRemovalAndTimestamp`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/PageController.php](../../sitezinzine/src/Controller/Admin/PageController.php)
- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)
- [sitezinzine/src/Form/PageType.php](../../sitezinzine/src/Form/PageType.php)
- [sitezinzine/src/Repository/PageRepository.php](../../sitezinzine/src/Repository/PageRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php)

**Rôle :**

Scénarios HTTP Symfony avec fixtures et base de test.

**Fonctionnalités principales :**

- `testDuplicatePendingRebroadcastCreatesIndependentPendingRebroadcast`
- `testDuplicateRegularPendingNeverCreatesSecondProposal`
- `testDuplicatePendingRebroadcastReturnsNotFoundWhenPendingDoesNotExist`
- `testDeletePendingRebroadcastReturnsNotFoundWhenPendingDoesNotExist`
- `testPlacePendingRebroadcastCreatesManualRebroadcastAndRemovesOnlyPlacedPending`
- `testPlacePendingRebroadcastRefusesDateBeforeLastRegularEndsAt`
- `testPlacePendingRebroadcastRefusesStartOutsideQuarterHour`
- `testPlacePendingRebroadcastRefusesOverlapWithExistingDraft`
- `testPlacePendingRebroadcastRenumbersExistingManualRebroadcastsChronologically`
- `testPlacePendingRebroadcastRefusesOverlapWithRegularProgramming`
- `testPlacePendingRebroadcastRefusesWhenRegularGroupNoLongerExists`
- `testPlacePendingRebroadcastUsesFifteenMinutesWhenEmissionDurationIsZero`
- `testIndexOnlyIncludesPendingEmissionPassagesWhenRegularGroupIsReassigned`
- `testIndexIncludesCurrentDraftLinkedToAnotherEmissionUnpublishedDiffusion`
- `testIndexIncludesUnpublishedDiffusionsInGroupHistory`
- `testIndexIncludesFutureDraftsWithoutDuplicatingLinkedDiffusions`
- `testIndexUsesRescheduledDraftDateForUnpublishedLinkedDiffusionWithoutDuplicate`
- `testIndexIncludesRecentNonRegularEmissionsWithoutCreatingPending`
- `testRecentNonRegularEmissionLeavesPoolAfterManualSpecialPlacement`
- `testIndexKeepsPublishedDiffusionDateWhenLinkedDraftHasDifferentSchedule`
- `testDeletePendingRebroadcastDismissesOnlySelectedOccurrence`
- `testDismissedPendingIsHiddenFromPoolButRemainsInDatabase`
- `testPlaceDismissedPendingRebroadcastIsRefusedWithoutCreatingDraft`
- `testFirstManualSpecialPlacementCreatesPendingBeforePublication`
- `testManualSpecialPlacementCreatesPendingForOlderNonRegularEmissionWithoutDiffusion`
- `testTwoManualSpecialPlacementsCreateIndependentPendingRebroadcasts`
- `testDeletingFirstManualDiffusionAlsoDeletesRebroadcastsAndPending`
- `testPlaceManualGroupPendingReservesUnpublishedLinkedRebroadcastRank`
- `testPlaceManualGroupPendingStartsRebroadcastAtRankTwo`
- `testPlaceManualGroupPendingRenumbersRebroadcastsChronologically`
- `testIndexIncludesActiveRegularAndManualPendingRebroadcastsButExcludesDismissed`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/ProfileControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testEditDoesNotResendConfirmationForUnchangedOrPendingEmail`
- `testEditStoresNewEmailAsPendingAndKeepsCurrentEmailVerified`
- `testEditDoesNotWriteOrSendForUnsubmittedOrInvalidForm`
- `testVerifyValidatesExactPendingEmailBeforePromotingIt`
- `testVerifyRejectsRequestWhenNoEmailIsPending`
- `testVerifyRejectsInsufficientAuthentication`
- `testFailedVerificationDoesNotPromoteEmail`
- `testChangePasswordDisplaysForm`
- `testChangePasswordDoesNothingForInvalidForm`
- `testChangePasswordRejectsIncorrectCurrentPassword`
- `testChangePasswordHashesNewPasswordAndKeepsUserLoggedIn`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/ChangePasswordType.php](../../sitezinzine/src/Form/ChangePasswordType.php)
- [sitezinzine/src/Form/ProfileType.php](../../sitezinzine/src/Form/ProfileType.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexUsesNonDeletedRules`
- `testIndexMarksInactiveRuleWithStructuralConflict`
- `testCreateAssignsNextNumberOnlyWhenNotProvided`
- `testCreateDoesNotPersistAnUnsubmittedInvalidOrUncategorizedRule`
- `testEditSynchronizesOnlyValidForm`
- `testEditWithConflictSavesChangesAndDisablesActiveRule`
- `testEditWithoutConflictDoesNotReactivateInactiveRule`
- `testEditRefusesDeletedRule`
- `testActivateReactivatesInactiveRuleWithoutConflict`
- `testActivateRefusesRuleWithStructuralConflict`
- `testActivateRefusesInvalidCsrf`
- `testActivateRefusesDeletedRule`
- `testActivateDoesNothingWhenRuleIsAlreadyActive`
- `testDeleteSoftDeletesAndInvalidatesOnlyWithValidCsrf`
- `testDeactivateDeactivatesAndInvalidatesActiveRule`
- `testDeactivateRefusesInvalidCsrf`
- `testDeactivateDoesNothingWhenRuleIsAlreadyInactive`
- `testDeactivateRefusesDeletedRule`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationInterface.php](../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexDisplaysSlotsForRequestedRule`
- `testActionsRejectMissingOrDeletedParentRule`
- `testEditAndDeleteRejectSlotsFromAnotherRule`
- `testEditRedirectsForDeletedSlotWithoutWriting`
- `testCreateAndEditRespectFormState`
- `testInvalidSchedulingAddsFieldErrorsAndDoesNotSave`
- `testEditNormalizesFieldsForSelectedRecurrence`
- `testCreateWithConflictSavesSlotAndDisablesRule`
- `testEditWithConflictSavesChangesAndDisablesRule`
- `testEditWithoutConflictDoesNotReactivateInactiveRule`
- `testDeleteChecksCsrfAndAvoidsDeletingTwice`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Form/ProgrammationRuleSlotType.php](../../sitezinzine/src/Form/ProgrammationRuleSlotType.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationInterface.php](../../sitezinzine/src/Service/ProgrammationRuleMutationInterface.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/ThemeControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexDisplaysThemes`
- `testShowPaginatesAndNormalizesInitial`
- `testFormWritesAndUpdatesDateOnlyWhenValid`
- `testRemoveDeletesTheRequestedTheme`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/ThemeController.php](../../sitezinzine/src/Controller/Admin/ThemeController.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Form/ThemeType.php](../../sitezinzine/src/Form/ThemeType.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/TinyMCEControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testMissingFileReturns400`
- `testOversizedImageIsRejectedWithoutMovingIt`
- `testMimeTypeIsCheckedInsteadOfTrustingExtension`
- `testImageIsMovedToUploadDirectoryWithSafeUniqueName`
- `testMoveFailureReturns500WithoutExposingException`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/TinyMCEController.php](../../sitezinzine/src/Controller/Admin/TinyMCEController.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/Admin/UserControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexRestrictsAndNormalizesSorting`
- `testEditFlushesOnlyAValidRolesForm`
- `testDeleteRequiresTokenForThisUser`
- `testApproveVerifiedUser`
- `testApproveRefusesUnverifiedUser`
- `testApproveAlreadyApprovedUserDoesNothing`
- `testApproveRejectsInvalidCsrfToken`
- `testAdminCannotRemoveSuperAdminRoleFromExistingSuperAdmin`
- `testAdminCannotAddSuperAdminRoleToUser`
- `testSuperAdminCanRemoveSuperAdminRoleFromAnotherUser`
- `testSuperAdminCannotRemoveOwnSuperAdminRole`

**Dépend principalement de :**

- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/UserRolesType.php](../../sitezinzine/src/Form/UserRolesType.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/AnnonceControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndexPaginatesUpcomingAnnouncements`
- `testCreateRequiresValidFormAndAlwaysAwaitsModeration`
- `testShowPassesAnnouncementToTemplate`

**Dépend principalement de :**

- [sitezinzine/src/Controller/AnnonceController.php](../../sitezinzine/src/Controller/AnnonceController.php)
- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)
- [sitezinzine/src/Form/AnnonceType.php](../../sitezinzine/src/Form/AnnonceType.php)
- [sitezinzine/src/Repository/AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/CategoriesShowsControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testShowPaginatesOnlyRequestedCategory`
- `testMissingCategoryStopsBeforeQueryingEmissions`

**Dépend principalement de :**

- [sitezinzine/src/Controller/CategoriesShowsController.php](../../sitezinzine/src/Controller/CategoriesShowsController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/EmissionShowControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testShowSelectsRelatedThemesAndLatestDiffusions`
- `testSearchIgnoresInvalidCriteriaAndEnrichesResults`
- `testEmptySearchResultsRenderNormally`

**Dépend principalement de :**

- [sitezinzine/src/Controller/EmissionShowController.php](../../sitezinzine/src/Controller/EmissionShowController.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/HomeControllerActionTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testInfosRendersEmptyFeedWithoutNetworkAccess`

**Dépend principalement de :**

- [sitezinzine/src/Controller/HomeController.php](../../sitezinzine/src/Controller/HomeController.php)
- [sitezinzine/src/Service/InfosSoirRssService.php](../../sitezinzine/src/Service/InfosSoirRssService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/HomeControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testIndex`
- `testShowEvenement`
- `testRadio`
- `testProgramme`
- `testInfos`
- `testZone`
- `testAide`
- `testAmis`
- `testMentions`
- `testContacts`
- `testDon`
- `testNewsletter`
- `testStaticPageReturns404WhenPageDoesNotExist`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/RegistrationControllerActionTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testInvalidRegistrationDoesNotPersistOrSendEmail`
- `testVerificationWithoutUserIdStopsBeforeValidatingLink`

**Dépend principalement de :**

- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)
- [sitezinzine/src/Form/RegistrationFormType.php](../../sitezinzine/src/Form/RegistrationFormType.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/RegistrationControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testRegisterPageIsAccessible`
- `testSuccessfulRegistrationFlow`
- `testEmailVerificationWithoutUserIdReturnsNotFound`
- `testEmailVerificationWithUnknownUserReturnsNotFound`
- `testEmailVerificationFailsGracefully`
- `testEmailVerificationSucceeds`
- `testResendVerificationPageIsAccessible`
- `testLoginPageContainsResendVerificationLink`
- `testUnverifiedUserCanRequestNewVerificationEmail`
- `testVerifiedUserDoesNotReceiveAnotherVerificationEmail`
- `testUnknownUserGetsSameNeutralResponseWithoutSendingEmail`
- `testInvalidCsrfTokenDoesNotSendVerificationEmail`
- `testResendVerificationEmailIsRateLimited`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/ResetPasswordControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testRequestDoesNotRevealWhetherEmailExists`
- `testInvalidOrExpiredTokenCannotChangePassword`
- `testResetOnlyConsumesTokenAfterValidMatchingPasswords`

**Dépend principalement de :**

- [sitezinzine/src/Controller/ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)
- [sitezinzine/src/Entity/PasswordResetToken.php](../../sitezinzine/src/Entity/PasswordResetToken.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/ForgotPasswordRequestType.php](../../sitezinzine/src/Form/ForgotPasswordRequestType.php)
- [sitezinzine/src/Form/ResetPasswordType.php](../../sitezinzine/src/Form/ResetPasswordType.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/SecurityControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testLoginPreservesAuthenticationFeedbackAndDisablesCaching`
- `testAccessDeniedDisplaysCurrentUserAndRequiredRole`

**Dépend principalement de :**

- [sitezinzine/src/Controller/SecurityController.php](../../sitezinzine/src/Controller/SecurityController.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Controller/TinyMCEPublicControllerTest.php

**Rôle :** Vérifie les actions/réponses du contrôleur selon son dispositif de test.

**Fonctionnalités principales :**

- `testMissingFileReturns400`
- `testMimeTypeIsCheckedInsteadOfTrustingExtension`
- `testImageIsMovedToUploadDirectoryWithSafeUniqueName`
- `testMoveFailureReturns500WithoutExposingException`

**Dépend principalement de :**

- [sitezinzine/src/Controller/TinyMCEPublicController.php](../../sitezinzine/src/Controller/TinyMCEPublicController.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/AnnonceTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testGettersAndSetters`
- `testNullableBooleanStates`
- `testThumbnailIsTrimmed`
- `testThumbnailCanBeNull`
- `testSetThumbnailFileSetsUpdateAt`
- `testSetThumbnailFileNullDoesNotSetUpdateAt`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/CategorieTagImageTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testGettersAndSetters`
- `testNullableFields`
- `testSetImageFileUpdatesUpdatedAt`
- `testSetNullImageFileDoesNotChangeUpdatedAt`
- `testToStringUsesCategoryTitleAndYear`
- `testToStringWithoutCategoryUsesFallback`
- `testYearBelowMinimumIsInvalid`
- `testYearAboveMaximumIsInvalid`
- `testValidYearHasNoViolation`

**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/CategorieTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testGettersAndSetters`
- `testEditeurCanBeNull`
- `testThumbnailCanBeNull`
- `testSetThumbnailFileSetsUpdatedAt`
- `testSetThumbnailFileNullDoesNotSetUpdatedAt`
- `testSlugIsTrimmedAndUppercased`
- `testEmptySlugBecomesNull`
- `testActiveAndSoftDeleteStates`
- `testAddEmissionSetsOwningSide`
- `testAddingSameEmissionTwiceDoesNotDuplicateIt`
- `testRemoveEmissionClearsOwningSide`
- `testRemoveEmissionDoesNotClearAnotherCategorie`
- `testAddAndRemoveUsers`
- `testAddingSameUserTwiceDoesNotDuplicateIt`
- `testAddAndRemoveInviteOldAnimateur`
- `testAddingSameInviteTwiceDoesNotDuplicateIt`
- `testAddTagImageSetsOwningSide`
- `testAddingSameTagImageTwiceDoesNotDuplicateIt`
- `testRemoveTagImageClearsOwningSide`
- `testValidationPassesWithUser`
- `testValidationPassesWithFormerAnimator`
- `testValidationFailsWithoutOwner`
- `testNonFormerInviteDoesNotSatisfyValidation`

**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/DiffusionDraftTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testSetEmission`
- `testSetSlotAndHasSlot`
- `testSetHoraireDiffusion`
- `testHoraireDiffusionCannotEqualEndsAt`
- `testHoraireDiffusionCannotBeAfterEndsAt`
- `testSetNombreDiffusion`
- `testNombreDiffusionCannotBeZero`
- `testNombreDiffusionCannotBeNegative`
- `testAllowedDraftTypes`
- `testRegularDraftType`
- `testManualRebroadcastDraftType`
- `testManualSpecialDraftType`
- `testManualLiveDraftType`
- `testInvalidDraftTypeIsRejected`
- `testSetDurationMinutes`
- `testDurationMinutesCanBeNull`
- `testDurationMinutesCannotBeZero`
- `testEffectiveDurationUsesDraftDurationFirst`
- `testEffectiveDurationFallsBackToEmissionDuration`
- `testEffectiveDurationIsNullWithoutDurationOrEmission`
- `testSetEndsAt`
- `testEndsAtCannotEqualStart`
- `testEndsAtCannotBeBeforeStart`
- `testComputeEndsAtFromDuration`
- `testComputeEndsAtRejectsInvalidDuration`
- `testComputeEndsAtRequiresStart`
- `testSetSchedule`
- `testSetScheduleRejectsInvalidDuration`
- `testGetRuleWithoutSlotReturnsNull`
- `testGetRuleReturnsSlotRule`
- `testAssignmentGroupKey`
- `testCreatedAtCanBeSetExplicitly`
- `testUpdatedAtCanBeSetExplicitly`
- `testMutatingMethodTouchesUpdatedAt`
- `testAllowedPublicationStatuses`
- `testPublicationStatuses`
- `testInvalidPublicationStatusIsRejected`
- `testPublishedAtCanBeSetAndCleared`
- `testPublishedDiffusionCanBeSetAndCleared`
- `testMarkAsPublishedWithExplicitDate`
- `testMarkAsPublishedGeneratesPublicationDate`
- `testSetDeletedAtAndClearIt`
- `testSoftDelete`
- `testRestore`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/DiffusionTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testSetEmission`
- `testSetHoraireDiffusion`
- `testSetHoraireDiffusionRejectsStartEqualToEndsAt`
- `testSetHoraireDiffusionRejectsStartAfterEndsAt`
- `testSetNombreDiffusion`
- `testNombreDiffusionCanBeZero`
- `testNegativeNombreDiffusionIsRejected`
- `testSetDurationMinutes`
- `testDurationMinutesCanBeNull`
- `testDurationMinutesCannotBeZero`
- `testDurationMinutesCannotBeNegative`
- `testSetEndsAt`
- `testEndsAtCanBeNull`
- `testEndsAtCannotEqualStart`
- `testEndsAtCannotBeBeforeStart`
- `testSetSchedule`
- `testSetScheduleAcceptsImmutableStart`
- `testSetScheduleRejectsInvalidDuration`
- `testAssignmentGroupKey`
- `testCreatedAtCanBeSetExplicitly`
- `testUpdatedAtCanBeSetExplicitly`
- `testMutatingMethodsTouchUpdatedAt`
- `testAllowedPublicationStatuses`
- `testSetPublicationStatusToUnpublished`
- `testSetPublicationStatusToPublished`
- `testInvalidPublicationStatusIsRejected`
- `testMarkAsUnpublished`
- `testMarkAsPublished`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/EditeurTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testGettersAndSetters`
- `testMailAndPhoneCanBeNull`
- `testToStringReturnsName`
- `testAddEmissionSetsOwningSide`
- `testAddingSameEmissionTwiceDoesNotDuplicateIt`
- `testRemoveEmissionClearsOwningSide`
- `testRemoveEmissionDoesNotClearAnotherEditeur`
- `testRemovingUnknownEmissionDoesNothing`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/EmissionTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testBasicSettersAndGetters`
- `testNullableSetters`
- `testThumbnailIsTrimmed`
- `testSetThumbnailFileUpdatesUpdatedAt`
- `testSetThumbnailFileToNullDoesNotUpdateUpdatedAt`
- `testSetThumbnailFileMp3UpdatesUpdatedAt`
- `testSetThumbnailFileMp3ToNullDoesNotUpdateUpdatedAt`
- `testSimpleRelations`
- `testAddAndRemoveUsers`
- `testAddingSameUserTwiceDoesNotDuplicateIt`
- `testLegacyGetUserReturnsFirstUser`
- `testLegacySetUserReplacesExistingUsers`
- `testLegacySetUserNullClearsUsers`
- `testAddAndRemoveInviteOldAnimateur`
- `testAddingSameInviteOldAnimateurTwiceDoesNotDuplicateIt`
- `testAutoGeneratedState`
- `testPendingCompletionState`
- `testLiveState`
- `testMarkAsAutoGeneratedSetsExpectedStates`
- `testMarkAsCompletedOnlyClearsPendingCompletion`
- `testAddDiffusionSetsEmission`
- `testAddingSameDiffusionTwiceDoesNotDuplicateIt`
- `testRemoveDiffusionClearsOwningSide`
- `testRemoveDiffusionDoesNotClearDifferentOwningSide`
- `testDerniereDiffusionReturnsLatestDate`
- `testDerniereDiffusionIgnoresNullDates`
- `testLastAndNextDiffusion`
- `testAutoGeneratedSlotAndStartsAt`
- `testSoftDeleteAndRestore`
- `testValidationPassesWhenEmissionHasUser`
- `testValidationPassesWhenEmissionHasFormerHost`
- `testValidationAddsViolationsWithoutUserOrFormerHost`
- `testNonFormerInviteDoesNotSatisfyValidation`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/EvenementTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testGettersAndSetters`
- `testNullableBooleanStates`
- `testUserCanBeNull`
- `testThumbnailIsTrimmed`
- `testThumbnailCanBeNull`
- `testSetThumbnailFileSetsUpdateAt`
- `testSetThumbnailFileNullDoesNotSetUpdateAt`
- `testValidEvenement`
- `testTitreIsRequired`
- `testTitreTooLong`
- `testOrganisateurTooLong`
- `testVilleTooLong`
- `testAdresseTooLong`
- `testHoraireTooLong`
- `testPrixTooLong`
- `testContactTooLong`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/GridSlotArbitrationTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testBasicGettersAndSetters`
- `testNullableFieldsCanBeCleared`
- `testAllTypesCanBeSet`
- `testAllStatusesCanBeSet`
- `testAllActionsCanBeSet`
- `testPreviousWeekIsRescheduleAction`
- `testNextWeekIsRescheduleAction`
- `testCustomIsRescheduleAction`
- `testKeepIsNotRescheduleAction`
- `testReplaceIsNotRescheduleAction`
- `testCancelAction`
- `testMarkResolved`
- `testMarkPendingClearsResolvedAt`
- `testMarkCancelledClearsResolvedAt`
- `testPendingAndResolvedAreActiveDecisions`
- `testCancelledIsNotActiveDecision`
- `testTouchUpdatesUpdatedAt`
- `testMarkResolvedTouchesUpdatedAt`
- `testMarkPendingTouchesUpdatedAt`
- `testMarkCancelledTouchesUpdatedAt`

**Dépend principalement de :**

- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/InviteOldAnimateurTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testGettersAndSetters`
- `testNullableFields`
- `testToStringWithFirstAndLastName`
- `testToStringWithFirstNameOnly`
- `testToStringWithLastNameOnly`
- `testAddEmissionUpdatesBothSides`
- `testAddingSameEmissionTwiceDoesNotDuplicateIt`
- `testRemoveEmissionUpdatesBothSides`
- `testRemovingUnknownEmissionDoesNothing`
- `testAddCategoryUpdatesBothSides`
- `testAddingSameCategoryTwiceDoesNotDuplicateIt`
- `testRemoveCategoryUpdatesBothSides`
- `testRemovingUnknownCategoryDoesNothing`
- `testFirstNameIsRequired`
- `testWhitespaceOnlyFirstNameIsInvalid`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/PageTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testBasicGettersAndSetters`
- `testNullableImageName`
- `testDeleteMainImageCanBeTrueFalseOrNull`
- `testToStringUsesTitleFirst`
- `testToStringFallsBackToSlug`
- `testSetMainImageFileUpdatesUpdatedAt`
- `testSettingNullImageFileDoesNotChangeUpdatedAt`
- `testSlugIsRequired`
- `testTitleIsRequired`
- `testContentIsRequired`
- `testValidRequiredFieldsHaveNoViolations`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/PasswordResetTokenTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testConstructorInitializesValues`
- `testFutureTokenIsNotExpired`
- `testPastTokenIsExpired`
- `testTokenExpiringNowIsExpired`

**Dépend principalement de :**

- [sitezinzine/src/Entity/PasswordResetToken.php](../../sitezinzine/src/Entity/PasswordResetToken.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/PendingRebroadcastTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Entity/PendingRebroadcastTest.php)

**Rôle :**

Scénarios du composant ; voir les méthodes et collaborateurs ci-dessous.

**Fonctionnalités principales :**

- `testNewPendingRebroadcastHasCreationDate`
- `testEmissionCanBeAssigned`
- `testAssignmentGroupKeyCanBeAssigned`
- `testNewPendingRebroadcastIsPendingByDefault`
- `testPendingRebroadcastCanBeDismissed`
- `testDismissedPendingRebroadcastCanBeRestored`
- `testDismissingPendingRebroadcastTwiceIsIdempotent`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/ProgrammationRuleSlotTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testBasicGettersAndSetters`
- `testNullableFieldsCanBeCleared`
- `testDayOfWeekAcceptsValuesFromOneToSeven`
- `testDayOfWeekRejectsValueBelowOne`
- `testDayOfWeekRejectsValueAboveSeven`
- `testDurationMustBeGreaterThanZero`
- `testNegativeDurationIsRejected`
- `testBroadcastRankAcceptsOneToFour`
- `testInvalidBroadcastRankIsRejected`
- `testNegativeWeekOffsetIsRejected`
- `testWeekOffsetAcceptsZeroAndPositiveValues`
- `testWeeklyRecurrenceResetsMonthlyFields`
- `testMonthlyRecurrenceClearsWeekParity`
- `testInvalidRecurrenceTypeIsRejected`
- `testMonthlyOccurrenceAcceptsAllowedValues`
- `testInvalidMonthlyOccurrenceIsRejected`
- `testMonthIntervalMustBeAtLeastOne`
- `testWeekParityAcceptsEvenOddAndNull`
- `testInvalidWeekParityIsRejected`
- `testWeekParityLabels`
- `testMonthIntervalLabels`
- `testBroadcastLabels`
- `testWeekOffsetLabels`
- `testRecurrenceLabels`
- `testMonthlyOccurrenceLabels`
- `testDayLabels`
- `testEndTimeIsCalculatedFromStartAndDuration`
- `testEndTimeIsNullWithoutStartTime`
- `testEndTimeIsNullWithoutDuration`
- `testToStringUsesCurrentValues`
- `testSetDeletedAtDisablesSlot`
- `testClearingDeletedAtDoesNotReactivateAutomatically`
- `testSoftDelete`
- `testRestore`
- `testCreatedAtCanBeSetExplicitly`
- `testUpdatedAtCanBeSetExplicitly`
- `testMutatingMethodTouchesUpdatedAt`

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/ProgrammationRuleTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testDisplayNameUsesCategoryAndRuleNumber`
- `testBasicGettersAndSetters`
- `testNullableFieldsCanBeCleared`
- `testSetDeletedAtDisablesRule`
- `testClearingDeletedAtDoesNotReactivateRuleAutomatically`
- `testCreatedAtCanBeSetExplicitly`
- `testUpdatedAtCanBeSetExplicitly`
- `testMutatingMethodTouchesUpdatedAt`
- `testAddSlotMaintainsOwningSide`
- `testAddSlotDoesNotDuplicateSlot`
- `testRemoveSlotClearsOwningSide`
- `testRemoveSlotDoesNotClearDifferentRule`
- `testRemovingUnknownSlotDoesNothing`
- `testSoftDeleteRule`
- `testSoftDeleteAlsoDeletesActiveSlots`
- `testRestoreRule`
- `testCurrentlyValidWithoutDates`
- `testInactiveRuleIsNotCurrentlyValid`
- `testDeletedRuleIsNotCurrentlyValid`
- `testDateBeforeValidFromIsNotValid`
- `testValidFromDateIsInclusive`
- `testDateAfterValidUntilIsNotValid`
- `testValidUntilDateIsInclusive`
- `testDateInsideValidityRangeIsValid`
- `testActiveSlotsCountIgnoresDeletedSlots`
- `testAdditionalRebroadcastCanBeEnabledAndDisabled`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/SiteImageTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Entity/SiteImageTest.php)

**Rôle :** Scénarios de test présents, énumérés ci-dessous.

**Fonctionnalités principales :**

- `testGettersAndSettersStoreSiteImageData`
- `testSettingThumbnailFileUpdatesModificationDate`
- `testSettingNullThumbnailFileDoesNotChangeModificationDate`
- `testDescriptionAndThumbnailMayBeNull`
- `testKeyAndLabelCannotBeBlank`
- `testKeyCannotExceedMaximumLength`
- `testLabelCannotExceedMaximumLength`
- `testStringRepresentation`

**Dépend principalement de :**

- [sitezinzine/src/Entity/SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

- Voir [couverture](domains/infrastructure-tests.md#organisation-des-tests) ; assertions ne valent pas résultat d’exécution.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/ThemeTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testGettersAndSetters`
- `testNullableFields`
- `testAddEmissionSetsOwningSide`
- `testAddingSameEmissionTwiceDoesNotDuplicateIt`
- `testRemoveEmissionClearsOwningSide`
- `testRemoveEmissionDoesNotClearAnotherTheme`
- `testRemovingUnknownEmissionDoesNothing`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Entity/UserTest.php

**Rôle :** Vérifie les invariants et transitions de l’entité.

**Fonctionnalités principales :**

- `testInitialValues`
- `testBasicGettersAndSetters`
- `testRolesAlwaysContainRoleUser`
- `testVerifiedUserGetsRoleVerified`
- `testUnverifiedUserDoesNotGetRoleVerified`
- `testRolesAreUnique`
- `testPseudoIsTrimmed`
- `testPseudoCanBeNull`
- `testDisplayNameUsesPseudoWhenAvailable`
- `testDisplayNameFallsBackToUsername`
- `testPendingEmailIsTrimmed`
- `testPendingEmailCanBeNull`
- `testAddEmissionUpdatesBothSides`
- `testAddingSameEmissionTwiceDoesNotDuplicateIt`
- `testRemoveEmissionUpdatesBothSides`
- `testRemovingUnknownEmissionDoesNothing`
- `testAddEvenementSetsOwningSide`
- `testAddingSameEvenementTwiceDoesNotDuplicateIt`
- `testRemoveEvenementClearsOwningSide`
- `testRemoveEvenementDoesNotClearAnotherUser`
- `testRemovingUnknownEvenementDoesNothing`
- `testAddCategoryUpdatesBothSides`
- `testAddingSameCategoryTwiceDoesNotDuplicateIt`
- `testRemoveCategoryUpdatesBothSides`
- `testRemovingUnknownCategoryDoesNothing`
- `testPseudoTooShortIsInvalid`
- `testPseudoTooLongIsInvalid`
- `testPseudoWithForbiddenCharactersIsInvalid`
- `testValidPseudoHasNoViolation`
- `testUserCanBeDeactivated`
- `testDeactivatingAlreadyDeletedUserKeepsOriginalDeletionDate`
- `testUserCanBeReactivated`
- `testEraseCredentialsDoesNothing`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/AnnonceTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testInitialTypeAndCustomType`
- `testSubmitMapsDatesAndAdminValidation`
- `testInvalidChoiceDateOrLength`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)
- [sitezinzine/src/Form/AnnonceType.php](../../sitezinzine/src/Form/AnnonceType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/CategorieTagImageTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testCategoryYearAndInactiveChoiceStyle`
- `testImageMimeAndSizeConstraints`
- `testYearOutsideAllowedRangeIsRejected`

**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Form/CategorieTagImageType.php](../../sitezinzine/src/Form/CategorieTagImageType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/CategorieTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testSlugPermissionsOnCreateAndEdit`
- `testOmittedOwnerFieldsClearCollectionsAndFailOwnerValidation`
- `testFormerPresentersAreSelectableButGuestsAreExcluded`
- `testMalformedSlugFailsValidation`
- `testEmptyDescriptionFailsValidationWithoutMappingException`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/ChangePasswordTypeTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Form/ChangePasswordTypeTest.php)

**Rôle :**

Scénarios du composant ; voir les méthodes et collaborateurs ci-dessous.

**Fonctionnalités principales :**

- `testValidPasswordChangeForm`
- `testCurrentPasswordIsRequired`
- `testNewPasswordIsRequired`
- `testNewPasswordMustHaveAtLeastSixCharacters`
- `testNewPasswordConfirmationMustMatch`

**Dépend principalement de :**

- [sitezinzine/src/Form/ChangePasswordType.php](../../sitezinzine/src/Form/ChangePasswordType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/EditeurTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testSubmissionMapsEditorContact`
- `testEmptyNameUsesDefaultAndPhoneIsOptional`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Form/EditeurType.php](../../sitezinzine/src/Form/EditeurType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/EmissionSearchTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testPeopleChoicesIncludeBothSourcesAndAreSorted`
- `testSubmittedFiltersMapEntitiesDatesAndPersonIdentifier`
- `testEmptySearchIsValid`
- `testUnknownPersonAndInvalidDateAreRejected`
- `testCategoriesAreNotFilteredByDefault`
- `testPublicOnlyCategoriesContainOnlyCategoriesWithPublicEmissions`

**Dépend principalement de :**

- [sitezinzine/src/Form/EmissionSearchType.php](../../sitezinzine/src/Form/EmissionSearchType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/EmissionTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testMp3AndCompletionFieldsFollowOptions`
- `testCategoryChoicesKeepCurrentArchivedCategoryButExcludeOthers`
- `testPeopleAreSeparatedInitiallyAndRecombinedOnSubmission`
- `testCurrentUserFallbackAndKeywordDefault`
- `testOmittedPeopleClearExistingAssociationsAndRequireAnOwner`
- `testInvalidDurationIsRejected`
- `testInvalidCurrentUserOptionIsRejected`
- `testCategoryChoiceExposesEditorIdInDataAttribute`
- `testCategoryChoicesAreRestrictedToCurrentUsersCategories`
- `testCategoryChoicesAreNotRestrictedForCategoryManagers`
- `testHistoricalCategoryRemainsAvailableWhenUserIsNoLongerAssociated`
- `testSubmittingUnauthorizedCategoryIsRejected`
- `testAdminAndSuperAdminDefaultToAllCategoryUsersOnCreation`
- `testAdminExplicitUserSelectionOverridesCategoryDefault`
- `testAdminCannotSelectUserOutsideCategory`
- `testSuperAdminCanExplicitlySelectUserOutsideCategory`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/EvenementTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testInitialTypeNormalization`
- `testValidSubmissionWithOptionalFieldsAndValidationFlag`
- `testEmptyTitleAndMalformedDateAreRejected`
- `testEndDateBeforeStartDateIsRejected`
- `testCustomTypeIsStoredFromAutreType`
- `testCustomTypeLongerThanFiftyCharactersIsRejected`
- `testNonImageThumbnailIsRejected`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Form/EvenementType.php](../../sitezinzine/src/Form/EvenementType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/ForgotPasswordRequestTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testEmailValidation`

**Dépend principalement de :**

- [sitezinzine/src/Form/ForgotPasswordRequestType.php](../../sitezinzine/src/Form/ForgotPasswordRequestType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/InviteOldAnimateurTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testSubmissionMapsContactAndFormerPresenterFlag`
- `testEmptyFirstNameIsRejected`
- `testOptionalFieldsAndCheckboxCanBeCleared`

**Dépend principalement de :**

- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Form/InviteOldAnimateurType.php](../../sitezinzine/src/Form/InviteOldAnimateurType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/PageTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testRequiredFieldsCannotBeEmpty`
- `testCreationMapsSlugTitleAndContent`
- `testEditionKeepsSlugAndLeavesImageDeletionToController`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)
- [sitezinzine/src/Form/PageType.php](../../sitezinzine/src/Form/PageType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/ProfileTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testPseudoConstraints`
- `testInitialEmailAndUnmappedNewEmail`
- `testOptionalFieldsCanBeCleared`

**Dépend principalement de :**

- [sitezinzine/src/Form/ProfileType.php](../../sitezinzine/src/Form/ProfileType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/ProgrammationRuleSlotTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testWeeklySubmissionTransformsTimeAndNumericChoices`
- `testMonthlyLastOccurrenceAndInterval`
- `testInvalidChoicesAndTransformationsAreRejected`

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Form/ProgrammationRuleSlotType.php](../../sitezinzine/src/Form/ProgrammationRuleSlotType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/ProgrammationRuleTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testCreateSelectsActiveCategoryAndMapsImmutableDates`
- `testEditCannotChangeCategoryAndCanClearDates`
- `testUnknownCategoryIsRejected`
- `testAdditionalRebroadcastCanBeEnabledOnCreate`
- `testAdditionalRebroadcastCanBeDisabledOnEdit`

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/RegistrationFormTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testExistingUsernameAndEmailAreRejected`
- `testRegistrationValidatesPasswordAndTerms`
- `testCsrfConfigurationAndInvalidToken`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/RegistrationFormType.php](../../sitezinzine/src/Form/RegistrationFormType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/ResetPasswordTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testPasswordConstraints`

**Dépend principalement de :**

- [sitezinzine/src/Form/ResetPasswordType.php](../../sitezinzine/src/Form/ResetPasswordType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/SiteImageTypeTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Form/SiteImageTypeTest.php)

**Rôle :** Scénarios de test présents, énumérés ci-dessous.

**Fonctionnalités principales :**

- `testCreateFormContainsExpectedFields`
- `testCreateFormMapsSubmittedDataToEntity`
- `testCreateFormAcceptsEmptyOptionalDescriptionAndImage`
- `testEditFormDisablesTechnicalKey`
- `testEditSubmissionCannotModifyTechnicalKey`
- `testCreateFormRejectsMissingRequiredData`

**Dépend principalement de :**

- [sitezinzine/src/Entity/SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php)
- [sitezinzine/src/Form/SiteImageType.php](../../sitezinzine/src/Form/SiteImageType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

- Voir [couverture](domains/infrastructure-tests.md#organisation-des-tests) ; assertions ne valent pas résultat d’exécution.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/ThemeTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testNameAndOptionalImage`
- `testUploadedImageIsMappedWithoutMovingIt`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Form/ThemeType.php](../../sitezinzine/src/Form/ThemeType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Form/UserRolesTypeTest.php

**Rôle :** Vérifie les champs, soumissions et validations du formulaire.

**Fonctionnalités principales :**

- `testAdminCanAssignRolesUpToAdmin`
- `testSuperAdminCanAssignSuperAdminRole`
- `testUnknownRoleIsRejected`
- `testOmittedRolesClearElevatedPrivileges`
- `testAdminCannotSubmitSuperAdminRole`

**Dépend principalement de :**

- [sitezinzine/src/Form/UserRolesType.php](../../sitezinzine/src/Form/UserRolesType.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/AdminUserWorkflowTest.php

**Rôle :** Parcours HTTP Symfony avec formulaires, sessions et assertions de réponse.

**Fonctionnalités principales :**

- `testAdminCanAccessUserManagement`
- `testRegularUserCannotAccessUserManagement`
- `testAdminSeesApproveButtonForVerifiedUnapprovedUser`
- `testApproveButtonIsNotShownBeforeEmailVerification`
- `testAdminCanApproveVerifiedUser`
- `testInvalidCsrfTokenDoesNotApproveUser`
- `testAdminDoesNotSeeDeactivateButtons`
- `testAdminCannotApproveUnverifiedUser`
- `testAdminCannotDeleteUserByCallingRouteDirectly`
- `testSuperAdminCanDeactivateUser`
- `testAdminCannotSeeSuperAdminRoleChoice`
- `testSuperAdminCanSeeSuperAdminRoleChoice`
- `testAdminCannotAssignSuperAdminRoleWithForgedPost`
- `testAdminCannotRemoveSuperAdminRoleFromExistingSuperAdmin`
- `testSuperAdminCanAssignSuperAdminRole`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/AuthenticationTest.php

**Rôle :** Parcours HTTP Symfony avec formulaires, sessions et assertions de réponse.

**Fonctionnalités principales :**

- `testVisitorCanOpenTheLoginForm`
- `testCorrectCredentialsRedirectToAdminAndAuthenticateTheUser`
- `testWrongPasswordShowsAnErrorAndLeavesAdminProtected`
- `testAnonymousAdminAccessRedirectsToLogin`
- `testLogoutRemovesAccessToAdmin`
- `testRoleUserCanAccessAdmin`
- `testUnverifiedAndUnapprovedUserCannotLogin`
- `testUnverifiedButApprovedUserCannotLogin`
- `testVerifiedButUnapprovedUserCannotLogin`
- `testDeletedUserCannotLogin`

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/AuthorizationTest.php

**Rôle :** Parcours HTTP Symfony avec formulaires, sessions et assertions de réponse.

**Fonctionnalités principales :**

- `testMyEmissionsOnlyShowsOwnedEmissions`
- `testGlobalSearchShowsEmissionsFromDifferentOwners`
- `testGlobalSearchShowsDeleteButtonForOwnEmission`
- `testAdministrativeScreensRespectTheirDeclaredRoles`
- `testGlobalSearchShowsEditButtonsAccordingToAuthorization`
- `testGlobalSearchShowsOthersDeleteButtonAccordingToAuthorization`
- `testDirectEditOfAnotherOwnersEmissionRequiresAdmin`
- `testDirectDeleteOfAnotherOwnersEmissionRequiresAdmin`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php

**Rôle :** Parcours HTTP Symfony avec formulaires, sessions et assertions de réponse.

**Fonctionnalités principales :**

- `testUserGetsUsersFromOwnCategory`
- `testUserCannotGetUsersFromUnrelatedCategory`
- `testEditorGetsUsersFromOwnCategory`
- `testAdminGetsOnlyCurrentCategoryUsersOnCreation`
- `testSuperAdminGetsAllUsersButOnlyCurrentCategoryUsersAreSelectedOnCreation`
- `testEditKeepsHistoricalUserSelectedWithoutAutomaticallySelectingCurrentCategoryUsers`
- `testUserCanEditEmissionWithHistoricalCategoryEvenWhenNoLongerAttachedToCategory`
- `testUserCannotUseEmissionIdToInspectAnotherUsersEmission`
- `testAdminCanRequestUsersForAnotherUsersEmission`
- `testUnknownCategoryReturns404`
- `testUnknownEmissionReturns404`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/ProfileWorkflowTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Functional/ProfileWorkflowTest.php)

**Rôle :**

Scénarios HTTP Symfony avec fixtures et base de test.

**Fonctionnalités principales :**

- `testUserCanRequestAndConfirmNewEmailAddress`
- `testUserCanChangePasswordAndRemainAuthenticated`
- `testWrongCurrentPasswordDoesNotChangePassword`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php)

**Rôle :**

Scénarios HTTP Symfony avec fixtures et base de test.

**Fonctionnalités principales :**

- `testConflictingSlotDisablesRuleThenConflictCanBeFixedAndRuleReactivated`
- `testDeactivatingRulePurgesFuturePublishedGroup`
- `testDeactivatingRuleKeepsStartedPublishedGroupFrozen`
- `testMovingRebroadcastOfFuturePublishedGroupUnpublishesWeekAndMovesDraft`
- `testMovingRebroadcastOfStartedPublishedGroupKeepsProgrammingFrozen`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php

**Rôle :** Parcours HTTP Symfony avec formulaires, sessions et assertions de réponse.

**Fonctionnalités principales :**

- `testHomePageProvidesPublicNavigation`
- `testPublicEmissionPageDisplaysItsTitleDescriptionAndCategory`
- `testMissingEmissionUsesTheCustom404Page`
- `testSearchFindsTheRelevantEmissionAndOpensItsPage`
- `testSearchWithoutMatchesDisplaysTheEmptyResultMessage`
- `testEmptySearchKeepsTheUnfilteredResults`
- `testCategorySelectionExcludesOtherCategories`
- `testThemeSelectionExcludesOtherThemes`
- `testNextPagePreservesTheFilterAndDisplaysDifferentEmissions`

**Dépend principalement de :**

- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/RegistrationWorkflowTest.php

**Rôle :** Parcours HTTP Symfony avec formulaires, sessions et assertions de réponse.

**Fonctionnalités principales :**

- `testRegistrationCreatesPendingAccountWithoutLoggingUserIn`
- `testUnverifiedUserCannotLogin`
- `testVerifiedButUnapprovedUserCannotLogin`
- `testVerifiedAndApprovedUserCanLogin`
- `testValidVerificationLinkVerifiesEmailButDoesNotApproveAccount`
- `testInvalidVerificationLinkDoesNotVerifyEmail`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php)

**Rôle :**

Scénarios HTTP Symfony avec fixtures et base de test.

**Fonctionnalités principales :**

- `testUserCanRequestAndUsePasswordResetLink`

**Dépend principalement de :**

- [sitezinzine/src/Entity/PasswordResetToken.php](../../sitezinzine/src/Entity/PasswordResetToken.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Integration/GridAssignmentServiceTest.php

**Rôle :** Scénarios avec persistance Doctrine pour vérifier les effets en base.

**Fonctionnalités principales :**

- `testAssignCreatesFirstBroadcastAndRebroadcastDraftsInSameGroup`
- `testAssignUpdatesExistingDraftsInsteadOfCreatingDuplicates`
- `testRemoveDeletesWholeAssignmentGroup`
- `testAssignRejectsDirectAssignmentOnRebroadcastSlot`
- `testRemoveReturnsFalseWhenNoDraftExists`
- `testRemoveDeletesOnlyLegacyDraftWithoutAssignmentGroupKeyAndReturnsFalse`
- `testAssignRepublishesPublishedRebroadcastWithoutPublishingDraftWeek`
- `testRemoveUnpublishesLastPublishedRebroadcastAndKeepsHistoricalDiffusion`
- `testRemoveRepublishesOtherDiffusionsInSameWeek`
- `testRemoveUnpublishesRescheduledRebroadcastInAnotherWeek`
- `testRemoveRollsBackWhenRepublicationFails`
- `testAssignRollsBackWhenRepublicationFails`
- `testAssignAcrossPublishedAndUnpublishedWeeks`
- `testRemoveAcrossPublishedAndUnpublishedWeeks`
- `testAssignRollsBackAcrossMultipleWeeksWhenRepublicationFails`
- `testAssignCreatesThreeBroadcasts`
- `testReassignUpdatesThreeBroadcastsWithoutDuplicates`
- `testRemoveDeletesThreeBroadcasts`
- `testAssignRejectsDirectRebroadcastAssignment`
- `testAssignWithRescheduledR2AcrossWeeks`
- `testReassignWithRescheduledR2PreservesDiffusion`
- `testRemoveWithRescheduledR2PreservesHistoricalDiffusion`
- `testAssignRollsBackWhenDestinationWeekRepublicationFails`
- `testAssignSameEmissionTwiceDoesNotCreateDuplicates`
- `testAssignIgnoresInactiveSlots`
- `testRemoveSameAssignmentTwiceReturnsFalse`
- `testAssignIgnoresCancelledArbitration`
- `testAssignRejectsWeekThatCannotBeUnpublished`
- `testAssignThrowsWhenSlotHasNoRule`
- `testRemovePreservesDismissedPendingAndDeletesActivePendingForAssignedGroup`
- `testAssignThrowsWhenRuleHasNoId`
- `testAssignCreatesPendingRebroadcastWhenRuleRequestsAdditionalRebroadcast`
- `testReassignUpdatesPendingRebroadcastWithoutDuplicates`
- `testReassignPropagatesEmissionToPlacedManualRebroadcast`
- `testReassignPreservesPublishedManualRebroadcastDiffusion`
- `testPublicationDoesNotCreatePendingWhenRuleDoesNotRequestAdditionalRebroadcast`
- `testAssignExceptionalEmissionDoesNotCreatePendingWithoutAdditionalOption`
- `testAssignExceptionalEmissionWithAdditionalOptionCreatesOnlyOnePending`
- `testReassignToExceptionalWithoutOptionPreservesDraftsWithoutPending`
- `testNewRegularEmissionWithoutOptionHasNoPendingBeforeOrAfterPartialPublication`
- `testReassignWithoutOptionDoesNotTransferLegacyPendingToExceptionalEmission`
- `testReassignExceptionalToNormalRemovesUnconsumedPending`
- `testRepeatedExceptionalAssignmentKeepsSinglePendingAndSameId`
- `testReassignToIneligibleEmissionPreservesOriginalDismissedWithoutCreatingPending`
- `testReassignPreservesDismissedForOriginalEmissionAndCreatesPendingForReplacement`
- `testReassignDoesNotTransferActivePendingToDismissedEmission`
- `testAssignRestoresSoftDeletedRegularDraftsWithoutDuplicates`
- `testAssignRestoresSoftDeletedDraftAndPreservesHistoricalDiffusion`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php](../../sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Integration/GridPublicationCycleTest.php

**Rôle :** Scénarios avec persistance Doctrine pour vérifier les effets en base.

**Fonctionnalités principales :**

- `testCompletePublicationUnpublicationModificationAndRepublicationCycle`
- `testRepublicationDoesNotDuplicatePendingRebroadcast`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Integration/GridPublicationServiceTest.php

**Rôle :** Scénarios avec persistance Doctrine pour vérifier les effets en base.

**Fonctionnalités principales :**

- `testPublishWeekCreatesDiffusionFromNewDraft`
- `testRepublishWeekUpdatesExistingLinkedDiffusionInsteadOfCreatingNewOne`
- `testPublishWeekReusesUnreservedDiffusionAtSameTime`
- `testPublishWeekIsBlockedWhenDiffusionIsReservedByAnotherDraft`
- `testPublishWeekCreatesNewDiffusionWhenSeveralReusableDiffusionsExistAtSameTime`
- `testRepublishWeekMovesLinkedDiffusionAndPublishesNewDraftAtFreedTime`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Integration/GridRebroadcastCoverageServiceTest.php

**Rôle :** Scénarios avec persistance Doctrine pour vérifier les effets en base.

**Fonctionnalités principales :**

- `testPreviewDetectsMissingRegularRebroadcast`
- `testFillMissingRebroadcastCreatesRegularDraft`
- `testExistingDifferentDraftIsDetectedAsOverrideAndIsNotFilled`
- `testFillMissingRebroadcastGeneratesAssignmentGroupKeyWhenSourceHasNone`
- `testRebroadcastWithoutPublishedSourceInCurrentWeekIsPendingSource`
- `testRebroadcastWithMissingHistoricalSourceIsSourceNotFound`
- `testRebroadcastWithSeveralSourceDiffusionsIsAmbiguousAndIsNotFilled`
- `testCancelledRebroadcastIsArbitratedAndIsNotFilled`
- `testRescheduledRebroadcastIsArbitratedAndOriginalSlotIsNotFilled`
- `testExistingLegacyRebroadcastDraftWithoutGroupKeyIsAttachedToSourceGroupWithoutDuplicate`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Integration/GridUnpublicationServiceTest.php

**Rôle :** Scénarios avec persistance Doctrine pour vérifier les effets en base.

**Fonctionnalités principales :**

- `testUnpublishWeekRestoresDraftAndKeepsDiffusionLink`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Integration/ThemeDoctrineTest.php

**Rôle :** Scénarios avec persistance Doctrine pour vérifier les effets en base.

**Fonctionnalités principales :**

- `testThemeCanBePersistedAndReloaded`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/AnnonceRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindUpcomingAnnoncesReturnsFutureAndCurrentValidAnnoncesOrderedByStartDate`
- `testFindUpcomingAnnoncesIncludesAnnonceStartingToday`
- `testFindUpcomingAnnoncesQueryReturnsQueryAndSameExpectedResults`
- `testFindAllDescExcludesSoftDeletedAndOrdersByIdDescending`
- `testFindAllDescQueryReturnsQueryExcludesSoftDeletedAndOrdersByUpdateAtThenId`
- `testFindOldAnnoncesReturnsOnlyAnnoncesEndingBeforeDateLimit`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Annonce.php](../../sitezinzine/src/Entity/Annonce.php)
- [sitezinzine/src/Repository/AnnonceRepository.php](../../sitezinzine/src/Repository/AnnonceRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindOneByCategorieAndYearReturnsMatchingTagImage`
- `testFindOneByCategorieAndYearReturnsNullWhenNotFound`
- `testFindOneByCategorieAndYearDoesNotReturnAnotherCategoriesTagImage`
- `testFindByCategorieOrderedByYearDescFiltersAndOrders`
- `testFindAllOrderedOrdersByCategoryTitleThenYearDesc`

**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/CategoriesRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testPaginateCategoriesWithCountReturnsPaginationAndExcludesSoftDeleted`
- `testPaginateCategoriesWithCountFiltersByLetter`
- `testPaginateCategoriesWithCountFiltersNumericTitles`
- `testPaginateCategoriesWithCountIgnoresEmptyInitial`
- `testPaginateCategoriesWithCountStandardUserOnlySeesOwnCategories`
- `testPaginateCategoriesWithCountAdminIsNotRestrictedToOwnCategories`
- `testPaginateCategoriesWithCountSuperAdminIsNotRestrictedToOwnCategories`
- `testFindAllAscExcludesSoftDeletedAndOrdersByTitle`
- `testFindAllWithCountReturnsDtos`
- `testFindLatestEmissionsFiltersCategoryOrdersByDateAndAppliesLimit`
- `testFindDistinctEditeursWithNamesReturnsDistinctEditorsOrderedByName`
- `testCreateActiveOrCurrentQueryBuilderWithoutCurrentCategoryReturnsOnlyActiveCategories`
- `testCreateActiveOrCurrentQueryBuilderIncludesInactiveCurrentCategory`

**Dépend principalement de :**

- [sitezinzine/src/DTO/CategoriesWithCountDTO.php](../../sitezinzine/src/DTO/CategoriesWithCountDTO.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/DiffusionDraftRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindOneBySlotAndHoraireReturnsExactDraft`
- `testFindOneBySlotAndHoraireReturnsNullWhenNoDraftMatches`
- `testFindByWeekUsesStartInclusiveAndEndExclusiveAndOrdersAscending`
- `testFindOverlappingDraftsUsesStrictOverlapBoundariesAndOrdersAscending`
- `testFindOverlappingDraftsCanExcludeOneDraft`
- `testFindByAssignmentGroupKeyFiltersAndOrdersChronologically`
- `testFindOneRegularBySlotAndHoraireReturnsRegularDraft`
- `testFindOneRegularBySlotAndHoraireIgnoresManualDraft`
- `testFindRegularDraftsBySlotAndStartsAtPairsReturnsEmptyArrayForEmptyInput`
- `testFindRegularDraftsBySlotAndStartsAtPairsReturnsOnlyExactPairs`
- `testFindRegularDraftsBySlotAndStartsAtPairsIgnoresManualDraftWithSlot`
- `testFindPublishableByWeekReturnsOnlyActiveDraftsAndKeepsPreviouslyPublishedLink`
- `testFindFutureDraftsByAssignmentGroupKeysFiltersKeysDateStatusAndDeletion`
- `testFindFutureDraftsByAssignmentGroupKeysReturnsEmptyArrayForInvalidKeys`
- `testFindOneActiveDraftBySlotAndHoraireReturnsActiveDraft`
- `testFindOneActiveDraftBySlotAndHoraireIgnoresDeletedAndNonDraftStatuses`
- `testFindByPublishedDiffusionIdsFiltersIdsAndOrdersChronologically`
- `testFindByPublishedDiffusionIdsReturnsEmptyArrayForEmptyOrInvalidInput`
- `testFindByWeekExcludesSoftDeletedDrafts`
- `testFindOverlappingDraftsIgnoresSoftDeletedDrafts`
- `testFindOneRegularBySlotAndHoraireIgnoresSoftDeletedDraft`
- `testFindRegularDraftsBySlotAndStartsAtPairsIgnoresSoftDeletedDraft`
- `testFindByAssignmentGroupKeyIgnoresSoftDeletedDraft`
- `testFindOneRegularIncludingDeletedBySlotAndHoraireReturnsSoftDeletedDraft`
- `testFindOneRegularIncludingDeletedBySlotAndHoraireReturnsActiveDraft`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/DiffusionRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindLatestReturnsNewestIdsAndRespectsLimit`
- `testFindByWeekUsesStartInclusiveAndEndExclusiveAndOrdersAscending`
- `testHasDiffusionsBetweenReturnsTrueForPublishedDiffusionInRange`
- `testHasDiffusionsBetweenReturnsFalseForUnpublishedDiffusion`
- `testHasDiffusionsBetweenReturnsFalseWhenNoPublishedDiffusionIsInRange`
- `testFindAllAtHoraireReturnsAllMatchingDiffusionsOrderedById`
- `testFindMaxNumbersBeforeForEmissionIdsReturnsMaximumPerEmissionBeforeDate`
- `testFindMaxNumbersBeforeForEmissionIdsIgnoresDuplicateAndInvalidIds`
- `testFindMaxNumbersBeforeForEmissionIdsReturnsEmptyArrayForEmptyOrInvalidInput`
- `testFindPublishedByWeekReturnsOnlyPublishedDiffusionsInChronologicalOrder`
- `testFindLatestByEmissionReturnsOnlyPublishedRowsOrderedDescendingAndLimited`
- `testFindLatestByEmissionSelectsSixLatestAcrossAllGroups`
- `testFindPublishedHistoryForEmissionIdsSeparatesEmissionsAndLimitsHistory`
- `testFindAllByEmissionReturnsOnlyPublishedRowsOrderedDescending`
- `testCountPublishedBeforeForEmissionIdsCountsOnlyPublishedDiffusionsBeforeBoundary`
- `testCountPublishedBeforeForEmissionIdsOmitsEmissionWithoutPublishedDiffusion`
- `testCountPublishedBeforeForEmissionIdsReturnsEmptyArrayForEmptyOrInvalidInput`
- `testCountPublishedBeforeByEmissionAndGroupSeparatesEmissionsAndGroups`
- `testCountPublishedBeforeByEmissionAndGroupFiltersStatusAndDate`
- `testCountPublishedBeforeByEmissionAndGroupHandlesEmptyAndDuplicateKeys`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/EditeurRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testPaginateEmissionsReturnsOnlyEmissionsFromRequestedEditeur`
- `testPaginateEmissionsFiltersNumericInitial`
- `testPaginateEmissionsFiltersByInitial`
- `testPaginateEmissionsOrdersByDateDescending`
- `testPaginateEmissionsOrdersByTitleAscendingWhenDatesAreEqual`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/EditeurRepository.php](../../sitezinzine/src/Repository/EditeurRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/EmissionRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindWithDureeLowerThan`
- `testPaginateEmissionsExcludesUrlAndOrdersByLastDiffusion`
- `testPaginateEmissionsAdminRespectsUserAndPendingStatus`
- `testPaginateEmissionsAdminSupportsSearchCategoryThemeAndInitial`
- `testPaginateEmissionsAdminCanFilterEmissionsWithoutDiffusion`
- `testFindEmissionsByDateReturnsOnlyRequestedDayInChronologicalOrder`
- `testFindEmissionsByThemeGroupHydratesLastAndNextDiffusion`
- `testPaginateEmissionsByThemeGroupReturnsEmptyPaginationForEmptyThemeList`
- `testPaginateEmissionsByThemeGroupFiltersThemeAndHydratesLastDiffusion`
- `testGetLastAndNextDiffusionReturnClosestDatesAroundNow`
- `testGetLastAndNextDiffusionReturnNullWhenNoMatchingDateExists`
- `testLastEmissionsByThemeKeepsLatestEmissionForEachConfiguredGroup`
- `testFindBySearchWithTitle`
- `testFindBySearchWithDateRange`
- `testFindBySearchReturnsEmptyPaginationWhenDateRangeMatchesNoDiffusion`
- `testFindBySearchWithCategory`
- `testFindBySearchWithMultipleCriteria`
- `testFindBySearchSupportsThemeAndUserFilter`
- `testFindBySearchSupportsOldAnimatorFilter`
- `testFindBySearchSupportsAlphabeticalAndNumericInitials`
- `testFindBySearchAdminCanFindEmissionWithoutPublicUrl`
- `testFindBySearchAdminSupportsThemeAndOldAnimator`
- `testFindBySearchAdminSupportsDateRange`
- `testFindBySearchAdminSupportsCategoryAndUserFilter`
- `testFindBySearchAdminSupportsAlphabeticalAndNumericInitials`
- `testFindLastDiffusionDateReturnsLatestDateOrNull`
- `testFindLatestByCategoryUsesLatestPastDiffusionAndLimit`
- `testCreateLatestByCategoryQueryBuilderFiltersCategoryUrlAndOrdersByNewestId`
- `testFindAssignableForCategoryReturnsOnlyActiveNonDeletedCategoryEmissions`
- `testFindLatestFirstPassCandidatesByCategoryRespectsCategoryOrderAndLimit`
- `testRegularSpecialCandidatesReturnAllNonAutoGeneratedEmissionsAndKeepPlayCount`
- `testRegularSpecialCandidatesSupportSearch`
- `testNonRegularSpecialCandidatesIncludeEmissionsRegardlessOfPlayCount`
- `testNonRegularSpecialCandidatesSupportSearch`
- `testFindAutoGeneratedForSlotAndStartsAtReturnsMatchingEmission`
- `testFindAutoGeneratedForSlotAndStartsAtReturnsNullForAnotherStartTime`
- `testPendingCompletionMethodsRespectUserAndPendingState`
- `testPendingCompletionMethodsExcludeSoftDeletedEmissions`
- `testFindGridCandidatesByCategoryReturnsOnlyRequestedCategory`
- `testFindGridCandidatesByCategoryExcludesAutoGeneratedEmissions`
- `testFindGridCandidatesByCategoryFiltersByTitle`
- `testFindGridCandidatesByCategoryFiltersByMultipleTitleWords`
- `testFindGridCandidatesByCategorySupportsSimplePluralWithoutMatchingUnrelatedWords`
- `testFindGridCandidatesByCategoryRespectsLimitAndNewestPublicationOrder`
- `testFindProgramForDateBuildsProgramAndSelectsCurrentEmission`
- `testFindProgramForDateUsesExplicitEndsAtBeforeFallbackDuration`
- `testFindProgramForDateFallsBackToEmissionDurationForLegacyDiffusion`
- `testFindProgramForDateSuppressesDuplicateEmissionAtSameStartTime`
- `testFindProgramForDateUsesLastStartedEmissionAsActiveIndexWhenNothingIsCurrent`
- `testFindCategoriesAndThemesForUserReturnOnlyUsedRelations`
- `testFindRecentNonRegularEmissionsForPoolExcludesAllPreviouslyDiffusedEmissions`
- `testFindRecentNonRegularEmissionsForPoolRespectsRuleValidity`
- `testFindRecentNonRegularEmissionsForPoolExcludesCategoryWithAtLeastOneValidRule`
- `testFindRecentNonRegularEmissionsForPoolExcludesEmissionAlreadyAssignedToDraft`
- `testFindRecentNonRegularEmissionsForPoolIncludesEmissionAfterDraftRemoval`
- `testRegularSpecialCandidatesCountOnlyPublishedDiffusions`
- `testNonRegularSpecialCandidatesCountOnlyPublishedDiffusions`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/EvenementRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindUpcomingEvenementsReturnsFutureAndCurrentValidatedEvents`
- `testFindUpcomingEvenementsOrdersByStartDateAscending`
- `testFindUpcomingEvenementsLimitsResultsToThree`
- `testFindLatestPublicEvenementsFiltersAndOrdersResults`
- `testFindLatestPublicEvenementsAppliesLimit`
- `testFindAllDescExcludesSoftDeletedAndOrdersByIdDescending`
- `testFindOldEvenementsReturnsOnlyEventsEndingBeforeLimit`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Evenement.php](../../sitezinzine/src/Entity/Evenement.php)
- [sitezinzine/src/Repository/EvenementRepository.php](../../sitezinzine/src/Repository/EvenementRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/GridSlotArbitrationRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindRelevantForWeekReturnsArbitrationWithOriginalDateInsideWeek`
- `testFindRelevantForWeekReturnsRescheduledArbitrationWhenNewDateIsInsideWeek`
- `testFindRelevantForWeekExcludesCancelledArbitrations`
- `testFindRelevantForWeekUsesInclusiveStartAndExclusiveEndAndOrdersByOriginalDate`
- `testFindOneActiveForOccurrenceReturnsMatchingArbitration`
- `testFindOneActiveForOccurrenceDoesNotReturnArbitrationFromAnotherSlot`
- `testFindOneActiveForOccurrenceIgnoresCancelledArbitration`
- `testFindOneActiveForOccurrenceReturnsNullWhenOccurrenceDoesNotExist`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/InviteOldAnimateurRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindFilteredReturnsInviteOldAnimateursOrderedByLastNameThenFirstName`
- `testFindFilteredFiltersNumericInitial`
- `testFindFilteredFiltersAlphabeticInitial`
- `testFindFilteredFiltersInvites`
- `testFindFilteredFiltersAnciensAnimateurs`
- `testPaginateEmissionsReturnsOnlyLinkedEmissions`
- `testPaginateEmissionsFiltersNumericInitial`
- `testPaginateEmissionsFiltersAlphabeticInitial`
- `testPaginateEmissionsOrdersByDateDescending`
- `testPaginateEmissionsOrdersByTitleAscendingWhenDatesAreEqual`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Repository/InviteOldAnimateurRepository.php](../../sitezinzine/src/Repository/InviteOldAnimateurRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/PageRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testFindOneBySlugReturnsMatchingPage`
- `testFindOneBySlugReturnsNullWhenSlugDoesNotExist`
- `testFindOneBySlugReturnsCorrectPageAmongSeveralPages`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Page.php](../../sitezinzine/src/Entity/Page.php)
- [sitezinzine/src/Repository/PageRepository.php](../../sitezinzine/src/Repository/PageRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php)

**Rôle :**

Scénarios du composant ; voir les méthodes et collaborateurs ci-dessous.

**Fonctionnalités principales :**

- `testFindByAssignmentGroupKeyReturnsAllPendingRebroadcastsOfGroup`
- `testExistsForAssignmentGroupKeyReturnsTrueWhenPendingExists`
- `testExistsForAssignmentGroupKeyReturnsFalseWhenPendingDoesNotExist`
- `testExistsForEmissionReturnsTrueWhenEmissionIsAlreadyInPool`
- `testExistsForEmissionReturnsFalseWhenOnlyAnotherEmissionIsInPool`
- `testFindEmissionIdsPresentInPoolReturnsOnlyRequestedEmissionsPresentInPool`
- `testFindEmissionIdsPresentInPoolReturnsEmptyArrayForEmptyOrInvalidInput`
- `testExistsForAssignmentGroupKeyIncludesDismissedPending`
- `testFindAllForPoolExcludesDismissedPending`
- `testFindEmissionIdsPresentInPoolExcludesDismissedPending`
- `testRestoredPendingReappearsInPool`
- `testFindAllForPoolIncludesActiveRegularPendingRebroadcast`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/ProgrammationRuleRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testSavePersistsEntityWithoutFlush`
- `testSaveCanFlushImmediately`
- `testRemoveSchedulesEntityForRemovalWithoutFlush`
- `testRemoveCanFlushImmediately`
- `testCreateNotDeletedQueryBuilderExcludesDeletedRules`
- `testCreateActiveQueryBuilderReturnsOnlyActiveNotDeletedRules`
- `testFindAllNotDeletedExcludesDeletedRules`
- `testFindAllNotDeletedOrdersByCategoryThenRuleNumber`
- `testFindDeletedRulesReturnsOnlyDeletedRules`
- `testFindDeletedRulesOrdersByDeletedAtDescendingForSameCategoryAndRuleNumber`
- `testFindActiveRulesReturnsOnlyActiveNotDeletedRules`
- `testFindActiveRulesForDateHandlesValidityBounds`
- `testFindMaxRuleNumberByCategoryReturnsMaximum`
- `testFindMaxRuleNumberByCategoryReturnsZeroWhenCategoryHasNoRules`
- `testHasActiveRuleForCategoryReturnsTrueWhenActiveRuleExists`
- `testHasActiveRuleForCategoryReturnsFalseForInactiveOrDeletedRules`
- `testHasActiveRuleForCategoryDoesNotUseRuleFromAnotherCategory`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/ProgrammationRuleSlotRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testSavePersistsEntityWithoutFlush`
- `testSaveCanFlushImmediately`
- `testRemoveSchedulesEntityForRemovalWithoutFlush`
- `testRemoveCanFlushImmediately`
- `testCreateNotDeletedQueryBuilderExcludesDeletedSlots`
- `testCreateActiveQueryBuilderReturnsOnlyActiveNotDeletedSlots`
- `testFindNotDeletedByRuleFiltersRuleAndDeletedSlots`
- `testFindNotDeletedByRuleOrdersByRankDayAndStartTime`
- `testFindActiveByRuleFiltersInactiveDeletedAndOtherRuleSlots`
- `testFindActiveByRuleOrdersByRankWeekOffsetDayAndStartTime`
- `testFindActiveByDayReturnsOnlySlotsForRequestedDay`
- `testFindActiveByDayExcludesInactiveAndDeletedSlots`
- `testFindActiveByDayExcludesSlotsWhoseRuleIsInactiveOrDeleted`
- `testFindActiveByDayOrdersByStartTimeThenBroadcastRank`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/SiteImageRepositoryTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Repository/SiteImageRepositoryTest.php)

**Rôle :** Scénarios de test présents, énumérés ci-dessous.

**Fonctionnalités principales :**

- `testFindOneByKeyReturnsMatchingSiteImage`
- `testFindOneByKeyReturnsNullForUnknownKey`

**Dépend principalement de :**

- [sitezinzine/src/Entity/SiteImage.php](../../sitezinzine/src/Entity/SiteImage.php)
- [sitezinzine/src/Repository/SiteImageRepository.php](../../sitezinzine/src/Repository/SiteImageRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

- Voir [couverture](domains/infrastructure-tests.md#organisation-des-tests) ; assertions ne valent pas résultat d’exécution.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/ThemeRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testPaginateEmissionsReturnsOnlyEmissionsFromRequestedTheme`
- `testPaginateEmissionsFiltersNumericInitial`
- `testPaginateEmissionsFiltersAlphabeticInitial`
- `testPaginateEmissionsOrdersByDateDescending`
- `testPaginateEmissionsOrdersByTitleAscendingWhenDatesAreEqual`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Repository/UserRepositoryTest.php

**Rôle :** Vérifie les sélections et filtres du repository.

**Fonctionnalités principales :**

- `testUpgradePasswordUpdatesAndFlushesUserPassword`
- `testUpgradePasswordThrowsExceptionForUnsupportedUser`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Security/AccessDeniedHandlerTest.php

**Rôle :**

Tests du service de sécurité AccessDeniedHandler.


**Fonctionnalités principales :**

- `testRedirectStoresRequiredAttributeAndReplacesPreviousValue`

**Dépend principalement de :**

- [sitezinzine/src/Security/AccessDeniedHandler.php](../../sitezinzine/src/Security/AccessDeniedHandler.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Security/EmailVerifierTest.php

**Rôle :**

Tests du service de sécurité EmailVerifier.


**Fonctionnalités principales :**

- `testSendSignsExpectedAddressAndPreservesTemplateContext`
- `testValidLinkMarksUserAsVerifiedAndFlushes`
- `testRejectedLinkDoesNotVerifyOrPersistUser`
- `testMailTransportFailureIsNotSilentlyIgnored`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Security/EmailVerifier.php](../../sitezinzine/src/Security/EmailVerifier.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Security/UserCheckerTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Security/UserCheckerTest.php)

**Rôle :**

Tests du service de sécurité UserChecker.


**Fonctionnalités principales :**

- `testUnverifiedAndUnapprovedUserCannotLogin`
- `testUnverifiedButApprovedUserCannotLogin`
- `testVerifiedButUnapprovedUserCannotLogin`
- `testDeletedUserCannotLogin`
- `testVerifiedAndApprovedUserCanLogin`
- `testPostAuthenticationCheckDoesNotRejectValidUser`

**Dépend principalement de :**

- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Security/UserChecker.php](../../sitezinzine/src/Security/UserChecker.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/GridConflictDetectorTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testTwoAdjacentSegmentsDoNotConflict`
- `testTwoOverlappingSegmentsConflict`
- `testExactSamePeriodProducesTotalConflict`
- `testContainedSegmentProducesContainedConflict`
- `testSameSlotProducesSameSlotOverlapType`
- `testSameRuleProducesSameRuleOverlapType`
- `testNonBlockingSegmentIsIgnored`
- `testConflictReferenceContainsOtherSegmentInformation`
- `testDetectForWeekProcessesEachDayIndependently`
- `testFindBlockingOverlapsForRangeReturnsOnlyRealOverlaps`
- `testFindBlockingOverlapsForRangeDoesNotConsiderTouchingBoundaryAsOverlap`
- `testMultipleDifferentConflictTypesAreMergedAsMultiple`
- `testIdenticalConflictTypesKeepSameType`
- `testHigherConflictSeverityReplacesLowerSeverity`
- `testHigherNewSeverityReplacesCurrentSeverity`
- `testIdenticalConflictSeveritiesKeepSameSeverity`
- `testDuplicateSegmentKeyIsNotAddedTwiceToConflictReferences`
- `testFindBlockingOverlapsForRangeIgnoresSegmentsWithoutDates`

**Dépend principalement de :**

- [sitezinzine/src/Service/GridConflictDetector.php](../../sitezinzine/src/Service/GridConflictDetector.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/GridDraftOverlapServiceTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/GridDraftOverlapServiceTest.php)

**Rôle :**

TestCase unitaire, repositories simulés.

**Fonctionnalités principales :**

- `testNonRegularDraftIsBlockingWithoutCheckingArbitration`
- `testRegularDraftWithoutSlotIsBlocking`
- `testRegularDraftWithoutPersistedSlotIsBlocking`
- `testRegularDraftWithoutArbitrationIsBlocking`
- `testCancelledRegularDraftIsNotBlocking`
- `testRescheduledRegularDraftIsNotBlocking`
- `testKeepArbitrationLeavesRegularDraftBlocking`
- `testExcludeDraftIdIsForwardedToRepository`
- `testHasBlockingOverlapReturnsFalseWhenNoBlockingDraftExists`
- `testHasBlockingOverlapReturnsTrueWhenBlockingDraftExists`

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Service/GridDraftOverlapService.php](../../sitezinzine/src/Service/GridDraftOverlapService.php)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Filtrage des drafts selon arbitrage sans projection régulière ; ne démontre pas le branchement applicatif.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/Service/GridOccurrenceProjectionServiceTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testSegmentWithoutArbitrationIsKeptWithDefaultProjectionFlags`
- `testSegmentWithoutSlotIdIsKept`
- `testCancelArbitrationMarksOriginalSegmentAsCancelledAndNonBlocking`
- `testRescheduleKeepsNonBlockingOriginAndCreatesProjectedSegment`
- `testArbitrationForDifferentOccurrenceDoesNotAffectSegment`
- `testRescheduledOccurrenceIsRebuiltWhenOriginalSegmentIsMissing`
- `testKeepArbitrationKeepsOriginalSegment`
- `testRescheduledOccurrenceOutsideCurrentWeekIsNotInjected`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/GridPlacementConflictServiceTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php)

**Rôle :**

Scénarios du composant ; voir les méthodes et collaborateurs ci-dessous.

**Fonctionnalités principales :**

- `testFindBlockingDraftOverlapsKeepsNonRegularDraft`
- `testFindBlockingDraftOverlapsKeepsRegularDraftWithoutArbitration`
- `testFindBlockingDraftOverlapsIgnoresCancelledRegularDraft`
- `testFindBlockingDraftOverlapsIgnoresRescheduledRegularDraft`
- `testFindBlockingDraftOverlapsKeepsRegularDraftWhenArbitrationDoesNotCancelOrReschedule`
- `testFindBlockingDraftOverlapsPassesExcludedDraftIdToRepository`
- `testFindBlockingRegularOverlapsUsesProjectedRadioWeek`
- `testHasBlockingDraftOverlapReturnsTrueWhenBlockingDraftExists`
- `testHasBlockingDraftOverlapReturnsFalseWithoutBlockingDraft`
- `testHasBlockingOverlapReturnsTrueImmediatelyWhenRegularOverlapExists`
- `testHasBlockingOverlapFallsBackToDraftOverlapWhenNoRegularOverlapExists`

**Dépend principalement de :**

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Service/GridConflictDetector.php](../../sitezinzine/src/Service/GridConflictDetector.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/GridPublicationServiceTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testPreviewNormalizesDateToRadioWeek`
- `testPreviewCreatesNewDiffusionWhenNoExistingDiffusionExists`
- `testPreviewUpdatesPublishedDiffusionAlreadyLinkedToDraft`
- `testPreviewReusesSingleUnclaimedDiffusionAtSameTime`
- `testPreviewCreatesNewDiffusionWhenSeveralOldDiffusionsExistAtSameTime`
- `testPreviewDetectsDiffusionReservedByAnotherDraft`
- `testPreviewReturnsFutureDraftsForAssignmentGroups`
- `testPublishWeekRejectsWeekWithNoPublishableDraft`
- `testPublishWeekRejectsBlockingConflict`
- `testPublishWeekCreatesNewDiffusionFromDraft`
- `testPublishWeekUpdatesExistingDiffusion`
- `testPublishWeekAcceptsDraftWithoutDuration`
- `testPublishWeekNormalizesInvalidDurationToNull`
- `testPublishWeekRejectsDraftWithoutValidEmission`
- `testPublishWeekRejectsInvalidNombreDiffusion`
- `testPreviewDetectsDraftWithoutValidSchedule`
- `testPreviewDetectsConflictBetweenTwoPublishedDraftsAtSameTime`
- `testPublishWeekSortsDraftsByStartTime`
- `testPublishWeekSortsSameStartTimeByDraftId`
- `testPublishWeekPopulatesPendingRebroadcastPoolWithPublishedDiffusions`
- `testPublishWeekFlushesDiffusionsBeforePopulatingPendingRebroadcastPool`
- `testPreviewIgnoresRescheduledOriginWhenDestinationIsOutsideWeek`
- `testPreviewIgnoresCancelledOccurrence`
- `testPreviewUsesRescheduledTimeWhenOccurrenceMovesInsideSameWeek`
- `testPreviewIncludesOccurrenceRescheduledIntoWeekFromPreviousWeek`
- `testPublishWeekUsesEffectiveRescheduledTimeFromPreview`
- `testPreviewAllowsReusingTimeFreedByMovedLinkedDiffusion`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php](../../sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/GridRebroadcastCoverageServiceTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testPreviewNormalizesRadioWeekAndIgnoresFirstBroadcast`
- `testPreviewMarksCancelledRebroadcastAsArbitrated`
- `testPreviewMarksMissingFirstBroadcastLinkAsSourceNotFound`
- `testPreviewMarksSourceInsideCurrentWeekAsPending`
- `testPreviewMarksMissingHistoricalSourceAsSourceNotFound`
- `testPreviewMarksSeveralSourcesAsAmbiguous`
- `testPreviewMarksRebroadcastWithoutDraftAsMissing`
- `testPreviewMarksSameEmissionAsNormal`
- `testPreviewMarksDifferentEmissionAsOverride`
- `testPreviewSortsItemsByTargetStartTime`
- `testFillCreatesMissingRebroadcastDraft`
- `testFillDoesNothingWhenSourceAndDraftAlreadyHaveSameGroupKey`
- `testFillSkipsWhenSourceAndDraftHaveDifferentGroupKeys`
- `testFillSkipsMissingDraftWhenItAppearsBeforeWrite`
- `testFillUsesFifteenMinutesWhenSlotDurationIsInvalid`
- `testFillSkipsWhenMissingSlotCannotBeReloaded`
- `testFillSkipsWhenSourceEmissionCannotBeReloaded`
- `testFillSkipsWhenAssignmentGroupCannotBeBuiltWithoutRule`
- `testFillCopiesSourceGroupKeyToLegacyDraftWithoutGroupKey`
- `testFillCopiesDraftGroupKeyToLegacySourceWithoutGroupKey`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/GridUnpublicationServiceTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testPreviewNormalizesRadioWeekAndRejectsEmptyWeek`
- `testPreviewRejectsLegacyWeekWhenDiffusionHasNoLinkedDraft`
- `testPreviewAllowsWeekWhenEveryDiffusionHasLinkedDraft`
- `testPreviewHandlesSeveralPublishedDiffusions`
- `testUnpublishWeekRejectsWeekThatCannotBeUnpublished`
- `testUnpublishWeekRestoresDraftAndUnpublishesDiffusion`
- `testUnpublishWeekThrowsWhenDiffusionDisappearsAfterPreview`
- `testUnpublishWeekThrowsWhenLinkedDraftDisappearsAfterPreview`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/GridViewBuilderTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testBuildUsesDraftModeAndReturnsSpecialCategories`
- `testBuildUsesDiffusionModeForValidatedWeek`
- `testDraftModeHydratesRegularDraft`
- `testDraftModeLoadsRescheduledDraftUsingOriginalOccurrence`
- `testDraftModeAddsManualDraftToCorrectDay`
- `testDraftModeUsesFifteenMinutesForInvalidManualDuration`
- `testDraftModeIgnoresManualDraftOutsideWeek`
- `testDraftModeSortsManualDraftsByStartTime`
- `testDraftModeDoesNotAssignCancelledSegment`
- `testManualDraftHidesOverlappingCancelledGhost`
- `testGhostRemainsWhenManualDraftOnlyTouchesBoundary`
- `testNormalSegmentRemainsEvenWhenManualDraftOverlaps`
- `testDiffusionModeMarksEmptyRegularAixSegmentAsAix`
- `testDiffusionModeHydratesRegularValidatedSegment`
- `testDiffusionModeAssociatesCoveredRescheduledGhostWithEffectiveSegment`
- `testDiffusionModeDoesNotHydrateCancelledSegment`
- `testDiffusionModeAddsUnmatchedDiffusionAsReadonlyManualItem`
- `testDiffusionModeMarksUnmatchedAixDiffusionAsAix`
- `testDiffusionModeUsesFifteenMinutesForInvalidDuration`
- `testDiffusionModeSortsManualDiffusionsByStartTime`
- `testDiffusionOutsideWeekIsIgnoredAsManualItem`
- `testDiffusionModeDoesNotHydrateUnpublishedDiffusion`
- `testDiffusionModeKeepsRescheduledGhostWhenEffectiveSegmentDoesNotOverlapIt`
- `testDiffusionModeHydratesRescheduledSegmentAtEffectiveTime`
- `testDiffusionModeHydratesRescheduledSegmentFromPreviousWeek`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Service/GridConflictDetector.php](../../sitezinzine/src/Service/GridConflictDetector.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/InfosSoirRssServiceTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testGetLatestSortsItemsByPublicationDateAndAppliesLimit`
- `testGetLatestReturnsAllAvailableItemsWhenLimitIsHigherThanCount`
- `testGetLatestReturnsEmptyArrayAndLogsWhenCacheFails`
- `testCacheMissLoadsAndParsesValidRssFeed`
- `testCacheItemExpiresAfterFifteenMinutes`
- `testFeedWithoutChannelIsRejectedAndLogged`
- `testMalformedXmlIsRejectedAndLogged`
- `testItemWithoutEnclosureIsIgnored`
- `testItemWithEmptyEnclosureUrlIsIgnored`
- `testItemWithInvalidPublicationDateIsIgnored`
- `testInvalidItemsDoNotPreventValidItemsFromBeingReturned`
- `testHttpFailureIsCaughtAndLogged`

**Dépend principalement de :**

- [sitezinzine/src/Service/InfosSoirRssService.php](../../sitezinzine/src/Service/InfosSoirRssService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/LiveEmissionCreatorTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testCreateFromSlotCreatesEmission`
- `testCreateFromSlotUsesFifteenMinutesWhenSlotDurationIsNull`
- `testCreateFromSlotAddsCategoryUsersWithoutDuplicates`
- `testCreateFromSlotThrowsWhenRuleIsMissing`
- `testCreateFromSlotThrowsWhenCategoryIsMissing`
- `testCreateManualForCategoryCreatesEmission`
- `testCreateManualForCategoryUsesSixtyMinutesWhenDurationIsNull`
- `testCreateManualForCategoryUsesSixtyMinutesWhenDurationIsZero`
- `testCreateManualForCategoryThrowsWhenCategoryIsInactive`
- `testCreateManualForCategoryThrowsWhenCategoryIsSoftDeleted`
- `testCreateFromSlotThrowsWhenDefaultThemeIsMissing`
- `testCreateFromSlotAcceptsCategoryWithoutEditor`
- `testCreateFromSlotUsesCategoryEditor`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)
- [sitezinzine/src/Repository/UserRepository.php](../../sitezinzine/src/Repository/UserRepository.php)
- [sitezinzine/src/Service/LiveEmissionCreator.php](../../sitezinzine/src/Service/LiveEmissionCreator.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/Mp3ProcessorTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testStorageConfigurationIsIsolated`
- `testProcessRejectsCategoryWithoutValidSlug`
- `testProcessRejectsEmissionWithoutMp3Filename`
- `testProcessRejectsMissingSourceFile`
- `testProcessMovesMp3AndUpdatesEmission`
- `testDeleteRemovesMp3FileAndClearsEmission`
- `testDeleteDoesNothingWhenEmissionHasNoMp3`
- `testProcessWritesUserUsernameAsArtistTag`
- `testProcessWritesOldAnimatorsAsArtistTag`
- `testProcessEmbedsCategoryYearCoverAsPng`

**Dépend principalement de :**

- [sitezinzine/src/Entity/CategorieTagImage.php](../../sitezinzine/src/Entity/CategorieTagImage.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/PendingRebroadcastServiceTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/PendingRebroadcastServiceTest.php)

**Rôle :**

Tests unitaires PHPUnit, repositories et EntityManager simulés.

**Fonctionnalités principales :**

- `testCreateForGroupPersistsPendingWithoutFlushing`
- `testCreateForGroupRejectsEmptyAssignmentGroupKey`
- `testPopulateCreatesPendingWhenGroupHasOnlyTwoPublishedDiffusions`
- `testPopulateDoesNotCreatePendingAtThirdPublishedDiffusion`
- `testPopulateDoesNotCreatePendingAtFourthPublishedDiffusion`
- `testPopulateDoesNotCreatePendingWhenGroupIsAlreadyInPool`
- `testPopulateCreatesOnlyOnePendingForSeveralDiffusionsOfSameGroup`
- `testPopulateIgnoresUnpublishedDiffusions`
- `testPopulateIgnoresDiffusionWithoutAssignmentGroupKey`
- `testPopulateDoesNotFlush`
- `testPopulateEvaluatesEachGroupIndependently`
- `testPopulateEvaluatesDifferentEmissionsIndependently`
- `testPopulateDoesNotCreatePendingWhenCurrentPublicationHasThreePublishedDiffusions`
- `testPopulateDoesNotRecreateDismissedPending`
- `testPopulateKeepsDismissalScopedToAssignmentGroup`
- `testRestoreToPoolCreatesPendingWhenGroupDoesNotExist`
- `testRestoreToPoolReusesExistingActivePending`
- `testRestoreToPoolDoesNotRecreateDismissedPending`
- `testRestoreToPoolRejectsEmptyAssignmentGroupKey`
- `testRestoreToPoolCreatesPendingForAnotherEmissionDespiteDismissal`
- `testRestoreToPoolReusesOtherEmissionActivePendingDespiteDismissal`
- `testRestoreToPoolDoesNotCreatePendingWhenTargetEmissionIsDismissed`
- `testPopulateCreatesPendingForAnotherEmissionSharingSameGroup`
- `testPopulateCreatesOnePendingPerEmissionWhenGroupIsShared`
- `testPopulateCountsPublishedDiffusionsPerEmissionWhenGroupIsShared`
- `testPopulateIgnoresPendingOfAnotherEmissionSharingSameGroup`
- `testRestoreToPoolReusesPendingWhenEmissionInstancesHaveSameId`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)

**Utilisé notamment par :**

Suite PHPUnit.

**Points importants :**

Seuil par couple émission/groupe, exclusions dismissed, réemploi/restauration et insertions Doctrine non flushées ; repositories simulés. Voir aussi PendingRebroadcastServiceIntegrationTest pour la persistance réelle.

**Tests associés :**

Ce fichier définit les scénarios listés ; non exécutés pour cette tâche.

### sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php)

**Rôle :**

Scénarios du composant ; voir les méthodes et collaborateurs ci-dessous.

**Fonctionnalités principales :**

- `testMonthlyOriginChangePreservesHistoricalGroupsAndInvalidatesFutureGroups`
- `testFutureGroupWithoutFirstDraftStillRejectsSynchronization`
- `testRegularRebroadcastMovesWhenSlotScheduleChanges`
- `testNewRegularRebroadcastSlotReceivesSameEmission`
- `testRemovedRegularRebroadcastDoesNotCreateAdditionalPending`
- `testChronologicallyInvalidRegularRankDoesNotCreateAdditionalPending`
- `testIncompatibleManualRebroadcastWithoutOptionDoesNotReturnToPool`
- `testFirstOccurrenceDisappearingRemovesWholeFutureGroupAndExistingPending`
- `testFuturePublishedGroupInvalidationDoesNotDirectlyUnpublishDiffusions`
- `testHistoricalPublishedGroupIsCompletelyFrozen`
- `testInactiveRuleStillSynchronizesItsStructureWithoutInvalidatingWholeGroup`
- `testExplicitRuleInvalidationRemovesFutureGroupWithoutDirectlyUnpublishingDiffusions`
- `testExplicitRuleInvalidationKeepsHistoricalPublishedGroupFrozen`
- `testNewRegularSlotWithoutIdReceivesSameEmission`
- `testExistingRegularDraftCanUseUnpersistedReplacementSlot`
- `testExistingRegularDraftDetectsUnpersistedReplacementSlotEvenWhenScheduleIsUnchanged`
- `testFirstRegularDraftUpdatesWhenItsDurationChangesWithoutChangingOrigin`
- `testManualRebroadcastAfterRegularScheduleIsPreserved`
- `testExplicitRuleInvalidationRemovesManualRebroadcastFromFutureGroup`
- `testStructuralInvalidationPreservesDismissedPending`
- `testStructuralInvalidationRemovesActivePendingButPreservesDismissed`
- `testExplicitInvalidationPreservesDismissedPending`
- `testRemovedRegularRebroadcastDoesNotRestoreDismissedPending`
- `testInvalidManualRebroadcastDoesNotRestoreDismissedPending`
- `testRemovedRegularRankWithOptionPreservesOtherEmissionDismissalWithoutNewPending`
- `testInvalidManualRebroadcastCountsNewPendingDespiteOtherEmissionDismissal`
- `testRestoreToPoolDoesNotCreateDuplicateBeforeFlush`
- `testRegularRestoreWithoutAdditionalOptionDoesNotCreatePending`
- `testAuthorizedRegularRestoreDoesNotProposeAnotherExtraWhileOneIsPlaced`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/ProgrammationGridBuilderTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testBuildReturnsEmptyRadioWeekWithoutRules`
- `testInactiveRuleIsIgnored`
- `testDeletedRuleIsIgnored`
- `testInactiveAndDeletedSlotsAreIgnored`
- `testWeeklyFirstBroadcastCreatesSegment`
- `testMondayBelongsToLastDayOfRadioWeek`
- `testMissingStartTimeUsesMidnight`
- `testRuleWithoutCategoryUsesFallbackTitle`
- `testRebroadcastIsLinkedToFirstBroadcast`
- `testRebroadcastWithWeekOffsetCanComeFromPreviousFirstBroadcast`
- `testRuleValidFromExcludesEarlierOccurrences`
- `testRuleValidUntilExcludesLaterOccurrences`
- `testMutableValidityDatesAreSupported`
- `testEvenWeekParityCreatesOccurrenceOnEvenWeek`
- `testOddWeekParityCreatesOccurrenceOnOddWeek`
- `testUnknownWeekParityDoesNotExcludeOccurrence`
- `testMonthlyFirstOccurrenceCreatesSegment`
- `testMonthlyLastOccurrenceIsResolved`
- `testMonthlyIntervalCanExcludeMonth`
- `testSegmentsAreSortedByStartTime`
- `testSegmentsWithSameStartAreSortedByDuration`
- `testSameSlotOverlapProducesTotalConflict`
- `testSameRuleOverlapProducesContainedConflict`
- `testDifferentRulesProducePartialConflict`
- `testTouchingSegmentsDoNotConflict`
- `testMultipleConflictTypesAreMerged`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php)

**Rôle :**

Scénarios du composant ; voir les méthodes et collaborateurs ci-dessous.

**Fonctionnalités principales :**

- `testWeeklySlotsWithSameScheduleConflict`
- `testWeeklyOverlappingTimesConflict`
- `testWeeklyTouchingTimesDoNotConflict`
- `testWeeklySameEvenParityConflicts`
- `testWeeklyUnrestrictedParityConflictsWithEvenParity`
- `testWeeklyEvenAndOddParitiesDoNotConflict`
- `testWeeklyDifferentDaysDoNotConflict`
- `testMonthlySameOccurrenceConflicts`
- `testMonthlySameOccurrenceWithOverlappingTimesConflicts`
- `testMonthlyDifferentOccurrencesDoNotConflict`
- `testMonthlyFourthAndLastOccurrencesDoNotStructurallyConflict`
- `testMonthlySameIntervalAndSameAnchorConflict`
- `testMonthlySameIntervalWithShiftedAnchorDoesNotConflict`
- `testRulesWithDisjointValidityWindowsDoNotConflict`
- `testRulesWithOverlappingValidityWindowsConflict`
- `testInactiveCandidateDoesNotConflict`
- `testDeletedCandidateDoesNotConflict`
- `testCandidateDoesNotConflictWithItselfDuringEdit`
- `testRebroadcastConflictsWithAnotherRulesFirstBroadcast`
- `testRebroadcastConflictsWithItsOwnFirstBroadcast`
- `testInactiveRuleCanStillBeCheckedForReactivation`
- `testInactiveRuleWithNoConflictCanBeActivated`
- `testInactiveRuleWithConflictCannotBeActivated`
- `testInactiveRuleDetectsConflictBetweenItsOwnSlots`
- `testMonthlyRebroadcastWithDifferentOccurrenceDoesNotConflict`
- `testMonthlyRebroadcastWithSameOccurrenceConflicts`
- `testRebroadcastsFromDifferentMonthlyOccurrencesDoNotConflict`
- `testRebroadcastsFromSameMonthlyOccurrenceConflict`
- `testWeeklyRebroadcastsWithOppositeParitiesDoNotConflict`
- `testWeeklyRebroadcastsWithSameParityConflict`

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleSlotRepository.php)
- [sitezinzine/src/Service/ProgrammationRuleConflictChecker.php](../../sitezinzine/src/Service/ProgrammationRuleConflictChecker.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php)

**Rôle :**

Scénarios du composant ; voir les méthodes et collaborateurs ci-dessous.

**Fonctionnalités principales :**

- `testPublishedDraftMovedInsideSameWeekUnpublishesWeekBeforeSynchronization`
- `testPublishedDraftMovedToAnotherPublishedWeekUnpublishesBothWeeks`
- `testPublishedDraftMovedToUnpublishedWeekOnlyUnpublishesSourceWeek`
- `testUnpublishedGroupSynchronizesWithoutUnpublishingAnyWeek`
- `testNoStructuralChangeDoesNotUnpublishPublishedWeek`
- `testPublishedDraftReplacementByUnpersistedIdenticalSlotUnpublishesWeek`
- `testStructuralChangeDoesNotPartiallyUnpublishWhenOneAffectedWeekCannotBeUnpublished`
- `testAddingRegularRankIntoPublishedWeekUnpublishesDestinationWeekBeforeSynchronization`
- `testRemovingPublishedRegularRankUnpublishesItsWeekBeforeSynchronization`
- `testAddingRegularRankRenumbersRemainingPublishedManualRebroadcast`
- `testAddingRegularRankAfterPublishedManualRebroadcastUnpublishesItsWeekAndReturnsItToPending`
- `testRemovingFirstBroadcastUnpublishesWholeFutureGroupBeforeInvalidation`
- `testExplicitInvalidationUnpublishesWholeWeekAndRemovesFutureGroup`
- `testExplicitInvalidationUnpublishesEveryPublishedWeekOfFutureGroup`
- `testExplicitInvalidationKeepsHistoricalPublishedGroupFrozen`
- `testExplicitInvalidationDoesNothingWhenAffectedWeekCannotBeUnpublished`
- `testDisablingAdditionalOptionLeavesNoActivePending`
- `testDeletingRegularSlotDoesNotRestorePendingEvenWhenAdditionalOptionEnabled`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Repository/PendingRebroadcastRepository.php](../../sitezinzine/src/Repository/PendingRebroadcastRepository.php)
- [sitezinzine/src/Repository/ProgrammationRuleRepository.php](../../sitezinzine/src/Repository/ProgrammationRuleRepository.php)
- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)
- [sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

Scénarios présents, non exécutés pour cette mise à jour documentaire.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php)

**Rôle :** Scénarios de test présents, énumérés ci-dessous.

**Fonctionnalités principales :**

- `testNightGapCreatesNightAndDayPlaylistsWithCorrectImageKeys`
- `testNoVirtualPlaylistIsCreatedBetweenMidnightAndOne`
- `testRealMidnightInformationDiffusionIsKept`
- `testNightPlaylistCanFillOnlyPartOfNightGap`
- `testBuildCreatesClassicPlaylistBetweenTwoDaytimeItems`
- `testEmptyRegularSlotIsKeptAndNotReplacedByPlaylist`
- `testNightPlaylistCanBeCurrentItem`
- `testClassicPlaylistCanBeCurrentItem`
- `testDiffusionCanBeCurrentItem`
- `testItemsAreSortedBeforePlaylistGapsAreCreated`
- `testOverlappingItemsDoNotCreatePlaylistInsideOverlap`
- `testAdjacentProgrammedItemsDoNotCreatePlaylistBetweenThem`
- `testItemEndingAfterMidnightIsClippedToEndOfDay`
- `testCurrentItemChangesExactlyAtBoundary`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Service/PublicDailyScheduleBuilder.php](../../sitezinzine/src/Service/PublicDailyScheduleBuilder.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :**

- Voir [couverture](domains/infrastructure-tests.md#organisation-des-tests) ; assertions ne valent pas résultat d’exécution.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/PublicScheduleBuilderTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testBuildCreatesSevenDaysAndNormalizesStartTime`
- `testBuildCreatesCorrectSevenConsecutiveDays`
- `testEmptyRegularSlotIsVisibleWithItsCategory`
- `testPublishedDiffusionFillsRegularSlot`
- `testUnmatchedPublishedDiffusionIsVisibleAsManualItem`
- `testManualDiffusionComputesEndFromDurationWhenEndsAtIsMissing`
- `testCancelledRegularSlotIsNotVisible`
- `testRescheduledOriginIsHiddenAndNewPositionIsVisible`
- `testItemsAreSortedChronologicallyInsideDay`
- `testBuildHandlesItemOnLastDayOfWeek`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/PublicScheduleBuilder.php](../../sitezinzine/src/Service/PublicScheduleBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/RegularRebroadcastPlacementServiceTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/RegularRebroadcastPlacementServiceTest.php)

**Rôle :**

Tests unitaires PHPUnit du placement, collaborateurs simulés.

**Fonctionnalités principales :**

- `testPlaceRejectsPendingWithoutEmission`
- `testPlaceRejectsPendingWithoutAssignmentGroup`
- `testPlaceRejectsStartTimeNotAlignedToQuarterHour`
- `testPlaceRejectsRegularGroupWithoutRegularDraft`
- `testPlaceAllowsManualGroupWithoutRegularDraft`
- `testPlaceUsesFifteenMinutesWhenEmissionDurationIsInvalid`
- `testPlaceRejectsRegularRebroadcastBeforeLastRegularEnd`
- `testPlaceRejectsWhenRegularOverlapExists`
- `testPlaceRejectsWhenDraftOverlapExists`
- `testPlaceUsesPublishedRankForManualGroup`
- `testPlaceUsesHighestRegularRankAndRenumbersManualRebroadcasts`
- `testPlaceContinuesAfterPublishedManualRebroadcastAndRenumbersDrafts`
- `testPlaceDoesNotRemovePendingWhenPlacementFails`
- `testPlaceRejectsDismissedPendingWithoutAccessingRepositoriesOrDatabase`
- `testPlaceRejectsValidatedWeekWithoutCreatingDraftOrRemovingPending`
- `testPlaceChecksTargetWeekAndAllowsDraftWeek`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Service/GridPlacementConflictService.php](../../sitezinzine/src/Service/GridPlacementConflictService.php)
- [sitezinzine/src/Service/RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)

**Utilisé notamment par :**

Suite PHPUnit.

**Points importants :**

Gardes, groupe manuel sans régulier accepté, collisions, horaires/durée/rangs, conservation après refus ; pas de preuve de rollback SQL.

**Tests associés :**

Ce fichier définit les scénarios listés ; non exécutés pour cette tâche.

### sitezinzine/tests/Service/SafeFilenameNamerTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testConfigureRejectsMissingProperty`
- `testConfigureRejectsEmptyProperty`
- `testNameUsesDefaultTitreProperty`
- `testConfiguredPropertyIsUsed`
- `testSlugifiesAccentsSpacesAndSpecialCharacters`
- `testRepeatedSeparatorsAreCollapsed`
- `testMissingConfiguredPropertyThrowsNameGenerationException`
- `testEmptyPropertyValueThrowsNameGenerationException`
- `testNullPropertyValueThrowsNameGenerationException`
- `testObjectWithoutGetIdUsesGeneratedUniqueId`
- `testZeroIdIsKept`

**Dépend principalement de :**

- [sitezinzine/src/Service/SafeFilenameNamer.php](../../sitezinzine/src/Service/SafeFilenameNamer.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Service/WeeklyAnnouncementPrintBuilderTest.php

**Rôle :** Vérifie les décisions et résultats du service avec ses collaborateurs de test.

**Fonctionnalités principales :**

- `testBuildCallsRepositoryWithExpectedWeekBounds`
- `testBuildIgnoresDiffusionWithoutEmission`
- `testBuildIgnoresEmissionWithEmptyDescription`
- `testBuildIgnoresDescriptionContainingOnlyHtmlAndSpaces`
- `testBuildIgnoresPlaceholderDescription`
- `testBuildIgnoresAutomaticallyGeneratedDescription`
- `testBuildIgnoresEmissionWithoutId`
- `testBuildCreatesOneItemForValidEmission`
- `testBuildGroupsSeveralDiffusionsOfSameEmission`
- `testBuildKeepsDifferentEmissionsSeparate`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/InviteOldAnimateur.php](../../sitezinzine/src/Entity/InviteOldAnimateur.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Repository/DiffusionRepository.php](../../sitezinzine/src/Repository/DiffusionRepository.php)
- [sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php](../../sitezinzine/src/Service/WeeklyAnnouncementPrintBuilder.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Support/ControllerActionTestCase.php

**Rôle :** Infrastructure de test partagée : initialisation, doubles, fixtures ou transactions.

**Fonctionnalités principales :**

Support local ; pas une méthode de test autonome.

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Support/DoctrineTestTrait.php

**Rôle :** Infrastructure de test partagée : initialisation, doubles, fixtures ou transactions.

**Fonctionnalités principales :**

Support local ; pas une méthode de test autonome.

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Support/FormIntegrationTestCase.php

**Rôle :** Infrastructure de test partagée : initialisation, doubles, fixtures ou transactions.

**Fonctionnalités principales :**

Support local ; pas une méthode de test autonome.

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Support/FunctionalTestCase.php

**Rôle :** Infrastructure de test partagée : initialisation, doubles, fixtures ou transactions.

**Fonctionnalités principales :**

Support local ; pas une méthode de test autonome.

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Support/PublicControllerActionTestCase.php

**Rôle :** Infrastructure de test partagée : initialisation, doubles, fixtures ou transactions.

**Fonctionnalités principales :**

Support local ; pas une méthode de test autonome.

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Twig/Admin/GridTemplateTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Twig/Admin/GridTemplateTest.php)

**Rôle :**

KernelTestCase avec rendu Twig réel de admin/grille/_grid.html.twig.

**Fonctionnalités principales :**

- `testManualDiffusionBadgeUsesNombreDiffusion`
- `testValidatedManualRebroadcastIsStyledAsRebroadcast`
- `testValidatedFirstManualDiffusionIsNotStyledAsRebroadcast`

**Dépend principalement de :**



**Utilisé notamment par :**

Suite PHPUnit.

**Points importants :**

Badges/rangs 1, 2, 3 et classes manual-rebroadcast pour draftType manuel ou validated_diffusion. Aucun JavaScript, aucun panneau Parc.

**Tests associés :**

Ce fichier définit les scénarios listés ; non exécutés pour cette tâche.

### sitezinzine/tests/Twig/AppExtensionTest.php

**Rôle :** Vérifie le comportement Twig, des composants ou le rendu des pages d’erreur.

**Fonctionnalités principales :**

- `testHighlightsLiteralMatches`
- `testHighlightFilterRendersItsMarkupWithTwigAutoescapingEnabled`

**Dépend principalement de :**

- [sitezinzine/src/Twig/AppExtension.php](../../sitezinzine/src/Twig/AppExtension.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php

**Rôle :** Vérifie le comportement Twig, des composants ou le rendu des pages d’erreur.

**Fonctionnalités principales :**

- `testMountDefaultsToAnEmptyGroupWithoutSelectionOnFirstPage`
- `testMountNormalizesIdsAndKeepsOnlyTheFirstSelection`
- `testGoToPageClampsThePageWithoutChangingTheFilters`
- `testTogglingAThemeSelectsReplacesOrClearsItAndResetsPagination`
- `testThemesAreLoadedForTheWholeGroupEvenWhenOneIsSelected`
- `testRelatedEmissionsUsesTheActiveFilterAndCurrentPage`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Theme.php](../../sitezinzine/src/Entity/Theme.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Repository/ThemeRepository.php](../../sitezinzine/src/Repository/ThemeRepository.php)
- [sitezinzine/src/Twig/Components/RelatedEmissions.php](../../sitezinzine/src/Twig/Components/RelatedEmissions.php)

**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Twig/ErrorPagesHttpTest.php

**Rôle :** Vérifie le comportement Twig, des composants ou le rendu des pages d’erreur.

**Fonctionnalités principales :**

- `testUnknownUrlDisplaysCustom404Page`

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/Twig/ErrorPagesTest.php

**Rôle :** Vérifie le comportement Twig, des composants ou le rendu des pages d’erreur.

**Fonctionnalités principales :**

- `testGenericErrorPageRendersSuccessfully`
- `test404ErrorPageRendersSuccessfully`
- `test403ErrorPageRendersSuccessfully`
- `test500ErrorPageRendersSuccessfully`
- `testErrorPagesIncludeMainSiteStructure`
- `test500PageDoesNotExposeExceptionDetails`

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.

### sitezinzine/tests/bootstrap.php

**Rôle :** Bootstrap de la suite PHPUnit.

**Fonctionnalités principales :**

Support local ; pas une méthode de test autonome.

**Dépend principalement de :**



**Utilisé notamment par :**

Suite définie dans [phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist).


**Points importants :** examiner le setUp et les helpers pour distinguer test isolé, action directe et parcours HTTP ; les tests Doctrine nécessitent une base de test adaptée.

**Tests associés :**

Ce fichier est lui-même un test ou support ; voir ses assertions.


### sitezinzine/tests/Integration/PendingRebroadcastServiceIntegrationTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Integration/PendingRebroadcastServiceIntegrationTest.php)

**Rôle / couverture :** KernelTestCase avec DoctrineTestTrait, vrai service/repositories : couple émission/groupe indépendant (A=3, B=1 → seul B créé), idempotence entre deux appels sans flush, exclusion dismissed limitée à l’émission, manual_rebroadcast placé exclut seulement son émission. Appelle directement le populator après fixtures Diffusion : ne traverse pas publishWeek().

**Fonctionnalités principales :**

- `testPopulateCountsDiffusionsSeparatelyForEmissionsSharingSameGroup`
- `testPopulateDoesNotDuplicatePendingBeforeFlush`
- `testPopulateDoesNotRecreateDismissedPendingForSameEmission`
- `testPopulateIgnoresOnlyEmissionWithPlacedManualRebroadcast`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/Editeur.php](../../sitezinzine/src/Entity/Editeur.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)

**Tests associés :** Ce fichier est lui-même une suite ; assertions lues, sans exécution.


### sitezinzine/tests/Integration/GridPublicationRollbackTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Integration/GridPublicationRollbackTest.php)

**Rôle / couverture :** KernelTestCase avec DoctrineTestTrait : remplace le populator par un mock qui lève après le premier flush ; publishWeek() doit rollback. Vérifie via DBAL aucune Diffusion et statut initial draft ; ne teste pas le vrai populator ni la création positive du Pending.

**Fonctionnalités principales :**

- `testPublicationFailureInPendingPoolRollsBackDiffusionAndDraft`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php](../../sitezinzine/src/Service/PendingRebroadcastPopulatorInterface.php)

**Tests associés :** Ce fichier est lui-même une suite ; assertions lues, sans exécution.

### sitezinzine/tests/js/controllers/carousel_controller.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/carousel_controller.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `le passage en direct est prioritaire sur l’index de repli`
- `sans direct utilise le repli et détruit le slider à la déconnexion`
- `un élément sans classe glide n’instancie pas la bibliothèque`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/carousel_controller.js](../../sitezinzine/assets/controllers/carousel_controller.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Glide simulé : priorité direct, index de repli, montage/démontage.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/emission_form_controller.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/emission_form_controller.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `les valeurs de catégorie mettent à jour éditeur et durée via change natif`
- `la réponse construit les groupes/personnes en conservant sélection et statut`
- `un échec HTTP conserve la sélection existante`
- `changer de catégorie annule la requête précédente et disconnect annule la suivante`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/emission_form_controller.js](../../sitezinzine/assets/controllers/emission_form_controller.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Defaults de catégorie, URL/options/groupes, HTTP refusé et annulation des requêtes ; pas de garantie générale sur toutes les courses concurrentes.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/flatpickr_controller.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/flatpickr_controller.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `transmet les valeurs Stimulus et le locale sans monter de widget réel`
- `une reconnexion détruit l’ancien widget avant d’en créer un nouveau`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/flatpickr_controller.js](../../sitezinzine/assets/controllers/flatpickr_controller.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Flatpickr/locale simulés : options et destruction du widget au cycle de vie.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/api.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/api.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `GET transmet la requête AJAX et retourne les données`
- `un POST avec JSON illisible produit une erreur contrôlée`
- `une panne réseau reste une erreur et ne devient pas un succès`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/api.js](../../sitezinzine/assets/controllers/grid/api.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Payloads/headers, erreurs HTTP/métier, POST JSON invalide et panne réseau ; fetch simulé.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/arbitration.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/arbitration.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `un déplacement utilise l’origine et transmet la stratégie des rediffusions`
- `une réponse sans semaine cible ne lance pas de navigation`
- `un déplacement personnalisé incomplet est arrêté avant la requête`
- `une date personnalisée complète est transmise avec l’identité d’origine`
- `une annulation refusée par l’utilisateur ne fait pas de requête`
- `une annulation confirmée garde la position pour le rechargement`
- `le déplacement d’un conflit utilise l’origine et transmet la stratégie des rediffusions`
- `l’annulation d’un conflit utilise l’origine et transmet la stratégie des rediffusions`
- `refuser l’annulation ne demande pas quoi faire des rediffusions`
- `refuser l’annulation d’un conflit ne demande pas quoi faire des rediffusions`
- `annuler une occurrence ouvre les choix adaptés à une annulation`
- `Retour dans les choix de rediffusion abandonne l’annulation`
- `un déplacement d’une semaine ouvre les choix adaptés à ce déplacement`
- `Retour dans les choix de rediffusion abandonne le déplacement personnalisé`
- `un déplacement personnalisé ouvre les choix adaptés à ce déplacement`
- `Retour dans les choix de rediffusion abandonne le déplacement personnalisé`
- `un déplacement de conflit ouvre les choix du déplacement d’une semaine`
- `Retour dans les choix de rediffusion abandonne le déplacement d’un conflit`
- `annuler un conflit ouvre les choix adaptés à une annulation`
- `Retour dans les choix de rediffusion abandonne l’annulation d’un conflit`
- `Retour dans les choix de restauration abandonne la restauration de l’occurrence`
- `Retour dans les choix de restauration abandonne le retour au créneau d’origine`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/arbitration.js](../../sitezinzine/assets/controllers/grid/arbitration.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Dates d’origine, annulations confirmées/refusées, déplacements semaine/custom, stratégies contextuelles, dismiss sans POST et restauration ; navigation/fetch simulés.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/conflicts.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/conflicts.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `les conflits invalides ne rendent pas la sidebar inutilisable`
- `regroupe une occurrence et ses conflits sans dupliquer la sélection`
- `le résumé échappe les titres et indique le rang de rediffusion`
- `une occurrence déplacée propose un retour à l’origine et indexe les autres conflits`
- `une occurrence sélectionnée normale propose toutes les actions de résolution`
- `ne duplique pas la même occurrence si seul le segment sélectionné possède un segmentKey`
- `conserve deux occurrences du même slot lorsqu’elles ont des horaires différents`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/conflicts.js](../../sitezinzine/assets/controllers/grid/conflicts.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Déduplication, libellés/rangs et actions proposées pour la sélection et les autres occurrences ; teste le rendu, pas le moteur PHP.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/drafts.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/drafts.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `la corbeille accepte seulement les drafts manuels de grille en mode ponctuel`
- `un déplacement sauvegarde la position et attend la confirmation serveur`
- `un chevauchement refusé conserve le draft et ne navigue pas`
- `fermer la modale de suppression par le backdrop ne supprime rien`
- `la modale de rediffusions valide uniquement les dates complètes`
- `supprimer une rediffusion depuis la modale mémorise son emplacement puis recharge la grille`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/drafts.js](../../sitezinzine/assets/controllers/grid/drafts.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Déplacement/création, modes de suppression, validation de dates et suppression depuis la modale avec sauvegarde de startsAt puis reload. L’ancien test de constat de ReferenceError est remplacé par le scénario corrigé.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/dragDrop.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/dragDrop.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `le lundi de la semaine radio peut appartenir à l’année suivante`
- `dragstart mémorise la source et dragend nettoie les surbrillances`
- `un élément verrouillé ne déclenche aucun placement`
- `le placement visuel reste dans la journée et conserve la durée`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/dragDrop.js](../../sitezinzine/assets/controllers/grid/dragDrop.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Semaine radio/frontière d’année, verrouillage/non-bloquant, état dragstart/end, délégation et bornes de placement visuel ; géométrie simulée.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/emissions.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/emissions.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `affecter une occurrence sans propagation met à jour la carte et sa catégorie`
- `retirer une première diffusion prévient du retrait des rediffs et nettoie l’affectation`
- `un refus serveur ne transforme pas une sélection en affectation`
- `charger les candidats ponctuels filtre par catégorie et recherche puis rend la liste courte`
- `charger toutes les émissions ponctuelles demande la liste complète de la catégorie`
- `le rendu ponctuel crée le direct, les émissions draggables et propose de charger la suite`
- `créer un direct affecte immédiatement la nouvelle émission au créneau`
- `une affectation propagée recharge la grille sans modifier localement le post-it`
- `retirer une affectation propagée mémorise le créneau puis recharge toute la grille`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/emissions.js](../../sitezinzine/assets/controllers/grid/emissions.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Seuil de recherche, origine/extended, proposition de direct, affectation/catégorie, retrait et propagation/rechargement de projections.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/pendingRebroadcasts.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/pendingRebroadcasts.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `charge les cartes et leur historique sans autoriser du HTML dans les données`
- `la recherche locale ignore accents/casse et ne réduit pas le compteur total`
- `distingue un Parc vide et une recherche sans résultat`
- `en lecture seule les cartes restent consultables sans glisser-déposer`
- `ouvrir/fermer le panneau charge une fois et maintient aria-expanded`
- `la duplication bloque le bouton puis recharge le Parc`
- `un refus de duplication réactive le bouton et conserve la carte`
- `annuler la confirmation de suppression ne fait aucune requête`
- `une suppression confirmée consomme uniquement l’ID sélectionné et recharge`
- `le dépôt envoie l’horaire au serveur puis recharge sans carte optimiste`
- `un dépôt refusé conserve le Pending visible et ne recharge pas`
- `readonly interdit les trois mutations du Parc`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/pendingRebroadcasts.js](../../sitezinzine/assets/controllers/grid/pendingRebroadcasts.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Cartes, tooltip date/rang échappé, recherche accents/casse, états vide/retry/readonly, duplication/suppression/placement et erreurs. Pas de serveur réel ni DnD natif.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/postitRenderer.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/postitRenderer.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `un petit passage garde titre et catégorie sur une ligne sans badges`
- `le changement d’affectation retire les anciennes classes et le conflit`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/postitRenderer.js](../../sitezinzine/assets/controllers/grid/postitRenderer.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Priorité des variantes, badges/rangs, petits passages, titres échappés et retrait des anciennes classes.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/rebroadcastModal.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/rebroadcastModal.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `une rediffusion n’ouvre pas le choix réservé à la première diffusion`
- `un déplacement d’une semaine ne propose que les actions pertinentes`
- `un déplacement personnalisé propose les quatre stratégies avec des libellés explicites`
- `une annulation ne propose que de conserver ou annuler les rediffusions`
- `Escape abandonne l’action sans choisir de stratégie`
- `cliquer hors de la modale abandonne également l’action`
- `les cibles personnalisées proviennent des slots liés à la date d’origine`
- `un échec de chargement permet de revenir sans choisir de stratégie`
- `restaurer uniquement le créneau courant ne restaure pas les rediffusions`
- `restaurer aussi les rediffusions retourne le choix lié`
- `Retour abandonne la restauration sans choisir uniquement le créneau courant`
- `Échap abandonne la restauration`
- `cliquer en dehors de la modale abandonne la restauration`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/rebroadcastModal.js](../../sitezinzine/assets/controllers/grid/rebroadcastModal.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Choix adaptés à week/custom/cancel, cibles personnalisées, Escape/backdrop/Retour=dismiss et abandon de restauration ; fetch simulé.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/sidebar.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/sidebar.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `une semaine validée reste consultable sans proposer de mutations`
- `une sélection active en conflit propose les arbitrages et charge les candidats`
- `le ghost recouvert reste une exception distincte de l’émission programmée`
- `un ancien chargement de groupe ne remplace pas une nouvelle sélection`
- `un groupe chargé rattache la clé et échappe les libellés`
- `une ancienne sélection ne reprend pas la main après le chargement asynchrone des diffusions liées`
- `un créneau manuel ouvre la sidebar ponctuelle sans charger les candidats réguliers`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/sidebar.js](../../sitezinzine/assets/controllers/grid/sidebar.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Readonly/ghost/verrouillage, résumé d’exception, groupe chargé et garde de sélection après await ; mode ponctuel et propositions d’actions.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid/utils.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid/utils.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `échappe les textes sans permettre de créer du HTML`
- `utilise l’origine pour identifier une occurrence déplacée`
- `une identité incomplète interrompt l’action avec un message`
- `l’affectation met à jour la carte, la sidebar et les candidats`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid/utils.js](../../sitezinzine/assets/controllers/grid/utils.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Textes HTML inertes, identité d’origine, validation et affectation DOM/sidebar.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/grid_controller.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/grid_controller.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `readonly désactive le drag & drop au connect et bloque les mutations publiques`
- `les actions Stimulus changent les panneaux et mémorisent le mode`
- `les frappes successives déclenchent une seule recherche après 300 ms`
- `déconnecter retire le listener resize`
- `déconnecter annule les recherches différées encore en attente`
- `reconnecter le contrôleur ne duplique pas les listeners de drop sur les jours`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Vrais connect/actions/disconnect Stimulus ; readonly, panneaux/session, debounce 300 ms, annulation des timers à disconnect et absence de double listener drop après reconnexion.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/programmation_rule_slot_controller.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/programmation_rule_slot_controller.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `le mensuel active les champs avec intervalle par défaut et conserve weekOffset`
- `passer en hebdomadaire efface les données mensuelles mais garde le décalage`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/programmation_rule_slot_controller.js](../../sitezinzine/assets/controllers/programmation_rule_slot_controller.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Vrais targets/actions : mensuel, défauts et effacement en hebdomadaire sans perdre weekOffset.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/return_controller.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/return_controller.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `le lien transmet le chemin et les filtres à Turbo.visit`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/return_controller.js](../../sitezinzine/assets/controllers/return_controller.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Turbo.visit simulé et URL de retour, confirmation submit.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/js/controllers/turbo_controller.test.js

[Ouvrir le fichier](../../sitezinzine/tests/js/controllers/turbo_controller.test.js)

**Rôle :**

Scénarios JavaScript Vitest sous jsdom ; liste ci-dessous hors expansions test.each.

**Fonctionnalités principales :**

- `connect restaure lecture et volume sans exécuter de lecteur réel`
- `le bouton alterne lecture et pause avec mise à jour du libellé`
- `turbo:visit sauvegarde l’état et turbo:load retrouve le nouvel audio`
- `les événements de navigation n’agissent plus après disconnect`

**Dépend principalement de :**

- [sitezinzine/assets/controllers/turbo_controller.js](../../sitezinzine/assets/controllers/turbo_controller.js)
- [sitezinzine/tests/js/setup.js](../../sitezinzine/tests/js/setup.js)
- [sitezinzine/tests/js/support/dom.js](../../sitezinzine/tests/js/support/dom.js)

**Utilisé notamment par :**

Suite de tests ; les assertions sont présentes, sans résultat d’exécution revendiqué pour cette mise à jour.

**Points importants :**

Persistance audio/volume, play/pause et événements turbo:visit/load/disconnect ; média simulé.

**Tests associés :**

Ce fichier définit les scénarios listés.

### sitezinzine/tests/Controller/Admin/GridSidebarIdentityTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Controller/Admin/GridSidebarIdentityTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testPostitTransmitsTheSourceIdentityWithoutConfusingTables`

**Dépend principalement de :**



**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Controller/Admin/Mp3ErrorRecoveryTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Controller/Admin/Mp3ErrorRecoveryTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testRetryAfterTheFailedOperationClosedDoctrine`
- `testLoggerOutageStillAllowsRetryFromTheReturnedForm`

**Dépend principalement de :**

- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Controller/Admin/Mp3FailureHandlingTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Controller/Admin/Mp3FailureHandlingTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testFailureRollsBackAllEditorialChangesAndMp3References`
- `testFailureKeepsAnEditableFormWithSubmittedValues`
- `testPublicErrorExplainsTheProblemWithoutTechnicalDisclosure`
- `testIncidentIsCorrelatedBetweenPublicMessageAndTechnicalLog`
- `testBrokenLoggingCannotCompromiseTheOriginalOrEditorialRollback`
- `testCorrectedRequestCanBeResubmittedAfterFailure`

**Dépend principalement de :**



**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Controller/Admin/Mp3SafetyWorkflowTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Controller/Admin/Mp3SafetyWorkflowTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testFailedReplacementPreservesOriginalAndReferences`
- `testSuccessfulReplacementPublishesTaggedFileWithoutIntermediates`
- `testOriginalIsPresentUntilReplacementConfirmation`
- `testEditorialChangeRefreshesExistingMp3WithoutUpload`
- `testFailedEditorialReprocessingPreservesOriginal`
- `testEditorialChangeWithoutMp3DoesNotProcessFiles`

**Dépend principalement de :**

- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Controller/Admin/ProgrammationFormErrorsTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Controller/Admin/ProgrammationFormErrorsTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testGlobalErrorIsVisible`
- `testSymfonyCsrfErrorIsVisible`
- `testRejectedSubmissionKeepsSubmittedValues`
- `testGlobalAndFieldErrorsAreEachRenderedOnce`

**Dépend principalement de :**

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Form/ProgrammationRuleSlotType.php](../../sitezinzine/src/Form/ProgrammationRuleSlotType.php)
- [sitezinzine/src/Form/ProgrammationRuleType.php](../../sitezinzine/src/Form/ProgrammationRuleType.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Functional/GridOccurrenceCancellationWorkflowTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Functional/GridOccurrenceCancellationWorkflowTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testDirectCancellationMatchesRemovalThenCancellation`
- `testCancellationLeavesNoAssignmentOnCancelledOccurrences`
- `testCancellationWithdrawsPendingOfRemovedAssignment`
- `testRestoreDoesNotReassignCancelledEmission`
- `testRepeatedCancellationIsIdempotent`
- `testCancellationPreservesOtherGroupAndHistoricalDiffusion`
- `testCancellationFailureRollsBackAllBusinessWrites`
- `testCancellationKeepsPublishedDiffusionIdsButUnpublishesRemovedGroup`
- `testCancellingR1WithKeepRenumbersSurvivorsWithoutMovingThem`
- `testIsolatedR2CancellationPreservesR1AndRenumbersR3`
- `testKeepCancellationWithdrawsLegacyPendingWhenOptionDisabled`
- `testPastPublishedCancellationKeepsHistoryAndSupportsRevalidation`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Functional/RegularPendingVisibilityTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Functional/RegularPendingVisibilityTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testCalendarHidesUntilTheFollowingRadioWeek`
- `testAssignmentCreatesPendingImmediatelyBeforeAnyPublication`
- `testDisplayedWeekControlsVisibilityAndBackNavigationIndependentlyOfToday`
- `testTuesdayMidnightChangesTheDisplayedRadioWeek`
- `testTwoGroupsOfTheSameEmissionKeepTheirOwnEligibility`
- `testManualAdditionalRebroadcastDoesNotPostponeRegularEligibility`
- `testPublishedDraftsAndTheirLinkedDiffusionsKeepOneRegularCalendar`
- `testPublishedMovedOccurrenceUsesPublishedTimeInsteadOfDraftOrigin`
- `testArbitratedUnpublishedOccurrenceUsesItsEffectiveDestination`
- `testPostponingLastRegularOccurrenceCanHideAnAlreadyVisiblePending`
- `testLogicallyDeletedUnpublishedDraftDoesNotPostponeEligibility`
- `testCancelledLastOccurrenceLeavesEligibilityBasedOnSurvivingRegulars`
- `testManualPendingIsDeferredWhileNewNonRegularEmissionRemainsIndependent`
- `testIncompleteHistoricalCalendarKeepsCurrentVisibilityWithoutMutation`
- `testVoluntaryDismissalRemainsHiddenForEveryDisplayedWeek`
- `testDismissedRegularPendingIsNotRecreatedByRestorationOrRepeatedSameEmissionAssignment`
- `testCharacterizesHistoricalDiffusionWithoutIdentifiableRegularDraft`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/src/Service/PendingRebroadcastService.php](../../sitezinzine/src/Service/PendingRebroadcastService.php)
- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Functional/RegularPendingWeekContextTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Functional/RegularPendingWeekContextTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testExplicitInvalidWeekReturnsJson400`
- `testMissingWeekKeepsLegacyVisibilityAndMondayIsNormalizedLikeTheGrid`
- `testPartialUnidentifiableHistoryAlsoKeepsLegacyVisibility`
- `testRegularPendingWithoutAdditionalOptionKeepsLegacyVisibility`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Diffusion.php](../../sitezinzine/src/Entity/Diffusion.php)
- [sitezinzine/src/Entity/PendingRebroadcast.php](../../sitezinzine/src/Entity/PendingRebroadcast.php)
- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Service/Mp3CommitFailureTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/Mp3CommitFailureTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testThrownCommitRetainsBothVersionsAndReportsAnUncertainOutcome`

**Dépend principalement de :**

- [sitezinzine/src/Enum/Mp3FailureStage.php](../../sitezinzine/src/Enum/Mp3FailureStage.php)
- [sitezinzine/src/Exception/Mp3OperationFailure.php](../../sitezinzine/src/Exception/Mp3OperationFailure.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Service/Mp3EditorialStateTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/Mp3EditorialStateTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testInputsUsedByTheMp3ChangeTheEditorialState`
- `testEquivalentTagsAndUnrelatedFieldsDoNotChangeTheState`
- `testPersistedDateIsUsedEvenIfChangedBeforeControllerEntry`
- `testPersistedHostCollectionSnapshotIsIndependentOfEdits`
- `testArtistPriorityMatchesTheTagWriter`
- `testReplacedCollectionStillUsesPersistedMembersForTheBaseline`

**Dépend principalement de :**

- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Service/Mp3IncidentChannelTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/Mp3IncidentChannelTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testIncidentChannelDoesNotFlushOtherChannelsBufferedContext`

**Dépend principalement de :**



**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Service/Mp3IncidentReporterTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/Mp3IncidentReporterTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testPublicCategoryComesFromTheStageNotExceptionText`
- `testUncertainCommitDoesNotClaimRollbackOrOfferImmediateRetry`
- `testMissingPreservationProofIsNotTurnedIntoAClaim`
- `testConflictDoesNotPresentTheStaleOriginalAsTheCurrentDatabaseFile`
- `testLoggerFailureDoesNotReplaceTheBusinessError`
- `testDiagnosticOmitsArgumentsCredentialsAndPersonalEmail`
- `testSqlDiagnosticsKeepTheSqlStateWithoutQueryParameters`

**Dépend principalement de :**

- [sitezinzine/src/Enum/Mp3FailureStage.php](../../sitezinzine/src/Enum/Mp3FailureStage.php)
- [sitezinzine/src/Exception/Mp3OperationFailure.php](../../sitezinzine/src/Exception/Mp3OperationFailure.php)
- [sitezinzine/src/Service/Mp3IncidentReporter.php](../../sitezinzine/src/Service/Mp3IncidentReporter.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Service/Mp3PreparationTest.php

[Ouvrir le fichier](../../sitezinzine/tests/Service/Mp3PreparationTest.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `testPreparationLeavesOriginalAndEntityUntouched`
- `testPublishingNeverOverwritesAnExistingMp3`
- `testInvalidNewFileCannotDamageTheOriginal`
- `testOriginalIsDeletedOnlyAfterCommitConfirmation`
- `testRawVichUploadCannotBypassPrivatePreparation`

**Dépend principalement de :**

- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)
- [sitezinzine/src/Service/Mp3Replacement.php](../../sitezinzine/src/Service/Mp3Replacement.php)

**Points importants :** Scénarios présents, non exécutés pour cette mise à jour. Le répertoire ne suffit pas à qualifier le niveau : lire KernelTestCase/WebTestCase et les doubles.


### sitezinzine/tests/Support/check_mp3_storage.php

[Ouvrir le fichier](../../sitezinzine/tests/Support/check_mp3_storage.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

Objet de données / support sans méthode autonome.

**Dépend principalement de :**




### sitezinzine/tests/Support/Mp3FailureProbe.php

[Ouvrir le fichier](../../sitezinzine/tests/Support/Mp3FailureProbe.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `fail()`
- `onFlush()`
- `handle()`
- `containsOrigin()`
- `field()`
- `diagnosticText()`
- `containsSensitiveObject()`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)


### sitezinzine/tests/Support/Mp3FailureTestCase.php

[Ouvrir le fichier](../../sitezinzine/tests/Support/Mp3FailureTestCase.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `setUp()`
- `prepare()`
- `arm()`
- `disarm()`
- `send()`
- `sqlState()`
- `assertWitness()`
- `originalState()`
- `formState()`
- `responseText()`
- `controlledResponse()`
- `path()`
- `fixture()`
- `install()`
- `swap()`
- `captureLogs()`
- `tearDown()`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)
- [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../sitezinzine/src/Repository/CategorieTagImageRepository.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)


### sitezinzine/tests/Support/Mp3TestStorage.php

[Ouvrir le fichier](../../sitezinzine/tests/Support/Mp3TestStorage.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `initialize()`
- `root()`
- `cleanup()`

**Dépend principalement de :**




### sitezinzine/tests/Support/Mp3WorkflowFault.php

[Ouvrir le fichier](../../sitezinzine/tests/Support/Mp3WorkflowFault.php)

**Rôle :** Scénarios et supports locaux ; noms ci-dessous issus du fichier. Examiner ses assertions et doubles avant de conclure à une couverture intégrée.

**Fonctionnalités principales :**

- `onFlush()`

**Dépend principalement de :**

- [sitezinzine/src/Entity/Emission.php](../../sitezinzine/src/Entity/Emission.php)


## Configuration, migrations et limites du périmètre

Voir [Infrastructure et tests](domains/infrastructure-tests.md) pour les rôles de configuration et les migrations structurantes. Aucun fichier de dépendance, cache, build ou média n’est catalogué individuellement.

### src/Twig/HighlightExtension.php

**Rôle :** fichier vide à la racine Git, hors du src de l’application Symfony.

**Fonctionnalités principales :** aucune implémentation présente.

**Dépend principalement de :** aucune dépendance définie.

**Utilisé notamment par :** aucun appelant identifié ; le filtre actif est AppExtension dans sitezinzine/src.

**Points importants :** ne pas confondre les deux dossiers src.

**Tests associés :** aucun test direct identifié.

