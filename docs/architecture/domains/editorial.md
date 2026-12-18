# Annonces, événements et pages éditoriales

[Accueil](../README.md) · [Cartographie](../files.md)

## Annonces

[sitezinzine/src/Controller/AnnonceController.php](../../../sitezinzine/src/Controller/AnnonceController.php) sert la liste publique, le formulaire de proposition et la fiche. [AnnonceType.php](../../../sitezinzine/src/Form/AnnonceType.php) gère le type prédéfini ou personnalisé ; une proposition est persistée `valid=false`, `softDelete=false` dans [Annonce.php](../../../sitezinzine/src/Entity/Annonce.php).

[AnnonceAdminController.php](../../../sitezinzine/src/Controller/Admin/AnnonceAdminController.php), protégé par ROLE_EDITOR, édite, valide/dévalide et masque les annonces. [AnnonceRepository.php](../../../sitezinzine/src/Repository/AnnonceRepository.php) distingue requêtes publiques à venir, variantes de listes admin et anciennes annonces ; les filtres de suppression ne sont pas identiques partout.

La commande [DeleteOldAnnoncesCommand.php](../../../sitezinzine/src/Command/DeleteOldAnnoncesCommand.php), `app:cleanup-annonces`, supprime **physiquement** les annonces sélectionnées avec une borne d’un an. Aucun déclenchement planifié n’est déduit de la seule présence de ce fichier.

Templates : [home/annonces.html.twig](../../../sitezinzine/templates/home/annonces.html.twig), [annoncesCreate.html.twig](../../../sitezinzine/templates/home/annoncesCreate.html.twig), [annonceShow.html.twig](../../../sitezinzine/templates/home/annonceShow.html.twig), [admin/annonce/index.html.twig](../../../sitezinzine/templates/admin/annonce/index.html.twig), [edit.html.twig](../../../sitezinzine/templates/admin/annonce/edit.html.twig), [show.html.twig](../../../sitezinzine/templates/admin/annonce/show.html.twig). JavaScript : [annonce_form_controller.js](../../../sitezinzine/assets/controllers/annonce_form_controller.js), [flatpickr_controller.js](../../../sitezinzine/assets/controllers/flatpickr_controller.js) et TinyMCE selon la vue.

## Événements

[Evenement.php](../../../sitezinzine/src/Entity/Evenement.php) porte dates, image, utilisateur, validation et suppression logique. [EvenementController.php](../../../sitezinzine/src/Controller/Admin/EvenementController.php), ROLE_EDITOR, gère création/édition/validation ; [EvenementType.php](../../../sitezinzine/src/Form/EvenementType.php) normalise aussi le type personnalisé lors de la soumission. [EvenementRepository.php](../../../sitezinzine/src/Repository/EvenementRepository.php) fournit les listes et les derniers événements publics affichés à l’accueil.

Les templates sont dans [admin/evenement/index.html.twig](../../../sitezinzine/templates/admin/evenement/index.html.twig), [create.html.twig](../../../sitezinzine/templates/admin/evenement/create.html.twig), [edit.html.twig](../../../sitezinzine/templates/admin/evenement/edit.html.twig), [show.html.twig](../../../sitezinzine/templates/admin/evenement/show.html.twig), et [home/showEvenement.html.twig](../../../sitezinzine/templates/home/showEvenement.html.twig). Il n’existe pas de service métier autonome de modération d’événements : les transitions sont dans le contrôleur.

## Pages et images de texte riche

[PageController.php](../../../sitezinzine/src/Controller/Admin/PageController.php) utilise [PageType.php](../../../sitezinzine/src/Form/PageType.php) et [Page.php](../../../sitezinzine/src/Entity/Page.php) pour créer/éditer un texte riche par slug. Le slug devient désactivé à l’édition. [PageRepository.php](../../../sitezinzine/src/Repository/PageRepository.php) et [HomeController.php](../../../sitezinzine/src/Controller/HomeController.php) retrouvent les pages correspondant aux routes publiques radio, zone, aide, amis, mentions, contacts, don et newsletter. La présence d’une page newsletter ne prouve pas un système d’abonnement ou d’envoi de campagne.

