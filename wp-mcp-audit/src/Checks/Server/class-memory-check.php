<?php
/**
 * Server memory check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Server;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Memory_Check
 *
 * Checks server memory usage.
 */
class Memory_Check extends Abstract_Check {

	public function get_id(): string {
		return 'memory';
	}

	public function get_category(): string {
		return 'Server';
	}

	public function get_label(): string {
		return 'Server Memory';
	}

	public function run(): array {
		$memory_limit = ini_get( 'memory_limit' );
		$limit_bytes  = $this->to_bytes( $memory_limit );
		$current_usage = memory_get_usage( true );
		$peak_usage   = memory_get_peak_usage( true );

		$wp_limit     = defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : '40M';
		$wp_max_limit = defined( 'WP_MAX_MEMORY_LIMIT' ) ? WP_MAX_MEMORY_LIMIT : '256M';

		$usage_percent = $limit_bytes > 0 ? round( ( $peak_usage / $limit_bytes ) * 100, 1 ) : 0;

		$details = [
			'php_memory_limit'     => $memory_limit,
			'wp_memory_limit'      => $wp_limit,
			'wp_max_memory_limit'  => $wp_max_limit,
			'current_usage'        => size_format( $current_usage ),
			'peak_usage'           => size_format( $peak_usage ),
			'peak_usage_bytes'     => $peak_usage,
			'limit_bytes'          => $limit_bytes,
			'usage_percent'        => $usage_percent,
		];

		if ( $usage_percent > 90 ) {
			return $this->result(
				'critical',
				8,
				sprintf( 'Peak memory usage at %.1f%% of limit (%s / %s).', $usage_percent, size_format( $peak_usage ), $memory_limit ),
				$details,
				[ 'id' => 'increase-memory-limit', 'type' => 'config' ]
			);
		}

		if ( $usage_percent > 70 ) {
			return $this->result(
				'warning',
				5,
				sprintf( 'Peak memory usage at %.1f%% of limit.', $usage_percent ),
				$details,
				[ 'id' => 'increase-memory-limit', 'type' => 'config' ]
			);
		}

		if ( $limit_bytes < $this->to_bytes( '128M' ) ) {
			return $this->result(
				'warning',
				5,
				sprintf( 'PHP memory limit is %s (128M+ recommended).', $memory_limit ),
				$details,
				[ 'id' => 'increase-memory-limit', 'type' => 'config' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( 'Memory: %s used of %s (%.1f%%).', size_format( $peak_usage ), $memory_limit, $usage_percent ),
			$details
		);
	}

	private function to_bytes( string $value ): int {
		$value = trim( $value );
		$last  = strtolower( substr( $value, -1 ) );
		$num   = (int) $value;

		switch ( $last ) {
			case 'g':
				$num *= 1024 * 1024 * 1024;
				break;
			case 'm':
				$num *= 1024 * 1024;
				break;
			case 'k':
				$num *= 1024;
				break;
		}

		return $num;
	}
}
