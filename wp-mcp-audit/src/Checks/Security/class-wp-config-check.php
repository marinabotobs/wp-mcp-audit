<?php
/**
 * wp-config.php security check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Security;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Wp_Config_Check
 *
 * Checks wp-config.php security best practices.
 */
class Wp_Config_Check extends Abstract_Check {

	public function get_id(): string {
		return 'wp-config';
	}

	public function get_category(): string {
		return 'Security';
	}

	public function get_label(): string {
		return 'wp-config.php Security';
	}

	public function run(): array {
		$config_path   = ABSPATH . 'wp-config.php';
		$issues        = [];

		// Check if wp-config.php is in web root (can be moved one level up).
		$above_root = dirname( ABSPATH ) . '/wp-config.php';
		$in_web_root = file_exists( $config_path );
		$above_exists = file_exists( $above_root );

		if ( $in_web_root && ! $above_exists ) {
			$issues[] = 'wp-config.php is in web root. Can be moved one directory above for extra security.';
		}

		// Check file permissions.
		if ( $in_web_root ) {
			$perms = fileperms( $config_path ) & 0777;
			if ( $perms > 0644 ) {
				$issues[] = sprintf( 'wp-config.php permissions are %s (should be 0644 or stricter).', sprintf( '0%o', $perms ) );
			}
		}

		// Check security constants.
		if ( ! defined( 'DISALLOW_FILE_EDIT' ) || ! DISALLOW_FILE_EDIT ) {
			$issues[] = 'DISALLOW_FILE_EDIT is not enabled. Plugin/theme editor is accessible.';
		}

		if ( ! defined( 'DISALLOW_FILE_MODS' ) || ! DISALLOW_FILE_MODS ) {
			// This is informational, not necessarily an issue.
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ) {
			$issues[] = 'WP_DEBUG_DISPLAY is on. Error details visible to visitors.';
		}

		$table_prefix_default = false;
		global $wpdb;
		if ( 'wp_' === $wpdb->prefix ) {
			$issues[] = 'Default table prefix "wp_" is used. Consider changing for security.';
			$table_prefix_default = true;
		}

		if ( ! defined( 'FORCE_SSL_ADMIN' ) || ! FORCE_SSL_ADMIN ) {
			$issues[] = 'FORCE_SSL_ADMIN is not enabled.';
		}

		$details = [
			'config_in_web_root'    => $in_web_root,
			'disallow_file_edit'    => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT,
			'force_ssl_admin'       => defined( 'FORCE_SSL_ADMIN' ) && FORCE_SSL_ADMIN,
			'default_table_prefix'  => $table_prefix_default,
			'issues'                => $issues,
		];

		if ( count( $issues ) > 3 ) {
			return $this->result(
				'warning',
				7,
				sprintf( '%d wp-config.php security issue(s) found.', count( $issues ) ),
				$details,
				[ 'id' => 'harden-wp-config', 'type' => 'config' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'info',
				4,
				sprintf( '%d wp-config.php recommendation(s).', count( $issues ) ),
				$details,
				[ 'id' => 'harden-wp-config', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'wp-config.php follows security best practices.', $details );
	}
}
