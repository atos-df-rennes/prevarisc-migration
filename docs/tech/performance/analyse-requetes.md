# Pistes d'amélioration des performances

Analyse du 15 décembre 2026, réalisée par lecture du code et premières mesures du point « Gestion de l'ordre du jour ». Les autres points restent à mesurer. Les mesures ci-dessous décrivent des requêtes individuelles avec le profiler activé ; elles ne constituent pas un benchmark avant/après.

Privilégier les requêtes ciblées, jointures et chargements par lots aux solutions ajoutant du cache, de la mémoïsation ou une complexité structurelle. Une diminution du nombre de requêtes ne garantit pas une diminution du temps total.

## Suivi

| Point | Priorité indicative | Statut | Mesures et traitement |
| --- | --- | --- | --- |
| Gestion de l'ordre du jour | Haute | Corrigé, affichage à vérifier | Profils avant/après : 1 et 10 dossiers ; résultats au §1 |
| PV : prescriptions | Haute | Corrigé, mesures relevées | Profils avant/après : 1 et 10 dossiers ; résultats au §2 |
| Documents de commission : enrichissement | À confirmer par mesure | À mesurer | — |
| Accueil : prochaines commissions | À confirmer par mesure | À mesurer | — |
| Exports de recherche | À confirmer par mesure | À mesurer | — |

Chaque point peut être mesuré et traité séparément. Reporter dans la dernière colonne les profils avant/après, les résultats et, le cas échéant, la référence de la correction.

## 1. Gestion de l'ordre du jour

Sur la page de gestion, les dossiers sans horaire sont enrichis individuellement ; les dossiers avec horaire le sont dans une requête AJAX séparée. Pour chaque dossier avec établissement, cinq requêtes explicites chargent l'établissement lié, ses informations et parents, le document d'urbanisme et les préventionnistes. La résolution des adresses ajoute des requêtes.

