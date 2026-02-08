<?php
/**
 * Theme compatibility check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Themes;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Compatibility_Check
 *
 * Checks theme compatibility with the current WordPress version.
 */
class Compatibility_Check extends Abstract_Check {

	public function get_id(): string {
		return 'compatibility';
	}

	public function get_category(): string {
		return 'Themes';
	}

	public function get_label(): string {
		return 'Theme Compatibility';
	}

	public function run(): array {
		global $wp_version;

		$theme       = wp_get_theme();
		$name        = $theme->get( 'Name' );
		$version     = $theme->get( 'Version' );
		$requires_wp = $theme->get( 'RequiresWP' );
		$requires_php = $theme->get( 'RequiresPHP' );
		$tested_up_to = $theme->get( 'TestedUpTo' ) ?: '';

		$issues = [];

		if ( $requires_wp && version_compare( $wp_version, $requires_wp, '<' ) ) {
			$issues[] = sprintf( 'Theme requires WP %s but %s is installed.', $requires_wp, $wp_version );
		}

		if ( $requires_php && version_compare( PHP_VERSION, $requires_php, '<' ) ) {
			$issues[] = sprintf( 'Theme requires PHP %s but %s is installed.', $requires_php, PHP_VERSION );
		}

		$last_updated = $theme->get( 'LastUpdated' ) ?: '';
		if ( empty( $last_updated ) && empty( $tested_up_to ) ) {
			$issues[] = 'Theme does not declare tested WP version.';
		}

		$details = [
			'theme_name'    => $name,
			'theme_version' => $version,
			'requires_wp'   => $requires_wp ?: 'not specified',
			'requires_php'  => $requires_php ?: 'not specified',
			'tested_up_to'  => $tested_up_to ?: 'not specified',
			'issues'        => $issues,
		];

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( 'Theme "%s" has %d compatibility issue(s).', $name, count( $issues ) ),
				$details,
				[ 'id' => 'update-theme', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, sprintf( 'Theme "%s" is compatible with current environment.', $name ), $details );
	}
}
