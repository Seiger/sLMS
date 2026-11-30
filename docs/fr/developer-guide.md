---
id: developer-guide
title: "Guide de développement"
sidebar_position: 5
---

# Guide de développement

`Seiger\sLMS\sLMSServiceProvider` enregistre les migrations et le module du gestionnaire. Le panneau `slms.module-panel` utilise les composants Evo UI. Le préréglage `slms.courses` définit le tableau et le formulaire des cours.

Les traductions du paquet se trouvent dans `lang/<locale>/global.php`. Mettez à jour ces pages au fil des changements et vérifiez le paquet sous PHP 8.4, 8.5 et 8.6.

## Accès des apprenants

La route `slms.assessment.entry` reçoit l’identifiant du module dans le paramètre `module`. Le paquet vérifie la session web Evo et exige un cours et un module publiés. Pour ajouter des règles d’accès, liez votre implémentation de `Seiger\sLMS\Support\AssessmentAccess` dans le conteneur. `slms.attempts.pass_percent` accepte un entier de 0 à 100 et s’applique aux nouvelles versions du test.

L’identifiant du cours, le contexte parent, le type de sélection, l’identifiant du contenu et l’état initial du formulaire sont protégés par `#[Locked]`. Le serveur vérifie l’appartenance au cours. La lecture donne accès à la structure, aux questions et au nombre de réponses. Le corrigé nécessite le droit d’écriture.

## Espace de travail du cours

`slms.course-workspace` utilise `CourseWorkspace`, qui étend `EvoUI\Livewire\ModuleTable`. Les champs Evo UI sont affichés à côté de la structure. L’enregistrement est confié à `CoursesTableData`, `CurriculumTableData` et `AssessmentTableData`. La validation des réponses, les révisions et les instantanés des tentatives conservent leurs services existants.


Avec une carte de classes Composer autoritaire, exécutez `composer dump-autoload --classmap-authoritative` dans `core` après l’ajout de la classe.

## Médias structurés (0.2.0)

La migration unique `2026_11_22_000004_create_s_lms_schema.php` définit le schéma et met à jour les installations existantes. Exécutez les migrations du paquet après Composer. Le nouveau nom permet la mise à jour des installations ayant déjà appliqué la précédente.

`Module.kind` vaut `module` ou `introduction` (sans nouvelles questions). `Lesson.video_url` est une URL HTTP(S) facultative ; `duration_seconds` contient des secondes entières ; `attachments` est une liste JSON `{title, path}` ; `details` contient notamment `image` et `list_image`. Le formulaire affiche `min:ss` ; `content` reste la description HTML.

`LessonMediaUpgrade` extrait les blocs médias isolés et non ambigus. Les contenus mixtes restent intacts. `details.legacy_content` conserve les octets HTML initiaux ; `legacy_content_sha256` conserve leur empreinte ; `media_version = 1` évite une seconde conversion. Les champs structurés existants sont prioritaires. Verrouillage par ligne, sans changement des ID, ordre, horodatages, questions ou tentatives. Un retour de migration sur une ancienne structure conserve tables et sauvegardes. Traitez le HTML sauvegardé correctement avant affichage.

CourseWorkspace vérifie les appartenances et droits. La navigation entre sections et langues partage le contrôle des modifications. Les pièces jointes utilisent la vue de champ prise en charge, le navigateur de fichiers et les méthodes de liste Evo UI. Gardez les données du projet hors du paquet.

`php tests/structured-media.php` utilise les dépendances du paquet et PDO SQLite, uniquement avec une base temporaire en mémoire.

```sh
# core/
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Dimensions des grands espaces de travail

La structure du cours, les espacements, les icônes et la largeur maximale du formulaire utilisent le jeton partagé Evo UI. En Full HD, la structure reste large de 320 px ; dans un grand espace, elle atteint environ 427 px. En 4K avec mise à l’échelle système/navigateur, la largeur effective de l’iframe détermine les dimensions. La navigation étroite et la protection des modifications non enregistrées restent identiques.

`--evo-ui-desktop-unit` est un jeton de longueur partagé, de 1 px à 1.333333 px. Avec `calc(320 * var(--evo-ui-desktop-unit, 1px))`, une barre latérale passe de 320 à environ 427 px. Gardez les seuils des media queries en pixels CSS ; ce jeton ne doit pas y être utilisé. N’ajoutez pas de zoom/transform supplémentaire dans le module.

## Section active

Les onglets internes (`.evo-ui-form-tab.is-active`) utilisent l’accent principal du thème pour le texte, l’icône et le soulignement. Indiquez la section courante avec `aria-current="page"` ; après la navigation, seul l’élément sélectionné doit conserver cet attribut.

## Images dans la liste des cours

L’image provient de `details.general.image` et est transmise via `cover.src` et `cover.alt` à la cellule standard Evo UI `image`. Les chemins relatifs utilisent l’URL de base du site, y compris les installations en sous-répertoire ; les URL HTTP(S) et les chemins relatifs à la racine sont conservés. Les chemins vides ou non pris en charge utilisent l’espace réservé standard. Aucun JavaScript d’aperçu propre au module n’est nécessaire.

## Structure compacte du cours

Les icônes utilisent le mécanisme standard `data-evo-dnd-handle` d’Evo UI sans `reorder-rail`. Le menu local se trouve dans `views/workspace/outline-menu.blade.php`. La navigation utilise `go()` et sa protection des modifications non enregistrées ; le tri utilise `sortOutline()` et `moveOutline()`. Le menu reste dans la fenêtre et se ferme lors d’un clic extérieur, d’un défilement ou d’un redimensionnement. Le serveur vérifie les droits, le cours et le module parent. Vérifications : `node tests/outline-menu.js` et `php tests/structured-media.php`.
