# Couvrir par des tests unitaires la logique métier pure non testée

- **Statut :** partiellement implémentée (candidat 1)
- **Base :** `release/3.0`, code au commit `a2358d1b`

## Constat

Plusieurs classes à faible couplage (value objects, enums, helpers, extensions Twig) portent des règles de calcul ou de validation sans test dédié. Aucune n'était référencée dans `tests/` pour son comportement propre (vérification par recherche du nom de classe, le 18 décembre 2026). Le candidat 1 est depuis couvert par [`SearchPaginationTest`](../../../tests/ValueObject/SearchPaginationTest.php).

Ces classes ont peu ou pas de dépendances et ne demandent pas de construire des hiérarchies d'entités : elles sont adaptées à des tests unitaires rapides, sans refactorisation du code applicatif.

## Candidats

Classés du meilleur rapport valeur/coût au plus faible.

| # | Cible | Dépendances | À tester |
|---|---|---|---|
| 1 | [`SearchPagination`](../../../src/ValueObject/SearchPagination.php) | aucune | `getPageCount()` : arrondi au supérieur, `itemsPerPage = 0` donne 0. `getPagesInRange()` : fenêtre de 10 pages, recentrage près de la fin, liste vide sans page. `currentPage` ramené à 1 s'il est inférieur à 1. |
| 2 | [`ClesTableauDesPeriodicites::fromRequest()`](../../../src/ValueObject/ClesTableauDesPeriodicites.php) | aucune | Découpage d'une clé de type `3_visite_1`. Catégorie non entière : `InvalidArgumentException`. Local sommeil via `FILTER_VALIDATE_BOOLEAN`. Comportement actuel d'une clé mal formée (nombre de segments incorrect) à caractériser, sans le modifier. |
| 3 | [`EffectifsDegagementsRepriseValidator::validerSource()`](../../../src/Service/Dossier/EffectifsDegagementsRepriseValidator.php) | aucune | Les quatre messages d'erreur et le cas valide : même dossier, source non étude, cible sans établissement unique, établissement différent. Entités minimales (`Dossier`, `DossierType`, `Etablissement`) avec `getId()`. |
| 4 | [`CritereRessourceEtablissement`](../../../src/Enum/CritereRessourceEtablissement.php) | aucune | `selection()` et `nameSegment()` pour les huit cas : sélection absente remplacée par `0`, jointure par `-`, cast en chaîne pour commission, groupement et commune. |
| 5 | [`UrlizeExtension::urlize()`](../../../src/Twig/UrlizeExtension.php) | aucune | Liens `http`, `https`, `ftp` et `www.`. Échappement HTML préalable. Pas de double lien pour un `www.` précédé de `//`. Ponctuation finale exclue du lien. |
| 6 | [`CommissionMembreCourrierType::isValid()`](../../../src/Enum/CommissionMembreCourrierType.php) | aucune | Valeurs valides et invalides, comparaison stricte. À regrouper avec un autre test. |
| 7 | [`ProxyConfigurationService::getCurlOptions()`](../../../src/Service/ProxyConfigurationService.php) | six scalaires | Proxy désactivé : `[]`. Protocole `"HTTP"` converti en `0`. Authentification ajoutée seulement si le nom d'utilisateur est non vide et différent de `0`. |
| 8 | [`DateDiffFormatterService::format()`](../../../src/Service/DateDiffFormatterService.php) | aucune | Singulier et pluriel (an/ans, jour/jours), `aujourd'hui`, chaîne invalide donnant une chaîne vide. |

## Premier incrément

Réaliser les candidats 1 à 5 : ils sont indépendants, sans dépendance et sans modification du code applicatif. Les candidats 6 à 8 suivent ensuite, selon l'intérêt.

Regrouper les cas dans un fichier par classe, avec plusieurs méthodes et des data providers, selon les conventions de [`tests/`](../../../tests/) :

- `tests/ValueObject/SearchPaginationTest.php` ;
- `tests/ValueObject/ClesTableauDesPeriodicitesTest.php` ;
- `tests/Service/Dossier/EffectifsDegagementsRepriseValidatorTest.php` ;
- `tests/Enum/CritereRessourceEtablissementTest.php` ;
- `tests/Twig/UrlizeExtensionTest.php`.

## Tests et risques

- Les tests caractérisent le comportement actuel ; ils ne modifient aucune règle observable, donc pas de mise à jour de `docs/specs/`.
- `DateDiffFormatterService` dépend de l'heure courante : ne tester que des cas robustes (aujourd'hui, la veille, plusieurs années en arrière) pour éviter les fragilités de fin de mois. Injecter une horloge serait un changement de code distinct.
- Ne pas corriger au passage le `@fixme` du protocole proxy ni les cas limites découverts : les consigner, puis les traiter séparément.

**Taille indicative :** petite par candidat. **Hors périmètre :** `Etablissement::getDisplayedPeriodicity()`, `hasContactDus()`, `calculateDonneesPratiques()` et `TexteApplicable::trierParType()`, jugés trop coûteux ou écartés pour l'instant ; `DashboardBlocConfig`, `GroupementCommunes`, `Avatar`, `Image` et `Doc` (valeur faible ou dépendances lourdes).
