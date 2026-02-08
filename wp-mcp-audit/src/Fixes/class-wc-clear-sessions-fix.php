<?php
/**
 * WooCommerce Clear Sessions Fix.
 *
 * Clears expired WooCommerce sessions from the database.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Wc_Clear_Sessions_Fix
 */
class Wc_Clear_Sessions_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'wc_clear_sessions';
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
		return 'Clear Expired WooCommerce Sessions';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Removes expired WooCommerce customer sessions from the database to free up space.';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_risk_level(): string {
		return 'low';
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @return bool
	 */
	private function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function preview(): array {
		if ( ! $this->is_woocommerce_active() ) {
			return $this->error( 'WooCommerce is not active on this site.' );
		}

		global $wpdb;

		$sessions_table = $wpdb->prefix . 'woocommerce_sessions';

		// Check if the sessions table exists.
		$table_exists = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s',
				DB_NAME,
				$sessions_table
			)
		);

		if ( ! $table_exists ) {
			return $this->error( 'WooCommerce sessions table does not exist.' );
		}

		$now = time();

		$expired_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$sessions_table}` WHERE session_expiry < %d",
				$now
			)
		);

		$total_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$sessions_table}`" );

		$expired_size = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(LENGTH(session_value)) FROM `{$sessions_table}` WHERE session_expiry < %d",
				$now
			)
		);

		return $this->success(
			sprintf( 'Found %d expired sessions out of %d total.', $expired_count, $total_count ),
			'',
			[
				'expired_count' => $expired_count,
				'total_count'   => $total_count,
				'expired_size'  => size_format( (int) $expired_size ),
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		if ( ! $this->is_woocommerce_active() ) {
			return $this->error( 'WooCommerce is not active on this site.' );
		}

		global $wpdb;

		$sessions_table = $wpdb->prefix . 'woocommerce_sessions';
		$now            = time();

		$expired_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$sessions_table}` WHERE session_expiry < %d",
				$now
			)
		);

		if ( 0 === $expired_count ) {
			return $this->success( 'No expired sessions to clear.', '' );
		}

		$backup_id = $this->create_backup( [
			'expired_count' => $expired_count,
			'action'        => 'clear_expired_sessions',
		] );

		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM `{$sessions_table}` WHERE session_expiry < %d",
				$now
			)
		);

		return $this->success(
			sprintf( 'Cleared %d expired WooCommerce sessions.', $deleted ),
			$backup_id,
			[ 'deleted_count' => $deleted ]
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
			'Session cleanup acknowledged. Expired sessions cannot be restored as they were already invalid.',
			'',
			[ 'note' => 'Expired sessions held no active customer data.' ]
		);
	}
}
