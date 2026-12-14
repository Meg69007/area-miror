# ADR 1 : Un monolithe découpé en modules

## Pourquoi un ADR ?
Ce choix décide comment tout le back est rangé, déployé et partagé entre 4 personnes. Le changer plus tard coûterait cher.

## Contexte
4 personnes travaillent en parallèle sur le back (comptes, services, workflows, moteur, connecteurs).
On a environ 8 semaines, et tout doit se lancer avec Docker Compose.

## Alternatives
1. **Monolithe classique** (tout dans `app/`) : simple, mais le code se mélange vite et on se marche dessus.
2. **Microservices** (un projet par domaine) : bien séparé, mais plusieurs projets, plusieurs bases et des appels réseau entre eux. Trop lourd pour 4 personnes en 8 semaines.
3. **Monolithe modulaire** (un seul projet, rangé en modules).

## Décision
Option 3, avec le paquet `nwidart/laravel-modules`.
5 modules : Accounts, Services, Workflows, Engine, Connectors.

## Conséquences
- Un seul projet, une seule base, un seul `docker compose up`.
- Chacun travaille dans son module.
- Un paquet en plus, et une config `merge-plugin` dans `composer.json`.
- Les frontières ne sont pas imposées par le code : il faut respecter la règle
« un module ne lit pas les tables d'un autre » (à vérifier plus tard par des tests d'architecture).
-  Les modules générés contiennent des fichiers inutiles (vues, assets), à nettoyer.

## Où le voir
`backend/Modules/`, `php artisan module:list`.