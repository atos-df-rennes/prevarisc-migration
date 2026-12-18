# Isoler la composition du titre d'un dossier

- **Statut :** proposition non implémentée
- **Base :** `release/3.0`, code au commit `19ddc561`

## Constat

[`Dossier::extraireDonneesUtiles()`](../../../src/Service/Dossier.php#L112) précharge des données par lots, parcourt les dossiers et construit leurs champs d'affichage. Le bloc de [composition du titre et du `typeId`](../../../src/Service/Dossier.php#L177) est mêlé à cette orchestration.

Le service est notamment utilisé par [`DossierAjaxController`](../../../src/Controller/Dossier/DossierAjaxController.php) et [`EtablissementDossiersController`](../../../src/Controller/Etablissement/EtablissementDossiersController.php). Le test [`DossierExtraireDonneesUtilesEtablissementLabelTest`](../../../tests/Service/DossierExtraireDonneesUtilesEtablissementLabelTest.php) couvre déjà des libellés historiques et l'ordre des éléments du titre, mais pas toutes les clés et valeurs produites par la méthode.

## Premier incrément

Isoler uniquement le calcul du titre et du `typeId` à partir du dossier et de l'objet déjà préparé. Commencer par une méthode privée ou un petit composant spécialisé si cela rend réellement les cas testables ; ne pas créer d'interface ni déplacer toute la projection.

Conserver dans `Dossier` les lectures groupées, le parcours de la liste, la préparation et la troncature de l'objet, ainsi que les autres champs d'affichage. La structure du tableau retourné aux appelants ne change pas.

## Tests et risques

- Compléter le test existant avec les cas pertinents de type ou libellé absent, séparateurs et objet déjà tronqué ; vérifier les valeurs de titre et de `typeId` dans le résultat public.
- Vérifier que les lectures restent groupées et que l'ordre des résultats et les clés retournées ne changent pas.
- Ne pas modifier le choix des dates historiques, la logique Plat'AU ou le format d'autres champs.

**Taille indicative :** petite à moyenne. **Risque principal :** une différence discrète de format visible dans les listes.
