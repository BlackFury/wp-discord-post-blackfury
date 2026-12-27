<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class BlackFury_Relay_PhpBB_Client {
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
