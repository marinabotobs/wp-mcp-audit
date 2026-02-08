<?php
/**
 * WooCommerce gateways check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Gateways_Check
 *
 * Checks payment gateway configuration.
 */
class Gateways_Check extends Abstract_Check {

	public function get_id(): string {
		return 'gateways';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'Payment Gateways';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( 'info', 1, 'WooCommerce is not installed.', [ 'installed' => false ] );
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		$enabled  = [];
		$issues   = [];

		foreach ( $gateways as $gateway ) {
			if ( 'yes' === $gateway->enabled ) {
				$enabled[] = [
					'id'          => $gateway->id,
					'title'       => $gateway->get_title(),
					'description' => $gateway->get_description(),
					'supports'    => $gateway->supports ?? [],
				];

				// Check for insecure test modes.
				if ( isset( $gateway->settings['testmode'] ) && 'yes' === $gateway->settings['testmode'] ) {
					$issues[] = sprintf( 'Gateway "%s" is in test mode.', $gateway->get_title() );
				}
			}
		}

		$is_ssl = is_ssl();
		if ( ! $is_ssl && ! empty( $enabled ) ) {
			$issues[] = 'Payment gateways active but site is not using HTTPS.';
		}

		$details = [
			'total_gateways'   => count( $gateways ),
			'enabled_gateways' => $enabled,
			'enabled_count'    => count( $enabled ),
			'issues'           => $issues,
		];

		if ( empty( $enabled ) ) {
			return $this->result(
				'critical',
				8,
				'No payment gateways are enabled. Customers cannot complete checkout.',
				$details,
				[ 'id' => 'enable-payment-gateway', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d payment gateway issue(s).', count( $issues ) ),
				$details,
				[ 'id' => 'fix-gateways', 'type' => 'manual' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( '%d payment gateway(s) enabled and configured.', count( $enabled ) ),
			$details
		);
	}
}
