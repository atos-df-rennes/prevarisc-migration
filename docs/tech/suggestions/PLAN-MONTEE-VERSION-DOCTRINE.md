# Plan de montée de version Doctrine

**État :** chantier différé, non commencé. Analyse du 15 décembre 2026 sur `release/3.0` ; les versions verrouillées ont également été vérifiées sur `origin/develop` à cette date.

## Objectif et livraison

Mettre à jour Doctrine sans changement fonctionnel observable ni migration de données non justifiée. Le saut de versions majeures touche la persistance de toute l'application : une livraison en patch est déconseillée malgré l'absence de changement fonctionnel souhaité.

La cible retenue est une livraison en **3.2**, avec une branche `chore/montee-version-doctrine` issue de `develop`. À la reprise, vérifier que ce calendrier et cette base restent pertinents, ainsi que l'état de la branche et du poste de travail avant toute opération Git. Aucune branche de travail n'a encore été créée. Les cascades ultérieures peuvent provoquer des conflits, notamment sur `composer.lock` ; les résoudre selon le Git Flow alors en vigueur.

## État des dépendances lors de l'analyse

| Paquet | Version verrouillée | Dernière stable relevée |
| --- | --- | --- |
| `doctrine/orm` | 2.20.14 | 3.8.0 |
| `doctrine/dbal` | 3.10.7 | 4.6.0 |
| `doctrine/doctrine-bundle` | 2.19.4 | 3.4.2 |
| `doctrine/doctrine-migrations-bundle` | 3.7.1 | 4.0.1 |
| `doctrine/persistence` | 3.4.5 | 4.2.1 |
| `doctrine/collections` | 2.6.0 | 3.1.1 |
| `doctrine/migrations` | 3.10.0 | 3.10.0 |

`composer.json` exige PHP 8.5, Symfony 7.4, ORM `^2.20`, DoctrineBundle `^2.13` et MigrationsBundle `^3.7`. DBAL est transitif. DoctrineBundle 3 exige ORM 3, DBAL 4 et Persistence 4 : ces montées sont liées. La compatibilité réelle de l'ensemble reste à confirmer par la résolution Composer ; Collections 3 n'est pas nécessairement imposé.

**À la reprise :** actualiser les versions stables, leurs prérequis, les guides de migration et le graphe de dépendances sur `develop`. Les numéros ci-dessus ne sont pas une garantie de compatibilité future. La configuration d'exemple indique MariaDB 11.8.8 ; vérifier aussi les versions réellement livrées aux clients.

## Choix retenus

- Préserver les dates mutables existantes au moyen d'adaptateurs DBAL déléguant aux types immuables, approche décrite dans le guide DBAL 4.6. Une migration applicative complète vers `DateTimeImmutable` est différée. Valider leur enregistrement, leurs conversions et leur compatibilité avec les formulaires et les schémas avant de retenir l'implémentation définitive.
- Traiter les dépréciations des sens de tri en chaînes avec `\SortDirection`, dans un commit séparé.
- Activer `use_schema_editor_api` et comparer les différences de schéma avant et après. Ne pas appliquer automatiquement une migration produite par comparaison.
- Documenter les compromis techniques dans un ADR au moment de l'implémentation, après consultation des ADR existants et choix du prochain numéro disponible.

## Plan de reprise

