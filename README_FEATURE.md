# 🌱 AI Footprint

Plateforme **AREA** (Action → REAction) qui repère l'usage de l'IA, estime son empreinte énergétique et carbone, et déclenche des workflows automatiques.

---

## ✨ Features principales

### Détection de l'usage de l'IA
- **IA sur le web** (ChatGPT, Claude, Gemini…) via une extension navigateur : modèle et tokens estimés.
- **Apps desktop**, **modèles locaux** et **outils CLI** via un agent léger.
- **Code écrit avec une IA** détecté sur GitHub (PR et commits assistés).

### Estimation de l'empreinte
- Énergie et CO₂ estimés avec **EcoLogits**, toujours affichés en fourchette.
- Page méthodologie et taux de couverture (mesuré, estimé, chronométré).
- Le contenu des prompts ne quitte jamais la machine.

### Workflows AREA
- Une Action, une condition à deux branches, plusieurs REActions.
- Données transmises entre les étapes (`{{trigger.tokens}}`, `{{trigger.model}}`…).
- Exécution automatique fiable : retries, déduplication, anti-boucle.
- Historique des exécutions.

### Services

| Service | Actions | REActions |
|---|---|---|
| 🌱 **AI Footprint** | Session IA détectée · Budget du jour dépassé · Bilan quotidien prêt | Popup sur la machine |
| 🟦 **Google** | Budget modifié dans Sheets | Ligne dans Sheets · Bilan dans Calendar |
| 🐙 **GitHub** | PR ou commit écrit avec une IA | Commentaire avec l'empreinte · Badge dans le README |

### Comptes
- Inscription avec e-mail de confirmation.
- Connexion avec Google (OIDC), sur le web et sur Android.
- Connexion et déconnexion des services.
- Appairage sécurisé de l'extension.

### Clients
- Application **web** et application **Android**.
- Adresse du serveur configurable sur mobile.
- Français et anglais.
- Accessibilité **WCAG AA**.

---

## 🚀 Features additionnelles

### Empreinte et sensibilisation
- **Équivalences parlantes** : km en voiture, charges de smartphone, minutes de streaming.
- **Indicateurs multicritères** : énergie, CO₂, énergie primaire, épuisement des ressources.
- **Suggestion de modèle plus sobre** quand la tâche le permet.
- **Créneaux bas carbone** pour lancer les modèles locaux.
- **Objectifs et séries** : budgets hebdomadaires et mensuels, jours sous l'objectif.
- **Comparaison anonyme** avec la médiane des utilisateurs.

### Équipe
- **Espace équipe** : tableau de bord agrégé.
- **Badge d'empreinte** par dépôt GitHub.
- **Rapport de sprint** dans une issue ou un événement Calendar.

### Workflows
- **Modèles de workflows** prêts à activer en un clic.
- **Simulation** d'un workflow sans effet réel.
- **Pause** d'un workflow sans le supprimer.
- **Bilan hebdomadaire** par e-mail.
- **Éditeur visuel** en glisser-déposer.

### Données et confidentialité
- **Export** des données en CSV / JSON.
- **Suppression du compte** avec révocation des accès Google et GitHub.
- **Pause de l'extension** sur une durée ou un site.
- **Mode hors ligne** : l'extension renvoie ses événements à la reconnexion.

### Sécurité
- **Double authentification** (TOTP).
- **Journal de sécurité** : connexions, appareils, services.
- **Alerte** de connexion depuis un nouvel appareil.

### Plateformes
- **Thème sombre**.
- Extension **Firefox**.
- Application **iOS**.
- **Widget Android** avec l'empreinte du jour.
