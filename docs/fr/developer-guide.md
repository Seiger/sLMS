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

La migration unique `2026_12_03_000001_create_s_lms_schema.php` définit le schéma et met à jour les installations existantes. Exécutez les migrations du paquet après Composer. Le nouveau nom permet la mise à jour des installations ayant déjà appliqué la précédente.

`Module.assessment_enabled` est un booléen valant false par défaut. La mise à jour active les modules avec un test enregistré, laisse les autres désactivés puis supprime `kind`. Une nouvelle exécution conserve le réglage enregistré. Désactiver ne supprime aucune donnée de test. L’éditeur de questions, CourseWorkspace et AssessmentAccess contrôlent ce réglage pour toutes les actions des apprenants. `Lesson.video_url` est une URL HTTP(S) facultative ; `duration_seconds` contient des secondes entières ; `attachments` est une liste JSON `{title, path}` ; `details` contient notamment `image` et `list_image`. Le formulaire affiche `min:ss` ; `content` reste la description HTML.

`LessonMediaUpgrade` extrait les blocs médias isolés et non ambigus. Les contenus mixtes restent intacts. `details.legacy_content` conserve les octets HTML initiaux ; `legacy_content_sha256` conserve leur empreinte ; `media_version = 1` évite une seconde conversion. Les champs structurés existants sont prioritaires. Verrouillage par ligne, sans changement des ID, ordre, horodatages, questions ou tentatives. Un retour de migration sur une ancienne structure conserve tables et sauvegardes. Traitez le HTML sauvegardé correctement avant affichage.

CourseWorkspace vérifie les appartenances et droits. La navigation entre sections et langues partage le contrôle des modifications. Les pièces jointes utilisent la vue de champ prise en charge, le navigateur de fichiers et les méthodes de liste Evo UI. Gardez les données du projet hors du paquet.

`php tests/structured-media.php` utilise les dépendances du paquet et PDO SQLite, uniquement avec une base temporaire en mémoire.

