<?php
/**
 * Object cache check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Performance;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Object_Cache_Check
 *
 * Checks for a persistent object cache backend (Redis, Memcached).
 */
class Object_Cache_Check extends Abstract_Check {

	public function get_id(): string {
		return 'object-cache';
	}

	public function get_category(): string {
		return 'Performance';
	}

	public function get_label(): string {
		return 'Object Cache';
	}

	public function run(): array {
		$has_object_cache = file_exists( WP_CONTENT_DIR . '/object-cache.php' );
		$using_redis      = class_exists( 'Redis' ) || class_exists( 'Predis\Client' );
		$using_memcached  = class_exists( 'Memcached' ) || class_exists( 'Memcache' );
		$using_apcu       = function_exists( 'apcu_fetch' );

		$backend = 'none';
		if ( $has_object_cache ) {
			if ( $using_redis ) {
				$backend = 'redis';
			} elseif ( $using_memcached ) {
				$backend = 'memcached';
			} elseif ( $using_apcu ) {
				$backend = 'apcu';
			} else {
				$backend = 'custom';
			}
		}

		global $wp_object_cache;
		$cache_stats = [];
		if ( isset( $wp_object_cache ) && method_exists( $wp_object_cache, 'stats' ) ) {
			ob_start();
			$wp_object_cache->stats();
			$cache_stats['raw'] = ob_get_clean();
		}

		$cache_hits   = wp_cache_get( 'wpmcpaudit_test', 'wpmcpaudit' );
		wp_cache_set( 'wpmcpaudit_test', 'ok', 'wpmcpaudit', 60 );
		$cache_works = ( 'ok' === wp_cache_get( 'wpmcpaudit_test', 'wpmcpaudit' ) );
		wp_cache_delete( 'wpmcpaudit_test', 'wpmcpaudit' );

		$details = [
			'has_drop_in'    => $has_object_cache,
			'backend'        => $backend,
			'redis_ext'      => $using_redis,
			'memcached_ext'  => $using_memcached,
			'apcu_ext'       => $using_apcu,
			'cache_working'  => $cache_works,
		];

		if ( ! $has_object_cache ) {
			return $this->result(
				'warning',
				5,
				'No persistent object cache detected. Using default file-based caching.',
				$details,
				[ 'id' => 'install-object-cache', 'type' => 'manual' ]
			);
		}

		if ( ! $cache_works ) {
			return $this->result(
				'critical',
				7,
				'Object cache drop-in exists but cache read/write test failed.',
				$details,
				[ 'id' => 'fix-object-cache', 'type' => 'manual' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( 'Persistent object cache is active (%s).', $backend ),
			$details
		);
	}
}
