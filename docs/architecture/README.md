# Architecture technique de Radio Zinzine

État documenté : code local du **4 novembre 2026**, y compris les fichiers de tests présents localement hors de l’inventaire Git. Documentation uniquement : aucun comportement applicatif modifié.

Application Symfony 7.4, cible PHP 8.3, située dans `sitezinzine/` à la racine Git. Les contrôleurs HTTP orchestrent formulaires, services et repositories Doctrine ; Twig affiche les pages et Encore/Stimulus pilote les interactions. La grille sépare règles récurrentes, occurrences projetées, affectations `DiffusionDraft` et lignes `Diffusion` conservées lors des cycles de publication.

Tous les chemins de cette documentation sont relatifs à la **racine Git**, pas au dossier Symfony. La documentation existante `docs/architecture/` est maintenue à cette racine ; les documents existants sous `sitezinzine/Docs/` sont conservés.

## Priorité : comprendre les rediffusions et la publication

Lire [Flux Draft -> Diffusion -> Draft](domains/grid.md#flux-draft---diffusion---draft), avec sélection exacte, routes, liens conservés, absence de recréation de drafts à la dévalidation et groupes inter-semaines. La section contient la liste de fichiers à transmettre pour analyser ce mécanisme et ses tests.

Une semaine est déduite des dates et statuts des lignes ; il n’existe pas d’entité Week. Une publication hebdomadaire n’est pas une validation atomique de tout un groupe sur plusieurs semaines. Les mutations structurelles de règles peuvent en revanche dévalider plusieurs semaines dans une même transaction avant de synchroniser les groupes modifiables. Les limites de filtrage/projection observées sont explicitées dans le domaine grille.

## Accès direct aux workflows

- [Grille : routes → services → données → interface → tests](domains/grid.md#navigation-par-workflow)
- [Conflits : comparer exactement le listing des règles et le détail des créneaux](domains/grid.md#affichage-des-conflits-sur-les-deux-écrans)
- [Hydratation : origine du Draft, horaire effectif de la Diffusion et tests des déplacements](domains/grid.md#semaine-draft-et-semaine-affichée-comme-validée)
- [Mutations : création, édition, activation, désactivation, suppression et previews](domains/grid.md#entrées-de-mutation-et-prévisualisations)
- [Émissions à diffuser : Pending dès le placement, publication, contrat JSON et glisser-déposer](domains/grid.md#contrat-json-et-frontend-du-parc)
- [Programme public, carrousel quotidien et playlists](domains/public-site.md#flux-du-programme)
- [Images configurables du site](domains/editorial.md#images-configurables-du-site)
- [Tests JavaScript : workflows, assertions et mocks](domains/grid.md#tests-javascript-et-interactions-actuelles)
- [Comptes : routes → services → formulaires → Twig → tests](domains/users-security.md#navigation-par-workflow)

## Index par domaine fonctionnel

| Domaine | Document |
| --- | --- |
| Grille, récurrences, affectations, arbitrages, publication et rediffusions | [grid.md](domains/grid.md) |
| Émissions, personnes associées, fichiers MP3 et fiches de direct | [emissions.md](domains/emissions.md) |
| Catégories, codes et couvertures annuelles | [categories.md](domains/categories.md) |
| Comptes, confirmation, approbation, rôles et permissions | [users-security.md](domains/users-security.md) |
| Catalogue, programme public, LiveComponent et API | [public-site.md](domains/public-site.md) |
| Annonces, événements, pages, images du site et TinyMCE | [editorial.md](domains/editorial.md) |
| Configuration, migrations, organisation des tests et limites d’exploitation | [infrastructure-tests.md](domains/infrastructure-tests.md) |

## Index par type de fichier

Les fiches individuelles donnent le rôle, les points d’entrée utiles, dépendances, appelants, contraintes et tests identifiés :

- [Controllers](files.md#controllers)
- [Entities](files.md#entities)
- [Repositories](files.md#repositories)
- [Services](files.md#services)
- [Forms](files.md#forms)
- [Security](files.md#security)
- [Commands](files.md#commands)
- [Event subscribers et listeners](files.md#event-subscribers-et-listeners)
- [Twig PHP](files.md#twig-php) et [templates Twig](files.md#templates-twig)
- [Stimulus / JavaScript](files.md#stimulus-et-javascript)
- [Tests et supports](files.md#tests)
- [Autres composants PHP](files.md#autres-composants-php) : Kernel, DTO, normaliseur, fonction DQL
- [Configuration et migrations](domains/infrastructure-tests.md)

Recherche par concept : [search-index.md](search-index.md). Pour une recherche de fichier, rechercher son nom complet dans [files.md](files.md) ; chaque fichier applicatif PHP y possède une fiche, sans inventaire des getters/setters triviaux.

## Où chercher quand...

### Je cherche la génération de la grille

- [sitezinzine/src/Service/ProgrammationGridBuilder.php](../../sitezinzine/src/Service/ProgrammationGridBuilder.php)
- [sitezinzine/src/Service/GridViewBuilder.php](../../sitezinzine/src/Service/GridViewBuilder.php)

### Je cherche l’affectation d’une émission régulière

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)

### Je cherche les rediffusions

- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/GridRebroadcastCoverageService.php](../../sitezinzine/src/Service/GridRebroadcastCoverageService.php)

### Je cherche les DiffusionDraft

- [sitezinzine/src/Entity/DiffusionDraft.php](../../sitezinzine/src/Entity/DiffusionDraft.php)
- [sitezinzine/src/Repository/DiffusionDraftRepository.php](../../sitezinzine/src/Repository/DiffusionDraftRepository.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)

### Je cherche la validation/publication d’une semaine

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)

### Je cherche la dévalidation d’une semaine

- [sitezinzine/src/Service/GridUnpublicationService.php](../../sitezinzine/src/Service/GridUnpublicationService.php)
- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)

### Je cherche la création des Diffusion

- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/src/Controller/Admin/DiffusionController.php](../../sitezinzine/src/Controller/Admin/DiffusionController.php)

### Je cherche les conflits de grille

- [sitezinzine/src/Service/GridConflictDetector.php](../../sitezinzine/src/Service/GridConflictDetector.php)
- [sitezinzine/src/Service/GridPublicationService.php](../../sitezinzine/src/Service/GridPublicationService.php)
- [sitezinzine/assets/controllers/grid/conflicts.js](../../sitezinzine/assets/controllers/grid/conflicts.js)

### Je cherche les déplacements de créneaux

- [sitezinzine/src/Controller/Admin/GrilleController.php](../../sitezinzine/src/Controller/Admin/GrilleController.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)
- [sitezinzine/assets/controllers/grid/arbitration.js](../../sitezinzine/assets/controllers/grid/arbitration.js)

### Je cherche les suppressions de créneaux

- [sitezinzine/src/Service/GridAssignmentService.php](../../sitezinzine/src/Service/GridAssignmentService.php)
- [sitezinzine/src/Controller/Admin/GridDraftController.php](../../sitezinzine/src/Controller/Admin/GridDraftController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)

### Je cherche les règles de programmation

- [sitezinzine/src/Entity/ProgrammationRule.php](../../sitezinzine/src/Entity/ProgrammationRule.php)
- [sitezinzine/src/Entity/ProgrammationRuleSlot.php](../../sitezinzine/src/Entity/ProgrammationRuleSlot.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleController.php)
- [sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php](../../sitezinzine/src/Controller/Admin/ProgrammationRuleSlotController.php)

### Je cherche les exceptions / arbitrages

- [sitezinzine/src/Entity/GridSlotArbitration.php](../../sitezinzine/src/Entity/GridSlotArbitration.php)
- [sitezinzine/src/Repository/GridSlotArbitrationRepository.php](../../sitezinzine/src/Repository/GridSlotArbitrationRepository.php)
- [sitezinzine/src/Service/GridOccurrenceProjectionService.php](../../sitezinzine/src/Service/GridOccurrenceProjectionService.php)

### Je cherche l’affichage Twig de la grille

- [sitezinzine/templates/admin/grille/index.html.twig](../../sitezinzine/templates/admin/grille/index.html.twig)
- [sitezinzine/templates/admin/grille/_grid.html.twig](../../sitezinzine/templates/admin/grille/_grid.html.twig)
- [sitezinzine/templates/admin/grille/print.html.twig](../../sitezinzine/templates/admin/grille/print.html.twig)
- [sitezinzine/templates/admin/grille/print_announcements.html.twig](../../sitezinzine/templates/admin/grille/print_announcements.html.twig)

### Je cherche le JavaScript/Stimulus de la grille

- [sitezinzine/assets/controllers/grid_controller.js](../../sitezinzine/assets/controllers/grid_controller.js)
- [sitezinzine/assets/controllers/grid/sidebar.js](../../sitezinzine/assets/controllers/grid/sidebar.js)
- [sitezinzine/assets/controllers/grid/drafts.js](../../sitezinzine/assets/controllers/grid/drafts.js)
- [sitezinzine/assets/controllers/grid/emissions.js](../../sitezinzine/assets/controllers/grid/emissions.js)

### Je cherche le Parc à rediffusion

- [Flux, routes JSON et frontend actuel](domains/grid.md#parc-à-rediffusion)
- [PendingRebroadcastController.php](../../sitezinzine/src/Controller/Admin/PendingRebroadcastController.php)
- [RegularRebroadcastPlacementService.php](../../sitezinzine/src/Service/RegularRebroadcastPlacementService.php)

### Je cherche les modifications de règles et le gel historique

- [Diagnostic structurel](domains/grid.md#diagnostic-structurel)
- [Orchestration transactionnelle](domains/grid.md#orchestration-transactionnelle)
- [Synchronisation et gel historique](domains/grid.md#synchronisation-et-gel-historique)
- [ProgrammationRuleMutationService.php](../../sitezinzine/src/Service/ProgrammationRuleMutationService.php)
- [ProgrammationAssignmentSynchronizer.php](../../sitezinzine/src/Service/ProgrammationAssignmentSynchronizer.php)

### Je cherche le renvoi de confirmation, le profil ou les mots de passe

- [Comptes, routes, limites et tests](domains/users-security.md)
- [RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)
- [ProfileController.php](../../sitezinzine/src/Controller/Admin/ProfileController.php)
- [ResetPasswordController.php](../../sitezinzine/src/Controller/ResetPasswordController.php)

### Je cherche l’authentification

- [sitezinzine/config/packages/security.yaml](../../sitezinzine/config/packages/security.yaml)
- [sitezinzine/src/Security/UserChecker.php](../../sitezinzine/src/Security/UserChecker.php)
- [sitezinzine/src/Controller/SecurityController.php](../../sitezinzine/src/Controller/SecurityController.php)
- [sitezinzine/src/Controller/RegistrationController.php](../../sitezinzine/src/Controller/RegistrationController.php)

### Je cherche les autorisations

- [sitezinzine/config/packages/security.yaml](../../sitezinzine/config/packages/security.yaml)
- [sitezinzine/src/Security/AccessDeniedHandler.php](../../sitezinzine/src/Security/AccessDeniedHandler.php)
- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/tests/Functional/AuthorizationTest.php](../../sitezinzine/tests/Functional/AuthorizationTest.php)

### Je cherche la gestion des émissions

- [sitezinzine/src/Controller/Admin/EmissionController.php](../../sitezinzine/src/Controller/Admin/EmissionController.php)
- [sitezinzine/src/Form/EmissionType.php](../../sitezinzine/src/Form/EmissionType.php)
- [sitezinzine/src/Repository/EmissionRepository.php](../../sitezinzine/src/Repository/EmissionRepository.php)
- [sitezinzine/src/Service/Mp3Processor.php](../../sitezinzine/src/Service/Mp3Processor.php)

### Je cherche les catégories

- [sitezinzine/src/Controller/Admin/CategorieController.php](../../sitezinzine/src/Controller/Admin/CategorieController.php)
- [sitezinzine/src/Entity/Categories.php](../../sitezinzine/src/Entity/Categories.php)
- [sitezinzine/src/Repository/CategoriesRepository.php](../../sitezinzine/src/Repository/CategoriesRepository.php)
- [sitezinzine/src/Form/CategorieType.php](../../sitezinzine/src/Form/CategorieType.php)

### Je cherche les utilisateurs

- [sitezinzine/src/Controller/Admin/UserController.php](../../sitezinzine/src/Controller/Admin/UserController.php)
- [sitezinzine/src/Entity/User.php](../../sitezinzine/src/Entity/User.php)
- [sitezinzine/src/Form/UserRolesType.php](../../sitezinzine/src/Form/UserRolesType.php)
- [sitezinzine/src/Security/UserChecker.php](../../sitezinzine/src/Security/UserChecker.php)

### Je cherche les tests associés à une fonctionnalité

- [sitezinzine/tests/Integration/GridPublicationCycleTest.php](../../sitezinzine/tests/Integration/GridPublicationCycleTest.php)
- [sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php](../../sitezinzine/tests/Controller/Admin/GridDraftControllerTest.php)
- [sitezinzine/tests/Functional/AuthorizationTest.php](../../sitezinzine/tests/Functional/AuthorizationTest.php)
- [sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php](../../sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php)
- [sitezinzine/phpunit.xml.dist](../../sitezinzine/phpunit.xml.dist)

## Maintenir et interpréter cette documentation

Après une modification métier, actualiser d’abord le flux du domaine, puis les fiches des fichiers concernés et les mots-clés du dictionnaire. Après ajout/suppression de fichier, vérifier l’inventaire et les liens. Les tests référencés constituent des scénarios présents, pas une certification d’exécution ni une couverture totale.

Les dépendances et appelants de la cartographie reposent sur les références statiques : les imports peuvent inclure une classe seulement citée et l’autowiring peut relier un service sans appel explicite. Les sections de domaine donnent les chaînes d’exécution vérifiées dans les corps de méthodes. Les responsabilités non établies, fichiers vides et actions inachevées sont signalés. Les fichiers générés, vendor, var, node_modules et ressources tierces sont exclus.

Les migrations sont expliquées globalement avec les quelques évolutions déterminantes du modèle. Les fichiers d’exploitation existants ne sont pas remplacés par cette documentation.

## Vérification documentaire

Relecture du 4 novembre 2026 : règles/conflits, mutations, publication, annulations, Parc, comptes et autorisations confrontés au code et aux assertions locales. Inventaire PHP : 132 fichiers applicatifs et 156 fichiers tests/support ; 110 templates Twig et 18 suites Vitest. Présence locale des tests ignorés par Git ne signifie pas livraison distante.

Chemins, méthodes et liens internes contrôlés ; find/findBy héritées de Doctrine distinguées des méthodes applicatives. Aucune suite exécutée et aucune couverture revendiquée ici. Les évolutions locales préexistantes sont documentées sans les modifier. Limites d’interprétation dans les domaines.
