<?php
/**
 * Plugin vulnerabilities check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Plugins;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Vulnerabilities_Check
 *
 * Checks active plugins against known vulnerability patterns.
 */
class Vulnerabilities_Check extends Abstract_Check {

	public function get_id(): string {
		return 'vulnerabilities';
	}

	public function get_category(): string {
		return 'Plugins';
	}

	public function get_label(): string {
		return 'Plugin Vulnerabilities';
	}

	public function run(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins       = get_plugins();
		$active        = get_option( 'active_plugins', [] );
		$flagged       = [];
		$vuln_patterns = $this->get_known_vulnerable();

		foreach ( $active as $plugin_file ) {
			if ( ! isset( $plugins[ $plugin_file ] ) ) {
				continue;
			}

			$slug    = dirname( $plugin_file );
			$version = $plugins[ $plugin_file ]['Version'] ?? '0';

			if ( isset( $vuln_patterns[ $slug ] ) ) {
				$vuln = $vuln_patterns[ $slug ];
				if ( version_compare( $version, $vuln['fixed_in'], '<' ) ) {
					$flagged[] = [
						'slug'              => $slug,
						'installed_version' => $version,
						'vulnerability'     => $vuln['description'],
						'fixed_in'          => $vuln['fixed_in'],
						'severity'          => $vuln['severity'],
					];
				}
			}
		}

		$details = [
			'checked'       => count( $active ),
			'vulnerable'    => $flagged,
		];

		if ( ! empty( $flagged ) ) {
			$max_severity = max( array_column( $flagged, 'severity' ) );
			return $this->result(
				'critical',
				min( (int) $max_severity, 10 ),
				sprintf( '%d plugin(s) with known vulnerabilities.', count( $flagged ) ),
				$details,
				[ 'id' => 'update-vulnerable-plugins', 'type' => 'automatic' ]
			);
		}

		return $this->result( 'good', 1, 'No known vulnerabilities detected in active plugins.', $details );
	}

	private function get_known_vulnerable(): array {
		return [
			'elementor'          => [
				'description' => 'Elementor < 3.18.1 DOM-based XSS',
				'fixed_in'    => '3.18.1',
				'severity'    => 7,
			],
			'contact-form-7'    => [
				'description' => 'CF7 < 5.8.4 open redirect',
				'fixed_in'    => '5.8.4',
				'severity'    => 5,
			],
			'really-simple-ssl' => [
				'description' => 'Really Simple SSL < 7.2.0 authentication bypass',
				'fixed_in'    => '7.2.0',
				'severity'    => 9,
			],
			'wp-fastest-cache'  => [
				'description' => 'WP Fastest Cache < 1.2.2 SQL injection',
				'fixed_in'    => '1.2.2',
				'severity'    => 9,
			],
			'litespeed-cache'   => [
				'description' => 'LiteSpeed Cache < 6.1 privilege escalation',
				'fixed_in'    => '6.1',
				'severity'    => 9,
			],
		];
	}
}
