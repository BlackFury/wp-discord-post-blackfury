<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Independent destinations. Discord's existing queue and historical keys remain intact. */
final class BlackFury_Relay_Platforms {
	const DESTINATIONS = 'blackfury_relay_destinations';
	const EXCLUDED = '_blackfury_relay_excluded_destinations';
	const EVENT = 'blackfury_relay_destination_deliver';
	private static $instance;
	public static function instance() { return self::$instance ?? ( self::$instance = new self() ); }
	private function __construct() {
		add_action( 'wp_after_insert_post', array( $this, 'enqueue' ), 20, 4 );
		add_action( self::EVENT, array( $this, 'deliver' ), 10, 2 );
		add_action( 'init', static function () {
			register_post_meta( 'post', self::EXCLUDED, array( 'type' => 'array', 'single' => true, 'default' => array(), 'show_in_rest' => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'context' => array( 'edit' ) ) ), 'sanitize_callback' => static function ( $value ) { return is_array( $value ) ? array_values( array_unique( array_map( 'sanitize_key', array_filter( $value, 'is_string' ) ) ) ) : array(); }, 'auth_callback' => static function ( $allowed, $key, $id ) { return current_user_can( 'edit_post', $id ); } ) );
		} );
	}
	/** Third-party providers implement request(destination, operation, payload). */
	public static function providers() {
		return apply_filters( 'blackfury_relay_providers', array( 'phpbb' => array( 'label' => 'phpBB', 'client' => new BlackFury_Relay_PhpBB_Client() ) ) );
	}
	public static function destinations() {
		$value = get_option( self::DESTINATIONS, array() );
		return is_array( $value ) ? $value : array();
	}
	public static function job_key( $id ) { return '_blackfury_relay_destination_' . sanitize_key( $id ); }
	public static function payload( WP_Post $post, $words = 150 ) {
		$text = $post->post_excerpt ?: $post->post_content;
		// Remove shortcodes without invoking their renderers, including unregistered ones.
		$text = preg_replace( '/\[[^\]\r\n]*\]/u', '', strip_shortcodes( $text ) );
		$text = html_entity_decode( wp_strip_all_tags( $text, true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$tokens = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
		return array( 'title' => mb_substr( html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' ), 0, 120 ), 'introduction' => implode( ' ', array_slice( $tokens ?: array(), 0, max( 10, min( 500, (int) $words ) ) ) ), 'url' => get_permalink( $post ), 'image' => get_the_post_thumbnail_url( $post, 'large' ) ?: '' );
	}
	private static function fingerprint( $destination ) {
		return hash_hmac( 'sha256', wp_json_encode( array( $destination['provider'] ?? '', $destination['url'] ?? '', $destination['connection'] ?? '', $destination['forum'] ?? 0 ) ), wp_salt( 'auth' ) );
	}
	private static function eligible( $post ) { return $post instanceof WP_Post && 'post' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password; }
	public function enqueue( $id, WP_Post $post, $update, $before ) {
		if ( ! self::eligible( $post ) || ( $before && 'publish' === $before->post_status ) || BlackFury_Relay_Plugin::delivery_paused() ) { return; }
		$excluded = (array) get_post_meta( $id, self::EXCLUDED, true );
		foreach ( self::destinations() as $destination_id => $destination ) {
			if ( empty( $destination['enabled'] ) || in_array( $destination_id, $excluded, true ) || ! isset( self::providers()[ $destination['provider'] ?? '' ] ) ) { continue; }
			$this->locked( $id, $destination_id, function () use ( $id, $post, $destination_id, $destination ) {
				if ( get_post_meta( $id, self::job_key( $destination_id ), true ) ) { return; }
				$job = array( 'status' => 'pending', 'attempts' => 0, 'label' => $destination['label'], 'provider' => $destination['provider'], 'fingerprint' => self::fingerprint( $destination ), 'reference' => wp_generate_uuid4(), 'payload' => self::payload( $post, $destination['words'] ?? 150 ), 'operation' => 'publish', 'updated' => time() );
				$this->schedule( $id, $destination_id, $job );
			} );
		}
	}
	public function retry( $id, $destination_id ) {
		return $this->locked( $id, $destination_id, function () use ( $id, $destination_id ) {
			$job = get_post_meta( $id, self::job_key( $destination_id ), true );
			if ( ! is_array( $job ) || in_array( $job['status'], array( 'accepted', 'moderated', 'skipped', 'sending' ), true ) ) { return false; }
			if ( wp_next_scheduled( self::EVENT, array( $id, $destination_id ) ) ) { return false; }
			$job['operation'] = 'status'; // Always reconcile the original reference before another create.
			$job['attempts'] = 0;
			return $this->schedule( $id, $destination_id, $job );
		} );
	}
	private function schedule( $id, $destination_id, $job, $delay = 0 ) {
		$job['status'] = 'pending'; $job['updated'] = time(); $job['next'] = time() + $delay;
		wp_clear_scheduled_hook( self::EVENT, array( $id, $destination_id ) );
		if ( true !== wp_schedule_single_event( $job['next'], self::EVENT, array( $id, $destination_id ), true ) ) { $job['status'] = 'failed'; $job['reason'] = 'scheduler'; }
		update_post_meta( $id, self::job_key( $destination_id ), $job );
		return 'pending' === $job['status'];
	}
	public function deliver( $id, $destination_id ) {
		$result = $this->locked( $id, $destination_id, function () use ( $id, $destination_id ) {
			$job = get_post_meta( $id, self::job_key( $destination_id ), true );
			if ( ! is_array( $job ) || ! in_array( $job['status'], array( 'pending', 'sending' ), true ) ) { return; }
			if ( 'sending' === $job['status'] ) { $this->finish( $id, $destination_id, $job, 'uncertain', 'interrupted' ); return; }
			if ( ( $job['next'] ?? 0 ) > time() ) { return; }
			if ( BlackFury_Relay_Plugin::delivery_paused() ) { $this->schedule( $id, $destination_id, $job, 300 ); return; }
			if ( ! self::eligible( get_post( $id ) ) || in_array( $destination_id, (array) get_post_meta( $id, self::EXCLUDED, true ), true ) ) { $this->finish( $id, $destination_id, $job, 'skipped', 'not_eligible' ); return; }
			$destination = self::destinations()[ $destination_id ] ?? array();
			if ( ! $destination || empty( $destination['enabled'] ) || ! hash_equals( $job['fingerprint'], self::fingerprint( $destination ) ) ) { $this->finish( $id, $destination_id, $job, 'failed', 'destination_changed' ); return; }
			$provider = self::providers()[ $destination['provider'] ]['client'] ?? null;
			if ( ! is_object( $provider ) || ! is_callable( array( $provider, 'request' ) ) ) { $this->finish( $id, $destination_id, $job, 'failed', 'provider_unavailable' ); return; }
			$job['status'] = 'sending'; ++$job['attempts']; $job['updated'] = time();
			wp_clear_scheduled_hook( self::EVENT, array( $id, $destination_id ) );
			if ( false === update_post_meta( $id, self::job_key( $destination_id ), $job ) || true !== wp_schedule_single_event( time() + 330, self::EVENT, array( $id, $destination_id ), true ) ) { $this->finish( $id, $destination_id, $job, 'failed', 'storage' ); return; }
			$response = $provider->request( $destination, $job['operation'], array( 'reference' => $job['reference'], 'forum_id' => (int) $destination['forum'], 'article' => $job['payload'] ) );
			$code = (int) wp_remote_retrieve_response_code( $response );
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			$job['code'] = $code;
			if ( $code >= 200 && $code < 300 && 1 === ( $data['protocol'] ?? null ) && in_array( $data['status'] ?? '', array( 'accepted', 'moderated' ), true ) && is_int( $data['topic_id'] ?? null ) && $data['topic_id'] > 0 && (int) $destination['forum'] === ( $data['forum_id'] ?? null ) ) {
				$job['topic_id'] = $data['topic_id']; $job['post_id'] = (int) ( $data['post_id'] ?? 0 );
				$job['url'] = trailingslashit( $destination['url'] ) . 'viewtopic.php?t=' . $data['topic_id'];
				$this->finish( $id, $destination_id, $job, $data['status'] );
			} elseif ( 'status' === $job['operation'] && 404 === $code && 'not_found' === ( $data['status'] ?? '' ) && 1 === ( $data['protocol'] ?? null ) ) {
				$job['operation'] = 'publish'; $this->schedule( $id, $destination_id, $job, 5 );
			} elseif ( 429 === $code && $job['attempts'] < 3 ) {
				$delay = max( 30, min( 3600, (int) wp_remote_retrieve_header( $response, 'retry-after' ) ) ); $this->schedule( $id, $destination_id, $job, $delay );
			} elseif ( $code >= 400 && $code < 500 && ! in_array( $code, array( 408, 409 ), true ) ) {
				$this->finish( $id, $destination_id, $job, 'failed', 'rejected' );
			} else { $this->finish( $id, $destination_id, $job, 'uncertain', 'unconfirmed' ); }
		} );
		if ( false === $result && ! wp_next_scheduled( self::EVENT, array( $id, $destination_id ) ) ) { wp_schedule_single_event( time() + 330, self::EVENT, array( $id, $destination_id ) ); }
	}
	private function finish( $id, $destination_id, $job, $status, $reason = '' ) {
		$job['status'] = $status; $job['reason'] = $reason; $job['updated'] = time(); unset( $job['next'] );
		update_post_meta( $id, self::job_key( $destination_id ), $job ); wp_clear_scheduled_hook( self::EVENT, array( $id, $destination_id ) );
	}
	private function locked( $id, $destination_id, callable $callback ) {
		global $wpdb;
		$key = 'blackfury_relay_destination_lock_' . absint( $id ) . '_' . md5( $destination_id );
		$lease = ( time() + 300 ) . ':' . wp_generate_uuid4();
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value < %s", $key, (string) time() ) );
		if ( 1 !== $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, $lease ) ) ) { return false; }
		try { return $callback(); } finally { $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $key, $lease ) ); }
	}
}
