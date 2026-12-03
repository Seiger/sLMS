---
id: configuration
title: "Configuration"
sidebar_position: 4
---

# Configuration

sLMS utilise la langue et le thème du gestionnaire Evo. Le paquet fournit les traductions `uk`, `en`, `de`, `fr`, `pl` et `ru`.

Le groupe de rôles Paquets Seiger propose `slms` (accès à sLMS) et `slms_settings` (configurer sLMS). L’administrateur conserve l’accès ; les autres rôles nécessitent une attribution explicite. `exec_module` et l’ACL du module restent requis ; les modifications nécessitent `save_document`. L’onglet et les actions serveur de configuration exigent aussi `slms_settings`. La migration consolidée enregistre les deux droits et les attribue uniquement au rôle administrateur.

## Liens publics des cours

L’onglet Configuration contient les paramètres communs des liens de cours. Les valeurs par défaut proviennent de `core/vendor/seiger/slms/config/sLMSSettings.php`. Ouvrir le formulaire ou enregistrer des valeurs inchangées ne crée aucun fichier. Le premier enregistrement modifié crée `core/custom/config/seiger/settings/sLMS.php` ; les suivants mettent ce fichier à jour. Le fichier du paquet reste inchangé. Les clés inconnues du formulaire sont conservées et le cache du site est actualisé.

```php
<?php
return [
    'courses' => [
        'base_path' => 'courses',
    ],
];
```

`base_path` est relatif au répertoire du site : `courses`, `/courses/` ou vide pour la racine. Le suffixe provient toujours de `friendly_url_suffix` dans Evolution. La base `courses` avec `.html` donne `/courses/{slug}.html`. Les réglages distincts de ressource de base et de suffixe sont supprimés ; les anciennes clés `base_resource_id` et `suffix` du fichier personnalisé ne modifient plus les liens.

Les titres dans le tableau et la liste ouvrent `$course->link` dans un nouvel onglet. Une base incorrecte ne produit aucun lien actif. La configuration génère les URL ; le site doit fournir la route publique et le modèle du cours. Cette modification ne les crée pas.
