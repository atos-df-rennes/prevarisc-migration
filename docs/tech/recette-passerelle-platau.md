# Recette des commandes Plat'AU intégrées

Les commandes ci-dessous sont intégrées à Prevarisc sur `develop`. La passerelle autonome reste utilisable pendant la coexistence en 3.x ; l'intégration ne bascule pas les crons. Exécuter chaque commande depuis le conteneur de services Symfony et simuler le réseau à la frontière HTTP. Les attentes portent sur ce que l'opérateur voit, ce que Plat'AU reçoit et, pour les commandes d'écriture, ce qui reste dans Prevarisc. Une réponse simulée ne valide ni les habilitations d'un SDIS ni son réseau.

| Traitement | Scénarios de recette | Preuve recherchée |
|---|---|---|
| 1 — `details-consultation` | Jeton PISTE, recherche par identifiant, affichage complet ou ciblé, résultat vide, refus, renouvellement et reprises bornées | Avec une réponse synthétique conforme à la structure v13, l'alias et la commande intégrée produisent le détail attendu. Une panne n'est pas affichée comme un résultat vide. |
| 2 — Réception des consultations | Notification initiale, pagination, offset, consultation déjà reçue, erreur après création du dossier, rejeu | Vérifier les lignes produites dans la base de test et l'état de reprise observé dans la passerelle, sans inventer une garantie d'idempotence. |
| 3 — Réception des pièces | Liste vide, téléchargement, pièce déjà reçue, échec de stockage, rejeu | Comparer les lignes **et** les fichiers dans un stockage temporaire. Avant bascule, vérifier séparément que l'application peut lire une pièce historique sur le volume cible. |
| 4 — Envoi de PEC | Dossier éligible ou non, calcul du délai, avec ou sans documents, dépôt partiel, acceptation, refus, erreur de transport | Comparer les dates, les références des fichiers déposés, le corps de la PEC et les statuts en base. Aucun envoi réel pour comparer les moteurs. |
| 5 — Envoi d'avis | Avec et sans pièces, ticket de dépôt, échec de dépôt, refus d'avis et renvoi | Vérifier l'ordre des appels, les transitions de statut et l'absence de jeton Plat'AU dans les appels au stockage tiers. |
| 6 — Retour de versement des documents | Succès, échec, code 9, document inconnu, rejeu | Vérifier les statuts de la pièce et de sa consultation. La lecture ne dépose ni ne transmet rien. |
| 7 — `healthcheck` | État distant disponible ou dégradé, refus PISTE, base inaccessible ou schéma incomplet | Les trois confirmations apparaissent dans l'ordre en cas de succès ; un échec interrompt le diagnostic. |
| 8 — `import` et `import-pieces` **(dépréciées)** | Lot vide, pagination, dossier existant ou absent, échec individuel et rejeu | Vérifier le filtre distant, les dossiers et fichiers créés sans notification, ainsi que l'avertissement avec chaque nom de commande. |
| 9 — `details-avis` | Recherche paginée, avis multiples, champ ciblé, absence et refus | Seul le dernier avis de la consultation est affiché, sans versement. |
| 10 — `enroler-acteur` | Premier enrôlement sans identifiant acteur, libellé invalide, refus et réponse incomplète | Un seul service consultable demandé ; les erreurs métier restent un échec et sont affichées avec l'identifiant s'il est retourné. |
| 11 — `renvoi-erreurs` | Lot vide, PEC et avis à reprendre, erreur individuelle | Vérifier les cibles, l'ordre PEC puis avis et la poursuite du lot sans forcer l'éligibilité des exports. |

Pour chaque traitement, partir des routes effectivement utilisées et de leur schéma dans le contrat **Démat.ADS v13**. Utiliser les nomenclatures **v13.9** lorsque le traitement interprète un code. Les jeux de données doivent être synthétiques ou anonymisés ; aucun identifiant de connexion réel dans les tests. Les scénarios ci-dessous permettent aussi de vérifier la parité avec la passerelle autonome ; leur présence ne prouve pas qu'une recette a été exécutée.

## Vérifier la lecture d'une consultation

