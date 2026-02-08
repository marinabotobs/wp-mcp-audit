<?php
/**
 * WordPress version check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Core;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Wp_Version_Check
 *
 * Compares installed WordPress version against the latest available.
 */
class Wp_Version_Check extends Abstract_Check {

	public function get_id(): string {
		return 'wp-version';
	}

	public function get_category(): string {
		return 'Core';
	}

	public function get_label(): string {
		return 'WordPress Version';
	}

	public function run(): array {
		global $wp_version;

		$current = $wp_version;
		$latest  = $this->get_latest_version();

		if ( ! $latest ) {
			return $this->result(
				'info',
				3,
				'Unable to determine the latest WordPress version.',
				[ 'current_version' => $current ]
			);
		}

		if ( version_compare( $current, $latest, '>=' ) ) {
			return $this->result(
				'good',
				1,
				'WordPress is up to date.',
				[
					'current_version' => $current,
					'latest_version'  => $latest,
				]
			);
		}

		$major_behind = version_compare( $current, $this->get_major_version( $latest ), '<' );
		$severity     = $major_behind ? 9 : 6;
		$status       = $major_behind ? 'critical' : 'warning';

		return $this->result(
			$status,
			$severity,
			sprintf( 'WordPress %s is available (installed: %s).', $latest, $current ),
			[
				'current_version' => $current,
				'latest_version'  => $latest,
				'major_behind'    => $major_behind,
			],
			[ 'id' => 'update-wp-core', 'type' => 'automatic' ]
		);
	}

	private function get_latest_version(): ?string {
		if ( ! function_exists( 'get_preferred_from_update_core' ) ) {
			require_once ABSPATH . 'wp-admin/includes/update.php';
		}

		$update = get_preferred_from_update_core();

		return ( $update && isset( $update->current ) ) ? $update->current : null;
	}

	private function get_major_version( string $version ): string {
		$parts = explode( '.', $version );
		return $parts[0] . '.' . ( $parts[1] ?? '0' );
	}
}
