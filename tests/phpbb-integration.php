<?php
// Real phpBB3.3.17 and a disposable SQLite database; no production requests.
$root = getenv( 'PHPBB_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/.blackfury-test-only' ) ) { throw new RuntimeException( 'Disposable phpBB required.' ); }
$gateway_file = dirname( __DIR__ ) . '/phpbb/blackfury/relay/service/gateway.php';
if ( ! is_file( $gateway_file ) ) { fwrite( STDERR, "FAIL connector: native phpBB gateway missing\n" ); exit( 1 ); }
define( 'IN_PHPBB', true );
define( 'PHPBB_ENVIRONMENT', 'production' );
$phpbb_root_path = str_replace( '\\', '/', $root ) . '/'; $phpEx = 'php';
require $phpbb_root_path . 'common.php';
require_once $gateway_file;
$request->enable_super_globals();
$user->session_begin(); $auth->acl( $user->data ); $user->setup();
function check_relay( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
check_relay( '3.3.17' === $config['version'], 'Wrong phpBB fixture version.' );
$manager = $phpbb_container->get( 'ext.manager' );
$manager->enable( 'blackfury/relay' );
$config->set( 'blackfury_relay_enabled', 1 );
$config->set( 'blackfury_relay_connection', 'fixture' );
$phpbb_container->get( 'config_text' )->set( 'blackfury_relay_secret', str_repeat( 's', 64 ) );
$config->set( 'blackfury_relay_source', 'https://source.example.invalid/' );
require_once $phpbb_root_path . 'includes/functions_user.php';
$bot_id = user_add( array( 'username' => 'Relay_' . bin2hex( random_bytes( 5 ) ), 'user_password' => $phpbb_container->get( 'passwords.manager' )->hash( 'synthetic-only' ), 'user_email' => 'bot@example.invalid', 'group_id' => 2, 'user_type' => USER_NORMAL ) );
$config->set( 'blackfury_relay_user', $bot_id );
$config->set( 'blackfury_relay_forums', '2' );
$config->set( 'email_enable', 0 );
$gateway = new \blackfury\relay\service\gateway( $db, $config, $user, $auth, $phpbb_container->get( 'config_text' ), $table_prefix, $phpbb_root_path, $phpEx );
function relay_call( $operation, $payload, $stale = false, $nonce = null ) {
    global $gateway;
    $body = json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    $time = (string) ( time() - ( $stale ? 1000 : 0 ) ); $nonce = $nonce ?: bin2hex( random_bytes( 16 ) );
    $signed = "1\nfixture\n$operation\n$time\n$nonce\n" . hash( 'sha256', $body );
    return $gateway->handle( $operation, array( 'connection' => 'fixture', 'time' => $time, 'nonce' => $nonce, 'signature' => hash_hmac( 'sha256', $signed, str_repeat( 's', 64 ) ) ), $body, true );
}
try {
    $payload = array( 'reference' => bin2hex( random_bytes( 16 ) ), 'forum_id' => 2, 'article' => array( 'title' => 'Relay integration fixture', 'introduction' => 'Literal [b]introduction[/b] & source.', 'url' => 'https://source.example.invalid/article/', 'image' => 'https://source.example.invalid/image.jpg' ) );
    check_relay( 401 === relay_call( 'publish', $payload, true )[0], 'Stale authentication accepted.' );
    $result = relay_call( 'publish', $payload );
    check_relay( 200 === $result[0] && 'accepted' === $result[1]['status'], 'Native topic was not accepted: ' . json_encode( $result ) );
    $again = relay_call( 'publish', $payload );
    check_relay( $again[1]['topic_id'] === $result[1]['topic_id'], 'Repeated publication created another topic.' );
    $row = $db->sql_fetchrow( $db->sql_query( 'SELECT * FROM ' . POSTS_TABLE . ' WHERE post_id=' . (int) $result[1]['post_id'] ) );
    $rendered = generate_text_for_display( $row['post_text'], $row['bbcode_uid'], $row['bbcode_bitfield'], 7 );
    check_relay( false !== strpos( $rendered, '<img' ) && false !== strpos( $rendered, 'href="https://source.example.invalid/article/"' ) && false !== strpos( $rendered, 'src="https://source.example.invalid/image.jpg"' ), 'Linked remote featured image missing.' );
    check_relay( false === strpos( $rendered, '<span style="font-weight: bold">introduction' ) && false === strpos( $rendered, '<strong>introduction' ), 'Article injected active BBCode.' );
    $payload['article']['title'] = 'Changed';
    check_relay( 409 === relay_call( 'publish', $payload )[0], 'Reference reused with different content.' );
    check_relay( $result[1]['topic_id'] === relay_call( 'status', $payload )[1]['topic_id'], 'Reconciliation lost confirmed topic.' );
    $pending_reference = bin2hex( random_bytes( 16 ) );
    $db->sql_query( 'INSERT INTO ' . $table_prefix . 'bf_relay_posts ' . $db->sql_build_array( 'INSERT', array( 'publication' => hash( 'sha256', 'fixture:' . $pending_reference ), 'payload_hash' => str_repeat( '0', 64 ), 'forum_id' => 2, 'created' => time() ) ) );
    $pending_payload = $payload; $pending_payload['reference'] = $pending_reference;
    check_relay( 409 === relay_call( 'status', $pending_payload )[0] && 409 === relay_call( 'publish', $pending_payload )[0], 'Interrupted publication claim was automatically released.' );
    $bad_image = $payload; $bad_image['reference'] = bin2hex( random_bytes( 16 ) ); $bad_image['article']['image'] = 'https://source.example.invalid/a.jpg[/img][url=evil]';
    check_relay( 422 === relay_call( 'publish', $bad_image )[0], 'Image URL injected BBCode.' );
    $db->sql_query( 'UPDATE ' . POSTS_TABLE . ' SET post_visibility=0 WHERE post_id=' . (int) $result[1]['post_id'] );
    check_relay( 'moderated' === relay_call( 'status', $payload )[1]['status'], 'Moderated topic reported as publicly accepted.' );
    $db->sql_query( 'UPDATE ' . USERS_TABLE . ' SET user_type=' . USER_INACTIVE . ' WHERE user_id=' . (int) $bot_id );
    check_relay( 403 === relay_call( 'check', $payload )[0], 'Inactive posting account accepted.' );
    $db->sql_query( 'UPDATE ' . USERS_TABLE . ' SET user_type=' . USER_NORMAL . ' WHERE user_id=' . (int) $bot_id );
    $payload['forum_id'] = 1;
    check_relay( 403 === relay_call( 'publish', $payload )[0], 'Unapproved target forum accepted.' );
    $nonce = bin2hex( random_bytes( 16 ) );
    $payload['forum_id'] = 2;
    check_relay( 200 === relay_call( 'check', $payload, false, $nonce )[0] && 401 === relay_call( 'check', $payload, false, $nonce )[0], 'Request replay accepted.' );
    $config->set( 'blackfury_relay_enabled', 0 );
    check_relay( 403 === relay_call( 'check', $payload )[0], 'Revoked connector accepted a request.' );
    echo "PASS native phpBB3.3.17: topic, image link, literal text, durable duplicate prevention, reconciliation, target restriction, replay and revocation\n";
} catch ( Throwable $e ) { fwrite( STDERR, 'FAIL phpBB: ' . $e->getMessage() . "\n" ); exit( 1 ); }
