<?php
/**
 * Optimize Tables Fix.
 *
 * Runs OPTIMIZE TABLE on WordPress database tables.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Optimize_Tables_Fix
 */
class Optimize_Tables_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'optimize_tables';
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
		return 'Optimize Database Tables';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Runs OPTIMIZE TABLE on all WordPress database tables to reclaim space and improve performance.';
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

		$tables  = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );
		$wp_tables = [];

		if ( $tables ) {
			foreach ( $tables as $table ) {
				if ( 0 === strpos( $table['Name'], $wpdb->prefix ) ) {
					$wp_tables[] = [
						'name'        => $table['Name'],
						'engine'      => $table['Engine'],
						'rows'        => (int) $table['Rows'],
						'data_size'   => size_format( $table['Data_length'] ),
						'index_size'  => size_format( $table['Index_length'] ),
						'data_free'   => size_format( $table['Data_free'] ),
					];
				}
			}
		}

		return $this->success(
			'Preview: tables that will be optimized.',
			'',
			[
				'table_count' => count( $wp_tables ),
				'tables'      => $wp_tables,
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		global $wpdb;

		$tables = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME LIKE %s',
				DB_NAME,
				$wpdb->prefix . '%'
			)
		);

		if ( empty( $tables ) ) {
			return $this->error( 'No WordPress tables found to optimize.' );
		}

		$backup_id = $this->create_backup( [
			'tables'    => $tables,
			'action'    => 'optimize',
		] );

		$results = [];
		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from information_schema.
			$result = $wpdb->get_results( "OPTIMIZE TABLE `{$table}`", ARRAY_A );
			$results[ $table ] = $result[0]['Msg_text'] ?? 'unknown';
		}

		return $this->success(
			sprintf( 'Optimized %d tables.', count( $tables ) ),
			$backup_id,
			[ 'results' => $results ]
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
			'OPTIMIZE TABLE is a non-destructive operation. No rollback needed.',
			'',
			[ 'note' => 'Table optimization does not alter data, only reclaims free space.' ]
		);
	}
}
