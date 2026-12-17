# Infrastructure applicative, configuration et tests

[Accueil](../README.md) · [Cartographie](../files.md)

## Racines et démarrage

La racine Git contient l’application dans `sitezinzine/`. Le `src/` à la racine Git contient seulement un fichier Twig vide dans le périmètre lu ; il ne faut pas le confondre avec `sitezinzine/src/`.

[sitezinzine/public/index.php](../../../sitezinzine/public/index.php) et [sitezinzine/bin/console](../../../sitezinzine/bin/console) lancent [Kernel.php](../../../sitezinzine/src/Kernel.php). [composer.json](../../../sitezinzine/composer.json) déclare les composants Symfony 7.4 et PHP >=8.2 ; la cible PHP 8.3 apparaît dans la recette Docker de production. Il faut distinguer contrainte Composer et version réellement installée sur un serveur.

Le projet utilise des contrôleurs à routes par attributs, des formulaires Symfony, Doctrine ORM avec mapping par attributs, Twig et un frontend Encore/Stimulus. Les services sont autowirés. Aucun bus applicatif de commandes métier ou architecture de microservices n’est identifié dans ce code.

## Où sont les paramètres ?

| Fichier | Responsabilité réelle |
| --- | --- |
| [sitezinzine/config/services.yaml](../../../sitezinzine/config/services.yaml) | Auto-enregistrement App, paramètres MP3/LibreTime, arguments de Mp3Processor, extension Twig et alias ProgrammationRuleMutationInterface vers ProgrammationRuleMutationService ; PendingRebroadcastPopulatorInterface a un unique implémenteur autowiré PendingRebroadcastService, sans alias explicite. |
| [sitezinzine/config/bundles.php](../../../sitezinzine/config/bundles.php) | Bundles activés selon environnement. |
| [sitezinzine/config/routes.yaml](../../../sitezinzine/config/routes.yaml) | Import des routes des contrôleurs. |
| [sitezinzine/config/packages/doctrine.yaml](../../../sitezinzine/config/packages/doctrine.yaml) | DATABASE_URL, version serveur MySQL déclarée, mapping, fonction REGEXP, caches et suffixe de base test. |
| [sitezinzine/config/packages/doctrine_migrations.yaml](../../../sitezinzine/config/packages/doctrine_migrations.yaml) | Répertoire/namespace des migrations Doctrine. |
| [sitezinzine/config/packages/security.yaml](../../../sitezinzine/config/packages/security.yaml) | Provider, firewall, rôles et règles d’accès ; voir domaine sécurité. |
| [sitezinzine/config/packages/framework.yaml](../../../sitezinzine/config/packages/framework.yaml) | Secret, session, remplacement de méthode HTTP, environnement test et limiteur email_verification_resend : sliding_window, 3 demandes/15 minutes. |
| [sitezinzine/config/packages/verify_email.yaml](../../../sitezinzine/config/packages/verify_email.yaml) | Durée de signature email 86400 secondes ; indépendante du jeton de réinitialisation de mot de passe valable une heure. |
| [sitezinzine/config/packages/vich_uploader.yaml](../../../sitezinzine/config/packages/vich_uploader.yaml) | Destinations et préfixes publics des uploads d’entités. |
| [sitezinzine/config/packages/messenger.yaml](../../../sitezinzine/config/packages/messenger.yaml) | Transports déclarés ; emails et notifications routés vers sync. Leur présence ne prouve pas qu’un worker async tourne. |
| [sitezinzine/config/packages/mailer.yaml](../../../sitezinzine/config/packages/mailer.yaml) | DSN de transport email. |
| [sitezinzine/config/packages/monolog.yaml](../../../sitezinzine/config/packages/monolog.yaml) | Journaux par environnement, erreurs et dépréciations. |
| [sitezinzine/config/packages/twig.yaml](../../../sitezinzine/config/packages/twig.yaml), [twig_component.yaml](../../../sitezinzine/config/packages/twig_component.yaml) | Twig et composants UX. |
| [sitezinzine/config/routes/ux_live_component.yaml](../../../sitezinzine/config/routes/ux_live_component.yaml) | Routes du protocole LiveComponent. |
| [sitezinzine/config/packages/webpack_encore.yaml](../../../sitezinzine/config/packages/webpack_encore.yaml) | Lecture des assets compilés par Encore. |
| [sitezinzine/webpack.config.js](../../../sitezinzine/webpack.config.js), [package.json](../../../sitezinzine/package.json) | Entrées frontend, compilation/versionnement, copie des ressources TinyMCE et dépendances JavaScript. |
| [sitezinzine/config/packages/asset_mapper.yaml](../../../sitezinzine/config/packages/asset_mapper.yaml) | AssetMapper est aussi configuré ; le chargement principal des templates lus utilise Encore. |
| [sitezinzine/config/services_test.yaml](../../../sitezinzine/config/services_test.yaml), [packages/test/framework.yaml](../../../sitezinzine/config/packages/test/framework.yaml), [packages/test/mailer.yaml](../../../sitezinzine/config/packages/test/mailer.yaml) | Adaptations de services/framework/mailer pour les tests. |

