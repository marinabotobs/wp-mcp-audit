<?php
/**
 * WP-Cron health check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Core;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Cron_Check
 *
 * Verifies wp-cron health and detects stuck or overdue events.
 */
class Cron_Check extends Abstract_Check {

	public function get_id(): string {
		return 'cron';
	}

	public function get_category(): string {
		return 'Core';
	}

	public function get_label(): string {
		return 'WP-Cron Health';
	}

	public function run(): array {
		$cron_disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$cron_events   = _get_cron_array();

		if ( ! is_array( $cron_events ) ) {
			return $this->result(
				'critical',
				8,
				'WP-Cron array is invalid or empty.',
				[ 'disabled' => $cron_disabled ]
			);
		}

		$now         = time();
		$overdue     = 0;
		$total       = 0;
		$overdue_max = 0;

		foreach ( $cron_events as $timestamp => $hooks ) {
			if ( ! is_array( $hooks ) ) {
				continue;
			}
			foreach ( $hooks as $hook => $events ) {
				$total += count( $events );
				if ( $timestamp < $now ) {
					$overdue++;
					$overdue_max = max( $overdue_max, $now - $timestamp );
				}
			}
		}

		$details = [
			'disabled'          => $cron_disabled,
			'total_events'      => $total,
			'overdue_events'    => $overdue,
			'max_overdue_secs'  => $overdue_max,
		];

		if ( $cron_disabled && $overdue > 5 ) {
			return $this->result(
				'critical',
				8,
				sprintf( 'WP-Cron is disabled and %d events are overdue (max %d seconds).', $overdue, $overdue_max ),
				$details,
				[ 'id' => 'fix-cron', 'type' => 'manual' ]
			);
		}

		if ( $overdue > 10 || $overdue_max > 3600 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d cron event(s) overdue. Possible cron issue.', $overdue ),
				$details,
				[ 'id' => 'fix-cron', 'type' => 'manual' ]
			);
		}

		if ( $cron_disabled ) {
			return $this->result(
				'info',
				3,
				'WP-Cron is disabled. Ensure a system cron is configured.',
				$details
			);
		}

		return $this->result( 'good', 1, 'WP-Cron is healthy.', $details );
	}
}
