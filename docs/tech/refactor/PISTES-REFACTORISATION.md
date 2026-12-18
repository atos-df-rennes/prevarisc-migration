# Cinq pistes de refactorisation incrémentale

- **État :** propositions à examiner, non implémentées
- **Base d'analyse :** `release/3.0`, commit `19ddc561`
- **Date :** 15 décembre 2026

Ces pistes visent une meilleure séparation des responsabilités et des tests plus ciblés, sans imposer de couches ni d'interfaces systématiques. L'ordre proposé privilégie d'abord un changement local déjà couvert, puis des parcours où des règles sont mêlées à l'orchestration. Chaque piste est indépendante et doit faire l'objet d'un cadrage avant réalisation.

## 1. Synchroniser les collections de règles de commission

- **Constat :** dans [`CommissionRegleType`](../../../src/Form/CommissionRegleType.php), `updateLocalSommeil()` et `updateEtudeVisite()` répètent le même principe de synchronisation entre valeurs soumises et associations existantes.
- **Premier incrément :** mutualiser uniquement l'algorithme commun aux deux collections, en conservant les callbacks et les types d'association propres à chacune. Préférer une solution locale simple à une abstraction générique réutilisable partout.
- **Intérêt :** une seule logique d'ajout et de suppression à maintenir ; les différences entre associations restent explicites.
- **Garde-fous et tests :** conserver les tests de [`CommissionRegleTypeTest`](../../../tests/Form/CommissionRegleTypeTest.php) sur les ajouts, suppressions, doublons et listes vides ; compléter si nécessaire par un cas où les deux collections changent indépendamment. Ne pas modifier le résultat de la soumission ni la persistance.
- **Taille indicative :** petite ; risque principal : mélanger les associations ou leur traitement des doublons.

## 2. Isoler la copie d'une prescription reprise

- **Constat :** [`DossierPrescriptionService::reprendrePrescriptions()`](../../../src/Service/DossierPrescriptionService.php) combine contrôles d'accès, sélection des prescriptions, copie et persistance transactionnelle. La copie diffère selon que la prescription est liée à un type ou libre.
- **Premier incrément :** isoler la construction d'une copie dans une méthode dédiée, sans déplacer les contrôles d'accès, la sélection ni la transaction. N'extraire une classe que si la méthode ne suffit pas à rendre le comportement testable.
- **Intérêt :** distinguer la transformation d'une prescription de l'orchestration de la reprise ; rendre les deux formes de copie plus faciles à vérifier.
- **Garde-fous et tests :** compléter [`DossierPrescriptionServiceTest`](../../../tests/Service/DossierPrescriptionServiceTest.php) avec les cas typé et libre et vérifier l'exclusion des prescriptions levées à travers la reprise. Préserver l'ordre des associations, la numérotation, les droits et le périmètre transactionnel.
- **Taille indicative :** petite à moyenne ; risque principal : copie incomplète ou modification de l'ordre.

## 3. Clarifier la construction de l'historique des établissements

- **Constat :** [`EtablissementHistoriqueService::getHistoriqueInformations()`](../../../src/Service/EtablissementHistoriqueService.php) construit plusieurs historiques parallèles et répète les transitions entre périodes. Le test existant porte sur le libellé du dernier avis, pas sur ces transitions : [`EtablissementHistoriqueServiceTest`](../../../tests/Service/EtablissementHistoriqueServiceTest.php).
- **Premier incrément :** caractériser les périodes du statut, puis isoler uniquement leur construction dans une méthode. Garder les autres champs inchangés ; envisager une mutualisation supplémentaire seulement après comparaison de leurs particularités.
- **Intérêt :** rendre lisible et testable une responsabilité précise sans réécrire tous les historiques.
- **Garde-fous et tests :** couvrir absence de changement, changement de statut et succession de périodes, avec leurs dates et leur ordre. Préserver le traitement des valeurs absentes et des limites de période observé avant modification.
- **Taille indicative :** moyenne ; risque principal : décaler une date ou modifier l'ordre des périodes.

## 4. Regrouper le traitement commun des avis et dérogations