[RegexpFunction.php](../../../sitezinzine/src/Doctrine/RegexpFunction.php) permet les prédicats MySQL REGEXP dans les repositories. Les services reposent donc aussi sur des possibilités SQL spécifiques ; une base SQLite n’est pas automatiquement équivalente aux tests MySQL du dépôt.

La configuration Doctrine actuelle ne déclare plus `use_savepoints` ni `report_fields_where_declared`. Ce constat sur le YAML ne permet pas de déduire les valeurs effectives ou l’état d’une base déployée. Composer déclare désormais `symfony/rate-limiter` ; le branchement fonctionnel du limiteur est décrit dans [users-security.md](users-security.md).

## Migrations : rôle global et points structurants

Les migrations décrivent l’évolution du schéma et certaines reprises de données ; elles ne sont pas une création de fixtures de contenu. Leur état appliqué dépend de la base ciblée. La présence d’un fichier ne prouve pas son exécution sur le serveur.

- [sitezinzine/migrations/Version20260602204623.php](../../../sitezinzine/migrations/Version20260602204623.php) : socle créant notamment émissions, règles/slots, drafts, diffusions, arbitrages et autres tables ; important lors d’un import de base déjà existante.
- [sitezinzine/migrations/Version20260617205752.php](../../../sitezinzine/migrations/Version20260617205752.php) : durée/fin/groupe/horodatages sur Diffusion et statut/date/lien de publication sur DiffusionDraft.
- [sitezinzine/migrations/Version20260823221429.php](../../../sitezinzine/migrations/Version20260823221429.php) : `publication_status` sur Diffusion, published par défaut ; permet la dévalidation sans supprimer la ligne.
- [sitezinzine/migrations/Version20260903123345.php](../../../sitezinzine/migrations/Version20260903123345.php) : suppression logique des émissions via deleted_at.
- [sitezinzine/migrations/Version20260915095551.php](../../../sitezinzine/migrations/Version20260915095551.php) : approbation administrative des comptes existants avec valeur initiale true puis retrait du défaut SQL ; unicité catégorie/numéro de règle et ajustement d’index Messenger. Les nouveaux User restent initialisés non approuvés dans l’entité.
- [sitezinzine/migrations/Version20260918212950.php](../../../sitezinzine/migrations/Version20260918212950.php) : table pending_rebroadcast, index émission/groupe/création et clé étrangère vers émission avec suppression en cascade ; aucune unicité par groupe.
- [sitezinzine/migrations/Version20260924214406.php](../../../sitezinzine/migrations/Version20260924214406.php) : `user.deleted_at` nullable pour la désactivation logique des comptes.

