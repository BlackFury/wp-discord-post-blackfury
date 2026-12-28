# Changelog

## 2.3.0 — Destinations et phpBB

- Publication stable du flux phpBB validé sur BlackFury Communauté, avec introduction, image cliquable et suivi par destination.
- Mise à jour native depuis la bêta et la 2.2.0 par le canal GitHub. Les destinations, leurs réglages et leurs historiques restent disponibles après l'installation.

## 2.3.0-beta.1 — Destinations et phpBB

- Ajoute une destination phpBB, son connecteur autonome pour phpBB 3.3.17 et ses réglages de connexion.
- Publie une introduction de 150 mots par défaut, le lien et l'image mise en avant distante cliquable vers l'article.
- Sépare les tâches, les exclusions et les historiques par destination ; conserve le circuit et l'historique Discord.
- Vérifie la connexion sans publier et rapproche les demandes non confirmées avec leur référence persistante.
- Affiche BlackFury comme auteur et mainteneur de Relay ; conserve les crédits d'origine dans les sources et les archives de provenance.
- Reporte la soumission à WordPress.org à une version plus avancée ; maintient le canal de distribution GitHub.

## 2.2.0 — Première version stable

- Publication stable du parcours validé en bêta 2, sous l'identité indépendante BlackFury Relay.
- Migration depuis WP Discord Post, routage éditorial, suivi des envois et mises à jour GitHub vérifiées.
- L'importeur reste disponible jusqu'à la version 2.5, avec un garde-fou de publication.

## 2.2.0-beta.2 — Distribution indépendante

- Identité, réglages et marqueurs propres à BlackFury Relay.
- Import des réglages historiques et des anciens marqueurs, sans supprimer la source ni écraser une configuration Relay. Retrait prévu pour la 2.5 avec garde-fou de construction.
- Canal stable GitHub Releases dans WordPress, avec vérification du ZIP et respect du choix de mise à jour automatique.

## 2.2.0-beta.1 — BlackFury Relay

- Nouveau parcours d'administration pour connecter et tester des salons.
- Routage par catégorie, choix par article et aperçu dans les éditeurs WordPress.
- File WP-Cron, acceptation confirmée par réponse Discord avec identifiant, reprise des limitations 429 et état incertain en cas de réponse perdue.
- Journal par article, relance explicite et conservation des anciens réglages et marqueurs.

## 2.1.1 — BlackFury — 2026-11-11

- Retire le lien `add_query_arg()` non échappé du bouton de mème.
- Introduit une action POST dédiée, réservée aux administrateurs autorisés et protégée par nonce.
- Refuse l'ancien déclenchement GET; fixe la redirection et utilise HTTPS pour Giphy.
- Remplace les journaux contenant les en-têtes, messages, embeds et erreurs privées par des statuts génériques.
- Ajoute `Update URI: false`, tests de régression, provenance SVN, ZIP reproductible et procédures.
- Conserve les clés d'options, classes, filtres et métadonnées d'origine; aucune migration de base.

## 2.1.0 — upstream

Import exact des 12 fichiers du tag SVN WordPress 2.1.0, à la révision 1928520
(2018-08-22), sous le tag Git `upstream-2.1.0`. Historique original conservé dans `readme.txt`.
