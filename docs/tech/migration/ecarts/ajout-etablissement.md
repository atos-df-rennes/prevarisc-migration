# Rapport d'écarts — Ajout d'un établissement

**Périmètre :** formulaire de création, valeurs conseillées et sauvegarde d'un établissement

**Rapport initial :** 13 mai 2026 — tâches T0–T14

**Dernière vérification des sources :** 17 décembre 2026

**Statut :** comparaison documentaire ; aucune modification du comportement décidée par ce rapport

## Portée et références

La référence historique est le dépôt Zend figé `atos-df-rennes/prevarisc`, consulté dans `../prevarisc`. Les chemins legacy ci-dessous sont relatifs à ce dépôt.

La vérification porte sur les sources, sans parcours navigateur ni comparaison sur les données d'un client. Elle ne certifie pas une équivalence exhaustive de tous les cas limites. Les anciennes mentions « écart accepté » ne constituent pas une décision encore applicable : plusieurs fonctionnalités décrites comme absentes sont désormais implémentées.

Références fonctionnelles : [MOD-01 — Établissements](../../../specs/MOD-01-ETABLISSEMENTS.md), notamment RG-ETB-047 à RG-ETB-049 pour les valeurs conseillées et RG-ETB-062 pour la catégorie effective des cellules.

| Responsabilité | Legacy | Symfony |
|---|---|---|
| Formulaire et création | `application/controllers/EtablissementController.php`, `indexAction()` | [`EtablissementController::add()`](../../../../src/Controller/Etablissement/EtablissementController.php) |
| Valeurs conseillées | `application/services/Etablissement.php`, `getDefaultValues()`, exposé par le service API | [`Controller/Api/EtablissementController`](../../../../src/Controller/Api/EtablissementController.php), `defaultsValues()` et `computeDefaultValues()` |
| Sauvegarde | `application/services/Etablissement.php`, `save()` | [`Service/Etablissement::save()`](../../../../src/Service/Etablissement.php) et [`EtablissementPersistenceService`](../../../../src/Service/EtablissementPersistenceService.php) |

## 1. Commission suggérée : calcul métier présent

Le rapport initial décrivait un simple héritage de la commission du père et un calcul réglementaire restant à développer. Ce constat est obsolète.

Comme dans `Service_Etablissement::getDefaultValues()` du legacy :

- Pour un **ERP**, la commission du père est proposée si disponible ; sinon, le calcul utilise la commune, la catégorie, le type et la présence de locaux à sommeil.
- Pour un **IGH**, la commission du père est proposée si disponible ; sinon, le calcul utilise la commune et la classe.

Les méthodes Symfony `getCommission()` et `getCommissionIGH()` interrogent les règles de compétence et prennent en compte les communes et groupements. Le mécanisme de suggestion n'est donc plus limité au père. La parité de chaque combinaison de règles n'a pas été vérifiée sur des données réelles.

## 2. Préventionnistes suggérés : fonctionnalité présente

Le rapport initial indiquait un tableau vide systématique. Ce constat est obsolète.

`getPrev()` utilise les méthodes de [`UtilisateurRepository`](../../../../src/Repository/UtilisateurRepository.php) :

- **Site** : préventionnistes des groupements couvrant la commune.
- **Cellule** : préventionnistes du père.
- **Autres genres** : préventionnistes du père en priorité, puis ceux des groupements de la commune si aucune suggestion n'est trouvée auprès du père.

Pour le père, les suggestions concernent les utilisateurs actifs de la dernière fiche, sans doublon et triés par nom puis prénom. Pour la commune, elles couvrent tous les groupements concernés, sans doublon, triées par type de groupement, libellé du groupement puis nom, sans filtre sur les comptes actifs.

Le formulaire [`form.html.twig`](../../../../templates/etablissement/form.html.twig) exploite ces suggestions dans la confirmation des valeurs conseillées. Leur absence ne doit plus être présentée comme une limitation acceptée de la migration.

## 3. Types de local à sommeil : configuration conservée

Le legacy lit la variable d'environnement `PREVARISC_LOCAL_SOMMEIL_TYPES` avec `getenv()`, puis utilise `[7, 11]` par défaut. Il ne s'agit pas d'une constante PHP.

Symfony expose cette variable via le paramètre `app.local_sommeil_types`, avec la valeur par défaut `7;11`, dans [`config/prevarisc.php`](../../../../config/prevarisc.php). Les identifiants restent séparés par `;`. Le mécanisme de configuration change, mais les types proposés par défaut sont conservés.

## 4. Numéro d'établissement : repli sur l'identifiant conservé

