# AI Footprint

Plateforme **AREA** (Action → REAction) qui repère l'usage de l'IA, estime son empreinte énergétique et carbone, et déclenche des automatisations (Google, GitHub, popup sur la machine).

> Projet en phase **Plan** (semaine 1) : choix des technos et POC.

## Idée

- Une **extension navigateur** détecte l'usage de l'IA sur le web (ChatGPT, Claude, Gemini…) : modèle et tokens estimés.
- Le serveur estime l'énergie et le CO₂ avec **EcoLogits**, toujours affichés en **fourchette**.
- Le contenu des prompts **ne quitte jamais** la machine de l'utilisateur.
- L'utilisateur crée des workflows : une Action, une condition, une ou plusieurs REActions.

## Services

| Service | Actions | REActions |
|---|---|---|
| AI Footprint | Session IA détectée, budget dépassé, bilan du jour | Popup |
| Google | Budget modifié dans Sheets | Ligne dans Sheets, événement Calendar |
| GitHub | PR ou commit écrit avec une IA | Commentaire, badge |

Exemple : *bilan du jour prêt* → si l'empreinte augmente → ligne dans Sheets + popup.

## Stack

| Partie | Choix |
|---|---|
| Serveur | Laravel (PHP), API REST documentée en OpenAPI |
| Base de données | PostgreSQL (données et file de jobs) |
| Estimation CO₂ | Petit service Python (EcoLogits) |
| Web | React + Vite |
| Mobile | React Native (Expo), Android |
| Extension | Chrome, Manifest V3 |
| Lancement | Docker Compose |

## Documentation

- [Fonctionnalités](FEATUREs.md)
- [Planning](docs/planning.md)
- [Organisation du projet](docs/project-management.md)
- [Questions d'architecture](docs/architecture-questions.md)
- [Choix front-end](docs/tech-choices/frontend.md)

