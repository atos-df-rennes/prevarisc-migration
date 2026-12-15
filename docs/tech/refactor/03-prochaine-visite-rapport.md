# Isoler le calcul de prochaine visite dans le rapport ODT

- **Statut :** proposition non implémentée
- **Base :** `release/3.0`, code au commit `19ddc561`

## Constat

[`DossierRapportOdtService`](../../../src/Service/DossierRapportOdtService.php) orchestre la génération du rapport et remplit de nombreux champs. Dans `fillChampsEtablissement()`, le bloc de [calcul de la prochaine visite](../../../src/Service/DossierRapportOdtService.php#L690) combine lecture DBAL et calcul du libellé selon la périodicité et le paramétrage.

Le test [`DossierRapportOdtServiceTest`](../../../tests/Service/DossierRapportOdtServiceTest.php) couvre notamment la sauvegarde transactionnelle et certaines balises, mais pas visiblement les cas de prochaine visite. Extraire d'un coup tout `fillChampsEtablissement()` serait beaucoup plus large : cette méthode remplit de nombreuses balises et effectue d'autres lectures.

## Premier incrément

Isoler le seul calcul du libellé de prochaine visite dans un service spécialisé appelé par le générateur. Laisser `fillChampsEtablissement()` renseigner la balise `prochaineVisite` et conserver les autres champs, le chargement général, la sauvegarde et l'orchestration du rapport.

Pour limiter le changement, conserver d'abord la requête et ses filtres à l'identique, y compris les deux modes liés au paramétrage. Le déplacement éventuel de cette lecture dans un repository est un incrément distinct : ne pas le combiner automatiquement à la première extraction.

## Tests et risques

- Caractériser les deux modes de recherche, l'absence de date, une date invalide et le format du libellé avant déplacement ; préciser les résultats observés sans inventer de règle.
- Vérifier que la balise produite et ses valeurs restent identiques, et conserver les tests de génération et de sauvegarde existants.
- Ne pas modifier les filtres SQL, la périodicité, le contenu des autres balises ni la gestion des erreurs.

**Taille indicative :** moyenne. **Risque principal :** une date ou une présentation différente dans un document livré.
