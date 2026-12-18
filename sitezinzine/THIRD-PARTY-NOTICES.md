# Notices des composants tiers

## Dictionnaire français — bilan DEV du lot 4.8E

Le relevé [working-tree-4.8E](source-provenance.json) complète celui de 4.8B.4.
La compilation DEV a copié le dictionnaire et ses notices à l’identique dans
`public/build/langs/fr-FR.js`. L’utilisatrice a constaté son chargement local
en DEV. Pour la livraison réelle, vérifier les octets servis, les droits et
la présence de la source maintenable et de ses notices dans l’archive
correspondante. Les réserves de provenance et de publication restent ouvertes.

## Dictionnaire français local — lot 4.8B.4, 18 décembre 2026

Le relevé [working-tree-4.8B.4](source-provenance.json) concerne les sources
locales. Le [dictionnaire fr-FR](assets/tinymce/langs/fr-FR.js) est diffusé
sous [GPL-3.0-or-later](LICENSE) dans Radio Zinzine. Copyright (C) 2024-2026
Éloïse McGlasson pour les contributions originales. SHA-256 du fichier source
`2fe60c2f00069a8ed550fa13d85ec776235d4b494c5ee931f36ab031212cdba8`.

- **Clés anglaises** du cœur, du thème Silver et des plugins du [paquet TinyMCE 8.12.0](https://registry.npmjs.org/tinymce/-/tinymce-8.12.0.tgz),
  option GPL-2.0-or-later. Copyright Ephox Corporation DBA Tiny Technologies, Inc.
  (2025 dans le paquet, 2024 dans les [sources de référence](https://github.com/tinymce/tinymce/tree/b3a5ccf5869c982c116ea64543f3d4aba1c09efc)).
  Les notices et limites de preuve du lot 4.7G restent applicables.
- **WordPress 6.8** — Copyright 2011-2025 by the contributors.
  Le catalogue français des contributeurs de GlotPress déclare la même
  [licence que WordPress](https://github.com/WordPress/WordPress/blob/6.8/license.txt),
  GPL-2.0-or-later. Révision du 23 avril 2025 à 15:44:16 UTC.
  SHA-256 de `fr_FR.po` extrait de [l’archive française](https://downloads.wordpress.org/translation/core/6.8/fr_FR.zip)
  `be6ab461eb731e3be12bc62ce3ba1125eca830fa0e7a6ef8327da3bbb163193f`.
  SHA-256 des [correspondances de l’éditeur](https://github.com/WordPress/WordPress/blob/6.8/wp-includes/class-wp-editor.php)
  `667a5696636966a0b6aed835243d8196e675e2cf5142059919ba0c13a85ad79a` (`class-wp-editor.php`).

Sur 286 clés, 135 traductions WordPress sont inchangées, 36 sont adaptées
et 115 ont été traduites par Radio Zinzine depuis les clés anglaises. Les
adaptations portent notamment sur les listes, les tableaux, le texte alternatif,
la ponctuation, le préfixe HTTPS et les caractères autorisés dans les ancres.
Conserver les commentaires du dictionnaire avec les formulations antérieures
et les références particulières aux `msgid` et `msgctxt`. La développeuse
accepte la réserve sur l’origine historique de chaque traduction WordPress,
que la déclaration du catalogue ne permet pas de certifier.

Le contrôleur local remplace le pack distant TinyMCE 6 par ce dictionnaire.
Aucun pack français Tiny n’a servi à le traduire. Les réserves des anciennes
distributions restent ouvertes. Pour la future livraison, il reste à compiler,
à comparer la copie au fichier source, à observer le chargement local sans
CDN linguistique et à constituer puis vérifier l’archive des sources.
Les autres réserves GPL restent en vigueur. Ce relevé n’autorise ni génération
ni publication d’archive.

## Développement local — lot 4.7G, 18 décembre 2026

Le relevé `working-tree-4.7G` de [source-provenance.json](source-provenance.json)
décrit le build DEV et ses empreintes. Les versions réellement servies en
préproduction et production restent à établir séparément.

- **TinyMCE 8.12.0** — Ephox Corporation DBA Tiny Technologies, Inc.
  Conserver les mentions de copyright de 2025 dans `license.md` du
  [paquet npm](https://registry.npmjs.org/tinymce/8.12.0) et de 2024 dans
  [LICENSE.md](https://github.com/tinymce/tinymce/blob/8.12.0/LICENSE.md).
  L'intégration utilise l'option GPL-2.0-or-later du paquet, qui propose aussi
  une formule commerciale. Conserver les [notices amont](https://github.com/tinymce/tinymce/blob/8.12.0/NOTICES.txt)
  et celles des modules concernés.
- **DOMPurify 3.5.0** — © Cure53 and other contributors, incorporé dans le
  cœur et le thème Silver. Le [manifeste amont](https://github.com/cure53/DOMPurify/blob/3.5.0/package.json)
  indique MPL-2.0 OR Apache-2.0. Pour l'option Apache-2.0 proposée, conserver
  le [texte de licence](https://github.com/cure53/DOMPurify/blob/3.5.0/LICENSE),
  les mentions d'origine et les notices applicables. Le correctif historique
  pour 3.2.4 ne constitue pas une preuve de modification de 3.5.0.

Les 272 fichiers npm correspondent à la [distribution compilée](https://github.com/tinymce/tinymce-dist/tree/8.12.0).
La reconstruction depuis les [sources de TinyMCE](https://github.com/tinymce/tinymce/tree/8.12.0)
et de [DOMPurify](https://github.com/cure53/DOMPurify/tree/3.5.0) reste à établir.
La génération et la publication d'une archive de sources pour cet état
restent bloquées. Voir le [bilan de migration](../docs/architecture/domains/tinymce-4.7.md).

## Relevé historique et hypothèse de migration 8.11.0 non retenue

Relevé de préparation pour la préproduction v1.0.138. Le manifeste
[source-provenance.json](source-provenance.json) précise les preuves et les
réserves par version. Les notices originales des révisions utilisées doivent
accompagner les copies concernées. L’inventaire par fichier servi et par digest
OCI reste à compléter avant la mise à disposition des sources.

## Navigateur

| Composant | Version et licence | Attribution, provenance et documents à conserver |
|---|---|---|
| TinyMCE, cœur et ressources copiées | 7.9.1, GPL-2.0-or-later | Ephox Corporation DBA Tiny Technologies, Inc. Conserver `license.md` du paquet et `LICENSE.md`, `NOTICES.txt` et les notices des modules de l’arbre source correspondant. Le tag public reste à relier au build. Aucun correctif local de l’éditeur identifié dans le périmètre examiné. [Sources publiques](https://github.com/tinymce/tinymce/tree/7.9.1) |
| DOMPurify, incorporé dans TinyMCE | 3.2.4, MPL-2.0 OR Apache-2.0 | Cure53 et contributeurs selon les mentions amont. Option proposée pour la redistribution sous Apache-2.0. Conserver la déclaration d’origine, les textes et notices amont et le correctif `patches/dompurify+3.2.4.patch` présent dans le tag TinyMCE. Son incorporation exacte reste à vérifier. [Sources DOMPurify](https://github.com/cure53/DOMPurify/tree/3.2.4) |
| Stimulus et Stimulus Webpack Helpers | 3.2.2 et 1.0.1, MIT | Conserver les textes MIT et mentions des deux paquets verrouillés. [Stimulus](https://github.com/hotwired/stimulus) · [Helpers](https://github.com/hotwired/stimulus-webpack-helpers) |
| Turbo | 8.0.13, MIT | Conserver le texte MIT et les mentions du paquet verrouillé. [Sources](https://github.com/hotwired/turbo) |
| Symfony UX Live Component | 2.36.2 côté npm, MIT | Conserver le texte MIT et les mentions du paquet verrouillé. Le module navigateur et le paquet PHP sont à inventorier séparément. [Sources](https://github.com/symfony/ux) |
| Glide, Flatpickr et core-js | 3.7.1, 4.6.13 et 3.44.0, MIT | Conserver les textes et attributions des paquets verrouillés. [Glide](https://github.com/glidejs/glide) · [Flatpickr](https://github.com/flatpickr/flatpickr) · [core-js](https://github.com/zloirock/core-js) |
| Glide, Flatpickr, Marked et polices chargés depuis un CDN | Glide et Flatpickr non épinglés, Marked 3.0.0, MIT. Karla, Montserrat et Montserrat Alternates, OFL-1.1. | Identifier les octets et révisions réellement servis. En cas de copie locale, conserver les licences et mentions exactes, notamment les attributions tierces de Marked et les notices OFL des polices. [Marked](https://github.com/markedjs/marked/tree/v3.0.0) · [Google Fonts](https://github.com/google/fonts) |
| Pack français TinyMCE | URL historique TinyMCE 6, révision et licence à vérifier | Rattacher le fichier servi à son dépôt source et à ses conditions avant inclusion. [Packs communautaires](https://www.tiny.cloud/get-tiny/language-packages/) |
| TinyMCE historique | 5.9.2, famille LGPL selon le relevé précédent | Vérifier le texte exact et les notices de chaque ressource si la distribution est confirmée. La copie locale historique ne prouve pas sa présence en préproduction. |

Pour la migration envisagée vers TinyMCE **8.11.0**, conserver les notices du
paquet et du monorepo correspondants, celles de **DOMPurify 3.4.17**
(`MPL-2.0 OR Apache-2.0`) et celles du pack français `fr-FR` retenu. La
documentation TinyMCE prévoit une option GPL-2.0-or-later. Le lien entre le tag
source et le paquet compilé reste à démontrer. [Licence TinyMCE](https://www.tiny.cloud/docs/tinymce/latest/license-key/) · [DOMPurify 3.4.17](https://github.com/cure53/DOMPurify/tree/3.4.17)

## Serveur et outillage

- **Serveur PHP.** Le `composer.lock` applicatif identifie les versions, les
  révisions et les licences déclarées de Symfony, Twig, Doctrine et des autres
  bibliothèques. Conserver les textes originaux MIT/BSD et leurs attributions
  pour les paquets concernés. Le lot 4.2 a relevé pour getID3 1.9.26 plusieurs
  options amont, dont GPL, LGPL et MPL. Utiliser les notices de la révision
  exacte et documenter l’option retenue. L’Adminer 4.8.1 présent sous `public/`
  offre Apache-2.0 ou GPL-2.0-only selon le relevé précédent. Vérifier sa copie
  dans l’image et conserver les mentions de l’option applicable.
- **Construction et développement.** Le build utilise Node 24, Yarn Classic
  1.22.22, Encore, Webpack, Babel et Composer 2. Les verrous documentent les
  versions résolues. Pour la distribution, distinguer les outils utilisés à
  la compilation des modules effectivement incorporés. Le relevé du lot 4.2
  identifie aussi des binaires Mailpit 1.19.0 et leur licence MIT sous `bin/`.
  Vérifier la présence de ces binaires et leurs notices transitives dans l’image.
- **Image OCI.** Le Dockerfile prévoit PHP 8.3.36, Apache, des paquets système,
  les dépendances Composer de production et le résultat Encore. Associer à
  chaque digest l’inventaire des paquets et des fichiers livrés, leurs textes de
  licence et les sources et correctifs correspondants lorsque requis. Les
  étapes Node et Composer servent au build et doivent être distinguées du
  contenu effectivement copié dans l’image finale.

Les noms de titulaires et mentions non transcrits ici doivent être repris
verbatim depuis les fichiers de licence des révisions exactes. L’inventaire et
les liens servent à préparer l’offre de sources et ses notices.
