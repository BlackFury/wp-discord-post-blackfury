<?php
load_subject();
expect_true( class_exists( 'BlackFury_Relay_Platforms' ), 'Independent platform delivery is missing.' );
$platforms = BlackFury_Relay_Platforms::instance();
$destination_id = 'fixture-phpbb';
$destination = array( 'provider' => 'phpbb', 'label' => 'Forum fixture', 'enabled' => true, 'url' => 'https://forum.example.invalid/forums/', 'connection' => 'fixture', 'secret' => str_repeat( 's', 64 ), 'forum' => 9, 'words' => 150 );
update_option( BlackFury_Relay_Platforms::DESTINATIONS, array( $destination_id => $destination ), false );
$post_id = wp_insert_post( array( 'post_title' => 'Topic title', 'post_excerpt' => 'Manual introduction', 'post_content' => '<p>Automatic introduction</p>', 'post_status' => 'draft' ) );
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