- Dans le dépôt d'infrastructure, `castor symfony:validate` exécute les contrôles et la suite PHPUnit par défaut. Les tests de commande doivent en faire partie, sans groupe `functional` historique.
- La lecture par identifiant utilise **`POST /dau/consultations/recherche`**, avec le critère `criteresSurConsultations.idConsultation`. Ce `POST` de recherche n'est pas une transmission métier. La fixture conserve l'enveloppe `nombrePages` / `resultats` et la liste imbriquée `dossier.consultations`.

## Utilisation par l'exploitant

```shell
bin/console --env=prod platau:details-consultation <identifiant>
bin/console --env=prod details-consultation <identifiant> --champ=dossier.consultations.0.dtLimiteDeReponse
```

Remplacer `<identifiant>` par celui de la consultation. `details-consultation` est l'alias historique. `--env` (ou `-e`) est une option globale de Symfony : elle sélectionne l'environnement de **Prevarisc**, pas une plateforme Plat'AU de test. Utiliser `--env=prevision` si ce service dispose de cet environnement sur l'installation. Sans l'option, c'est l'environnement configuré par `APP_ENV` qui s'applique. Les identifiants PISTE et l'acteur Plat'AU doivent être configurés pour le service sélectionné ; il n'y a pas d'option `--config` dans la commande intégrée.

Sans `--champ`, la commande affiche une ligne `chemin : valeur` par champ. Les points séparent les niveaux et les indices de liste (`0` pour le premier élément). Un champ absent affiche `Aucune donnée` sans erreur. Une consultation introuvable ou une lecture refusée produit un diagnostic et un code de sortie non nul.

**En cas de `401`, identifier le service qui refuse l'appel :**

- **PISTE** authentifie l'application avec ses identifiants client (HTTP Basic sur HTTPS) pour délivrer un jeton. Si PISTE les refuse, vérifier `PISTE_CLIENT_ID` et `PISTE_CLIENT_SECRET` dans la configuration effective de l'environnement, puis relancer.
- **Plat'AU** reçoit le jeton (`Authorization: Bearer …`) et l'identifiant d'acteur. Au premier `401` de Plat'AU, la commande écarte le jeton et réessaie avec un nouveau. Au second, elle écarte aussi ce dernier jeton et s'arrête. Il n'y a ni verrouillage local ni purge manuelle à effectuer avant une nouvelle exécution.

Un `403` indique un accès refusé : vérifier les habilitations auprès du service indiqué et, pour Plat'AU, l'acteur configuré. Les diagnostics HTTP indiquent le service et le statut, sans reproduire le corps de la réponse. En cas d'erreur de transport, la commande indique le service injoignable sans afficher le détail réseau ou les paramètres du proxy.

## Rejouer la réception des consultations

Effectuer la recette sur la base de test habituelle. Vérifier les URL PISTE et Plat'AU, l'acteur et la base effectivement configurés : `--env` sélectionne l'environnement Symfony, mais n'isole pas à lui seul la plateforme, l'acteur ou la base. Ne pas modifier le cron historique.

1. Configurer les accès PISTE et Plat'AU et `PREVARISC_DB_PLATAU_USER_ID`, l'identifiant d'un utilisateur technique existant dans la base de test.
2. Dans cet environnement, exécuter `bin/console platau:lecture-notifications` (alias `lecture-notifications`), éventuellement avec `--env=…`. Sans `--offset`, la plateforme retourne les notifications jamais récupérées pour l'acteur. La commande traite un lot : l'événement consultation `6/19` crée un dossier et importe ses pièces initiales ; les événements de pièce `5/15`, `5/17` et `5/71` complètent les dossiers déjà présents.
3. Vérifier le dossier d'étude, sa nature, le numéro d'urbanisme lorsqu'il est fourni, la date de réponse attendue et la PEC en attente de complétude. Aucune PEC ni aucun avis ne doit être transmis à Plat'AU.

Pour un rejeu sur la base de test, `bin/console platau:lecture-notifications --offset=42` demande le lot **à partir** de 42, pas la seule notification 42. Une consultation déjà présente est ignorée. Si une erreur survient avant la validation de la création du dossier, le rejeu peut retenter l'import. Si le dossier a été validé mais que l'initialisation de la PEC a échoué, le rejeu ne la répare pas. Contrôler les diagnostics de chaque notification, pas uniquement le code de sortie.

