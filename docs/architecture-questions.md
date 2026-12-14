# Questions d'architecture

Chaque membre étudie une question technique. À la soutenance, il explique le problème, les solutions possibles et le choix fait.

| Membre | Partie | Question |
|---|---|---|
| Mathieu | Back et sécurité | Comment garder la doc de l'API identique au code ? |
| Gabriel | Base de données, sécurité, back | Comment ne perdre ni répéter aucun événement ? |
| Pierre | API externes | Comment empêcher une réaction de relancer sa propre Action ? |
| Hugo | Front-end | Comment se connecter avec Google ou GitHub sur mobile ? |

## Mathieu - Doc de l'API à jour
- **Problème :** si la doc de l'API et le code ne disent pas la même chose, le web et le mobile cassent.
- **Pistes :** générer la doc depuis le code (Scramble) et la tester automatiquement à chaque PR (Schemathesis).
- **Preuve :** changer le code sans changer la doc fait échouer la CI.

## Gabriel - Ni perte, ni doublon
- **Problème :** si le serveur plante, un événement peut être perdu ; s'il le revoit, l'automatisation peut se lancer deux fois.
- **Pistes :** file de jobs Laravel dans PostgreSQL, sauvegarde du dernier événement vu, identifiant unique par événement.
- **Preuve :** on coupe le worker pendant une tâche, on le relance, et rien n'est perdu ni fait en double.

## Pierre - Pas de boucle entre réactions et Actions
- **Problème :** certaines réactions produisent exactement ce qu'une Action surveille. La musique lancée par le produit est une « musique d'humeur écoutée », et notre réponse automatique fait répondre les autres, ce qui grossit « l'avalanche de mails ». Sans protection, le workflow tourne en boucle.
- **Pistes :** garder la trace de ce que le produit a lui-même déclenché et l'ignorer dans les hooks, reconnaître les réponses automatiques reçues, ne déclencher qu'une fois par avalanche.
- **Preuve :** lancer une musique d'humeur par un workflow ne relance pas le workflow ; une réponse automatique reçue n'est pas comptée dans l'avalanche.

## Hugo - Connexion sur mobile
- **Problème :** Google et GitHub renvoient vers une adresse fixe, alors que l'adresse du serveur de l'app peut changer.
- **Pistes :** le serveur reçoit la réponse puis renvoie vers l'app par un lien spécial (deep link), avec des protections contre le vol de connexion (PKCE).
- **Preuve :** connexion Google réussie depuis l'APK, avec deux adresses de serveur différentes.