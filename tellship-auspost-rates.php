<?php
/**
 * Plugin Name: TellShip Rates for Australia Post
 * Plugin URI: https://tellship.com/apps/tellship-auspost-rates
 * Description: Australia Post shipping rates at checkout for stores in Australia. Calculated from Australia Post's published prices.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC tested up to: 11.2
 * Author: TellShip
 * Author URI: https://tellship.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tellship-auspost-rates
 *
 * @package Tellship\AuspostRates
 */

defined( 'ABSPATH' ) || exit;

define( 'TELLSHIP_AUSPOST_RATES_VERSION', '1.0.0' );
define( 'TELLSHIP_AUSPOST_RATES_FILE', __FILE__ );

// The plugin has no runtime dependencies, so it carries its own PSR-4 autoloader (Tellship\AuspostRates\ -> src/).
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'Tellship\\AuspostRates\\';
		if ( str_starts_with( $class_name, $prefix ) ) {
			require __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		}
	}
);

// The production gateway. Another one (staging, or a local stack's) is set in wp-config.php, before plugins load.
defined( 'TELLSHIP_AUSPOST_RATES_GATEWAY_URL' ) || define( 'TELLSHIP_AUSPOST_RATES_GATEWAY_URL', 'https://ap-ratecard.tellship.com' );

// The plugin never reads or writes an order, and its rates reach the block checkout as any shipping method's do, so it says so:
// without this WooCommerce lists it as untested with its order tables (HPOS) and with the cart and checkout blocks.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

// Only the class name is registered here: WooCommerce builds the method objects, so the class is not loaded before WooCommerce is.
add_filter(
	'woocommerce_shipping_methods',
	static function ( array $methods ): array {
		$methods[ Tellship\AuspostRates\Checkout\ShippingMethod::ID ] = Tellship\AuspostRates\Checkout\ShippingMethod::class;
		return $methods;
	}
);

// WooCommerce fires this when its shipping classes are loaded and before it builds any method.
add_action(
	'woocommerce_shipping_init',
	static function (): void {
		Tellship\AuspostRates\Checkout\ShippingMethod::quote_with(
			Tellship\AuspostRates\Plugin::quoter( Tellship\AuspostRates\RateLog\RateSource::Checkout ),
			static fn( float $weight ): float => (float) wc_get_weight( $weight, 'kg' ),
			static fn( float $length ): float => (float) wc_get_dimension( $length, 'cm' ),
			new Tellship\AuspostRates\Packaging\OptionPackagingStore(),
			// The GST inside a price that includes it, by tax rate, for the shopper WooCommerce is serving. None where the store
			// charges no tax, taxes no shipping there, or the shopper is exempt: the price then goes through whole.
			static function ( int $cents ): array {
				$exempt = WC()->customer && WC()->customer->get_is_vat_exempt();
				if ( ! wc_tax_enabled() || $exempt ) {
					return array();
				}
				return array_map( static fn( $tax ): float => (float) $tax * 100, WC_Tax::calc_tax( $cents / 100, WC_Tax::get_shipping_tax_rates(), true ) );
			}
		);
	}
);

// The rate log's table. Activation creates it; the check on every request creates it too, for a zip installed over an active plugin (that never
// activates) and for a later schema version. It runs for every request, not only for admins: a checkout after an update must not insert into a
// column that is not there yet.
register_activation_hook( __FILE__, array( Tellship\AuspostRates\Plugin::class, 'ensure_rate_log_table' ) );
add_action( 'plugins_loaded', array( Tellship\AuspostRates\Plugin::class, 'ensure_rate_log_table' ) );

// The routes the Australia Post Rates admin screens call. Each one is open only to who may manage the shop.
add_action( 'rest_api_init', array( Tellship\AuspostRates\Plugin::class, 'register_rest_routes' ) );

// WooCommerce > TS AusPost Rates, and the React app on it.
add_action( 'admin_menu', array( Tellship\AuspostRates\Admin\AdminPage::class, 'add_to_menu' ) );
add_action( 'admin_enqueue_scripts', array( Tellship\AuspostRates\Admin\AdminPage::class, 'enqueue' ) );

// Nothing here calls TellShip's rate service. The plugin's first call is made when the site's owner clicks Connect on its screen
// (Admin\ConnectionController); until then checkout offers nothing from it.
