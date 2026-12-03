<?php
/**
 * HttpTransport.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

/**
 * The one door to the network. WordPress's HTTP functions do not exist in unit tests, so WpHttpTransport wraps them and tests use a fake.
 */
interface HttpTransport {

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
	public function send( string $method, string $url, array $headers, ?string $body, int $timeout_ms ): HttpResponse;
}
