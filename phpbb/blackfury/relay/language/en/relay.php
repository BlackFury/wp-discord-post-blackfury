<?php
if ( ! defined( 'IN_PHPBB' ) ) { exit; }
$lang = array_merge( $lang ?? array(), array(
	'ACP_BLACKFURY_RELAY' => 'BlackFury Relay', 'BFR_HELP' => 'Connect a WordPress site. Use an active ordinary account with posting, links and image permissions in the permitted forums. Publication references survive disabling and purging the extension to prevent duplicates.',
	'BFR_ENABLED' => 'Enable connector', 'BFR_CONNECTION' => 'Connection ID', 'BFR_SOURCE' => 'Allowed WordPress site URL (HTTPS)', 'BFR_SECRET' => 'Shared random secret (at least 32 characters)', 'BFR_KEEP_SECRET' => 'Leave empty to preserve the existing secret. Enter the same secret in WordPress. Replacing it revokes the previous secret.', 'BFR_USER' => 'Posting account user ID', 'BFR_FORUMS' => 'Permitted forum IDs, comma separated', 'BFR_INVALID' => 'Check connection ID, HTTPS source, secret and permitted forums.'
) );
