<?php
/**
 * WooCommerce scheduler check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Scheduler_Check
 *
 * Checks Action Scheduler health.
 */
class Scheduler_Check extends Abstract_Check {

	public function get_id(): string {
		return 'scheduler';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'Action Scheduler';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( 'info', 1, 'WooCommerce is not installed.', [ 'installed' => false ] );
		}

		if ( ! class_exists( 'ActionScheduler_Store' ) ) {
			return $this->result(
				'warning',
				5,
				'Action Scheduler is not available.',
				[ 'available' => false ]
			);
		}

		global $wpdb;
		$table = $wpdb->prefix . 'actionscheduler_actions';

		$stats = $wpdb->get_results(
			"SELECT status, COUNT(*) AS count
			 FROM {$table}
			 GROUP BY status"
		);

		$status_counts = [];
		foreach ( $stats as $row ) {
			$status_counts[ $row->status ] = (int) $row->count;
		}

		$pending  = $status_counts['pending'] ?? 0;
		$failed   = $status_counts['failed'] ?? 0;
		$complete = $status_counts['complete'] ?? 0;

		// Check for old completed actions.
		$old_complete = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table}
				 WHERE status = 'complete'
				 AND scheduled_date_gmt < %s",
				gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) )
			)
		);

		$details = [
			'status_counts'     => $status_counts,
			'pending'           => $pending,
			'failed'            => $failed,
			'complete'          => $complete,
			'old_complete'      => $old_complete,
		];

		if ( $failed > 100 ) {
			return $this->result(
				'critical',
				8,
				sprintf( '%d failed scheduled actions. Background processing is broken.', $failed ),
				$details,
				[ 'id' => 'fix-action-scheduler', 'type' => 'manual' ]
			);
		}

		if ( $pending > 1000 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d pending scheduled actions. Queue may be stuck.', $pending ),
				$details,
				[ 'id' => 'fix-action-scheduler', 'type' => 'manual' ]
			);
		}

		if ( $old_complete > 10000 ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d old completed actions. Consider cleanup.', $old_complete ),
				$details,
				[ 'id' => 'clean-action-scheduler', 'type' => 'automatic' ]
			);
		}

		return $this->result( 'good', 1, 'Action Scheduler is healthy.', $details );
	}
}
