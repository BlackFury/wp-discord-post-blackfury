<?php
// Run only in the disposable installation containing the tested release ZIP.
define( 'FS_METHOD', 'direct' );
require __DIR__ . '/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
try {
    $fixture = $argv[1] ?? '';
    expect_true( is_file( $fixture ), 'Prepare the update fixture first.' );
    $target = $argv[2] ?? '2.4.99';
    expect_true( 1 === preg_match( '/^\d+\.\d+\.\d+$/D', $target ), 'Expected a stable version number.' );
    $basename = 'blackfury-relay/blackfury-relay.php';
    $installed = WP_PLUGIN_DIR . '/' . $basename;
    expect_true( is_file( $installed ), 'Install the current package in the test site first.' );
    require $installed;
    $before = get_plugin_data( $installed, false, false )['Version'];
    $source = BlackFury_Relay_Updates::REPOSITORY . "/releases/download/v$target/blackfury-relay-$target.zip";
    $release = array(
        'version' => $target, 'url' => BlackFury_Relay_Updates::REPOSITORY,
        'package' => $source, 'sha256' => hash_file( 'sha256', $fixture ),
    );
    set_site_transient( BlackFury_Relay_Updates::CACHE, array( 'release' => $release ) );
    $offered = BlackFury_Relay_Updates::offer( false, get_plugin_data( $installed, false, false ), $basename );
    expect_true( $target === $offered['version'] && $source === $offered['package'], 'WordPress did not receive the expected stable update.' );
    $destinations = array( 'test-forum' => array( 'provider' => 'phpbb', 'forum' => 9, 'enabled' => true ) );
    update_option( 'blackfury_relay_destinations', $destinations, false );
    $post_id = wp_insert_post( array( 'post_title' => 'Existing relay history', 'post_status' => 'draft' ), true );
    expect_true( is_int( $post_id ) && $post_id > 0, 'Could not create article fixture.' );
    $job_key = '_blackfury_relay_destination_test-forum';
    $history = array( 'status' => 'accepted', 'topic_id' => 123 );
    update_post_meta( $post_id, $job_key, $history );
    set_site_transient( 'update_plugins', (object) array( 'response' => array( $basename => (object) $offered ) ) );
    $corrupt = true;
    add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$corrupt, $fixture, $source ) {
        if ( $url !== $source || empty( $args['filename'] ) ) {
            return $pre;
        }
        if ( $corrupt ) {
            file_put_contents( $args['filename'], 'corrupted update fixture' );
        } else {
            copy( $fixture, $args['filename'] );
        }
        return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array() );
    }, 100, 3 );
    $result = ( new Plugin_Upgrader( new Automatic_Upgrader_Skin() ) )->bulk_upgrade( array( $basename ) );
    expect_true( is_wp_error( $result[ $basename ] ?? null ) && 'relay_update_checksum' === $result[ $basename ]->get_error_code(), 'Native upgrader did not reject the corrupted package.' );
    expect_true( $before === get_plugin_data( $installed, false, false )['Version'], 'Failed upgrade replaced the installed plugin.' );
    $corrupt = false;
    set_site_transient( 'update_plugins', (object) array( 'response' => array( $basename => (object) $offered ) ) );
    $result = ( new Plugin_Upgrader( new Automatic_Upgrader_Skin() ) )->bulk_upgrade( array( $basename ) );
    expect_true( ! empty( $result[ $basename ] ) && ! is_wp_error( $result[ $basename ] ), 'Native upgrader did not install the verified package.' );
    expect_true( $target === get_plugin_data( $installed, false, false )['Version'], 'Expected upgrade did not replace Relay in its own folder.' );
    expect_true( $GLOBALS['fixture_options']['blackfury_relay_post_webhook_url'] === get_option( 'blackfury_relay_post_webhook_url' ), 'Upgrade lost the Relay webhook setting.' );
    expect_true( $destinations === get_option( 'blackfury_relay_destinations' ), 'Upgrade lost the relay destination.' );
    expect_true( $history === get_post_meta( $post_id, $job_key, true ), 'Upgrade lost the destination delivery history.' );
    delete_site_transient( BlackFury_Relay_Updates::CACHE );
    echo "PASS WordPress update $before → $target: rejected corrupt ZIP, installed verified stable ZIP, preserved settings and history\n";
} catch ( Throwable $e ) {
    fwrite( STDERR, 'FAIL WordPress update: ' . $e->getMessage() . "\n" );
    exit( 1 );
}
