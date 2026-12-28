# Validation BlackFury Relay

## Version stable 2.3.0 — Recette sur BlackFury Communauté

La stable reprend les fonctionnalités de la bêta. Sur WordPress 7.2 et phpBB
3.3.17, la recette a vérifié un sujet dans la rubrique « Le Forum » avec 150
mots et une image cliquable qui ouvre l'article WordPress. Relay a affiché
l'état « Publié », le lien du sujet et HTTP 200. Les publications de recette ont
été retirées, puis la destination phpBB a été activée aux côtés de Discord.

La suite locale couvre le remplacement de la bêta et de la 2.2.0 par le ZIP
stable, le refus d'une archive corrompue et la conservation des réglages et
marqueurs d'envoi.

## Préversion 2.3.0-beta.1 — Destinations et phpBB

La recette locale ajoute les destinations indépendantes à WordPress 7.1.4,
PHP 8.3 et SQLite. La suite comprend 45 cas, avec configuration protégée,
conservation des secrets, exclusion par destination, absence de fuite REST,
mode phpBB seul, isolation des historiques et annulation après protection
d'un article. Les contrôles Discord, migration et mise à jour restent inclus.

Le connecteur est installé comme une extension dans phpBB 3.3.17 réel, issu
du tag officiel figé avec SHA-256 et de son composer.lock. Les tests utilisent
une base SQLite et des comptes synthétiques. Ils couvrent l'enregistrement
des routes et services, la création native d'un sujet, l'image distante
cliquable, le texte BBCode littéral, deux processus concurrents pour la même
référence, la réponse perdue, le conflit de contenu, une référence interrompue,
les ACL, la modération native, une rubrique verrouillée, un compte inactif,
les restrictions de rubrique, les rejeux et la révocation de la connexion.
La suite phpBB comporte sept scénarios exécutés en processus séparés. Les
régressions de revue vérifient le texte réellement visible, les URL contenant
des entités, les limites minimale/maximale, le délai anti-flood du compte et
deux articles distincts soumis simultanément. Les refus de validation et de
limitation ne revendiquent aucune référence de publication.

Les archives sont séparées : 34 fichiers WordPress et 17 fichiers phpBB,
chacune avec licence, comparaison aux sources et SHA-256. La procédure de
construction ne remplace pas les artefacts publiés de la stable 2.2.0.

Les appels HTTP de la suite WordPress sont interceptés ; la suite phpBB exerce
le service natif et la base locale, sans échange HTTPS entre deux serveurs.
La recette réelle sur BlackFury Communauté est décrite ci-dessus. Les autres
moteurs SQL et versions phpBB nécessitent une recette dédiée.
Le suivi affiche le dernier état connu et ne sonde pas en continu les plateformes.
Point de présentation à harmoniser : le nouveau sous-écran de destinations
conserve les styles WordPress standards, sans charger l'habillage Relay dédié.

## Version stable 2.2.0

La version 2.2.0 reprend le comportement de la bêta 2 avec des numéros de version
et une documentation de release alignés. La suite actuelle comprend 34 cas sur
WordPress 7.1.4, PHP 8.3 et SQLite. Elle couvre les réglages, les publications
programmées, le routage, la sauvegarde REST Gutenberg, les autorisations, les
limitations Discord, les réponses incertaines, l'import paginé et les mises à jour.

Les contrôles de paquet vérifient les 30 fichiers du ZIP, leur correspondance avec
les sources et leur empreinte. Des tests séparés vérifient l'installation et les
réactivations dans WordPress, puis le refus d'un ZIP corrompu et l'installation
d'une version synthétique vérifiée par le moteur de mise à jour WordPress.

La bêta 2 a été installée sur BlackFury.me. L'import a été confirmé terminé et les
11 réglages visibles ont été comparés avant et après. Discord a accepté le message
de test. L'utilisateur a confirmé le fonctionnement avant d'autoriser la release.

Le réseau des tests automatisés reste simulé. Les intégrations facultatives,
les versions minimales déclarées et le multisite nécessitent une recette dédiée.
L'acceptation d'un message par Discord ne prouve pas sa lecture par les membres.

## Archives de validation du correctif 2.1.1 — 2026-11-11

Les résultats et limites ci-dessous décrivent la version historique 2.1.1.
Les chemins et le nombre de fichiers de cette archive ne s'appliquent pas au ZIP Relay.

## Environnement effectivement exécuté

