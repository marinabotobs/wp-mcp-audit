<?php
/**
 * Inactive plugins check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Plugins;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Inactive_Check
 *
 * Lists inactive plugins which pose a security risk.
 */
class Inactive_Check extends Abstract_Check {

	public function get_id(): string {
		return 'inactive';
	}

	public function get_category(): string {
		return 'Plugins';
	}

	public function get_label(): string {
		return 'Inactive Plugins';
	}

	public function run(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins = get_plugins();
		$active      = get_option( 'active_plugins', [] );
		$inactive    = [];

		foreach ( $all_plugins as $file => $data ) {
			if ( ! in_array( $file, $active, true ) ) {
				$inactive[] = [
					'file'    => $file,
					'name'    => $data['Name'] ?? $file,
					'version' => $data['Version'] ?? 'unknown',
				];
			}
		}

		$details = [
			'total_plugins'   => count( $all_plugins ),
			'active_count'    => count( $active ),
			'inactive_count'  => count( $inactive ),
			'inactive_list'   => $inactive,
		];

		if ( count( $inactive ) > 5 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d inactive plugins found. Remove unused plugins to reduce attack surface.', count( $inactive ) ),
				$details,
				[ 'id' => 'remove-inactive-plugins', 'type' => 'manual' ]
			);
		}

		if ( count( $inactive ) > 0 ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d inactive plugin(s). Consider removing if unused.', count( $inactive ) ),
				$details,
				[ 'id' => 'remove-inactive-plugins', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, 'No inactive plugins found.', $details );
	}
}
