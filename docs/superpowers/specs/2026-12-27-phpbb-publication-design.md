# Publications phpBB depuis BlackFury Relay

Statut : validé par l'utilisateur, avec les ajouts ci-dessous.

## Compléments validés

- Rubrique de première installation : **Le Forum**, identifiant public **9**.
- Inclure l'image mise en avant, chargée depuis son URL source et cliquable
  vers l'article. Pas de copie ou de téléchargement du fichier sur phpBB.
- Faire évoluer Relay vers une plateforme de destinations : chaque destination
  configurée possède sa configuration, son historique et son état de livraison.
  Cette itération fournit Discord et phpBB et un registre extensible pour les
  prochains fournisseurs, sans prétendre fournir des connecteurs supplémentaires.
- Le compte, la longueur de l'introduction et les destinations restent configurables.
- Le lancement du développement est expressément autorisé. Exécution native
  dans le worktree existant, avec revue indépendante finale.

## Demande et cible

À la publication d'un article WordPress, créer un sujet phpBB contenant son
introduction et un lien vers l'article complet. Le forum doit être configurable.
La première installation cible est BlackFury Communauté,
https://blackfury.me/forums/, avec phpBB **3.3.17** selon l'utilisateur.
L'utilisateur confirme pouvoir installer des extensions phpBB.

Le relevé public du forum montre que « Blog BlackFury » (`f=15`) est un
forum-lien qui redirige vers WordPress. Il ne faut pas le choisir comme cible
de publication. « Le beffroi du Maître » (`f=2`) est une rubrique de sujets
et constitue une suggestion de destination, à sélectionner lors du paramétrage.
La version exacte et les permissions devront aussi être vérifiées dans
l'environnement de recette, pas déduites du seul index public.

## Solution proposée

Livrer deux archives installables : la prochaine préversion de l'extension
WordPress BlackFury Relay et une extension compagnon phpBB nommée
`blackfury/relay`. Le protocole du connecteur est versionné indépendamment
du numéro de version des deux extensions. Base de validation : phpBB 3.3.17.
Le support d'autres versions phpBB sera annoncé uniquement après validation.

Approches examinées :

- **Connecteur dédié** : une extension phpBB reçoit les demandes par HTTPS et
  utilise les fonctions de publication de phpBB. Cela permet de contrôler les
  droits, les doublons et les états de livraison. C'est le choix proposé par
  l'assistant ; l'utilisateur n'a pas encore validé cette conception.
- **API phpBB tierce existante** : pourrait éviter une extension propre mais
  impose une dépendance supplémentaire, son authentification et ses garanties
  de reprise. Aucune API tierce installée n'a été identifiée sur cette instance.
- **Chargement de phpBB depuis WordPress ou écritures directes dans ses tables** :
  couplage aux chemins serveur et au moteur interne. Écarté pour cette fonction
  destinée à être configurable et réutilisable sur un forum distant.

Le pont w3all existant demeure indépendant du nouveau connecteur.
La soumission à WordPress.org reste reportée ; le canal GitHub est conservé.
Les crédits de développement et de maintenance sont ceux de BlackFury,
avec les notices et crédits historiques préservés.

## Fonctionnement proposé à l'utilisateur

Dans Relay, ajouter une section phpBB avec : activation, URL du forum,
identifiant de connexion et secret, rubrique cible et longueur de l'introduction.
La connexion est désactivée par défaut. La simple installation n'envoie rien.
Le secret n'est jamais réaffiché ; un champ vide conserve le secret existant.
Seuls les administrateurs autorisés peuvent modifier ces paramètres.

Dans l'administration phpBB, configurer la connexion : site WordPress autorisé,
compte de publication normal et actif, rubriques permises et secret révocable.
Le secret sera échangé dans les écrans d'administration, jamais dans le dépôt,
les archives, les URL ou les journaux. Prévoir des libellés français et anglais
pour les nouveaux écrans ; conserver les mécanismes de traduction WordPress.

