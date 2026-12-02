---
id: user-guide
title: "Gérer les cours"
sidebar_position: 3
---

# Gérer les cours

La **Vue d’ensemble** affiche le nombre de cours, de modules et de leçons, la part des cours publiés et des brouillons, ainsi que le nombre de cours créés aujourd’hui, au cours des 7 et des 30 derniers jours. Les deux périodes incluent aujourd’hui.

Dans **Cours**, recherchez par titre ou slug, filtrez par publication et choisissez la vue tableau ou liste. Cliquez sur un cours pour ouvrir son espace de travail. La seule action de ligne, **Modifier**, ouvre **Paramètres du cours**. La création ouvre le programme du cours.

Saisissez un titre dans **Général**. Le slug d’un nouveau cours est généré à partir du titre et peut être modifié dans **SEO**. Renommer un cours déjà enregistré ne change pas son slug.

Dans **UA** et **EN**, modifiez les titres et les résumés, puis ajoutez et réorganisez les blocs d’en-tête, de vidéo et de thèmes. Les paramètres du certificat et les modèles de notification ont leurs propres onglets. L’éditeur les enregistre ; la délivrance des certificats et l’envoi des notifications nécessitent des intégrations distinctes. Publiez le cours dans **Publication**.

## Modules et leçons

Dans **Programme du cours**, la structure reste à gauche et l’éditeur de l’élément sélectionné apparaît à droite. Sélectionnez un module pour modifier son titre, sa description et sa publication. Le bouton plus au-dessus de la structure crée un module. L’éditeur propose **Ajouter une leçon** et **Test du module**.

Sélectionnez une leçon pour modifier son contenu avec l’éditeur Evo configuré. Les nouveaux modules et leçons sont des brouillons. L’enregistrement laisse l’élément ouvert.

Glissez les modules par leur icône de dossier et les leçons par leur icône de document, ou utilisez les commandes haut/bas du menu contextuel. L’ordre est enregistré immédiatement. Les modules restent dans le cours et les leçons dans leur module. Chaque module peut avoir un test, affiché après les leçons.

Avant de changer d’élément, d’ouvrir les paramètres ou la liste des cours, vous pouvez enregistrer ou abandonner les modifications, ou annuler la navigation. **Paramètres du cours** contient les champs du cours, les traductions, le certificat, les notifications et le SEO.

## Test du module

Sélectionnez **Test** sous le module pour afficher ses questions à droite. **Créer une question** et le crayon ouvrent l’éditeur dans la même zone. **Retour aux questions du test** réaffiche la liste.

Saisissez la question et au moins deux choix de réponse. Cochez **Bonne réponse** pour chaque choix correct. Vous pouvez ajouter, retirer et déplacer les choix dans le formulaire. Enregistrez la question pour appliquer les modifications.

Avec un accès en lecture seule, les gestionnaires voient les questions et le nombre de choix. La modification et la consultation du corrigé nécessitent l’autorisation d’écriture.

## Passer un test de module

Un utilisateur web Evo ouvre le test d’un module publié à l’adresse `/slms/modules/{module}/test`. Sélectionnez **Commencer ou reprendre le test** pour poursuivre une tentative en cours.

Sélectionnez une ou plusieurs réponses par question. **Enregistrer le brouillon** conserve vos choix. **Soumettre le test** clôt la tentative et affiche le score. Vous pouvez ensuite commencer une nouvelle tentative.

## Éditeur du programme

L’espace de travail utilise la largeur disponible du gestionnaire : structure à gauche, élément sélectionné à droite. Tous les modules ont le même type. Glissez les modules par leur icône de dossier et les leçons par leur icône de document, ou utilisez les commandes haut/bas du menu contextuel.

Le module affiche les leçons, leur durée et leur état de publication. Les paramètres du module regroupent titre, description et réglage du test. Une leçon possède des champs séparés pour vidéo, durée, contenu enrichi et pièces jointes. La durée accepte des minutes (`22`, `9,5`) ou `min:ss` (`22:00`). Une pièce jointe contient un titre et un fichier choisi avec le navigateur Evo UI, ou une URL HTTP(S). Son retrait supprime la référence, pas le fichier. Les images et l’alias se trouvent dans Paramètres supplémentaires.

Le test ouvre la première question. Utilisez le sélecteur, les boutons précédente/suivante ou Toutes les questions. L’enregistrement concerne l’élément courant. Une navigation avec des modifications propose enregistrer, abandonner ou rester.

Les paramètres du cours comprennent Général, Page du cours, Certificat, Notifications, SEO et Publication. Page, Notifications et SEO proposent UA/EN à l’intérieur de la section. Sur petit écran, un bouton ouvre la navigation.

## Dimensions des grands espaces de travail

La structure du cours, les espacements, les icônes et les limites de largeur des autres formulaires utilisent le jeton partagé Evo UI. En Full HD, la structure reste large de 320 px ; dans un grand espace, elle atteint environ 427 px. En 4K avec mise à l’échelle système/navigateur, la largeur effective de l’iframe détermine les dimensions. La navigation étroite et la protection des modifications non enregistrées restent identiques.

