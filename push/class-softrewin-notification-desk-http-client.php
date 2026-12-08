<?php
defined( 'ABSPATH' ) || exit;

/**
 * Give the Web Push library a PSR-18 client backed by the WordPress HTTP API.
 */
final class Softrewin_Notification_Desk_HTTP_Client implements \SoftrewinNotificationDeskVendor\Psr\Http\Client\ClientInterface {
	private float $deadline;

	public function __construct() {
		$this->deadline = microtime( true ) + 8;
	}

	public function sendRequest( \SoftrewinNotificationDeskVendor\Psr\Http\Message\RequestInterface $request ): \SoftrewinNotificationDeskVendor\Psr\Http\Message\ResponseInterface {
		$remaining = $this->deadline - microtime( true );
		if ( $remaining <= 0 ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- PSR-18 requires a request object, and the library handles this exception internally.
			throw new \SoftrewinNotificationDeskVendor\Http\Client\Exception\NetworkException( 'Web Push delivery deadline exceeded.', $request );
		}

		$headers = array_map( static function ( $values ) {
			return implode( ', ', $values );
		}, $request->getHeaders() );

		$response = wp_safe_remote_post( (string) $request->getUri(), array(
			'body'                => (string) $request->getBody(),
			'headers'             => $headers,
			'timeout'             => min( 4, $remaining ),
			'redirection'         => 0,
			'limit_response_size' => 16384,
			'data_format'         => 'body',
		) );

		if ( is_wp_error( $response ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- PSR-18 requires a request object, and the library handles this exception internally.
			throw new \SoftrewinNotificationDeskVendor\Http\Client\Exception\NetworkException( 'WordPress could not reach the push service.', $request );
		}

		return new \SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\Response(
			(int) wp_remote_retrieve_response_code( $response ),
			array(),
			wp_remote_retrieve_body( $response )
		);
	}
}