Le bouton « Vérifier la connexion » ne crée pas de sujet. Il vérifie la version
du protocole, l'identité de la connexion et les permissions de la rubrique.
Un aperçu en texte présente le titre, l'introduction et le lien sans publier.

Choix proposés par l'assistant pour cette première version :

- Un nouveau sujet par article, dans une rubrique phpBB configurée par site
  WordPress. Le titre du sujet reprend le titre de l'article.
- Introduction : extrait manuel WordPress s'il existe, sinon début du contenu
  nettoyé, limité à **150 mots par défaut**, avec longueur configurable bornée.
  Ne pas exécuter les shortcodes, incorporations ou contenus dynamiques.
- Le corps ajoute « Lire l'article complet » et le permalien public.
  Le texte provenant de l'article est échappé comme texte ; seuls les éléments
  BBCode construits par le connecteur sont interprétés.
- Compte de publication dédié, par exemple « BlackFury Relay », sélectionné
  dans phpBB. L'extension ne crée pas automatiquement ce compte et ne lui
  attribue pas de droits supplémentaires.
- Articles publics uniquement, y compris les publications programmées.
  Ignorer révisions, brouillons, articles privés et protégés par mot de passe.
- Une modification d'article ne crée pas de second sujet et ne modifie pas
  automatiquement le sujet existant. Une dépublication ne le supprime pas.
  Ces comportements sont indiqués dans l'aide.
- Un réglage par article peut désactiver son envoi phpBB, indépendamment du
  choix Discord, dans les éditeurs classique et de blocs.
- Activation sans rattrapage des articles historiques. Une première publication
  future est éligible. Un changement de rubrique ne republie pas l'historique.
- Hors de cette première version : réponses dans un sujet existant, copie
  intégrale de l'article, images/pièces jointes, synchronisation des commentaires,
  choix du compte selon l'auteur et routage des catégories vers plusieurs forums.

## Livraison et conservation des données

Conserver intégralement le circuit Discord actuel et ses réglages. Le résultat
Discord ne doit ni déclencher ni empêcher l'envoi phpBB : les deux destinations
ont des tâches, verrous, marqueurs et états distincts. Un échec phpBB ne bloque
pas la publication WordPress ni Discord.

Réutiliser les principes de la file WP-Cron existante, avec métadonnées phpBB
propres et privées. Prévoir les publications programmées et les métadonnées
enregistrées via REST/Gutenberg avant la mise en file. Conserver les protections
du produit pendant une migration en cours.

La tâche mémorise une référence stable au site et à l'article, la connexion et
la rubrique choisies, ainsi qu'un instantané borné du titre, de l'introduction
et du permalien. Aucun secret n'entre dans la tâche. Elle n'est pas exposée par
le REST public. Un changement de connexion ou de rubrique pendant une livraison
nécessite une action explicite au lieu d'envoyer silencieusement ailleurs.
Une dépublication ou l'ajout d'un mot de passe avant l'envoi annule la tâche.

Le connecteur phpBB revendique atomiquement une référence de publication unique
avant de créer le sujet. Une demande répétée avec cette même référence et le
même contenu renvoie les identifiants déjà enregistrés, sans recréation.
Un contenu ou une rubrique différents pour la même référence donnent un conflit.
Les références sont rattachées à la connexion, pas à une session du navigateur.
Leur conservation n'est pas une simple fenêtre de cache.

Un arrêt entre la revendication, la création du sujet et l'enregistrement de
la réponse peut laisser une publication « non confirmée ». Cette référence
ne doit jamais être automatiquement libérée puis republiée. Prévoir une
consultation de statut authentifiée et un diagnostic pour réconciliation
manuelle dans phpBB. Ne promettre aucune garantie générale « exactement une fois ».
Un sujet supprimé ne doit pas être recréé par une nouvelle tentative implicite.

Le journal WordPress affiche séparément phpBB et Discord, l'état, les dates,
un code de diagnostic et le lien du sujet confirmé. Il ne contient pas les
secrets ou le corps complet des échanges. Afficher « en attente de modération »
si phpBB l'indique, et ne pas annoncer un sujet visible avant confirmation.

