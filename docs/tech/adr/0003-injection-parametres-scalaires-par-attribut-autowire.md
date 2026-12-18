# ADR 0003 — Injection des paramètres scalaires par attribut Autowire

- **Statut** : accepté
- **Date** : 2026-12-18

## Contexte

Les paramètres applicatifs sont définis dans la configuration Symfony, notamment à partir des variables d'environnement. Certains arguments scalaires des services étaient associés à ces paramètres dans `config/services.php` par des appels `->arg()`. Leur provenance n'était donc pas visible dans le constructeur du service.

L'application utilise déjà `#[Autowire(param: '...')]` pour certains paramètres. Le refactor doit conserver les mêmes valeurs injectées et le comportement existant.

## Options envisagées

- Conserver les `->arg()` : le câblage reste centralisé, mais il faut consulter la configuration pour connaître la provenance de l'argument.
- Utiliser des `bind` globaux : la configuration est partagée, mais la liaison dépend du nom ou du type de l'argument et reste implicite dans le service.
- Utiliser `#[Autowire(param: '...')]` : la dépendance est visible au point d'injection, au prix d'une dépendance explicite du service à l'attribut Symfony et de la répétition du nom du paramètre.

## Décision

Privilégier `#[Autowire(param: '...')]` sur les arguments scalaires associés directement à un paramètre Symfony. Les valeurs et leur définition restent dans la configuration ; seul leur point d'injection est déplacé. Une même valeur consommée par plusieurs services est déclarée sur chaque argument concerné.

Les `bind` globaux existants ne sont pas migrés dans ce lot. Les références de services, fabriques, expressions conditionnelles et autres assemblages spécifiques restent dans la configuration. Les paramètres non scalaires, notamment l'enum de chiffrement LDAP, ne sont pas concernés par ce refactor.

## Conséquences et limites

Les dépendances scalaires sont plus faciles à retrouver et un changement de nom d'argument ne rompt plus sa liaison par `->arg()`. En contrepartie, les classes concernées dépendent des attributs de l'injection de dépendances Symfony.

Les signatures et valeurs par défaut des constructeurs sont conservées. Les `bind` globaux restent implicites et nécessiteraient une étude distincte avant migration, notamment pour les chemins composés et les arguments d'actions de contrôleur.
