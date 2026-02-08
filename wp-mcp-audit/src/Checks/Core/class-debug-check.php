<?php
/**
 * Debug settings check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Core;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Debug_Check
 *
 * Checks WP_DEBUG, WP_DEBUG_LOG, and WP_DEBUG_DISPLAY settings.
 */
class Debug_Check extends Abstract_Check {

	public function get_id(): string {
		return 'debug';
	}

	public function get_category(): string {
		return 'Core';
	}

	public function get_label(): string {
		return 'Debug Settings';
	}

	public function run(): array {
		$debug         = defined( 'WP_DEBUG' ) && WP_DEBUG;
		$debug_log     = defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;
		$debug_display = defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY;
		$script_debug  = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;

		$details = [
			'WP_DEBUG'         => $debug,
			'WP_DEBUG_LOG'     => $debug_log,
			'WP_DEBUG_DISPLAY' => $debug_display,
			'SCRIPT_DEBUG'     => $script_debug,
		];

		if ( $debug_display ) {
			return $this->result(
				'critical',
				9,
				'WP_DEBUG_DISPLAY is enabled. Errors are visible to visitors.',
				$details,
				[ 'id' => 'disable-debug-display', 'type' => 'config' ]
			);
		}

		if ( $debug ) {
			return $this->result(
				'warning',
				5,
				'WP_DEBUG is enabled. Acceptable for staging but not production.',
				$details,
				[ 'id' => 'disable-debug', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'Debug settings are appropriate for production.', $details );
	}
}