Le numéro fourni par l'utilisateur est conservé. S'il est absent, l'identifiant généré de l'établissement sert de numéro.

Dans Symfony, un premier `flush()` obtient l'identifiant ; `setNumero()` est ensuite appelé avant le `flush()` final de la création. Il s'agit d'un mécanisme de valeur par défaut, pas d'une validation supplémentaire du numéro.

## 5. Catégorie des cellules : distinguer stockage et lecture

L'ancienne affirmation « propagation identique vers les cellules enfants » ne décrit pas le code Symfony actuel.

Le service legacy contient des tentatives de copie de catégorie lors du rattachement d'enfants et du choix d'un père (`Service_Etablissement::save()`, autour des lignes 1165–1205). Elles ne permettent pas de conclure à un héritage stocké systématique : les spécifications signalent notamment les limites de ces anciens traitements (RG-ETB-028 et RG-ETB-029).

Dans Symfony, `persistEtablissementsLies()` et `persistPere()` enregistrent les relations et contrôlent la compatibilité des genres, sans recopier la catégorie dans les fiches des cellules.

La règle actuelle est la **catégorie effective à la lecture** (RG-ETB-062) : une cellule avec un parent direct non supprimé utilise la catégorie de la dernière fiche de ce parent, même si cette catégorie est vide. Sans parent non supprimé, elle conserve sa catégorie propre. Il ne faut donc pas utiliser une propagation en base comme résultat attendu.

## 6. Bootstrap 2 vers Bootstrap 3 : adaptation de présentation

Les templates utilisent la grille et les composants Bootstrap 3 (`row`, `col-md-*`, modales et contrôles de formulaire adaptés), au lieu des conventions Bootstrap 2 du legacy (`row-fluid`, `span*`, notamment).

C'est une adaptation technique de l'interface, pas une règle métier. L'équivalence visuelle et responsive complète n'a pas été vérifiée dans cette revue.

## 7. Sections du formulaire selon le genre : JavaScript toujours inline

Le masquage et l'affichage des sections restent pilotés par jQuery et un `switch` sur le genre.

Le code Symfony se trouve dans [`templates/etablissement/form.html.twig`](../../../../templates/etablissement/form.html.twig), et non dans `_form.html.twig` comme indiqué initialement. Ce dernier porte le balisage du formulaire. Aucune externalisation du JavaScript n'est décidée par ce rapport.

## 8. Géolocalisation : Nominatim existait déjà

| Fournisseur | Legacy | Symfony |
|---|---|---|
| IGN | SDK Géoportail 2D | SDK chargé par `form.html.twig` lorsque configuré |
| Geoconcept | Intégration configurable | Intégration configurable via les paramètres `app.geoconcept_*` |
| Nominatim | Déjà présent : `application/views/scripts/etablissement/edit.phtml`, bouton et appel `/search` | Bouton de géolocalisation et appel à Nominatim conservés |

Nominatim n'est pas un enrichissement introduit par Symfony. La disponibilité des services externes et leur configuration déployée n'ont pas été vérifiées.

## 9. Transactions : annulation explicite conservée

Le legacy utilise `beginTransaction()`, `commit()` et `rollBack()` de l'adaptateur Zend.

Symfony utilise les mêmes opérations au niveau de la connexion DBAL dans `Service/Etablissement::save()`, autour des persistances et des `flush()` ORM. Le bloc `catch` annule la transaction et relance l'exception. Ce constat décrit le traitement explicite ; aucun scénario d'échec transactionnel n'a été exécuté.

## 10. Autorisation de création : privilège requis

Le contrôle actuel n'est pas un `EtablissementCreationVoter` avec l'attribut `create_ets`.

`EtablissementController::add()` exige [`EtablissementVoter::CREATE`](../../../../src/Security/Voter/Etablissement/EtablissementVoter.php), dont la valeur est **`add_etablissement`**. Le contrôle est effectué par [`PrivilegeVoter`](../../../../src/Security/Voter/PrivilegeVoter.php), qui vérifie que le groupe de l'utilisateur possède ce privilège.

Être authentifié et appartenir à un groupe ne suffit donc pas. Le mécanisme ACL legacy est remplacé par les voters Symfony ; une équivalence de toutes les configurations de droits n'est pas certifiée ici.

## Conclusion

Les deux limitations principales du rapport initial — calcul de commission simplifié et préventionnistes absents — ne sont plus d'actualité. Les descriptions de la catégorie des cellules, de Nominatim et de l'autorisation de création devaient également être corrigées.

Ce rapport décrit l'état des sources au 17 décembre 2026. Il ne constitue ni une liste de régressions ouvertes ni une validation exhaustive de parité avec le legacy.