- [sitezinzine/migrations/Version20260926111627.php](../../../sitezinzine/migrations/Version20260926111627.php) : table site_image et unicité image_key, sans données initiales. Le mapping Vich `site_images` utilise `/uploads/images/site`, SmartUniqueNamer et suppression à la mise à jour/suppression.

- [Version20261019222553.php](../../../sitezinzine/migrations/Version20261019222553.php) : programmation_rule.has_additional_rebroadcast, booléen false par défaut.
- [Version20261022174159.php](../../../sitezinzine/migrations/Version20261022174159.php) : pending_rebroadcast.status, pending par défaut ; exclusions dismissed conservées.

Les archives et autres migrations n’ont pas de fiche individuelle. Pour relire une ancienne base, comparer le schéma, les migrations présentes et l’historique réellement appliqué ; cette documentation n’infère pas leur correspondance.

## Organisation des tests

[sitezinzine/phpunit.xml.dist](../../../sitezinzine/phpunit.xml.dist) découvre `tests`, force APP_ENV=test et une DATABASE_URL de test de projet ; [tests/bootstrap.php](../../../sitezinzine/tests/bootstrap.php) amorce l’environnement. Le suffixe Doctrine `_test` participe au choix de la base. Vérifier la configuration effective avant toute exécution : les tests ne doivent pas viser des données de production.

| Répertoire | Contenu |
| --- | --- |
| Entity | Invariants et transitions des objets. |
| Service | Scénarios de services et collaborateurs simulés selon le fichier. |
| Repository | Sélections Doctrine sur données de test. |
| Integration | Persistance réelle des mécanismes de grille et d’autres relations. |
| Form | Champs, options, contraintes et soumissions. |
| Controller | Tests d’actions ou HTTP selon les bases utilisées ; ce répertoire seul ne définit pas le niveau d’intégration. |
| Functional | Parcours navigateur Symfony, sessions, formulaires, visibilité et droits. |
| Twig / Security | Composants, pages d’erreur et services de sécurité. |

Supports :

- [DoctrineTestTrait.php](../../../sitezinzine/tests/Support/DoctrineTestTrait.php) : démarre une transaction et rollback à la fermeture, avec EntityManager de test.
- [FunctionalTestCase.php](../../../sitezinzine/tests/Support/FunctionalTestCase.php) : KernelBrowser sans reboot entre étapes, transaction et fixtures identifiables ; comptes de test vérifiés/approuvés par défaut.
- [ControllerActionTestCase.php](../../../sitezinzine/tests/Support/ControllerActionTestCase.php) et [PublicControllerActionTestCase.php](../../../sitezinzine/tests/Support/PublicControllerActionTestCase.php) : supports d’appel/test des contrôleurs ; ne pas les assimiler automatiquement à une navigation HTTP complète.
- [FormIntegrationTestCase.php](../../../sitezinzine/tests/Support/FormIntegrationTestCase.php) : environnement et fixtures des formulaires.

