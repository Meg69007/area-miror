# Choix technologique : Base de données

## 1. Besoins

**Pour le socle commun, la base doit :**

- **garantir qu'un workflow est valide** : un seul déclencheur, au plus une condition, des branches qui terminent le workflow. La base le vérifie elle-même, pour qu'un bug du serveur ne puisse pas enregistrer un workflow cassé ;
- **ne perdre ni rejouer aucun événement** : un plantage du serveur ne doit ni faire disparaître un événement, ni lancer deux fois la même automatisation. C'est notre question d'architecture ;
- **conserver l'historique des exécutions**, que le web et le mobile affichent.

**Pour nos features, elle doit aussi :**

- **ENG-RETRY** : conserver les tâches en échec pour pouvoir les relancer, sans jamais refaire une action déjà effectuée ;
- **SEC-CRYPTO** : stocker les tokens Google, GitHub et Discord chiffrés, pour qu'une copie volée de la base ne les révèle pas ;
- **SEC-GDPR** : exporter toutes les données d'un compte, le supprimer sans laisser de trace et effacer automatiquement les anciennes exécutions ;
- **ENG-ADMIN** : distinguer les administrateurs, permettre de désactiver un compte ou un service, et garder la trace de chaque action admin ;
- **SEC-AUTH** : enregistrer chaque tentative de connexion avec son adresse et son heure, sans jamais stocker le mot de passe ;
- **AI-NODE** : réutiliser une réponse déjà calculée au lieu de rappeler le modèle, et compter la consommation de chaque utilisateur ;
- **SYS-SECRETS** : recevoir ses identifiants par l'environnement, sans qu'ils apparaissent jamais dans le dépôt.

Notre volume est petit : quelques milliers d'événements par jour. **La fiabilité compte plus que la vitesse.**

## 2. Place dans l'architecture

Le web et le mobile ne touchent jamais la base : ils appellent l'API, et le serveur Laravel lit et écrit pour eux. Les hooks et les tâches de fond (workers Laravel) y prennent leur travail et y écrivent leurs résultats.

Les données sont liées en chaîne, d'où le choix d'une base **relationnelle** :

```
Utilisateur ──> Services connectés (+ tokens chiffrés)
     │
     └──> Workflows ──> Nœuds (déclencheur, condition, réactions)
               │
               └──> Exécutions ──> Résultat de chaque nœud
```
## 3. Comparaison

Trois bases comparées sur nos besoins, d'après leur documentation officielle.

| Critère | PostgreSQL | MySQL | MongoDB |
| :---- | :---- | :---- | :---- |
| **Refuser un workflow invalide** | oui | en partie | non, au serveur |
| **Ni perte ni doublon** (transactions) | oui | oui | replica set requis |
| **Suppression complète d'un compte** *(SEC-GDPR)* | cascade | cascade | au serveur |
| **Migration ratée annulée** | oui | non | sans objet |
| **Intégration Laravel** | native | native | paquet en plus |
| **Données souples** (JSON) | oui | oui | oui |
| **Licence** | libre | GPL | SSPL |

Ce qui fait l'écart :

- **MySQL** couvre l'essentiel, mais vérifie moins de règles lui-même et ne protège pas contre une migration à moitié appliquée.
- **MongoDB** laisse les liens et les vérifications au serveur. Ses transactions exigent un replica set, et il demande un paquet en plus avec Laravel. Sa souplesse ne nous sert pas : nos données sont liées, et PostgreSQL stocke déjà du JSON.
- **PostgreSQL** répond à tous nos besoins sans outil en plus.

## 4. Options écartées

- **SQLite** : un seul programme peut écrire à la fois, alors que le serveur et les workers écrivent ensemble. Attention : c'est la base par défaut d'un projet Laravel neuf, il faut la changer dès le départ.
- **Redis** : rapide, mais sans règles et avec un risque de perte des dernières écritures. Laravel peut garder sa file, son cache et ses compteurs de connexion dans PostgreSQL : Redis n'apporte rien à notre volume.
- **RabbitMQ, Kafka** : des files de messages, pas des bases. Un service de plus à faire tourner, pour un débit dont on n'a pas besoin.

## 5. Question d'architecture : ni perte, ni doublon

**Problème :** si le serveur plante, un événement peut être perdu ; s'il le revoit, l'automatisation se lance deux fois.

**Réponse de la base, en quatre verrous :**

1. **Chaque événement a un identifiant unique** par workflow (l'id de la PR, du message…). Le revoir ne crée rien : la base refuse le doublon.
2. **Chaque hook garde le dernier élément vu** : il reprend où il s'était arrêté, même après un redémarrage.
3. **L'événement et sa tâche sont enregistrés en une seule fois** dans la file Laravel stockée dans PostgreSQL. Soit les deux existent, soit aucun. Un worker coupé en pleine tâche la libère au bout d'un délai, et un autre la reprend.
4. **Chaque action a une clé « déjà faite »** : si une tâche est relancée après un plantage, ce qui a déjà été envoyé n'est pas renvoyé *(ENG-RETRY)*.

**À vérifier sur le serveur Laravel :** couper un worker en pleine tâche, le relancer, vérifier que rien n'est perdu ni fait en double.

## 6. Choix

**PostgreSQL**, pour les données et pour la file de tâches Laravel.

- Il fait respecter **nos règles lui-même** : un bug du serveur ne peut pas casser les données.
- Il garantit **ni perte ni doublon** sans outil en plus : Laravel y garde sa file, ses tâches en échec, son cache et ses compteurs.
- Il stocke aussi du **JSON** pour les réglages propres à chaque service : la souplesse de MongoDB, sans perdre les règles.
- Il est **pris en charge par Laravel sans rien ajouter**, libre et très bien documenté.

## 7. Limites

- **Une seule base** : si elle tombe, tout s'arrête. Des sauvegardes planifiées et testées couvrent ce risque *(SYS-BACKUP)*.
- **Débit de la file** : largement suffisant pour nous. Au-delà de milliers de tâches par seconde, on ajouterait un outil dédié à côté de PostgreSQL, sans le remplacer.
- **Comparaison faite sur la documentation**, pas sur des mesures. Les garanties ci-dessus seront vérifiées sur le vrai serveur Laravel.

## Sources

- PostgreSQL : https://www.postgresql.org/docs/
- MySQL : https://dev.mysql.com/doc/
- MongoDB : https://www.mongodb.com/docs/
- Laravel, base de données, files et chiffrement : https://laravel.com/docs/database, https://laravel.com/docs/queues, https://laravel.com/docs/encryption
- MongoDB pour Laravel : https://www.mongodb.com/docs/drivers/php/laravel-mongodb/
