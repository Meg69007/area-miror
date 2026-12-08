# Choix technologique : Front-end

## 1\. Besoins

- Un client web et un client mobile Android, séparés du serveur (pas de framework full-stack)  
- Builder de workflows sur le web uniquement ; le mobile liste, active et suit les workflows  
- Accessibilité WCAG AA sur les deux clients  
- Deux langues (français, anglais)  
- Client d'API généré depuis la spec OpenAPI  
- APK Android produit par Docker Compose

## 2\. Web

| Critère | React | Vue | Svelte |
| :---- | :---- | :---- | :---- |
| Composants accessibles | 5/5 | 4/5 | 3/5 |
| Traductions | 5/5 | 5/5 | 4/5 |
| Client généré depuis l'OpenAPI | 5/5 | 4/5 | 4/5 |
| Partage avec le mobile | 5/5 | 1/5 | 1/5 |
| Communauté et documentation | 5/5 | 4/5 | 3/5 |
| Sécurité (XSS, stockage des sessions) | 5/5 | 5/5 | 5/5 |
| Maîtrise de l'équipe | 4/5 | 3/5 | 2/5 |
| **Total (hors maîtrise)** | **30/30** | **23/30** | **20/30** |

Les trois frameworks échappent le HTML par défaut, ce qui limite les failles XSS. Les sessions sont stockées dans un cookie httpOnly, inaccessible au JavaScript.

## 

## 3\. Mobile

| Critère | React Native (Expo) | Flutter | Kotlin |
| :---- | :---- | :---- | :---- |
| Accessibilité | 4/5 | 4/5 | 5/5 |
| Traductions | 5/5 | 4/5 | 4/5 |
| Build APK dans Docker | 3/5 | 5/5 | 4/5 |
| Partage avec le web | 5/5 | 1/5 | 1/5 |
| iOS en bonus | 5/5 | 5/5 | 1/5 |
| Sécurité (stockage des sessions) | 5/5 | 5/5 | 5/5 |
| Maîtrise de l'équipe | 4/5 | 0/5 | 0/5 |
| **Total (hors maîtrise)** | **27/30** | **24/30** | **20/30** |

Les trois options permettent de stocker les tokens dans le Keystore Android, chiffré par le système.

## 

## 4\. Options écartées

* Next.js, Nuxt, SvelteKit : frameworks full-stack, fortement déconseillés par le sujet

## 

## 5\. Forme du builder

Liste d'étapes, avec la condition affichée en deux colonnes « si vrai / si faux ». Plus simple à rendre accessible au clavier qu'un canvas, et suffisant car le workflow est linéaire avec une seule condition.

## 6\. POC

Templates officiels lancés sans modification, pour mesurer les points à risque de chaque choix.

**Web (React \+ Vite)** : template `react-ts` compilé en version de production, puis audité avec Lighthouse.

| Test | Résultat |
| :---- | :---- |
| Lighthouse performance | 100/100 |
| Lighthouse accessibilité | 94/100 |
| First Contentful Paint | 1,2 s |
| Largest Contentful Paint | 1,7 s |

Le score d'accessibilité montre que même un template officiel n'est pas conforme d'office : un audit et des corrections seront nécessaires pour atteindre WCAG AA.

**Mobile (React Native / Expo)** : template `blank-typescript` créé et lancé avec `npx expo start`.

| Test | Résultat |
| :---- | :---- |
| Projet créé et serveur de dev lancé | OK |
| App ouverte sur un téléphone (Expo Go, iOS) | KO : connexion Expo Go impossible sur l'appareil testé |
| Test sur Android | À faire en semaine 2 (téléphone Android ou émulateur) |
| APK construit dans Docker | À valider en semaine 2 (tâche T14) |

Points relevés :

- La version récente d'Expo exige Node 22.13 ou plus : version à figer pour toute l'équipe et dans l'image Docker.  
- Le build de l'APK dans Docker reste le principal risque du choix mobile. S'il échoue en semaine 2, on bascule sur Flutter, dont le build Docker est plus simple.

Captures dans `poc/frontend/`.

## 7\. Choix

**React (Vite) pour le web, React Native (Expo) pour le mobile.**

- Même langage, même client API et mêmes traductions sur les deux clients  
- Bibliothèques accessibles déjà prêtes pour viser WCAG AA  
- iOS possible plus tard sans réécriture  
- Style : Tailwind CSS \+ shadcn/ui (composants Base UI accessibles) sur le web, NativeWind sur le mobile pour garder un style cohérent


## 8\. Limites

- Le build de l'APK dans Docker est plus lourd avec Expo : à tester en premier  
- Si ce build bloque, on passe à Flutter pour le mobile

