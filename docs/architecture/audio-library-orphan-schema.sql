-- Radio Zinzine V3 - AudioLibrary/Orphan - lot 6G.1
-- DOCUMENT PREPARATOIRE : aucune instruction de ce document n'a ete executee.
-- Ni migration Doctrine ni fichier charge par un outil d'installation.
-- Ne pas importer automatiquement ce fichier. Execution future soumise a validation.
-- Sources applicatives : sitezinzine/src/Entity/AudioLibrary/Mp3Cleanup{Issue,Event}.php,
-- sitezinzine/src/Doctrine/Type/UtcDateTimeMicrosecondsType.php et
-- sitezinzine/src/Service/AudioLibrary/Orphan/Mp3CleanupIssue{DbalAdapter,Writer,ResolutionService,Reader}.php.
--
-- PRECONDITIONS A CONTROLER AVANT TOUTE INSTALLATION
-- MySQL 8.0 >= 8.0.16 (CHECK effectivement appliques ; expressions DEFAULT depuis 8.0.13),
-- pas MariaDB ; version du serveur reel, pas seulement server_version de Doctrine.
-- InnoDB disponible, ROW_FORMAT=DYNAMIC et pages >= 8 Kio : cle complete de
-- 12 + 1020 + 1 = 1033 octets de donnees. Limites : 3072 octets a 16 Kio,
-- 1536 a 8 Kio, 768 a 4 Kio ; donc 4 Kio est incompatible. Aucun prefixe de cle.
-- Confirmer egalement les limites effectives des pages 32/64 Kio et la configuration cible.
-- Schema selectionne explicitement et correct pour l'environnement ; tables encore absentes.
-- Mode SQL strict pour refuser les valeurs trop longues, sans troncature silencieuse.
-- Privileges CREATE/REFERENCES et absence de modification concurrente du schema.
-- Les DDL MySQL impliquent des commits implicites : future migration non transactionnelle ;
-- si le second CREATE echoue, le premier peut deja etre durable. Ne pas employer IF NOT EXISTS
-- pour masquer un schema preexistant incompatible. Ne pas reparer/supprimer automatiquement.
-- Si replication : fonctions DEFAULT non deterministes, verifier binlog_format ; preferer ROW.
--
-- UTC_TIMESTAMP(6) produit directement l'heure UTC, independamment du time_zone de session.
-- DATETIME(6) conserve cette valeur sans conversion TIMESTAMP et sans information de fuseau.
-- Les ecritures explicites doivent elles aussi fournir de l'UTC : type personnalise ORM et
-- resolution DBAL utilisent deja Y-m-d H:i:s.u. Pas de ON UPDATE automatique.
-- Aucun fallback vers CURRENT_TIMESTAMP(6), qui dependrait du fuseau de session.
-- Si le serveur refuse cette expression DEFAULT, arreter et revoir le contrat avant migration.