- **Code :** [contrôleur de gestion de l'ODJ](../../../src/Controller/Commission/CalendrierDesCommissionsOdjController.php#L98), [requête initiale](../../../src/Repository/DateCommissionRepository.php#L212).
- **Visible avec un dossier ?** Les requêtes existent, mais leur coût peut être négligeable.
- **Calibration :** quatre profils couvrent 1 et 10 dossiers, sans puis avec horaire ; chaque dossier a un établissement différent. Les résultats sont les suivants :

| Cas (profil) | Requête | Requêtes SQL | Doublons SQL¹ | Temps SQL | Durée requête |
| --- | --- | ---: | ---: | ---: | ---: |
| 1 dossier sans horaire (`140ac1`) | Page `gestion-odj` | 24 | 1 | 29,05 ms | 207,27 ms |
| 10 dossiers sans horaire (`207239`) | Page `gestion-odj` | 96 | 9 | 64,11 ms | 409,23 ms |
| 1 dossier avec horaire (`ef0865`) | AJAX `recup-evenement-odj` | 17 | 1 | 19,48 ms | 150,2 ms |
| 10 dossiers avec horaire (`d04cd4`) | AJAX `recup-evenement-odj` | 89 | 9 | 137,1 ms | 379,7 ms |

¹ Nombre de requêtes répétées indiqué par le profiler. Avec 10 dossiers et des établissements distincts, plusieurs requêtes d'enrichissement sont exécutées 10 fois. Les durées de la page et de l'AJAX ne sont pas directement comparables : elles couvrent des traitements différents. Compléter avec 40 dossiers si nécessaire.
- **Piste :** charger les données par lots. La requête initiale fournit déjà partiellement le libellé et les documents d'urbanisme : vérifier si leur réutilisation préserve l'affichage. Conserver les règles de résolution d'adresse des sites et cellules.
- **Correction :** l'enrichissement est chargé par lots pour les deux routes ; les adresses restent résolues par établissement distinct. Si plusieurs établissements non supprimés sont liés à un dossier, celui dont l'identifiant est le plus petit est retenu.

| Cas après correction (profil) | Requêtes SQL | Doublons SQL¹ | Temps SQL | Durée requête |
| --- | ---: | ---: | ---: | ---: |
| 1 dossier sans horaire (`f8aa56`) | 24 | 1 | 45,58 ms | 246,76 ms |
| 10 dossiers sans horaire (`810810`) | 51 | 4 | 74,01 ms | 331,96 ms |
| 1 dossier avec horaire (`85013b`) | 17 | 1 | 35,73 ms | 270,42 ms |
| 10 dossiers avec horaire (`b8a3f4`) | 44 | 4 | 60,63 ms | 326,25 ms |

Pour 10 dossiers, le nombre de requêtes diminue de 45 dans chaque route. Les temps proviennent d'une seule exécution par cas, avec le profiler activé : ils ne permettent pas de conclure à un gain de temps reproductible. Les réponses sont HTTP 200 ; la comparaison du HTML et du JSON avant/après n'a pas été réalisée.

Un préchargement Doctrine des établissements et de leurs fiches d'informations a ensuite été ajouté pour réduire les requêtes de résolution d'adresse. Les profils ci-dessus précèdent ce changement ; son gain reste à mesurer. Les fiches préchargées sont ordonnées par identifiant avant la sélection de la dernière fiche : l'ancien chargement ne précisait pas d'ordre.

## 2. PV : prescriptions

Pour chaque dossier, le PV charge trois types de prescriptions. Chaque chargement exécute deux requêtes, même en l'absence de prescription : six requêtes par dossier, soit 6 pour un dossier et 240 pour 40 dossiers, hors autres traitements.

- **Code :** [génération du PV](../../../src/Service/Commission/CommissionDocumentGenerationService.php#L685), [repository des prescriptions](../../../src/Repository/PrescriptionDossierRepository.php#L34).
- **Visible avec un dossier ?** Oui dans le profiler ; l'impact en temps sera probablement plus parlant avec plusieurs dossiers.
- **Calibration :** comparer 1, 10 puis 40 dossiers, avec un mélange représentatif de prescriptions libres et typées et un modèle PV valide.
- **Piste :** charger les prescriptions par lots et les regrouper par dossier et type, en préservant leur ordre et les exclusions actuelles. Éviter une jointure unique multipliant excessivement les lignes.
- **Mesures avant correction :**

| Profil | Requêtes SQL totales | Requêtes prescriptions | Temps SQL prescriptions | Temps SQL total | Durée requête |
| --- | ---: | ---: | ---: | ---: | ---: |
| 1 dossier (`624c15`) | 47 | 6 | 34,15 ms | 208,31 ms | 649,70 ms |
| 10 dossiers (`4081f2`) | 193 | 60 | 140,28 ms | 390,87 ms | 896,35 ms |

- **Correction :** les prescriptions typées et libres sont chargées en deux requêtes pour l'ensemble des dossiers, puis regroupées par dossier et type. Le tri par numéro et les exclusions des prescriptions sans association sont conservés. Le chargement groupé est également utilisé par l'onglet des prescriptions, le rapport de visite et ses boucles de cellules de centres commerciaux.

| Cas après correction (profil) | Requêtes SQL totales | Requêtes prescriptions | Temps SQL prescriptions | Temps SQL total | Durée requête |
| --- | ---: | ---: | ---: | ---: | ---: |
| 1 dossier (`fbeb55`) | 43 | 2 | 1,35 ms | 54,26 ms | 462,41 ms |
| 10 dossiers (`1aebac`) | 135 | 2 | 10,84 ms | 97,11 ms | 568,67 ms |

Les deux profils répondent HTTP 200 et confirment deux requêtes de prescriptions, soit 4 requêtes de moins pour un dossier et 58 de moins pour dix dossiers. Les temps SQL et durées totales sont plus faibles qu'avant, mais chaque cas ne repose que sur une exécution avec profiler : cela ne constitue pas un benchmark reproductible. La comparaison du contenu des documents avant/après n'a pas été réalisée.

- **Observation à traiter séparément :** le profil après correction à 10 dossiers (`1aebac`) compte encore cinq `UPDATE prescriptiontype` (1,92 ms). Les profils antérieurs montraient des paramètres transmis comme chaînes pour des colonnes mappées en `BIGINT` et des propriétés PHP typées `int`. Un décalage de représentation pourrait marquer ces entités comme modifiées et provoquer leur écriture au `flush` de la pièce jointe ; cette cause reste à confirmer et n'est pas corrigée ici.

## 3. Documents de commission : enrichissement

Les convocations, ODJ, PV et comptes rendus partagent un enrichissement. Malgré plusieurs chargements groupés, il reste notamment une requête d'avis et dérogations par dossier. Les accès aux établissements, préventionnistes et adresses peuvent également multiplier les requêtes ; les adresses sont résolues par établissement distinct.

- **Code :** [enrichissement](../../../src/Service/Commission/CommissionDocumentGenerationService.php#L548), [chargement des adresses](../../../src/Service/Commission/CommissionDataProvider.php#L200).
- **Visible avec un dossier ?** Oui pour les requêtes ; leur coût cumulé dépend du nombre et de la nature des données.
- **Calibration :** utiliser des commissions de 1, 10 et 40 dossiers, avec des établissements distincts, quelques sites et cellules, et des avis. Comparer ODJ et PV séparément.
- **Piste :** commencer par regrouper les avis et dérogations ; examiner ensuite les chargements Doctrine et adresses selon le profiler. Les formulaires ont déjà été optimisés : ne pas leur attribuer toutes les requêtes restantes.

## 4. Accueil : prochaines commissions

À l'ouverture de chacun des deux blocs « Prochaines commissions », le code effectue deux requêtes par séance pour ses dossiers affectés et non affectés. Il s'agit du chargement AJAX du bloc, pas du compteur initial de l'accueil.

- **Code :** [chargement des prochaines commissions](../../../src/Service/Dashboard/DashboardService.php#L111).
- **Visible avec une séance ?** Oui : deux requêtes par séance. L'impact sera surtout perceptible avec davantage de séances.
- **Calibration :** comparer 1, 10 puis 30 séances dans la fenêtre configurée — 15 jours par défaut — pour les commissions accessibles à l'utilisateur.
- **Piste :** charger les dossiers des séances en une ou deux requêtes groupées, en conservant le contenu et l'ordre des deux blocs.

## 5. Exports de recherche

Les exports dossiers et établissements chargent tous les résultats en mémoire avant de vérifier la limite de 10 000, puis construisent un tableur en mémoire. La réponse « streamée » ne rend donc pas l'ensemble du traitement constant en mémoire. Il s'agit d'un problème potentiel de volume plutôt que d'un N+1.

- **Code :** [export des établissements](../../../src/Controller/SearchController.php#L111), [export des dossiers](../../../src/Controller/SearchController.php#L357), [construction du tableur](../../../src/Service/SearchExport.php#L94).
- **Visible avec peu de résultats ?** Le fonctionnement existe, mais la lenteur et la mémoire deviennent surtout pertinentes à volume élevé.
- **Calibration :** comparer environ 100, 1 000 et plusieurs milliers de résultats ; tester plus de 10 000 uniquement si l'environnement le permet.
- **Piste :** étudier comment éviter de récupérer tous les résultats lorsque la limite est dépassée. Un traitement SQL itératif seul ne supprimera pas le coût mémoire du tableur : mesurer séparément avant de choisir une solution.

## Protocole de mesure

Dans le profiler Symfony, relever le nombre de requêtes, les requêtes répétées, le temps SQL et le temps total. Distinguer la page, ses requêtes AJAX et la génération de document. Comparer plusieurs exécutions dans les mêmes conditions, avec les mêmes données et la même configuration PHP ; noter également la mémoire pour les exports.

Commencer par la gestion de l'ODJ, puis le PV, avec une commission de 40 dossiers : la croissance du nombre de requêtes y est directement vérifiable. Les mesures détermineront si chaque correction vaut son coût et sa complexité.

## Références

- [Doctrine Performance in Symfony](https://heaps.pl/en/blog/Doctrine-performance-Symfony)
- [Advanced Doctrine ORM Strategies in Symfony](https://dev.to/mattleads/stop-n1-queries-forever-advanced-doctrine-orm-strategies-in-symfony-81-b8b) — les exemples ciblent Doctrine ORM 3 et Symfony 8.1 ; vérifier leur compatibilité avec les versions du projet.
