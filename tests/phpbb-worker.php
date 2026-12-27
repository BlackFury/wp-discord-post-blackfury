<?php
$root = getenv( 'PHPBB_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/.blackfury-test-only' ) ) { throw new RuntimeException( 'Disposable phpBB required.' ); }
define( 'IN_PHPBB', true ); define( 'PHPBB_ENVIRONMENT', 'production' );
$phpbb_root_path = str_replace( '\\', '/', $root ) . '/'; $phpEx = 'php';
require $phpbb_root_path . 'common.php';
$request->enable_super_globals(); $user->session_begin(); $auth->acl( $user->data ); $user->setup();
$body = base64_decode( getenv( 'RELAY_FIXTURE_PAYLOAD' ), true );
$time = (string) time(); $nonce = bin2hex( random_bytes( 16 ) );
$signed = "1\nfixture\npublish\n$time\n$nonce\n" . hash( 'sha256', $body );
$gateway = $phpbb_container->get( 'blackfury.relay.gateway' );
echo json_encode( $gateway->handle( 'publish', array( 'connection' => 'fixture', 'time' => $time, 'nonce' => $nonce, 'signature' => hash_hmac( 'sha256', $signed, str_repeat( 's', 64 ) ) ), $body, true ) );
