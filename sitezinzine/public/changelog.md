# Changelog

## [1.0.139] - 2026-12-28
### Ajouts
- Adoption de la licence GPL-3.0-or-later pour le code applicatif de Radio Zinzine.
  - Ajout du fichier `LICENSE`.
  - Ajout du fichier `THIRD-PARTY-NOTICES.md` recensant les licences et mentions relatives aux composants tiers.
  - Harmonisation des déclarations de licence dans le README, `composer.json` et `package.json`.
- Mise en place d'un système de traçabilité des sources distribuées.
  - Ajout des manifestes `source-provenance.json` et `source-allowlist.json`.
  - Identification des versions, commits historiques, dépendances et empreintes des fichiers.
  - Gestion explicite des exclusions, omissions et réserves de conformité.
- Développement d'un générateur sécurisé d'archives de sources en Python, sans dépendance externe.
  - Sélection des fichiers depuis les commits Git historiques.
  - Prise en charge des sources locales et des archives tierces ZIP et TAR.GZ.
  - Contrôle des chemins, des empreintes SHA-256 et de l'intégrité des fichiers.
  - Protection contre les traversées de répertoires, les liens symboliques, les collisions de chemins et l'inclusion de fichiers sensibles.
  - Génération d'archives ZIP avec manifeste interne et rapport externe.
  - Vérification de l'intégrité des archives et évaluation indépendante de leur éligibilité à la publication.
  - Mise en place d'un registre de preuves indépendant.
  - Ajout des commandes CLI `generate`, `verify` et `evaluate`.
  - Couverture de 69 cas de test, dont des tests spécifiques à chaque plateforme.
  - Génération et vérification d'une première archive candidate historique v1.0.138, volontairement incomplète et non publiable.
- Préparation de l'intégration du générateur d'archives de sources dans la chaîne CI/CD.
  - Ajout d'un job GitHub Actions manuel `prepare-sources`, sans publication d'image Docker.
  - Collecte des preuves de construction : tag, commit, identifiants CI, empreintes des fichiers de verrouillage et digest OCI.
  - Inventaire des ressources frontend intégrées dans l'image Docker.
  - Préparation des contrats de génération propres à chaque version.
  - Génération et vérification conditionnelles des archives candidates.
  - Séparation des artefacts de preuves et des archives candidates vérifiées.
  - Ajout de six tests automatisés dédiés à la préparation CI/CD.
  - Documentation des procédures, des contrôles et des limites de l'intégration.
  - Préparation de la future architecture de déploiement fondée sur le principe « Build once, deploy many ».
### Corrections
- Harmonisation de la gestion des dépendances JavaScript autour de Yarn Classic 1.22.22.
  - Suppression du fichier `package-lock.json` devenu redondant.
  - Conservation d'un unique fichier de verrouillage `yarn.lock`.
  - Uniformisation de la résolution des dépendances entre le développement Windows et les builds Docker Linux.
- Mise à jour ciblée de `cross-spawn` de la version 7.0.6 vers la version 7.1.2.
  - Correction de la vulnérabilité critique CVE-2026-137199.
  - Correction de la vulnérabilité complémentaire GHSA-w3gc-668g-rf8f.
  - Conservation des versions de Webpack CLI, Vite et des autres dépendances JavaScript.
  - Validation des installations verrouillées et des compilations Encore sous Windows et Docker Linux.
- Harmonisation des conditions de visibilité entre les listes et les fiches publiques des annonces par centralisation du prédicat dans le repository.
- Maintien de la visibilité des annonces jusqu'à la fin du dernier jour de l'événement, selon le fuseau horaire Europe/Paris.
- Suppression d'une recherche redondante lors de la consultation d'une annonce publique.
- Fiabilisation de l'intégration de TinyMCE avec Stimulus et Turbo.
  - Annulation de l'initialisation différée de l'éditeur lorsque son contrôleur est déconnecté avant le montage.
  - Rejet explicite des réponses JSON d'upload nulles.
  - Rejet des réponses d'upload contenant une propriété `location` non textuelle.
  - Suppression des URL de feuilles de styles vides transmises à l'éditeur.
  - Suppression d'une référence à une feuille de styles obsolète dans le formulaire administratif d'édition des annonces.
  - Conservation des URL internes sous forme de chemins relatifs à la racine du site, indépendamment de l'environnement de développement ou de déploiement.
  - Conservation des URL externes, paramètres de requête et ancres.
- Correction du balisage HTML de la présentation des événements sur les fiches publiques afin de permettre l'affichage valide des contenus éditoriaux enrichis.
- Correction d'une erreur HTTP 500 lors de l'ouverture du formulaire de création des pages éditables, liée à la récupération des ressources CSS Webpack Encore.
- Correction d'une erreur HTTP 500 lors de la soumission d'un titre vide dans les formulaires de pages éditables.
- Correction d'une erreur HTTP 500 lors de la soumission d'un titre vide dans les formulaires de création et de modification des émissions.
  - Ajout d'une contrainte de validation du titre au niveau de l'entité `Emission`.
  - Rejet des titres vides ou composés uniquement d'espaces.
  - Conservation du contenu éditorial saisi lors du refus du formulaire.
### Sécurité
- Sécurisation de la visibilité publique des annonces : exclusion des annonces non validées, dévalidées, supprimées logiquement ou expirées, aussi bien dans les listes que lors d'une consultation directe.
- Retour d'une réponse HTTP 404 pour toute annonce non accessible publiquement, indépendamment du rôle de l'utilisateur connecté.
- Protection CSRF des actions administratives de validation, de dévalidation et de suppression logique des annonces, avec des jetons spécifiques à chaque action et à chaque annonce.
- Renforcement de la validation des réponses des endpoints de téléversement d'images utilisés par TinyMCE.
### Tests
- Ajout de tests fonctionnels couvrant la visibilité publique des annonces, leur création anonyme, les transitions de modération et les restrictions d'accès selon les rôles.
- Ajout de tests de protection CSRF vérifiant l'absence de mutation persistée en cas de jeton absent, invalide ou associé à une autre annonce ou action.
- Ajout de tests de soumission des formulaires administratifs réellement rendus.
- Validation finale ciblée de la protection CSRF et de la visibilité publique : 46 tests réussis, 233 assertions, aucun échec ni erreur.
- Ajout de 36 tests JavaScript dédiés au contrôleur Stimulus de TinyMCE.
  - Initialisation et configuration de l'éditeur.
  - Gestion des instances et des écouteurs d'événements.
  - Annulation des initialisations différées.
  - Cycle de vie Stimulus et événements Turbo.
  - Synchronisation du contenu éditorial avec les formulaires Symfony.
  - Configuration des ressources CSS et des options de conversion des URL.
  - Gestion des téléversements d'images publics et administratifs.
  - Gestion des erreurs HTTP, réseau et des réponses JSON invalides.
- Renforcement des tests fonctionnels des formulaires éditoriaux.
  - Création et modification des émissions, catégories, annonces, événements et pages éditables.
  - Conservation du HTML enrichi après enregistrement et réouverture.
  - Conservation des contenus soumis lors du refus d'un formulaire.
  - Vérification du rendu des contenus éditoriaux.
- Ajout de tests fonctionnels des endpoints de téléversement d'images.
  - Vérification des autorisations d'accès.
  - Contrôle du format des réponses JSON.
  - Vérification de l'intégrité des fichiers enregistrés.
  - Isolation des fichiers de test et nettoyage des ressources temporaires.
- Ajout de tests unitaires et fonctionnels de validation des titres des émissions.
- Validation ciblée des 36 tests JavaScript du contrôleur TinyMCE, sans échec.
- Validation ciblée des téléversements d'images : 13 tests réussis, 81 assertions, aucun échec ni erreur.
- Validation ciblée des titres des émissions : 15 tests réussis, 89 assertions, aucun échec ni erreur.
- Validation manuelle en environnement de développement.
  - Contrôle visuel des dix formulaires intégrant TinyMCE.
  - Vérification de la conservation des contenus éditoriaux sur des parcours représentatifs.
  - Vérification de la portabilité des liens internes et externes.
  - Vérification de la synchronisation du contenu avant enregistrement.
  - Vérification de la conservation du contenu après refus d'un formulaire.
  - Téléversement réel d'images via les endpoints public et administratif.
  - Insertion, enregistrement et réouverture d'un contenu vidéo.
  - Vérification de l'unicité de l'instance TinyMCE après navigation et retour sur un formulaire.
### Sécurité et migration de l'éditeur de texte enrichi
- Migration de TinyMCE 7.9.1 vers 8.12.0 avec verrouillage exact de la dépendance dans Yarn.
- Mise à jour de DOMPurify embarqué de 3.2.4 vers 3.5.0 et intégration des correctifs de sécurité identifiés.
- Conservation des 22 plugins, des quatre configurations éditoriales et des dix intégrations de formulaires existantes.
- Vérification de l'intégrité des ressources compilées et de leur correspondance avec la distribution installée.
- Validation de 141 tests automatisés distincts, représentant 587 assertions PHPUnit après déduction des recouvrements.
- Validation navigateur en DEV : conservation des contenus HTML, rédaction, annulation et rétablissement, listes, uploads public et administratif, proportions des images, synchronisation des formulaires et navigation.
- Actualisation des notices de licences et du manifeste de provenance de TinyMCE et DOMPurify, avec conservation des déclarations historiques.
- Vérification de la correspondance des 272 fichiers du paquet npm avec l'installation locale et le dépôt officiel de distribution TinyMCE.
- Consolidation de la documentation technique et des réserves de provenance, sans autorisation prématurée de publication des archives de sources.
- Validation globale de la suite PHPUnit après nettoyage des caches Symfony DEV et TEST : 4 282 tests, 36 461 assertions, aucun échec ni erreur et quatre tests ignorés.
- Validation globale de la suite Vitest : 423 tests réussis répartis sur 20 fichiers, sans échec.
- Localisation française de TinyMCE 8.12.0 : intégration d'un dictionnaire local de 286 clés, suppression du recours au CDN linguistique, documentation des licences et de la provenance des traductions, validation des quatre configurations éditoriales et ajout de tests automatisés dédiés.
### Adaptation des occupations des créneaux de programmation
- Distinction entre la durée théorique de réservation d'un créneau régulier et la durée effective de l'émission affectée.
- Adaptation de l'occupation du créneau à la durée réelle de l'émission, qu'elle soit supérieure ou inférieure à la durée initialement réservée.
  - Arrondi de la durée d'occupation au quart d'heure supérieur.
  - Conservation de la durée réelle renseignée dans la fiche de l'émission.
  - Conservation de la durée théorique des règles de programmation.
  - Application de la même durée d'occupation à la première diffusion et aux rediffusions associées.
  - Prise en compte des rediffusions réparties sur plusieurs semaines radiophoniques.
  - Restauration de la durée théorique de réservation lors du retrait de l'émission.
- Harmonisation des occupations effectives dans les grilles en brouillon et les grilles publiées.
- Prise en compte des durées effectives lors de la projection des occurrences déplacées et arbitrées.
- Conservation de l'identité et de l'horaire d'origine des occurrences indépendamment de leur position effective dans la grille.
- Fiabilisation de la représentation des occurrences annulées, déplacées et fantômes.
### Détection et résolution des conflits de programmation
- Déplacement de la détection finale des conflits après l'hydratation des occupations effectives de la grille.
- Correction des contrôles de placement utilisant les durées théoriques au lieu des occupations effectives.
  - Prise en compte des créneaux dont l'occupation a été raccourcie ou allongée.
  - Prise en compte des occurrences déplacées après arbitrage.
  - Conservation des contrôles complémentaires sur les brouillons et les programmations manuelles.
  - Récupération groupée des occupations régulières sans ajout de requête individuelle par segment.
- Ajout de la détection des conflits entre programmations régulières et manuelles.
  - Introduction du type de conflit `regular_manual_overlap`.
  - Signalement réciproque du chevauchement sur les deux programmations concernées.
  - Qualification des chevauchements partiels, contenus et totaux.
  - Gestion des conflits multiples impliquant plusieurs occurrences.
  - Conservation des identités propres aux programmations régulières et manuelles.
  - Exclusion des occurrences annulées et des positions d'origine devenues non bloquantes.
- Harmonisation des références de conflit entre les modes brouillon et diffusion.
- Amélioration de la consultation des conflits depuis la barre latérale de la grille.
  - Navigation entre les occurrences directement en conflit.
  - Accès aux post-it masqués par la superposition des programmations.
  - Sélection de l'occurrence réelle correspondant à la référence de conflit.
  - Conservation des mécanismes de résolution propres à chaque type de programmation.
  - Conservation des confirmations et des mécanismes existants de suppression individuelle ou groupée.
  - Conservation des restrictions de modification des grilles validées dans l'interface.
  - Protection contre les sélections ambiguës ou les références d'occurrences introuvables.
- Correction de l'affichage des indicateurs de conflit sur les programmations manuelles.
- Harmonisation des conditions d'affichage et d'utilisation des actions d'ajout de rediffusions manuelles.
### Cohérence des diffusions publiées
- Fiabilisation de l'association entre les occurrences régulières et les diffusions publiées.
  - Priorité donnée aux liaisons existantes entre les brouillons et les diffusions publiées.
  - Prise en compte de l'identité du créneau, de l'horaire d'origine et de l'horaire effectif.
  - Distinction entre les publications régulières et manuelles partageant un même horaire.
  - Conservation des différentes diffusions publiées simultanément.
  - Refus des associations ambiguës entre une publication et une occurrence régulière.
  - Conservation des publications historiques dépourvues de brouillon associé.
- Suppression du CRUD administratif historique des diffusions, devenu inutilisé.
  - Suppression du contrôleur, du formulaire, des six templates et des deux fichiers de tests exclusivement associés à ce parcours.
  - Conservation des fonctionnalités de consultation des groupes de diffusion.
  - Conservation de l'historique des diffusions depuis les fiches administratives des émissions.
  - Conservation des entités, repositories et services nécessaires à la grille, aux publications, aux exports et au programme public.
  - Actualisation de la documentation d'architecture.
