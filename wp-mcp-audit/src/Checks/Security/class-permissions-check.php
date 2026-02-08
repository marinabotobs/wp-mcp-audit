<?php
/**
 * File permissions check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Security;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Permissions_Check
 *
 * Checks file and directory permissions on critical paths.
 */
class Permissions_Check extends Abstract_Check {

	public function get_id(): string {
		return 'permissions';
	}

	public function get_category(): string {
		return 'Security';
	}

	public function get_label(): string {
		return 'File Permissions';
	}

	public function run(): array {
		$checks = [
			'wp-config.php' => [
				'path'        => ABSPATH . 'wp-config.php',
				'max_perms'   => 0644,
				'recommended' => '0400 or 0440',
			],
			'.htaccess' => [
				'path'        => ABSPATH . '.htaccess',
				'max_perms'   => 0644,
				'recommended' => '0644',
			],
			'wp-content' => [
				'path'        => WP_CONTENT_DIR,
				'max_perms'   => 0755,
				'recommended' => '0755',
			],
			'uploads' => [
				'path'        => wp_upload_dir()['basedir'] ?? '',
				'max_perms'   => 0755,
				'recommended' => '0755',
			],
			'wp-admin' => [
				'path'        => ABSPATH . 'wp-admin',
				'max_perms'   => 0755,
				'recommended' => '0755',
			],
		];

		$issues   = [];
		$perms_info = [];

		foreach ( $checks as $label => $info ) {
			$path = $info['path'];
			if ( ! $path || ! file_exists( $path ) ) {
				continue;
			}

			$perms   = fileperms( $path ) & 0777;
			$perms_info[ $label ] = [
				'path'        => $path,
				'current'     => sprintf( '0%o', $perms ),
				'recommended' => $info['recommended'],
			];

			if ( $perms > $info['max_perms'] ) {
				$issues[] = sprintf(
					'%s has permissions %s (should be %s or stricter).',
					$label,
					sprintf( '0%o', $perms ),
					$info['recommended']
				);
			}

			// Check world-writable.
			if ( $perms & 0002 ) {
				$issues[] = sprintf( '%s is world-writable.', $label );
			}
		}

		$details = [
			'permissions' => $perms_info,
			'issues'      => $issues,
		];

		if ( ! empty( $issues ) ) {
			$severity = 7;
			foreach ( $issues as $issue ) {
				if ( strpos( $issue, 'world-writable' ) !== false || strpos( $issue, 'wp-config' ) !== false ) {
					$severity = 9;
					break;
				}
			}

			return $this->result(
				$severity >= 9 ? 'critical' : 'warning',
				$severity,
				sprintf( '%d file permission issue(s) found.', count( $issues ) ),
				$details,
				[ 'id' => 'fix-permissions', 'type' => 'automatic' ]
			);
		}

		return $this->result( 'good', 1, 'File permissions are properly set.', $details );
	}
}