Les messages d'erreur peuvent contenir des données techniques ou des données de dossier : protéger l'accès à la sortie et aux journaux de la commande.

### Vérifier la réception des pièces

Utiliser un stockage de recette isolé (`PREVARISC_REAL_DATA_PATH`) et vérifier les droits d'écriture du compte qui exécute la commande. Une base de test seule n'isole ni les fichiers ni le flux de notifications.

1. Pour une nouvelle consultation avec pièces, comparer la liste renvoyée par `GET /dau/dossiers/{idDossier}/pieces` avec l'onglet **Pièces jointes**. Vérifier le nom versionné, les métadonnées, le lien `dossierpj` et le contenu du fichier téléchargé depuis Prevarisc. Une liste vide ne doit produire ni ligne ni fichier.
2. Pour une notification de pièce ultérieure, vérifier que seule la pièce désignée est ajoutée, à chaque consultation du dossier Plat'AU déjà importée. Rejouer depuis l'offset : les lignes et fichiers déjà présents doivent rester inchangés.
3. En cas d'échec de stockage, vérifier l'absence de nouvelle pièce et de liaison pour la tentative. Après correction, rejouer la **notification de pièce**. Rejouer une **notification de consultation** déjà importée ne reprend pas les pièces initiales manquantes.

**Avant toute bascule**, télécharger depuis l'interface une pièce historique connue sur le volume cible, avec le compte et la configuration prévus en exploitation. Un fichier nouvellement créé ou un test automatisé sur un volume temporaire ne prouve pas que l'ancien volume est monté. Ne pas changer le cron pendant la recette.

## Vérifier l'envoi d'une PEC

`bin/console platau:export-pec` (alias `export-pec`) traite le lot de consultations. `--consultation-id=<identifiant>` limite le traitement à une consultation ; `--delai-reponse=10` remplace son délai par dix jours calendaires. **Ce n'est pas un mode simulation**, même avec un identifiant ciblé : utiliser la base et le stockage de recette et simuler PISTE, Plat'AU, Syncplicity et le stockage du ticket. Ne pas activer le cron intégré en parallèle de la passerelle.

1. Comparer une PEC positive, une PEC négative avec observations et un renvoi daté. Contrôler les versions de dossier et de consultation, l'acteur, l'auteur, la date de PEC et l'échéance du `POST /dau/pecMetier/consultations`.
2. Marquer deux pièces en attente, puis simuler l'échec de dépôt de la première. Seule la seconde doit apparaître dans la PEC (type documentaire `47`) et recevoir son propre `idDocument`. Vérifier que le dépôt utilise le ticket Syncplicity, pas le jeton Plat'AU. Sans configuration Syncplicity, les fichiers restent en attente et la PEC peut partir seule.
3. Retirer la complétude en laissant une pièce en attente. La commande ne doit ni demander de ticket ni transmettre la PEC. Une consultation refusée n'est traitée qu'en renvoi ou en erreur.
4. Distinguer une PEC **négative acceptée** (PEC transmise, avis en cours, aucun avis envoyé) d'un **refus de transmission** (PEC en erreur). Lire les diagnostics de chaque consultation, pas uniquement le code de sortie. Après une rupture réseau pendant l'envoi, vérifier l'état distant avant toute relance : le client peut avoir perdu la réponse alors que la plateforme a reçu la PEC.

Le dépôt réussi laisse la pièce en attente de retour. La PEC ne transmet jamais l'avis.

## Vérifier l'envoi d'un avis

`bin/console platau:export-avis` (alias `export-avis`) traite le lot. `--consultation-id=<identifiant>` cible une consultation **sans forcer son éligibilité**. Ces commandes ne simulent pas l'envoi. Utiliser une base et un stockage de recette isolés et simuler PISTE, Plat'AU, Syncplicity et le stockage indiqué par le ticket. Ne pas exécuter les deux passerelles en parallèle.

