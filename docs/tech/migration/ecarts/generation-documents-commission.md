# Rapport d'écarts — Génération des documents de commission

**Périmètre :** convocations, ordres du jour (ODJ), procès-verbaux (PV) et comptes-rendus

**Rapport initial :** 30 mai 2026

**Dernière vérification des sources :** 17 décembre 2026

**Statut :** comparaison documentaire ; aucune modification du comportement décidée par ce rapport

## Portée et références

La référence historique est le dépôt Zend figé `atos-df-rennes/prevarisc`, consulté dans `../prevarisc`. Les chemins legacy ci-dessous sont relatifs à ce dépôt.

La vérification porte sur les sources. Aucune génération réelle ni comparaison visuelle exhaustive des ODT n'a été effectuée. Les modèles configurés, compétences des membres et données des dossiers influencent le résultat : les anciennes mentions « port direct — aucune vérification nécessaire » et « tous les champs identiques » ne sont pas maintenues.

Référence fonctionnelle : [MOD-03 — Commissions](../../../specs/MOD-03-COMMISSIONS.md).

| Responsabilité | Legacy | Symfony |
|---|---|---|
| Actions de génération | `application/controllers/CalendrierDesCommissionsController.php` : `generationconvocAction()`, `generationodjAction()`, `generationpvAction()`, `generationcompterenduAction()` | [`CalendrierDesCommissionsGenerationController`](../../../../src/Controller/Commission/CalendrierDesCommissionsGenerationController.php) |
| Construction des ODT | Templates `application/views/scripts/calendrier-des-commissions/generation*.phtml` | [`CommissionDocumentGenerationService`](../../../../src/Service/Commission/CommissionDocumentGenerationService.php) |
| Données et compétences | Modèles et services appelés par le contrôleur et les templates | [`CommissionDataProvider`](../../../../src/Service/Commission/CommissionDataProvider.php), [`DateCommissionRepository`](../../../../src/Repository/DateCommissionRepository.php), [`CommissionMembreEligibilityChecker`](../../../../src/Service/Commission/CommissionMembreEligibilityChecker.php) |
| Déclenchement et résultats | JavaScript et HTML legacy | [`gestionodj.js`](../../../../public/js/gestionodj.js) et [`gestionodj.html.twig`](../../../../templates/calendrier_des_commissions/gestionodj.html.twig) |

## 1. Réponses HTTP : HTML remplacé par des résultats structurés

Le legacy produit du HTML ; ses templates affichent déjà des messages de succès ou d'erreur par membre. Le rapport initial les décrivait à tort comme un message global unique.

Symfony renvoie :

- Pour une génération traitée : `{summary, results}`. Il n'y a pas de propriété globale `success` dans cette réponse.
- Pour un rejet CSRF ou une date introuvable : `{success: false, summary, results: []}` avec le statut HTTP correspondant.

Chaque résultat comprend `memberId`, `memberLabel`, `status`, `message` et `pieceJointeId`. Les statuts utilisés sont `success`, `error` et, pour certains avertissements ODJ, `warning`. Le compte-rendu utilise `memberId: 0`, car il n'est pas généré par membre.

## 2. Validation de la requête : CSRF et existence de la date

Le contrôleur Symfony exige le privilège `generation_doc_com` et des requêtes POST. Il vérifie :

1. Le jeton CSRF, spécifique à l'action et à l'identifiant de date : rejet en **403 JSON** s'il est invalide.
2. L'existence de la date de commission : rejet en **404 JSON** si elle est absente.

Les jetons sont fournis par `gestionodj.html.twig`. La vérification CSRF est une protection ajoutée par rapport aux actions legacy étudiées ; le rapport ne constitue pas un audit exhaustif des droits ou de la sécurité.

## 3. Dossiers non placés : blocage côté navigateur

Avant l'appel AJAX, `gestionodj.js` vérifie la présence de dossiers dans le panneau `#external-events`. S'il en reste, il affiche un avertissement et n'envoie pas la requête.

Ce contrôle était déjà côté navigateur dans le legacy : il n'a pas été « déplacé » depuis le serveur. Le contrôleur Symfony ne réalise pas cette validation métier. Un appel direct avec les droits et un jeton valide peut donc atteindre le service malgré des dossiers non placés.

La sélection serveur dépend aussi du document : `findDossiersForGeneration()` trie par heure ou par numéro selon le mode de la séance ; pour le PV et le compte-rendu en mode horaire, les dossiers sans heure de début sont exclus.

## 4. Modèles manquants et erreurs de génération

Symfony vérifie les modèles et les chemins avant génération et produit un résultat `error` en cas d'absence. Les exceptions prises en charge pendant la génération sont journalisées et transformées en résultat d'erreur, par membre ou pour le compte-rendu.

Les messages varient selon le document et la cause. Il ne faut pas attendre un message unique « Fichier template introuvable ». Pour une convocation, un modèle non renseigné ou l'absence de dossier concernant le membre peut produire le même message.

Le legacy comportait déjà des vérifications `file_exists()` et des messages d'erreur, notamment pour le PV et le compte-rendu. Il est donc incorrect de résumer tous ses modèles manquants à une exception non gérée et une erreur HTTP 500.

## 5. Résultats à l'écran : notifications persistantes

Les résultats ne sont plus injectés en HTML dans `#infoGeneration`. Le JavaScript utilise les helpers `$.toast`, regroupe les messages par statut et échappe leur contenu.

Les notifications de résultat, de résumé et d'erreur AJAX sont créées avec **`autoClose: false`**. Elles ne disparaissent donc pas automatiquement après 5–8 secondes comme indiqué dans le rapport initial. La notification d'attente est fermée à la réception de la réponse.

