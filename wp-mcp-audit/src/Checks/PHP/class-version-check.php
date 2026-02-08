<?php
/**
 * PHP version check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\PHP;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Version_Check
 *
 * Checks PHP version against recommended minimums.
 */
class Version_Check extends Abstract_Check {

	public function get_id(): string {
		return 'version';
	}

	public function get_category(): string {
		return 'PHP';
	}

	public function get_label(): string {
		return 'PHP Version';
	}

	public function run(): array {
		$current     = PHP_VERSION;
		$recommended = '8.1';
		$minimum     = '7.4';
		$eol_versions = [
			'7.4' => '2022-11-28',
			'8.0' => '2023-11-26',
			'8.1' => '2025-12-31',
		];

		$major_minor = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
		$is_eol      = isset( $eol_versions[ $major_minor ] ) && strtotime( $eol_versions[ $major_minor ] ) < time();

		$details = [
			'current_version'     => $current,
			'recommended_version' => $recommended,
			'minimum_version'     => $minimum,
			'is_eol'              => $is_eol,
			'sapi'                => PHP_SAPI,
		];

		if ( version_compare( $current, $minimum, '<' ) ) {
			return $this->result(
				'critical',
				10,
				sprintf( 'PHP %s is below minimum required (%s). WordPress may not function.', $current, $minimum ),
				$details,
				[ 'id' => 'upgrade-php', 'type' => 'manual' ]
			);
		}

		if ( $is_eol ) {
			return $this->result(
				'critical',
				8,
				sprintf( 'PHP %s has reached end of life. No security patches available.', $current ),
				$details,
				[ 'id' => 'upgrade-php', 'type' => 'manual' ]
			);
		}

		if ( version_compare( $current, $recommended, '<' ) ) {
			return $this->result(
				'warning',
				5,
				sprintf( 'PHP %s is below the recommended version (%s).', $current, $recommended ),
				$details,
				[ 'id' => 'upgrade-php', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, sprintf( 'PHP %s meets recommended requirements.', $current ), $details );
	}
}
