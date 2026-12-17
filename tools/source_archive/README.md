# Sélection locale des sources

Charger les contrats avec `inputs.load_inputs`, puis fournir à
`selection.resolve` le lecteur Git du commit choisi et les racines locales
autorisées. La racine des métadonnées est distincte des racines amont, indexées
par identifiant. Chaque fichier amont individuel doit figurer dans la liste
d’autorisation avec son chemin et son SHA-256. Une source explicitement hors
périmètre candidat porte `candidate_scope: excluded` et une justification.
Le résultat contient les octets vérifiés, leurs empreintes, les omissions et
les réserves. Les entrées en revue ne sont pas lues.

Les limites par défaut sont de 32 Mio par fichier, 128 Mio de contenu retenu
et 10 000 entrées. Le préfixe `__source_archive__/` est réservé aux futures
métadonnées internes. Les archives amont sont vérifiables comme octets opaques
avec `verify_local_package`. Pour sélectionner des membres, utiliser le
contrat ci-dessous. Les archives imbriquées reconnues sont refusées parmi
les fichiers retenus.
Une empreinte valide atteste les octets vérifiés. La démonstration de la
correspondance entre un paquet compilé et ses sources relève d’une autre preuve.

Utiliser des racines locales sous contrôle de l’opératrice, stables pendant la
lecture. Le lecteur contrôle les attributs des parents, des fichiers et du
descripteur ouvert. Les vérifications de métadonnées ne constituent pas une
isolation face à un acteur capable de modifier simultanément le système de
fichiers. Elles ne couvrent pas tous les montages ou redirections possibles sur
toutes les plateformes.

Les règles de confidentialité visent des chemins et des signatures connus.
Une mention documentaire ressemblant à un jeton ou une affectation
démonstrative réaliste peut déclencher une alerte. Des données encodées,
binaires ou exprimées sous une forme imprévue peuvent passer les détecteurs.
La sélection et les ressources éditoriales requièrent une revue humaine. Les
diagnostics donnent un code et, si possible, un chemin. Les valeurs détectées
restent hors des diagnostics et les fichiers restent intacts.

## Archives amont locales

Dans le schéma 2, une entrée de `external_sources` peut porter un objet
`archive` avec `path` (relatif), `format` (`zip` ou `tar.gz`),
`revision`, `provenance`, `sha256` et une liste non vide `members`.
La racine locale est fournie séparément à `resolve`, via
`upstream_roots[id]`. `tar.gz` accepte aussi les fichiers nommés `.tgz`.
Une règle `file` associe un membre `path` à une `destination` et peut
fixer son `sha256`. Une règle `tree` associe un préfixe source explicite
à un préfixe de destination. Par exemple, `root/src` vers `vendor/src`
transforme `root/src/a.ts` en `vendor/src/a.ts`. Un arbre doit contenir au
moins un fichier. Les règles qui sélectionnent deux fois le même membre
sont refusées. Une source explicitement exclue conserve son omission et
sa réserve, sans lecture de l’archive.

Le SHA-256 est vérifié sur les octets compressés avant l’analyse. Les
chemins et types de tous les membres sont vérifiés avant admission. Les
membres ordinaires sont lus par blocs pour vérifier les volumes. Les
répertoires restent structurels. Les fichiers retenus passent aussi les
contrôles de confidentialité et de collisions avec les autres origines.
L’inventaire du ZIP candidat garde l’identifiant amont, le membre, la
révision et le SHA-256 de l’archive. Il reçoit les octets validés en mémoire.

| Limite par défaut | Contrôle |
|---|---|
| 32 Mio compressés par archive | Limite avant inspection et borne sur les octets conservés. |
| 20 000 entrées par archive | Contrôle du répertoire central ZIP et des en-têtes TAR, métadonnées comprises pour TAR. |
| 32 Mio décompressés par membre, 256 Mio inspectés par archive | Contrôle des tailles annoncées et des octets lus. Pour TAR.GZ, les 256 Mio incluent les en-têtes et le remplissage TAR. |
| Rapport maximal 1 000:1 | Calculé sur les octets lus, par membre ZIP et sur le flux gzip entier pour TAR.GZ. La limite absolue continue de s’appliquer aux contenus peu compressés. |
| 32 Mio par fichier retenu, 128 Mio et 10 000 fichiers cumulés | Les limites de sélection s’appliquent aux fichiers de toutes les origines. |

ZIP accepte les membres stockés ou DEFLATE, en archive monodisque avec
répertoire central classique. Les ZIP chiffrés et les autres méthodes sont
refusés. Le lecteur TAR vérifie les noms effectifs interprétés, y compris
les noms étendus GNU et les chemins PAX. Les en-têtes étendus sont plafonnés
à 1 Mio chacun. Les substitutions PAX de taille, les fichiers creux, les
liens et les types spéciaux sont refusés. Le flux TAR est borné et
peut déborder dans un fichier temporaire au-delà de 4 Mio. Aucun membre
n’est extrait sur le système de fichiers.

