<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Platform configuration, per-article choices and per-destination monitoring. */
final class BlackFury_Relay_Platform_Admin {
	const PAGE = 'blackfury-relay-destinations';
	const ACTION = 'blackfury_relay_platform_manage';
	public function __construct( $register = true ) {
		if ( ! $register ) { return; }
		add_action( 'admin_menu', function () { add_submenu_page( 'blackfury-relay', __( 'Destinations and monitoring', 'blackfury-relay' ), __( 'Destinations and monitoring', 'blackfury-relay' ), 'manage_options', self::PAGE, array( $this, 'screen' ) ); } );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'manage' ) );
		add_action( 'add_meta_boxes_post', function () { $screen = get_current_screen(); if ( $screen && $screen->is_block_editor() ) { return; } add_meta_box( 'blackfury-relay-platforms', __( 'Relay · Other destinations', 'blackfury-relay' ), array( $this, 'article' ), 'post', 'normal' ); } );
		add_action( 'save_post_post', array( $this, 'save_article' ), 15, 2 );
	}
	private static function input( $key ) { return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; }
	private function form( $operation, $id = '' ) {
		printf( '<form method="post" action="%s" class="bfr-stack">', esc_url( admin_url( 'admin-post.php' ) ) ); wp_nonce_field( self::ACTION );
		foreach ( array( 'action' => self::ACTION, 'operation' => $operation, 'destination' => $id ) as $key => $value ) { printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $key ), esc_attr( $value ) ); }
	}
	public function manage() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'blackfury-relay' ), '', array( 'response' => 403 ) ); }
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( 'POST required', '', array( 'response' => 405 ) ); }
		if ( ! wp_verify_nonce( self::input( '_wpnonce' ), self::ACTION ) ) { wp_die( esc_html__( 'Reload and try again.', 'blackfury-relay' ), '', array( 'response' => 403 ) ); }
		$destinations = BlackFury_Relay_Platforms::destinations(); $id = sanitize_key( self::input( 'destination' ) ); $notice = 'invalid'; $operation = self::input( 'operation' );
		if ( 'save' === $operation && ( isset( $destinations[ $id ] ) || count( $destinations ) < 50 ) ) {
			$secret = self::input( 'secret' ) ?: ( $destinations[ $id ]['secret'] ?? '' );
			$d = array( 'provider' => 'phpbb', 'label' => wp_html_excerpt( sanitize_text_field( self::input( 'label' ) ), 80 ), 'url' => trailingslashit( trim( self::input( 'url' ) ) ), 'connection' => trim( self::input( 'connection' ) ), 'secret' => $secret, 'forum' => absint( self::input( 'forum' ) ), 'words' => max( 10, min( 500, absint( self::input( 'words' ) ) ) ), 'enabled' => '1' === self::input( 'enabled' ) );
			if ( $d['label'] && BlackFury_Relay_PhpBB_Client::valid_url( $d['url'] ) && preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $d['connection'] ) && strlen( $secret ) >= 32 && strlen( $secret ) <= 256 && $d['forum'] > 0 ) {
				$id = isset( $destinations[ $id ] ) ? $id : wp_generate_uuid4(); $destinations[ $id ] = $d; update_option( BlackFury_Relay_Platforms::DESTINATIONS, $destinations, false ); $notice = 'saved';
			}
		} elseif ( 'check' === $operation && isset( $destinations[ $id ] ) ) {
			$d = $destinations[ $id ]; $response = ( new BlackFury_Relay_PhpBB_Client() )->request( $d, 'check', array( 'forum_id' => (int) $d['forum'] ) ); $data = json_decode( wp_remote_retrieve_body( $response ), true );
			$ok = 200 === wp_remote_retrieve_response_code( $response ) && 1 === ( $data['protocol'] ?? null ) && 'ready' === ( $data['status'] ?? '' ) && (int) $d['forum'] === ( $data['forum_id'] ?? null );
			$destinations[ $id ]['checked'] = time(); $destinations[ $id ]['connection_status'] = $ok ? ( ! empty( $data['can_image'] ) ? 'ready' : 'no_image_permission' ) : 'failed';
			update_option( BlackFury_Relay_Platforms::DESTINATIONS, $destinations, false ); $notice = $ok ? 'checked' : 'check_failed';
		} elseif ( 'retry' === $operation && isset( $destinations[ $id ] ) ) { $notice = BlackFury_Relay_Platforms::instance()->retry( absint( self::input( 'post_id' ) ), $id ) ? 'queued' : 'invalid';
		} elseif ( 'discord' === $operation ) { update_option( 'blackfury_relay_discord_enabled', '1' === self::input( 'enabled' ) ? 'yes' : 'no', false ); $notice = 'saved'; }
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'notice' => $notice ), admin_url( 'admin.php' ) ), 303 ); exit;
	}
	public function article( $post ) {
		$excluded = (array) get_post_meta( $post->ID, BlackFury_Relay_Platforms::EXCLUDED, true ); wp_nonce_field( 'blackfury_relay_platform_article_' . $post->ID, 'blackfury_relay_platform_article_nonce' );
		echo '<input type="hidden" name="blackfury_relay_platform_article_present" value="1">';
		foreach ( BlackFury_Relay_Platforms::destinations() as $id => $d ) {
			if ( empty( $d['enabled'] ) ) { continue; }
			printf( '<p><label><input type="checkbox" name="blackfury_relay_platform_include[]" value="%s"%s> %s</label></p>', esc_attr( $id ), checked( ! in_array( $id, $excluded, true ), true, false ), esc_html( $d['label'] ) );
			$p = BlackFury_Relay_Platforms::payload( $post, $d['words'] ?? 150 );
			printf( '<details><summary>%s</summary><strong>%s</strong><p>%s</p>', esc_html__( 'Preview saved introduction', 'blackfury-relay' ), esc_html( $p['title'] ), esc_html( $p['introduction'] ) );
			if ( $p['image'] ) { printf( '<a href="%s"><img src="%s" alt="" style="max-width:320px;height:auto" loading="lazy"></a>', esc_url( $p['url'] ), esc_url( $p['image'] ) ); } echo '</details>';
		}
		echo '<p>' . esc_html__( 'These choices are independent of Discord. Save the draft to refresh its introduction and image.', 'blackfury-relay' ) . '</p>';
	}
	public function save_article( $id, $post ) {
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) || '1' !== self::input( 'blackfury_relay_platform_article_present' ) || ! wp_verify_nonce( self::input( 'blackfury_relay_platform_article_nonce' ), 'blackfury_relay_platform_article_' . $id ) ) { return; }
		$include = isset( $_POST['blackfury_relay_platform_include'] ) && is_array( $_POST['blackfury_relay_platform_include'] ) ? array_filter( wp_unslash( $_POST['blackfury_relay_platform_include'] ), 'is_string' ) : array();
		$excluded = (array) get_post_meta( $id, BlackFury_Relay_Platforms::EXCLUDED, true );
		foreach ( BlackFury_Relay_Platforms::destinations() as $destination_id => $d ) { if ( empty( $d['enabled'] ) ) { continue; } $excluded = array_values( array_diff( $excluded, array( $destination_id ) ) ); if ( ! in_array( $destination_id, $include, true ) ) { $excluded[] = $destination_id; } }
		update_post_meta( $id, BlackFury_Relay_Platforms::EXCLUDED, $excluded );
	}
	public function screen() {
		if ( ! current_user_can( 'manage_options' ) ) { return; } $destinations = BlackFury_Relay_Platforms::destinations();
		echo '<div class="wrap bfr-wrap"><h1>' . esc_html__( 'Destinations and monitoring', 'blackfury-relay' ) . '</h1><p>' . esc_html__( 'Configure each destination and track deliveries independently.', 'blackfury-relay' ) . '</p>';
		$notice = isset( $_GET['notice'] ) && is_string( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
		$messages = array( 'saved' => __( 'Settings saved.', 'blackfury-relay' ), 'checked' => __( 'Connection checked without creating a topic. See its status below.', 'blackfury-relay' ), 'check_failed' => __( 'Connection failed. Check URL, credentials and forum permissions.', 'blackfury-relay' ), 'queued' => __( 'Original publication queued for reconciliation.', 'blackfury-relay' ), 'invalid' => __( 'Check the fields or refresh the page.', 'blackfury-relay' ) );
		if ( isset( $messages[ $notice ] ) ) { echo '<div class="notice notice-info"><p>' . esc_html( $messages[ $notice ] ) . '</p></div>'; }
		echo '<section class="bfr-panel"><h2>Discord</h2>'; $this->form( 'discord' ); echo '<label><input type="checkbox" name="enabled" value="1"' . checked( 'yes', get_option( 'blackfury_relay_discord_enabled', 'yes' ), false ) . '> ' . esc_html__( 'Relay new articles to Discord', 'blackfury-relay' ) . '</label>'; submit_button( __( 'Save', 'blackfury-relay' ), 'secondary', 'submit', false ); echo '</form>';
		printf( '<p><a href="%s">%s</a></p></section>', esc_url( admin_url( 'admin.php?page=blackfury-relay#bfr-journal' ) ), esc_html__( 'Discord channels and delivery history', 'blackfury-relay' ) );
		foreach ( array_merge( array( '' => array( 'label' => '', 'url' => '', 'connection' => '', 'forum' => 9, 'words' => 150, 'enabled' => false ) ), $destinations ) as $id => $d ) {
			echo '<section class="bfr-panel"><h2>' . esc_html( $id ? $d['label'] . ' · phpBB' : __( 'Connect a phpBB forum', 'blackfury-relay' ) ) . '</h2>'; $this->form( 'save', $id );
			$fields = array( 'label' => __( 'Destination label', 'blackfury-relay' ), 'url' => __( 'phpBB base URL (HTTPS, ending with /)', 'blackfury-relay' ), 'connection' => __( 'Connection ID configured in phpBB', 'blackfury-relay' ), 'forum' => __( 'Target forum ID', 'blackfury-relay' ), 'words' => __( 'Introduction word limit (10–500)', 'blackfury-relay' ) );
			foreach ( $fields as $field => $label ) { printf( '<p><label>%s<br><input name="%s" value="%s" type="%s" required></label></p>', esc_html( $label ), esc_attr( $field ), esc_attr( $d[ $field ] ), in_array( $field, array( 'forum', 'words' ), true ) ? 'number' : ( 'url' === $field ? 'url' : 'text' ) ); }
			echo '<p><label>' . esc_html__( 'Shared secret (leave empty to keep it)', 'blackfury-relay' ) . '<br><input name="secret" type="password" autocomplete="new-password" minlength="32" maxlength="256"></label></p><p><label><input name="enabled" value="1" type="checkbox"' . checked( ! empty( $d['enabled'] ), true, false ) . '> ' . esc_html__( 'Enable this destination for new articles', 'blackfury-relay' ) . '</label></p>'; submit_button( __( 'Save destination', 'blackfury-relay' ), 'primary', 'submit', false ); echo '</form>';
			if ( $id ) { $this->form( 'check', $id ); submit_button( __( 'Check connection without posting', 'blackfury-relay' ), 'secondary', 'submit', false ); echo '</form>'; if ( isset( $d['checked'] ) ) { printf( '<p>%s · %s</p>', esc_html( $d['connection_status'] ?? '' ), esc_html( wp_date( 'Y-m-d H:i', $d['checked'] ) ) ); } $this->journal( $id ); } echo '</section>';
		} echo '</div>';
	}
	private function journal( $id ) {
		$posts = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'private', 'draft', 'future', 'pending', 'trash' ), 'numberposts' => 50, 'meta_key' => BlackFury_Relay_Platforms::job_key( $id ), 'orderby' => 'modified' ) );
		echo '<h3>' . esc_html__( 'Destination history · last 50 tracked articles', 'blackfury-relay' ) . '</h3><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Article', 'blackfury-relay' ) . '</th><th>' . esc_html__( 'Status', 'blackfury-relay' ) . '</th><th>' . esc_html__( 'Last activity', 'blackfury-relay' ) . '</th></tr></thead><tbody>';
		$labels = array( 'pending' => __( 'Pending', 'blackfury-relay' ), 'sending' => __( 'Sending', 'blackfury-relay' ), 'accepted' => __( 'Published', 'blackfury-relay' ), 'moderated' => __( 'Awaiting moderation', 'blackfury-relay' ), 'failed' => __( 'Failed', 'blackfury-relay' ), 'uncertain' => __( 'Unconfirmed — reconcile before retrying', 'blackfury-relay' ), 'skipped' => __( 'Skipped', 'blackfury-relay' ) );
		foreach ( $posts as $post ) {
			$job = get_post_meta( $post->ID, BlackFury_Relay_Platforms::job_key( $id ), true ); printf( '<tr><td><a href="%s">%s</a></td><td><strong>%s</strong>', esc_url( get_edit_post_link( $post ) ), esc_html( get_the_title( $post ) ), esc_html( $labels[ $job['status'] ] ?? $job['status'] ) );
			if ( ! empty( $job['code'] ) ) { printf( ' <small>HTTP %s</small>', esc_html( $job['code'] ) ); } if ( ! empty( $job['reason'] ) ) { echo '<p>' . esc_html( str_replace( '_', ' ', $job['reason'] ) ) . '</p>'; }
			if ( ! empty( $job['url'] ) && 'accepted' === $job['status'] ) { printf( '<p><a href="%s">%s</a></p>', esc_url( $job['url'] ), esc_html__( 'Open topic', 'blackfury-relay' ) ); }
			if ( in_array( $job['status'], array( 'failed', 'uncertain', 'pending', 'sending' ), true ) && ! wp_next_scheduled( BlackFury_Relay_Platforms::EVENT, array( $post->ID, $id ) ) ) { $this->form( 'retry', $id ); printf( '<input type="hidden" name="post_id" value="%d">', $post->ID ); submit_button( __( 'Reconcile / recover', 'blackfury-relay' ), 'secondary small', 'submit', false ); echo '</form>'; }
			printf( '</td><td>%s</td></tr>', esc_html( wp_date( 'Y-m-d H:i', (int) $job['updated'] ) ) );
		} echo '</tbody></table>';
	}
}
