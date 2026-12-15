# Compte rendu - Gabriel

Rôle : base de données, sécurité et infrastructure. Mes tâches sont dans le [planning](planning.md).

## Ce que j'ai fait

- [Comparatif des bases de données](tech-choices/choix-base-de-donnees.md)
- Init du projet Laravel

| Tâche | Ce que j'ai fait | Où le voir |
|---|---|---|
| D01 | Docker Compose : api, worker, scheduler, postgres, web | `compose.yaml`, les `Dockerfile` |
| D02 | Modèle de données et règles en base | migrations des modules Workflows et Engine, `DatabaseRulesTest` |
| D03 | File de jobs dans PostgreSQL, worker séparé | `compose.yaml`, `RunWorkflow` |
| D04 | Tokens OAuth chiffrés, clé hors du dépôt et de la base | `ServiceConnection`, `TokenEncryptionTest` |
| D05 | CI : lint, tests et build, sur un [dépôt miroir](https://github.com/Meg69007/area-miror/actions) | `.github/workflows/` |
| D06 | APK Android construit par Compose | service `mobile` dans `compose.yaml` |
| D07 | Aucun événement traité deux fois | `EventRecorder`, `EventRecorderTest` |
| D08 | Réessais avec délais croissants, réglables | `RunWorkflow`, `config/retry.php`, `RetryTest` |
