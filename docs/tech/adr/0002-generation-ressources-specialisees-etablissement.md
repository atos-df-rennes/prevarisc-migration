# ADR 0002 — Génération des ressources spécialisées établissement

- **Statut** : accepté
- **Date** : 2026-12-14

## Contexte

La génération des noms techniques et des libellés reposait sur neuf namers et neuf texters. Deux sélections par genre dupliquaient la liste des implémentations : instanciation manuelle des namers et injection des neuf texters. Les texters partageaient un objet mutable contenant des repositories et les segments du dernier libellé, avec un risque de contamination lors d'appels successifs.

Les noms sont persistés et interprétés par les voters. Le refactor doit conserver les préfixes, l'ordre des critères, leurs valeurs et les libellés ; aucune migration ni modification des droits n'est prévue.

## Options envisagées

- Conserver les dix-huit stratégies et remplacer uniquement les sélections par des locators Symfony : extensible, mais conserve les répétitions.
- Décrire tous les genres dans une enum : compact, mais oblige à modifier une définition centrale pour chaque nouveau genre et rend les exceptions moins naturelles.
- Utiliser une classe par genre, un locator Symfony et une méthode gabarit commune : conserve l'extension orientée objet tout en regroupant la génération.

## Décision

Retenir la troisième option. L'interface `RessourceSpecialiseeEtablissementGenre` est auto-taggée. Chaque implémentation porte `AsTaggedItem` avec l'identifiant issu de `GenreEtablissement`. Les deux générateurs reçoivent un locator taggé via `AutowireLocator`, sélectionnent le genre soumis et conservent l'exception existante pour un genre inconnu. Le libellé personnalisé reste prioritaire.

La classe abstraite génère le nom et le texte à partir du préfixe, du libellé et des critères ordonnés déclarés par chaque genre. L'enum `CritereRessourceEtablissement` encode les segments de nom et un service sans état résout les libellés avec les repositories existants.

La cellule déclare uniquement le critère des types d'activité et surcharge la génération du nom pour conserver le suffixe `_0`, indépendamment des catégories soumises. Elle conserve son rendu spécifique, y compris le séparateur historique lorsque la liste d'activités est vide. Une classe peut surcharger la génération lorsqu'un comportement ne se décrit pas par les seuls critères, sans méthode d'extension dédiée dans la classe abstraite.

## Conséquences et limites

Ajouter un genre nécessite une classe implémentant le contrat, son index et ses critères, sans modifier les générateurs ni la configuration du conteneur. Cette facilité concerne la génération uniquement : proposer un nouveau genre dans le formulaire ou définir son contrôle d'accès reste un travail distinct.

Le générateur de noms devient un service non statique ; son appel dans le contrôleur est injecté. Les services partagés ne conservent plus de segments entre les appels. Les tests caractérisent les neuf genres, les sélections et les appels successifs ; un test d'intégration vérifie le câblage réel des stratégies.

Les voters, la normalisation des activités et les recherches par identifiant dans les repositories restent hors périmètre. Aucun nouveau processus ni dépendance n'est ajouté.
