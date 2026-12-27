<?php
if ( ! defined( 'IN_PHPBB' ) ) { exit; }
$lang = array_merge( $lang ?? array(), array(
	'ACP_BLACKFURY_RELAY' => 'BlackFury Relay', 'BFR_HELP' => 'Connectez un site WordPress. Choisissez un compte ordinaire actif autorisé à créer des sujets, des liens et des images dans les rubriques permises. Les références de publication sont conservées lors de la désactivation et de la suppression des données pour éviter les doublons.',
	'BFR_ENABLED' => 'Activer le connecteur', 'BFR_CONNECTION' => 'Identifiant de connexion', 'BFR_SOURCE' => 'URL du site WordPress autorisé (HTTPS)', 'BFR_SECRET' => 'Secret aléatoire partagé (32 caractères minimum)', 'BFR_KEEP_SECRET' => 'Laisser vide pour conserver le secret existant. Saisir le même secret dans WordPress. Le remplacer révoque le précédent.', 'BFR_USER' => 'Identifiant du compte de publication', 'BFR_FORUMS' => 'Identifiants des rubriques permises, séparés par des virgules', 'BFR_INVALID' => 'Vérifier la connexion, la source HTTPS, le secret et les rubriques autorisées.'
) );