CREATE TABLE mp3_cleanup_issue (
    id INT NOT NULL AUTO_INCREMENT,
    storage VARBINARY(12) NOT NULL,
    obsolete_relative_path VARBINARY(1020) NOT NULL,
    status VARBINARY(13) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    resolved_at DATETIME(6) NULL DEFAULT NULL,
    active_marker TINYINT GENERATED ALWAYS AS (
        CASE WHEN status IN ('open', 'investigating') THEN 1 ELSE NULL END
    ) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_mp3_cleanup_active (storage, obsolete_relative_path, active_marker),
    CONSTRAINT chk_mp3_cleanup_issue_status
        CHECK (status IN ('open', 'investigating', 'resolved'))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- VARBINARY compare les octets, y compris casse et espaces finaux, sans collation textuelle.
-- Les longueurs sont en OCTETS. emissionsMp3 occupe 12 octets. Aucune nouvelle limite
-- applicative ni normalisation de chemin n'est introduite par ce document.
-- NULL dans la cle unique autorise plusieurs dossiers resolved pour le meme fichier.
-- NOT NULL + CHECK excluent les statuts inconnus ; pour un statut autorise, NULL signifie resolved.
-- Le statut open est fourni explicitement par l'adaptateur : pas de DEFAULT SQL ajoute.
-- Identifiants INT signes, conformes au mapping Types::INTEGER ; aucun UNSIGNED/BIGINT ajoute.

CREATE TABLE mp3_cleanup_event (
    id INT NOT NULL AUTO_INCREMENT,
    issue_id INT NOT NULL,
    occurred_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    reason VARBINARY(23) NOT NULL,
    emission_id INT NOT NULL,
    obsolete_relative_path VARBINARY(1020) NOT NULL,
    context JSON NOT NULL,
    diagnostic JSON NOT NULL,
    PRIMARY KEY (id),
    KEY idx_mp3_cleanup_event_issue_id (issue_id, id),
    CONSTRAINT fk_mp3_cleanup_event_issue
        FOREIGN KEY (issue_id) REFERENCES mp3_cleanup_issue (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_mp3_cleanup_event_reason
        CHECK (reason IN ('reference_check_failed', 'obsolete_cleanup_failed'))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- L'index (issue_id, id) couvre la FK et les lectures par dossier, y compris parcours inverse
-- ORDER BY id DESC LIMIT 21 et bornes id <= jeton / id < curseur. Aucun index DESC necessaire.
-- Pas d'index supplementaire sur issue_id seul, pas de FK vers emission : historique scalaire.
-- context contient replacement_relative_path, commit_confirmed et reference_count (null ou 0).
-- diagnostic contient class, code et sql_state. Pas de colonnes redondantes, de JSON DEFAULT,
-- de CHECK de structure JSON supplementaire ni de stockage de message/trace d'exception.

-- CORRESPONDANCE ET LIMITES DES GARANTIES
-- createIssue() fournit storage, obsolete_relative_path, status ; id et created_at sont SQL.
-- appendEvent() fournit issue_id, reason, emission_id, obsolete_relative_path, context, diagnostic ;
-- id et occurred_at sont SQL. JSON_THROW_ON_ERROR empeche l'envoi d'un encodage PHP invalide.
-- resolve() modifie status/resolved_at sous verrou ; le marqueur se recalcule automatiquement.
-- findActiveIssues() peut exploiter le prefixe storage/obsolete_relative_path de la cle unique,
-- puis filtrer status ; les historiques resolved peuvent augmenter le travail et les verrous.
-- Le lecteur utilise des SELECT ordinaires et des projections explicites, pas les types ORM.
-- Les parametres sont lies par DBAL ; confirmer sur PDO les comparaisons binaires et les types
-- retournes (id entier ou chaine), lastInsertId() et le nombre de lignes de l'UPDATE.
--
-- Cette FK n'interdit PAS a elle seule un ajout sur un dossier resolved. Tous les ajouts doivent
-- suivre le protocole writer/grouper : verrou dossier actif, creation event dans la meme transaction.
-- Pas de trigger de suppression, de reouverture ou d'automatisation MP3. Aucune autorisation
-- de suppression ne decoule d'un dossier, d'un evenement ou de reference_count=0 historique.
-- Le schema ne rend pas les evenements physiquement immuables et n'interdit pas une reouverture
-- par SQL arbitraire : les parcours autorises doivent conserver ces invariants.
--
-- Doctrine : le mapping activeMarker porte Types::SMALLINT avec columnDefinition TINYINT.
-- Le SQL ci-dessus suit son columnDefinition explicite. Verifier l'introspection/diff avant
-- toute generation de migration : risque de proposition SMALLINT ou de perte d'expression.
-- L'index composite d'evenements est un choix SQL explicite, non declare comme tel dans l'entite.
-- CHECK/defaults expressions/generated columns et nom de FK doivent etre relus dans tout diff.
-- Le type utc_datetime_microseconds et les connexions dediees ne sont pas encore configures.

-- REQUETES DE VERIFICATION FUTURES, EN LECTURE SEULE -- NON EXECUTEES
-- Avant installation : ces requetes ne remplacent pas une validation humaine des preconditions.
SELECT VERSION() AS server_version, @@version_comment AS server_distribution,
       DATABASE() AS selected_database, @@innodb_page_size AS innodb_page_size,
       @@session.sql_mode AS sql_mode, @@session.time_zone AS session_time_zone,
       @@session.transaction_isolation AS transaction_isolation, @@session.autocommit AS autocommit;
SHOW ENGINES;

-- Apres installation : definitions, FK, CHECK et index sans prefixe.
SHOW CREATE TABLE mp3_cleanup_issue;
SHOW CREATE TABLE mp3_cleanup_event;
SELECT TABLE_NAME, ENGINE, ROW_FORMAT
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('mp3_cleanup_issue', 'mp3_cleanup_event');
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT,
       DATETIME_PRECISION, CHARACTER_SET_NAME, COLLATION_NAME, EXTRA, GENERATION_EXPRESSION
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('mp3_cleanup_issue', 'mp3_cleanup_event')
ORDER BY TABLE_NAME, ORDINAL_POSITION;
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('mp3_cleanup_issue', 'mp3_cleanup_event')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, tc.ENFORCED, cc.CHECK_CLAUSE
FROM information_schema.TABLE_CONSTRAINTS tc
JOIN information_schema.CHECK_CONSTRAINTS cc
  ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
  AND tc.TABLE_NAME IN ('mp3_cleanup_issue', 'mp3_cleanup_event') AND tc.CONSTRAINT_TYPE = 'CHECK';
SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, UPDATE_RULE, DELETE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'mp3_cleanup_event';

-- Controles de donnees futurs : resultat vide attendu pour les deux recherches d'anomalies.
SELECT storage, obsolete_relative_path, COUNT(*) AS active_count
FROM mp3_cleanup_issue WHERE status IN ('open', 'investigating')
GROUP BY storage, obsolete_relative_path HAVING COUNT(*) > 1;
SELECT id, status, active_marker FROM mp3_cleanup_issue
WHERE NOT (active_marker <=> CASE WHEN status IN ('open', 'investigating') THEN 1 ELSE NULL END);
-- Lecture de la precision stockee ; ne prouve pas, seule, le fuseau des anciennes valeurs.
SELECT id, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s.%f') AS created_utc,
       DATE_FORMAT(resolved_at, '%Y-%m-%d %H:%i:%s.%f') AS resolved_utc
FROM mp3_cleanup_issue ORDER BY id DESC LIMIT 5;
SELECT id, DATE_FORMAT(occurred_at, '%Y-%m-%d %H:%i:%s.%f') AS occurred_utc,
       JSON_EXTRACT(context, '$.reference_count') AS reference_count
FROM mp3_cleanup_event ORDER BY id DESC LIMIT 5;

-- A PROUVER PLUS TARD SUR MYSQL REEL
-- Acceptation du DDL, application effective des CHECK, NULL multiples de la cle unique,
-- comparaisons exactes (casse/espaces/octet), UTC sous plusieurs fuseaux de session,
-- valeurs JSON null/0, plans d'acces et verrous, collisions/deadlocks/reprises bornees,
-- ajout/resolution concurrents, refus de jeton obsolete et snapshot de la lecture initiale.
-- La pagination bornee n'est pas un snapshot persistant entre requetes HTTP : elle depend
-- de l'immuabilite des evenements et du protocole d'insertion sous verrou du dossier.
-- Confirmer les connexions physiques independantes (CONNECTION_ID()), sans transaction
-- metier partagee ni reconnexion entre SET TRANSACTION et BEGIN ; autocommit DBAL normal.
-- Aucune de ces garanties MySQL n'est prouvee par les seuls mocks ou par ce document.
--
-- References primaires consultees pour la preparation :
-- https://dev.mysql.com/doc/refman/8.0/en/data-type-defaults.html
-- https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
-- https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html
-- https://dev.mysql.com/doc/refman/8.0/en/date-and-time-functions.html