### Refonte du programme public
- Correction des décalages horaires liés à l'interprétation des dates civiles enregistrées en base de données.
  - Normalisation des horaires dans le fuseau Europe/Paris.
  - Conservation des composantes horaires civiles des diffusions enregistrées.
  - Harmonisation de l'affichage des horaires entre le programme hebdomadaire et le programme quotidien.
  - Prise en compte des horaires d'été et d'hiver.
- Mise en place de périodes publiques de huit journées complètes, du lundi au lundi inclus.
  - Conservation de la semaine radiophonique administrative du mardi au lundi.
  - Navigation entre les périodes publiques par incréments de sept jours.
  - Conservation des journées déjà écoulées dans la période actuelle.
  - Affichage des diffusions régulières et manuelles effectivement publiées.
  - Conservation des programmations génériques pour les créneaux réguliers sans affectation publiée.
  - Exclusion des affectations non publiées du programme public.
- Ajout de la consultation des archives du programme radiophonique.
  - Accès aux périodes historiques jusqu'à la semaine civile contenant la plus ancienne diffusion publiée disponible.
  - Affichage exclusif des diffusions historiques effectivement enregistrées et publiées.
  - Absence de reconstruction des anciennes programmations à partir des règles actuelles.
  - Conservation des diffusions historiques partageant un même horaire.
  - Conservation des informations historiques disponibles.
  - Conservation d'une heure de fin indéterminée lorsque ni l'heure de fin ni la durée historique ne sont renseignées de manière exploitable.
  - Conservation des périodes historiques entièrement vides avec affichage d'un message explicite.
- Ajout des contrôles de navigation dans le programme public.
  - Navigation vers les périodes précédentes et suivantes autorisées.
  - Retour direct vers la période actuelle.
  - Sélection d'une date depuis un calendrier Flatpickr.
  - Rattachement de la date sélectionnée au lundi de sa semaine civile.
  - Gestion du lundi partagé entre deux périodes consécutives.
  - Limitation de la navigation aux périodes actuelles et historiques.
  - Validation côté serveur des dates et des bornes de consultation.
  - Redirection vers la période actuelle en cas de date invalide, inexistante ou hors limites.
- Correction du positionnement des ancres journalières lors de la navigation avec Turbo.
  - Suppression du défilement fluide local incompatible avec le positionnement des ancres.
  - Vérification du positionnement des huit journées sur ordinateur et mobile.
  - Conservation de la lecture du flux radio lors des parcours de navigation vérifiés.
### Thèmes et fiches publiques des émissions
- Ajout de l'affichage du thème des émissions publiées dans le programme actuel et les archives.
  - Affichage du thème uniquement lorsqu'il est renseigné.
  - Absence de thème artificiel pour les programmations génériques.
  - Chargement anticipé des thèmes lors de la récupération des diffusions publiées.
- Conservation dans le programme public des diffusions associées aux émissions supprimées logiquement.
  - Conservation du titre, de la catégorie, du thème et des autres informations disponibles.
  - Affichage de la mention « Émission supprimée ».
  - Suppression du lien vers la fiche publique de l'émission supprimée.
- Correction de l'accès aux fiches publiques des émissions actives dépourvues de thème.
  - Suppression du refus de consultation lié à la seule absence de thème.
  - Omission des informations et recommandations dépendant du thème lorsque celui-ci est absent.
  - Conservation des informations éditoriales et des fonctionnalités indépendantes du thème.
  - Conservation de la hiérarchie existante des images de remplacement.
  - Absence d'attribution automatique d'un thème de substitution.
- Protection des fiches publiques des émissions supprimées logiquement par une réponse HTTP 404, indépendamment de la présence d'un thème.
- Conservation des mécanismes administratifs existants de consultation et de restauration des émissions supprimées.
- Correction du titre HTML des fiches publiques des émissions.
### Affichage des rediffusions dans le programme public
- Ajout de l'affichage des passages ultérieurs associés à chaque diffusion publiée.
  - Sélection exclusive des diffusions actuellement publiées.
  - Vérification de l'égalité exacte de la clé de groupe d'affectation.
  - Vérification de l'identité de l'émission associée.
  - Sélection des passages strictement postérieurs à la diffusion consultée.
  - Prise en compte des rediffusions situées en dehors de la période publique affichée.
  - Conservation des rediffusions admissibles indépendamment de leur rang et de l'existence d'une preuve historique de validation manuelle.
  - Exclusion des diffusions dépubliées et des groupes d'affectation inexploitables.
  - Absence de reconstruction artificielle des groupes historiques.
  - Exclusion des diffusions appartenant à une autre émission malgré une clé de groupe commune.
  - Déduplication des horaires identiques dans les listes de rediffusions sans modification des données persistées.
  - Conservation des publications individuelles partageant un même horaire.
  - Conservation des rediffusions admissibles des émissions supprimées logiquement.
- Ajout d'une recherche groupée des rediffusions pour l'ensemble des groupes exploitables de la période affichée.
  - Absence de requête supplémentaire lorsque aucun groupe exploitable n'est présent.
  - Vérification exacte des clés indépendamment des règles de comparaison de la collation MySQL.
  - Indexation en mémoire des candidats par groupe, émission et horaire.
  - Tri chronologique des passages ultérieurs.
- Mise en place d'une présentation responsive des rediffusions.
  - Affichage dans une colonne latérale sur ordinateur.
  - Affichage sous le contenu principal sur mobile.
  - Adaptation automatique du libellé au singulier ou au pluriel.
  - Affichage des dates complètes et des horaires en français.
  - Absence de bloc ou d'espace réservé lorsqu'aucune rediffusion admissible n'existe.
  - Diminution progressive de la liste des rediffusions au fil des passages consultés.
### Synchronisation des publications et du programme public
- Vérification de la synchronisation du programme public après validation, dévalidation et revalidation manuelles des grilles.
- Consolidation du comportement de republication automatique lors de la propagation d'une affectation vers une semaine déjà validée.
  - Conservation de l'état de validation manuelle de la semaine indirectement affectée.
  - Conservation de sa révision manuelle de validation.
  - Actualisation de la révision exportable lorsque le contenu exportable change.
  - Conservation de l'identifiant de la diffusion, de son groupe d'affectation et de sa liaison avec le brouillon.
  - Conservation de l'horaire de diffusion.
  - Maintien en brouillon de la semaine source non validée.
  - Vérification automatisée de l'actualisation du programme public après republication.
### Optimisation technique
- Récupération groupée des occupations régulières nécessaires aux projections et aux contrôles de placement.
- Réutilisation des occupations déjà hydratées pour la détection finale des conflits.
- Limitation des recherches historiques à la période publique consultée, sans chargement intégral des archives.
- Composition de la période publique actuelle à partir des deux semaines radiophoniques nécessaires, sans duplication de la logique de construction hebdomadaire.
- Chargement anticipé des thèmes afin d'éviter les requêtes individuelles supplémentaires lors de leur consultation.
- Recherche groupée des rediffusions et indexation des résultats en mémoire.
- Vérification MySQL de l'absence de requête de recherche des rediffusions sans groupe exploitable, de l'exécution d'une seule requête groupée et de l'absence de requête supplémentaire pour la lecture des informations nécessaires.
- Vérification MySQL de l'absence de requête supplémentaire lors de la consultation du nom d'un thème chargé par anticipation.
### Tests et consolidation de la programmation radiophonique
- Renforcement des tests unitaires et d'intégration relatifs aux occupations effectives des créneaux réguliers.
  - Adaptation des durées et restauration des réservations théoriques.
  - Propagation des occupations vers les rediffusions.
  - Projection des occurrences déplacées et arbitrées.
  - Conservation des identités et des horaires d'origine.
- Validation ciblée de la détection des conflits après hydratation : 49 tests réussis, 389 assertions, aucun échec ni erreur.
- Validation ciblée des contrôles de placement : 21 tests réussis, 120 assertions, aucun échec ni erreur.
- Consolidation backend des conflits mixtes : 51 configurations réussies, 548 assertions, aucun échec ni erreur.
- Validation de 139 configurations de tests JavaScript relatives à la consultation des conflits, à la sélection des occurrences et aux mécanismes de résolution.
- Vérification du rendu Twig réel de la grille : 1 test, 168 assertions, avec contrôle des identités et des références de conflit.
- Consolidation des identités des publications et des références de conflit : 122 configurations réussies, 783 assertions PHPUnit, aucun échec ni erreur.
- Validation ciblée des fonctionnalités conservées après suppression du CRUD historique des diffusions : 59 tests réussis, 364 assertions, aucun échec ni erreur.
- Validation ciblée de la correction des horaires civils : 47 tests réussis, 267 assertions, aucun échec ni erreur.
- Renforcement des tests de construction des périodes publiques, de navigation historique, de sélection des dates et de contrôle des bornes.
- Validation ciblée de l'affichage des thèmes et des fonctionnalités utilisant les repositories concernés : 133 configurations réussies, 1 140 assertions, aucun échec ni erreur.
- Validation ciblée des fiches publiques avec ou sans thème et des émissions supprimées : 26 configurations réussies, 214 assertions, aucun échec ni erreur.
- Validation complémentaire des services de mutation et de synchronisation des programmations : 5 tests d'intégration réussis, 76 assertions, aucun échec ni erreur.
- Validation ciblée de la sélection des rediffusions : 79 configurations réussies, 573 assertions, aucun échec ni erreur.
- Validation du rendu Twig des rediffusions : 16 configurations réussies, 173 assertions, aucun échec ni erreur.
- Renforcement de la couverture des archives historiques sans durée ni heure de fin renseignées.
- Consolidation du scénario de republication automatique avec les véritables services de validation, d'affectation, de publication et de construction du programme public : 1 test d'intégration MySQL réussi, 51 assertions, aucun échec ni erreur.
- Vérification de l'intégrité des modifications apportées aux tests par comparaison des empreintes SHA-256 et des tokens PHP, sans perte de couverture existante.
- Consolidation finale de `PublicScheduleBuilderTest` : 34 tests réussis, 183 assertions, aucun échec ni erreur, en 0,699 seconde et 10 Mo de mémoire.
- Maîtrise du coût des dernières consolidations par enrichissement des tests existants, réutilisation des fixtures et limitation des démarrages du kernel Symfony.
- Validation manuelle en environnement de développement.
  - Vérification de l'adaptation des occupations et de la restauration des réservations.
  - Vérification de la détection des conflits mixtes et des conflits multiples.
  - Vérification de la navigation entre les occurrences en conflit.
  - Vérification des déplacements et des suppressions de programmations manuelles.
  - Vérification de la conservation des autres conflits non résolus.
  - Vérification des restrictions de modification des grilles validées dans l'interface.
  - Vérification de la consultation des groupes publiés réguliers et manuels.
  - Vérification de l'historique administratif des diffusions.
  - Vérification de la synchronisation du programme public après validation et revalidation manuelles.
  - Vérification des horaires, des périodes publiques, des archives, du calendrier et des ancres journalières.
  - Vérification de l'affichage des thèmes et des fiches publiques actives.
  - Vérification du retour HTTP 404 pour une émission supprimée.
  - Vérification de l'affichage des rediffusions simples et multiples sur ordinateur et mobile.
  - Vérification de la disparition progressive des rediffusions au fil des passages.
- Clôture et validation des lots 1 à 5 du chantier d'adaptation des occupations et de fiabilisation des conflits de programmation.
### Validation et protection des semaines radiophoniques et suivi des validations
- Blocage de la validation manuelle d'une semaine tant qu'un conflit de programmation effectif non résolu subsiste, qu'il soit régulier ou mixte.
- Centralisation du contrôle des conflits dans un service de validation manuelle réutilisable, avec protection transactionnelle et conservation des mécanismes de republication automatique.
- Désactivation visuelle et fonctionnelle du bouton de validation en présence de conflits, accompagnée d'un message explicatif.
- Distinction des messages d'erreur entre conflits de programmation et collisions techniques de publication.
- Actualisation automatique de la grille après tout retrait réussi d'une affectation, y compris sans propagation, avec conservation de la position de défilement.
- Renforcement des tests unitaires, d'intégration, fonctionnels, Twig et JavaScript couvrant la validation, les conflits, les arbitrages et la suppression des programmations manuelles.
- Mise en place d'un mécanisme commun de protection des semaines radiophoniques validées ou publiées, y compris les semaines validées devenues vides.
- Sécurisation des mutations administratives de la grille et du parc à diffusion en fonction de l'état de protection des semaines et du contexte effectif d'intervention.
- Fiabilisation des propagations entre semaines radiophoniques, avec conservation de la validation lors des republications automatiques sans conflit.
- Révocation automatique de la validation en cas de conflit provoqué par une propagation légitime, sans perte des modifications ni incrémentation de la révision manuelle.
- Ajout d'un module « Semaines en attente de validation » sur le tableau de bord administrateur.
  - Sélection des semaines passées ou courantes précédemment validées ou publiées, désormais dévalidées et dépubliées, disposant encore de contenu publiable.
  - Indication des conflits de programmation et désactivation du bouton de validation en leur présence.
  - Accès direct à la grille.
  - Réutilisation du processus de validation manuelle existant, sans validation automatique.
  - Retour au tableau de bord et actualisation de la liste après validation réussie.
  - Restriction du module aux administrateurs et super-administrateurs.
  - Harmonisation visuelle des boutons et adaptation de l'affichage sur mobile.
- Renforcement de la couverture automatisée des protections hebdomadaires, des propagations, des garanties transactionnelles et du tableau de bord.
- Consolidation finale du lot 6 : 49 configurations PHPUnit réussies (685 assertions) et 50 tests Vitest réussis, sans échec ni erreur.


