# Déplacer la recherche des communes par code postal

- **Statut :** proposition non implémentée
- **Base :** `release/3.0`, code au commit `19ddc561`

## Constat

Dans [`AdresseController::getCommunes()`](../../../src/Controller/Api/AdresseController.php#L31), la branche de recherche par code postal exécute directement un `SELECT *` sur `adressecommune`. L'action normalise la limite entre 1 et 50 et renvoie les lignes dans `{"response": [...]}` ; une recherche vide renvoie un tableau vide.

Les méthodes existantes de [`CommuneRepository`](../../../src/Repository/CommuneRepository.php#L46) ne sont pas équivalentes : l'une projette et trie toutes les communes, l'autre recherche un premier résultat par libellé. Elles ne remplacent pas la recherche par code postal avec limite variable et lignes brutes.

## Premier incrément

Déplacer uniquement la requête de la branche code postal dans une méthode dédiée de `CommuneRepository`. Conserver dans le contrôleur la validation de l'entrée, la normalisation de la limite, le choix entre les branches et la réponse HTTP. Garder la branche de recherche par libellé et les autres actions d'adresse hors périmètre.

Conserver initialement le `SELECT *`, l'absence de tri et la structure associative des lignes : réduire les colonnes ou retourner des entités pourrait modifier le contrat JSON. Une éventuelle harmonisation du format de l'API est un sujet séparé.

## Tests et risques

- Caractériser le résultat de la branche code postal, les bornes de limite et le cas de recherche vide, puis vérifier la délégation et le format de la réponse.
- Tester la requête avec une base isolée adaptée ; à défaut, signaler que les tests unitaires de délégation ne prouvent pas l'équivalence SQL réelle.
- Préserver la sélection de branche et ne pas modifier la recherche par libellé, les voies ou les recherches par identifiant.

**Taille indicative :** petite. **Risque principal :** modifier les colonnes exposées ou la limite effective.
