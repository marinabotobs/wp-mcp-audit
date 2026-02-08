<?php
/**
 * WooCommerce API check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Api_Check
 *
 * Checks WooCommerce REST API and webhook status.
 */
class Api_Check extends Abstract_Check {

	public function get_id(): string {
		return 'api';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'WooCommerce API';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( 'info', 1, 'WooCommerce is not installed.', [ 'installed' => false ] );
		}

		global $wpdb;

		// Check REST API keys.
		$api_keys = $wpdb->get_results(
			"SELECT user_id, permissions, last_access
			 FROM {$wpdb->prefix}woocommerce_api_keys
			 ORDER BY last_access DESC
			 LIMIT 20"
		);

		$key_count   = count( $api_keys );
		$unused_keys = 0;
		$rw_keys     = 0;

		foreach ( $api_keys as $key ) {
			if ( empty( $key->last_access ) ) {
				$unused_keys++;
			}
			if ( 'read_write' === $key->permissions ) {
				$rw_keys++;
			}
		}

		// Check webhooks.
		$webhooks = $wpdb->get_results(
			"SELECT status, COUNT(*) AS count
			 FROM {$wpdb->prefix}wc_webhooks
			 GROUP BY status"
		);

		$webhook_status = [];
		foreach ( $webhooks as $wh ) {
			$webhook_status[ $wh->status ] = (int) $wh->count;
		}

		$issues = [];

		if ( $unused_keys > 0 ) {
			$issues[] = sprintf( '%d API key(s) have never been used. Consider removing.', $unused_keys );
		}

		if ( $rw_keys > 3 ) {
			$issues[] = sprintf( '%d read_write API keys exist. Review access.', $rw_keys );
		}

		$details = [
			'api_key_count'   => $key_count,
			'unused_keys'     => $unused_keys,
			'read_write_keys' => $rw_keys,
			'webhook_status'  => $webhook_status,
			'issues'          => $issues,
		];

		if ( ! empty( $issues ) ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d WooCommerce API recommendation(s).', count( $issues ) ),
				$details,
				[ 'id' => 'review-wc-api-keys', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, 'WooCommerce API is properly configured.', $details );
	}
}
