---
id: reference
title: "Référence"
sidebar_position: 6
---

# Référence

Le catalogue comporte trois niveaux. Un `Course` (`s_lms_courses`) contient des `Module` (`s_lms_modules`), qui contiennent des `Lesson` (`s_lms_lessons`). Les modules et les leçons sont ordonnés par position et par ID.

Les cours ont un champ `position` modifiable (à partir de 0). Le catalogue est trié par position, puis par ID. L’ordre peut être modifié dans les paramètres du cours, avec les flèches ou en déplaçant une ligne. Les nouveaux cours sont ajoutés à la fin par défaut. La migration attribue des positions dans l’ordre des ID sans modifier le contenu ni les horodatages ; les exécutions suivantes conservent les positions enregistrées.

Le titre est obligatoire. Le slug est unique parmi les cours et contient des lettres latines minuscules, des chiffres et des traits d’union entre les mots. Un nouveau cours est un brouillon par défaut.

L’éditeur stocke les paramètres généraux et de certificat, le contenu, les notifications et le SEO dans `s_lms_courses.details`. Les clés de langue sont `uk` et `en`. La colonne `resource_id` conserve les associations existantes ; le formulaire ne l’affiche pas et ne la modifie pas.

Le slug d’un module est unique dans son cours et celui d’une leçon dans son module. Le réordonnancement préserve les identifiants et les liens de parenté.

Chaque module peut avoir un test modifiable `Assessment` (`s_lms_assessments`). Le premier enregistrement d’une question crée le test. Les questions (`AssessmentQuestion`, `s_lms_assessment_questions`) et les choix (`AssessmentOption`, `s_lms_assessment_options`) conservent leur ordre. Chaque choix indique s’il constitue une bonne réponse.

`AssessmentVersion` (`s_lms_assessment_versions`) conserve les questions, les choix, le corrigé et le seuil de réussite. `AssessmentAttempt` (`s_lms_assessment_attempts`) enregistre l’utilisateur web, les réponses, l’heure de soumission et le score. Une question vaut un point si les choix sélectionnés correspondent exactement aux bonnes réponses. Le pourcentage est arrondi à l’entier supérieur. Le seuil par défaut est de 70 %.

## Modification dans la liste et formateurs

`s_lms_module_trainers` : `module_id`, `name`, champs nullable `role`, `description`, `image`, `position`, horodatages. Un module possède 0..N profils et 0..1 test. Retirer un profil ne supprime aucun fichier ni utilisateur.

## Supports du cours

Dans Paramètres du cours → Supports du cours, ajoutez les fichiers communs une seule fois pour toutes les leçons. La liste ordonnée `{title, path}` est enregistrée dans `s_lms_courses.details.attachments`. Les fichiers propres à une leçon restent dans `s_lms_lessons.attachments`. `$course->materials()` renvoie les fichiers communs ; `$lesson->materials()` combine les deux listes et élimine les URL en double après résolution par rapport à l’URL de base du site. Les fichiers du cours apparaissent en premier. Les pièces jointes existantes ne sont pas déplacées automatiquement. Supprimer une entrée ne supprime pas le fichier du disque. Aucune nouvelle migration n’est nécessaire.