1. Préparer un dossier pris en compte (état distant `3`) avec un avis favorable sans prescription ni pièce. Vérifier le `POST /dau/avis` : identifiant et version du dossier, identifiant de consultation, avis simple et exprès, nature `1`, texte contenant « RAS ». Refaire avec prescriptions : nature `2` et libellés du dossier. Pour les avis défavorable et « pas d'avis », attendre respectivement `3` et `6`.
2. Laisser une pièce en attente sur un dossier sans avis de commission, ou sur une consultation déjà traitée sans renvoi ni erreur. Même ciblée, la commande ne doit demander aucun ticket, verser aucun avis ni modifier la pièce.
3. Sur un dossier éligible avec deux pièces, refuser le premier ticket et accepter le second dépôt. Contrôler que le stockage reçoit le ticket, jamais le jeton Plat'AU. Seule la seconde pièce (type `9`) figure dans l'avis et reçoit son `idDocument` ; la première reste en erreur.
4. Refuser un avis après dépôt : vérifier l'avis en erreur, la PEC inchangée et les pièces déposées remises en attente. Accepter au contraire l'avis avec un retour documentaire incomplet : l'avis reste traité, l'anomalie est signalée, aucun identifiant ambigu n'est enregistré.
5. Demander un renvoi sur une consultation traitée (état `6`). Vérifier `dtAvis` : date locale précédente, sinon date de l'avis distant de cette consultation. Après acceptation, `DATE_AVIS` indique le jour de transmission. Si une consultation apparaît à la fois dans la recherche distante et la liste locale de reprises, un seul versement doit partir.

Lire les diagnostics par consultation. Après perte de la réponse à un versement, contrôler l'état distant avant toute relance : une erreur locale ne prouve pas que Plat'AU a refusé l'avis. L'export n'active pas le cron ; les notifications documentaires `84`/`85` sont traitées par la lecture des notifications.

## Vérifier le retour de versement des pièces

Sur la base de recette, partir d'une pièce exportée avec une PEC ou un avis, en attente de retour et portant l'`idDocument` retourné. Simuler `GET /dau/notifications` et ses nomenclatures, puis exécuter `bin/console platau:lecture-notifications`. Ne pas consommer le flux de production.

1. Simuler un document (`idTypeObjetMetier: 31`) dont `idElementConcerne` est cet `idDocument`. Avec l'événement `84`, vérifier « Envoyée » ; avec `85`, vérifier « En erreur » et le motif `txErreur` (ou « Erreur inconnue »). Les statuts et dates de la consultation ne changent pas.
2. Pour un `85` portant le code 9, vérifier la remise en attente d'envoi de la pièce et la demande de renvoi sur l'avis en priorité, sinon sur la PEC. Sans consultation ou objet identifiable, seule la pièce passe en erreur. Aucun envoi ne part pendant la lecture.
3. Rejouer depuis l'offset de la notification : les statuts restent inchangés. Vérifier également qu'un identifiant inconnu ou ambigu est signalé sans interrompre le lot. Ne pas basculer le cron à l'issue de ce seul contrôle.

## Vérifier la commande healthcheck

Exécuter `bin/console --env=prod platau:healthcheck` (alias `healthcheck`) avec la configuration du service à vérifier. Contrairement à l'indicateur web, cette commande utilise les mêmes accès PISTE et Plat'AU que les exports, pas le fichier JSON de la passerelle. `--env` sélectionne la configuration Symfony ; il ne garantit pas que la plateforme est une plateforme de test.

Vérifier l'environnement Symfony, le client et l'acteur dans l'en-tête. Attendre les trois étapes `OK` (Plat'AU, connexion à la base Prevarisc, schéma), puis « Les trois contrôles ont réussi. » et un code `0`. En recette, simuler un `etatBdd: false`, puis un refus PISTE : le code doit être `1` et aucune validation locale ne doit être annoncée. Avec une base de recette vide mais accessible, seul le contrôle du schéma doit échouer. Le diagnostic reste lisible sur la sortie standard, y compris avec `--no-ansi > healthcheck.log`. Ne pas altérer un schéma en service pour cet essai. La mention Syncplicity indique sa configuration, pas sa disponibilité ; ce diagnostic ne consomme aucune notification et n'envoie ni PEC, ni avis, ni pièce.

## Vérifier les imports dépréciés

Le parcours normal reste `platau:lecture-notifications`. Les deux commandes historiques sont conservées pour les installations qui les utilisent encore et le diagnostic ponctuel. **Ce ne sont pas des simulations** : isoler la base et le volume de pièces, simuler le réseau et ne pas modifier le cron. Utiliser la configuration de l'environnement Symfony (`--env`, pas `--config`).

