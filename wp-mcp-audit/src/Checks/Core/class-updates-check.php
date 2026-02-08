<?php
/**
 * Pending updates check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Core;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Updates_Check
 *
 * Checks for pending core, plugin, and theme updates.
 */
class Updates_Check extends Abstract_Check {

	public function get_id(): string {
		return 'updates';
	}

	public function get_category(): string {
		return 'Core';
	}

	public function get_label(): string {
		return 'Pending Updates';
	}

	public function run(): array {
		if ( ! function_exists( 'get_plugin_updates' ) ) {
			require_once ABSPATH . 'wp-admin/includes/update.php';
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$core_updates   = get_core_updates();
		$plugin_updates = get_plugin_updates();
		$theme_updates  = get_theme_updates();

		$core_pending   = is_array( $core_updates ) ? count( array_filter( $core_updates, fn( $u ) => 'latest' !== $u->response ) ) : 0;
		$plugin_pending = is_array( $plugin_updates ) ? count( $plugin_updates ) : 0;
		$theme_pending  = is_array( $theme_updates ) ? count( $theme_updates ) : 0;
		$total          = $core_pending + $plugin_pending + $theme_pending;

		$details = [
			'core_updates'   => $core_pending,
			'plugin_updates' => $plugin_pending,
			'theme_updates'  => $theme_pending,
			'total'          => $total,
		];

		if ( 0 === $total ) {
			return $this->result( 'good', 1, 'All components are up to date.', $details );
		}

		$severity = 4;
		if ( $core_pending > 0 ) {
			$severity = 8;
		} elseif ( $plugin_pending > 3 || $theme_pending > 1 ) {
			$severity = 6;
		}

		return $this->result(
			$core_pending > 0 ? 'critical' : 'warning',
			$severity,
			sprintf( '%d update(s) pending: %d core, %d plugin(s), %d theme(s).', $total, $core_pending, $plugin_pending, $theme_pending ),
			$details,
			[ 'id' => 'run-updates', 'type' => 'automatic' ]
		);
	}
}
