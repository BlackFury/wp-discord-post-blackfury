<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class BlackFury_Relay_PhpBB_Client {
	public function parse_response( $response, $destination ) {
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || 1 !== ( $data['protocol'] ?? null ) ) { return false; }
		if ( 'not_found' === ( $data['status'] ?? '' ) ) { return array( 'status' => 'not_found' ); }
		if ( ! in_array( $data['status'] ?? '', array( 'accepted', 'moderated' ), true ) || ! is_int( $data['topic_id'] ?? null ) || $data['topic_id'] < 1 || ! is_int( $data['post_id'] ?? null ) || $data['post_id'] < 1 || (int) $destination['forum'] !== ( $data['forum_id'] ?? null ) ) { return false; }
		return array( 'status' => $data['status'], 'topic_id' => $data['topic_id'], 'post_id' => $data['post_id'], 'url' => trailingslashit( $destination['url'] ) . 'viewtopic.php?t=' . $data['topic_id'] );
	}
	public static function valid_url( $url ) {
		$p = is_string( $url ) ? wp_parse_url( $url ) : false;
		return $p && 'https' === ( $p['scheme'] ?? '' ) && ! empty( $p['host'] ) && ! isset( $p['user'] ) && ! isset( $p['pass'] ) && ! isset( $p['query'] ) && ! isset( $p['fragment'] ) && ! isset( $p['port'] );
	}
	public function request( $destination, $operation, $payload ) {
		if ( ! self::valid_url( $destination['url'] ?? '' ) || ! in_array( $operation, array( 'check', 'publish', 'status' ), true ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $destination['connection'] ?? '' ) || strlen( $destination['secret'] ?? '' ) < 32 ) { return new WP_Error( 'relay_invalid_connection', 'Invalid phpBB connection.' ); }
		$body = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$timestamp = (string) time(); $nonce = wp_generate_uuid4();
		$signed = "1\n" . $destination['connection'] . "\n" . $operation . "\n" . $timestamp . "\n" . $nonce . "\n" . hash( 'sha256', $body );
		return wp_safe_remote_post( trailingslashit( $destination['url'] ) . 'app.php/blackfury-relay/v1/' . $operation, array( 'timeout' => 20, 'redirection' => 0, 'limit_response_size' => 32768, 'headers' => array( 'Content-Type' => 'application/json', 'X-Relay-Connection' => $destination['connection'], 'X-Relay-Time' => $timestamp, 'X-Relay-Nonce' => $nonce, 'X-Relay-Signature' => hash_hmac( 'sha256', $signed, $destination['secret'] ) ), 'body' => $body ) );
	}
}
