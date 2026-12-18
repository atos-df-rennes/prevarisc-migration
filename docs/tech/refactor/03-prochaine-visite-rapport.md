# Isoler le calcul de prochaine visite dans le rapport ODT

- **Statut :** implémentée sur `refactor/prochaine-visite-rapport`
- **Base :** `release/3.0`, code au commit `19ddc561`

## Constat

[`DossierRapportOdtService`](../../../src/Service/DossierRapportOdtService.php) orchestre la génération du rapport et remplit de nombreux champs. Dans `fillChampsEtablissement()`, le bloc de [calcul de la prochaine visite](../../../src/Service/DossierRapportOdtService.php#L690) combine lecture DBAL et calcul du libellé selon la périodicité et le paramétrage.

Le test [`DossierRapportOdtServiceTest`](../../../tests/Service/DossierRapportOdtServiceTest.php) couvre notamment la sauvegarde transactionnelle et certaines balises, mais pas visiblement les cas de prochaine visite. Extraire d'un coup tout `fillChampsEtablissement()` serait beaucoup plus large : cette méthode remplit de nombreuses balises et effectue d'autres lectures.

## Premier incrément

Le calcul du libellé de prochaine visite est isolé dans [`ProchaineVisiteBalise`](../../../src/Service/Odt/ProchaineVisiteBalise.php), sans accès à la base. `fillChampsEtablissement()` renseigne toujours la balise `prochaineVisite` et conserve les autres champs, le chargement général, la sauvegarde et l'orchestration du rapport.

Les requêtes et leurs filtres restent inchangés, y compris les deux modes liés au paramétrage. Leur déplacement éventuel dans un repository constitue un incrément distinct.

## Tests et risques

- Les tests de [`ProchaineVisiteBalise`](../../../tests/Service/Odt/ProchaineVisiteBaliseTest.php) couvrent les dates, la périodicité et le format, dont le débordement en fin de mois.
- Les tests du rapport vérifient les deux modes de recherche, la balise produite et l'absence de requête lorsque la périodicité n'est pas positive.

**Taille indicative :** moyenne. **Risque principal :** une date ou une présentation différente dans un document livré.
