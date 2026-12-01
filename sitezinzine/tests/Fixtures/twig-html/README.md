# Références de rendu Twig

Les dix fichiers HTML sont capturés avant analyse par DomCrawler. Les tests existants fournissent les données et exécutent leurs assertions habituelles. Le formulaire de créneau utilise le corps brut de la réponse HTTP 422 du point d’entrée de test.

Exécuter les commandes PowerShell depuis le répertoire applicatif `sitezinzine/` contenant `docker-compose.dev.yml`, avec le service `app` démarré et les assets Encore déjà compilés. La génération prend une seule fois les références initiales. Une référence existante provoque un échec en mode génération. Une campagne PHPUnit ordinaire, sans variable `TWIG_HTML_REFERENCES`, conserve les assertions de rendu sans créer ni comparer de référence.

## Génération explicite

```powershell
docker compose -f docker-compose.dev.yml exec -T -e APP_ENV=test -e APP_DEBUG=0 -e XDEBUG_MODE=off -e TWIG_HTML_REFERENCES=generate app php bin/phpunit --do-not-cache-result --filter 'PrintTemplatesTest|EmailTemplatesTest|EditorialTemplatesTest|ProgrammationFormErrorsTest::testRejectedSlotPreservesTheStimulusContract' tests
```

## Comparaison

```powershell
docker compose -f docker-compose.dev.yml exec -T -e APP_ENV=test -e APP_DEBUG=0 -e XDEBUG_MODE=off -e TWIG_HTML_REFERENCES=compare app php bin/phpunit --do-not-cache-result --filter 'PrintTemplatesTest|EmailTemplatesTest|EditorialTemplatesTest|ProgrammationFormErrorsTest::testRejectedSlotPreservesTheStimulusContract' tests
```

Comparer avant et après avec les mêmes versions de PHP et des autres dépendances, les mêmes assets Encore et les mêmes réglages Symfony, PHP et ICU. Les références initiales utilisent Twig 3.28.0, PHP 8.3.36, PHPUnit 9.6.36 et ICU 76.1. Les dates de calendrier des contrôleurs et le filtre Twig `date` suivent le fuseau PHP par défaut (UTC dans le conteneur). Les horaires des annonces imprimées utilisent explicitement Europe/Paris. Les trois courriels utilisent la locale française.

Le SHA-256 de `public/build/entrypoints.json` au moment de la génération était `1f66849b7e6b3da6d8c2b740cc1eb13082af87cb130ad2bd0cab39a8b298723a`. Conserver les mêmes fichiers de `public/build/` au moment de la comparaison.

Le comparateur travaille octet par octet. Aucune normalisation du HTML ou des espaces n’est appliquée. Les URL, signatures et jetons sont des fixtures synthétiques. Le formulaire contrôle la validité du jeton de fixture via son gestionnaire CSRF de test. L’identifiant 42 et les dates figurent dans les scénarios, sans identifiant de session ni donnée réelle.

Chaque exécution explicite conserve le HTML brut sous un répertoire temporaire privé `zinzine-twig-html-*` du conteneur. Un écart signale le chemin du fichier, la première ligne divergente et un extrait par version. Le mode comparaison ne modifie aucun fichier de référence. Une référence à remplacer doit être retirée explicitement dans le cadre d’une revue avant de relancer la génération correspondante.
