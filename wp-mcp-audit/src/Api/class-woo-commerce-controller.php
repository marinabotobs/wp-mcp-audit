<?php
/**
 * WooCommerce REST Controller.
 *
 * Provides WooCommerce-specific health and order diagnostics.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Api;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;

/**
 * Class WooCommerce_Controller
 */
class WooCommerce_Controller extends Rest_Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'woocommerce';

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// GET /woocommerce/health
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/health',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_health' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// GET /woocommerce/order-issues
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/order-issues',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_order_issues' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @return bool
	 */
	private function is_wc_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Get WooCommerce health summary.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function get_health( WP_REST_Request $request ) {
		if ( ! $this->is_wc_active() ) {
			return $this->error( 'wc_not_active', 'WooCommerce is not active on this site.', 400 );
		}

		global $wpdb;

		$product_count = wp_count_posts( 'product' );
		$order_count   = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_orders" );

		// Payment gateways.
		$gateways     = [];
		$wc_gateways  = WC()->payment_gateways()->get_available_payment_gateways();
		foreach ( $wc_gateways as $gw ) {
			$gateways[] = [
				'id'      => $gw->id,
				'title'   => $gw->get_title(),
				'enabled' => $gw->enabled === 'yes',
			];
		}

		// Shipping methods.
		$shipping = [];
		$zones    = \WC_Shipping_Zones::get_zones();
		foreach ( $zones as $zone ) {
			$methods = [];
			foreach ( $zone['shipping_methods'] as $method ) {
				$methods[] = [
					'id'      => $method->id,
					'title'   => $method->get_title(),
					'enabled' => $method->enabled === 'yes',
				];
			}
			$shipping[] = [
				'zone'    => $zone['zone_name'],
				'methods' => $methods,
			];
		}

		// Currency & store settings.
		$currency = get_woocommerce_currency();
		$store    = [
			'currency'       => $currency,
			'store_address'  => get_option( 'woocommerce_store_address', '' ),
			'store_country'  => get_option( 'woocommerce_default_country', '' ),
			'calc_taxes'     => get_option( 'woocommerce_calc_taxes', 'no' ) === 'yes',
			'coupons_enabled' => get_option( 'woocommerce_enable_coupons', 'yes' ) === 'yes',
		];

		// Issues.
		$issues = [];
		if ( empty( $gateways ) ) {
			$issues[] = 'No payment gateways are enabled.';
		}
		if ( empty( $shipping ) ) {
			$issues[] = 'No shipping zones configured.';
		}
		if ( empty( get_option( 'woocommerce_store_address', '' ) ) ) {
			$issues[] = 'Store address is not set.';
		}

		return $this->success( [
			'version'          => defined( 'WC_VERSION' ) ? WC_VERSION : 'unknown',
			'products'         => [
				'published' => (int) ( $product_count->publish ?? 0 ),
				'draft'     => (int) ( $product_count->draft ?? 0 ),
				'total'     => array_sum( (array) $product_count ),
			],
			'orders_total'     => (int) $order_count,
			'payment_gateways' => $gateways,
			'shipping_zones'   => $shipping,
			'store_settings'   => $store,
			'issues'           => $issues,
		] );
	}

	/**
	 * Get WooCommerce order issues.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function get_order_issues( WP_REST_Request $request ) {
		if ( ! $this->is_wc_active() ) {
			return $this->error( 'wc_not_active', 'WooCommerce is not active on this site.', 400 );
		}

		global $wpdb;
		$issues = [];

		// Stuck pending orders older than 7 days.
		$pending = $wpdb->get_results(
			"SELECT id, total_amount, date_created_gmt, billing_email
			 FROM {$wpdb->prefix}wc_orders
			 WHERE status = 'wc-pending'
			 AND date_created_gmt < DATE_SUB(NOW(), INTERVAL 7 DAY)
			 ORDER BY date_created_gmt ASC
			 LIMIT 20"
		);

		foreach ( $pending as $order ) {
			$issues[] = [
				'type'        => 'stuck_pending',
				'severity'    => 'warning',
				'order_id'    => (int) $order->id,
				'amount'      => $order->total_amount,
				'email'       => $order->billing_email,
				'created'     => $order->date_created_gmt,
				'description' => "Order #{$order->id} has been pending for over 7 days.",
			];
		}

		// Failed orders in last 30 days.
		$failed = $wpdb->get_results(
			"SELECT id, total_amount, date_created_gmt, billing_email, payment_method
			 FROM {$wpdb->prefix}wc_orders
			 WHERE status = 'wc-failed'
			 AND date_created_gmt > DATE_SUB(NOW(), INTERVAL 30 DAY)
			 ORDER BY date_created_gmt DESC
			 LIMIT 20"
		);

		foreach ( $failed as $order ) {
			$issues[] = [
				'type'           => 'payment_failure',
				'severity'       => 'critical',
				'order_id'       => (int) $order->id,
				'amount'         => $order->total_amount,
				'email'          => $order->billing_email,
				'payment_method' => $order->payment_method,
				'created'        => $order->date_created_gmt,
				'description'    => "Order #{$order->id} payment failed via {$order->payment_method}.",
			];
		}

		// On-hold orders older than 14 days.
		$on_hold = $wpdb->get_results(
			"SELECT id, total_amount, date_created_gmt, billing_email
			 FROM {$wpdb->prefix}wc_orders
			 WHERE status = 'wc-on-hold'
			 AND date_created_gmt < DATE_SUB(NOW(), INTERVAL 14 DAY)
			 ORDER BY date_created_gmt ASC
			 LIMIT 20"
		);

		foreach ( $on_hold as $order ) {
			$issues[] = [
				'type'        => 'stale_on_hold',
				'severity'    => 'warning',
				'order_id'    => (int) $order->id,
				'amount'      => $order->total_amount,
				'email'       => $order->billing_email,
				'created'     => $order->date_created_gmt,
				'description' => "Order #{$order->id} has been on-hold for over 14 days.",
			];
		}

		return $this->success( $issues );
	}
}
