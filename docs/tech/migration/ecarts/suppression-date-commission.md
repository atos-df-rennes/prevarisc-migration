# Suppression d'une date de commission : comparaison legacy / Symfony

**Date de l'analyse :** 17 décembre 2026  
**Statut :** analyse documentaire, sans modification du comportement  
**Conclusion :** comportement historique conservé sur le parcours de suppression étudié

## Retour client et question

Le client constate qu'après suppression d'une date de visite de commission dans le calendrier, le dossier depuis lequel cette date a été créée reste présent, ainsi que sa date de passage. Il demande pourquoi le dossier n'est pas entièrement supprimé.

L'objectif est de distinguer une régression de migration d'une demande de changement de comportement.

## Périmètre et limites

L'analyse compare les sources de l'application Symfony avec la référence Zend figée du dépôt `atos-df-rennes/prevarisc`, consultée dans le checkout local `../prevarisc`.

Le parcours principal étudié est l'action **« Supprimer la date »** du calendrier, suivie de sa confirmation. La suppression individuelle d'une date liée est distinguée ci-dessous.

Il n'y a pas eu de reproduction sur les données du client ni de vérification de sa version déployée. Le terme « date de passage » ne permet pas de déterminer à lui seul s'il s'agit du champ **Date de visite** ou **Date de commission en salle**.

Les spécifications consultées sont [MOD-03 — Commissions](../../../specs/MOD-03-COMMISSIONS.md), notamment la section 4.4 et RG-COM-035, et [MOD-02 — Dossiers](../../../specs/MOD-02-DOSSIERS.md), notamment la section consacrée à la suppression logique. Cette analyse ne constitue pas une décision de modification de ces règles.

## Comparaison du parcours de suppression confirmé

| Effet | Legacy Zend | Application Symfony |
|---|---|---|
| Fiche dossier | Conservée, sans suppression logique ni physique | Conservée, sans suppression logique ni physique |
| Affectations à la date supprimée | Supprimées | Supprimées |
| Champ `DATECOMM_DOSSIER` des dossiers sélectionnés par le traitement | Mis à `NULL` | Mis à `NULL` |
| Champ `DATEVISITE_DOSSIER` | Non effacé | Non effacé |
| Date du calendrier | Supprimée | Supprimée |
| Pièces jointes de la date | Retrait des liens et suppression des fichiers | Retrait des liens et tentative de suppression des fichiers |

### Implémentation legacy

Dans `application/controllers/CalendrierDesCommissionsController.php`, méthode `validsuppressionAction()`, lignes 1439–1477 :

1. Le traitement récupère les dossiers affectés à la date, avec ou sans créneau horaire.
2. Il positionne uniquement `DATECOMM_DOSSIER` à `NULL` dans ces dossiers.
3. Il supprime les lignes correspondantes de `dossieraffectation`.
4. Il supprime les fichiers et les liens de pièces jointes de la date.
5. Il supprime la ligne de `datecommission`.

Le commentaire legacy annonce la suppression des « dates de commission et de visite », mais le code n'efface que `DATECOMM_DOSSIER`. Il n'efface pas `DATEVISITE_DOSSIER` et ne supprime pas les dossiers.

La sélection des dossiers provient de `application/models/DbTable/DossierAffectation.php`, méthodes `getDossierAffect()` et `getDossierNonAffect()`, lignes 16–63.

### Implémentation Symfony

Le traitement est repris dans [`CalendrierDesCommissionsController::validSuppression()`](../../../../src/Controller/Commission/CalendrierDesCommissionsController.php), lignes 425–477 :

- Même récupération des dossiers affectés, avec ou sans horaires.
- Requête explicite `UPDATE dossier SET DATECOMM_DOSSIER = NULL`.
- Suppression des affectations, puis de la date du calendrier.
- Aucun effacement de `DATEVISITE_DOSSIER` ni suppression du dossier.

Les requêtes de sélection des dossiers figurent dans [`DateCommissionRepository`](../../../../src/Repository/DateCommissionRepository.php), lignes 187–239. La relation [`DossierAffectation::dossier`](../../../../src/Entity/DossierAffectation.php) ne comporte pas de cascade de suppression du dossier.

Les deux dates sont bien distinctes : [`DossierAffectationService`](../../../../src/Service/Dossier/DossierAffectationService.php) synchronise les événements en salle avec `dateCommission`, et les visites ou groupes de visite avec `dateVisite`. La [fiche dossier](../../../../templates/dossier/index.html.twig) affiche ces champs sous les libellés « Date de commission en salle » et « Date de visite ».

### Message de confirmation

Le texte est conservé sur le fond entre :

- Legacy : `application/views/scripts/calendrier-des-commissions/alertsuppression.phtml`.
- Symfony : [`templates/calendrier_des_commissions/alertsuppression.html.twig`](../../../../templates/calendrier_des_commissions/alertsuppression.html.twig).

Il annonce la suppression des dates de commission dans les dossiers affectés et des pièces jointes liées à la date. Il n'annonce pas la suppression des dossiers.

## Cas distinct : suppression individuelle d'une date liée

L'action `supp_dateCom` ne suit pas le traitement de suppression confirmé décrit plus haut :

- Legacy : `CalendrierDesCommissionsController::dialogcommAction()`, branche `supp_dateCom`, lignes 609–619, qui supprime la date uniquement si elle est liée à une date principale.
- Symfony : [`CalendarService::deleteLinkedDate()`](../../../../src/Service/Commission/CalendarService.php), lignes 352–372, avec la même restriction.

Ces deux traitements ne suppriment pas les dossiers et ne remettent explicitement à zéro aucun des deux champs de date du dossier. Il ne faut donc pas leur attribuer le nettoyage de `DATECOMM_DOSSIER` effectué par `validSuppression()`.

## Qualification du retour client

| Attente ou constat | Qualification |
|---|---|
| Supprimer automatiquement le dossier lorsque la date du calendrier est supprimée | **Évolution fonctionnelle** : aucune des deux implémentations ne le fait |
| Effacer également la date de visite du dossier | **Incohérence historique conservée**, et non régression de migration ; sa correction reste à cadrer |
| La date de commission en salle reste renseignée après le parcours de suppression confirmé | **À investiguer sur le cas précis** : ce champ doit être effacé pour les dossiers sélectionnés par ce traitement dans les deux versions |

**Conclusion :** le maintien du dossier et de sa date de visite est déjà présent dans le legacy. Le retour ne démontre donc pas une régression Symfony. Une suppression automatique du dossier serait un changement de règle métier à valider séparément ; l'effacement de la date de visite serait un autre sujet, distinct de la suppression du dossier.
