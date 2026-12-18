# TinyMCE 8.12.0 — bilan du lot 4.7 en DEV

**18 décembre 2026 · GREEN avec réserves.** Sur `grille`, le commit `e4cd452` précède la migration. Les deux changements de dépendance sont locaux. Le contrôleur Stimulus, les dix formulaires, les options de sécurité et la configuration Encore sont conservés.

## Résultats des rapports 4.7A à 4.7E

| Lot | Résultat et portée |
|---|---|
| A | La cible 8.11.0 a été écartée. Les [correctifs du 3 décembre 2026](https://www.tiny.cloud/docs/tinymce/latest/8.11.1-release-notes/) concernent la XSS via les URL d’iframe, le contournement du sandbox et la restauration de médias imbriqués. |
| B | [8.12.0 du 16 décembre](https://www.tiny.cloud/docs/tinymce/latest/8.12.0-release-notes/) conserve ces correctifs et DOMPurify 3.5.0. Les améliorations concernent notamment les proportions des images, les listes et l’annulation. Yarn 1.22.22 a remplacé 7.9.1 par 8.12.0 sans autre changement de dépendance. |
| C | Vérification statique de 22 plugins, 22 options, 20 commandes, 76 fichiers et cinq copies Encore. Aucune adaptation nécessaire. |
| D | Compilation DEV réussie. Les 262 copies correspondent par SHA-256 aux sources installées. Les 49 modules des cartes de sources correspondent au paquet. Les 268 références du manifeste sont disponibles. Le cœur et Silver incorporent DOMPurify 3.5.0. |
| E | Vitest ciblé et PHPUnit séquentiel sous Docker, environnement test, base `symfony_test` confirmée par `SELECT DATABASE()`, Europe/Paris, Xdebug désactivé. Aucun échec, aucune erreur ni aucun test ignoré signalé. |

| Groupe | Exécutions réussies | Assertions PHPUnit |
|---|---:|---:|
| Vitest, contrôleur TinyMCE | 36 | — |
| Parcours Symfony et Twig | 79 | 440 |
| Uploads | 13 | 81 |
| Titres des émissions | 15 | 89 |
| Total exécuté | 143 | 610 |
| Recouvrement à retrancher | 2 | 23 |
| Total distinct | 141 | 587 |

Les 141 tests distincts comprennent 36 tests Vitest et 105 tests PHPUnit. Dans `EmissionControllerTest`, `testCreateEmission` et `testEditEmission` figurent dans les parcours et dans la sélection des titres. Les 587 assertions distinctes résultent de la déduction des 23 assertions de ces deux tests répétés. Les 440 assertions des parcours incluent les cinq contrôles supplémentaires du formulaire administratif d’annonce.

Vitest simule le moteur, ses extensions et les requêtes XHR. Les parcours HTTP Symfony exercent le serveur sans exécuter le JavaScript dans un navigateur. Aucun test ni build relancé en 4.7G.

## 4.7F — observations manuelles communiquées par la développeuse en DEV

Ces observations proviennent de la développeuse. Codex n’a pas exécuté ce protocole. Aucune correction fonctionnelle supplémentaire n’a été nécessaire.

| Étape | Observation |
|---|---|
| F01 | Après rafraîchissement forcé, version 8.12.0 confirmée, interface fonctionnelle et menus français. |
| F02 | Au chargement, textes, formats, listes imbriquées, tableau, sept liens, image et vidéo du corpus existant conservés. |
| F03 | Saisie, annulation et rétablissement fonctionnels. Nouvelles entrées de listes traduites dans Format. Style Cercle appliqué. |
| F04 | Upload administratif réussi. Proportions de l’image rectangulaire respectées et dimensions cohérentes à la réouverture du dialogue. |
| F05 | Upload depuis le formulaire public réussi. |
| F06 | Après enregistrement et réouverture, corpus initial intégralement conservé, nouvelle liste avec `list-style-type: circle`, image en chemin relatif de 684 × 360 px et dernier paragraphe saisi conservés. |
| F07 | Après navigation vers la liste des émissions et retour navigateur sans rafraîchissement, `window.tinymce.get().length` vaut 1. Contenu, images et vidéo correctement affichés. |

Une requête Google Fonts a été annulée sans effet visuel constaté, cause inconnue. L’annulation caractère par caractère fonctionne, sans régression comparative démontrée du regroupement. Les messages `extensionAdapter.sendMessageToTab` et `runtime.lastError` pourraient provenir d’extensions, sans confirmation. La 404 de `Archive Historique 1981-2004.png` préexistait en DEV. Le pack français distant ancien relève du lot 4.8 et les défauts CSS préexistants d’un chantier distinct.

Le protocole ne couvre pas un cycle complet sur chacun des dix formulaires, une nouvelle soumission complète d’annonce publique, tous les styles de listes ou tous les formats multimédias. Aucun événement Turbo n’a été capturé et les statuts HTTP des deux uploads n’ont pas été mesurés indépendamment. Aucune validation en préproduction ou production.

## 4.7G — portée de la preuve

Le [relevé de provenance](../../../sitezinzine/source-provenance.json) `working-tree-4.7G` et les [notices](../../../sitezinzine/THIRD-PARTY-NOTICES.md) distinguent sources amont, distribution compilée et build local. Les 272 fichiers de l’archive npm concordent avec l’installation et les objets Git correspondants de `tinymce-dist`. Les 270 fichiers du build DEV ont conservé leurs empreintes depuis 4.7D.

La reproduction du paquet depuis les sources, les droits du pack de langue, l’inventaire d’une livraison réelle, ses notices, son workflow et son digest OCI restent à établir. La sélection historique `preproduction-v1.0.138` ne couvre pas cette migration. Aucune génération ni publication d’archive de sources n’est autorisée pour ce relevé.
