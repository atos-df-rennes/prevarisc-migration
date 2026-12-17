# Documentation technique — Prevarisc

## Index

Les versions déclarées par l'application sont **PHP 8.5** et **Symfony 7.4**.

### Architecture et dossiers

- [Architecture JavaScript modulaire](dossier/ARCHITECTURE_JS_MODULAIRE.md) — architecture JavaScript pour l'édition des dossiers
- [Édition des dossiers](dossier/edition-dossiers.md) — architecture, services, validations et JavaScript
- [Formulaires personnalisés](dossier/FORMULAIRES_PERSONNALISES.md) — architecture et fonctionnement des formulaires métier configurables
- [Migration de l'affichage des dossiers](dossier/migration-affichage-dossiers.md) — services, entités et templates
- [Constantes métier](CONSTANTES_METIER.md) — natures, genres, types et statuts
- [Notifications toast](TOAST_NOTIFICATIONS.md) — système de notifications
- [Adresse de rattachement des dossiers](adr/0001-adresse-rattachement-dossiers.md) — décision et compromis de performance pour la recherche géographique

### Génération de documents

- [Caractères spéciaux dans les templates ODT](generation_documents/CARACTERES_SPECIAUX_ODT.md) — anomalie de rendu des champs personnalisés

### Tests et intégration continue

- [Intégration continue](integration-continue.md) — contrôles GitHub Actions, environnement et caches
- [Tests comparatifs Legacy / Symfony](tests/SYSTEME_TESTS_COMPARAISON.md) — système de tests de comparaison
- [Tests fonctionnels de l'affichage](tests/TESTS_FONCTIONNELS_AFFICHAGE.md)

### Écarts de migration

- [Génération des documents de commission](migration/ecarts/generation-documents-commission.md) — rapport des écarts entre Legacy et Symfony
- [Ajout d'un établissement](migration/ecarts/ajout-etablissement.md) — rapport des écarts entre Legacy et Symfony
- [Suppression d'une date de commission](migration/ecarts/suppression-date-commission.md) — conservation historique du dossier et de sa date de visite
- [Libellé d'une date de commission](migration/ecarts/libelle-date-commission.md) — rattachement des dossiers et question métier sur l'affichage des établissements

### Guides et configuration

- [Affichage des dossiers](../guide/affichage-dossiers.md) — guide utilisateur
- [Configuration du datastore](datastore_configuration.md) — configuration Redis / APCu

### Améliorations futures

- [Cinq pistes de refactorisation incrémentale](refactor/PISTES-REFACTORISATION.md) — propositions ciblées pour la maintenabilité et les tests
- [Plan de montée de version Doctrine](suggestions/PLAN-MONTEE-VERSION-DOCTRINE.md) — chantier différé, cible 3.2
- [Suggestions pour l'affichage des dossiers](suggestions/SUGGESTIONS_AMELIORATION_AFFICHAGE_DOSSIER.md)
- [Suggestions pour l'édition des dossiers](suggestions/SUGGESTIONS_AMELIORATION_EDITION_DOSSIER.md)

### Références Legacy

- [ACL](legacy/ACL.md) — documentation de référence du système ACL Legacy

---

**Dernière mise à jour :** 17 décembre 2026
**PHP :** 8.5
**Symfony :** 7.4