La cartographie recense les scénarios de chaque fichier de test. Les tests de flux publication/dévalidation prioritaires sont regroupés dans [grid.md](grid.md#tests-à-transmettre-avec-le-cycle).

L’inventaire porte sur les **156 fichiers PHP effectivement présents dans tests**, y compris supports et fichiers ignorés/non suivis par Git. La présence locale ne prouve pas leur inclusion dans un checkout distant. Les nouveaux tests sont répartis dans l’organisation existante :

| Parcours | Fichiers et assertions principales |
| --- | --- |
| Parc | [PendingRebroadcastControllerTest.php](../../../sitezinzine/tests/Controller/Admin/PendingRebroadcastControllerTest.php), [PendingRebroadcastRepositoryTest.php](../../../sitezinzine/tests/Repository/PendingRebroadcastRepositoryTest.php), [PendingRebroadcastTest.php](../../../sitezinzine/tests/Entity/PendingRebroadcastTest.php) : duplication, placement, retrait dismissed conservé et masqué ; GET mixte : non régulières calculées, Diffusion unpublished + futurs drafts sans doublon testés ; module JS testé sous jsdom. Pas de scénario repository dédié au tri de findAllForPool ni navigateur natif. |
| Population automatique du Parc (unitaire) | [PendingRebroadcastServiceTest.php](../../../sitezinzine/tests/Service/PendingRebroadcastServiceTest.php) : seuil par couple émission/groupe 2/3/4, présence, déduplication du lot, groupes indépendants, sans flush ; [GridPublicationServiceTest.php](../../../sitezinzine/tests/Service/GridPublicationServiceTest.php) : lot/borne de l’horloge et flush avant population. Le vrai service peut être exercé indirectement par les tests d’intégration de publication, mais le vrai populator et son seuil sont vérifiés dans PendingRebroadcastServiceIntegrationTest (appel direct, pas publishWeek) ; comptage SQL countPublishedBeforeByEmissionAndGroup testé dans DiffusionRepositoryTest. |
| Placement du Parc (unitaire) | [RegularRebroadcastPlacementServiceTest.php](../../../sitezinzine/tests/Service/RegularRebroadcastPlacementServiceTest.php) : gardes, groupe manuel accepté, borne régulière, collisions, durée/rangs et conservation du Pending après refus. Les tests HTTP du contrôleur complètent ces doubles. |
| Rendu des rangs (intégration Twig) | [GridTemplateTest.php](../../../sitezinzine/tests/Twig/Admin/GridTemplateTest.php) : badges et classes des passages manuels en mode draft/validated_diffusion ; ne couvre pas le Parc ni Stimulus. |
| Hydratation des déplacements (unitaire) | [GridViewBuilderTest.php](../../../sitezinzine/tests/Service/GridViewBuilderTest.php), `testDiffusionModeHydratesRescheduledSegmentAtEffectiveTime()` et `testDiffusionModeHydratesRescheduledSegmentFromPreviousWeek()` : rattachement à destination, IDs/émission/groupe et absence de doublon ; autre émission à l’origine laissée indépendante. Builder, projection, détecteur et repositories simulés : pas un cycle intégré publication → relecture/rendu. `testDraftModeLoadsRescheduledDraftUsingOriginalOccurrence()` vérifie séparément la clé d’origine du mode Draft. |
| Conflits et mutations | [GridPlacementConflictServiceTest.php](../../../sitezinzine/tests/Service/GridPlacementConflictServiceTest.php), [ProgrammationRuleConflictCheckerTest.php](../../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php), [ProgrammationAssignmentSynchronizerTest.php](../../../sitezinzine/tests/Service/ProgrammationAssignmentSynchronizerTest.php), [ProgrammationRuleMutationServiceTest.php](../../../sitezinzine/tests/Service/ProgrammationRuleMutationServiceTest.php), [ProgrammationRuleWorkflowTest.php](../../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php) : règles détaillées dans le domaine grille. |
| Programme public | [PublicScheduleBuilderTest.php](../../../sitezinzine/tests/Service/PublicScheduleBuilderTest.php) : appel du repository publié, occurrences vides/remplies, projections et tri ; [PublicDailyScheduleBuilderTest.php](../../../sitezinzine/tests/Service/PublicDailyScheduleBuilderTest.php) : transformation quotidienne, playlists, bornes et élément courant, sans exécuter le carrousel JS. |
| Images du site | [SiteImageTest.php](../../../sitezinzine/tests/Entity/SiteImageTest.php), [SiteImageTypeTest.php](../../../sitezinzine/tests/Form/SiteImageTypeTest.php), [SiteImageRepositoryTest.php](../../../sitezinzine/tests/Repository/SiteImageRepositoryTest.php) : modèle, formulaire et recherche par clé ; aucun test contrôleur dédié. |
| Recherche publique | [EmissionSearchTypeTest.php](../../../sitezinzine/tests/Form/EmissionSearchTypeTest.php) : option public_only ; [EmissionRepositoryTest.php](../../../sitezinzine/tests/Repository/EmissionRepositoryTest.php) : exclusion des URL nulles/vides dans la liste par catégorie. |
| Profil/mot de passe | [ChangePasswordTypeTest.php](../../../sitezinzine/tests/Form/ChangePasswordTypeTest.php), [ProfileWorkflowTest.php](../../../sitezinzine/tests/Functional/ProfileWorkflowTest.php), [ResetPasswordWorkflowTest.php](../../../sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php) et tests d’actions existants actualisés. |
| Contrôle des comptes | [UserCheckerTest.php](../../../sitezinzine/tests/Security/UserCheckerTest.php) : états supprimé/vérifié/approuvé ; [UserTest.php](../../../sitezinzine/tests/Entity/UserTest.php) : désactivation/réactivation ; [UserControllerTest.php](../../../sitezinzine/tests/Controller/Admin/UserControllerTest.php) : le DELETE ne doit jamais appeler remove(). |
| Renvoi de confirmation | [RegistrationControllerTest.php](../../../sitezinzine/tests/Controller/RegistrationControllerTest.php) : lien depuis login, compte inconnu/déjà vérifié, CSRF et rate limiter. |

La lecture des assertions et des doubles permet de décrire les scénarios présents, sans certifier leur réussite ni une couverture exhaustive. Aucune suite dédiée à un service ne doit être inventée à partir de son seul nom ; les couvertures indirectes sont précisées dans les domaines.

Pour exécuter ultérieurement la suite dans son environnement adapté, depuis la racine Symfony :

```bash
php -d memory_limit=2G bin/phpunit
```

Aucun test n’a été exécuté ni modifié pendant cette tâche documentaire. Aucun résultat PHPUnit/Vitest ni taux de couverture n’est revendiqué.

## JavaScript : suites et configuration actuelles

[vitest.config.js](../../../sitezinzine/vitest.config.js) : environnement jsdom, découverte `tests/js/**/*.test.js`, setupFiles, clearMocks/restoreMocks/unstubGlobals. [package.json](../../../sitezinzine/package.json) : Vitest et provider @vitest/coverage-v8 **2.1.9**, jsdom **24.1.3** ; scripts test:js, test:js:watch et test:js:coverage. La couverture V8 est désormais configurée pour assets/**/*.js, reporters text/html et sortie `var/coverage-js`, en excluant les copies TinyMCE et assets/vendor. Sa configuration ne prouve ni génération ni résultat courant.

**18 suites JS présentes** : index des sources/tests dans [files.md](../files.md#tests), [workflows et limites de grille](grid.md#tests-javascript-et-interactions-actuelles). [setup.js](../../../sitezinzine/tests/js/setup.js) et [support/dom.js](../../../sitezinzine/tests/js/support/dom.js) isolent DOM, sessions, réseau, timers et cycles Stimulus. La couverture PHP et la couverture JS sont distinctes ; les mocks de fetch/Location/widgets ne certifient pas le comportement serveur ou navigateur natif.

Commandes depuis la racine Symfony sous Windows : `yarn.cmd test:js`, `yarn.cmd test:js:watch`, `yarn.cmd test:js:coverage`. Aucune commande de tests ni de couverture exécutée pendant ce relevé documentaire. Le répertoire tests/js est autorisé dans .gitignore ; les autres sous-répertoires de tests restent ignorés par défaut.

## Vérification des deux affichages de conflits

| Niveau | Preuve présente | Limite |
| --- | --- | --- |
| Service isolé | [ProgrammationRuleConflictCheckerTest.php](../../../sitezinzine/tests/Service/ProgrammationRuleConflictCheckerTest.php) : cycles, parités, fenêtres, auto-comparaison, conflits internes et réactivation ; rediffusions mensuelles propres/d’origine et parités des rediffusions hebdomadaires | Ne rend aucun des deux Twig |
| Action de listing | [ProgrammationRuleControllerTest.php](../../../sitezinzine/tests/Controller/Admin/ProgrammationRuleControllerTest.php) : `testIndexUsesNonDeletedRules()`, `testIndexMarksInactiveRuleWithStructuralConflict()` | Assertions des données `conflictStates`, pas du rendu visuel |
| Action de détail | [ProgrammationRuleSlotControllerTest.php](../../../sitezinzine/tests/Controller/Admin/ProgrammationRuleSlotControllerTest.php) : `testIndexDisplaysSlotsForRequestedRule()` | Scénario sans conflit, carte `conflictsBySlotId` vide ; ne démontre pas toutes les symétries de paires internes |
| Parcours HTTP | [ProgrammationRuleWorkflowTest.php](../../../sitezinzine/tests/Functional/ProgrammationRuleWorkflowTest.php) : `testConflictingSlotDisablesRuleThenConflictCanBeFixedAndRuleReactivated()` | Texte « Conflit » sur le détail après désactivation ; aucune comparaison dédiée listing/détail d’une règle active conflictuelle ni assertion visuelle mobile identifiée |

La chaîne de calcul et les conditions Twig exactes sont centralisées dans [grid.md](grid.md#affichage-des-conflits-sur-les-deux-écrans), sans déduire des tests un comportement absent de leurs assertions.

## Livraison et intégrations : frontières de cette documentation

Les recettes [docker-compose.prod.yml](../../../sitezinzine/docker-compose.prod.yml), [docker/prod/docker-compose.prod.yml](../../../sitezinzine/docker/prod/docker-compose.prod.yml), [docker/prod/docker-compose.init.yml](../../../sitezinzine/docker/prod/docker-compose.init.yml), [docker/prod/dockerfile.prod](../../../sitezinzine/docker/prod/dockerfile.prod) et [docker/entrypoint.sh](../../../sitezinzine/docker/entrypoint.sh) décrivent des configurations, pas une preuve de la configuration lancée sur un serveur. Les migrations du script d’entrée sont commentées.

La documentation d’exploitation existante est conservée : [sitezinzine/Docs/12-deploiement.md](../../../sitezinzine/Docs/12-deploiement.md) et [sitezinzine/Docs/deploiement.md](../../../sitezinzine/Docs/deploiement.md). La seconde est un tutoriel distinct ; elle ne sert pas de source de vérité pour le comportement métier analysé ici.

`LIBRETIME_WEEK_INFO_URL` est déclaré dans les paramètres de services ; aucun export automatique de grille vers LibreTime n’est établi par le cycle de publication lu. Le RSS et les envois d’emails sont des appels externes, non des composants à documenter dans vendor. Les fichiers générés, ressources tierces minifiées, caches, node_modules et vendor ont été exclus de l’inventaire.

## Suites de grille à retrouver rapidement

Voir [tests du Parc](grid.md#tests-du-parc-et-limites-de-couverture), [annulation affectée](grid.md#annulation-affectée--retrait-atomique-et-restauration-vide) et [visibilité hebdomadaire](grid.md#visibilité-selon-la-semaine-affichée-et-chargement-groupé). GridOccurrenceCancellationWorkflowTest couvre de vrais POST, historique, rangs et rollback. RegularPendingVisibilityTest/RegularPendingWeekContextTest couvrent le vrai GET et son contexte. PendingRebroadcastServiceTest/IntegrationTest, GridAssignmentServiceTest et ProgrammationAssignmentSynchronizerTest distinguent les réguliers optionnels des groupes manuels ; les noms actuels des tests sont dans files.md.

Aucune suite exécutée pour cette mise à jour ; les anciens bilans RED/GREEN d’une autre révision ne sont pas un résultat sur ce checkout.