## [1.0.138] - 2026-12-01
### Ajouts
#### Tests et non-régression
- Renforcement de la couverture des templates Twig avec 14 nouveaux cas de test ciblés :
  - Rendu des grilles imprimables aux formats A4 et A3.
  - Rendu des annonces imprimables et contrôle des droits d'accès aux impressions.
  - Rendu HTML des courriels de confirmation d'inscription, de changement d'adresse et de réinitialisation du mot de passe.
  - Rendu des fiches catégories, des contenus éditoriaux et des états vides.
  - Vérification de l'échappement des données textuelles et de la conservation des contenus HTML autorisés.
  - Vérification des attributs Stimulus et de la conservation des valeurs après rejet du formulaire de programmation.
- Mise en place d'un mécanisme automatisé de comparaison des rendus HTML pour détecter les régressions lors des futures mises à jour de Twig.
  - Constitution de 10 références HTML déterministes.
  - Comparaison stricte des rendus, sans normalisation du HTML.
  - Identification de la première ligne divergente.
  - Détection des références manquantes.
  - Conservation du HTML brut pour faciliter le diagnostic.
  - Génération explicite des références, sans écrasement automatique.
  - Ajout de 2 tests dédiés au mécanisme de comparaison.
  - Documentation des commandes et des conditions d'exécution.
### Corrections
#### Sécurité et maintenance des dépendances
- Mise à jour ciblée de 16 composants Symfony vers les versions 7.4.24 et 7.4.25.
  - Correction de 39 vulnérabilités recensées lors de l'audit Composer.
  - Renforcement de la sécurité des composants d'authentification, de gestion des sessions, de traitement des requêtes HTTP, de validation, de sérialisation et de messagerie.
  - Conservation de la compatibilité avec Symfony 7.4 et PHP 8.3.
- Mise à jour de Twig de la version 3.28.0 vers la version 3.31.1.
  - Correction de 9 vulnérabilités de sécurité.
  - Conservation des versions des extensions Twig associées.
  - Validation syntaxique des 123 templates Twig.
  - Vérification des rendus HTML avant et après la mise à jour.
  - Aucun écart de rendu identifié en dehors du changement volontaire du numéro de version dans le footer.
- Vérification de la cohérence des 146 packages Composer installés avec le fichier de verrouillage.
- Correction de 48 des 50 vulnérabilités PHP recensées lors de l'audit initial, dans l'environnement de développement.
- Mise à jour de Symfony Twig Bridge de la version 7.4.17 vers la version 7.4.24.
  - Correction de l'incompatibilité liée à la dépréciation de `Twig\TemplateWrapper::unwrap()` depuis Twig 3.30.
  - Validation des 24 tests ciblés sans aucune dépréciation.
  - Validation stricte des 10 références HTML après actualisation du numéro de version du footer.
#### Validation technique
- Campagne PHPUnit globale après les mises à jour Symfony, Twig et Twig Bridge :
  - 4 226 tests.
  - 36 040 assertions.
  - Aucun échec et aucune erreur.
  - 4 tests ignorés.
  - Aucune dépréciation signalée.
- Résolution des 604 occurrences de la dépréciation indirecte liée à `Twig\TemplateWrapper::unwrap()` grâce à la mise à jour de Symfony Twig Bridge.
- Validation syntaxique des 123 templates Twig.
- Validation des 10 références HTML par comparaison stricte, octet par octet.
- Vérification de la cohérence des 146 packages Composer installés.
- Validation des exigences de compatibilité des dépendances Composer avec PHP 8.3.


## [1.0.137] - 2026-11-27
### Ajouts
- Définition de conventions communes de largeur pour les différentes pages du frontend public.
- Harmonisation des gouttières horizontales pour améliorer la cohérence de l'affichage sur ordinateur, tablette et mobile.
- Définition de conventions communes de largeur pour le back-office selon la nature des interfaces : formulaires, fiches de consultation, listes de gestion et tableaux techniques.
- Mise en place de conteneurs et de variables CSS communs pour faciliter la maintenance et garantir la cohérence des interfaces administratives.
- Standardisation des gouttières du back-office : 20 px sur ordinateur, 16 px sur tablette et 12 px sur mobile.
- Ajout de zones de défilement horizontal accessibles au clavier pour les tableaux administratifs nécessitant une largeur importante.
- Ajout d'une représentation condensée de la grille de programmation, masquant la plage sans programmation de 01h00 à 06h30.
- Ajout d'un bandeau visuel matérialisant la plage nocturne masquée, en édition comme en consultation.
- Création d'un module JavaScript dédié à la conversion entre les horaires réels et les positions visuelles dans la grille condensée.
- Ajout de protections empêchant les dépôts et déplacements d'émissions empiétant sur la plage nocturne masquée.
- Ajout d'une validation côté serveur des déplacements par arbitrage susceptibles d'affecter la plage nocturne, y compris pour les rediffusions associées.
### Corrections
#### Frontend public
- Harmonisation de la navbar et du footer avec un contenu centré sur une largeur maximale de 1400 px, tout en conservant les fonds pleine largeur.
- Ajustement des espacements de navigation pour limiter les risques de débordement.
- Réorganisation du formulaire de dépôt d'annonce : largeur maximale de 800 px, disposition sur deux colonnes sur grand écran et une colonne sur mobile.
- Harmonisation des sections « Sur les ondes » et « Dernières émissions » de la page d'accueil avec une largeur maximale de 1400 px.
- Adaptation du carrousel Glide pour afficher 1, 2 ou 3 émissions selon la largeur de l'écran.
- Correction du dimensionnement des cartes des dernières émissions pour éviter les débordements sur les petits écrans.
- Vérification de la cohérence des largeurs sur l'ensemble des routes publiques, y compris les pages du footer, les formulaires d'authentification et les pages d'erreur.
- Préservation des mises en page existantes déjà conformes et de la présentation spécifique du programme hebdomadaire public.
#### Programmation publique et carrousel « Sur les ondes »
- Fiabilisation du rapprochement entre les occurrences théoriques de programmation et les diffusions publiées, commun au programme hebdomadaire et au carrousel de la page d'accueil.
- Remplacement du rapprochement reposant uniquement sur l'égalité des horaires par un mécanisme privilégiant les liens existants entre les diffusions publiées, les brouillons de diffusion et les créneaux de programmation.
- Prise en compte des horaires d'origine et des horaires issus des arbitrages pour identifier correctement les occurrences régulières déplacées.
- Correction de l'affichage injustifié du nom d'une catégorie lorsqu'une diffusion publiée peut être rattachée de manière fiable à l'occurrence régulière correspondante.
- Correction de la perte de diffusions publiées partageant exactement le même horaire de début.
- Conservation de chaque diffusion publiée, y compris lorsqu'aucun rattachement fiable à une occurrence régulière ne peut être établi.
- Sécurisation du rapprochement historique par horaire exact, réservé aux situations sans lien de publication connu et sans ambiguïté.
- Prévention des rattachements incorrects en présence de plusieurs occurrences candidates, de plusieurs diffusions concurrentes ou de brouillons supprimés.
- Correction des rattachements erronés de rediffusions après un arbitrage lorsque plusieurs occurrences partagent un même horaire.
- Prise en compte des divergences de rang entre une diffusion publiée et son brouillon associé, sans remettre en cause les autres contrôles d'identité.
- Conservation des horaires réels des diffusions publiées lorsqu'ils diffèrent des horaires théoriques de programmation.
- Utilisation d'une récupération groupée des brouillons associés aux diffusions publiées afin de limiter les requêtes supplémentaires en base de données.
- Harmonisation de l'interprétation des horaires de programmation dans le fuseau Europe/Paris, indépendamment du fuseau PHP par défaut.
- Correction des incohérences de classement chronologique entre les occurrences théoriques et les diffusions publiées sur les environnements configurés en UTC.
- Harmonisation des bornes de la semaine radiophonique et du classement des occurrences par journée dans le fuseau Europe/Paris.
- Préservation des instants et des fuseaux horaires des objets DateTime déjà renseignés.
- Correction du calcul de la semaine radiophonique courante dans le contrôleur du programme hebdomadaire, en réutilisant l'horloge PSR et le mécanisme RadioWeek existants.
- Garantie du changement de semaine radiophonique le mardi à minuit, heure de Paris, en période estivale comme hivernale.
- Correction de la sélection de la carte active du carrousel lorsque plusieurs occurrences sont simultanément en cours : une diffusion réelle est désormais prioritaire sur une carte générique de catégorie.
- Préservation de l'ordre chronologique des cartes, de leurs horaires, de leurs états de diffusion en cours et du comportement de sélection entre plusieurs diffusions réelles simultanées.
- Préservation de l'affichage générique des catégories pour les occurrences régulières ne disposant pas encore d'une diffusion publiée.
- Maintien de la distinction entre programmation administrative et programmation publique : les affectations non publiées restent invisibles nominativement jusqu'à leur publication.
- Préservation du cycle de validation et de dévalidation des grilles de programmation.
#### Back-office
- Harmonisation des listes de gestion des émissions, catégories, thèmes, éditeurs, utilisateurs, annonces, événements, pages éditoriales, anciens animateurs, règles et créneaux de programmation.
- Harmonisation des résultats de recherche administrative.
- Harmonisation des formulaires de création et de modification selon leur complexité et leurs besoins d'affichage.
- Harmonisation des formulaires de profil, de modification du mot de passe et de gestion des utilisateurs.
- Harmonisation des fiches de consultation et des listes d'émissions associées.
- Préservation de la disposition verticale des cartes d'émissions associées.
- Harmonisation des interfaces de gestion des images du site et des images de tags.
- Correction des débordements horizontaux des tableaux administratifs et amélioration de l'accessibilité de leurs colonnes d'actions sur les petits écrans.
- Correction du dimensionnement du formulaire de création des pages éditoriales sur mobile.
- Correction du dimensionnement du champ de téléversement d'image lors de la modification d'une page éditoriale.
- Correction des débordements provoqués par les titres très longs dans la liste des pages éditoriales.
- Correction des débordements provoqués par les noms d'invités et les libellés de catégories ou de thèmes très longs dans les cartes d'émissions associées.
- Correction de libellés d'accessibilité dans les listes des règles et des créneaux de programmation.
- Correction d'un problème de réinitialisation de la durée d'une émission lors de l'ouverture du formulaire d'édition : la durée enregistrée est désormais conservée, sauf lors d'un changement volontaire de catégorie.
#### Bibliothèque MP3
- Harmonisation graphique de la page d'accueil de la bibliothèque MP3 avec les autres interfaces administratives.
- Harmonisation des pages de consultation de l'inventaire MP3 et des fiches détaillées.
- Harmonisation des listes, fiches détaillées et historiques de la corbeille MP3.
- Harmonisation des interfaces de confirmation des opérations et des pages de résultat en cas d'échec.
- Harmonisation des interfaces de suivi des anomalies de nettoyage, de leurs tentatives de résolution et de leurs historiques.
- Amélioration de la lisibilité des informations techniques, des états, des diagnostics et des actions disponibles.
- Adaptation responsive des tableaux techniques avec défilement horizontal localisé.
- Amélioration de l'affichage des chemins de fichiers, identifiants techniques et autres chaînes de caractères longues.
- Préservation des restrictions d'accès, des confirmations et des protections existantes pour les opérations sensibles.
#### Préparation des fichiers MP3 pour le serveur radio
- Harmonisation graphique de l'interface RadioExport.
- Réorganisation visuelle des commandes de préparation, des informations de référence et des synthèses.
- Harmonisation des listes de travail, des historiques de préparation et des déclarations de transfert.
- Amélioration de la lisibilité des états, des empreintes de contrôle et des liens de téléchargement des archives ZIP et des fichiers JSON.
- Adaptation responsive des tableaux techniques sans perte d'accès aux informations et aux actions.
- Préservation de la distinction entre la déclaration d'un transfert et la confirmation effective de celui-ci.
#### Grille de programmation
- Correction des chevauchements entre la grille de programmation et son panneau latéral sur les écrans de largeur intermédiaire.
- Adaptation de la disposition du panneau latéral selon la largeur réellement disponible.
- Mise en place d'un défilement horizontal localisé permettant de consulter les sept jours de la semaine radiophonique sur les petits écrans.
- Harmonisation graphique des commandes de navigation, des filtres, des boutons et des fenêtres de confirmation de la grille.
- Réduction de 280 px de la hauteur de la grille grâce au masquage de la plage nocturne sans programmation.
- Conservation des 96 créneaux horaires réels par journée, dont 74 restent individuellement visibles dans la grille condensée.
- Adaptation du positionnement des post-it et des interactions de glisser-déposer à la nouvelle représentation temporelle.
- Conservation des horaires réels, des durées et des données de programmation indépendamment de la compression visuelle.
- Sécurisation des dépôts d'émissions régulières, ponctuelles, directes et des rediffusions en attente autour de la plage nocturne.
- Sécurisation des arbitrages et des déplacements associés afin d'éviter toute programmation empiétant sur la plage nocturne.
- Correction d'un comportement permettant de déposer une émission déjà programmée dans les listes latérales des émissions régulières ou ponctuelles sans modification effective de son affectation.
- Préservation du fonctionnement de la corbeille de la grille et des conditions de suppression des émissions programmées.
- Préservation des mécanismes de publication, de dévalidation, de récurrence et de gestion des conflits.
- Préservation des horaires et des formats utilisés par le programme public, la grille imprimable et la préparation des fichiers MP3.
### Tests et qualité
#### Interfaces et grille de programmation
- Réalisation d'audits successifs des interfaces publiques et administratives afin de vérifier la cohérence graphique, le comportement responsive et la préservation des fonctionnalités existantes.
- Ajout de 156 tests unitaires JavaScript couvrant la géométrie temporelle de la grille condensée.
- Ajout de tests de non-régression couvrant les limites horaires de la plage nocturne, les conversions de coordonnées et les dépôts invalides.
- Renforcement des tests des arbitrages et des déplacements de rediffusions associées.
- Ajout de tests vérifiant l'absence de modification des affectations lors d'un dépôt invalide dans les listes latérales de la grille.
- Renforcement des tests Twig concernant la représentation condensée de la grille de programmation.
- Correction de quatre erreurs préexistantes dans les tests de publication et de dévalidation de la grille, liées à l'évolution des dépendances du contrôleur.
- Adaptation des tests de navigation de la bibliothèque MP3 à la nouvelle structure HTML, sans affaiblissement des contrôles d'accès.
- Renforcement des tests de regroupement des événements dans l'historique de la corbeille MP3.
- Adaptation des tests Stimulus du formulaire d'émission au nouveau comportement de conservation de la durée enregistrée.
- Ajout d'un test de non-régression garantissant la conservation de la durée existante lors de l'ouverture du formulaire d'édition d'une émission.
- Renforcement des tests des événements natifs déclenchés lors de l'application des valeurs par défaut d'une catégorie.
#### Programmation publique
- Application d'une démarche TDD avec reproduction des défauts en phase RED avant correction en phase GREEN.
- Ajout de 25 tests PHP couvrant les corrections de la programmation publique et de la sélection de la carte active du carrousel.
- Ajout de tests vérifiant le rattachement des diffusions publiées à leurs occurrences régulières malgré une divergence d'horaire.
- Ajout de tests garantissant la conservation des diffusions publiées partageant un même horaire.
- Ajout de tests couvrant les arbitrages, les ambiguïtés de rapprochement, les brouillons supprimés et les divergences de rang.
- Renforcement des tests garantissant la conservation des occurrences génériques légitimes en l'absence de diffusion publiée.
- Ajout de tests vérifiant l'identité des diffusions publiées, leur indépendance en l'absence de rattachement fiable et l'absence de duplication.
- Suppression des dépendances injustifiées à l'ordre des entrées simultanées dans les assertions des tests.
- Ajout de tests de non-régression couvrant l'interprétation des horaires en période estivale et hivernale, indépendamment du fuseau PHP par défaut.
- Ajout de six cas de test à horloge fixe couvrant le changement de semaine radiophonique autour du mardi à minuit, heure de Paris.
- Ajout de cinq cas de test couvrant la priorité des diffusions réelles dans la sélection de la carte active du carrousel.
- Vérification de la préservation de l'ordre chronologique des cartes et de leurs états de diffusion en cours.
- Validation des corrections dans l'environnement Docker de référence sous PHP 8.3.36.
- Validation des tests ciblés sous les fuseaux PHP UTC et Europe/Paris, avec des résultats identiques.
- Validation de la campagne ciblée finale : 53 tests et 288 assertions réussis dans chacun des deux fuseaux horaires.
- Validation fonctionnelle HTTP de la page d'accueil, du programme hebdomadaire et de la navigation publique.
#### Validation globale
- Validation syntaxique de l'ensemble des 123 templates Twig.
- Validation syntaxique PHP des fichiers modifiés lors des corrections de la programmation publique.
- Vérification de la cohérence des modifications avec git diff --check.
- Nettoyage du cache Symfony de l'environnement test avant la campagne PHPUnit finale.
- Validation de la suite PHPUnit complète le 27 novembre 2026 :
  - 4 210 tests.
  - 4 206 tests réussis.
  - 35 823 assertions.
  - Aucun échec.
  - Aucune erreur.
  - 4 tests ignorés.
  - Durée d'exécution : 15 min 29,320 s.
  - Consommation mémoire : 1,01 Go.
