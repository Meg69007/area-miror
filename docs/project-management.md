# Organisation du projet

## L'équipe

| Membre | Rôle | S'occupe de |
|---|---|---|
| Gabriel | Base de données, sécurité, back | PostgreSQL, modèle de données, file de jobs, Docker Compose, CI |
| Mathieu | Back et sécurité | Projet Laravel, moteur de workflow, API et doc OpenAPI, connexion des utilisateurs |
| Pierre | API externes | Connecteurs Google, Microsoft, Spotify, GitHub, Discord |
| Hugo | Front-end | Site web (React), app mobile (React Native), traductions, accessibilité |

Chacun garde un œil sur le serveur : tout le monde doit pouvoir expliquer une décision d'architecture à la soutenance.

## La méthode

On travaille par **semaines** (sprints d'une semaine), avec un **tableau de tâches** pour voir qui fait quoi.

Pourquoi : le projet a des dates fixes (Plan, MVP, Final). Faire le point chaque semaine permet de voir tôt si on est en retard.

**Les réunions :**
- **Lundi (30 min)** : on choisit les tâches de la semaine.
- **Mercredi et vendredi (10 min)** : chacun dit ce qu'il a fait, ce qu'il va faire, et s'il est bloqué.
- **Fin de semaine (30 min)** : on montre ce qui marche et on dit ce qu'on veut améliorer.

**Le tableau :** `À faire` `En cours` `En relecture` `Terminé`

**Une tâche est terminée quand :**
- le code est relu par quelqu'un d'autre et ajouté à `main` ;
- les tests et la CI passent ;
- la doc est à jour si besoin.

## Les outils

| Pour quoi | Outil |
|---|---|
| Code et relecture | GitHub |
| Tâches | GitHub Projects |
| Tests automatiques à chaque PR | GitHub Actions |
| Discussion | Discord |
| Documentation | Fichiers Markdown dans `docs/` |

## Les règles Git

**Branches**
- `main` doit toujours marcher. Personne ne push directement dessus.
- Une branche par tâche, par exemple `feat/builder-web` ou `doc-frontend`.

**Commits** : un message court qui dit ce qui change.
```
feat(web): add login page
fix(api): reject invalid workflow
docs: add frontend technology choice
```

**Pull requests**
- Une PR par tâche.
- Au moins **une relecture** par un autre membre avant de merge.
- La CI doit passer.
- Si la doc de l'API change, Mathieu (back) **et** Hugo (front) relisent.

**Secrets**
- Aucun mot de passe ni clé dans le repo : `.env` est ignoré par Git.
- Un fichier `.env.example` liste les variables nécessaires avec de fausses valeurs.

## Les risques

| Risque | Ce qu'on fait |
|---|---|
| L'APK ne se construit pas dans Docker | On le teste avant le MVP. Plan B : Flutter |
| Un service externe tombe pendant la démo | On enregistre une vidéo de secours |
| Le travail repose sur une seule personne | On revoit la répartition chaque semaine |
