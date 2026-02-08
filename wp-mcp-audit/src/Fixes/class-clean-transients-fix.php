<?php
/**
 * Clean Transients Fix.
 *
 * Deletes expired transients from the options table.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Clean_Transients_Fix
 */
class Clean_Transients_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'clean_transients';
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
		return 'Clean Expired Transients';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Deletes expired transients from the options table to reduce database bloat.';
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
		global $wpdb;

		$time = time();

		$expired_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options}
				WHERE option_name LIKE %s
				AND option_value < %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$time
			)
		);

		$total_transients = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_' ) . '%'
			)
		);

		return $this->success(
			"Found {$expired_count} expired transients out of {$total_transients} total.",
			'',
			[
				'expired_count'    => $expired_count,
				'total_transients' => $total_transients,
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		global $wpdb;

		$time = time();

		// Get expired transient names for backup.
		$expired = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT REPLACE(option_name, '_transient_timeout_', '') FROM {$wpdb->options}
				WHERE option_name LIKE %s
				AND option_value < %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$time
			)
		);

		if ( empty( $expired ) ) {
			return $this->success( 'No expired transients to clean.', '' );
		}

		$backup_id = $this->create_backup( [
			'count'      => count( $expired ),
			'transients' => array_slice( $expired, 0, 100 ), // Store up to 100 names for reference.
		] );

		// Delete the expired transients.
		$deleted = 0;
		foreach ( $expired as $transient ) {
			if ( delete_transient( $transient ) ) {
				++$deleted;
			}
		}

		return $this->success(
			sprintf( 'Cleaned %d expired transients.', $deleted ),
			$backup_id,
			[
				'deleted_count'  => $deleted,
				'original_count' => count( $expired ),
			]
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

		$this->delete_backup( $backup_id );

		return $this->success(
			'Transient cleanup acknowledged. Expired transients cannot be restored as they held ephemeral data.',
			'',
			[ 'note' => 'Transients are temporary cached data and will be regenerated as needed.' ]
		);
	}
}
