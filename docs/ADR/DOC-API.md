# ADR 3 : Doc de l'API générée depuis le code (Scramble)

## Pourquoi un ADR ?
La doc OpenAPI est le contrat entre le back et les 2 clients (web, mobile).
Si elle ne dit pas la même chose que le code, les clients cassent.

## Contexte
Le sujet exige une description OpenAPI servie par le serveur, avec une page consultable.
Le back et les clients sont faits en parallèle par des personnes différentes.

## Alternatives
1. **Écrire la doc OpenAPI à la main** (un fichier YAML) : contrôle total, mais on oublie de la mettre à jour.
2. **Annotations dans le code** (paquet de type swagger-php) : proche du code, mais beaucoup de commentaires à écrire et à maintenir.
3. **Doc générée en lisant le code** (Scramble) : presque rien à écrire.

## Décision
Option 3 : Scramble. Doc sur `/docs/api`, JSON sur `/docs/api.json`.

## Conséquences
- La doc suit le code automatiquement.
- Les titres viennent des commentaires des méthodes (en anglais).
- Scramble ne voit que ce qu'il comprend dans le code : certains cas devront être précisés à la main.

## Où le voir
`http://localhost:8000/docs/api`.