<?php
/**
 * GatewayClient.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

use Tellship\AuspostRates\Licence\LicenceKeyStore;

/**
 * Calls the TellShip gateway as this store. The routes and their answers: wiki/engineering/gateway.md.
 */
final class GatewayClient {

	/**
	 * How long the plugin waits for the gateway. It must exceed the gateway's own wait for the rates service (RATES_TIMEOUT_MS, 4000 by default).
	 */
	public const TIMEOUT_MS = 5000;

	private const STORE_UNKNOWN = 'STORE_UNKNOWN';

	/**
	 * The gateway's address without a trailing slash.
	 *
	 * @var string
	 */
	private readonly string $gateway_url;

	/**
	 * A client.
	 *
	 * @param HttpTransport   $transport   The door to the network.
	 * @param string          $gateway_url The gateway's address.
	 * @param CredentialStore $credentials Where this site keeps its credentials.
	 * @param LicenceKeyStore $licence     Where this site keeps its licence key.
	 * @param Consent         $consent     Whether the site's owner has connected the store. Until then nothing is called.
	 */
	public function __construct(
		private readonly HttpTransport $transport,
		string $gateway_url,
		private readonly CredentialStore $credentials,
		private readonly LicenceKeyStore $licence,
		private readonly Consent $consent,
	) {
		$this->gateway_url = rtrim( $gateway_url, '/' );
	}

	/**
	 * Connects the store on its owner's word: registers this site with the gateway unless it already has credentials, and
	 * records the consent once that worked. This is the plugin's first call to the service; nothing is called before it.
	 *
	 * @throws GatewayFailure When the gateway did not issue credentials. The store is then not connected.
	 */
	public function connect(): void {
		$this->credentials->credentials() ?? $this->register();
		$this->consent->give();
	}

	/**
	 * Prices a cart.
	 *
	 * @param array<string, mixed> $cart The body of POST /v1/auspost/quotes.
	 * @return array<string, mixed> The answer.
	 * @throws GatewayFailure When there is no 200 answer.
	 */
	public function quote( array $cart ): array {
		return $this->call( 'POST', '/v1/auspost/quotes', $cart );
	}

	/**
	 * Reads the store's settings and the options the screens draw.
	 *
	 * @return array<string, mixed> The answer.
	 * @throws GatewayFailure When there is no 200 answer.
	 */
	public function settings(): array {
		return $this->call( 'GET', '/v1/auspost/settings', null );
	}

	/**
	 * Saves the store's settings.
	 *
	 * @param array<string, mixed> $settings The whole settings object.
	 * @return array<string, mixed> The answer: the settings as now stored.
	 * @throws GatewayFailure When there is no 200 answer; INVALID_SETTINGS carries the problems in its body.
	 */
	public function save_settings( array $settings ): array {
		return $this->call( 'PUT', '/v1/auspost/settings', $settings );
	}

	/**
	 * Reads what the site's licence key is worth: its status, the plan, the quote limit in force and where the plans are.
	 *
	 * @return array<string, mixed> The answer.
	 * @throws GatewayFailure When there is no 200 answer.
	 */
	public function licence(): array {
		return $this->call( 'GET', '/v1/auspost/licence', null );
	}

	/**
	 * Has the gateway read packaging settings the way a quote will. It keeps nothing.
	 *
	 * @param array<string, mixed> $packaging The settings: boxes and usualBoxId.
	 * @throws GatewayFailure When there is no 200 answer; INVALID_PACKAGING carries the problems in its body.
	 */
	public function check_packaging( array $packaging ): void {
		$this->call( 'POST', '/v1/auspost/packaging/check', $packaging );
	}