Templates de gestion : [admin/page/index.html.twig](../../../sitezinzine/templates/admin/page/index.html.twig), [create.html.twig](../../../sitezinzine/templates/admin/page/create.html.twig), [edit.html.twig](../../../sitezinzine/templates/admin/page/edit.html.twig). Le rendu public utilise les vues `home` listées dans la cartographie.

En DEV, Encore intègre TinyMCE 8.12.0 et DOMPurify 3.5.0. Le contrôleur active 22 plugins pour dix formulaires répartis en quatre configurations. Le modèle DOM se charge depuis `/build/models/dom/model.min.js`. Le [bilan du lot 4.7](tinymce-4.7.md) distingue les contrôles du build, les tests automatisés et les observations navigateur.

[tinymce_controller.js](../../../sitezinzine/assets/controllers/tinymce_controller.js) gère le cycle de vie de l’éditeur et son URL d’upload. [TinyMCEController.php](../../../sitezinzine/src/Controller/Admin/TinyMCEController.php) et [TinyMCEPublicController.php](../../../sitezinzine/src/Controller/TinyMCEPublicController.php) reçoivent les fichiers et renvoient `location`. Ils écrivent sous `public/uploads/tinymce`, sans entité média distincte. Ce parcours est différent de Vich pour les images principales.

### Français de TinyMCE — bilan DEV du lot 4.8

L’audit 4.8A n’a pas établi les droits de redistribution des packs français
Tiny examinés. L’équipe a retenu le catalogue français WordPress 6.8 sous
GPL-2.0-or-later. La développeuse accepte la réserve sur l’origine historique
individuelle des traductions. Le [dictionnaire intégré sous GPL-3.0-or-later](../../../sitezinzine/THIRD-PARTY-NOTICES.md)
réunit 135 reprises directes, 36 adaptations et 115 traductions originales
Radio Zinzine réalisées à partir des clés anglaises de TinyMCE 8.12.0.

Les quatre configurations partagent les options Stimulus `language: "fr-FR"`
et `language_url: "/build/langs/fr-FR.js"` à la place du CDN linguistique TinyMCE 6.
Dans [Encore](../../../sitezinzine/webpack.config.js), CopyPlugin copie
le [dictionnaire maintenable](../../../sitezinzine/assets/tinymce/langs/fr-FR.js)
vers `public/build/langs/fr-FR.js`. TinyMCE charge le script et reçoit les
286 clés par un seul appel à `tinymce.addI18n`. Le moteur installé conserve
l’anglais pour une clé absente, comportement vérifié dans jsdom.

**Compilation et tests (4.8C).** La compilation DEV a réussi. Le manifeste
référence la copie de 18 215 octets, identique à la source, avec le même SHA-256
`2fe60c2f00069a8ed550fa13d85ec776235d4b494c5ee931f36ab031212cdba8`.
Les 46 tests Vitest ciblés ont réussi, dont 36 pour le contrôleur et 10 pour
le dictionnaire. Ces derniers vérifient notamment les clés de la fixture
indépendante issue de l’audit, les doublons, les paramètres et les notices.

#### Observations manuelles de l’utilisatrice en DEV (4.8D)

- **Chargement.** Réponse HTTP 200 pour `/build/langs/fr-FR.js`. Aucune
  requête observée avec le filtre réseau `cdn.tiny.cloud`.
- **Interface.** Barre d’outils, menus principaux, dialogues image, lien et média
  et infobulles des listes en français. Contrôle visuel des catégories, du champ
  de recherche et des commandes des sélecteurs de caractères spéciaux et d’émojis.
  Les dialogues de tableaux, de couleurs et de propriétés des listes n’ont pas
  fait l’objet d’une vérification exhaustive.
- **Formulaires.** Un exemple par configuration a été contrôlé visuellement
  (émission standard, création publique d’annonce, modification administrative
  d’annonce et création administrative de page).
- **Turbo.** Depuis une fiche d’émission, passage à la liste puis retour navigateur
  sans rafraîchissement. L’utilisatrice a validé la restauration de l’éditeur,
  son contenu et le nombre d’instances. Aucun avertissement linguistique observé
  avec le filtre console `language`.

