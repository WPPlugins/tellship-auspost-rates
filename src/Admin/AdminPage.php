<?php
/**
 * AdminPage.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Gateway\OptionConsent;
use Tellship\AuspostRates\Settings\RememberedSettings;

/**
 * WooCommerce > TS AusPost Rates: the page the React admin app (admin/src, built to admin/build) is mounted on. It only runs inside
 * WordPress, so no unit test covers it.
 */
final class AdminPage {

	public const SLUG = 'tellship-auspost-rates';

	private const HANDLE = 'tellship-auspost-rates-admin';

	/**
	 * The page's hook suffix, as add_submenu_page() answered it; null until the menu is built.
	 *
	 * @var string|null
	 */
	private static ?string $hook_suffix = null;

	/**
	 * Adds the page under WooCommerce. For admin_menu. WordPress itself refuses the page to anyone who may not manage the shop.
	 */
	public static function add_to_menu(): void {
		$suffix = add_submenu_page(
			'woocommerce',
			__( 'TellShip Australia Post Rates', 'tellship-auspost-rates' ),
			// The menu entry is short for TellShip: WordPress's sidebar is narrow and the full name wraps.
			__( 'TS AusPost Rates', 'tellship-auspost-rates' ),
			'manage_woocommerce',
			self::SLUG,
			array( self::class, 'render' )
		);
		self::$hook_suffix = is_string( $suffix ) ? $suffix : null;
	}

	/**
	 * Loads the app on this page only. For admin_enqueue_scripts.
	 *
	 * @param string $hook_suffix The admin page being loaded.
	 */
	public static function enqueue( string $hook_suffix ): void {
		$asset_file = self::build_path( 'index.asset.php' );
		if ( null === self::$hook_suffix || $hook_suffix !== self::$hook_suffix || ! is_readable( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_enqueue_script( self::HANDLE, plugins_url( 'admin/build/index.js', TELLSHIP_AUSPOST_RATES_FILE ), $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( self::HANDLE, plugins_url( 'admin/build/style-index.css', TELLSHIP_AUSPOST_RATES_FILE ), array( 'wp-components' ), $asset['version'] );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		wp_set_script_translations( self::HANDLE, 'tellship-auspost-rates' );
		wp_add_inline_script(
			self::HANDLE,
			'window.tellshipAuspostRates = ' . wp_json_encode(
				array(
					'restNamespace' => RestRoutes::ROUTE_NAMESPACE,
					// Whether the owner has connected the store to the rate service. Until then the app shows the Connect screen and calls nothing.
					'connected'     => ( new OptionConsent() )->given(),
					'logsUrl'       => admin_url( 'admin.php?page=wc-status&tab=logs' ),
					'zonesUrl'      => admin_url( 'admin.php?page=wc-settings&tab=shipping' ),
					'productsUrl'   => admin_url( 'edit.php?post_type=product' ),
					// For the header, from the settings last read: no call to the gateway to draw the page.
					'country'       => ( new RememberedSettings() )->ship_from_country(),
					// The countries the store ships to, by code, for the Test rates screen's "Deliver to" and the Rate log's country names.
					// WooCommerce writes some names with HTML entities ("Cura&ccedil;ao"); the screens want the letters.
					'countries'     => function_exists( 'WC' ) && WC()->countries ? array_map( static fn( $name ): string => html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ), WC()->countries->get_shipping_countries() ) : array(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * The page: the element the app mounts on, or how to build the app when it has not been.
	 */
	public static function render(): void {
		echo '<div class="wrap">';
		if ( is_readable( self::build_path( 'index.asset.php' ) ) ) {
			echo '<div id="tellship-auspost-rates-admin"></div>';
		} else {
			echo '<h1>' . esc_html__( 'TellShip Australia Post Rates', 'tellship-auspost-rates' ) . '</h1>';
			echo '<p>' . esc_html__( 'The admin screens are not built in this copy of the plugin. Run "npm install" and "npm run build" in its admin folder.', 'tellship-auspost-rates' ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The path of a file of the built app.
	 *
	 * @param string $file The file's name.
	 */
	private static function build_path( string $file ): string {
		return dirname( TELLSHIP_AUSPOST_RATES_FILE ) . '/admin/build/' . $file;
	}
}
