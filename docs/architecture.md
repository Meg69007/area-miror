# Architecture

Le serveur est une seule application Laravel, avec une seule base PostgreSQL. Le web et l'app Android ne font qu'afficher : ils passent uniquement par l'API. Les services externes (Google, Microsoft, Spotify, GitHub, Discord) sont reliés en OAuth2.

## Vue d'ensemble

```mermaid
flowchart LR
    subgraph Clients
        WEB["Web<br/>React + Vite"]
        MOB["Android<br/>React Native"]
    end

    subgraph Compose["Docker Compose"]
        API["Laravel · API"]
        WRK["Laravel · worker"]
        SCH["Laravel · planificateur"]
        PG[("PostgreSQL")]
    end

    subgraph Services["Services externes"]
        G["Google"]
        MS["Microsoft"]
        SP["Spotify"]
        GH["GitHub"]
        DC["Discord"]
    end

    WEB --> API
    MOB --> API
    API --> PG
    WRK --> PG
    SCH --> PG
    SCH -- "vérifie les Actions" --> Services
    WRK -- "lance les REActions" --> Services
```

Le même code Laravel tourne trois fois :

- **l'API** répond au web et au mobile, et sert sa documentation OpenAPI sur `/docs` ;
- **le planificateur** interroge régulièrement les services pour voir si une Action s'est produite ;
- **le worker** exécute les workflows en arrière-plan.

Comme ce sont des processus séparés, les workflows tournent même quand personne n'a l'app ouverte. On peut aussi redémarrer le worker sans couper l'API : le travail en attente reste dans la base et reprend au redémarrage.

PostgreSQL garde toutes les données **et** la file des tâches à exécuter. Avoir les deux au même endroit, c'est ce qui nous permet d'enregistrer un événement et sa tâche d'un seul coup : soit les deux existent, soit aucun.

## Comment le code est organisé

On mélange deux approches, chacune pour régler un problème précis.

**Un monolithe découpé en modules.** Un seul projet à lancer, une seule base, mais le code est rangé par domaine : comptes, services connectés, workflows, moteur, connecteurs. On reste simples à déployer, et chacun peut travailler dans son module sans marcher sur les autres.

Concrètement, on utilise le paquet **laravel-modules** (nwidart) : chaque module est un dossier `Modules/<Nom>` qui a ses propres routes, contrôleurs, modèles, migrations et tests.

**Un cœur hexagonal pour le moteur et les connecteurs.** Le moteur ne connaît aucun service : il parle seulement à des interfaces. Chaque service les implémente de son côté. Ça règle deux problèmes :

- ajouter un service ne touche pas au moteur ;
- on peut tester le moteur avec de faux services, sans base ni réseau, et garder une démo de secours si un vrai service tombe.

Le reste du code (comptes, connexions aux services) reste du Laravel classique. Ces modules n'ont pas de logique à protéger, et y mettre des interfaces partout ferait juste plus de code.

**Du MVC, sans vue.** Dans chaque module, une requête suit le chemin classique de Laravel : la route appelle un contrôleur, qui passe la main à une classe qui contient la logique, qui lit ou écrit les modèles. Il n'y a pas de vue : le serveur répond en JSON, et c'est le web ou le mobile qui affiche.

Un module ne va jamais lire les tables d'un autre, et le moteur n'importe aucun connecteur. Ces règles sont vérifiées par des tests d'architecture (Pest) : si quelqu'un les casse, la CI échoue.

## L'équipe

| Membre | Rôle | S'occupe de |
|---|---|---|
| Gabriel | Base de données, sécurité, back | PostgreSQL, modèle de données, file de jobs, Docker Compose, CI |
| Mathieu | Back et sécurité | Projet Laravel, moteur de workflow, API et doc OpenAPI, connexion des utilisateurs |
| Pierre | API externes | Connecteurs Google, Microsoft, Spotify, GitHub, Discord |
| Hugo | Front-end | Site web (React), app mobile (React Native), traductions, accessibilité |