Les résultats `error` et `warning` sont présentés comme des avertissements ; les succès utilisent une notification de succès.

## 6. Architecture et contenu : origine legacy, mais code désormais évolué

La construction des ODT est issue des templates legacy, mais elle est maintenant répartie entre le service de génération, les fournisseurs de données et les helpers partagés. Le contrôleur legacy enrichissait déjà les dossiers avant le rendu : cet ordre ne suffit pas à démontrer un nouvel écart de concurrence propre à Symfony.

Le traitement actuel comprend notamment :

- Le chargement par lots des informations d'établissement, documents d'urbanisme, dérogations et prescriptions.
- La résolution des adresses des établissements et de la catégorie effective des cellules ; cette dernière intervient aussi dans le filtrage des membres (RG-ETB-062).
- Le filtrage des convocations et ODJ par `CommissionMembreEligibilityChecker` : type de dossier et compétences manifestation, catégorie/type ou classe.
- Le choix du modèle de convocation en salle pour le type 1, et du modèle de visite pour les types 2 et 3 ; les branches par commune et par groupement sont conservées.
- Les segments de prescriptions réglementaires, d'exploitation et d'amélioration, avec variantes reprises et actuelles.
- Les segments de dérogations et les formulaires personnalisés, ces derniers étant délégués à `OdtWriter`.
- La balise `localSommeil` et les descriptions actualisées des pièces jointes générées.

Les documents restent enregistrés comme pièces jointes associées à la date de commission, avec un chemin fourni par `DataStore`. Ces mécanismes communs ne prouvent pas que chaque balise, filtre, libellé ou rendu est strictement identique au legacy.

## 7. PV : un document par membre sans groupement

`CommissionDataProvider::loadMembresFilesForPv()` sélectionne les membres de la commission dont `ID_GROUPEMENT IS NULL`. `generateProcesVerbal()` parcourt ces membres et génère un PV pour chacun lorsque son modèle est présent et que la génération aboutit.

Le legacy utilisait déjà ce filtre et cette boucle (`generationpvAction()` et `generationpv.phtml`).

**Le résultat n'est donc pas nécessairement un PV unique.** Avec deux membres sans groupement et deux modèles exploitables, le résultat attendu est deux pièces jointes. Les membres avec groupement sont exclus de ce traitement.

## 8. Compte-rendu : un document pour la commission

Le modèle est fourni par `DOCUMENT_CR` de la commission, et non par les membres. Une génération réussie crée une pièce jointe unique, comme dans le legacy.

Si le modèle est absent ou si la génération échoue, le résultat contient une erreur, sans garantie de production d'un document.

## 9. Aucun dossier : ne pas confondre avec aucun résultat

Le résumé « Aucun document à générer. » est produit par le contrôleur lorsque le service renvoie un tableau de résultats vide.

L'absence de dossiers n'entraîne pas systématiquement ce tableau vide : les membres et modèles peuvent conduire à des résultats d'erreur ou à une tentative de génération, selon le type de document. Il ne faut donc pas utiliser « séance sans dossier » comme condition suffisante pour attendre ce seul message.

## Scénarios de vérification recommandés

Ces scénarios ne sont pas présentés comme exécutés lors de cette mise à jour. Utiliser des données et des modèles dédiés ; ne pas retirer un modèle partagé en production pour simuler une erreur.

| Scénario | Conditions | Résultat à vérifier |
|---|---|---|
| Convocation en salle | Type 1, deux membres concernés, modèles valides et dossiers avec adresses exploitables | Deux pièces jointes et résultats de succès, si les modèles sont compatibles |
| Convocation de visite | Type 2 ou 3, membre concerné et modèle valide | Utilisation du modèle de visite |
| Membre avec groupement | Modèle valide et dossiers concernés dans le périmètre du groupement | Utilisation de la branche groupement et contenu territorial correct ; pas de document supplémentaire garanti indépendamment de ces conditions |
| ODJ | Membres et modèles configurés | Documents par membre ; contenu filtré par compétences et périmètre |
| ODJ avec contact communal absent ou ambigu | Branche par commune, nombre de contacts différent de un | Résultat d'avertissement en complément du résultat de génération |
| PV | Deux membres sans groupement avec modèles valides, un membre avec groupement | Deux PV si les générations aboutissent ; aucun pour le membre avec groupement |
| Compte-rendu | Modèle `DOCUMENT_CR` valide | Une pièce jointe si la génération aboutit |
| Modèle manquant | Cas dédié à chaque document | Résultat `error` avec le message correspondant au document et à la cause |
| Aucun dossier | Membres et modèles explicitement fixés pour chaque document | Vérifier les résultats propres au cas ; ne pas imposer systématiquement « Aucun document à générer. » |
| CSRF invalide | Utilisateur autorisé, jeton absent ou invalide | 403 JSON |
| Date inexistante | Utilisateur autorisé, jeton valide pour l'identifiant testé | 404 JSON |
| Dossiers non placés | Dossiers présents dans le panneau gauche | Avertissement et aucun appel AJAX depuis le bouton |
| Notifications | Génération produisant succès, erreur ou avertissement | Messages échappés et notifications de résultat sans fermeture automatique |
| Contenu ODT | Cellule, adresses héritées, locaux à sommeil, prescriptions, dérogations et formulaires | Contrôle des balises et du rendu avec les modèles réellement utilisés |

## Conclusion

Les constats CSRF, réponses JSON, blocage navigateur, exclusion des groupements pour les PV et compte-rendu unique restent applicables. Le nombre de PV, la persistance des notifications, le contrat JSON et le scénario sans dossier ont été rectifiés.

Le rapport décrit l'état des sources au 17 décembre 2026, sans certifier une parité exhaustive des ODT ni qualifier chaque évolution comme une régression.