Les limites sont prévues pour les volumes estimés au lot 4.4.2B.
Contrôler leur pertinence avec les archives réelles lorsqu’une inspection
sera autorisée. La racine locale doit rester sous contrôle de l’opératrice.
Une empreinte concordante et une inspection réussie ne lèvent aucune
réserve sur la correspondance avec le code compilé ou les droits.

## Génération candidate locale

L’API Python 3.11+ reçoit un objet `archive.Candidate`, le résultat de
`selection.resolve` et un dossier de sortie explicite, existant, local et
sous le contrôle de l’opératrice. Appeler
`archive.generate(dossier, contexte, sélection)` pour obtenir le rapport,
puis `archive.verify_candidate(dossier, contexte, sélection)` pour vérifier
le ZIP et son rapport ensemble.

Le ZIP enregistre les fichiers triés par chemin, en DEFLATE niveau 6, avec
l’horodatage fixe du 1er janvier 1980 à 00 h 00 et les modes ordinaires
`0644` ou `0755`. Les fichiers source sont limités par la sélection.
Le manifeste interne `__source_archive__/manifest.json` dispose d’une
limite supplémentaire de 8 Mio. Un changement de version de Python ou de
zlib peut modifier l’empreinte du ZIP, même si les fichiers décompressés
sont identiques. Certains extracteurs Windows ignorent le bit exécutable.

La génération construit, synchronise et vérifie le ZIP dans un espace
temporaire du dossier choisi. Le ZIP et le rapport final sont mis en place
par liens physiques exclusifs, sur un système de fichiers qui les accepte.
Le rapport est mis en place en dernier et porte l’empreinte du ZIP entier.
Si le processus est arrêté brutalement entre les deux opérations, un ZIP
orphelin ou un dossier temporaire peut subsister. La vérification du couple
rejette cet état. Une nouvelle exécution refuse les destinations déjà
occupées. Examiner les fichiers résiduels avant toute suppression manuelle.
En cas d’erreur traitée, l’exécution nettoie ses temporaires et tente
d’écrire un rapport `failed` distinct. Un dossier de sortie refusé est
signalé avant toute écriture. Si l’écriture du rapport d’échec est elle-même
impossible, le résultat reste disponible via la valeur renvoyée par l’API.

## Évaluation d’éligibilité

`eligibility.evaluate(dossier, contexte, sélection, validation_path,
trusted_evidence=registre)` relit le couple candidat et renvoie un objet
`Eligibility` distinct. Le ZIP et son rapport initial restent inchangés.
Les périmètres reconnus sont `browser` et `oci`. L’absence de validation
ou de preuves adéquates donne `ineligible`. Le résultat `publishable`
exprime une éligibilité évaluée sur les entrées fournies.

Le JSON de validation, séparé du ZIP et du rapport, utilise `schema_version`
égal à `1`. Il comporte `validation_id`, `generation_id`,
`application_version`, `commit`, `scope`, `zip_sha256`,
`report_sha256`, `validator` et `validated_at` (date ISO 8601 avec
fuseau). `scope_decision` et `rights_decision` contiennent chacun
`decision` (`approved` ou `denied`) et `evidence`. Chaque référence
de preuve contient `id` et `sha256`. `resolutions` énumère les décisions
`approved` par `code` de réserve. `approved_omissions` énumère les
décisions `outside_scope` par `code` et `subject`. Ces deux listes
peuvent être vides. Les décisions surnuméraires ou ambiguës sont refusées.

Le registre de preuves est fourni indépendamment de ce JSON par une source
de confiance. Chaque `Evidence` contient des octets et une attestation
de leur type, de leur sujet et de leur rattachement au SHA-256 du ZIP. Le
contrôle croise la référence avec les octets et la catégorie attendue. Par
exemple, `source_correspondence` exige une preuve dont la pertinence pour
la correspondance source/binaire a été examinée. Une empreinte npm valide
relève d’une autre catégorie. Les types `scope_completeness` et
`redistribution_rights` représentent les preuves des décisions humaines
correspondantes. L’opératrice doit authentifier l’approbation et vérifier
les pièces avant de les admettre dans ce registre. Une identité déclarée,
un JSON et des empreintes ne fournissent aucune signature ni preuve
d’identité. Le registre ne doit pas être construit à partir des seules
affirmations du JSON de validation.

Les réserves de génération bloquent tout périmètre concerné. Pour la
publication, les réserves communes et indéterminées s’appliquent aux deux
périmètres. Un code inconnu ou un effet incompatible avec sa classification
bloquent l’évaluation. `oci_workflow_evidence_missing` est une réserve
historique mixte. Une offre navigateur exige une preuve reliant son build
aux fichiers servis. Une offre OCI exige une preuve de l’identité de son
build OCI. Pour une future révision des contrats, séparer
`browser_build_evidence_missing` et `oci_digest_missing`, et ventiler
`scope_pending` entre les analyses navigateur et OCI en conservant
l’historique. Une omission exige une preuve explicite de son exclusion
du périmètre approuvé.

La suite synthétique se lance avec
`python -B -m unittest discover -s tools/source_archive/tests -v`.
Sous Linux, les répertoires ordinaires peuvent avoir plusieurs liens.
Le lecteur distingue leur type avant de contrôler le nombre de liens
des fichiers ordinaires. Le test des jonctions est propre à Windows.
La création d’un lien symbolique sous Windows peut exiger un privilège
supplémentaire, auquel cas le test le signale et est ignoré.

