<?php
/**
 * WooCommerce database check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Db_Check
 *
 * Checks WooCommerce database version and pending updates.
 */
class Db_Check extends Abstract_Check {

	public function get_id(): string {
		return 'db';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'WooCommerce Database';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( 'info', 1, 'WooCommerce is not installed.', [ 'installed' => false ] );
		}

		$wc_version = WC()->version ?? 'unknown';
		$db_version = get_option( 'woocommerce_db_version', 'unknown' );
		$needs_update = version_compare( $db_version, $wc_version, '<' );

		global $wpdb;

		// Check WooCommerce tables exist.
		$expected_tables = [
			$wpdb->prefix . 'wc_orders',
			$wpdb->prefix . 'wc_orders_meta',
			$wpdb->prefix . 'woocommerce_sessions',
			$wpdb->prefix . 'woocommerce_api_keys',
			$wpdb->prefix . 'woocommerce_attribute_taxonomies',
			$wpdb->prefix . 'woocommerce_order_items',
			$wpdb->prefix . 'woocommerce_order_itemmeta',
		];

		$missing_tables = [];
		foreach ( $expected_tables as $table ) {
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			if ( ! $exists ) {
				$missing_tables[] = $table;
			}
		}

		$details = [
			'wc_version'     => $wc_version,
			'db_version'     => $db_version,
			'needs_update'   => $needs_update,
			'missing_tables' => $missing_tables,
		];

		if ( ! empty( $missing_tables ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d WooCommerce database table(s) missing.', count( $missing_tables ) ),
				$details,
				[ 'id' => 'repair-wc-database', 'type' => 'automatic' ]
			);
		}

		if ( $needs_update ) {
			return $this->result(
				'warning',
				7,
				sprintf( 'WooCommerce database needs updating (DB: %s, WC: %s).', $db_version, $wc_version ),
				$details,
				[ 'id' => 'update-wc-database', 'type' => 'automatic' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( 'WooCommerce database is up to date (version %s).', $db_version ),
			$details
		);
	}
}
