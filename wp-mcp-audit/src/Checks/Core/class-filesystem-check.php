<?php
/**
 * Filesystem check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Core;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Filesystem_Check
 *
 * Checks filesystem method and permissions on key directories.
 */
class Filesystem_Check extends Abstract_Check {

	public function get_id(): string {
		return 'filesystem';
	}

	public function get_category(): string {
		return 'Core';
	}

	public function get_label(): string {
		return 'Filesystem';
	}

	public function run(): array {
		$method = get_filesystem_method();
		$dirs   = [
			'wp-content'         => WP_CONTENT_DIR,
			'uploads'            => wp_upload_dir()['basedir'] ?? '',
			'plugins'            => WP_PLUGIN_DIR,
			'themes'             => get_theme_root(),
		];

		$writable = [];
		$issues   = [];

		foreach ( $dirs as $label => $path ) {
			if ( ! $path || ! is_dir( $path ) ) {
				$issues[]          = sprintf( '%s directory missing: %s', $label, $path );
				$writable[ $label ] = false;
				continue;
			}
			$writable[ $label ] = wp_is_writable( $path );
			if ( ! $writable[ $label ] ) {
				$issues[] = sprintf( '%s is not writable.', $label );
			}
		}

		$details = [
			'filesystem_method' => $method,
			'writable'          => $writable,
			'issues'            => $issues,
		];

		if ( 'direct' !== $method ) {
			return $this->result(
				'warning',
				5,
				sprintf( 'Filesystem method is "%s" (not direct). Updates may require FTP credentials.', $method ),
				$details,
				[ 'id' => 'fix-filesystem', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d filesystem issue(s) found.', count( $issues ) ),
				$details,
				[ 'id' => 'fix-filesystem', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, 'Filesystem is healthy with direct write access.', $details );
	}
}
