<?php
/**
 * Page cache check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Performance;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Page_Cache_Check
 *
 * Detects full-page caching.
 */
class Page_Cache_Check extends Abstract_Check {

	public function get_id(): string {
		return 'page-cache';
	}

	public function get_category(): string {
		return 'Performance';
	}

	public function get_label(): string {
		return 'Page Cache';
	}

	public function run(): array {
		$has_advanced_cache = file_exists( WP_CONTENT_DIR . '/advanced-cache.php' );
		$wp_cache_on       = defined( 'WP_CACHE' ) && WP_CACHE;

		$active          = get_option( 'active_plugins', [] );
		$cache_plugins   = [
			'wp-super-cache'    => 'WP Super Cache',
			'w3-total-cache'    => 'W3 Total Cache',
			'wp-rocket'         => 'WP Rocket',
			'litespeed-cache'   => 'LiteSpeed Cache',
			'wp-fastest-cache'  => 'WP Fastest Cache',
			'breeze'            => 'Breeze',
			'sg-cachepress'     => 'SG Optimizer',
			'hummingbird-performance' => 'Hummingbird',
			'cache-enabler'     => 'Cache Enabler',
		];

		$detected = [];
		foreach ( $active as $plugin ) {
			$slug = dirname( $plugin );
			if ( isset( $cache_plugins[ $slug ] ) ) {
				$detected[] = $cache_plugins[ $slug ];
			}
		}

		$details = [
			'wp_cache_constant'  => $wp_cache_on,
			'advanced_cache'     => $has_advanced_cache,
			'detected_plugins'   => $detected,
		];

		if ( empty( $detected ) && ! $has_advanced_cache ) {
			return $this->result(
				'warning',
				6,
				'No page caching detected. Site performance may be poor under load.',
				$details,
				[ 'id' => 'install-page-cache', 'type' => 'manual' ]
			);
		}

		if ( count( $detected ) > 1 ) {
			return $this->result(
				'warning',
				5,
				sprintf( 'Multiple cache plugins active: %s. May conflict.', implode( ', ', $detected ) ),
				$details,
				[ 'id' => 'resolve-cache-conflict', 'type' => 'manual' ]
			);
		}

		if ( ! $wp_cache_on && ! empty( $detected ) ) {
			return $this->result(
				'warning',
				4,
				'Cache plugin detected but WP_CACHE constant is not enabled.',
				$details,
				[ 'id' => 'enable-wp-cache', 'type' => 'config' ]
			);
		}

		$plugin_name = ! empty( $detected ) ? $detected[0] : 'custom';
		return $this->result(
			'good',
			1,
			sprintf( 'Page caching is active (%s).', $plugin_name ),
			$details
		);
	}
}
