<?php
/**
 * Server environment check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Server;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Environment_Check
 *
 * Checks web server type, version, and modules.
 */
class Environment_Check extends Abstract_Check {

	public function get_id(): string {
		return 'environment';
	}

	public function get_category(): string {
		return 'Server';
	}

	public function get_label(): string {
		return 'Server Environment';
	}

	public function run(): array {
		$server_software = $_SERVER['SERVER_SOFTWARE'] ?? 'unknown';
		$server_name     = $_SERVER['SERVER_NAME'] ?? 'unknown';
		$server_addr     = $_SERVER['SERVER_ADDR'] ?? 'unknown';
		$document_root   = $_SERVER['DOCUMENT_ROOT'] ?? ABSPATH;
		$php_sapi        = PHP_SAPI;

		$is_apache  = stripos( $server_software, 'apache' ) !== false;
		$is_nginx   = stripos( $server_software, 'nginx' ) !== false;
		$is_litespeed = stripos( $server_software, 'litespeed' ) !== false;

		$modules = [];
		if ( $is_apache && function_exists( 'apache_get_modules' ) ) {
			$modules = apache_get_modules();
		}

		$details = [
			'server_software' => $server_software,
			'server_name'     => $server_name,
			'document_root'   => $document_root,
			'php_sapi'        => $php_sapi,
			'is_apache'       => $is_apache,
			'is_nginx'        => $is_nginx,
			'is_litespeed'    => $is_litespeed,
			'apache_modules'  => $is_apache ? $modules : [],
		];

		$issues = [];

		if ( $is_apache && ! empty( $modules ) ) {
			if ( ! in_array( 'mod_rewrite', $modules, true ) ) {
				$issues[] = 'mod_rewrite not loaded. Permalinks may not work.';
			}
			if ( ! in_array( 'mod_headers', $modules, true ) ) {
				$issues[] = 'mod_headers not loaded. Security headers cannot be set.';
			}
		}

		$details['issues'] = $issues;

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d server module issue(s) detected.', count( $issues ) ),
				$details,
				[ 'id' => 'fix-server-modules', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, sprintf( 'Server: %s', $server_software ), $details );
	}
}
