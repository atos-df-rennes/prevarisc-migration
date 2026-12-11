# Prevarisc application

Ce dépôt contient l'application Symfony actuelle en production. Il forme, avec `prevarisc-infra/` et `prevarisc-passerelle-platau/`, l'ensemble Prevarisc. L'infrastructure est un dépôt distinct généralement placé au niveau parent ; la passerelle est également un dépôt distinct et sa future intégration à l'application reste envisageable. `prevarisc/` est le dépôt Zend 1.12 gelé : référence historique en lecture seule, jamais modifiée ni livrée.

Un agent est généralement lancé depuis la racine de `prevarisc-migration/`. Ne pas considérer `prevarisc-infra/` comme source du code applicatif : les règles propres à l'application restent dans ce dépôt.

## Stack et conventions

- PHP 8.5, Symfony 7.4, Doctrine ORM 2.20, Twig 3 et PHPUnit 13.
- Préférer les propriétés typées et `readonly`, les propriétés promues, les enums, `match`, l'accès null-safe `?->` et les attributs PHP.
- Préserver le comportement observable existant, sauf décision explicite approuvant une modification.
- Pour un correctif, limiter l'implémentation à la cause identifiée et au périmètre validé. Ne pas ajouter de règle métier, de persistance, d'UX ou de validation optionnelle sans accord.
- Ne pas utiliser Doctrine `findAll()` sans pagination. Ne pas introduire Symfony Messenger, un scheduler ou une autre fonctionnalité nécessitant un processus long.
- Préférer les capacités existantes de Symfony, PHP et du navigateur aux outils maison ou à du JavaScript/CSS substantiel.

## Principes de conception

Appliquer les principes SOLID au nouveau code et guider la refactorisation progressive du code existant :

- **Responsabilité unique** : attribuer à chaque classe une responsabilité cohérente.
- **Ouvert/fermé** : faciliter les extensions pertinentes sans modifier inutilement le code existant.
- **Substitution de Liskov** : une implémentation doit respecter le contrat de son type, sans surprendre ses appelants.
- **Ségrégation des interfaces** : définir des contrats ciblés, sans imposer aux clients des méthodes inutiles.
- **Inversion des dépendances** : découpler les responsabilités de leurs détails d'implémentation lorsque cela apporte un bénéfice concret.

Appliquer ces principes avec pragmatisme, sans multiplier les interfaces ou abstractions sans besoin. Résorber la dette progressivement, dans le périmètre approuvé, sans imposer de refonte globale ni modifier le comportement observable.

## Périmètre et refactorisation

- Les nouvelles fonctionnalités et correctifs applicatifs sont implémentés dans ce dépôt. Ne jamais modifier `prevarisc/`.
- Évaluer le périmètre avant toute refactorisation. Si le changement touche trop de fichiers ou de responsabilités, proposer une version incrémentale centrée sur une responsabilité cohérente.
- Garder séparés les changements approuvés des améliorations optionnelles ou annexes.

## Décisions techniques (ADR)

- Consigner dans `docs/tech/adr/` toute décision technique significative : choix d'architecture, de dépendance structurante ou compromis durable (performance, sécurité, maintenance). Les changements courants sans choix structurant ne nécessitent pas d'ADR.
- Consulter les ADR existants avant de prendre une décision liée. Rédiger l'ADR avec le changement concerné pour garder la trace du contexte, des options envisagées, du choix retenu et de ses raisons, ainsi que des conséquences et limites ; indiquer la date et le statut.
- Suivre la numérotation existante et le nommage `NNNN-titre-en-minuscules-avec-tirets.md`. Si une décision en remplace une autre, conserver l'ancien ADR et relier les deux en signalant le remplacement.

## Git et livrables

- Ne jamais changer ou passer sur une autre branche sans autorisation explicite de l'utilisateur.
- Commiter les changements terminés. Pour les commits demandés ou issus d'un travail terminé, consulter `GIT_FLOW.md` dans `prevarisc-infra/`, utiliser le format Conventional Commits `type(scope): description`, écrire le message en français et ne pas ajouter de trailer `Co-authored-by`.
- Ne pas committer des identifiants, secrets ou fichiers locaux. Le dépôt passe par des dépôts Git séparés pour l'infrastructure, l'application, la passerelle et la référence legacy.

## Validation

- Dans une session locale CLI, exécuter les validations applicatives depuis `prevarisc-infra/` avec les tâches Castor : `castor symfony:validate` pour la validation complète, ou la tâche ciblée appropriée.
- Ne pas remplacer les tâches Castor par les commandes PHP/PHPUnit directement en cas d'environnement bloqué. Signaler le blocage ; une autorisation explicite est nécessaire pour un repli distant ou local direct.
- Le skill `.agents/skills/validate-application/SKILL.md` détaille les tâches, leurs effets et le repli hors environnement infra.
- Les tests applicatifs suivent `.github/instructions/testing.instructions.md`.
- Vérifier uniquement les documents de spécifications affectés pour les modifications fonctionnelles ; les tests unitaires, intégration ou fonctionnels suivent les conventions du dépôt.

## Spécifications fonctionnelles

Toute fonctionnalité, correction ou modification de règle doit être guidée par `docs/specs/INDEX.md` et les modules concernés avant toute modification du code.

Suivre `.agents/skills/specifications-fonctionnelles/SKILL.md` pour distinguer règles confirmées et hypothèses, clarifier les ambiguïtés et mettre à jour les spécifications avant le code et les tests lorsqu'une règle observable change. Une modification purement technique sans effet fonctionnel ne nécessite pas de mise à jour des spécifications. Utiliser `.github/agents/functional-specialist.agent.md` pour l'analyse ou la rédaction fonctionnelle.

## Référence historique

Pour une comparaison historique, utiliser `.agents/skills/analyse-legacy/SKILL.md`. Depuis une installation locale, le dépôt Zend est disponible à `../prevarisc/` sous le niveau infra ; sinon, utiliser uniquement le dépôt GitHub de référence. Ne jamais modifier sa copie locale.

<!-- BEGIN AI_MATE_INSTRUCTIONS -->
AI Mate: project diagnostic tools, exposed through the `vendor/bin/mate` CLI.

- Provenance: this block is generated by `vendor/bin/mate discover`. The tooling is a regular dev dependency of this project, verifiable in `composer.json` (`symfony/ai-mate`); the binary lives at `vendor/bin/mate`.
- Invocation: always run Mate as `vendor/bin/mate`; another interpreter reports on a runtime that is not this application's, and Mate refuses to start under one.
- The tools report measured facts about the running application; prefer them over inferring the same information from reading code. They are described in `mate/AGENT_INSTRUCTIONS.md`.
- Discover the tool surface with `vendor/bin/mate tools:list`, inspect parameters with `tools:inspect <tool>`, and run a tool with `tools:call <tool> --<param>=<value>` (add `--format=json` for machine-readable output).
- Installed extensions: symfony/ai-mate, symfony/ai-monolog-mate-extension, symfony/ai-symfony-mate-extension.
<!-- END AI_MATE_INSTRUCTIONS -->