```sh
# core/
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Dimensions des grands espaces de travail

La structure du cours, les espacements, les icônes et les limites de largeur des autres formulaires utilisent le jeton partagé Evo UI. En Full HD, la structure reste large de 320 px ; dans un grand espace, elle atteint environ 427 px. En 4K avec mise à l’échelle système/navigateur, la largeur effective de l’iframe détermine les dimensions. La navigation étroite et la protection des modifications non enregistrées restent identiques.

`--evo-ui-desktop-unit` est un jeton de longueur partagé, de 1 px à 1.333333 px. Avec `calc(320 * var(--evo-ui-desktop-unit, 1px))`, une barre latérale passe de 320 à environ 427 px. Gardez les seuils des media queries en pixels CSS ; ce jeton ne doit pas y être utilisé. N’ajoutez pas de zoom/transform supplémentaire dans le module.

## Section active

Les onglets internes (`.evo-ui-form-tab.is-active`) utilisent l’accent principal du thème pour le texte, l’icône et le soulignement. Indiquez la section courante avec `aria-current="page"` ; après la navigation, seul l’élément sélectionné doit conserver cet attribut.

## Images dans la liste des cours

L’image provient de `details.general.image` et est transmise via `cover.src` et `cover.alt` à la cellule standard Evo UI `image`. Les chemins relatifs utilisent l’URL de base du site, y compris les installations en sous-répertoire ; les URL HTTP(S) et les chemins relatifs à la racine sont conservés. Les chemins vides ou non pris en charge utilisent l’espace réservé standard. Aucun JavaScript d’aperçu propre au module n’est nécessaire.

## Structure compacte du cours

Les icônes utilisent le mécanisme standard `data-evo-dnd-handle` d’Evo UI sans `reorder-rail`. Le menu local se trouve dans `views/workspace/outline-menu.blade.php`. La navigation utilise `go()` et sa protection des modifications non enregistrées ; le tri utilise `sortOutline()` et `moveOutline()`. Le menu reste dans la fenêtre et se ferme lors d’un clic extérieur, d’un défilement ou d’un redimensionnement. Le serveur vérifie les droits, le cours et le module parent. Vérifications : `node tests/outline-menu.js` et `php tests/structured-media.php`.

## Modifications non enregistrées et largeur des leçons

Ouvrir une leçon sans la modifier ne demande aucune confirmation de navigation. En cas de modification, une ligne compacte au-dessus de l’éditeur droit propose d’enregistrer, d’abandonner ou de rester. Le formulaire de leçon occupe toute la zone droite en Full HD et en 4K ; la structure du cours reste à gauche.

L’adaptateur conserve le texte original et la sérialisation HTML initiale de chaque instance TinyMCE. Le formatage automatique à l’ouverture n’est pas une modification. Les événements `input`, `change`, `Undo`, `Redo` et `SetContent` synchronisent le contenu ; la remise à zéro de `isDirty()` par TinyMCE `save()` ne rétablit jamais l’ancien texte. Les champs ordinaires se synchronisent à la saisie sans attendre blur. Vérifications : `node tests/editor-dirty.js` et `php tests/structured-media.php`, sans base de données du projet.

La zone droite commence par le titre ou le formulaire de l’élément sélectionné. Elle ne comporte pas de ligne de fil d’Ariane au-dessus ; utilisez la structure du cours pour naviguer entre les modules, les leçons et les tests.

## Modification dans la liste et formateurs

`Module::trainers()` renvoie les profils `ModuleTrainer` ordonnés. `TrainersTableData` vérifie les droits, le module parent, les champs et les chemins d’image. Les profils appartiennent à un module ; aucun catalogue global ni lien avec les utilisateurs du gestionnaire n’est créé.

`lesson-inline` utilise le fournisseur existant avec `modalData` complet et une liste réduite de champs. Une seule forme active est rendue. `enable-test`, `disable-test` et `remove-trainer` passent par la protection des modifications et la vérification du cours. Seul le module sélectionné charge les métadonnées des leçons, les pièces jointes et les formateurs.

La migration unique `2026_12_03_000001_create_s_lms_schema.php` ajoute les formateurs aux installations existantes. Exécutez les migrations après le déploiement ; avec une carte de classes autoritaire, lancez d’abord `composer dump-autoload --classmap-authoritative` dans `core`. L’ajout des formateurs reste indisponible avant la migration. Aucune donnée de projet n’est importée.

`php tests/structured-media.php` inclut `tests/module-workspace.php` et vérifie CRUD, isolation des cours, modifications rapides, conservation des médias et tentatives, droits et rendu Blade réel avec SQLite temporaire. JS : `node tests/outline-menu.js` et `node tests/editor-dirty.js`.

La disposition `module-overview` ne limite pas la largeur : `width: 100%; max-width: none`. Les métadonnées multimédias figurent dans la colonne du titre. L’état de publication utilise les attributs localisés `aria-label` et `title`. Les boutons du titre et de modification partagent la transition protégée `go()`. L’éditeur rapide occupe la largeur de la ligne.

Le titre développé est enregistré dans `Lesson.details.longtitle`, sans modification du schéma. Une chaîne vide permet de le supprimer ; si un ancien client omet le champ, sa valeur est conservée. Les autres métadonnées sont préservées. Les tests figurent dans `tests/module-workspace.php`.

L’état réactif actualise `window.documentDirty` et la classe `changed` du seul onglet associé à son iframe `evo-tab-page-*`, même sans écouteur `evo:saved`. Après `slms-workspace-saved`, l’adaptateur attend les mises à jour du DOM et efface les anciens marqueurs uniquement sans modification plus récente ni autre formulaire modifié dans l’iframe. `evo:saved` reste émis pour compatibilité. La protection native de fermeture n’est ajoutée que si elle manque ; l’observateur et cette protection sont retirés à la fermeture de l’espace de travail.

## Choix de l’éditeur de leçon

`Lesson.details.content_editor` enregistre le nom de l’éditeur avec la leçon, sans nouvelle migration. `CourseWorkspace` vérifie les éditeurs disponibles via Evo UI : choix enregistré, puis éditeur système actuel, puis premier éditeur disponible ou `none`. Le sélecteur affiche le choix effectif. L’enregistrement remplace un nom devenu indisponible ; les anciens clients omettant ce champ conservent sa valeur enregistrée.

Le champ `content` utilise la vue personnalisée prise en charge `workspace.rich-editor`. Avant `selectModalEditor()`, l’adaptateur synchronise le texte ; le serveur vérifie le droit d’écriture, le cours et le champ actif. Une révision de la clé du formulaire et `id_suffix` imposent le remplacement du bloc hors de `wire:ignore`. L’ancienne instance TinyMCE ou dTuiEditor est supprimée, puis la nouvelle reçoit le texte actuel. Le choix reste non enregistré jusqu’à l’enregistrement réussi de la leçon. L’adaptateur lit le contenu et les événements des deux éditeurs et conserve la racine pour les rappels asynchrones après remplacement du formulaire. Vérifications : `tests/editor-selection.php` via `php tests/structured-media.php`, et `node tests/editor-dirty.js`.

Pour tester un dépôt du paquet sans ses propres dépendances, définissez `SLMS_TEST_AUTOLOAD` sur le fichier `core/vendor/autoload.php` du site puis lancez `php tests/structured-media.php`. Le test charge explicitement les classes du dépôt testé, vérifie le chemin du modèle et utilise une base SQLite temporaire, sans connexion à la base du site.