## CLI local

Utiliser Python 3.11+ et Git depuis la racine du dépôt qui contient
`tools/source_archive/`. Aucun service applicatif ni dépendance Python externe
ne sont requis. Les chemins relatifs sont résolus depuis le répertoire
d’exécution. Indiquer chaque entrée explicitement. `--metadata-root`
est requis si la sélection contient des métadonnées locales. Répéter
`--upstream-root ID=CHEMIN` pour chaque source amont incluse. Une source
explicitement exclue ne nécessite aucune racine.

Exemples PowerShell sur des chemins de démonstration. Les dossiers et
contrats doivent déjà exister.

```powershell
python -B -m tools.source_archive generate --repository .\fixture\repo --provenance .\fixture\provenance.json --allowlist .\fixture\allowlist.json --version synthetic --scope browser --metadata-root .\fixture\notices --upstream-root zip-source=.\fixture\sources --upstream-root tar-source=.\fixture\sources --output .\fixture\output
python -B -m tools.source_archive verify --repository .\fixture\repo --provenance .\fixture\provenance.json --allowlist .\fixture\allowlist.json --version synthetic --scope browser --metadata-root .\fixture\notices --upstream-root zip-source=.\fixture\sources --upstream-root tar-source=.\fixture\sources --zip .\fixture\output\synthetic-browser-candidate.zip --report .\fixture\output\synthetic-browser-candidate.json
python -B -m tools.source_archive evaluate --repository .\fixture\repo --provenance .\fixture\provenance.json --allowlist .\fixture\allowlist.json --version synthetic --scope browser --metadata-root .\fixture\notices --upstream-root zip-source=.\fixture\sources --upstream-root tar-source=.\fixture\sources --zip .\fixture\output\synthetic-browser-candidate.zip --report .\fixture\output\synthetic-browser-candidate.json --validation .\fixture\validation.json --registry .\fixture\registry.json --evidence-root .\fixture\proofs
```

`generate` écrit `<version>-<scope>-candidate.zip` et le rapport
`<version>-<scope>-candidate.json` dans le dossier donné. `verify` et
`evaluate` attendent ces deux noms dans le même dossier. Ils relisent les
entrées déclarées pour reconstruire l’inventaire attendu et contrôlent les
octets du ZIP et le rapport sans les modifier. La vérification établit leur
cohérence avec les entrées fournies. L’authenticité des preuves historiques
et la correspondance avec les artefacts servis demandent des pièces distinctes.
`evaluate` écrit la décision séparée sur la sortie standard. Une sortie
`publishable` ne provoque aucun transfert. Pour un ZIP orphelin,
conserver les éléments pour examen ou utiliser un autre dossier de sortie
explicite pour une nouvelle génération. Le CLI refuse l’écrasement.

| Code | Signification |
|---|---|
| 0 | Aide, génération candidate, vérification réussie ou décision `publishable`. |
| 2 | Arguments, contrat, registre ou document de validation invalide ou absent. |
| 3 | Échec de sélection, de génération ou de vérification du couple. |
| 4 | Décision `ineligible` après évaluation, par exemple pour une réserve ouverte ou des empreintes de validation discordantes. |

Les résultats sont en JSON, sauf l’aide. Les diagnostics d’erreur du CLI
utilisent des codes et omettent les valeurs de fichiers et les chemins
absolus locaux.

### Registre de preuves indépendant

Le registre JSON contient exactement `schema_version: 1` et un tableau
`evidence`. Chaque entrée contient `id`, `kind`, `subject`, `scope`,
`path`, `sha256`, `zip_sha256` et `generation_id`. Le `path` est relatif
à `--evidence-root`. Le `subject` identifie le périmètre, le code de la
réserve ou le chemin de l’omission selon le type de preuve. `sha256` fixe
la pièce, `zip_sha256` fixe l’archive. `generation_id` peut être `null`
pour les pièces réutilisables liées aux octets du ZIP. Il est obligatoire
pour `scope_completeness`, `redistribution_rights` et
`omission_outside_scope`. Le registre est limité à 2 Mio et 1 000 pièces.
Chaque pièce est bornée à 16 Mio, pour 64 Mio cumulés. Aucun lien ou fichier
redirigé n’est suivi par le lecteur local des pièces.

Le JSON de validation référence les pièces par identifiant et SHA-256.
Il ne fournit pas le registre. Conserver celui-ci et ses pièces sous le
contrôle de la personne chargée de leur admission. Le CLI vérifie leurs
octets et leur rattachement. L’authenticité de l’auteur, la valeur probante
et les décisions juridiques relèvent de la revue externe.

Avant une première génération réelle, épingler le commit et les documents
de publication, vérifier les racines locales, déclarer la sélection de
chaque archive amont fournie et documenter toute exclusion du périmètre
candidat. Réserver un dossier de sortie local non public. Examiner les
omissions et les réserves du rapport avant de constituer un dossier de
validation. Les exemples ci-dessus décrivent des données synthétiques.
