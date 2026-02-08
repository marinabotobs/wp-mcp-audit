<?php
/**
 * Database queries check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Performance;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Queries_Check
 *
 * Checks for slow or excessive database queries.
 */
class Queries_Check extends Abstract_Check {

	public function get_id(): string {
		return 'queries';
	}

	public function get_category(): string {
		return 'Performance';
	}

	public function get_label(): string {
		return 'Database Queries';
	}

	public function run(): array {
		global $wpdb;

		$savequeries = defined( 'SAVEQUERIES' ) && SAVEQUERIES;

		if ( ! $savequeries || empty( $wpdb->queries ) ) {
			// Can't analyze individual queries; check total instead.
			$total_queries = get_num_queries();

			$details = [
				'savequeries'   => false,
				'total_queries' => $total_queries,
			];

			if ( $total_queries > 200 ) {
				return $this->result(
					'warning',
					6,
					sprintf( '%d database queries on this page load. Excessive queries degrade performance.', $total_queries ),
					$details,
					[ 'id' => 'reduce-queries', 'type' => 'manual' ]
				);
			}

			if ( $total_queries > 100 ) {
				return $this->result(
					'info',
					3,
					sprintf( '%d database queries on this page load.', $total_queries ),
					$details
				);
			}

			return $this->result( 'good', 1, sprintf( '%d database queries. Acceptable.', $total_queries ), $details );
		}

		// Analyze saved queries.
		$total          = count( $wpdb->queries );
		$slow_threshold = 0.05; // 50ms
		$slow_queries   = [];
		$total_time     = 0;

		foreach ( $wpdb->queries as $query_info ) {
			$sql  = $query_info[0] ?? '';
			$time = $query_info[1] ?? 0;
			$total_time += $time;

			if ( $time > $slow_threshold ) {
				$slow_queries[] = [
					'sql'  => substr( $sql, 0, 200 ),
					'time' => round( $time * 1000, 2 ) . 'ms',
				];
			}
		}

		$details = [
			'savequeries'     => true,
			'total_queries'   => $total,
			'total_time_ms'   => round( $total_time * 1000, 2 ),
			'slow_count'      => count( $slow_queries ),
			'slow_queries'    => array_slice( $slow_queries, 0, 10 ),
		];

		if ( count( $slow_queries ) > 10 || $total_time > 2 ) {
			return $this->result(
				'critical',
				8,
				sprintf( '%d slow queries detected (total: %.0fms).', count( $slow_queries ), $total_time * 1000 ),
				$details,
				[ 'id' => 'optimize-queries', 'type' => 'manual' ]
			);
		}

		if ( $total > 200 || count( $slow_queries ) > 3 ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d queries (%d slow) totaling %.0fms.', $total, count( $slow_queries ), $total_time * 1000 ),
				$details,
				[ 'id' => 'optimize-queries', 'type' => 'manual' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( '%d queries in %.0fms.', $total, $total_time * 1000 ),
			$details
		);
	}
}
