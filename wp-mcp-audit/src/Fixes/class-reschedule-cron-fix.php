<?php
/**
 * Reschedule Cron Fix.
 *
 * Fixes stuck cron events and reschedules overdue ones.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Reschedule_Cron_Fix
 */
class Reschedule_Cron_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'reschedule_cron';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_type(): string {
		return 'auto';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return 'Reschedule Cron Events';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Identifies and reschedules overdue or stuck WP-Cron events.';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_risk_level(): string {
		return 'low';
	}

	/**
	 * {@inheritDoc}
	 */
	public function preview(): array {
		$crons   = _get_cron_array();
		$now     = time();
		$overdue = [];

		if ( is_array( $crons ) ) {
			foreach ( $crons as $timestamp => $hooks ) {
				if ( $timestamp > $now ) {
					continue;
				}

				$delay_minutes = round( ( $now - $timestamp ) / 60 );
				// Consider events overdue if more than 10 minutes late.
				if ( $delay_minutes < 10 ) {
					continue;
				}

				foreach ( $hooks as $hook => $events ) {
					foreach ( $events as $key => $event ) {
						$overdue[] = [
							'hook'          => $hook,
							'scheduled_at'  => gmdate( 'c', $timestamp ),
							'delay_minutes' => $delay_minutes,
							'schedule'      => $event['schedule'] ?? 'single',
							'interval'      => $event['interval'] ?? null,
						];
					}
				}
			}
		}

		return $this->success(
			sprintf( 'Found %d overdue cron events.', count( $overdue ) ),
			'',
			[
				'overdue_count' => count( $overdue ),
				'events'        => $overdue,
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		$crons = _get_cron_array();
		$now   = time();

		if ( ! is_array( $crons ) ) {
			return $this->error( 'Unable to read cron array.' );
		}

		$backup_id = $this->create_backup( [ 'cron_array' => $crons ] );

		$rescheduled = [];

		foreach ( $crons as $timestamp => $hooks ) {
			if ( $timestamp > $now ) {
				continue;
			}

			$delay_minutes = round( ( $now - $timestamp ) / 60 );
			if ( $delay_minutes < 10 ) {
				continue;
			}

			foreach ( $hooks as $hook => $events ) {
				foreach ( $events as $key => $event ) {
					$args = $event['args'] ?? [];

					// Unschedule the stuck event.
					wp_unschedule_event( $timestamp, $hook, $args );

					// Reschedule if it has a recurring schedule.
					if ( ! empty( $event['schedule'] ) && 'single' !== $event['schedule'] ) {
						wp_schedule_event( $now, $event['schedule'], $hook, $args );
						$rescheduled[] = [
							'hook'         => $hook,
							'new_schedule' => $event['schedule'],
							'action'       => 'rescheduled',
						];
					} else {
						// Re-fire single events now.
						wp_schedule_single_event( $now + 60, $hook, $args );
						$rescheduled[] = [
							'hook'   => $hook,
							'action' => 'rescheduled_single',
						];
					}
				}
			}
		}

		// Spawn cron to process newly scheduled events.
		spawn_cron();

		return $this->success(
			sprintf( 'Rescheduled %d overdue cron events.', count( $rescheduled ) ),
			$backup_id,
			[ 'events' => $rescheduled ]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function rollback( string $backup_id ): array {
		$backup = $this->get_backup( $backup_id );
		if ( ! $backup ) {
			return $this->error( 'Backup not found or expired.' );
		}

		// Restore the original cron array.
		_set_cron_array( $backup['data']['cron_array'] );
		$this->delete_backup( $backup_id );

		return $this->success(
			'Cron schedule restored to previous state.',
			'',
			[ 'note' => 'Original cron schedule has been restored.' ]
		);
	}
}
