# Isoler l'hydratation des informations d'établissement

- **Statut :** proposition non implémentée
- **Base :** `release/3.0`, code au commit `19ddc561`

## Constat

Le service [`Etablissement`](../../../src/Service/Etablissement.php) orchestre les créations et mises à jour, les transactions et la persistance. Sa méthode privée [`hydrateInformations()`](../../../src/Service/Etablissement.php#L784) contient aussi environ 170 lignes de remplissage des champs selon le genre : conversions des données, valeurs par défaut et associations obtenues avec `EntityManagerInterface::getReference()`. Elle est appelée par les parcours `save()` et `update()`.

Ces règles de remplissage ont une raison d'évoluer distincte de l'orchestration de sauvegarde. Les tests existants de [`save`](../../../tests/Service/EtablissementSaveTest.php) et [`update`](../../../tests/Service/EtablissementUpdateTest.php) couvrent notamment les validations de liens et l'historisation, mais ne caractérisent pas systématiquement toutes les branches d'hydratation.

## Premier incrément

Extraire cette seule méthode dans un service d'hydratation spécialisé, appelé par `Etablissement`. Le service actuel conserve ses points d'entrée publics, les transactions, la persistance et l'ordre des opérations. Ne pas découper d'emblée le traitement en une classe par genre ni introduire d'interface sans second besoin.

Les conversions `toString()` et `toInt()` sont aujourd'hui des helpers du service actuel : déterminer comment les réutiliser sans divergence avant de déplacer le code. L'hydrateur peut conserver l'accès aux références Doctrine dans ce premier incrément ; l'isolation des requêtes n'est pas le sujet ici.

## Tests et risques

- Avant déplacement, caractériser dans les tests existants les champs et associations pour les genres effectivement traités, notamment valeurs absentes, conversions et références.
- Après extraction, tester directement les règles du nouvel hydrateur et conserver les tests de `save()` et `update()` pour les deux parcours orchestrés.
- Préserver les valeurs par défaut, les entités modifiées et les références obtenues. Ne pas profiter de l'extraction pour ajouter des validations.

**Taille indicative :** moyenne : une méthode cohérente, mais plusieurs branches métier à sécuriser. **Hors périmètre :** modification des formulaires, de l'historisation et des transactions.
