<?php
// Real phpBB3.3.17 and a disposable SQLite database; no production requests.
$root = getenv( 'PHPBB_TEST_ROOT' );
$passed = false;
register_shutdown_function( static function () use ( &$passed ) { if ( ! $passed ) { exit( 1 ); } } );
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
$config->set( 'max_post_chars', 60000 ); $config->set( 'min_post_chars', 1 ); $config->set( 'flood_interval', 15 );
$focus = $argv[1] ?? '';
require_once $phpbb_root_path . 'includes/acp/auth.php';
$permissions = new auth_admin();
if ( ! in_array( $focus, array( 'flood', 'concurrent-flood' ), true ) ) { $permissions->acl_set( 'user', 2, $bot_id, array( 'f_ignoreflood' => ACL_YES ) ); }
$gateway = new \blackfury\relay\service\gateway( $db, $config, $user, $auth, $phpbb_container->get( 'config_text' ), $table_prefix, $phpbb_root_path, $phpEx );
function relay_call( $operation, $payload, $stale = false, $nonce = null ) {
    global $gateway;
    $body = json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    $time = (string) ( time() - ( $stale ? 1000 : 0 ) ); $nonce = $nonce ?: bin2hex( random_bytes( 16 ) );
    $signed = "1\nfixture\n$operation\n$time\n$nonce\n" . hash( 'sha256', $body );
    return $gateway->handle( $operation, array( 'connection' => 'fixture', 'time' => $time, 'nonce' => $nonce, 'signature' => hash_hmac( 'sha256', $signed, str_repeat( 's', 64 ) ) ), $body, true );
}
function relay_workers( array $payloads ) {
    $children = array(); $results = array();
    foreach ( $payloads as $payload ) {
        putenv( 'RELAY_FIXTURE_PAYLOAD=' . base64_encode( json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
        $pipes = array(); $process = proc_open( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/phpbb-worker.php' ), array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
        check_relay( is_resource( $process ), 'Unable to start concurrent worker.' ); fclose( $pipes[0] ); $children[] = array( $process, $pipes );
    }
    $deadline = microtime( true ) + 30;
    foreach ( $children as $child ) {
        do { $state = proc_get_status( $child[0] ); if ( $state['running'] ) { usleep( 20000 ); } } while ( $state['running'] && microtime( true ) < $deadline );
        if ( $state['running'] ) { foreach ( $children as $running ) { proc_terminate( $running[0] ); } throw new RuntimeException( 'Concurrent workers exceeded 30 seconds; possible database lock.' ); }
        $output = stream_get_contents( $child[1][1] ); $errors = stream_get_contents( $child[1][2] ); fclose( $child[1][1] ); fclose( $child[1][2] ); $exit = proc_close( $child[0] );
        if ( $exit < 0 && $state['exitcode'] >= 0 ) { $exit = $state['exitcode']; }
        $reply = json_decode( $output, true );
        check_relay( 0 === $exit && '' === $errors && is_array( $reply ), 'Concurrent worker failed: ' . $output . $errors ); $results[] = $reply;
    }
    return $results;
}
try {
    check_relay( $phpbb_container->get( 'blackfury.relay.controller' ) instanceof \blackfury\relay\controller\main, 'Companion controller service did not load.' );
    $router = $phpbb_container->get( 'router' );
    $router->getContext()->setMethod( 'POST' );
    $route = $router->match( '/blackfury-relay/v1/check' );
    check_relay( 'blackfury.relay.controller:handle' === $route['_controller'], 'Companion route is not registered.' );
    $payload = array( 'reference' => bin2hex( random_bytes( 16 ) ), 'forum_id' => 2, 'article' => array( 'title' => 'Relay integration fixture', 'introduction' => 'Literal [b]introduction[/b] & source.', 'url' => 'https://source.example.invalid/article/', 'image' => 'https://source.example.invalid/image.jpg' ) );
    if ( 'encoded-image' === $focus ) {
        check_relay( ! \blackfury\relay\service\gateway::url( 'https://source.example.invalid/image.jpg?x=&#91;/img&#93;&#91;url=https://evil.example/&#93;x&#91;/url&#93;' ), 'Entity-encoded image URL accepted.' );
        $passed = true; echo "PASS safety encoded-image\n"; exit;
    }
    if ( in_array( $focus, array( 'limits', 'minimum' ), true ) ) {
        $config->set( 'max_post_chars', 'limits' === $focus ? 10 : 60000 ); $config->set( 'min_post_chars', 'minimum' === $focus ? 5000 : 1 );
        $rejection = relay_call( 'publish', $payload );
        check_relay( 422 === $rejection[0], 'Native message length limit bypassed: ' . json_encode( $rejection ) );
        $config->set( 'max_post_chars', 60000 ); $config->set( 'min_post_chars', 1 );
        check_relay( 404 === relay_call( 'status', $payload )[0], 'Invalid message stranded a publication reference.' );
        $passed = true; echo "PASS safety $focus\n"; exit;
    }
    if ( 'flood' === $focus ) {
        $config->set( 'flood_interval', 60 ); $db->sql_query( 'UPDATE ' . USERS_TABLE . ' SET user_lastpost_time=' . time() . ' WHERE user_id=' . (int) $bot_id );
        $rejection = relay_call( 'publish', $payload );
        check_relay( 429 === $rejection[0] && ( $rejection[1]['retry_after'] ?? 0 ) > 0, 'Native flood limit bypassed: ' . json_encode( $rejection ) );
        check_relay( 404 === relay_call( 'status', $payload )[0], 'Flood refusal stranded a publication reference.' );
        $passed = true; echo "PASS safety flood\n"; exit;
    }
    if ( 'concurrent-flood' === $focus ) {
        $config->set( 'flood_interval', 60 ); $second = $payload; $second['reference'] = bin2hex( random_bytes( 16 ) );
        $replies = relay_workers( array( $payload, $second ) ); $codes = array_column( $replies, 0 ); sort( $codes );
        check_relay( array( 200, 429 ) === $codes, 'Concurrent distinct articles bypassed account flood limit: ' . json_encode( $replies ) );
        $passed = true; echo "PASS safety concurrent-flood\n"; exit;
    }
    if ( 'literal' === $focus ) {
        $result = relay_call( 'publish', $payload );
        check_relay( 200 === $result[0], 'Literal fixture was rejected.' );
        $query = $db->sql_query( 'SELECT * FROM ' . POSTS_TABLE . ' WHERE post_id=' . (int) $result[1]['post_id'] ); $row = $db->sql_fetchrow( $query ); $db->sql_freeresult( $query );
        $rendered = generate_text_for_display( $row['post_text'], $row['bbcode_uid'], $row['bbcode_bitfield'], 7 );
        $document = new DOMDocument(); @$document->loadHTML( $rendered ); $xpath = new DOMXPath( $document );
        check_relay( 0 === $xpath->query( '//b | //strong' )->length && false !== strpos( $document->textContent, 'Literal [b]introduction[/b] & source.' ), 'Article BBCode became active instead of literal visible text.' );
        $passed = true; echo "PASS safety literal\n"; exit;
    }
    check_relay( 401 === relay_call( 'publish', $payload, true )[0], 'Stale authentication accepted.' );
    $result = relay_call( 'publish', $payload );
    check_relay( 200 === $result[0] && 'accepted' === $result[1]['status'], 'Native topic was not accepted: ' . json_encode( $result ) );
    $again = relay_call( 'publish', $payload );
    check_relay( $again[1]['topic_id'] === $result[1]['topic_id'], 'Repeated publication created another topic.' );
    $race = $payload; $race['reference'] = bin2hex( random_bytes( 16 ) ); $race['article']['title'] = 'Concurrency ' . bin2hex( random_bytes( 8 ) );
    putenv( 'RELAY_FIXTURE_PAYLOAD=' . base64_encode( json_encode( $race, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
    $children = array();
    for ( $i = 0; $i < 2; ++$i ) {
        $pipes = array(); $process = proc_open( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/phpbb-worker.php' ), array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
        check_relay( is_resource( $process ), 'Unable to start concurrent worker.' ); fclose( $pipes[0] ); $children[] = array( $process, $pipes );
    }
    $deadline = microtime( true ) + 30;
    foreach ( $children as $child ) {
        do { $state = proc_get_status( $child[0] ); if ( $state['running'] ) { usleep( 20000 ); } } while ( $state['running'] && microtime( true ) < $deadline );
        if ( $state['running'] ) { foreach ( $children as $running ) { proc_terminate( $running[0] ); } throw new RuntimeException( 'Concurrent workers exceeded 30 seconds; possible database lock.' ); }
        $output = stream_get_contents( $child[1][1] ); $errors = stream_get_contents( $child[1][2] ); fclose( $child[1][1] ); fclose( $child[1][2] ); $exit = proc_close( $child[0] );
        if ( $exit < 0 && $state['exitcode'] >= 0 ) { $exit = $state['exitcode']; }
        $reply = json_decode( $output, true );
        check_relay( 0 === $exit && '' === $errors && is_array( $reply ) && in_array( $reply[0], array( 200, 409 ), true ), 'Concurrent worker failed: ' . $output . $errors );
    }
    $count = $db->sql_fetchfield( 'total', false, $db->sql_query( "SELECT COUNT(*) AS total FROM " . TOPICS_TABLE . " WHERE topic_title='" . $db->sql_escape( $race['article']['title'] ) . "'" ) );
    check_relay( 1 === (int) $count, 'Concurrent workers created zero or multiple topics.' );
    $row = $db->sql_fetchrow( $db->sql_query( 'SELECT * FROM ' . POSTS_TABLE . ' WHERE post_id=' . (int) $result[1]['post_id'] ) );
    $rendered = generate_text_for_display( $row['post_text'], $row['bbcode_uid'], $row['bbcode_bitfield'], 7 );
    check_relay( false !== strpos( $rendered, '<img' ) && false !== strpos( $rendered, 'href="https://source.example.invalid/article/"' ) && false !== strpos( $rendered, 'src="https://source.example.invalid/image.jpg"' ), 'Linked remote featured image missing.' );
    $document = new DOMDocument(); @$document->loadHTML( $rendered ); $xpath = new DOMXPath( $document );
    check_relay( 0 === $xpath->query( '//b | //strong' )->length && false !== strpos( $document->textContent, 'Literal [b]introduction[/b] & source.' ), 'Article injected active BBCode.' );
    $payload['article']['title'] = 'Changed';
    check_relay( 409 === relay_call( 'publish', $payload )[0], 'Reference reused with different content.' );
    check_relay( $result[1]['topic_id'] === relay_call( 'status', $payload )[1]['topic_id'], 'Reconciliation lost confirmed topic.' );
    $pending_reference = bin2hex( random_bytes( 16 ) );
    $db->sql_query( 'INSERT INTO ' . $table_prefix . 'bf_relay_posts ' . $db->sql_build_array( 'INSERT', array( 'publication' => hash( 'sha256', 'fixture:' . $pending_reference ), 'payload_hash' => str_repeat( '0', 64 ), 'forum_id' => 2, 'created' => time() ) ) );
    $pending_payload = $payload; $pending_payload['reference'] = $pending_reference;
    check_relay( 409 === relay_call( 'status', $pending_payload )[0] && 409 === relay_call( 'publish', $pending_payload )[0], 'Interrupted publication claim was automatically released.' );
    $bad_image = $payload; $bad_image['reference'] = bin2hex( random_bytes( 16 ) ); $bad_image['article']['image'] = 'https://source.example.invalid/a.jpg[/img][url=evil]';
    check_relay( 422 === relay_call( 'publish', $bad_image )[0], 'Image URL injected BBCode.' );
    $db->sql_query( 'UPDATE ' . FORUMS_TABLE . ' SET forum_status=' . ITEM_LOCKED . ' WHERE forum_id=2' );
    check_relay( 403 === relay_call( 'check', $payload )[0], 'Locked forum accepted posts.' );
    $db->sql_query( 'UPDATE ' . FORUMS_TABLE . ' SET forum_status=0 WHERE forum_id=2' );
    require_once $phpbb_root_path . 'includes/acp/auth.php';
    $permissions = new auth_admin();
    $permissions->acl_set( 'user', 2, $bot_id, array( 'f_noapprove' => ACL_NEVER ) );
    $moderated = $payload; $moderated['reference'] = bin2hex( random_bytes( 16 ) );
    $moderated_result = relay_call( 'publish', $moderated );
    check_relay( 200 === $moderated_result[0] && 'moderated' === $moderated_result[1]['status'], 'Native moderation permissions bypassed: ' . json_encode( $moderated_result ) );
    $permissions->acl_set( 'user', 2, $bot_id, array( 'f_post' => ACL_NEVER ) );
    check_relay( 403 === relay_call( 'check', $payload )[0], 'Native posting ACL bypassed.' );
    $permissions->acl_set( 'user', 2, $bot_id, array( 'f_post' => ACL_YES ) );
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
    $passed = true;
    echo "PASS native phpBB3.3.17: routes, topic, linked image, literal text, concurrent workers, durable references, reconciliation, ACL, moderation, replay and revocation\n";
} catch ( Throwable $e ) { fwrite( STDERR, 'FAIL phpBB: ' . $e->getMessage() . "\n" ); exit( 1 ); }
