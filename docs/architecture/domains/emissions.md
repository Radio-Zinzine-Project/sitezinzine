# Émissions et médias

[Accueil](../README.md) · [Fiches par fichier](../files.md) · [Grille](grid.md)

## Fichiers et responsabilités

| Fichiers | Rôle |
| --- | --- |
| [sitezinzine/src/Entity/Emission.php](../../../sitezinzine/src/Entity/Emission.php) | Fiche, métadonnées audio, personnes, catégorie/thème/éditeur, états automatique/à compléter/live et suppression logique. |
| [sitezinzine/src/Controller/Admin/EmissionController.php](../../../sitezinzine/src/Controller/Admin/EmissionController.php) | Mes émissions, recherche globale, création, édition, suppression et complétion ; endpoint de personnes autorisées pour une catégorie. |
| [sitezinzine/src/Repository/EmissionRepository.php](../../../sitezinzine/src/Repository/EmissionRepository.php) | Requêtes public/admin, recherche par mots, dates, personnes, thèmes et catégories ; candidats de programmation. |
| [sitezinzine/src/Form/EmissionType.php](../../../sitezinzine/src/Form/EmissionType.php) | Champs, uploads et événements de formulaire ; choix de personnes recalculés à la soumission. |
| [sitezinzine/src/Form/EmissionSearchType.php](../../../sitezinzine/src/Form/EmissionSearchType.php) | Recherche GET avec filtres, sans CSRF. |
| [sitezinzine/src/Service/EmissionUserChoicesProvider.php](../../../sitezinzine/src/Service/EmissionUserChoicesProvider.php) | Choix actuels/historiques/hors catégorie et libellés selon les droits. |
| [sitezinzine/src/Service/Mp3Processor.php](../../../sitezinzine/src/Service/Mp3Processor.php) | Tags audio, rangement du fichier et mise à jour du chemin/URL. |
| [sitezinzine/src/Service/SafeFilenameNamer.php](../../../sitezinzine/src/Service/SafeFilenameNamer.php) | Nom de fichier pour les mappings Vich. |
| [sitezinzine/src/Service/LiveEmissionCreator.php](../../../sitezinzine/src/Service/LiveEmissionCreator.php) | Fiches automatiques à compléter depuis la grille. |
| [sitezinzine/src/Entity/InviteOldAnimateur.php](../../../sitezinzine/src/Entity/InviteOldAnimateur.php), [Theme.php](../../../sitezinzine/src/Entity/Theme.php), [Editeur.php](../../../sitezinzine/src/Entity/Editeur.php) | Personnes sans compte, classement thématique et éditeur ; CRUD distincts. |

## Création et édition

Le contrôleur administratif reçoit le formulaire et lui transmet les capacités de choix : catégories étendues pour l’administrateur, utilisateurs étendus pour le super-administrateur. Le formulaire utilise les événements Symfony pour recalculer les choix avec la catégorie soumise ; le JavaScript n’est pas l’unique endroit de décision.

[sitezinzine/assets/controllers/emission_form_controller.js](../../../sitezinzine/assets/controllers/emission_form_controller.js) synchronise les valeurs par défaut éditeur/durée et récupère les choix de personnes. Le provider conserve les associations historiques de l’émission et distingue ces personnes des titulaires actuels de la catégorie. Les invités et anciens animateurs sont des personnes distinctes de `User` ; le formulaire reconstruit leur association à l’émission.

Le modèle vérifie la présence d’un utilisateur ou ancien animateur. La fiche contient aussi `ref`, conservé comme donnée historique ; il ne remplace pas les relations `users` dans les contrôles actuels.

Les écrans sont [create.html.twig](../../../sitezinzine/templates/admin/emission/create.html.twig), [edit.html.twig](../../../sitezinzine/templates/admin/emission/edit.html.twig), [show.html.twig](../../../sitezinzine/templates/admin/emission/show.html.twig), [index.html.twig](../../../sitezinzine/templates/admin/emission/index.html.twig) et [admin/recherche.html.twig](../../../sitezinzine/templates/admin/recherche.html.twig).

## MP3 et images

Les mappings sont dans [sitezinzine/config/packages/vich_uploader.yaml](../../../sitezinzine/config/packages/vich_uploader.yaml). EmissionController::edit() délègue les uploads à Mp3Replacement::replace(), les changements éditoriaux pertinents sans upload à reprocess(), sinon flush simple. Mp3Processor::prepare()/publish() préparent une copie privée, vérifient les tags et publient un candidat, sous CODE/année. Mp3UploadGuard refuse l’upload Vich brut contournant ce parcours. La couverture annuelle provient de [CategorieTagImageRepository.php](../../../sitezinzine/src/Repository/CategorieTagImageRepository.php). Mp3Replacement coordonne verrou SQL, flush et commit ; ne retire l’ancien fichier qu’après commit durable et absence de référence. Commit incertain : fichiers conservés à réconcilier et reprise automatique bloquée. Mp3IncidentReporter produit le diagnostic ; edit() réaffiche le formulaire en 422 ou 409 selon la possibilité de reprise. Suppression explicite : Mp3Processor::delete(). Fiches et tests Mp3* dans files.md.

Les chemins et l’URL de base sont configurés dans [sitezinzine/config/services.yaml](../../../sitezinzine/config/services.yaml). Le domaine audio est une valeur fixée dans cette configuration, pas déduit automatiquement de la requête HTTP. Une modification de cette valeur ne réécrit pas les anciennes URL déjà stockées.

## Recherche et visibilité