1. Exécuter `bin/console help import`, puis `bin/console platau:import`. Vérifier que l'aide et l'exécution indiquent la dépréciation et le remplacement. Simuler deux pages à l'état `1` (« Versée »), dont une consultation déjà présente. Seuls les nouveaux dossiers doivent être créés, sans date de notification, avec PEC en attente et sans téléchargement de pièce.
2. Exécuter `bin/console platau:import-pieces` (alias `import-pieces`). La recherche porte sur l'état `3`. Un dossier absent n'est pas créé. Pour un dossier présent, faire échouer une pièce puis réussir la suivante : contrôler le diagnostic, le fichier et sa liaison, sans date de notification. Rejouer : la pièce réussie ne doit pas être téléchargée à nouveau.
3. Exécuter `bin/console import-pieces --force-non-pec` : vérifier que seul l'état `1` est demandé, pas les états `1` et `3` ensemble. Pour chacune des deux commandes, distinguer une recherche vide (succès) d'une recherche refusée (échec). Lire les diagnostics individuels même si le code de sortie est `0`.

## Vérifier le détail d'un avis

1. Exécuter `bin/console platau:details-avis <identifiant-de-consultation>` avec les accès de recette. Simuler deux pages de `POST /dau/avis/recherche` : vérifier le critère `criteresSurConsultations.idConsultation` et l'affichage du seul dernier avis correspondant, sans enveloppe `dossier.avis` ni tri par date.
2. Rejouer avec `bin/console details-avis <identifiant-de-consultation> --champ=documents.0.idDocument`. Vérifier le champ, puis un chemin absent (« Aucune donnée », code `0`).
3. Simuler une recherche vide puis un refus HTTP : attendre deux diagnostics distincts et un code `1` dans les deux cas. Aucun appel de versement ni aucune écriture métier ne sont attendus. Protéger la sortie, qui peut contenir le texte de l'avis.

## Vérifier l'enrôlement d'un acteur

**Cette commande crée un acteur distant.** Simuler PISTE et Plat'AU pour la recette ; `--env` n'est pas un mode simulation.

1. Sans `PLATAU_ID_ACTEUR_APPELANT`, exécuter `bin/console platau:enroler-acteur --designation=SDIS-Test --mail=contact@example.test --siren=012345678`. Vérifier le `POST /dau/enrolement/acteurs` avec jeton PISTE, sans en-tête acteur. Dans `servicesConsultables`, attendre un seul service, le SIREN avec son zéro initial et le triplet `Prevarisc` / `3` / `13`.
2. Simuler un HTTP `200` contenant `servicesConsultables: [{"idActeur":"ACT-TEST"}]` : la commande doit afficher `ACT-TEST`. En exploitation, reporter l'identifiant confirmé dans `PLATAU_ID_ACTEUR_APPELANT` ; la commande ne change pas la configuration.
3. Vérifier l'alias `enroler-acteur` avec une désignation contenant un espace : échec avant PISTE, sans normalisation. Simuler ensuite un refus HTTP, un retour sans identifiant et une perte de réponse : aucun succès annoncé. Avant de relancer après une réponse perdue, vérifier si l'acteur existe déjà.

## Vérifier le renvoi des erreurs

`bin/console platau:renvoi-erreurs` (alias `renvoi-erreurs`) peut transmettre des PEC, des avis et leurs pièces. Isoler la base et le stockage, simuler le réseau et ne pas activer de cron. La commande utilise l'environnement Symfony, sans `--config`.

1. Sans dossier à reprendre, vérifier les deux compteurs à zéro et l'absence d'appel réseau.
2. Préparer une PEC en erreur avec complétude renseignée et un avis à renvoyer avec avis de commission. Vérifier les compteurs puis les exports ciblés, PEC avant avis. Une PEC sans complétude ou un avis sans avis de commission n'entre pas dans les compteurs.
3. Simuler une recherche de PEC refusée : son diagnostic doit rester visible et l'avis suivant doit encore être traité. Vérifier les statuts en base plutôt que le seul code de sortie. En cas de perte de réponse à un versement, vérifier l'état distant avant toute relance.