**Incident sur l’annonce publique (4.8D.4).** Les chevrons des listes
apparaissaient sous les icônes avec une ligne horizontale parasite. L’audit
statique avait envisagé un retour à la ligne lié à `flex-wrap`. Le DOM réel
présentait des conteneurs `.tox-split-button` englobant les chevrons avec
`display: block` calculé. Le passage temporaire à `display: flex` dans la
console corrigeait les deux symptômes. Le navigateur exécutait encore TinyMCE
7.9.1. Après **Ctrl + F5**, la version 8.12.0 a été confirmée et l’anomalie
avait disparu. Le cache navigateur est la cause probable. La combinaison exacte
des ressources en cache reste inconnue. La piste CSS initiale est abandonnée.
Aucune modification CSS, Twig, JavaScript ou fournisseur n’a été nécessaire
pour cet incident.

#### Maintenance et limites

Pour ajouter une traduction, relever la clé anglaise exacte dans TinyMCE,
vérifier son accessibilité et l’ajouter à la [fixture indépendante](../../../sitezinzine/tests/js/fixtures/tinymce-fr-FR-keys.json).
Conserver casse, ponctuation et paramètres. Classer la traduction dans les
reprises WordPress, les adaptations ou les créations originales. Indiquer les
`msgid` et `msgctxt` particuliers et la formulation initiale en cas d’adaptation.
Actualiser les décomptes, les assertions de périmètre et les empreintes du
nouveau relevé, puis lancer les [tests du dictionnaire](../../../sitezinzine/tests/js/tinymce_fr_FR.test.js)
et [du contrôleur](../../../sitezinzine/tests/js/controllers/tinymce_controller.test.js).

La traduction exhaustive et les noms individuels des caractères et des émojis
sont reportés après la mise en production. La recherche en français dans ces
collections, les collisions possibles avec les noms d’émojis et les erreurs
d’upload propres à Stimulus restent à traiter. Les trois clés conditionnelles
`List Properties`, `List properties...` et `Start list at number` restent exclues.
Dans une liste, l’utilisatrice n’a vu que « Lien » au menu contextuel, comportement
antérieur à la migration et inchangé. « Get all features » reste visible en
anglais. Sa traductibilité n’a pas été établie.

### Prochaine sélection des sources

La [sélection historique](../../../sitezinzine/source-allowlist.json) reste liée
à `preproduction-v1.0.138` et au commit `84674b552eb73d4fb58795b82372a0b423790e99`.
Pour un futur tag réel, suivre le [contrat de livraison](../../../release-sources/README.md)
dans `release-sources/<tag>/declaration.json`. Déclarer explicitement comme
entrées Git requises, relativement à `sitezinzine/`, les fichiers suivants
suivis dans le commit livré :

- `assets/tinymce/langs/fr-FR.js` avec ses commentaires, `assets/controllers/tinymce_controller.js`,
  `webpack.config.js`, `package.json` et `yarn.lock` avec les autres entrées du build.
- `LICENSE`, `THIRD-PARTY-NOTICES.md` et `source-provenance.json` à jour.
  Renseigner aussi le relevé de livraison, les sources et notices amont
  nécessaires avec leurs révisions et empreintes selon le [contrat de sélection](../../../tools/source_archive/README.md).

Vérifier ces pièces dans l’archive et comparer la copie servie au JavaScript
maintenable. Le [relevé de travail](../../../sitezinzine/source-provenance.json)
ne lève aucune réserve du [lot 4.7](tinymce-4.7.md) et n’autorise aucune publication.

## Images configurables du site

[SiteImageController.php](../../../sitezinzine/src/Controller/Admin/SiteImageController.php) → [SiteImageType.php](../../../sitezinzine/src/Form/SiteImageType.php) → [SiteImage.php](../../../sitezinzine/src/Entity/SiteImage.php) / [SiteImageRepository.php](../../../sitezinzine/src/Repository/SiteImageRepository.php) → Vich `site_images`. Pas de service métier ni de Stimulus dédié.