- Validation de la suite Vitest complète :
  - 387 tests réussis répartis dans 19 fichiers.
  - Aucun échec.
- Établissement d'une nouvelle référence de couverture PHP, mesurée avant les dernières corrections de la programmation publique :
  - Lignes : 94,50 % (19 755 / 20 904).
  - Méthodes : 79,15 % (1 416 / 1 789).
  - Classes : 53,41 % (133 / 249).
- Bilan global des suites de tests PHP et JavaScript :
  - 4 597 tests.
  - 4 593 tests réussis.
  - 4 tests ignorés.
  - Aucun échec.
  - Aucune erreur.


## [1.0.136] - 2026-11-23
### Corrections
- Suppression du mot-clé `final` de l'entité `GridWeekValidationState` pour permettre la génération des proxies Doctrine.
- Correction de l'échec de `cache:clear` lors de l'installation des dépendances Composer pendant la construction de l'image Docker de production.
### Validation
- Reconstruction du cache Symfony en environnement `prod` effectuée avec succès en local.
### Déploiement
- Version corrective de la v1.0.135, dont la construction Docker a échoué.
- Aucune modification du schéma de base de données liée à ce correctif.


## [1.0.135] - 2026-11-23
### Ajouts
- Mise en place de la corbeille MP3 réversible, permettant de retirer un fichier audio d'une émission sans le supprimer définitivement.
- Ajout d'un journal métier persistant pour suivre les opérations de mise en corbeille, leurs états et leurs transitions.
- Ajout d'un mécanisme sécurisé de restauration des MP3, avec rétablissement du fichier à son emplacement d'origine et de ses associations en base de données.
- Ajout des interfaces d'administration de la corbeille MP3 : liste paginée, consultation du détail, historique des opérations et confirmation de restauration.
- Ajout de contrôles de sécurité sur les opérations de restauration, notamment les autorisations, les jetons CSRF, les conflits d'association et les collisions de fichiers.
- Mise en place d'un parcours HTTP complet de suppression et de restauration, testé avec les services réels, MySQL TEST et un stockage isolé.
- Ajout de tests unitaires, fonctionnels et d'intégration pour sécuriser les opérations de mise en corbeille, de restauration et leurs différents états.
- Ajout d'une fixture MP3 courte destinée aux tests nécessitant un véritable fichier audio.
- Mise en place de RadioExport pour préparer les fichiers MP3 destinés au serveur radio à partir des diffusions publiées d'une semaine radiophonique validée.
- Ajout d'un espace de préparation privé, organisé par semaine et par tentative, avec génération de manifestes, de rapports JSON et d'archives ZIP.
- Ajout de la vérification des archives ZIP par contrôle des noms, des tailles et des empreintes SHA-256 des fichiers.
- Mise en place des préparations différentielles pour identifier les fichiers nouveaux ou modifiés par rapport à une préparation de référence vérifiée.
- Ajout de la détection des modifications des MP3, y compris les changements de métadonnées ID3 et de couvertures intégrées.
- Ajout d'un historique des préparations avec vérification de leur intégrité et de leur filiation.
- Création de l'interface administrative RadioExport : sélection de la semaine, consultation des préparations, lancement sécurisé et téléchargement des ZIP et rapports.
- Ajout d'une liste de transfert distinguant les fichiers à transférer, déjà transférés, modifiés, indisponibles ou exclus.
- Mise en place de la confirmation manuelle des transferts, avec journal persistant, traçabilité et protection contre les confirmations obsolètes.
- Ajout d'un mécanisme de verrouillage hebdomadaire pour coordonner les préparations, les confirmations et la purge.
- Ajout d'une commande de purge des artefacts RadioExport des semaines expirées, avec mode simulation et fichiers de configuration systemd préparatoires, sans activation automatique.
- Ajout de l'heure du début de l'émission dans l'impression de la grille.
### Corrections
- Correction du formulaire d'édition des émissions : préservation de la durée enregistrée en BDD à l'ouverture du formulaire, avec application de la durée par défaut de la catégorie uniquement si aucune durée n'est renseignée ou lors d'un changement de catégorie.
- Adaptation du test de création d'émission à la gestion interne des URL audio, celles-ci ne pouvant plus être renseignées manuellement lors de la création.
- Optimisation des tests MP3 par remplacement ciblé de la fixture audio longue par une version courte, sans modification des scénarios métier ni des assertions existantes.
- Correction de la sélection des préparations de référence lorsque le rapport d'une tentative intermédiaire est indisponible, sous réserve d'une filiation vérifiable.
- Correction du catalogue RadioExport pour isoler les tentatives aux permissions incorrectes ou présentant des liens symboliques, sans bloquer les autres préparations.
- Harmonisation de la validation de la destination RadioExport entre la consultation, la préparation et la confirmation des transferts.
- Correction des contrôles de références MP3 dans la corbeille, la restauration et les reprises, afin de reconnaître les alias d'URL locales configurés désignant un même fichier physique.
- Prise en compte des références audio des émissions supprimées logiquement dans les contrôles de conflits d'association.
- Correction du troncage des titres d'émission dans les émission d'un quart d'heure.
### Sécurité et fiabilité
- Préservation de la cohérence entre les fichiers physiques, les associations SQL et les journaux d'opérations lors de la suppression et de la restauration.
- Vérification de l'identité des fichiers et des conditions de restauration avant toute modification.
- Conservation des protections contre les écrasements de fichiers, les associations audio concurrentes et les restaurations non autorisées.
- Traçabilité des demandes administratives et des transitions de restauration, avec corrélation entre l'opération, l'administrateur et la tentative.
- Renforcement du nettoyage des données et événements temporaires dans les tests fonctionnels, y compris en cas d'échec.
- Réduction significative du temps d'exécution de plusieurs suites de tests MP3 grâce à l'utilisation d'une fixture audio courte, tout en conservant leur couverture fonctionnelle.
- Sécurisation de la capture des MP3 par verrouillage du stockage et vérification de l'identité et de l'empreinte SHA-256 des fichiers sources.
- Publication contrôlée des préparations RadioExport, avec vérification des archives et publication du rapport final uniquement après validation des artefacts.
- Protection des téléchargements RadioExport par vérification de l'intégrité, contrôle des autorisations et interdiction d'accès direct aux espaces privés.
- Refus du téléchargement des rapports contenant des URL susceptibles d'exposer des paramètres ou fragments sensibles.
- Restriction de RadioExport aux fichiers MP3 locaux de la bibliothèque, sans téléchargement de sources audio externes.
- Refus des nouvelles préparations et confirmations de transfert après expiration de la semaine radiophonique, le mardi à 00 h 00, heure de Paris.
- Conservation de l'accès aux archives historiques intègres jusqu'à leur purge, indépendamment des modifications ultérieures de la grille.
- Protection des MP3 originaux contre la purge RadioExport, limitée aux artefacts privés et aux confirmations des semaines expirées.
- Renforcement des contrôles de références locales avant toute suppression, restauration ou reprise, afin d'empêcher le retrait d'un fichier encore référencé par une autre émission.
- Ajout de tests ciblés couvrant les alias d'URL, les conflits d'association, les interruptions, les préparations différentielles, les expirations et les opérations concurrentes.


## [1.0.134] - 2026-11-18
### Ajouts
- Ajout de tests de régression et de tests unitaires pour sécuriser la visibilité des rediffusions non régulières dans le parc « Émissions à diffuser ».
- Mise en place du socle technique de la bibliothèque audio pour préparer l'inventaire des fichiers MP3 historiques.
- Ajout d'un scanner physique progressif des répertoires MP3, avec contrôle des chemins autorisés, exclusion des répertoires configurés et remontée des erreurs de lecture.
- Ajout d'un collecteur de références audio depuis MySQL, utilisant une lecture cohérente des données et prenant en compte les émissions supprimées logiquement.
- Ajout d'un mécanisme de résolution des URL audio locales pour distinguer les références aux fichiers MP3 des URL externes.
- Mise en place du rapprochement entre fichiers physiques et références en base de données, avec classification des fichiers associés, des associations multiples, des orphelins potentiels, des références problématiques et des situations indéterminées.
- Ajout de mécanismes de tri externe et de fusion progressive pour traiter de grands volumes de fichiers et d'associations tout en limitant l'utilisation de la mémoire.
- Ajout d'un espace de travail temporaire privé, avec contrôle des ressources et validation de l'intégrité des fichiers intermédiaires.
- Mise en place de rapports d'inventaire persistants, paginés et protégés par des contrôles d'intégrité, avec publication uniquement après une collecte complète.
- Ajout d'un mode d'inventaire `observation_only`, permettant de produire des observations sans prétendre certifier l'exhaustivité du stockage.
- Ajout d'une commande Symfony `app:audio-inventory:run` permettant de lancer un inventaire depuis un profil explicitement configuré.
- Ajout d'un service de découverte des rapports d'inventaire publiés, avec limitation des ressources et signalement des résultats partiels ou corrompus.
- Ajout d'une interface d'administration pour consulter les inventaires MP3, leurs statistiques, diagnostics, restrictions et résultats paginés.
- Ajout du lien « Inventaire MP3 » dans le menu déroulant « Administration », exclusivement visible pour les super-administrateurs.
- Protection des routes de consultation des inventaires par `ROLE_SUPER_ADMIN`, avec contrôle d'accès avant lecture et réponses HTTP privées.
- Ajout de tests unitaires, de sécurité et d'intégration couvrant les composants de l'inventaire, les rapports et leur consultation.
- Ajout d'un test de bout en bout sous Docker, PHP 8.3 et MySQL 8, validant le parcours complet depuis les fichiers et références SQL synthétiques jusqu'à l'affichage dans l'administration.
- Ajout de documentation technique sur la commande d'inventaire et la découverte des rapports.
### Corrections
- Correction de l'affichage prématuré des rediffusions en attente après suppression et replacement d'une diffusion.
- Prise en compte des dates des diffusions programmées, même lorsque la semaine radiophonique n'est pas encore validée.
- Distinction entre historique incomplet (`complete`) et dates actives inconnues (`datesComplete`) pour fiabiliser le calcul de visibilité.
- Les diffusions historiques dépubliées et orphelines ne perturbent plus la visibilité des Pending lorsque les dates actives sont connues.
- Conservation du fonctionnement existant pour les émissions régulières et de la limite de trois diffusions.
- Normalisation des URL audio vides en `NULL` dans l'entité `Emission`.
- Mise en place d'une contrainte d'unicité sur `emission.url`, insensible à la casse et sensible aux accents, tout en autorisant plusieurs valeurs `NULL`.
- Ajout de la migration MySQL associée et de tests de régression pour sécuriser l'unicité des URL audio.
- Correction du conflit entre l'option globale Symfony `--profile` et la commande d'inventaire, remplacée par `--inventory-profile`.
### Sécurité et fiabilité
- Aucun traitement destructif des fichiers MP3 pendant l'inventaire.
- Les fichiers détectés sans association sont considérés comme des orphelins potentiels et non comme des fichiers automatiquement supprimables.
- Les références dont la présence physique ne peut être établie restent indéterminées.
- Les rapports ne certifient ni l'exhaustivité du stockage ni l'absence définitive de fichiers.
- Les profils d'inventaire restent désactivés par défaut tant que leurs chemins et paramètres ne sont pas explicitement configurés.
- Les rapports et fichiers temporaires sont conservés dans des espaces privés, hors accès public.
- Les tests d'intégration utilisent des fichiers synthétiques et des données SQL temporaires, sans modification des données métier existantes.


