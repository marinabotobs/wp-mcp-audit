<?php
/**
 * WooCommerce status check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Status_Check
 *
 * Checks overall WooCommerce status.
 */
class Status_Check extends Abstract_Check {

	public function get_id(): string {
		return 'status';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'WooCommerce Status';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result(
				'info',
				1,
				'WooCommerce is not installed.',
				[ 'installed' => false ]
			);
		}

		$wc_version      = WC()->version ?? 'unknown';
		$db_version      = get_option( 'woocommerce_db_version', 'unknown' );
		$currency        = get_woocommerce_currency();
		$store_pages     = $this->check_store_pages();
		$missing_pages   = array_filter( $store_pages, fn( $v ) => ! $v );

		$details = [
			'installed'      => true,
			'version'        => $wc_version,
			'db_version'     => $db_version,
			'currency'       => $currency,
			'store_pages'    => $store_pages,
			'missing_pages'  => array_keys( $missing_pages ),
		];

		if ( ! empty( $missing_pages ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( 'WooCommerce %s: %d required page(s) missing.', $wc_version, count( $missing_pages ) ),
				$details,
				[ 'id' => 'fix-wc-pages', 'type' => 'automatic' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( 'WooCommerce %s is properly configured.', $wc_version ),
			$details
		);
	}

	private function check_store_pages(): array {
		$pages = [
			'shop'      => wc_get_page_id( 'shop' ),
			'cart'      => wc_get_page_id( 'cart' ),
			'checkout'  => wc_get_page_id( 'checkout' ),
			'myaccount' => wc_get_page_id( 'myaccount' ),
		];

		$result = [];
		foreach ( $pages as $key => $page_id ) {
			$result[ $key ] = $page_id > 0 && 'publish' === get_post_status( $page_id );
		}

		return $result;
	}
}
