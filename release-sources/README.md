# Préparation CI des archives de sources

Le job manuel `prepare-sources` de `.github/workflows/docker-publish.yml` travaille sur un tag sélectionné au lancement. Le workflow doit être disponible sur la branche par défaut et la révision du tag doit contenir l’intégration. Le contrôle initial accepte les tags `v<majeure>.<mineure>.<correctif>`, légers ou annotés. Un push de tag continue de déclencher le job historique `publish`, qui pousse vers GHCR avant tout contrôle de ce lot. **L’intégration de préparation ne constitue pas un contrôle préalable du workflow historique.**

```mermaid
flowchart TD
    A[Déclenchement manuel sur un tag] --> B[Validation du tag, du commit et relevé Git]
    B --> C[Une construction linux/amd64 et chargement Docker local]
    C --> D[Digest Buildx, contrôle de la config et copie de public/build]
    D --> E{Déclaration du tag}
    E -->|Absente| H[Relevé et diagnostics]
    E -->|Présente| F[Contrats et entrées du commit]
    F --> G[CLI generate puis verify]
    F -->|Échec| H
    G -->|Échec| H
    G -->|Succès| I[Couple candidat vérifié]
    G --> H
    H --> J[Artefact de preuves en dépôt privé]
    I --> K[Artefact candidat en dépôt privé]
```

## Relevés

| Fichier | Format |
|---|---|
| `build-evidence.json` | `schema_version: 1`. `git` contient le tag, le commit complet extrait, le SHA de l’événement et le résultat de la correspondance tag/commit. `github` contient l’identifiant du run et le numéro de tentative. `lockfiles` donne les SHA-256 des deux blobs Git comparés à leurs octets dans le contexte Docker. `generator` associe chaque module Python exécuté à l’empreinte de son blob Git. `tools.declared` relève les références du Dockerfile et le gestionnaire déclaré dans `package.json`. `tools.measured` indique les versions du Python et du Git du runner. Les versions effectives de Node, Yarn et Composer dans les étapes Docker et les digests des bases restent inconnus. |
| `build-evidence.json`, champ `image` | `digest` issu de Buildx, `platform_manifest_digest` identique pour cet export Docker mono-plateforme sans attestations, `platform`, `config_digest` et type d’exporteur. Le digest de configuration est contrôlé contre l’ID et la plateforme de l’image chargée. Les lectures Docker utilisent cet ID immuable. |
| `frontend-inventory.json` | `schema_version: 1`, `scope: files_present_in_image`, `image_digest`, `platform` et tableau `files` trié par chemin relatif. Chaque ligne contient `path`, `size` en octets et `sha256`. |
| `entrypoints.json` et `manifest.json` | Octets copiés depuis `/var/www/html/public/build` dans le conteneur créé sans démarrage. Le conteneur, ses éventuels volumes anonymes et la copie temporaire sont nettoyés après la collecte, y compris si la copie échoue. |

L’inventaire porte sur les ressources présentes dans l’image. Pour établir quelles ressources sont servies, il faudra des observations du déploiement. Pour identifier les modules sources incorporés dans les chunks, il faudra des preuves du build frontend qui relient modules et bundles.

## Déclarations versionnées

```text
release-sources/
  <tag>/
    declaration.json
    inputs/
      metadata/<chemin déclaré>
      upstream/<id amont>/<chemin déclaré>
```

`declaration.json` est un objet de schéma `1` avec quatre clés. `schema_version` vaut `1`, `scope` vaut `browser` ou `oci` et sélectionne un périmètre par tag, `record` reprend un enregistrement de provenance et `allowlist` reprend le contrat de sélection de schéma `2`. Consulter les formats du [CLI existant](../tools/source_archive/README.md). Omettre `id`, `application` et `ci_build` dans `record`, `record_id` et `commit` dans `allowlist`, et `introduced_after_commit` dans les origines `publication_metadata`. Le script injecte ces identités et le relevé de construction dans les deux contrats matérialisés selon le champ concerné. Le champ `introduced_after_commit` sert de liaison au commit exigée par le CLI. La provenance chronologique d’une pièce reste à documenter séparément.

Déclarer explicitement les chemins et destinations, les empreintes des métadonnées et sources amont, leurs identifiants, leurs provenances et révisions, les exclusions motivées et les réserves. Les entrées Git applicatives passent directement par le lecteur Git du CLI. Les métadonnées et sources amont destinées à cette intégration minimale proviennent de blobs Git de ce tag, sous les chemins dédiés ci-dessus. Seules les pièces requises sont recopiées dans le dossier de travail. Les fichiers d’entrée doivent pouvoir être suivis dans ce dépôt. Si une pièce ne peut pas y figurer, son approvisionnement relève d’une intégration ultérieure. Réviser les champs descriptifs et les fichiers pour éviter les informations sensibles. Le chemin du tag sélectionne la déclaration exacte, indépendamment des contrats historiques.

## Statuts et conservation

| Statut | Effet |
|---|---|
| `declarations_absent` | Préparation réussie avec preuves seules. |
| `invalid_contract` | Arrêt de la préparation de la candidate. |
| `required_sources_missing` | Échec avec conservation des contrats valides et du diagnostic. |
| `generation_failed` | Échec de génération, avec le code disponible du CLI. |
| `verification_failed` | Échec de vérification. Le couple reste hors des chemins retenus et les temporaires sont nettoyés. |
| `candidate_verified` | ZIP et rapport externe vérifiés par le CLI. Autorisation de publication à `false`. |
| `preflight_failed`, `build_failed`, `collect_failed`, `candidate_failed` | Échec de l’étape indiquée et conservation des preuves déjà disponibles. |

Les preuves et le couple vérifié ont deux artefacts distincts, `source-evidence-<tag>-<commit>-<run>-<tentative>` et `source-candidate-<tag>-<commit>-<run>-<tentative>`. Les chemins sont limités aux relevés, manifestes, contrats valides, diagnostic de statut et deux fichiers du couple. Le diagnostic peut contenir le code et le retour du CLI. Le répertoire de travail, la sortie brute du CLI, les métadonnées brutes Buildx et les fichiers frontend autres que les deux manifestes restent sur le runner.

Le dépôt des artefacts est réservé aux dépôts privés, avec une rétention demandée de sept jours. Avant un run autorisé, vérifier la politique effective de rétention, les personnes pouvant télécharger les artefacts et lire les logs, et l’accès via comptes de service ou API. Cette conservation interne ne fournit ni une offre publique de sources ni une conservation durable. Le choix du périmètre et des droits de redistribution reste soumis à validation.

Le mode manuel identifie une image unique par digest. Une future promotion pourra réutiliser cette identité si la chaîne conserve et promeut les octets exacts après les contrôles requis. L’export de ce lot est local et disparaît avec le runner. Il reste à qualifier les preuves de correspondance et les contrôles préalables à GHCR, puis à concevoir la conservation et la promotion du même digest. La disponibilité des métadonnées Buildx, le chargement Docker, la résolution d’un dispatch sur tag et la rétention effective devront être confirmés lors d’un run autorisé.

## Vérification locale

```text
python -B -m unittest discover -s release-sources -v
python -B -m unittest discover -s tools/source_archive/tests
```

Les tests du lot utilisent des dépôts Git temporaires, un tag synthétique, les vraies commandes du CLI et un moteur Docker simulé. Le workflow manuel devra disposer des accès habituels pour obtenir les actions et les dépendances du build lors de sa qualification sur GitHub.