## [1.0.133] - 2026-11-12
### Ajouts
- Renforcement de la fiabilité des tests PHPUnit et de la gestion des ressources utilisées par les fixtures.
- Ajout d'une contrainte d'unicité en base de données sur les URL audio des émissions, y compris celles supprimées logiquement.
- Mise en place d'une comparaison insensible à la casse pour l'unicité des URL audio, avec conservation des URL d'origine.
- Ajout d'une migration Doctrine pour appliquer cette contrainte d'unicité.
- Ajout d'un helper de test partagé `CapturesMp3FallbackLog` permettant de capturer et de vérifier les diagnostics produits lorsque le logger principal est indisponible.
- Renforcement des assertions relatives aux incidents MP3 : identifiant d'incident, émission concernée, opération, étape et exceptions rencontrées.
### Corrections
- Correction des rétentions mémoire dans les classes de support et les tests fonctionnels PHPUnit.
- Amélioration du nettoyage des références aux EntityManager, contrôleurs, services, mocks et entités après les tests.
- Sécurisation des méthodes `tearDown()` avec des blocs `finally` pour garantir la libération des ressources, y compris en cas d'exception.
- Correction du nettoyage des ressources temporaires dans les tests TinyMCE.
- Régénération du conteneur Symfony de test non-debug afin de résoudre les erreurs d'injection de dépendances dans `GridDraftController::delete()`.
- Correction des collisions d'URL audio dans les fixtures d'`EmissionControllerTest` grâce à la génération d'URL uniques.
- Correction des fixtures partagées de `FunctionalTestCase` et `PendingRebroadcastServiceIntegrationTest` afin de respecter la nouvelle contrainte d'unicité des URL audio.
- Adaptation de la création des émissions de test pour générer des URL uniques à partir de leurs identifiants, lorsque nécessaire.
- Normalisation des URL audio vides ou composées uniquement d'espaces vers `NULL`, sans modification des autres valeurs.
- Préservation des règles métier d'unicité des URL audio et des comportements de suppression, republication et restauration des rediffusions.
- Résolution des 16 échecs PHPUnit précédemment identifiés.
- Résolution des 123 erreurs PHPUnit supplémentaires provoquées par les collisions d'URL dans les fixtures historiques.
- Correction de la capture des diagnostics de secours MP3 pour éviter leur affichage dans la sortie PHPUnit lorsque les scénarios de panne du logger réussissent.
- Garantie de restauration de la configuration PHP `error_log` et du nettoyage des fichiers temporaires après les tests concernés.
- Suppression des affichages systématiques `CONCURRENCY` dans les tests fonctionnels de concurrence, tout en conservant les diagnostics en cas d'échec.
- Conservation des assertions, des mécanismes de verrouillage, des transactions et du comportement des workers de concurrence.
- Correction du double chargement de Xdebug dans l'environnement Docker de développement.
- Résolution de l'épuisement mémoire lors de l'exécution complète de PHPUnit avec une limite de 2 Go.
### Tests et validation
- Validation précédente des suites PHP et JavaScript : 2 241 tests réussis (2 048 PHPUnit et 193 Vitest).
- Validation des tests fonctionnels concernés par les collisions d'URL : 146 tests et 2 193 assertions réussis.
- Validation des tests d'intégration `PendingRebroadcastServiceIntegrationTest` : 4 tests et 21 assertions réussis.
- Validation des tests ciblés de gestion des incidents MP3 et des tests de concurrence après correction.
- **Validation finale de la suite PHPUnit complète : 2 063 tests et 15 301 assertions réussis, sans erreur ni échec.**
- Durée de la dernière exécution complète : 19 min 04,925 s.
- Mémoire rapportée lors de cette exécution : 915 Mo.


## [1.0.132] - 2026-11-09
### Corrections
- Correction du merge précédent qui a échoué.


## [1.0.131] - 2026-11-09
### Ajout
- Ajout de la visibilité différée des PendingRebroadcast pour les émissions non régulières dans le parc « Émissions à diffuser ».
- Ajout du service `NonRegularPendingVisibility` pour calculer la semaine d'apparition des propositions.
- Ajout du service `NonRegularScheduledOccurrences` pour compter les occurrences programmées par émission et groupe d'affectation.
- Ajout du service `NonRegularGroupMutation` pour synchroniser les opérations concurrentes de placement et de retrait.
- Ajout de tests fonctionnels couvrant le cycle des Pending, leur visibilité et les changements d'état des grilles.
- Ajout de tests de concurrence réels avec processus PHP indépendants, transactions MySQL et synchronisation IPC.
### Corrections
- Modification du jour de départ des playlists sur la grille imprimée (dimanche au lieu de mardi).
- Création d'un nouveau Pending après consommation d'une rediffusion lorsque le groupe compte moins de trois occurrences programmées.
- Prise en compte des Drafts actifs et des Diffusions publiées dans l'objectif de trois diffusions par groupe.
- Conservation de la possibilité de programmer plus de trois diffusions.
- Suppression du double comptage des Drafts partageant une même Diffusion, y compris après dévalidation.
- Affichage des Pending à partir de la semaine radiophonique suivant la dernière occurrence programmée pertinente.
- Prise en compte de la semaine affichée, des déplacements, des publications et des dévalidations.
- Préservation des exclusions volontaires (`dismissed`) et de l'indépendance des groupes.
- Correction d'une anomalie concurrente pouvant laisser un groupe avec moins de trois occurrences et aucun Pending actif.
- Harmonisation du verrouillage transactionnel entre placement et retrait/restauration des rediffusions non régulières.
- Préservation du comportement des Pending réguliers et des nouvelles émissions non régulières jamais affectées.
### Tests et validation
- Validation du cycle non régulier et de la visibilité régulière : 66 tests, 1 019 assertions.
- Validation des services et contrôleurs concernés : 289 tests, 2 774 assertions.
- Validation de six scénarios de concurrence réels, exécutés deux fois : 329 assertions par passage.
- Vérification des états SQL après commit depuis des connexions indépendantes.
- Revue finale du correctif sans anomalie bloquante confirmée.
- Validation manuelle en préproduction restant à effectuer.


## [1.0.130] - 2026-11-04
### Ajout
- Ajout de tests fonctionnels pour vérifier l'affichage des erreurs globales des formulaires de programmation.
- Ajout de tests de non-régression pour la synchronisation des groupes historiques complets et incomplets, ainsi que des groupes futurs.
- Ajout du service `GridGroupConsultation` pour centraliser la consultation des diffusions liées à un même groupe d'affectation.
- Ajout de la route `/admin/diffusions/{diffusionId}/group` pour consulter les diffusions liées depuis une grille validée.
- Ajout de tests de non-régression PHPUnit et Vitest couvrant les différents états des grilles, les identifiants Draft/Diffusion et la suppression des doublons.
- Réintégration au suivi Git des tests PHPUnit précédemment ignorés, ainsi que de leurs fixtures.
- Ajout d'une règle `.gitattributes` pour normaliser les fins de ligne des fichiers PHP en LF.
- Ajout du service `RegularPendingVisibility` pour calculer dynamiquement la visibilité des rediffusions supplémentaires des émissions régulières.
- Ajout du service `RadioWeek` pour centraliser le calcul des semaines radiophoniques du mardi au lundi, avec prise en compte du fuseau `Europe/Paris`.
- Ajout de tests fonctionnels couvrant les calendriers de diffusion, les déplacements, les arbitrages, les annulations, les groupes historiques et les exclusions volontaires.
- Ajout de tests de validation du paramètre `weekStart` et de non-régression du chargement du parc.
### Corrections
- Correction d'une erreur HTTP 500 lors de la modification d'une règle de programmation contenant un groupe historique sans Draft de rang 1.
- Correction de `ProgrammationAssignmentSynchronizer` pour identifier les groupes historiques avant de vérifier la présence d'une première diffusion.
- Préservation des affectations des groupes historiques lors de la modification des règles de programmation.
- Maintien de la détection des groupes futurs incomplets et des contrôles de synchronisation.
- Correction de l'affichage des erreurs globales Symfony et CSRF dans les formulaires de règles et de créneaux.
- Amélioration de l'accessibilité des messages d'erreur avec `role="alert"`, sans duplication des erreurs de champs.
- Correction du chargement infini des diffusions liées dans la sidebar pour les émissions régulières et non régulières, sur les grilles validées et non validées.
- Distinction des identifiants `draftId` et `diffusionId` afin d'interroger la route adaptée à l'état de la grille.
- Consultation unifiée des occurrences appartenant au même `assignmentGroupKey`, quel que soit leur état de publication.
- Suppression des doublons entre `DiffusionDraft` et `Diffusion` lorsqu'ils représentent une même occurrence explicitement liée.
- Exclusion des Drafts supprimés logiquement, tout en conservant la visibilité de leurs Diffusions associées.
- Amélioration de la gestion des erreurs lors du chargement des diffusions liées.
- Correction du `.gitignore` afin que les nouveaux tests PHPUnit puissent être versionnés sans ajout d'exceptions individuelles.
- Normalisation des fins de ligne des nouveaux tests PHP et correction des espaces superflus détectés.
- Correction de l'affichage prématuré des `PendingRebroadcast` supplémentaires des émissions régulières dans le parc « Émissions à diffuser ».
- Affichage différé jusqu'à la semaine radiophonique suivant la dernière diffusion régulière effective du groupe d'affectation.
- Prise en compte de la semaine affichée dans la grille, indépendamment de la date courante, y compris lors de la navigation vers une semaine antérieure.
- Prise en compte des déplacements publiés et des arbitrages dans le calcul de la dernière occurrence régulière.
- Exclusion des occurrences annulées, des Drafts supprimés et des rediffusions supplémentaires manuelles du calcul d'éligibilité.
- Préservation de la visibilité existante pour les groupes historiques dont le calendrier ne peut pas être reconstitué de manière fiable.
- Conservation des exclusions volontaires (`dismissed`) sans recréation automatique des Pending concernés.
- Préservation du comportement existant des Pending non réguliers, des nouvelles émissions et des appels sans `weekStart`.
- Validation du paramètre `weekStart` avec réponse JSON HTTP 400 en cas de valeur invalide.
- Adaptation du cache frontend à la semaine affichée, avec rechargement lors des changements de semaine et protection contre les réponses asynchrones obsolètes.
- Optimisation de la récupération des occurrences régulières par des lectures groupées.
### Tests et validation
- Validation du correctif de synchronisation par 130 tests et 872 assertions, ainsi que par une vérification manuelle sur une copie locale de la préproduction.
- Validation du correctif de la sidebar par 187 tests Vitest et 389 tests PHPUnit (3 040 assertions).
- Compilation Webpack réussie.
- Vérification manuelle des quatre scénarios : émissions régulières et non régulières, grilles validées et non validées.
- Vérification de l'absence de doublons dans l'affichage des diffusions liées.
- Validation de la visibilité différée par 24 tests fonctionnels et 431 assertions.
- Validation des régressions PHPUnit ciblées : 252 tests et 1 564 assertions.
- Validation des tests Vitest ciblés : 34 tests réussis.
- Validation de la suite Vitest complète : 193 tests réussis.
- Compilation Webpack réussie.
- Audit du diff sans anomalie bloquante, majeure ou mineure démontrée.
- Première vérification manuelle en développement conforme au comportement attendu.
- Validation complète sur les données de préproduction restant à effectuer.


## [1.0.129] - 2026-10-29
### Correctionss
- Correction de l'annulation d'un créneau contenant une émission affectée : retrait automatique de l'affectation et mise à jour du parc « Émissions à diffuser ».
- Suppression des `PendingRebroadcast` actifs devenus inéligibles lors de l'annulation d'un créneau.
- Correction de l'annulation de la première diffusion (R1) avec prise en compte des stratégies `keep` et `cancel`.
- Conservation des rediffusions restantes avec renumérotation chronologique (R2 → R1, R3 → R2), sans modification de leurs horaires.
- Correction de l'annulation isolée d'une rediffusion, sans suppression des autres passages du groupe.
- Prise en charge des annulations sur les grilles passées et déjà publiées.
- Passage des diffusions annulées au statut `unpublished`, tout en préservant leurs identifiants et leur historique.
- Correction de la restauration des créneaux annulés afin d'éviter la réapparition automatique des émissions précédemment retirées.
- Sécurisation des opérations d'annulation dans une transaction Doctrine avec rollback en cas d'échec.
- Préservation des rangs structurels des `ProgrammationRuleSlot` et des cycles de publication/dévalidation.
### Tests
- Ajout de 16 tests fonctionnels couvrant l'annulation des créneaux affectés, la renumérotation, les diffusions publiées, les annulations historiques et l'atomicité.
- Adaptation des tests du contrôleur aux nouvelles dépendances et au traitement transactionnel.
- Validation PHPUnit : 1 846 tests, 11 685 assertions, aucun échec.


