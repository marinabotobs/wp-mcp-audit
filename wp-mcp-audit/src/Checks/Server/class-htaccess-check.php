<?php
/**
 * .htaccess check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Server;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Htaccess_Check
 *
 * Checks .htaccess rules for potential issues.
 */
class Htaccess_Check extends Abstract_Check {

	public function get_id(): string {
		return 'htaccess';
	}

	public function get_category(): string {
		return 'Server';
	}

	public function get_label(): string {
		return '.htaccess';
	}

	public function run(): array {
		$htaccess_path = ABSPATH . '.htaccess';

		if ( ! file_exists( $htaccess_path ) ) {
			$is_nginx = stripos( $_SERVER['SERVER_SOFTWARE'] ?? '', 'nginx' ) !== false;
			if ( $is_nginx ) {
				return $this->result(
					'info',
					1,
					'.htaccess not applicable (Nginx server detected).',
					[ 'server' => 'nginx' ]
				);
			}

			return $this->result(
				'warning',
				5,
				'.htaccess file is missing. Permalinks may not work.',
				[ 'path' => $htaccess_path ],
				[ 'id' => 'regenerate-htaccess', 'type' => 'automatic' ]
			);
		}

		$content   = file_get_contents( $htaccess_path );
		$size      = strlen( $content );
		$is_writable = is_writable( $htaccess_path );

		$findings = [];

		if ( strpos( $content, 'BEGIN WordPress' ) === false ) {
			$findings[] = 'Missing standard WordPress rewrite rules.';
		}

		if ( stripos( $content, 'php_value' ) !== false || stripos( $content, 'php_flag' ) !== false ) {
			$findings[] = 'Contains PHP ini overrides (php_value/php_flag).';
		}

		if ( preg_match_all( '/RewriteRule/i', $content, $matches ) > 20 ) {
			$findings[] = 'Contains many rewrite rules (>20). May impact performance.';
		}

		if ( stripos( $content, 'deny from all' ) !== false ) {
			$findings[] = 'Contains IP deny rules.';
		}

		$details = [
			'path'        => $htaccess_path,
			'size_bytes'  => $size,
			'is_writable' => $is_writable,
			'findings'    => $findings,
		];

		if ( ! empty( $findings ) ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d .htaccess finding(s) worth reviewing.', count( $findings ) ),
				$details
			);
		}

		return $this->result( 'good', 1, '.htaccess is properly configured.', $details );
	}
}