- **Constat :** les actions `avisEtDerogations()` et `avisEtDerogationsEdit()` de [`DossierController`](../../../src/Controller/Dossier/DossierController.php) recopient des champs POST sur une entité et résolvent notamment l'avis et le dossier lié. Les chemins de création et d'édition comportent aussi des différences qu'il faut conserver.
- **Premier incrément :** après tests de caractérisation, extraire le seul traitement commun des champs et de la résolution du dossier lié. Laisser contrôles CSRF, persistance et réponses HTTP dans les actions ; ne pas convertir le parcours en formulaire Symfony dans ce chantier.
- **Intérêt :** réduire la duplication d'un traitement métier sensible et tester ses règles sans dépendre de toute l'action HTTP.
- **Garde-fous et tests :** couvrir les identifiants invalides, l'appartenance du dossier lié à l'établissement, la désélection, les champs facultatifs et les différences de valeur par défaut de `TYPE`. Préserver les conversions des données POST ; compléter par un test HTTP ciblé lorsque l'environnement de test le permet.
- **Taille indicative :** moyenne ; risque principal : changer silencieusement le comportement de création ou d'édition.

## 5. Isoler la réaffectation conditionnelle d'un groupement

- **Constat :** [`GroupementController::formByScope()`](../../../src/Controller/GroupementController.php) traite le formulaire, décide de la réaffectation automatique, puis gère cache et réponse. Le champ concerné est défini dans [`GroupementType`](../../../src/Form/GroupementType.php).
- **Premier incrément :** isoler la décision et le déclenchement de la réaffectation à partir du groupement et de la valeur soumise. Laisser le contrôleur responsable du formulaire, du flush, du cache et de la réponse ; ne pas revoir l'algorithme de réaffectation.
- **Intérêt :** tester séparément la condition qui déclenche un effet métier et rendre le flux du contrôleur plus explicite.
- **Garde-fous et tests :** couvrir valeur absente ou fausse, valeur vraie sans préventionniste et valeur vraie avec préventionniste. Conserver l'ordre `flush → réaffectation → invalidation du cache` et les réponses AJAX/non-AJAX ; prévoir un test HTTP ciblé si l'environnement le permet.
- **Taille indicative :** petite à moyenne ; risque principal : modifier le déclenchement ou l'ordre des effets.

## Modalités communes

- Confirmer le périmètre d'une piste à la fois, puis caractériser le comportement actuel avant de déplacer le code. Les spécifications concernées sont à consulter avant tout changement fonctionnel ; une extraction purement technique ne doit pas changer les règles.
- Utiliser les suites et tâches Castor adaptées au changement. Les tests unitaires doivent rester indépendants d'une base de développement ; les tests avec persistance nécessitent un environnement de test isolé adapté, à cadrer séparément s'il manque.
- Aucune migration, nouvelle dépendance, refonte globale ni modification UX n'est comprise dans ces propositions. Une décision structurante prise lors d'une réalisation devra être documentée dans un ADR.

## Analyses ciblées complémentaires

Une seconde analyse, distincte des cinq propositions ci-dessus, examine les frontières de responsabilité et les accès directs aux données. Cinq analyses restent documentées :

1. [Hydratation des informations d'établissement](01-hydratation-etablissement.md)
2. [Composition du titre d'un dossier](02-libelle-dossier.md)
3. [Calcul de prochaine visite du rapport ODT](03-prochaine-visite-rapport.md) — implémenté
4. [Recherche de commissions dans son repository](04-recherche-commissions-repository.md)
5. [Couverture de tests de la logique métier pure](05-couverture-tests-logique-metier.md) — candidat 1 implémenté

La recherche de méthodes privées dupliquées a aussi relevé `createValeur()` dans [`DescriptifCopier`](../../../src/Service/DescriptifCopier.php#L288) et [`DescriptifFormPersister`](../../../src/Service/Descriptif/DescriptifFormPersister.php#L490). Leurs signatures et corps sont identiques, mais se limitent à construire une entité et affecter deux champs. Sans helper existant ni règle commune plus substantielle, ajouter une fabrique et une dépendance n'apporte pas de bénéfice suffisant : cette duplication n'est pas retenue comme chantier.