## [1.0.128] - 2026-10-28
### Correctionss
- Correction de la création de rediffusions supplémentaires non autorisées pour les émissions régulières.
- Respect strict de l'option `ProgrammationRule::hasAdditionalRebroadcast` pour l'alimentation du parc « Émissions à diffuser ».
- Suppression des retours automatiques au parc lors du retrait ou du déplacement d'une diffusion régulière.
- Correction de la restauration des rediffusions supplémentaires : vérification de l'autorisation et de l'absence d'une autre supplémentaire déjà placée.
- Correction des réaffectations exceptionnelles et des transferts de pending entre émissions.
- Empêchement de la duplication des pending réguliers.
- Prise en compte de la désactivation de l'option sans suppression des diffusions déjà placées.
- Préservation des groupes manuels, des pending `dismissed` et des cycles de publication/dévalidation.
### Tests
- Ajout et adaptation de tests de non-régression couvrant les différents chemins de création, restauration, suppression et réaffectation des pending réguliers.
- Validation PHPUnit : 1 830 tests, 11 314 assertions.
- Validation Vitest : 172 tests réussis.
- Total : 2 002 tests réussis.
### Maintenance
- Centralisation des contrôles d'éligibilité des pending réguliers dans `PendingRebroadcastService`.


## [1.0.127] - 2026-10-28
### Ajouts
- Ajout de tests fonctionnels couvrant l'affichage des rediffusions supplémentaires des émissions régulières dans le parc « Émissions à diffuser ».
- Ajout de tests de non-régression sur les réaffectations entre émissions partageant un même groupe de programmation.
### Correctionss
- Correction de l'absence des rediffusions supplémentaires issues des règles de programmation régulières dans le parc « Émissions à diffuser ».
- Suppression du filtre excluant les `PendingRebroadcast` associés aux groupes réguliers (`rule_*`).
- Affichage de tous les pending actifs, réguliers ou ponctuels, tout en conservant l'exclusion des pending au statut `dismissed`.
- Correction des doublons dans le tooltip « Diffusions du groupe » lors de la réaffectation d'une émission.
- Filtrage des `Diffusion` et `DiffusionDraft` par émission et par `assignmentGroupKey` pour éviter le mélange des passages de différentes émissions.
- Correction de l'affichage des drafts liés à une ancienne diffusion dévalidée d'une autre émission.
- Préservation des diffusions historiques et de la priorité des horaires publiés, sans modification du cycle de publication et de dévalidation.


## [1.0.126] - 2026-10-27
### Ajouts
- Infobulles affichant les 6 dernières diffusions publiées sur les émissions régulières et ponctuelles.
- Affichage des dates, numéros de diffusion et du nombre total de diffusions publiées.
- Pastilles colorées pour identifier les groupes de programmation.
- Pastille grise pointillée pour les diffusions historiques sans groupe.
## Corrections
- Correction des doublons et incohérences de nombreDiffusion lors des déplacements, suppressions et modifications des règles de programmation.
- Synchronisation des rangs entre DiffusionDraft et Diffusion publiées.
- Conservation des rangs structurels des diffusions régulières.
- Correction des horaires affichés dans les tooltips du parc « Émissions à diffuser » après dévalidation et déplacement d'une diffusion.
- Conservation de la priorité des horaires publiés et suppression des doublons entre Diffusion et DiffusionDraft.
- Correction du blocage de la sidebar des émissions non régulières après drag & drop.
- Conservation et restauration automatique de la catégorie sélectionnée après rechargement.
- Rechargement des émissions et réinitialisation du drag & drop.
- Création automatique d'un PendingRebroadcast lors de chaque affectation ponctuelle d'une émission non régulière.
- Prise en charge des émissions anciennes, sans restriction liée à leur date de publication.
- Gestion indépendante des rediffusions en attente pour chaque nouveau groupe d'affectation.
- Compteurs limités aux diffusions publiées.
- Affichage flottant des infobulles sans décalage des cartes.
- Masquage des identifiants techniques `assignmentGroupKey`.
## Amélioré
- Ajout d'un fond gris clair à tous les créneaux Radio Zinzine, occupés ou vides.
- Application d'un gris plus foncé aux créneaux Radio Aix, occupés ou vides.
- Conservation des bordures pointillées pour les créneaux non affectés.
- Fond de la grille maintenu en blanc pour mieux distinguer les tranches horaires.
- Amélioration de la lisibilité à l'impression en noir et blanc.


## [1.0.125] - 2026-10-25
### Correctionss
- fix: mise à jour de Node.js 18 vers 24 pour le build Docker


## [1.0.124] - 2026-10-25
### Ajouts
- Ajout de tests php.
- Ajout des tests JS (vitest@2.1.9 jsdom@24.1.3).
### Correctionss
- Correction de l'hydratation des diffusions déplacées après arbitrage.
- Correction des conflits de validation de grille : résolution des faux conflits lorsqu'une diffusion existante est déplacée après dévalidation, permettant de réutiliser son ancien créneau sans perdre les liens historiques. Ajout de tests unitaires et d'intégration pour prévenir les régressions.


## [1.0.123] - 2026-10-06
### Ajouts
- Conservation des informations d'une occurrence déplacée lorsqu'une autre émission occupe son ancien créneau.
- Affichage de la destination d'une occurrence déplacée dans la sidebar.
- Tests de régression sur les déplacements, la publication et l'impression de la grille.
### Correctionss
- Correction des faux conflits empêchant la validation des semaines contenant des occurrences déplacées.
- Correction de la publication des occurrences déplacées afin d'utiliser leur horaire effectif.
- Correction de la superposition entre un ancien emplacement déplacé et l'émission réellement programmée.
- Les occurrences déplacées ou annulées ne sont plus affichées sur la grille imprimable.


## [1.0.122] - 2026-10-06
### Corrections
- Correction de la publication des créneaux déplacés/annulés : les arbitrages sont désormais respectés lors de la validation de grille.
- Correction de l’horaire réellement enregistré pour les créneaux replanifiés.
- Amélioration du parc de rediffusions : affichage de toutes les diffusions du groupe, y compris les occurrences futures planifiées.
- Suppression des doublons entre Diffusion et DiffusionDraft dans l’historique des rediffusions.
- Ajout et mise à jour des tests de régression associés.


## [1.0.121] - 2026-10-01
OK (1660 tests, 9264 assertions)
### Ajout
- Tooltip sur les pendings pour afficher les diffusions.
### Corrections
- Correction du parc à rediff, numérotation des rangs et suppression des non régulières.
- Correction de l'affichage des diffusions sur la fiche émission.


## [1.0.120] - 2026-10-01
### Corrections
- Correction de l'affichage des rangs pour les non régulières quand la grille est validée.
- Récupération des émissions oubliées lors d'un transfert de data de l'ancienne à la nouvelle BDD.
- Correction métier du parc à rediff.


## [1.0.119] - 2026-09-27
OK (1621 tests, 8821 assertions)
### Ajout
- Parc à rediff — Frontend : ajout de l’affichage/recherche et du compteur du parc dans la sidebar « Non régulières », envoi d’une première diffusion régulière vers le parc, drag & drop des Pending vers la grille, duplication et suppression, synchronisation des états/compteurs et désactivation du drag des créneaux réguliers.
### Corrections
- Correction des faux positifs des règles de programmation. (semaines paires et impaires)


## [1.0.118] - 2026-09-26
### Ajout
- Ajout des SiteImage pour gérer les images du site (playlist du carrousel, loupe de recherche ?).
### Corrections
- Correction de l'affichage du bandeau catégorie sur les cartes du carrousel.


## [1.0.117] - 2026-09-26
### Ajout
- Sur les grilles imprimées, les émissions dont l'éditeur est AIX auront un fond grisés.
- Ajout des playlists sur les têtes de colonnes des grilles imprimées.
- Ajout des playlists dans le carrousel.
- Ajout sur les cartes et sur les fiches émissions, publiques et admin, des ancien·nes animateur·ices et des invité·es.
### Corrections
- Correction/mise à jour des vulnerabilités connue de node.js et de ses dépendances.
- Correction de la logique des conflits pour les règles de programmation qui faisaient remonter des faux positifs.
- Correction de show catégories. La requête garantit maintenant que seules les émissions de la bonne catégorie avec une url réellement renseignée sont récupérées, avant la pagination.
- Correction de la page programme, maintenant les créneaux sans émissions apparaissent avec les infos de la catégorie concernée.
- Correction du carrousel, maintenant les créneaux sans émissions apparaissent avec les infos de la catégorie concernée.
- Correction du responsive du carrousel.
- Correction de la listes des catégories du formulaire de recherche qui n'affiche plus que celles qui possèdes des émissions avec un fichier mp3.
- Nettoyage de code mort.


## [1.0.116] - 2026-09-25
### Ajout
- Feature qui permet de rajouter une diffusion ponctuelle à un créneau régulier (2e redif). Ajout depuis la 1re diffusion régulière → duplication → suppression individuelle. Parc → placement sur la grille → suppression de la rediff placée → retour au Parc, avec renumérotation correcte. (Attention partie front pas encore faite, feature incomplète).
- Ajout de la procédure de création d'une compte : créer son compte, envois d'un mail de validation, valider son mail, demande de validation d'un admin, authorisation d'un admin, compte validé, la personne peut se connecter.
    À ce stade, pour les comptes, on a donc validé : inscription → confirmation e-mail → attente d'approbation → validation admin → connexion autorisée, renvoi de l'e-mail de vérification, gestion sécurisée des rôles, désactivation par soft delete, profil avec pseudo/changement d'e-mail, changement de mot de passe, et les fronts correspondants. Le cas « refus » reste lui aussi hors périmètre tant qu'on n'a pas défini son comportement.
- Ajout de la logique d'atribution des rôles: on ne peut pas promouvoir quelqu'un à un rang supérieur au sien propre. Seul un super_admin peut dégrader un super admin. Les admin peuvent changer les rôles des users et editeurs.
- Ajout d'une sécurité lors de la création de règles de programmation pour empêcher les conflits de créneaux.
- Ajout d'une purge des créneaux orphelins lorsque l'ont modifie les règles sans avoir nettoyé la grille avant.
- Ajout de rate-limiter pour éviter le spam d'email de vérification de compte.
### Corrections
- Retrait des boutons partager facebook et bluesky.
- Modification des pages règles de programmation et créneaux de programmation.
- Correction du nom des grilles à imprimer qui ne contenaient pas le format papier.



## [1.0.115] - 2026-09-14
Montée vers symfony 7.4
### Ajout
- Début des tests fonctionnels.
- Changement du fonctionnement des forumlaires d'émissions (création et édition). À présent, seul les admin et super admin voient la totalités des animateurices, les autres rôles ne voient que les utilisateurices reliées à la catégorie choisie.
- Ajout des pages d'erreurs personnalisées (403, 404, 500).
### Corrections
- Correction des alertes alertes sécurités et dépréciations du code.
- Correction du code afin de permettre la montée en symfony 7.4.
- Correction d'emissionRepository pour que la liste d'émissions régulières et non régulières soient identiques.
- Correction de la checkbox du formulaire catégorie dont le label n'apparaissait plus.
- Modification de logique sur le formulaire émission : en création et en édition, les users ne peuvent choisir que parmi les catégories auxquelles ils sont associés ;


## [1.0.114] - 2026-09-12
### Ajout
- Ajout de l'extension Codex (oui je suis faible...mais les tests c'est long -_- ).
- Ajout des tests unitaires et début de tests fonctionnel.
- Début de la doc technique.


## [1.0.113] - 2026-09-09
### Corrections
- Correction de l'entity emission qui n'autoriseait pas la ref nullable alors que le form le rend ainsi.


## [1.0.112] - 2026-09-09
### Ajout
- Ajout du contenu de la page infos du soir côté public en lien avec le flux rss.
- Début des tests d'intégration.
### Corrections
- Correction et mise à jour des tests existants (voir Docs/TEST.md).
- Correction de la regex de recherche de la grille.
- Correction d'un certain nombre de bugs remontés par les tests.
- Correction du bug sur la page Mes émissions qui empêchait de filtrer par catégorie ou par thème.


## [1.0.111] - 2026-09-05
### Corrections
- Correction du responsive du tableau de bord.
- Correction de la liste à scroller des émissions à finaliser.
- Correction du style et de la forme de la page invité·es, ancien·nes animateur·ices, create, edit et show.
- Correction du responsive de la page catégories.
- Correction du style et du responsive des pages thème, create, édit et show.
- Correction du style et du responsive editeurs, create, edit et show.
- Correction du style et de responsible des pages éditables, edit.
- Correction du responsive de la page recherche admin.
- Correction du responsive de la page users + tri par colonne.
- Correction de la validation des drafts en cas de manipulation manuelle de la bdd.


## [1.0.110] - 2026-09-03
### Ajout
- Ajout du numéro d'annonce sur les fiches côté public.
- Ajout sur la fiche émission (création et édition) de la coche "émission en direct".
### Corrections
- Modification des tag annonce (à valider, validée, terminée) et des codes couleurs associés.
- Quand on choisit "Autre" comme type d'annonce que ce soit à la création ou à l'édition, c'est ce qui sera indiqué dans le champ à remplir qui s'affichera, si rien, alors "Autre" s'affichera.
- Les 3 évènements les plus récents s'affichent (futurs ou passés).
- Refonte du style des pages create et edit evenement pour correspondre au style global du site.
- Refonte totalement de la page admin/emission qui ne montre à présent que les émissions du user connecté avec une recherche.


## [1.0.109] - 2026-09-03
### Ajout
- Soft Delete des émissions, une émission supprimée reste dans la bdd (elle peut avoir eut des diffusions).
- Affichage du titre de l'émission sur les petits créneaux (comme sur la grille imprimée).
- Ajout du format d'impression dans le nom du fichier à imprimer.
- Ajout de la section remarque sur la grille A3 qui permet la personnalisation du message lors de l'impression.
### Corrections
- Style page annonces public et admin revu et corrigé suite à l'import des annonces de l'ancien site.
- Correction du double affichage créneau annulé/nouvelle émission posée sur la grille.
- Correction des rangs de diffusion lorsque la grille est validée.
- Même si une semaine est dévalidée sur la grille, le programme public s'affiche.
- Refonte de la page admin évènements, correction du responsive.


