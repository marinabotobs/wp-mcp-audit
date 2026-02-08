<?php
/**
 * WooCommerce shipping check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Shipping_Check
 *
 * Checks shipping zones and methods configuration.
 */
class Shipping_Check extends Abstract_Check {

	public function get_id(): string {
		return 'shipping';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'Shipping Configuration';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( 'info', 1, 'WooCommerce is not installed.', [ 'installed' => false ] );
		}

		$zones       = \WC_Shipping_Zones::get_zones();
		$zone_list   = [];
		$has_methods = false;

		foreach ( $zones as $zone_data ) {
			$zone    = new \WC_Shipping_Zone( $zone_data['id'] );
			$methods = $zone->get_shipping_methods();
			$enabled = array_filter( $methods, fn( $m ) => $m->is_enabled() );

			$zone_list[] = [
				'id'             => $zone_data['id'],
				'name'           => $zone_data['zone_name'],
				'regions'        => count( $zone_data['zone_locations'] ?? [] ),
				'methods_count'  => count( $methods ),
				'enabled_methods' => count( $enabled ),
			];

			if ( ! empty( $enabled ) ) {
				$has_methods = true;
			}
		}

		// Check rest-of-world zone.
		$rest_zone   = new \WC_Shipping_Zone( 0 );
		$rest_methods = $rest_zone->get_shipping_methods();
		$rest_enabled = array_filter( $rest_methods, fn( $m ) => $m->is_enabled() );

		$zone_list[] = [
			'id'             => 0,
			'name'           => 'Rest of World',
			'regions'        => 0,
			'methods_count'  => count( $rest_methods ),
			'enabled_methods' => count( $rest_enabled ),
		];

		if ( ! empty( $rest_enabled ) ) {
			$has_methods = true;
		}

		// Check if store sells physical products.
		$needs_shipping = 'yes' === get_option( 'woocommerce_ship_to_countries', 'yes' );

		$details = [
			'zones'          => $zone_list,
			'zone_count'     => count( $zones ),
			'has_methods'    => $has_methods,
			'needs_shipping' => $needs_shipping,
		];

		if ( $needs_shipping && ! $has_methods ) {
			return $this->result(
				'critical',
				7,
				'Shipping is enabled but no shipping methods are configured.',
				$details,
				[ 'id' => 'configure-shipping', 'type' => 'manual' ]
			);
		}

		if ( empty( $zones ) && $needs_shipping ) {
			return $this->result(
				'warning',
				5,
				'No shipping zones configured. Only "Rest of World" zone exists.',
				$details,
				[ 'id' => 'configure-shipping', 'type' => 'manual' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( '%d shipping zone(s) configured.', count( $zones ) + 1 ),
			$details
		);
	}
}
