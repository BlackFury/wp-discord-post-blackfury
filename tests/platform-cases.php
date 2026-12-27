<?php
load_subject();
expect_true( class_exists( 'BlackFury_Relay_Platforms' ), 'Independent platform delivery is missing.' );
$platforms = BlackFury_Relay_Platforms::instance();
$destination_id = 'fixture-' . wp_generate_uuid4();
$destination = array( 'provider' => 'phpbb', 'label' => 'Forum fixture', 'enabled' => true, 'url' => 'https://forum.example.invalid/forums/', 'connection' => 'fixture', 'secret' => str_repeat( 's', 64 ), 'forum' => 9, 'words' => 150 );
update_option( BlackFury_Relay_Platforms::DESTINATIONS, array( $destination_id => $destination ), false );
$post_id = wp_insert_post( array( 'post_title' => 'Topic title', 'post_excerpt' => 'Manual introduction', 'post_content' => '<p>Automatic introduction</p>', 'post_status' => 'draft' ) );
if ( 'platform-admin' === $case ) {
    expect_true( class_exists( 'BlackFury_Relay_Platform_Admin' ), 'Platform configuration screen missing.' );
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = array( '_wpnonce' => wp_create_nonce( BlackFury_Relay_Platform_Admin::ACTION ), 'operation' => 'save', 'destination' => $destination_id, 'label' => 'Edited label', 'url' => $destination['url'], 'connection' => 'fixture', 'secret' => '', 'forum' => '9', 'words' => '150', 'enabled' => '1' );
    wp_set_current_user( $GLOBALS['subscriber_id'] );
    $rejected = false;
    try { do_action( 'admin_post_' . BlackFury_Relay_Platform_Admin::ACTION ); } catch ( TestStop $e ) { $rejected = 403 === $e->status; }
    expect_true( $rejected, 'Subscriber changed platform connection.' );
    wp_set_current_user( $GLOBALS['admin_id'] );
    $_POST['_wpnonce'] = 'bad-nonce';
    $rejected = false;
    try { do_action( 'admin_post_' . BlackFury_Relay_Platform_Admin::ACTION ); } catch ( TestStop $e ) { $rejected = 403 === $e->status; }
    expect_true( $rejected, 'Administrator bypassed platform CSRF protection.' );
    $_POST['_wpnonce'] = wp_create_nonce( BlackFury_Relay_Platform_Admin::ACTION );
    try { do_action( 'admin_post_' . BlackFury_Relay_Platform_Admin::ACTION ); } catch ( TestRedirect $e ) {}
    expect_true( str_repeat( 's', 64 ) === BlackFury_Relay_Platforms::destinations()[$destination_id]['secret'], 'Empty password field erased connection secret.' );
    ob_start(); ( new BlackFury_Relay_Platform_Admin( false ) )->screen(); $html = ob_get_clean();
    expect_true( false === strpos( $html, str_repeat( 's', 64 ) ), 'Settings/journal echoed secret.' );
    return;
}
if ( 'platform-discord-off' === $case ) {
    update_option( 'blackfury_relay_discord_enabled', 'no' );
    wp_publish_post( $post_id );
    expect_true( ! wp_next_scheduled( BlackFury_Relay_Delivery::EVENT, array( $post_id ) ) && get_post_meta( $post_id, BlackFury_Relay_Platforms::job_key( $destination_id ), true ), 'phpBB-only mode still requires Discord.' );
    return;
}
if ( 'platform-isolation' === $case ) {
    $second_id = 'second-' . $post_id;
    $second = $destination; $second['label'] = 'Second forum';
    update_option( BlackFury_Relay_Platforms::DESTINATIONS, array( $destination_id => $destination, $second_id => $second ) );
    update_post_meta( $post_id, BlackFury_Relay_Platforms::EXCLUDED, array( $second_id ) );
    wp_publish_post( $post_id );
    expect_true( get_post_meta( $post_id, BlackFury_Relay_Platforms::job_key( $destination_id ), true ) && ! get_post_meta( $post_id, BlackFury_Relay_Platforms::job_key( $second_id ), true ), 'Destination exclusion leaked across queues.' );
    $second_post = wp_insert_post( array( 'post_title' => 'Only second destination', 'post_status' => 'draft' ) );
    update_post_meta( $second_post, BlackFury_Relay_Platforms::EXCLUDED, array( $destination_id ) ); wp_publish_post( $second_post );
    ob_start(); ( new BlackFury_Relay_Platform_Admin( false ) )->screen(); $html = ob_get_clean();
    $doc = new DOMDocument(); @$doc->loadHTML( $html ); $xpath = new DOMXPath( $doc );
    $sections = $xpath->query( '//section[h2[contains(text(),"Second forum")]]//table//tbody//tr' );
    expect_true( 1 === $sections->length && false !== strpos( $sections->item( 0 )->textContent, 'Only second destination' ), 'Destination history contains another destination posts.' );
    return;
}
if ( 'platform-payload' === $case ) {
    $image_id = wp_insert_attachment( array( 'post_title' => 'Image', 'post_mime_type' => 'image/jpeg', 'guid' => 'https://example.invalid/featured.jpg' ), '', $post_id );
    update_post_meta( $image_id, '_wp_attached_file', 'featured.jpg' );
    set_post_thumbnail( $post_id, $image_id );
    $payload = BlackFury_Relay_Platforms::payload( get_post( $post_id ), 150 );
    expect_true( 'Manual introduction' === $payload['introduction'], 'Manual introduction must take precedence.' );
    expect_true( false !== strpos( $payload['image'], 'featured.jpg' ) && get_permalink( $post_id ) === $payload['url'], 'Featured image and article link missing.' );
    wp_update_post( array( 'ID' => $post_id, 'post_excerpt' => '', 'post_content' => '<script>private script</script>[gallery ids="42"] ' . implode( ' ', array_fill( 0, 170, 'word' ) ) ) );
    $payload = BlackFury_Relay_Platforms::payload( get_post( $post_id ), 150 );
    expect_true( 150 === str_word_count( $payload['introduction'] ) && false === strpos( $payload['introduction'], 'gallery' ) && false === strpos( $payload['introduction'], 'private' ), 'Automatic introduction leaked dynamic content or exceeded limit.' );
    return;
}
if ( 'platform-private' === $case ) {
    wp_update_post( array( 'ID' => $post_id, 'post_password' => 'fixture' ) );
    wp_publish_post( $post_id );
    expect_true( ! get_post_meta( $post_id, BlackFury_Relay_Platforms::job_key( $destination_id ), true ), 'Protected article queued for phpBB.' );
    return;
}
if ( 'platform-rest' === $case ) {
    BlackFury_Relay_Platforms::register_editor_meta();
    update_post_meta( $post_id, BlackFury_Relay_Platforms::EXCLUDED, array( $destination_id ) );
    wp_publish_post( $post_id ); wp_set_current_user( 0 );
    $rest = rest_do_request( '/wp/v2/posts/' . $post_id );
    $public = wp_json_encode( $rest->get_data() );
    expect_true( false === strpos( $public, BlackFury_Relay_Platforms::EXCLUDED ) && false === strpos( $public, $destination_id ), 'Routing data leaked into public REST response.' );
    return;
}
if ( 'platform-optout' === $case ) {
    update_post_meta( $post_id, BlackFury_Relay_Platforms::EXCLUDED, array( $destination_id ) );
    wp_publish_post( $post_id );
    expect_true( ! get_post_meta( $post_id, BlackFury_Relay_Platforms::job_key( $destination_id ), true ), 'Excluded destination queued.' );
    expect_true( wp_next_scheduled( BlackFury_Relay_Delivery::EVENT, array( $post_id ) ), 'phpBB opt-out disabled Discord.' );
    return;
}
$operations = array();
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$operations ) {
    if ( false === strpos( $url, 'blackfury-relay/v1/' ) ) { return $pre; }
    $operation = basename( $url );
    $operations[] = $operation;
    expect_true( 0 === $args['redirection'] && isset( $args['headers']['X-Relay-Signature'] ), 'Unsafe or unauthenticated connector request.' );
    if ( 'platform-uncertain' === $GLOBALS['case'] && 'publish' === $operation ) { return new WP_Error( 'fixture_timeout', 'Timeout' ); }
    $data = array( 'protocol' => 1, 'status' => 'accepted', 'topic_id' => 123, 'post_id' => 456, 'forum_id' => 9 );
    return array( 'headers' => array(), 'body' => json_encode( $data ), 'response' => array( 'code' => 200 ) );
}, 200, 3 );
wp_publish_post( $post_id );
$key = BlackFury_Relay_Platforms::job_key( $destination_id );
$job = get_post_meta( $post_id, $key, true );
expect_true( is_array( $job ) && 'pending' === $job['status'], 'New public article did not queue its phpBB destination.' );
if ( 'platform-privacy-after-queue' === $case ) {
    wp_update_post( array( 'ID' => $post_id, 'post_password' => 'fixture' ) );
    $platforms->deliver( $post_id, $destination_id );
    expect_true( 'skipped' === get_post_meta( $post_id, $key, true )['status'] && ! $operations, 'Article protected after enqueue was disclosed.' );
    return;
}
if ( 'platform-changed' === $case ) {
    $destination['forum'] = 16;
    update_option( BlackFury_Relay_Platforms::DESTINATIONS, array( $destination_id => $destination ) );
    $platforms->deliver( $post_id, $destination_id );
    expect_true( 'destination_changed' === get_post_meta( $post_id, $key, true )['reason'] && ! $operations, 'Queued delivery silently changed destination.' );
    return;
}
$platforms->deliver( $post_id, $destination_id );
$job = get_post_meta( $post_id, $key, true );
if ( 'platform-uncertain' === $case ) {
    expect_true( 'uncertain' === $job['status'], 'Timeout must remain unconfirmed.' );
    $platforms->retry( $post_id, $destination_id );
    $platforms->deliver( $post_id, $destination_id );
    expect_true( array( 'publish', 'status' ) === $operations, 'Retry blindly created another topic after a timeout.' );
    expect_true( 'accepted' === get_post_meta( $post_id, $key, true )['status'], 'Status reconciliation failed.' );
} else {
    expect_true( 'accepted' === $job['status'] && 123 === $job['topic_id'], 'Confirmed phpBB topic missing from journal.' );
    wp_update_post( array( 'ID' => $post_id, 'post_title' => 'Edited' ) );
    $platforms->deliver( $post_id, $destination_id );
    expect_true( array( 'publish' ) === $operations, 'Editing or repeated worker execution duplicated topic.' );
    expect_true( ! get_post_meta( $post_id, '_blackfury_relay_published', true ), 'phpBB success marked Discord as delivered.' );
}
