<?php
/**
 * Plugin versions check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Plugins;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Versions_Check
 *
 * Checks installed plugin versions against latest available.
 */
class Versions_Check extends Abstract_Check {

	public function get_id(): string {
		return 'versions';
	}

	public function get_category(): string {
		return 'Plugins';
	}

	public function get_label(): string {
		return 'Plugin Versions';
	}

	public function run(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! function_exists( 'get_plugin_updates' ) ) {
			require_once ABSPATH . 'wp-admin/includes/update.php';
		}

		$plugins = get_plugins();
		$updates = get_plugin_updates();
		$outdated = [];

		if ( is_array( $updates ) ) {
			foreach ( $updates as $file => $data ) {
				$outdated[] = [
					'plugin'          => $data->Name ?? $file,
					'current_version' => $data->Version ?? 'unknown',
					'new_version'     => $data->update->new_version ?? 'unknown',
				];
			}
		}

		$details = [
			'total_plugins'    => count( $plugins ),
			'outdated_count'   => count( $outdated ),
			'outdated_plugins' => $outdated,
		];

		if ( count( $outdated ) > 5 ) {
			return $this->result(
				'critical',
				8,
				sprintf( '%d plugins are outdated.', count( $outdated ) ),
				$details,
				[ 'id' => 'update-plugins', 'type' => 'automatic' ]
			);
		}

		if ( count( $outdated ) > 0 ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d plugin(s) have updates available.', count( $outdated ) ),
				$details,
				[ 'id' => 'update-plugins', 'type' => 'automatic' ]
			);
		}

		return $this->result( 'good', 1, 'All plugins are up to date.', $details );
	}
}