	/**
	 * One call as this store, made only once its owner has connected it. A store the gateway no longer knows registers again and asks once more.
	 *
	 * @param string                    $method GET, POST or PUT.
	 * @param string                    $path   The route.
	 * @param array<string, mixed>|null $body   The JSON body; null for none.
	 * @return array<string, mixed>
	 * @throws GatewayFailure When there is no 200 answer; NOT_CONNECTED, with no call made, when the owner has not connected the store.
	 */
	private function call( string $method, string $path, ?array $body ): array {
		if ( ! $this->consent->given() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::NOT_CONNECTED, 'The store is not connected to the rate service, so it was not called.' );
		}
		try {
			return $this->call_as( $this->credentials->credentials() ?? $this->register(), $method, $path, $body );
		} catch ( GatewayFailure $failure ) {
			if ( self::STORE_UNKNOWN !== $failure->reason ) {
				throw $failure;
			}
		}
		$this->credentials->forget();
		return $this->call_as( $this->register(), $method, $path, $body );
	}

	/**
	 * One call with the given credentials.
	 *
	 * @param Credentials               $credentials Who is calling.
	 * @param string                    $method      GET, POST or PUT.
	 * @param string                    $path        The route.
	 * @param array<string, mixed>|null $body        The JSON body; null for none.
	 * @return array<string, mixed>
	 * @throws GatewayFailure When there is no 200 answer.
	 */
	private function call_as( Credentials $credentials, string $method, string $path, ?array $body ): array {
		$headers = array(
			'Authorization'      => $credentials->authorization(),
			// Always sent, empty for a site without a key: the gateway decides what the key is worth, on every call.
			'X-Tellship-Licence' => $this->licence->key(),
		);
		return $this->answer_of( $this->send( $method, $path, $headers, $body ), 200 );
	}

	/**
	 * Registers this site and keeps the credentials.
	 *
	 * @throws GatewayFailure When the gateway did not issue credentials.
	 */
	private function register(): Credentials {
		$issued   = $this->answer_of( $this->send( 'POST', '/v1/auspost/stores', array(), null ), 201 );
		$store_id = $issued['storeId'] ?? null;
		$secret   = $issued['secret'] ?? null;
		if ( ! is_string( $store_id ) || '' === $store_id || ! is_string( $secret ) || '' === $secret ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::MALFORMED_ANSWER, 'The gateway registered the store without usable credentials.', 201 );
		}
		$credentials = new Credentials( $store_id, $secret );
		$this->credentials->save( $credentials );
		return $credentials;
	}

	/**
	 * Sends a request.
	 *
	 * @param string                    $method  GET, POST or PUT.
	 * @param string                    $path    The route.
	 * @param array<string, string>     $headers The headers besides Content-Type.
	 * @param array<string, mixed>|null $body    The JSON body; null for none.
	 * @throws GatewayFailure With reason GATEWAY_UNREACHABLE when no response came.
	 */
	private function send( string $method, string $path, array $headers, ?array $body ): HttpResponse {
		$encoded = null;
		if ( null !== $body ) {
			$headers['Content-Type'] = 'application/json';
			$encoded                 = wp_json_encode( $body );
		}
		try {
			return $this->transport->send( $method, $this->gateway_url . $path, $headers, $encoded, self::TIMEOUT_MS );
		} catch ( TransportFailure $failure ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::UNREACHABLE, 'The gateway could not be reached: ' . $failure->getMessage() );
		}
	}

	/**
	 * The JSON object of a response with the expected status.
	 *
	 * @param HttpResponse $response What came back.
	 * @param int          $expected The status of success.
	 * @return array<string, mixed>
	 * @throws GatewayFailure When the status is another one or the body is not a JSON object.
	 */
	private function answer_of( HttpResponse $response, int $expected ): array {
		$decoded = json_decode( $response->body, true );
		$object  = is_array( $decoded ) && ! array_is_list( $decoded ) ? $decoded : null;
		if ( $response->status !== $expected ) {
			$code = $object['error'] ?? null;
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( is_string( $code ) ? $code : "HTTP_{$response->status}", "The gateway answered HTTP {$response->status}.", $response->status, $object ?? array() );
		}
		if ( null === $object ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::MALFORMED_ANSWER, "The gateway answered HTTP {$response->status} with a body that is not a JSON object.", $response->status );
		}
		return $object;
	}
}