1. **Préparation.** Vérifier les versions et les contraintes Composer sur `develop`, les changements intervenus depuis cette analyse et le Git Flow. Créer la branche de travail depuis la base convenue, sans modifier la branche courante avant autorisation. Relever un état de référence des contrôles, dépréciations et écarts de schéma sur une base de validation adaptée.
2. **Dépendances et configuration.** Mettre à jour les contraintes Doctrine et le lock avec Composer, en limitant les mises à jour annexes. Examiner les recettes Flex. Dans `config/packages/doctrine.php` et `config/packages/prod/doctrine.php`, adapter les options supprimées par DoctrineBundle 3 : `use_savepoints`, `report_fields_where_declared`, `enable_lazy_ghost_objects` et `auto_generate_proxy_classes`. Activer l'API schema editor et vérifier la configuration générée, notamment `config/reference.php`, si elle est affectée.
3. **Ruptures et persistance.** Examiner l'hydratation des BIGINT, les comparaisons strictes et les consommateurs des requêtes natives. `src/Entity/DossierDocumentConsulte.php` déclare notamment `ID_DOC` en BIGINT mais `$document` en `string` ; vérifier l'effet réel et préserver le contrat des appelants. Contrôler les résolutions d'entités des contrôleurs avec l'auto-mapping désactivé : ajouter des mappings explicites uniquement là où ils sont nécessaires, en conservant les comportements et réponses existants. Vérifier également les transactions imbriquées et les dates passées aux setters.
4. **Dates.** Prototyper les adaptateurs nécessaires pour les types utilisés (`date`, `datetime`, `time`), sans modifier les entités par principe. Couvrir les conversions aller-retour, valeurs nulles et types d'entrée réellement acceptés, formulaires, persistance et hydratation. Vérifier l'absence d'écart de schéma introduit ; signaler toute dépréciation non résolue.
5. **Dépréciations ORM.** Étudier dans `src/Repository/DossierRepository.php` la migration de `Paginator` vers `OffsetPaginator` et `Window`, en préservant pagination et résultats avec fetch-joins ; remplacer les accès tableau aux métadonnées devenus obsolètes. Vérifier les `JoinColumn(nullable: ...)` des clés primaires, les valeurs par défaut et les attributs de proxy ignorés par `FormulairesController` avant toute suppression. Traiter les autres dépréciations introduites ou les signaler explicitement si leur correction n'est pas raisonnable dans ce chantier.
6. **Tris.** Migrer les directions concernées des `QueryBuilder` et des attributs `#[ORM\OrderBy]`, sans changer l'ordre des résultats. Les tris `findBy()` et `Criteria` ne sont pas concernés par cette dépréciation ORM selon le guide consulté ; vérifier à nouveau avec les versions retenues.
7. **Migrations et schéma.** Vérifier le chargement et l'exécution des migrations existantes sous DBAL 4, ainsi que les outils d'introspection et l'API schema editor. Comparer les écarts de schéma à la référence et inspecter le SQL proposé : un écart préexistant ou un commentaire de type ne justifie pas automatiquement une migration. Tester installation vierge et mise à niveau sur des bases isolées et jetables, jamais sur la base de développement ou de production.
8. **Tests et ADR.** Adapter uniquement les tests et mocks affectés ; ajouter des tests ciblés sur les ruptures et comportements préservés. Consigner dans l'ADR le choix des adaptateurs, l'API schema editor, les options écartées et les limites.
9. **Validation et livraison.** Depuis `prevarisc-infra/`, utiliser `castor symfony:validate` et les tâches Castor ciblées appropriées, conformément au skill `validate-application`. Comparer validation et diff de schéma à la référence, vérifier les migrations sur bases isolées et examiner les dépréciations. Prévoir une recette Cypress des parcours sensibles : recherche paginée, dossiers, commissions, prescriptions, formulaires et export ODT. Mentionner les limites éventuelles dans la livraison 3.2.

## Points relevés à confirmer

- DBAL 4 convertit les BIGINT dans la plage entière PHP en `int` ; les valeurs hors plage peuvent rester des chaînes. Examiner les types et comparaisons au lieu de supposer que tous les identifiants sont interchangeables.
- DBAL 4 distingue plus strictement les types date mutables et immuables ; DBAL 4.6 déprécie les types mutables. L'analyse a repéré 47 colonnes mutables dans 15 entités et environ 30 occurrences de types de formulaire date/heure : ces chiffres sont indicatifs, à réévaluer sur la branche cible.
- L'analyse a repéré environ 152 appels `orderBy`/`addOrderBy` à examiner et 5 attributs `ORM\OrderBy`, ainsi qu'une quinzaine de `JoinColumn` de clés primaires avec `nullable`. Ces recherches approximatives ne constituent pas un inventaire exhaustif.
- DoctrineBundle 3 interdit l'auto-mapping du résolveur de contrôleur. Une recherche approximative a identifié 26 arguments d'entité à examiner ; tous ne nécessitent pas nécessairement de changement.
- Les savepoints sont déjà activés dans la configuration actuelle ; DBAL 4 les utilise pour les transactions imbriquées. Vérifier le comportement plutôt que présumer l'équivalence.
- Doctrine ORM 3.8 et DBAL 4.6 introduisent des dépréciations récentes et des changements d'introspection ; les validations de schéma, migrations et chargements paresseux méritent une attention particulière.
- Les tests PHPUnit fonctionnels existants ont un problème connu de fixture d'authentification ; ne pas supposer qu'ils couvrent la non-régression des parcours. La recette et les tests réalisables doivent expliciter leurs limites.
- Les spécifications fonctionnelles ne devraient pas changer pour cette montée purement technique. Si un comportement observable doit changer, consulter les spécifications concernées et obtenir une décision avant de l'implémenter.

## Références

- [Guide de migration ORM](https://github.com/doctrine/orm/blob/3.8.x/UPGRADE.md)
- [Guide de migration DBAL](https://github.com/doctrine/dbal/blob/4.6.x/UPGRADE.md)
- [DoctrineBundle 2 vers 3](https://github.com/doctrine/DoctrineBundle/blob/3.4.x/UPGRADE-3.0.md), puis guides 3.x du dépôt
- [Guide de migration MigrationsBundle](https://github.com/doctrine/DoctrineMigrationsBundle/blob/4.0.x/UPGRADE.md)
- `.github/instructions/dependency-upgrades.instructions.md` et `.github/instructions/testing.instructions.md`
- `.agents/skills/validate-application/SKILL.md` et `prevarisc-infra/GIT_FLOW.md`