## Images dans la liste des cours

Les vues tableau et liste affichent l’image principale définie dans les paramètres généraux du cours. Dans le tableau, survolez la miniature pour afficher un grand aperçu, comme dans sArticles. L’aperçu disparaît lorsque le pointeur quitte l’image. Une icône apparaît en l’absence d’image.

## Structure compacte du cours

L’imbrication est indiquée par un retrait sans ligne verticale, comme dans l’arborescence native d’Evolution.

Les modules et tests affichent le titre et le compteur sur une seule ligne. La durée des leçons apparaît à droite ; les titres longs passent à la ligne. Le titre complet d’un module tronqué est disponible dans l’infobulle. La structure et le menu des paramètres utilisent des espacements compacts sans modifier la taille du texte.

L’arborescence ne comporte plus de flèches ni de poignée de tri séparées. Glissez les modules par leur icône de dossier et les leçons par leur icône de document. Les modules restent dans leur cours, les leçons dans leur module ; le test conserve sa place. Le menu contextuel s’ouvre par clic droit, clic sur l’icône, Shift+F10 ou touche de menu contextuel. Pour un module : paramètres, ajout de leçon, test (si activé) et déplacement haut/bas. Pour une leçon : modification et déplacement. Pour un test : modification. En lecture seule, seule l’ouverture est disponible. Les flèches, Home/End et Escape sont pris en charge ; le focus revient à l’arborescence.

## Test de module facultatif

Tous les modules ont le même type. Cochez Activer le test dans les paramètres du module pour ajouter un test. Les nouveaux modules démarrent sans test. Après enregistrement, le test activé apparaît dans la structure et le menu contextuel. La désactivation le masque et bloque les apprenants, tout en conservant questions, réponses et tentatives ; la réactivation les rend disponibles.

## Modifications non enregistrées et largeur des leçons

Ouvrir une leçon sans la modifier ne demande aucune confirmation de navigation. En cas de modification, une ligne compacte au-dessus de l’éditeur droit propose d’enregistrer, d’abandonner ou de rester. Le formulaire de leçon occupe toute la zone droite en Full HD et en 4K ; la structure du cours reste à gauche.

La zone droite commence par le titre ou le formulaire de l’élément sélectionné. Elle ne comporte pas de ligne de fil d’Ariane au-dessus ; utilisez la structure du cours pour naviguer entre les modules, les leçons et les tests.

## Modification dans la liste et formateurs

Ouvrez un module puis sélectionnez une leçon pour déplier ses titres, son image principale, son URL vidéo, sa durée et sa publication dans la ligne. Un aperçu compact apparaît à droite des titres, ou au-dessus sur un écran étroit. L’aperçu ouvre le choix de fichier ; la croix retire l’image de la leçon en conservant le fichier sur le disque. L’enregistrement laisse la ligne ouverte. Éditeur complet donne accès à la description et aux pièces jointes ; les modifications rapides conservent les champs masqués. Quitter une ligne modifiée propose d’enregistrer, d’abandonner ou d’annuler.

Ajouter propose un formateur, une leçon ou un test. Un module peut avoir zéro, un ou plusieurs formateurs. Le profil contient nom, fonction ou légende, photo et description. Sélectionnez le nom pour modifier ; Retirer du module demande confirmation et retire uniquement ce profil. Comptes et fichiers sont conservés.

Un module accepte un test facultatif. L’ajout est désactivé quand il est actif. Le désactiver masque le test et bloque les apprenants en conservant questions, options et tentatives. L’ajouter à nouveau le réactive. Aucun bloc vide n’apparaît pour des formateurs ou un test absents.

La vue du module utilise des lignes compactes sur toute la largeur disponible du panneau droit. Le numéro, le titre avec les liens multimédias, la durée, l’icône d’état et le bouton de modification occupent des colonnes alignées. L’état dispose d’une infobulle textuelle. Le titre ou le bouton de modification ouvre le formulaire dans la ligne.

Les éditeurs rapide et complet utilisent le libellé « Titre » pour le champ principal. Le champ facultatif « Titre développé », limité à 255 caractères, le suit. Il est enregistré séparément et ne remplace pas le titre dans la structure du cours. Les libellés restent au-dessus des champs.

Le sélecteur d’éditeur se trouve à droite du libellé du contenu de la leçon. Le changement initialise l’éditeur choisi en conservant le texte actuel. Le choix est mémorisé pour cette leçon après un enregistrement réussi ; une erreur de validation ne modifie pas le choix enregistré. Si l’éditeur devient indisponible, l’éditeur système actuel est utilisé et son nom apparaît dans le sélecteur. Sans éditeur disponible, une zone de texte simple reste utilisable.

Laissez le pointeur sur l’image pendant une demi-seconde pour afficher un aperçu agrandi sans modifier la disposition du formulaire. Il se ferme lorsque le pointeur quitte l’image, lors du défilement, du redimensionnement de la fenêtre ou avec Échap. Le focus clavier l’ouvre immédiatement.
