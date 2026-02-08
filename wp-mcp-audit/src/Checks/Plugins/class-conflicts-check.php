<?php
/**
 * Plugin conflicts check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Plugins;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Conflicts_Check
 *
 * Detects active plugins that are known to conflict with each other.
 */
class Conflicts_Check extends Abstract_Check {

	public function get_id(): string {
		return 'conflicts';
	}

	public function get_category(): string {
		return 'Plugins';
	}

	public function get_label(): string {
		return 'Plugin Conflicts';
	}

	public function run(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active  = get_option( 'active_plugins', [] );
		$slugs   = array_map( fn( $p ) => dirname( $p ), $active );
		$conflicts = $this->detect_conflicts( $slugs );

		$details = [
			'active_count' => count( $active ),
			'conflicts'    => $conflicts,
		];

		if ( ! empty( $conflicts ) ) {
			return $this->result(
				'warning',
				7,
				sprintf( '%d potential plugin conflict(s) detected.', count( $conflicts ) ),
				$details,
				[ 'id' => 'resolve-plugin-conflicts', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, 'No known plugin conflicts detected.', $details );
	}

	private function detect_conflicts( array $slugs ): array {
		$conflict_pairs = [
			[ 'wordfence', 'sucuri-scanner', 'Two firewall plugins may conflict.' ],
			[ 'wp-super-cache', 'w3-total-cache', 'Two full-page cache plugins active.' ],
			[ 'jetpack', 'slim-jetpack', 'Duplicate Jetpack functionality.' ],
			[ 'yoast-seo', 'all-in-one-seo-pack', 'Two SEO plugins active.' ],
			[ 'classic-editor', 'disable-gutenberg', 'Redundant Gutenberg disablers.' ],
			[ 'woocommerce-services', 'woocommerce-shipping', 'Duplicate WooCommerce shipping.' ],
			[ 'contact-form-7', 'wpforms-lite', 'Multiple form plugins (not necessarily conflicting).' ],
		];

		$found = [];
		foreach ( $conflict_pairs as [ $a, $b, $reason ] ) {
			if ( in_array( $a, $slugs, true ) && in_array( $b, $slugs, true ) ) {
				$found[] = [
					'plugins' => [ $a, $b ],
					'reason'  => $reason,
				];
			}
		}

		return $found;
	}
}