## [1.0.108] - 2026-09-01
### Ajout
- Ajout des liens de partage sur les réseaux sociaux sur les fiches émissions.
### Corrections
- Correction du bug qui empêchait le drop d'émissions non régulières sur la grille.
- Correction d'affichage des rang de diffusion pour les très petits créneaux.


## [1.0.107] - 2026-08-31
### Ajout
- Ajout de l'heure de fin d'émission sur les cartes du carrousel.
### Corrections
- refonte du lecteur radio en direct.
- refonte de la navbar et de son responsive.
- refonte de la page annonces et son responsive.


## [1.0.106] - 2026-08-30
### Ajout
- Impression du document Émissions à annoncer.
- Ajout d'une ancre sur les résultats de recherche côté public et admin.
- Ajout d'un filtre alpha-numérique sur la recherche publique et admin.
### Corrections
- Dispatch des "Un livre, un jour" dans leurs catégories dédiées(samedi, dimanche, lundi).
- Correction du bouton réinitialiser du formulaire recherche côté public et admin.
- Refonte du style de la page admin catégories + pagination alpha-numérique.


## [1.0.105] - 2026-08-28
### Corrections
- Retrait du dump qui fout le bordel.


## [1.0.104] - 2026-08-28
### Ajout
- Ajout du bouton d'impression de la grille.
- Ajout de la grille de la semaine (page programme) côté public.
### Corrections
- Modification de la hauteur de la grille en a3 afin d'optimiser la place sur la feuille.
- Affichage des 6 dernières diffusions de l'émission sur la fiche émission côté public.
- Affichage de toutes les diffusions de l'émission sur la fiche de l'émission côté admin.
- Correction du tag en direct du carrousel qui n'indiquait pas les bons horaires.


## [1.0.103] - 2026-08-28
### Ajout
- Impression de la grille en A4 et A3.


