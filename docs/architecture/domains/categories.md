# Catégories, titulaires et couvertures annuelles

[Accueil](../README.md) · [Cartographie](../files.md)

## Fichiers concernés

| Fichiers | Responsabilité |
| --- | --- |
| [sitezinzine/src/Entity/Categories.php](../../../sitezinzine/src/Entity/Categories.php) | Titre, code `slug`, éditeur, durée, description, image, activité et suppression logique ; utilisateurs et anciens animateurs. |
| [sitezinzine/src/Repository/CategoriesRepository.php](../../../sitezinzine/src/Repository/CategoriesRepository.php) | Listes, pagination, comptages et conservation de la catégorie courante dans les choix. |
| [sitezinzine/src/Controller/Admin/CategorieController.php](../../../sitezinzine/src/Controller/Admin/CategorieController.php) | Consultation et administration des catégories. |
| [sitezinzine/src/Form/CategorieType.php](../../../sitezinzine/src/Form/CategorieType.php) | Saisie, titulaires et validation du groupe admin ; gestion du code selon permissions. |
| [sitezinzine/src/Controller/CategoriesShowsController.php](../../../sitezinzine/src/Controller/CategoriesShowsController.php) | Fiche publique et émissions associées. |
| [sitezinzine/src/Entity/CategorieTagImage.php](../../../sitezinzine/src/Entity/CategorieTagImage.php) | Couverture MP3 pour une catégorie et une année. |
| [sitezinzine/src/Repository/CategorieTagImageRepository.php](../../../sitezinzine/src/Repository/CategorieTagImageRepository.php) | Recherche de couverture annuelle et listes triées. |
| [sitezinzine/src/Controller/Admin/CategorieTagImageController.php](../../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php), [CategorieTagImageType.php](../../../sitezinzine/src/Form/CategorieTagImageType.php) | CRUD et upload des couvertures. |

## Flux principaux

Une catégorie est créée via le formulaire, avec son éditeur, sa durée et ses personnes. La création exige `ROLE_ADMIN`. L’édition et la suppression logique sont accessibles à l’administrateur ou au titulaire selon les conditions du contrôleur. Le code slug est protégé : un non-super-admin retrouve sa valeur originale après soumission d’une modification.

Le code n’est pas seulement une étiquette d’affichage : [Mp3Processor.php](../../../sitezinzine/src/Service/Mp3Processor.php) l’utilise pour construire l’arborescence et les noms audio. `active` et `softDelete` sont séparés ; une ancienne catégorie peut être conservée comme choix courant dans un formulaire même si les nouvelles sélections sont restreintes.

La qualification « catégorie régulière » dans la sélection de candidats de grille dépend de [ProgrammationRuleRepository.php](../../../sitezinzine/src/Repository/ProgrammationRuleRepository.php), méthode `hasActiveRuleForCategory()`, pas d’un booléen regular sur Categories. Cette méthode vérifie règle active/non supprimée ; elle ne vérifie pas les bornes de validité comme `findActiveRulesForDate()`.

Une image annuelle est soumise via le formulaire dédié puis stockée par Vich ; l’unicité catégorie/année est portée par le mapping SQL. Lors du traitement du MP3, le repository retrouve l’image adaptée à l’année de l’émission. La suppression d’une image annuelle est physique dans son contrôleur ; la suppression d’une catégorie est logique dans CategorieController.

La fiche publique `GET /categorie/{id}` (`categorie.show`) appelle `CategoriesShowsController::show()` → `EmissionRepository::createLatestByCategoryQueryBuilder()` → pagination de 20 émissions, tri ID décroissant, URL audio non nulle et non vide. Ce query builder ne filtre pas deletedAt ; ne pas lui attribuer le filtre du choix de catégories `public_only` d’EmissionSearchType.

## Templates et JavaScript

Les vues de catégorie sont [index.html.twig](../../../sitezinzine/templates/admin/categorie/index.html.twig), [create.html.twig](../../../sitezinzine/templates/admin/categorie/create.html.twig), [edit.html.twig](../../../sitezinzine/templates/admin/categorie/edit.html.twig), [show.html.twig](../../../sitezinzine/templates/admin/categorie/show.html.twig) ; la fiche publique est [home/showCat.html.twig](../../../sitezinzine/templates/home/showCat.html.twig).

Les couvertures utilisent [admin/categorieTagImage/index.html.twig](../../../sitezinzine/templates/admin/categorieTagImage/index.html.twig) et [_form.html.twig](../../../sitezinzine/templates/admin/categorieTagImage/_form.html.twig), intégrés aux vues create/edit du même dossier. Le texte riche, les images et retours de formulaire utilisent les contrôleurs partagés [tinymce_controller.js](../../../sitezinzine/assets/controllers/tinymce_controller.js), [image_modal_controller.js](../../../sitezinzine/assets/controllers/image_modal_controller.js) et [return_controller.js](../../../sitezinzine/assets/controllers/return_controller.js), selon les attributs des vues. Aucun service autonome « gestion des catégories » n’est présent : cette orchestration est dans contrôleurs/formulaires/repos.

## Tests

- [sitezinzine/tests/Entity/CategorieTest.php](../../../sitezinzine/tests/Entity/CategorieTest.php), [CategorieTagImageTest.php](../../../sitezinzine/tests/Entity/CategorieTagImageTest.php).
- [sitezinzine/tests/Form/CategorieTypeTest.php](../../../sitezinzine/tests/Form/CategorieTypeTest.php), [CategorieTagImageTypeTest.php](../../../sitezinzine/tests/Form/CategorieTagImageTypeTest.php).
- [sitezinzine/tests/Repository/CategoriesRepositoryTest.php](../../../sitezinzine/tests/Repository/CategoriesRepositoryTest.php), [CategorieTagImageRepositoryTest.php](../../../sitezinzine/tests/Repository/CategorieTagImageRepositoryTest.php).
- [sitezinzine/tests/Controller/Admin/CategorieControllerTest.php](../../../sitezinzine/tests/Controller/Admin/CategorieControllerTest.php), [CategorieTagImageControllerTest.php](../../../sitezinzine/tests/Controller/Admin/CategorieTagImageControllerTest.php), [CategoriesShowsControllerTest.php](../../../sitezinzine/tests/Controller/CategoriesShowsControllerTest.php).
- [sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php](../../../sitezinzine/tests/Functional/EmissionUsersForCategoryTest.php) : répercussion des titulaires dans les choix de l’émission.
