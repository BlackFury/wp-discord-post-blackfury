<?php
namespace blackfury\relay\controller;
class main {
	private $gateway;
	private $request;
	public function __construct( \blackfury\relay\service\gateway $gateway, \Symfony\Component\HttpFoundation\Request $request ) { $this->gateway = $gateway; $this->request = $request; }
	public function handle( $operation ) {
		$headers = array();
		foreach ( array( 'connection', 'time', 'nonce', 'signature' ) as $field ) { $headers[ $field ] = $this->request->headers->get( 'X-Relay-' . ucfirst( $field ), '' ); }
		$stream = $this->request->getContent( true );
		$body = is_resource( $stream ) ? stream_get_contents( $stream, 65537 ) : '';
		$result = $this->gateway->handle( $operation, $headers, $body, $this->request->isSecure() );
		$response_headers = array( 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff' );
		if ( 429 === $result[0] && is_int( $result[1]['retry_after'] ?? null ) ) { $response_headers['Retry-After'] = (string) max( 1, $result[1]['retry_after'] ); }
		return new \Symfony\Component\HttpFoundation\JsonResponse( $result[1], $result[0], $response_headers );
	}
}