Les reprises après erreur réseau utilisent d'abord la référence et le statut
du connecteur. Elles ne doivent pas créer une nouvelle référence pour contourner
un état incertain. Les refus permanents de configuration ou de droits ne sont
pas réessayés en boucle. Fixer un nombre borné de reprises et respecter les
limitations temporaires annoncées par le connecteur.

## Connexion et permissions

Prévoir uniquement des appels HTTPS serveur à serveur, vers la destination
validée, avec délais et tailles de réponses bornés et sans suivi de redirections
portant un secret. Employer les API HTTP sûres de WordPress pour la destination.
Le protocole doit refuser les requêtes non authentifiées, altérées ou rejouées
hors de leur fenêtre autorisée. Utiliser des mécanismes établis, sans conception
de primitive cryptographique. Les détails et les tests du protocole restent
à préciser dans le plan d'implémentation.

Le compte phpBB et les rubriques permises sont définis côté forum : le client
WordPress ne peut pas imposer un autre auteur ni obtenir des droits nouveaux.
À chaque création, vérifier compte actif, restrictions applicables, rubrique
de type publication, accès, lecture, création de sujet, verrouillage et règles
de modération. Utiliser le parcours natif `submit_post()` et les permissions
phpBB, sans écrire directement les tables de sujets/messages.

Les tests doivent vérifier le comportement si la connexion ou le compte est
révoqué, si la rubrique devient indisponible et si le forum est désactivé.
Les endpoints ne doivent pas divulguer d'informations sur d'autres rubriques.
Les formulaires de configuration exigent droits appropriés, POST et protection
CSRF native de chaque application ; la clé de connexion n'est pas une session ACP.

## Validation et livrables

Préparer un environnement phpBB 3.3.17 jetable avec des données synthétiques,
en complément de l'environnement WordPress existant. Installer le connecteur
comme une extension réelle et couvrir au moins :

- Publication immédiate et programmée, introduction manuelle et automatique,
  textes Unicode, liens et caractères BBCode, exclusion par article.
- Conservation des réglages et des marqueurs existants, comportement inchangé
  des tests Discord et de migration.
- Deux workers concurrents, demande répétée, réponse perdue et reprise,
  interruption entre création et confirmation, changement de destination.
- Refus des articles privés/protégés, des connexions non autorisées, des droits
  insuffisants, des forums-liens/catégories et des accès à l'administration
  sans autorisation ou sans protection CSRF.
- Sujet soumis à modération, rubrique verrouillée, connexion désactivée,
  refus de rejeu et rotation/révocation du secret.
- Archives sans secrets, syntaxe PHP, contenu des deux ZIP et installation
  réelle de l'extension phpBB. Le ZIP WordPress ne doit pas déployer le connecteur
  dans son propre répertoire de plugins.

Livrer le code, les deux ZIP, leurs SHA-256, une procédure de configuration,
de recette et de retour arrière. Version de travail suggérée : Relay
2.3.0-beta.1 et connecteur 0.1.0, à confirmer au moment de préparer les paquets.
Ne pas modifier les archives ou le tag de la stable 2.2.0.

L'installation sur le forum réel et la création d'un sujet de recette viennent
après les tests locaux, avec une rubrique et un compte explicitement configurés.
L'accès de déploiement n'a pas encore été vérifié ; préparer les paquets ne
suppose pas cet accès. Ne pas annoncer une validation en production avant recette.

## Sources de conception

- Instance publique : https://blackfury.me/forums/index.php et
  https://blackfury.me/forums/viewforum.php?f=15 (relevé du 2026-12-27).
- Version cible déclarée par l'utilisateur : phpBB 3.3.17.
- Documentation extensions phpBB 3.3 :
  https://area51.phpbb.com/docs/dev/3.3.x/extensions/.
- File WordPress existante : `includes/class-blackfury-relay.php`.

## Validation attendue

Faire valider ce fonctionnement par l'utilisateur avant d'implémenter.
Le compte et la rubrique effectifs seront sélectionnés lors de la configuration ;
ils ne sont pas des prérequis à la préparation des paquets.
