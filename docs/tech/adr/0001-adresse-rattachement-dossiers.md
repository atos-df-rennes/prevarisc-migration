# ADR 0001 — Adresse de rattachement dans la recherche de dossiers

- **Statut** : accepté
- **Date** : 2026-12-11

## Contexte

La recherche géographique des dossiers doit utiliser l'adresse de rattachement de l'établissement lié, et non systématiquement son adresse propre. Les règles fonctionnelles pour les cellules, les sites et les autres genres sont décrites dans [RG-RCH-042](../../specs/MOD-06-RECHERCHE.md). Une adresse propre enregistrée pour une cellule est une anomalie et ne doit pas servir de repli.

## Décision

Calculer à la lecture l'identifiant de l'établissement portant l'adresse de rattachement dans la requête SQL, pour la liste, son comptage et l'export. Pour une cellule, utiliser son parent direct ; sans parent ou sans adresse du parent, aucune adresse n'est retenue. Ne pas modifier les données existantes ni ajouter de colonne matérialisée pour le moment.

## Conséquences et performances

La jointure sur une clé calculée empêche MariaDB de partir directement des adresses de la commune : le plan observé parcourt les dossiers et effectue une recherche indexée par ligne, sans produit cartésien.

Lors d'une mesure locale sans cache, sur environ 44 000 dossiers et 1 675 adresses dans la commune, le temps du filtre commune est passé de 0,30 s à 1,37 s : comptage de 0,04 s à 0,55 s et page de résultats de 0,24 s à 0,81 s. La liste sans filtre (2,1 s) et l'export (1,2 s / 8,6 s) n'ont pas changé dans cette mesure. Ces chiffres dépendent des données et de l'environnement ; ils précèdent la suppression du repli sur l'adresse propre de la cellule. Les résultats sont mis en cache et le temps mesuré reste inférieur à celui de la liste non filtrée : aucun travail d'optimisation supplémentaire n'est engagé à ce stade.

Si les volumes ou les temps de réponse deviennent problématiques, remesurer les requêtes et leurs plans sur les données concernées. Une piste est de stocker et indexer l'identifiant de l'établissement portant l'adresse de rattachement ; elle nécessiterait de maintenir cette valeur lors des changements de hiérarchie, d'adresse et d'effectifs. Une réécriture des requêtes permettant de partir des adresses filtrées peut également être étudiée avant toute dénormalisation.
