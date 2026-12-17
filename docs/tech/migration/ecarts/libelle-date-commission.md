# Libellé d'une date de commission : comparaison legacy / Symfony

**Date de l'analyse :** 17 décembre 2026

**Statut :** analyse documentaire, sans modification du comportement

**Conclusion :** comportement historique conservé sur le parcours étudié

## Retour client et question

Le client constate que, lorsqu'une date de commission est créée dans le calendrier puis sélectionnée depuis les formulaires des dossiers concernés, son libellé ne change pas pour indiquer l'établissement.

L'objectif est de déterminer s'il s'agit d'une régression de migration ou d'une demande de changement de comportement.

## Périmètre et limites

L'analyse compare les sources de l'application Symfony avec la référence Zend figée du dépôt `atos-df-rennes/prevarisc`, consultée dans le checkout local `../prevarisc`. Les chemins legacy ci-dessous sont relatifs à ce dépôt.

Le parcours étudié est la sélection d'une date **existante** dans le formulaire d'un dossier, puis l'enregistrement de ce formulaire. La création d'une date depuis le dossier est un parcours distinct, décrit ci-dessous.

Il n'y a pas eu de reproduction sur les données du client ni de vérification de sa version déployée. Les spécifications consultées sont [MOD-02 — Dossiers](../../../specs/MOD-02-DOSSIERS.md), notamment les règles d'affectation, et [MOD-03 — Commissions](../../../specs/MOD-03-COMMISSIONS.md), notamment les sections relatives au calendrier et à l'ordre du jour. Cette analyse ne constitue pas une décision de modification de ces règles.

## Comparaison du parcours

| Étape | Legacy Zend | Application Symfony |
|---|---|---|
| Clic sur une date existante dans le formulaire | Renseigne la date et l'identifiant de l'affectation | Renseigne la date et l'identifiant de l'affectation |
| Enregistrement du dossier | Crée ou modifie l'affectation et synchronise la date du dossier, sans modifier le libellé de la date de commission | Crée ou modifie l'affectation et synchronise la date du dossier, sans modifier le libellé de la date de commission |
| Affichage dans le calendrier | Utilise le libellé enregistré sur la date | Utilise le libellé enregistré sur la date |

### Implémentation legacy

- `application/views/scripts/dossier/index.phtml`, `eventClick`, à partir de la ligne 679 : la sélection d'un événement renseigne les champs du dossier et l'identifiant de la date.
- `application/controllers/DossierController.php`, lignes 1203–1298 : l'enregistrement crée ou modifie les affectations et les dates du dossier, sans mettre à jour `LIBELLE_DATECOMMISSION`.
- `application/controllers/CalendrierDesCommissionsController.php`, `recupevenementAction()`, lignes 256–289 : le titre de l'événement est construit à partir de `LIBELLE_DATECOMMISSION`.

### Implémentation Symfony

- [`calendar-init.js`](../../../../public/js/dossier/calendar-init.js), `handleEventClick()` : la sélection renseigne la date et l'identifiant de l'événement.
- [`DossierController`](../../../../src/Controller/Dossier/DossierController.php), méthodes `new()` et `edit()`, puis [`DossierAffectationService`](../../../../src/Service/Dossier/DossierAffectationService.php) : l'enregistrement gère l'affectation et la date du dossier, sans modifier le libellé de la date de commission.
- [`CalendarEventDto::fromEntity()`](../../../../src/Dto/Commission/CalendarEventDto.php) : le titre de l'événement utilise le libellé enregistré sur la date.

## Cas distinct : création depuis le dossier

Lorsqu'une **nouvelle** date est créée depuis le calendrier du formulaire de dossier, les deux versions proposent un libellé composé de la nature du dossier et du nom de l'établissement affiché :

- Legacy : `application/views/scripts/dossier/index.phtml`, lignes 556–589.
- Symfony : [`calendar-init.js`](../../../../public/js/dossier/calendar-init.js), initialisation de `commissionNom` et `handleSelect()`.

Ce préremplissage intervient à la création ; il ne signifie pas que le libellé est recalculé lors du rattachement ultérieur d'autres dossiers.

Le libellé peut aussi être modifié explicitement dans le calendrier. L'ordre du jour est un écran distinct : il présente les dossiers affectés avec des informations d'établissement, sans pour autant modifier le libellé de la date dans le calendrier.

## Qualification et décision métier

Le maintien du libellé lors du rattachement d'un dossier à une date existante est déjà présent dans le legacy : le retour décrit donc une **évolution fonctionnelle**, et non une régression identifiée sur ce parcours.

L'attente d'identifier l'établissement dans le calendrier est compréhensible. Toutefois, une même date peut concerner plusieurs dossiers, potentiellement liés à des établissements différents ; un dossier peut lui-même concerner plusieurs établissements. On ne peut donc pas présumer que tous les dossiers d'une date concernent un seul et même établissement, ni remplacer automatiquement le libellé par son nom sans règle métier définie.

Avant toute évolution, les référents métier doivent notamment préciser quel affichage est attendu lorsque plusieurs établissements sont concernés, et ce qu'il devient lors de l'ajout ou du retrait d'un dossier ou d'un établissement. La place du libellé saisi ou modifié manuellement reste également à décider. Aucune de ces options n'est retenue par la présente analyse.
