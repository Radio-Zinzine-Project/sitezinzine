# Site public et API

[Accueil](../README.md) · [Cartographie](../files.md) · [Émissions](emissions.md)

## Contrôleurs et données

| Fichiers | Responsabilité |
| --- | --- |
| [sitezinzine/src/Controller/HomeController.php](../../../sitezinzine/src/Controller/HomeController.php) | Accueil, programme hebdomadaire, pages par slug, événements et Infos Soir. |
| [sitezinzine/src/Controller/EmissionShowController.php](../../../sitezinzine/src/Controller/EmissionShowController.php) | Fiche et recherche d’émissions ; aucune action index actuelle sous /emission/. |
| [sitezinzine/src/Controller/CategoriesShowsController.php](../../../sitezinzine/src/Controller/CategoriesShowsController.php) | Catégorie publique et émissions associées. |
| [sitezinzine/src/Service/PublicScheduleBuilder.php](../../../sitezinzine/src/Service/PublicScheduleBuilder.php) | Combine occurrences projetées et Diffusion publiées sur sept jours pour /programme et le programme quotidien. |
| [sitezinzine/src/Service/InfosSoirRssService.php](../../../sitezinzine/src/Service/InfosSoirRssService.php) | Flux audio distant avec cache, tri et repli vide sur erreur. |
| [sitezinzine/src/Twig/Components/RelatedEmissions.php](../../../sitezinzine/src/Twig/Components/RelatedEmissions.php) | Filtre thématique et pagination avec Symfony UX LiveComponent. |
| [sitezinzine/src/Twig/AppExtension.php](../../../sitezinzine/src/Twig/AppExtension.php) | Filtre highlight pour la recherche. |
| [sitezinzine/src/Controller/API/CategoriesController.php](../../../sitezinzine/src/Controller/API/CategoriesController.php) et [EmissionsController.php](../../../sitezinzine/src/Controller/API/EmissionsController.php) | Endpoints JSON, distincts du rendu Twig. |
| [sitezinzine/src/Normalizer/PaginationNormalizer.php](../../../sitezinzine/src/Normalizer/PaginationNormalizer.php) | Pagination JSON items/total/page/lastPage. |

Entités principales : [Emission.php](../../../sitezinzine/src/Entity/Emission.php), [Diffusion.php](../../../sitezinzine/src/Entity/Diffusion.php), [Categories.php](../../../sitezinzine/src/Entity/Categories.php), [Theme.php](../../../sitezinzine/src/Entity/Theme.php), [Page.php](../../../sitezinzine/src/Entity/Page.php), [Evenement.php](../../../sitezinzine/src/Entity/Evenement.php). Requêtes dans [EmissionRepository.php](../../../sitezinzine/src/Repository/EmissionRepository.php), [DiffusionRepository.php](../../../sitezinzine/src/Repository/DiffusionRepository.php), [PageRepository.php](../../../sitezinzine/src/Repository/PageRepository.php), [EvenementRepository.php](../../../sitezinzine/src/Repository/EvenementRepository.php) et [ThemeRepository.php](../../../sitezinzine/src/Repository/ThemeRepository.php).

## Flux du programme

`HomeController::programme()` → [PublicScheduleBuilder::build()](../../../sitezinzine/src/Service/PublicScheduleBuilder.php) → `ProgrammationGridBuilder::buildForWeek()` → `GridOccurrenceProjectionService::applyForWeek()` + `DiffusionRepository::findPublishedByWeek()` → [home/programme.html.twig](../../../sitezinzine/templates/home/programme.html.twig). Les drafts ne sont pas lus ; les Diffusion unpublished sont exclues.

- Les occurrences non bloquantes, annulées ou origines déplacées sont écartées. Le rattachement d’une Diffusion se fait par horaire exact `Y-m-d H:i:s`, pas par slot/groupe. Une seule ligne est conservée par clé dans l’index.
- Un créneau sans émission publiée devient `empty_regular` avec sa catégorie ; un créneau rempli devient `diffusion`, `isRegular=true`, avec les bornes du segment. Les Diffusion restantes deviennent des éléments non réguliers, avec `endsAt` ou durée Diffusion/Emission/15 minutes. Tri chronologique par jour.
- Une Diffusion publiée non rattachée reste affichable comme élément non régulier, même si une occurrence à cet horaire a été écartée par projection ; le service ne dépublie aucune ligne.
- `build()` normalise à minuit et couvre sept jours, mais ne recale pas lui-même la date au mardi : cette responsabilité reste chez l’appelant.

