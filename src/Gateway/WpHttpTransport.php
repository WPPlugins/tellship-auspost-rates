<?php
/**
 * WpHttpTransport.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

/**
 * HttpTransport over WordPress's HTTP API.
 */
final class WpHttpTransport implements HttpTransport {

	/**
	 * Sends one request.
	 *
	 * @param string                $method     GET, POST or PUT.
	 * @param string                $url        The full URL.
	 * @param array<string, string> $headers    The request headers.
	 * @param string|null           $body       The body; null for none.
	 * @param int                   $timeout_ms How long to wait for the response.
	 * @throws TransportFailure When no HTTP response was obtained.
	 */
	public function send( string $method, string $url, array $headers, ?string $body, int $timeout_ms ): HttpResponse {
		$response = wp_remote_request(
			$url,
			array(
				'method'     => $method,
				'headers'    => $headers,
				'body'       => $body,
				'timeout'    => $timeout_ms / 1000,
				// The plugin and its version, nothing else. WordPress's default names the site's address and its WordPress version.
				'user-agent' => 'TellShipAusPostRates/' . TELLSHIP_AUSPOST_RATES_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new TransportFailure( $response->get_error_message() );
		}
		return new HttpResponse( (int) wp_remote_retrieve_response_code( $response ), wp_remote_retrieve_body( $response ) );
	}
}
