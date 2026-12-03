<?php
/**
 * RestRoutes.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

/**
 * Registers the admin app's routes with WordPress. It only runs inside WordPress, so no unit test covers it; what the routes do is in the controllers.
 */
final class RestRoutes {

	public const ROUTE_NAMESPACE = 'tellship-auspost-rates/v1';

	/**
	 * Routes.
	 *
	 * @param SettingsController    $settings    The settings routes.
	 * @param TestRatesController   $test_rates  The Test rates route.
	 * @param ProductsController    $products    The product search route.
	 * @param RateLogController     $rate_log    The Rate log route.
	 * @param OverviewController    $overview    The Overview route.
	 * @param LicenceController     $licence     The Licence card's routes.
	 * @param PackagingController   $packaging   The Packaging screen's routes.
	 * @param DiagnosticsController $diagnostics The Diagnostics routes.
	 * @param ConnectionController  $connection  The Connect button's route.
	 */
	public function __construct(
		private readonly SettingsController $settings,
		private readonly TestRatesController $test_rates,
		private readonly ProductsController $products,
		private readonly RateLogController $rate_log,
		private readonly OverviewController $overview,
		private readonly LicenceController $licence,
		private readonly PackagingController $packaging,
		private readonly DiagnosticsController $diagnostics,
		private readonly ConnectionController $connection,
	) {}

	/**
	 * Registers every route. Call on rest_api_init.
	 */
	public function register(): void {
		$this->route( '/connect', 'POST', fn() => $this->connection->connect() );
		$this->route( '/settings', 'GET', fn() => $this->settings->read() );
		$this->route( '/settings', 'PUT', fn( \WP_REST_Request $request ) => $this->settings->save( $request->get_json_params() ) );
		$this->route( '/test-rates', 'POST', fn( \WP_REST_Request $request ) => $this->test_rates->quote( $request->get_json_params() ) );
		$this->route( '/products', 'GET', fn( \WP_REST_Request $request ) => $this->products->find( $request->get_query_params() ) );
		$this->route( '/rate-log', 'GET', fn( \WP_REST_Request $request ) => $this->rate_log->page( $request->get_query_params() ) );
		$this->route( '/overview', 'GET', fn() => $this->overview->overview() );
		$this->route( '/licence', 'GET', fn() => $this->licence->read() );
		$this->route( '/licence', 'PUT', fn( \WP_REST_Request $request ) => $this->licence->activate( $request->get_json_params() ) );
		$this->route( '/licence', 'DELETE', fn() => $this->licence->remove() );
		$this->route( '/packaging', 'GET', fn() => $this->packaging->read() );
		$this->route( '/packaging', 'PUT', fn( \WP_REST_Request $request ) => $this->packaging->save( $request->get_json_params() ) );
		$this->route( '/diagnostics/health', 'POST', fn() => $this->diagnostics->health() );
		$this->route( '/diagnostics/logging', 'GET', fn() => $this->diagnostics->logging() );
		$this->route( '/diagnostics/logging', 'PUT', fn( \WP_REST_Request $request ) => $this->diagnostics->save_logging( $request->get_json_params() ) );
		$this->route( '/diagnostics/log-lines', 'GET', fn() => $this->diagnostics->log_lines() );
		$this->route( '/diagnostics/support-file', 'GET', fn() => $this->diagnostics->support_file() );
	}

	/**
	 * One route, open only to who may manage the shop.
	 *
	 * @param string   $path   The route under the namespace.
	 * @param string   $method The HTTP method.
	 * @param \Closure $answer What answers it: takes the WP_REST_Request, returns a RestAnswer.
	 */
	private function route( string $path, string $method, \Closure $answer ): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			$path,
			array(
				'methods'             => $method,
				'permission_callback' => static fn(): bool => current_user_can( 'manage_woocommerce' ),
				'callback'            => static function ( \WP_REST_Request $request ) use ( $answer ): \WP_REST_Response {
					$answered = $answer( $request );
					return new \WP_REST_Response( $answered->body, $answered->status );
				},
			)
		);
	}
}
