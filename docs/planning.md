# Planning

> Semaine 1

## Étapes

| Étape | Quand | Objectif |
|---|---|---|
| Plan | Semaine 1 | Choisir les technos, les features et s'organiser |
| MVP | Semaine 4 | Une automatisation qui marche de bout en bout |
| Final | À compléter | Produit complet, doc et soutenance |

## Services

| Service | Actions | REActions |
|---|---|---|
| AI Footprint | Session IA détectée, budget dépassé, bilan du jour | Popup |
| Google (OAuth2) | Budget modifié dans Sheets | Ligne dans Sheets, événement Calendar |
| GitHub (OAuth2) | PR écrite avec une IA | Commentaire, badge |
| Discord (OAuth2, proposé) | Message posté | Envoyer un message |
| Electricity Maps (proposé) | Électricité très carbonée |

**Démo finale :** bilan du jour prêt -> si l'empreinte augmente -> Sheets + popup + Discord + Calendar (4 réactions).


## Features (15 points)

ENG-ADR - ENG-RETRY - SEC-CRYPTO - SEC-GDPR - SYS-SECRETS - SEC-AUTH - ENG-ADMIN - AI-NODE 

## Tâches

| Semaine | Mathieu (back) | Gabriel (base de données) | Pierre (IA) | Hugo (front) | Dépend de |
|---|---|---|---|---|---|
| **S1 - Plan** | Doc + POC Laravel | Doc + POC PostgreSQL | POC extension + empreinte | Doc + POC web et mobile
| **S2 - Bases** | Projet Laravel, doc API, inscription et connexion | Modèle de la base, Docker, CI | Service AI Footprint | Projets web et mobile, traductions | S1 |
| **S3 - Moteur** | Moteur d'automatisation, OAuth Google et GitHub | File de jobs sans doublon | Appairage de l'extension | Écrans connexion, services et builder | S2 |
| **S4 - MVP** | Démo MVP de bout en bout | Réessais, mise en ligne | Empreinte en fourchette | Historique des exécutions | S3 |
| **Après** | Discord, sécurité de la connexion | Export et suppression des données | Electricity Maps, agent léger (bonus) | Audit d'accessibilité, traductions complètes | MVP |

**Pour tous :** tests, doc, README, bilan du projet et préparation de la soutenance.