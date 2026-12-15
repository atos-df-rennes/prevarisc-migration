# Déplacer la recherche de commissions dans son repository

- **Statut :** proposition non implémentée
- **Base :** `release/3.0`, code au commit `19ddc561`

## Constat

[`CalendrierDesCommissionsController::commissionSelection()`](../../../src/Controller/Commission/CalendrierDesCommissionsController.php#L92) construit et exécute directement une requête SQL sur `commission`, puis transforme les lignes en réponse JSON. La recherche filtre le libellé par `LIKE` avec `%q%` ; une recherche vide retourne `[]` sans requête.

[`CommissionRepository::findAllForSearch()`](../../../src/Repository/CommissionRepository.php#L111) n'est pas équivalente : elle ne filtre pas et trie par identifiant. La réutiliser telle quelle changerait le comportement de la route.

## Premier incrément

Déplacer uniquement cette lecture dans une méthode dédiée de `CommissionRepository`, en conservant la requête et ses paramètres. L'action garde la vérification d'entrée vide, l'autorisation `lecture_commission` et la construction du JSON `{id, infos}`.

Ne pas ajouter de tri ni de limite lors de ce déplacement : ce serait une modification observable distincte. Ne pas convertir nécessairement la requête en DQL ; une conversion devrait d'abord démontrer l'équivalence, notamment pour le `LIKE` et la collation.

## Tests et risques

- Caractériser les résultats et le filtre, ainsi que la réponse JSON et les autorisations de l'action ; vérifier qu'une entrée vide ne déclenche pas la recherche.
- Si un test exécute réellement la requête, utiliser une base de test isolée adaptée ; ne pas écrire de données dans la base de développement. À défaut, distinguer les tests de délégation des tests d'intégration restant à réaliser.
- Préserver les colonnes utilisées pour `id` et `infos`, le paramétrage et l'absence de tri et de limite.

**Taille indicative :** petite. **Risque principal :** changer la forme de la réponse ou les résultats de recherche sous couvert d'harmonisation.
