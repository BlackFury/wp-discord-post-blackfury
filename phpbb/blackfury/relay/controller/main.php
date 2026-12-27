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
		$body = is_resource( $stream ) ? stream_get_contents( $stream, 16385 ) : '';
		$result = $this->gateway->handle( $operation, $headers, $body, $this->request->isSecure() );
		return new \Symfony\Component\HttpFoundation\JsonResponse( $result[1], $result[0], array( 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff' ) );
	}
}
