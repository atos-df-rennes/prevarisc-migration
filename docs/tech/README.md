# Documentation Technique - Prevarisc Migration

## 📚 Index de la documentation

Cette documentation reflète l'**état actuel** du code migré vers Symfony 4.4.

### 🏗️ Architecture

- **[ARCHITECTURE_JS_MODULAIRE.md](dossier/ARCHITECTURE_JS_MODULAIRE.md)** - Architecture JavaScript modulaire pour l'édition des dossiers
- **[CONSTANTES_METIER.md](CONSTANTES_METIER.md)** - Constantes métier (natures, genres, types, statuts)
- **[TOAST_NOTIFICATIONS.md](TOAST_NOTIFICATIONS.md)** - Système de notifications toast
- **[Adresse de rattachement des dossiers](adr/0001-adresse-rattachement-dossiers.md)** - Décision et compromis de performance pour la recherche géographique

### 📖 Guides fonctionnels

- **[edition-dossiers.md](dossier/edition-dossiers.md)** - Documentation complète de l'édition des dossiers (architecture, services, validations, JavaScript)
- **[migration-affichage-dossiers.md](dossier/migration-affichage-dossiers.md)** - Documentation de l'affichage des dossiers (services, entités, templates)
- **[affichage-dossiers.md](../guide/affichage-dossiers.md)** - Guide utilisateur pour l'affichage des dossiers

### 🧪 Tests

- **[integration-continue.md](integration-continue.md)** - CI GitHub Actions : contrôles, environnement et caches
- **[SYSTEME_TESTS_COMPARAISON.md](tests/SYSTEME_TESTS_COMPARAISON.md)** - Système de tests comparatifs Legacy vs Symfony
- **[TESTS_FONCTIONNELS_AFFICHAGE.md](tests/TESTS_FONCTIONNELS_AFFICHAGE.md)** - Tests fonctionnels pour l'affichage

### 💡 Améliorations futures

- **[SUGGESTIONS_AMELIORATION_AFFICHAGE_DOSSIER.md](suggestions/SUGGESTIONS_AMELIORATION_AFFICHAGE_DOSSIER.md)** - Propositions d'optimisation affichage
- **[SUGGESTIONS_AMELIORATION_EDITION_DOSSIER.md](suggestions/SUGGESTIONS_AMELIORATION_EDITION_DOSSIER.md)** - Propositions d'optimisation édition

### 🔧 Configuration

- **[datastore_configuration.md](datastore_configuration.md)** - Configuration Datastore (Redis/APCu)

### 📚 Legacy

- **[ACL.md](legacy/ACL.md)** - Documentation du système ACL legacy (référence)
- **[MAPPING_LEGACY_REFERENCE.md](migration/MAPPING_LEGACY_REFERENCE.md)** - Mapping Zend → Symfony (référence)

---

## 📝 Conventions

- **README.md** : Index et navigation
- **ARCHITECTURE_*.md** : Documentation d'architecture technique
- **GUIDE_*.md** : Guides pratiques
- **SUGGESTIONS_*.md** : Propositions d'amélioration
- **TESTS_*.md** : Documentation des tests

---

**Dernière mise à jour :** 10 février 2026  
**Version Symfony :** 4.4 LTS  
**PHP :** 7.1.33