## [1.0.102] - 2026-08-24
### Ajout
- Gestion des diffusions historiques (ancienne table grille), afin qu'elle correspondent au nouveau système de groupement de programmation.
- Système de validation et dévalidation de la grille de programmation. ( *\o/* <= Joëlle en Pom-pom girl )
### Corrections
- Correction de l'adresse no-reply de zinzine pour les courrier du site (reset password).


## [1.0.101] - 2026-06-14
### Corrections
- Correction du bug ne permettant pas de mettre une émission sur un créneau annulé ou déplacé. (méthode plus robuste).
- Correction de la numérotation des diffusions en cas de changement sur la grille. (méthode plus robuste).


## [1.0.100] - 2026-06-13
### Ajout
- Ajout d'une ancre permettant de se retrouvé au même endroit de la grille une fois celle ci rechargée.
### Corrections
- Correction du bug ne permettant pas de mettre une émission sur un créneau annulé ou déplacé.
- Correction de la numérotation des diffusions en cas de changement sur la grille.
- Correction UX : Quand on change de contexte, on vide la recherche.
- Correction : quand on change la catégorie d'un créneau régulier, le nom de la nouvelle catégorie s'affiche.


## [1.0.99] - 2026-06-03
### Corrections
- Reset des migrations doctrine avec une base propre pour la prod.


## [1.0.98] - 2026-06-02
### Corrections
- Correction du carrousel qui faisait n'importe quoi à cause de ces ù&!$ de fuseaux horaires de $ù!&^... les dates et heures c'est une plaie à coder quelque soit le language. De toute façon je sais que personne lit mon change log alors je râle si je veux !.
- Correction de la table de migration afin de pouvoir créer le site sur le nouveau serveur.


## [1.0.97] - 2026-05-31
### Ajout
- Gestion des créneaux annulés, affichage et restauration des différentes diffusions.
- Quand on déplace un créneau, on peut aussi gérer les rediffs associées.
- Ajout gestion restauration liée des rediffusions et arbitrage complet.
- Contrôle des conflits entre créneaux réguliers et non réguliers.
- Quand on modifie la catégorie d'un créneau, c'est la nouvelle catégorie qui s'affiche, pas l'ancienne.
- Ajout du champ de recherche dans la liste des émissions non régulières.
- Possibilité de rajouter des rediffs aux émissions non régulières (gestion aussi des suppressions).
- Ajout du scroll de la sidebar pour facilité le remplissage de la grille.
### Corrections
- Correction du partial ondes, cartes carousel en double, sécurité si rien dans diffusion, js qui met en actif le programme qui passe à ce moment à la radio.
- Amélioration graphique du carousel.
- Correction du bug de token CSRF à la connection.
- Quand on a déplacé une première diffusion, maintenant l'émission associée s'affiche correctement.
- Audit et refactor complet de l'architecture gridController.js devenu trop lourd.
- Modification du fonctionnement de l'affichage, si le créneau est vide, nom catégorie complet, si créneau rempli, slug catégorie + titre émission.
- Amélioration de l'affichage des infos de l'émission selectionnée (régulière ou non) dans la side bar.
- Possibilité de drag and drop les non régulières en mettant à jour le numéro de rediff.


## [1.0.96] - 2026-05-17
### Ajout
- Ajout du tag rediff (1, 2 ou 3) sur la grille.
- Ajout sur la grille, émissions régulières, du champs de recherche dans titre.
- Ajout du changement de catégorie sur un créneau.
- Ajout de "plus d'émissions" si besoin.
### Corrections
- Correction du manque de fiabilité de la propagation et de la suppression des redifs d'émission quand elles sont attribuées à un créneau.
- Correction du placement multiple des émissions non régulière qui ne mettait pas à jour la date et l'heure.
- Correction du système de règle, maintenant les rediff sont calculées à partir de la première diffusion.
- Suppression du tag ponctuelle.
- Séparation du twig grille en deux pages car trop lourd pour une seule.


## [1.0.95] - 2026-05-01
### Ajout
- Ajout du n° de la semaine sur la grille.
### Corrections
- Correction du calcul des semaines paires ou impaire en tenant compte de la semaine radio (du mardi au lundi).


## [1.0.94] - 2026-04-28
### Corrections
- Correction du formulaire edit emission qui ne se validait plus à cause d'un bug de token csrf.


## [1.0.93] - 2026-04-23 bis
### Ajout
- Suppression dans la grille des émissions non régulière.


## [1.0.92] - 2026-04-23
### Ajout
- Ajout de la gestion des émissions non régulières.
### Corrections
- Correction de la requête lastemission qui faisait planter la page d'accueil public.


## [1.0.91] - 2026-04-22
### Ajout
- Ajout de l'ajustement de la programmation en cas de créneau bancal à cause des mois coupés.
### Corrections
- Changement de type pour editeur de int à entity et modif du code des pages associées.
- Modification du style de la page index émission pour uniformiser le visuel du site.


## [1.0.90] - 2026-04-21
### Ajout
- Gestion des conflits de créneaux dans la grille et leurs visualisation.
### Corrections
- Correction de l'affichage de texte des créneaux et du tooltip associé pour une meilleure lisibilité sur les créneau d'un quart d'heure.


## [1.0.89] - 2026-04-20
### Ajout
- Ajout des jours de la semaine sur les colonnes de la grille.
### Corrections
- Agrandissement de la grille pour une meilleure visibilité.
- Modification de la navigation des semaines de la grille.
- Modification des boutons régulière/non régulière pour une meilleure experience ux.
- Correction de la hauteur des créneaux qui dépassaient de leur taille prévue.
- Centrage vertical des heures à gauche de la grille.


## [1.0.88] - 2026-04-19 bis
### Corrections
- Changement pour le mail, passage de smtp à api de mailjet.

## [1.0.87] - 2026-04-19
### Corrections
- Correction de l'affichage du nombre de créneaux existant pour une règle.
- Correction du DSN mailjet afin que les mail systèmes du site fonctionnent (changement de mot de passe).


## [1.0.86] - 2026-04-18
### Ajout
- Ajout de la gestion des émissions auto-générées direct sur la grille.
- Ajout de l'affichage des émissions auto-générées direct sur le tableau de bord du users et des super-admin.


## [1.0.85] - 2026-04-17
### Ajout
- Automatisation de l'affichage de l'éditeur et de la durée lors du choix de la catégorie sur le form de creation d'émission.
- Ajout de la différenciation des règles de programmations.
- Ajout de la création d'une fiche émission autogénérée pour le direct, sa propagation et sa suppression.


## [1.0.84] - 2026-04-12
### Ajout
- Ajout de la propagation des émissions programmées (choisir une émission en première diffusion la place automatiquement sur les créneaux de rediffusions prévues par les règles).
- Ajout de la programmation par semaine paire ou impaire.
### Corrections
- Tri des ancien·nes animateur·ices par ordre alphabétique sur le formulaire émission.


## [1.0.83] - 2026-04-10
### Ajout
- Ajout du thème éducation dans un groupe de thème.
### Corrections
- Correction du form emission qui supprimait la catégorie si elle était inactive.
- Correction des pages recherche qui sortaient plus de page que de résultats.
- Correction de la duplication des champs date en cas de retour arrière sur le form recherche.
- Correction du reset du form recherche (encore imparfait).


## [1.0.82] - 2026-04-09
### Ajout
- Ajout du générateur de programmation.
- Ajout de la liste des émissions possible quand on clic sur un créneau.
- Ajout de la grille temporaire diffusionDraft.
- Ajout de la suppression d'une émission sur un créneau.
### Corrections
- Mise à jour de la base de données le 7 avril 2026.


## [1.0.81] - 2026-04-06
### Ajout
- Ajout récurrence bimestrielle et bimensuelle pour la programmation prévisionnelle.


## [1.0.80] - 2026-04-05 quar
### Ajout
- Ajout de la récurrence mensuelle pour la programmation prévisionnelle + controller.js correspondant.


## [1.0.79] - 2026-04-05 ter
### Ajout
- Ajout de la programmation récurante prévisionnelle (entity, repository, controller et twig).


## [1.0.78] - 2026-04-05 bis
### Corrections
- Ajustement du css des cartes émission de lastEmission.


## [1.0.77] - 2026-04-05
### Corrections
- Correction du css des cartes émission de lastEmission.


## [1.0.76] - 2026-04-01
### Corrections
- Correction des liens titre des émission sur la page de recherche admin.
- Correction du CSS des listes d'émissions côté admin et ajout des bouton modifier en supprimer.


## [1.0.75] - 2026-03-31
### Ajout
- Ajout de la fonction regexpFunction.php pour la gestion des regex sur la recherche d'émission.
### Corrections
- Correction de la recherche sur le champs ref.

## [1.0.74] - 2026-03-30
### Ajout
- Ajout de la possibilité de recherche sur un user ou ancien animateurice (public et admin).
### Corrections
- Correction du css de la pagination admin.
- Correction de la recherche de mot court.
- Optimisation de la recherche lors de plusieurs mots.


## [1.0.73] - 2026-03-26
### Ajout
- Rajout des imagesTags (entity, form, controller, repository, twig index/create/edit/form responsive).
- Ajout de la suppression du fichier mp3 de la fiche émission.
### Corrections
- Modification de la navbar admin pour intégrer les imagesTags.
- Modification de la structure du tag titre pour correspondre à la charte RZ.
- Modification de la structure de l'url pour correspondre à la charte RZ.


## [1.0.72] - 2026-03-25
### Ajout
- Prise en charge de l'écriture des tags sur les fichiers Mp3 uploadés (sauf imageTags).


## [1.0.71] - 2026-01-24
### Corrections
- Réparation du formulaire de création des émissions.


## [1.0.70] - 2026-01-19
### Ajout
- Ajout de la visibilité des mots de passes sur les formulaire de création de compte et de reset de mot de passe.
- Ajout de la page profil qui permet aux utilisateurs d'utiliser un nom au lieu de son identifiant de compte et de changer son email si besoin.
### Corrections
- Correction des flèches du carrousel qui avaient disparues en mode desktop.
- Modification du mailer_DNS avec mailjet (vrai envoi de mail) mais ça ne fonctionne pas en local, à voir en prod ce que ça donne puisqu'il y a un rebuild du container.


## [1.0.69] - 2026-01-04
### Corrections
- Correction de la gestion des erreurs de formulaire pour catégorie


## [1.0.68] - 2026-01-04
### Ajout
- Gestion de multiple propriétaires des émissions.
- Gestion des erreurs de formulaire pour catégorie et émission.
- Ajout d'une ancre pour la recherche côté public (échec, mais renfort du formulaire car les contraintes de catégorie s'appliquaient sur la recherche par erreur).
### Corrections
- Modification de admin/categorie/show sur le modèle du public.
- Modification de admin/emission/show sur le modèle du public.
- Modification des formulaires edit et create des émissions et ajout du responsive.
- Modification de la navbar admin pour intégrer le responsive.


## [1.0.67] - 2026-01-02
### Ajout
- Gestion de multiple propriétaires des catégories.
### Corrections
- Modification des formulaires edit et create des catégories et ajout du responsive.
- Modification des formulaires edit et create des invités et ancien·nes animateurices et ajout du responsive.
- Seul le prénom est obligatoire pour les invités et ancien·nes animateurices dans les formulaires.


## [1.0.66] - 2025-12-30
### Ajout
- Gestion des mots de passe oubliés.
- Possibilité d'afficher son mot de passe quand on le tape.
- responsive sur ces pages.


## [1.0.65] - 2025-12-30
### Corrections
- Correction responsive et uniformisation des listes côté public, correction responsive d'évènements et du lecteur.


## [1.0.64] - 2025-12-27
### Corrections
- Correction du CSS coté public (tout les partials, les éditables, navbar, annonces, emissions recherche, login, register), restructuration de l'architecture du CSS (factorisation dans base + editable.css, personnalisation possible sur les pages elles même).


## [1.0.63] - 2025-12-18
### Corrections
- correction du yml vitch pour suppression correcte des fichiers entêtes des pages éditables.(ter)


## [1.0.62] - 2025-12-18
### Corrections
- correction du yml vitch pour suppression correcte des fichiers entêtes des pages éditables.(bis)


## [1.0.61] - 2025-12-18
### Corrections
- correction du yml vitch pour suppression correcte des fichiers entêtes des pages éditables.


## [1.0.60] - 2025-12-18
### Ajout
- Ajout du responsive pour le menu, ondes, vagues, footer, lecteur et lastemission côté public.
- Ajout de la partie grille côté public (en cours).
### Corrections
- correction des formulaires d'édition des pages pour réparer la suppression de l'image de tête.


## [1.0.59] - 2025-12-15
### Corrections
- Correction de la page edit qui empêchait la validation de la page.


## [1.0.58] - 2025-12-15
### Ajout
- Ajout du css de la page d'index d'admin.
- Ajour de la barre de menu dans l'éditeur tinymce pour l'édition des pages.
- Ajout de la mise en page de la page index côté admin (page d'acceuil).
### Corrections
- Correction de la page zone d'écoute qui ne prenait pas en compte les valeurs du formulaire d'édition.


## [1.0.57] - 2025-12-14
### Corrections
- Correction du bug qui empêchait la validation des formulaires d'édition de pages.
- Correction de l'affichage du bouton supprimer l'image sur le formulaire d'édition qui apparaissait même s'il n'y avait pas d'image.


## [1.0.56] - 2025-12-14
### Corrections
- Correction du controller js de tinymce afin que la preview fonctionne correctement en prod.
- Correction du bouton supprimer l'image des pages éditable qui apparait quand il ne faut pas.


## [1.0.55] - 2025-12-14
### Ajout
- Ajout du visuel de preview pour les pages éditables identique aux pages côté public.
- Ajout du CSS des pages éditables côtés admin.
- Ajout de toutes les pages éditables.
### Corrections
- Blocage dur slug en édition afin de ne pas casser les liens.
- Possibilité de créer de nouvelles pages bloquée pour l'instant.


## [1.0.54] - 2025-12-12
### Corrections
- Correction du controller js tinymce pour corriger les erreurs d'upload d'image.


## [1.0.53] - 2025-12-12
### Corrections
- Correction du docker-compose.prod pour persister les nouveaux dossiers images des pages éditables.


## [1.0.52] - 2025-12-12
### Ajout
- Création de l'édition des pages fixes du site côté admin. Création du menu, de la page d'index, de la page de création et de la page d'édition.
- Modification de la base de données en conséquence, ajout de la table page.
- Modification du module tinymce pour qu'il gère l'upload de photos et de vidéos.
### Corrections
- Correction d'attribut d'entity concernant la base de donnée. (datetime mutable -> datetime) dans un soucis de solidité des données.


## [1.0.51] - 2025-11-22
### Ajout
- MAJ de la base de donnée au 21 novembre 2025
### Corrections
- MAJ de la page don


## [1.0.50] - 2025-08-16
### Corrections
- Correction de admin.html.twig auquel il manque un block stylesheets.


## [1.0.49] - 2025-08-16
### Corrections
- Correction des reste d'importmap pour réparer le côté admin.

## [1.0.48] - 2025-08-16
### Corrections
- Correction des images qui ne marchent pas en prod, suppression de assets/images pour cause de conflit (5ème essai).


## [1.0.47] - 2025-08-16
### Corrections
- Correction des images qui ne marchent pas en prod, suppression de assets/images pour cause de conflit (4ème essai).


## [1.0.46] - 2025-08-16
### Corrections
- Correction des images qui ne marchent pas en prod (3ème essai).


## [1.0.45] - 2025-08-16
### Corrections
- Correction des images qui ne marchent pas en prod (second essai).


## [1.0.44] - 2025-08-16
### Corrections
- Correction des images qui ne marchent pas en prod.


## [1.0.43] - 2025-08-16
### Corrections
- Correction live component qui ne marche pas en prod.


## [1.0.42] - 2025-08-15
### Corrections
- Correction du css de la liste d'émissions de la page showCat.
- Correction de la page show (filtrage avec livecomponent et pagination en dynamique) et css de la pagination.


## [1.0.41] - 2025-08-08
### Corrections
- Correction du lien titre dans les résultats de recherche public qui envoyait côté admin et recherche admin qui envoyait dans public.
- Suppression de l'attribution user_id si pas de user en cas d'édition.
- Modification de la navbar, fusion d'émissions et recherche.
- Correction de la navbar public, Annonces n'était pas active (en rouge) quand on était sur ces pages.
- Correction de admin/categories pour que le user soit affiché.


## [1.0.40] - 2025-08-07
### Ajout
- Ajout du softDelete sur categories, annule la redirection sur ce bouton (conflit controllerjs).
- Ajout du user_id dans catégories, modification en conséquence des méthodes, controller et navbar.
### Corrections
- Correction de l'erreur 500 de la page Annonce côté admin.
### BUG
- la liste émissions est plantée, en cours de réparation.


## [1.0.39] - 2025-08-03
### Ajout
- Ajout des annonces et du mot recherche dans la navbar publique.
- Ajour de le page newsletter, changement dans vagues de la case "aide à l'écoute" (en doublon avec le footer).
### Corrections
- Factorisation de la liste des émissions de recherche dans le but de l'intégrer sur d'autre pages (modèle liste émissions de recherche).
- Correction de la page de présentation des catégories.


## [1.0.38] - 2025-08-01
### Ajout
- Ajout de la page admin/evenement/show qui avait été oublié.
### Corrections
- Correction css de showevenement.
- Correction du controller tinymce qui n'était pas parfaitement opérationnel ( bug du champ descriptif sur les formulaire ).
- Gestion de la redirection après suppression d'émissions, annonces, évènements ou de catégories.


## [1.0.37] - 2025-07-24
### Corrections
- Correction du formulaire d'édition d'émission, si pas d'animateur·ice référent·e indiqué, prend le nom de la personne qui édite l'émission, si le descriptif est vide, met "descriptif à remplir".
- Correction de la redirection des pages après validation de formulaire edit.


## [1.0.36] - 2025-07-24
### Ajout
- Ajout de la recherche côté admin, selectionne aussi les émissions sans fichier audio.
### Corrections
- Correction de la logique d'affichage des émissions côté admin, maintenant une émission qui n'a pas de fichier son, mais qui a un user s'affiche(j'espère !).
- Correction de la couleur de la bordure de la catégorie sur la page home/show (du rouge vers le noir).


## [1.0.35] - 2025-07-23
### Ajout
- Ajout du responsive pour le lecteur.
### Corrections
- Correction des noms de groupe de thèmes.
- Correction côté admin de l'affichage des émissions n'ayant pas d'url mais ayant un user.
- Déplacement du menu invité ancien·nes animateur·ices dans le groupe admin droit user.


## [1.0.34] - 2025-07-23
### Ajout
- Ajout d'un début de responsive sur la navbar publique (en attente de retour des graphistes).
### Corrections
- Correction de la logique d'affichage des émissions côté admin, maintenant une émission qui n'a pas de fichier son, mais qui a un user s'affiche.
- Correction de la navbar publique (espacement avec le bord sur les icone de zinzine et la loupe de recherche).
- Uniformisation des tailles sur les balise h1 et h3 de la page d'accueil, décalage des images à gauche du titre.
- Réduction à 3 lignes des descriptifs dans les listes d'émissions (home/emission, admin/emission, home/show).
- Fin de refonte du home/show selon la maquette de Fernande.


## [1.0.33] - 2025-07-22
### Corrections
- Hotfix affichage des émissions côté admin.

## [1.0.32] - 2025-07-22
### Corrections
- bug de migration de base de donnée changement des annotations entity diffusion.


## [1.0.30] - 2025-07-22
### Corrections
- Correction de la recherche (bug de date obligatoire) et classement par date de diffusion decroissante avec affichage de la date de diffusion.
- Optimisation de certaine requêtes car la table diffusion est très lourde et ça ralentissait beaucoup le site (à vérifer).
- Correction de la requête qui empêchait d'aller dans le menu émission du site publique.
- Début de refonte de la page home/show.html.twig selon le modèle de Fernande (à suivre).
- Modification de la base de donnée entity emission et diffusion pour optimisation.


## [1.0.29] - 2025-07-21
### Ajout
- Ajout de la gestion de l'affichage de categorie.show si elle n'a pas d'émission.
- Ajout de la diffusion : Entity, Controller, Form, Repository, et les templates.
- Ajout de la table et des données de diffusion (migration ).
### Corrections
- Correction des templates affectés par l'affichage de la diffusion.
- Correction des formulaires create et edit (url null, si ref vide user_id).
- Correction du formulaire de recherche qui forçait à mettre des dates.


## [1.0.28] - 2025-07-20
### Ajout
- Ajout des alt sur les images de la navbar côté auditeurices.
- Ajout des controllers tinymce et flatpickr.
- Ajout d'une favicon.ico.
### Corrections
- Correction du partial vague qui soulignait les liens.
- Correction de l'implémentation de tinymce, conflit stimulus et webpack helper.
- Corrections des fichiers docker en conséquence.


## [1.0.26] - 2025-07-20
### Ajout
- Ajout d'un bouton supprimer pour les émissions de la catégorie archive (visible uniquement pour superadmin).
- Ajout d'une nouvelle règle de nommage des fichiers uploadés afin d'éviter les bugs de charactères spéciaux (vitch).
### Corrections
- Correction de la redirection de page quand on validait un changement sur une émission ou une catégorie, maintenant on se retrouve sur la page précédent le formulaire et pas sur la première page de la liste.
- Correction de l'affichage des images en background cartes de lastemission contenant un charactère spécial.
- Factorisation du code de la page categorie.show pour éviter des doublons.
- Correction du css de la page admin.emission.show, le blanc de la partie catégorie ne descendait pas jusqu'en bas.

## [1.0.25] - 2025-07-19
### Base de données
- Récupération de la base de données réelle pour tests de script d'adaptation.
### Corrections
- Correction du glide.js avec stimulus pour que le chargement du carrousel soit plus fluide.
- correction du coupage automatique des titre d'émission sur l'affichage de lastemission et carrousel.


## [1.0.24] - 2025-07-18
### Ajout
- Ajout du bouton pause sur le lecteur et le js nécessaire pour que ça fonctionne.
- Ajout d'un lien vers le site publique sur le logo radio zinzine de la navbar côté admin.
- Ajout de Node.js.
### Corrections
- Correction des groupes de thèmes (rajout de /).
- Correction de l'édition des évènements qui ne préremplissait pas le champ titre du formulaire.
- Correction des formulaires utilisant tinymce avec un controller stimulus afin d'éviter le rechargement de la page à cause de turbo.
- Correction des filtres dynamiques des thèmes sur la page home/show.


## [1.0.23] - 2025-07-16
### Serveur
- Modification des droits du dossier uploads pour permettre le chargement des images.
### Corrections
- Correction des groupes de thèmes selon la nouvelle proposition.


## [1.0.22] - 2025-07-15
### Corrections
- Correction du js de la page home/show.html.twig qui avait besoin d'un refresh pour fonctionner (pb de turbo:load)


## [1.0.21] - 2025-07-15
### Ajout
- Ajout de la logique de groupe de thème pour le partial lastemissionbytheme qui devient lastEmissionsByGroupTheme.
- Ajout du js pour le filtrage dynamique par thème dans la page home/show.html.twig.
### Corrections
- Correction du formulaire de création de thème (problème d'updateAt et de dateimmutable).
- Correction de la gestion de l'affichage des descriptions d'émission sur la page emission home/show.html.twig qui pouvaient dépasser du cadre et déformer la page.
- Modification de la base de donnée pour que chaque émission n'ai qu'un seul thème.


## [1.0.20] - 2025-07-07
- Ouverture du site en démo aux zinzinien·nes.
### Ajout
- Ajout du contenu provisoire pour la page infos.
- Ajout du widget grille hebdomadaire de libretime dans la partie programme (mais c'est moche ...).


## [1.0.19] - 2025-07-06
### Ajout
- Ajout du bouton télécharger sur la liste des émission en bas de page home/show.html.twig.
- Ajout du tableau infos diverses, horaire de passage, liens, dans la partie émission de la page home/show.html.twig.
- Ajout d'un contenu provisoire pour les pages aide à l'écoute et zone d'écoute (en attente de Klaus) et contacts (en attente de Joëlle).
### Corrections
- Correction de la couleur des H1 et des liens a et a:hover dans la page home/amis.html.twig et modification de la hierarchisation des titres H.
- Correction du css de la page don.
- Correction de la gestion de l'affichage des images sur la page emission home/show.html.twig.
- Correction des bloc title des pages aides à l'écoute, zone d'écoute et contact.


## [1.0.18] - 2025-07-06
### Ajout
- Ajout de titre de pages côté admin.
### Corrections
- Correction du css de la page Mentions légales.
- Correction de la page home/show.html.twig et du controller EmissionShowController.php pour coller à la vision de Nick. Transfert de la catégorie dans le haut de la page pour laisser la place à la liste des émissions ayant un lien, sur le même thème, du plus récent au plus ancien avec le css associé et le responsive. En prévision du changement de gestion des thèmes et leurs affichages.
- Correction du menu de navigation côté auditeurs qui ne mettait plus en avant le menu dans lequel on était (page active, menu en rouge).
- Correction alignement de la colonne 2 des annonces (à revoir ne prend pas toute la place disponible).
- Correction des block title côté admin.


## [1.0.17] - 2025-07-05
### Ajout
- Ajout du changelog en dynamique sur le tableau de bord du côté admin.
### Corrections
- Factorisation de tinymce dans admin.html.twig.
- Correction centrage menu déroulant navbar admin + problème de conflit css avec pagination.
- Correction du rappel des données de catégorie et thème dans le formulaire émission create et edit.


## [1.0.16] - 2025-07-04
### Corrections
- Correction du conflit entre turbo (fixation du lecteur en header) et la page recherche problème de chargement du js(suite et fin !).


## [1.0.15] - 2025-07-04
### Corrections
- Correction du conflit entre turbo (fixation du lecteur en header) et la page recherche.


## [1.0.14] - 2025-07-04
### Corrections
- Correction du conflit entre turbo (fixation du lecteur en header) et les pages login et registration.