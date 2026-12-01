# AI Footprint - Fonctionnalités

AI Footprint est une plateforme AREA (Action / REAction). Elle repère l'usage de l'IA, estime son empreinte énergétique et carbone, et déclenche des workflows automatiques.

## Sommaire

1. Fonctionnalités principales
2. Fonctionnalités additionnelles

---

## 1. Fonctionnalités principales

### 1.1 Détection de l'usage de l'IA

- IA sur le web (ChatGPT, Claude, Gemini, etc.) via une extension navigateur : modèle et tokens estimés.
- Applications desktop, modèles locaux et outils en ligne de commande via un agent léger.
- Code écrit avec une IA, détecté sur GitHub (pull requests et commits assistés).

### 1.2 Estimation de l'empreinte

- Énergie et CO2 estimés avec EcoLogits, toujours affichés sous forme de fourchette.
- Page de méthodologie et taux de couverture (mesuré, estimé, chronométré).
- Le contenu des prompts ne quitte jamais la machine de l'utilisateur.

### 1.3 Workflows AREA

- Une Action, une condition à deux branches et plusieurs REActions.
- Données transmises entre les étapes (`{{trigger.tokens}}`, `{{trigger.model}}`, etc.).
- Exécution automatique fiable : nouvelles tentatives, déduplication, protection contre les boucles.
- Historique des exécutions.

### 1.4 Services

| Service      | Actions                                                              | REActions                                          |
|--------------|----------------------------------------------------------------------|----------------------------------------------------|
| AI Footprint | Session IA détectée, budget du jour dépassé, bilan quotidien prêt    | Popup sur la machine                               |
| Google       | Budget modifié dans Sheets                                           | Ligne dans Sheets, bilan dans Calendar             |
| GitHub       | Pull request ou commit écrit avec une IA                             | Commentaire avec l'empreinte, badge dans le README |

### 1.5 Comptes

- Inscription avec e-mail de confirmation.
- Connexion avec Google (OIDC), sur le web et sur Android.
- Connexion et déconnexion des services.
- Appairage sécurisé de l'extension.

### 1.6 Clients

- Application web et application Android.
- Adresse du serveur configurable sur mobile.
- Interface en français et en anglais.
- Accessibilité conforme au niveau WCAG AA.

---

## 2. Fonctionnalités additionnelles

### 2.1 Empreinte et sensibilisation

- Équivalences concrètes : kilomètres en voiture, charges de smartphone, minutes de streaming.
- Indicateurs multicritères : énergie, CO2, énergie primaire, épuisement des ressources.
- Suggestion d'un modèle plus sobre lorsque la tâche le permet.
- Créneaux bas carbone pour lancer les modèles locaux.
- Objectifs et séries : budgets hebdomadaires et mensuels, jours sous l'objectif.
- Comparaison anonyme avec la médiane des utilisateurs.

### 2.2 Équipe

- Espace équipe avec un tableau de bord agrégé.
- Badge d'empreinte par dépôt GitHub.
- Rapport de sprint dans une issue ou un événement Calendar.

### 2.3 Workflows

- Modèles de workflows prêts à activer en un clic.
- Simulation d'un workflow sans effet réel.
- Mise en pause d'un workflow sans le supprimer.
- Bilan hebdomadaire par e-mail.
- Éditeur visuel en glisser-déposer.

### 2.4 Données et confidentialité

- Export des données en CSV et JSON.
- Suppression du compte avec révocation des accès Google et GitHub.
- Mise en pause de l'extension pour une durée ou sur un site.
- Mode hors ligne : l'extension renvoie ses événements à la reconnexion.

### 2.5 Sécurité

- Double authentification (TOTP).
- Journal de sécurité : connexions, appareils, services.
- Alerte en cas de connexion depuis un nouvel appareil.

### 2.6 Plateformes

- Thème sombre.
- Extension pour Firefox.
- Application iOS.
- Widget Android affichant l'empreinte du jour.
