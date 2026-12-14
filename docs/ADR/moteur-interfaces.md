# ADR 2 : Le moteur ne connaît que des interfaces

## Pourquoi un ADR ?
C'est le cœur du produit. Ce choix décide si ajouter un service oblige à toucher au moteur.

## Contexte
Le moteur exécute les workflows : condition, puis REActions dans l'ordre.
On prévoit 5 services (Google, Microsoft, Spotify, GitHub, Discord), et d'autres pourraient venir.
Le moteur doit pouvoir être testé sans Google, ni réseau, ni base.

## Alternatives
1. **Le moteur appelle directement les classes des services** (`if google ... elseif discord ...`) :
   rapide à écrire, mais chaque nouveau service modifie le moteur, et on ne peut pas le tester sans les vrais services.
2. **Le moteur ne connaît qu'une interface `Reaction`** que chaque connecteur implémente.

## Décision
Option 2.
- `Modules/Engine/app/Contracts/Reaction.php` : une seule méthode `run(int $userId, array $params): array`.
- `WorkflowRunner` reçoit la liste des REActions disponibles et appelle `run`, sans savoir quel service c'est.
- Règles d'exécution :
  - une seule condition, deux branches (`then` / `else`) qui terminent le workflow ;
  - les `{{ trigger.x }}` / `{{ node_1.x }}` sont remplacés par du texte, jamais exécutés ;
  - une étape qui échoue arrête le run (statut `failed`), les suivantes ne sont pas lancées ;
  - une valeur `{{ }}` introuvable fait échouer le run.

## Conséquences
- Ajouter un service = écrire une classe qui `implements Reaction`, sans toucher au moteur.
- Moteur testé avec de fausses REActions (4 tests, sans réseau ni base).
- Démo de secours possible si Google tombe.
- Les connecteurs de Pierre doivent ajouter `implements Reaction`.
- Pour l'instant, le moteur reçoit le workflow sous forme de tableau PHP : il ne le lit pas encore en base.

## Où le voir
`backend/Modules/Engine/app/WorkflowRunner.php`, `php artisan test` (WorkflowRunnerTest).