# Questions d'architecture

Chaque membre étudie une question technique. À la soutenance, il explique le problème, les solutions possibles et le choix fait.

| Membre | Partie | Question |
|---|---|---|
| Mathieu | Back-end | Comment garder la doc de l'API identique au code ? |
| Gabriel | Base de données | Comment ne perdre ni répéter aucun événement ? |
| Pierre | IA | Comment calculer une empreinte avec des chiffres fiables ? |
| Hugo | Front-end | Comment se connecter avec Google ou GitHub sur mobile ? |

## Mathieu - Doc de l'API à jour
- **Problème :** si la doc de l'API et le code ne disent pas la même chose, le web et le mobile cassent.
- **Pistes :** générer la doc depuis le code (Scramble) et la tester automatiquement à chaque PR (Schemathesis).
- **Preuve :** changer le code sans changer la doc fait échouer la CI.

## Gabriel - Ni perte, ni doublon
- **Problème :** si le serveur plante, un événement peut être perdu ; s'il le revoit, l'automatisation peut se lancer deux fois.
- **Pistes :** file de jobs Laravel dans PostgreSQL, sauvegarde du dernier événement vu, identifiant unique par événement.
- **Preuve :** on coupe le worker pendant une tâche, on le relance, et rien n'est perdu ni fait en double.

## Pierre - Empreinte fiable
- **Problème :** l'extension ne voit pas le nombre exact de tokens ni le datacenter utilisé.
- **Pistes :** utiliser EcoLogits (Python, donc un petit service à côté de Laravel), afficher une fourchette, distinguer mesuré et estimé.
- **Preuve :** comparer l'estimation de l'extension avec le vrai nombre de tokens sur plusieurs prompts.

## Hugo - Connexion sur mobile
- **Problème :** Google et GitHub renvoient vers une adresse fixe, alors que l'adresse du serveur de l'app peut changer.
- **Pistes :** le serveur reçoit la réponse puis renvoie vers l'app par un lien spécial (deep link), avec des protections contre le vol de connexion (PKCE).
- **Preuve :** connexion Google réussie depuis l'APK, avec deux adresses de serveur différentes.