`paginateEmissionsAdmin()` filtre par utilisateur pour « mes émissions », avec recherche/catégorie/thème/complétion. `findBySearchAdmin()` sert la recherche globale. `findBySearch()` côté public ajoute notamment l’exigence d’une URL audio non vide. Les variantes de requêtes n’ont pas toutes les mêmes filtres : consulter leur corps avant de réutiliser une méthode pour une autre visibilité.

La recherche publique transmet `public_only=true` à EmissionSearchType : seuls les choix de catégories ayant une émission non supprimée avec URL audio non vide sont proposés ; cette option vaut false par défaut pour les autres usages. `createLatestByCategoryQueryBuilder()` exige désormais une URL non nulle/non vide pour la fiche publique de catégorie, mais n’ajoute pas de filtre deletedAt dans cette méthode. La route publique `emission.index` a été retirée ; fiche et recherche subsistent dans EmissionShowController.

Les listes régulières/ponctuelles de la grille sont décrites dans [grid.md](grid.md). Les thèmes peuvent aussi être regroupés selon les IDs définis dans `EmissionRepository::getThemeGroups()`.

`Emission::softDelete()` renseigne `deletedAt`. Les fichiers médias ne sont pas systématiquement effacés par cette transition ; ne pas assimiler une suppression logique à une purge de médias.

## Autorisations métier

Sous le ROLE_USER global de [EmissionController.php](../../../sitezinzine/src/Controller/Admin/EmissionController.php), l’édition (`admin.emission.edit`), la complétion (`admin.emission.mark_completed`) et la suppression (`DELETE /admin/emission/{id}`, `admin.emission.delete`) exigent un administrateur ou un utilisateur associé à `emission.users`. ROLE_EDITOR seul ne donne pas accès aux émissions des autres. La suppression vérifie cette condition côté serveur **avant** le CSRF `delete{id}`, puis effectue le soft delete. Être titulaire actuel de la catégorie ne remplace pas l’association à l’émission pour ce contrôle.

Le choix étendu des catégories relève de ROLE_ADMIN ; l’extension des personnes à tous les comptes relève de ROLE_SUPER_ADMIN dans EmissionType/EmissionUserChoicesProvider. [partials/_emission_card.html.twig](../../../sitezinzine/templates/partials/_emission_card.html.twig) masque les actions selon ces permissions ; l’autorisation HTTP reste dans le contrôleur. La hiérarchie transversale est décrite dans [users-security.md](users-security.md).

Les cartes partagées distinguent les animateurs actuels (`emission.users`), anciens animateurs (`inviteOldAnimateurs` avec `ancienanimateur=true`) et invités (false), avec repli d’image émission → catégorie → thème → image par défaut. Les fiches publiques/admin restent respectivement `home/show.html.twig` et `admin/emission/show.html.twig`.

## Directs à compléter

`LiveEmissionCreator` persiste une fiche avec informations de catégorie, titulaires lus en base et thème ID 15. `markAsAutoGenerated()` marque la fiche comme à compléter. Le tableau de bord [AdminController.php](../../../sitezinzine/src/Controller/Admin/AdminController.php) et [admin/index.html.twig](../../../sitezinzine/templates/admin/index.html.twig) présentent les fiches en attente ; les routes/formulaires de complétion restent dans EmissionController/EmissionType. La publication de grille ne signifie pas que la fiche dispose déjà de son MP3.

`EmissionController::show()` lit DiffusionRepository::findAllByEmission() ; malgré le nom « All », cette méthode filtre maintenant publicationStatus=published. La même restriction est présente dans findLatestByEmission(). Les occurrences unpublished restent consultables par findByAssignmentGroupKey() pour les workflows de grille, sans être incluses dans cette fiche d’émission. [DiffusionRepositoryTest.php](../../../sitezinzine/tests/Repository/DiffusionRepositoryTest.php), testFindAllByEmissionReturnsOnlyPublishedRowsOrderedDescending(), vérifie ce filtre.

## Tests

- [sitezinzine/tests/Controller/Admin/EmissionControllerTest.php](../../../sitezinzine/tests/Controller/Admin/EmissionControllerTest.php) : actions administratives.
- [sitezinzine/tests/Entity/EmissionTest.php](../../../sitezinzine/tests/Entity/EmissionTest.php), [EmissionTypeTest.php](../../../sitezinzine/tests/Form/EmissionTypeTest.php), [EmissionSearchTypeTest.php](../../../sitezinzine/tests/Form/EmissionSearchTypeTest.php) : modèle et formulaires.
- [sitezinzine/tests/Repository/EmissionRepositoryTest.php](../../../sitezinzine/tests/Repository/EmissionRepositoryTest.php) : sélections et filtres.
- [sitezinzine/tests/Service/Mp3ProcessorTest.php](../../../sitezinzine/tests/Service/Mp3ProcessorTest.php), [SafeFilenameNamerTest.php](../../../sitezinzine/tests/Service/SafeFilenameNamerTest.php), [LiveEmissionCreatorTest.php](../../../sitezinzine/tests/Service/LiveEmissionCreatorTest.php) : effets sur médias et génération de fiches.
- [sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php](../../../sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php) : associations de personnes selon catégorie et permissions.
- [sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php](../../../sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php) : recherche, filtres et pagination publiques.

Les fiches des contrôleurs/repos/formulaires Theme, Editeur et InviteOldAnimateur ainsi que leurs tests sont dans [files.md](../files.md).

Tests JS associés : [emission_form_controller.test.js](../../../sitezinzine/tests/js/controllers/emission_form_controller.test.js) vérifie defaults, requêtes/options et annulations avec Stimulus/jsdom ; cela ne remplace pas les tests de permissions PHP.