| Route / action | Vue / effet |
| --- | --- |
| `GET /admin/site-image/`, `admin_siteImage_index` → `index()` | [index.html.twig](../../../sitezinzine/templates/admin/siteImage/index.html.twig), `findBy([], ['label' => 'ASC'])` |
| `GET, POST /admin/site-image/create`, `admin_siteImage_create` → `create()` | [create.html.twig](../../../sitezinzine/templates/admin/siteImage/create.html.twig), formulaire puis persist/flush |
| `GET, POST /admin/site-image/{id}/edit`, `admin_siteImage_edit` → `edit()` | [edit.html.twig](../../../sitezinzine/templates/admin/siteImage/edit.html.twig), formulaire puis flush ; identifiant numérique |

[_form.html.twig](../../../sitezinzine/templates/admin/siteImage/_form.html.twig) est partagé. Clé technique SQL unique (`image_key`, 100 caractères), label obligatoire (255), description/image facultatives ; champ clé désactivé en édition. L’image est validée JPEG/PNG/WEBP, 2 Mo maximum ; fournir un fichier actualise `updatedAt`. Le mapping Vich stocke sous `public/uploads/images/site`, avec SmartUniqueNamer et suppression de fichier à la mise à jour/suppression. Aucun endpoint de suppression SiteImage n’existe.

La navbar expose ce menu sous ROLE_ADMIN, mais le contrôleur n’ajoute aucun IsGranted à la protection globale ROLE_USER de `/admin` ; voir [autorisations](users-security.md#autorisations-métier-réellement-visibles). L’usage public actuel est le carrousel de l’accueil via `findOneByKey('playlist_day')` et `findOneByKey('playlist_night')`, détaillé dans [public-site.md](public-site.md#flux-du-programme). La migration crée le schéma, sans peupler ces clés.

## Tests

- Annonces : [AnnonceControllerTest.php](../../../sitezinzine/tests/Controller/AnnonceControllerTest.php), [AnnonceAdminControllerTest.php](../../../sitezinzine/tests/Controller/Admin/AnnonceAdminControllerTest.php), [AnnonceTypeTest.php](../../../sitezinzine/tests/Form/AnnonceTypeTest.php), [AnnonceRepositoryTest.php](../../../sitezinzine/tests/Repository/AnnonceRepositoryTest.php), [AnnonceTest.php](../../../sitezinzine/tests/Entity/AnnonceTest.php).
- Événements : [EvenementControllerTest.php](../../../sitezinzine/tests/Controller/Admin/EvenementControllerTest.php), [EvenementTypeTest.php](../../../sitezinzine/tests/Form/EvenementTypeTest.php), [EvenementRepositoryTest.php](../../../sitezinzine/tests/Repository/EvenementRepositoryTest.php), [EvenementTest.php](../../../sitezinzine/tests/Entity/EvenementTest.php).
- Pages : [PageControllerTest.php](../../../sitezinzine/tests/Controller/Admin/PageControllerTest.php), [PageTypeTest.php](../../../sitezinzine/tests/Form/PageTypeTest.php), [PageRepositoryTest.php](../../../sitezinzine/tests/Repository/PageRepositoryTest.php), [PageTest.php](../../../sitezinzine/tests/Entity/PageTest.php).
- Uploads : [TinyMCEControllerTest.php](../../../sitezinzine/tests/Controller/Admin/TinyMCEControllerTest.php), [TinyMCEPublicControllerTest.php](../../../sitezinzine/tests/Controller/TinyMCEPublicControllerTest.php).

Aucun test direct de la commande de nettoyage identifié. Les fiches décrivent les scénarios disponibles sans attribuer de couverture à un fichier seulement parce qu’un test du domaine existe.

Images du site : [SiteImageTest.php](../../../sitezinzine/tests/Entity/SiteImageTest.php) couvre données, contraintes de clé/label, représentation et date de modification du fichier ; [SiteImageTypeTest.php](../../../sitezinzine/tests/Form/SiteImageTypeTest.php) couvre champs, soumission, valeurs facultatives, clé immuable en édition et données requises ; [SiteImageRepositoryTest.php](../../../sitezinzine/tests/Repository/SiteImageRepositoryTest.php) vérifie clé connue/inconnue. Aucun test dédié au contrôleur SiteImage ou au rendu de ses écrans n’est présent.