- PHP CLI **8.3.36**, distribution Windows officielle, SHA-256 de l'archive
  `1a097d52b7a68622cdc723073b61cc70caf79c941218ff65b2d8441dbc6b10d4`.
- WordPress **7.1.4**, archive officielle figée dans le script de préparation.
- SQLite Database Integration **3.1.3**, avec une base jetable locale.
- Fonctions WordPress réelles pour échappement, hooks, utilisateurs, permissions,
  nonces, sauvegarde des réglages, publications et métadonnées.
- Filtre `pre_http_request` : aucune émission réelle vers Discord/Giphy; fixtures
  synthétiques. Arrêts et redirections interceptés après les contrôles du plugin.

## Résultats

La suite initiale de 14 cas a été exécutée **avant** le correctif : 12 échecs
attendus sur le rendu et l'action vulnérable, 2 tests de non-régression réussis.
Le test de confidentialité des logs a également échoué avant sa correction.
La suite étendue, relancée sur les sources upstream intactes, détecte 14 échecs
sur 18; les 4 cas de conservation/sauvegarde/publication restent fonctionnels.
La suite étendue passe désormais **18 cas, 0 échec** :

- Rendu avec marqueurs inertes dans le chemin et les paramètres de l'URI.
  Aucun attribut ni élément inattendu. Deux formulaires distincts et nonce valide.
- Ancien GET inerte; méthode incorrecte refusée; nonces absent, faux, tableau,
  mauvaise action, expiré ou présent uniquement dans l'URL refusés sans réseau.
- Abonné et anonyme refusés même avec un nonce valide pour leur identité.
- POST administrateur : Giphy HTTPS, message synthétique transmis une fois,
  redirection fixe 303; enregistrement explicite de la route et absence de nopriv.
- Conservation des 22 options synthétiques à l'initialisation, échappement d'un
  réglage hostile et absence d'affichage des réglages pour un abonné.
- **Sauvegarde réelle via `wp-admin/options.php`** : changement attendu persisté,
  autres options inchangées, aucune notification déclenchée.
- Publication WordPress : un envoi synthétique et marqueur créé; modification
  ultérieure sans nouvel envoi.
- Logs : aucun jeton, message, embed ou détail d'erreur privé dans le fichier testé.
- Empreinte : identique après chargement; un changement d'option d'intégration
  est détecté sans exposer les valeurs.

Une relecture indépendante a réexécuté les 15 premiers cas, sans défaut bloquant
dans les quatre fichiers PHP corrigés. Ses remarques sur le routage et la sauvegarde
des réglages ont été couvertes par les tests supplémentaires.

Le ZIP a aussi été extrait dans le répertoire d'extensions du WordPress jetable :
lecture de la version et de `Update URI` par WordPress, deux cycles
activation/désactivation, sans requête HTTP ni modification de l'empreinte des
options et d'un marqueur de publication préexistant. Ce test d'installation
par l'API WordPress est distinct des 18 cas de la suite; il ne simule pas un clic
dans l'écran de téléversement.

Le script de préparation a été exécuté depuis un répertoire neuf : téléchargements
officiels vérifiés par SHA-256, installation WordPress et suite complète sans
avertissement. La syntaxe de tous les 17 fichiers PHP du projet (extension, tests
et script d'empreinte) a été vérifiée avec `php -l`.

## Reproduire

Suivre le README. `php tests/run.php` doit terminer avec code 0; chaque cas doit
afficher PASS. `python3 scripts/build.py`, puis `python3 tests/check_package.py`
contrôlent la racine installable, les 23 fichiers autorisés, leur égalité avec les
sources, les notices, versions et l'empreinte. Le ZIP exclut tests, outils, Git,
bases, sauvegardes et configurations. La construction normalise les fins de ligne.

## Ce qui reste à valider avant production

Pas de test navigateur interactif, de livraison Discord/Giphy réelle, de test
MySQL/MariaDB, multisite, ou d'intégrations facultatives actuelles. Les versions
minimales déclarées (WP 5.8/PHP 7.4) ne sont pas une matrice de compatibilité testée.
Le workflow GitHub est préparé mais n'a pas tourné sur GitHub. Le scanner de
sécurité et l'auteur de la CVE n'ont pas validé ce fork. Aucun déploiement sur
BlackFury.me n'est effectué ou revendiqué.

La réussite des tests HTTP simulés ne signifie pas qu'un message arrivera sur
Discord : voir le risque hérité des réponses 4xx/429 dans AUDIT.md.
