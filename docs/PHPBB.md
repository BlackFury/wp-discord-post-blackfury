# Relayer des articles vers phpBB

Relay 2.3 prend en charge Discord et phpBB. Le registre
`blackfury_relay_providers` prépare les prochains connecteurs ; ils ne sont pas
encore fournis. Chaque connexion phpBB possède sa file et son historique. Le
journal Discord existant reste accessible et peut être filtré par salon.

## Installer le connecteur phpBB

Tester d'abord sur une copie du forum et sauvegarder WordPress et phpBB.
Le connecteur cible phpBB **3.3.17** et PHP **7.4+** avec DOM/XML ; la recette utilise PHP 8.3
et SQLite. Les autres versions et moteurs SQL nécessitent une recette dédiée.

1. Décompresser le [connecteur phpBB 0.1.0](https://github.com/BlackFury/wp-discord-post-blackfury/releases/download/v2.3.0-beta.1/blackfury-phpbb-relay-0.1.0.zip) dans le répertoire `ext` du
   forum. Le fichier doit se trouver dans `ext/blackfury/relay/composer.json`.
2. Dans **ACP → Personnaliser → Gérer les extensions**, activer **BlackFury Relay**.
3. Créer un compte ordinaire dédié, par exemple **BlackFury Relay**, et relever
   son identifiant numérique. Ne pas utiliser un compte fondateur, un robot phpBB
   ou un compte inactif. Autoriser ce compte à voir/lire la rubrique, créer des
   sujets et utiliser BBCode et images ; les liens doivent être autorisés sur
   le forum. Les permissions de modération restent respectées.
4. Ouvrir les réglages BlackFury Relay dans l'ACP. Renseigner un identifiant de
   connexion, l'URL HTTPS exacte de WordPress (avec son éventuel `www`), le compte
   et les rubriques permises. Pour **BlackFury Communauté → Le Forum**, saisir **9**.
5. Générer dans un gestionnaire de mots de passe un secret aléatoire d'au moins
   32 caractères, idéalement 64 caractères alphanumériques, et le saisir dans
   les deux applications. Il n'est jamais réaffiché. Un champ vide conserve le
   secret actuel ; le remplacer révoque le précédent. Activer le connecteur.

Les requêtes nécessitent HTTPS de bout en bout et des horloges correctes.
Le délai anti-flood du compte et les limites de longueur du forum sont respectés.
Les demandes limitées attendent le délai annoncé, avec trois tentatives au maximum.
Pour un compte de publication automatisée, l'administrateur phpBB peut accorder
explicitement la permission native d'ignorer le délai anti-flood si cela convient
au fonctionnement de sa rubrique. Les droits de modération restent indépendants.
Derrière un proxy TLS, configurer correctement la détection HTTPS de phpBB.
Le routage doit accepter `app.php/blackfury-relay/v1/check` ; aucune modification
du cœur phpBB ni dépendance à w3all n'est nécessaire.

## Configurer WordPress

Installer Relay 2.3.0 via la mise à jour WordPress ou son ZIP. La bêta et la
2.2.0 se mettent à jour dans le même dossier. Un connecteur phpBB 0.1.0 déjà
configuré reste compatible. WordPress conserve les réglages et les historiques.

Dans **BlackFury Relay → Destinations et suivi** (ou **Destinations and monitoring**) :

- Créer une destination phpBB ; l'URL est `https://blackfury.me/forums/`, sans
  `index.php`, et la rubrique est **9** pour cette première installation.
- Saisir l'identifiant de connexion et le même secret que dans phpBB.
- Choisir la longueur de l'introduction : **150 mots** par défaut, de 10 à 500.
- Enregistrer, puis **Vérifier la connexion sans publier**. Ce bouton ne crée
  aucun sujet. Une absence de permission d'image est signalée.
- Activer la destination pour les nouveaux articles quand la recette est prête.
  Discord peut être activé ou désactivé séparément pour les articles.

L'extrait manuel WordPress prime ; sinon Relay utilise le début du contenu
nettoyé, sans exécuter shortcodes ou blocs dynamiques. Le titre et le permalien
accompagnent l'introduction. L'image mise en avant, si présente, est affichée
depuis son URL source et renvoie à l'article lorsqu'on clique dessus : le fichier
n'est pas copié dans phpBB. Sa disponibilité et sa taille dépendent du site source.
Les visiteurs du forum chargent cette image depuis le serveur qui l'héberge.
Les URL utilisées doivent être des URL HTTPS brutes, sans entités HTML.

Les brouillons, articles privés et protégés sont exclus. Les publications
programmées utilisent WP-Cron. L'activation n'importe pas les anciens articles.
Chaque article peut exclure séparément les destinations dans l'éditeur de blocs
ou classique. L'aperçu utilise le brouillon enregistré. Les modifications d'un
article déjà publié ne créent pas un nouveau sujet et ne synchronisent pas le
sujet existant. Dépublier un article ne supprime pas le sujet déjà créé.

## Historique et reprise

Chaque destination présente ses 50 derniers articles suivis, avec état, HTTP,
date et lien du sujet confirmé. Les historiques Discord et phpBB sont séparés.
Un échec d'une destination n'empêche pas la livraison aux autres.

« En attente de modération » signifie que phpBB a reçu le sujet mais qu'il n'est
pas encore public. Le suivi indique l'état connu à la dernière réponse ; il ne
surveille pas en continu les modifications réalisées dans phpBB.

Après un délai réseau ou une interruption, **Réconcilier / récupérer** consulte
la référence de publication d'origine avant de réessayer. Le connecteur ne crée
pas un nouveau sujet pour une référence déjà confirmée. Un arrêt exactement
entre création du sujet et enregistrement de sa référence peut rester non
confirmé : vérifier manuellement les sujets du compte dans la rubrique avant
toute réparation. Ne pas supprimer arbitrairement la référence ni changer
l'identifiant de connexion pour forcer un nouvel envoi.

Changer ou désactiver une destination arrête les tâches qui ne correspondent
plus à sa configuration. Une rotation du secret conserve les références.
Les secrets ne figurent pas dans les journaux ni les réponses REST publiques ;
ils sont stockés dans les bases de configuration, à inclure dans les sauvegardes
privées. Les instantanés d'introduction restent dans les métadonnées privées
WordPress des articles concernés.

## Retour arrière

Désactiver les destinations avant le retour au ZIP précédent de Relay. La
version 2.2.0 ignore les nouvelles tâches et leurs données restent dans WordPress.
Désactiver le connecteur phpBB arrête ses endpoints. Les sujets existants restent
en place. Les tables des références, des nonces et des verrous de compte sont conservées même après
« Supprimer les données » pour éviter une recréation accidentelle après
réinstallation ; les sauvegarder avec la base et réconcilier avant toute
suppression manuelle de ces tables. La suppression des données retire les
réglages et le module ACP ; ne pas réactiver sans reconfiguration.
Après une interruption du connecteur, un verrou de compte peut retarder un
nouvel envoi jusqu'à cinq minutes ; il expire automatiquement.

La recette sur BlackFury Communauté a vérifié la publication dans « Le Forum »,
l'introduction de 150 mots, l'image liée à l'article et la confirmation de
l'envoi dans Relay. Les publications de recette ont ensuite été retirées.