`HomeController::index()` → [PublicDailyScheduleBuilder::build()](../../../sitezinzine/src/Service/PublicDailyScheduleBuilder.php) → calcul du mardi de la semaine radio → même programme hebdomadaire → `buildFromWeeklySchedule()` → [partials/ondes.html.twig](../../../sitezinzine/templates/partials/ondes.html.twig), inclus par `home/index.html.twig` → [carousel_controller.js](../../../sitezinzine/assets/controllers/carousel_controller.js). L’ancien appel à `EmissionRepository::findProgramForDate()` et son repli sur une date fixe ont disparu de l’accueil ; la méthode du repository existe encore.

La transformation quotidienne utilise Europe/Paris, borne les éléments à la journée, conserve les `empty_regular` et complète les trous par des cartes virtuelles sans écriture en base : aucune playlist de 00:00 à 01:00 ; `playlist_night` de 01:00 à 06:30 ; `playlist_day` après 06:30. La plage de minuit reste vide si aucune programmation réelle ne l’occupe. Un chevauchement ne fait jamais reculer le curseur de remplissage. L’élément courant utilise `[début, fin[` ; `activeIndex` désigne d’abord le courant, sinon le dernier commencé, sinon le premier. Les horaires fournis sont réinterprétés comme heures locales.

L’accueil charge `SiteImageRepository::findOneByKey()` pour les deux clés de playlist ; Twig utilise leur fichier Vich s’il existe, sinon son image de repli. Voir [gestion des images du site](editorial.md#images-configurables-du-site). Glide démarre sur `.glide__slide--live`, sinon `data-carousel-start-index`, sans autoplay ni rewind ; les breakpoints adaptent le nombre de cartes visibles. Ces informations décrivent le programme stocké/projeté, pas un retour de diffusion radio externe.

## Fiche d’émission, recherche et LiveComponent

`/emission/{id}` (`emission.show`) appelle `show()` ; `/emission/recherche` (`emission.recherche`) appelle `search()`. La route `emission.index` n’existe plus. Le formulaire [EmissionSearchType.php](../../../sitezinzine/src/Form/EmissionSearchType.php) produit les critères GET ; EmissionRepository construit les résultats paginés. La recherche publique passe `public_only=true` : les catégories proposées possèdent au moins une émission non supprimée avec URL audio non vide ; défaut false pour les autres usages. AppExtension ajoute le surlignage. Son résultat est déclaré HTML sûr mais le texte d’entrée n’est pas échappé dans la méthode : ce constat ne vaut pas transformation générale de texte en HTML sécurisé.

Le composant `related_emissions` reçoit les IDs de groupe thématique. À l’initialisation il convertit les IDs en entiers, garde au plus une sélection et borne la page à 1 minimum. Sans sélection il affiche tout le groupe ; basculer un thème remet la page à 1. La persistance de l’état interactif passe par LiveProp/LiveAction, pas par une nouvelle entité Doctrine.

Le RSS Infos Soir a une URL codée dans le service, un cache de 900 secondes et un timeout de 10 secondes. Une entrée sans audio ou avec date invalide est écartée. Une erreur générale donne une liste vide et un log. Aucune écriture de ces items dans Emission n’est faite par ce service.

## Vues et JavaScript

Structure : [base.html.twig](../../../sitezinzine/templates/base.html.twig), [navbar.html.twig](../../../sitezinzine/templates/navbar.html.twig), [footer.html.twig](../../../sitezinzine/templates/footer.html.twig). Écrans : [home/index.html.twig](../../../sitezinzine/templates/home/index.html.twig), [programme.html.twig](../../../sitezinzine/templates/home/programme.html.twig), [emissions.html.twig](../../../sitezinzine/templates/home/emissions.html.twig), [show.html.twig](../../../sitezinzine/templates/home/show.html.twig), [recherche.html.twig](../../../sitezinzine/templates/home/recherche.html.twig), [infos.html.twig](../../../sitezinzine/templates/home/infos.html.twig). Le composant utilise [components/related_emissions.html.twig](../../../sitezinzine/templates/components/related_emissions.html.twig).

Le lecteur est dans [partials/lecteur.html.twig](../../../sitezinzine/templates/partials/lecteur.html.twig), avec [turbo_controller.js](../../../sitezinzine/assets/controllers/turbo_controller.js). [bootstrap.js](../../../sitezinzine/assets/bootstrap.js) enregistre LiveController et charge les contrôleurs locaux ; [app.js](../../../sitezinzine/assets/app.js) est l’entrée Encore. Les comportements réutilisables (carrousel, image modale, texte dépliable, filtre de thème) sont catalogués dans [files.md](../files.md). Aucun scénario de navigateur exécutant réellement le JavaScript n’est établi par les seuls tests PHPUnit HTTP.

## Limites visibles de l’API

Les réponses utilisent des groupes de sérialisation. `EmissionsController::create()` appelle `dd()` après désérialisation : cette action n’est pas un flux de création persistée. `lastEmissions()` appelle `EmissionRepository::lastEmissions()`, méthode non définie dans la classe actuelle ; ne pas confondre avec `lastEmissionsByGroupTheme()`. Ces observations sont documentées sans correction.

PaginationNormalizer annonce les paginations Knp mais sa fonction de mapping attend des objets Emission ; cela ne prouve pas une compatibilité automatique avec tous les types de pagination.

## Tests

[HomeControllerTest.php](../../../sitezinzine/tests/Controller/HomeControllerTest.php) et [HomeControllerActionTest.php](../../../sitezinzine/tests/Controller/HomeControllerActionTest.php) couvrent les contrôleurs selon leurs dispositifs ; [EmissionShowControllerTest.php](../../../sitezinzine/tests/Controller/EmissionShowControllerTest.php) et [PublicEmissionWorkflowTest.php](../../../sitezinzine/tests/Functional/PublicEmissionWorkflowTest.php) couvrent le catalogue/recherche. [PublicScheduleBuilderTest.php](../../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php), [InfosSoirRssServiceTest.php](../../../sitezinzine/tests/Service/InfosSoirRssServiceTest.php), [RelatedEmissionsTest.php](../../../sitezinzine/tests/Twig/Components/RelatedEmissionsTest.php), [AppExtensionTest.php](../../../sitezinzine/tests/Twig/AppExtensionTest.php) ciblent les services/composants. Les erreurs publiques sont couvertes par [ErrorPagesTest.php](../../../sitezinzine/tests/Twig/ErrorPagesTest.php) et [ErrorPagesHttpTest.php](../../../sitezinzine/tests/Twig/ErrorPagesHttpTest.php). Les tests API sont [CategoriesControllerTest.php](../../../sitezinzine/tests/Controller/API/CategoriesControllerTest.php) et [EmissionsControllerTest.php](../../../sitezinzine/tests/Controller/API/EmissionsControllerTest.php) ; consulter leurs assertions avant d’en déduire qu’une action inachevée est opérationnelle.

[PublicScheduleBuilderTest.php](../../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php) vérifie l’appel à `findPublishedByWeek()` et l’absence d’appel à `findByWeek()`, les sept jours, créneaux vides/remplis, éléments manuels, annulations/déplacements et tri. [PublicDailyScheduleBuilderTest.php](../../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php) teste `buildFromWeeklySchedule()` avec données fournies : playlists jour/nuit et leurs clés, trou 00:00–01:00, maintien des créneaux vides, chevauchements/adjacence, borne minuit et changement du courant à la frontière. Il n’exécute ni le chargement hebdomadaire de `build()`, ni Glide. [EmissionSearchTypeTest.php](../../../sitezinzine/tests/Form/EmissionSearchTypeTest.php) couvre explicitement les catégories publiques et le défaut non filtré.

Intégration JS des widgets : [carousel_controller.test.js](../../../sitezinzine/tests/js/controllers/carousel_controller.test.js) vérifie priorité de la slide live et mount/destroy avec Glide simulé ; [turbo_controller.test.js](../../../sitezinzine/tests/js/controllers/turbo_controller.test.js) vérifie état audio/volume et listeners avec API média simulée. Aucune lecture audio ou animation Glide réelle n’est exécutée.
