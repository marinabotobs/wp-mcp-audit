<?php
/**
 * Known plugin conflicts database check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Plugins;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Known_Conflicts_Check
 *
 * Extended database of known plugin conflict patterns including resource contention.
 */
class Known_Conflicts_Check extends Abstract_Check {

	public function get_id(): string {
		return 'known-conflicts';
	}

	public function get_category(): string {
		return 'Plugins';
	}

	public function get_label(): string {
		return 'Known Conflict Patterns';
	}

	public function run(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active     = get_option( 'active_plugins', [] );
		$slugs      = array_map( fn( $p ) => dirname( $p ), $active );
		$categories = $this->categorize_plugins( $slugs );
		$warnings   = [];

		foreach ( $categories as $cat => $list ) {
			if ( count( $list ) > 1 ) {
				$warnings[] = [
					'category' => $cat,
					'plugins'  => $list,
					'reason'   => sprintf( 'Multiple %s plugins active. May cause conflicts or performance issues.', $cat ),
				];
			}
		}

		$details = [
			'active_slugs'     => $slugs,
			'category_overlap' => $warnings,
		];

		if ( count( $warnings ) > 2 ) {
			return $this->result(
				'warning',
				7,
				sprintf( '%d categories with overlapping plugins detected.', count( $warnings ) ),
				$details,
				[ 'id' => 'resolve-plugin-overlaps', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $warnings ) ) {
			return $this->result(
				'info',
				4,
				sprintf( '%d category overlap(s) found.', count( $warnings ) ),
				$details
			);
		}

		return $this->result( 'good', 1, 'No known conflict patterns detected.', $details );
	}

	private function categorize_plugins( array $slugs ): array {
		$map = [
			'caching'    => [ 'wp-super-cache', 'w3-total-cache', 'wp-fastest-cache', 'litespeed-cache', 'wp-rocket', 'breeze', 'sg-cachepress', 'hummingbird-performance' ],
			'seo'        => [ 'wordpress-seo', 'all-in-one-seo-pack', 'rank-math-seo', 'seo-by-rank-math', 'squirrly-seo', 'smartcrawl-seo' ],
			'security'   => [ 'wordfence', 'sucuri-scanner', 'ithemes-security', 'all-in-one-wp-security-and-firewall', 'defender-security' ],
			'backup'     => [ 'updraftplus', 'duplicator', 'backwpup', 'blogvault-real-time-backup', 'jetpack' ],
			'analytics'  => [ 'google-analytics-for-wordpress', 'google-site-kit', 'wp-statistics', 'matomo' ],
			'minify'     => [ 'autoptimize', 'fast-velocity-minify', 'wp-rocket', 'w3-total-cache', 'sg-cachepress' ],
		];

		$found = [];
		foreach ( $map as $cat => $known_slugs ) {
			$matching = array_intersect( $slugs, $known_slugs );
			if ( count( $matching ) > 1 ) {
				$found[ $cat ] = array_values( $matching );
			}
		}

		return $found;
	}
}
