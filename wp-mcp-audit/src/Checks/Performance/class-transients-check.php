<?php
/**
 * Transients check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Performance;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Transients_Check
 *
 * Checks for expired and bloated transients.
 */
class Transients_Check extends Abstract_Check {

	public function get_id(): string {
		return 'transients';
	}

	public function get_category(): string {
		return 'Performance';
	}

	public function get_label(): string {
		return 'Transients';
	}

	public function run(): array {
		global $wpdb;

		// Count total transients.
		$total = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->options}
			 WHERE option_name LIKE '_transient_%'
			 AND option_name NOT LIKE '_transient_timeout_%'"
		);

		// Count expired transients.
		$expired = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} a
				 JOIN {$wpdb->options} b
				   ON b.option_name = CONCAT('_transient_timeout_', SUBSTRING(a.option_name, 12))
				 WHERE a.option_name LIKE '_transient_%'
				   AND a.option_name NOT LIKE '_transient_timeout_%'
				   AND b.option_value < %d",
				time()
			)
		);

		// Calculate total size of transients.
		$total_size = (int) $wpdb->get_var(
			"SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options}
			 WHERE option_name LIKE '_transient_%'"
		);

		// Find largest transients.
		$largest = $wpdb->get_results(
			"SELECT option_name, LENGTH(option_value) AS size_bytes
			 FROM {$wpdb->options}
			 WHERE option_name LIKE '_transient_%'
			 AND option_name NOT LIKE '_transient_timeout_%'
			 ORDER BY LENGTH(option_value) DESC
			 LIMIT 10"
		);

		$largest_list = [];
		foreach ( $largest as $t ) {
			$largest_list[] = [
				'name' => str_replace( '_transient_', '', $t->option_name ),
				'size' => size_format( (int) $t->size_bytes ),
			];
		}

		$details = [
			'total_transients' => $total,
			'expired'          => $expired,
			'total_size'       => size_format( $total_size ),
			'total_size_bytes' => $total_size,
			'largest'          => $largest_list,
		];

		if ( $expired > 1000 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d expired transients found. Cleanup recommended.', $expired ),
				$details,
				[ 'id' => 'clean-transients', 'type' => 'automatic' ]
			);
		}

		if ( $total_size > 10 * 1024 * 1024 ) {
			return $this->result(
				'warning',
				5,
				sprintf( 'Transients using %s of storage.', size_format( $total_size ) ),
				$details,
				[ 'id' => 'clean-transients', 'type' => 'automatic' ]
			);
		}

		if ( $expired > 100 ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d expired transients. Minor cleanup recommended.', $expired ),
				$details,
				[ 'id' => 'clean-transients', 'type' => 'automatic' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( '%d transients (%s total).', $total, size_format( $total_size ) ),
			$details
		);
	}
}
