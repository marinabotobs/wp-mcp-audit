<?php
/**
 * Delete Orphaned Tables Fix.
 *
 * Detects and deletes database tables that no longer belong to any active plugin.
 * Requires explicit confirmation.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Delete_Orphaned_Tables_Fix
 */
class Delete_Orphaned_Tables_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'delete_orphaned_tables';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_type(): string {
		return 'risky';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return 'Delete Orphaned Database Tables';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Identifies and deletes database tables left behind by uninstalled plugins. Requires explicit confirmation. Backs up table structure for reference.';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_risk_level(): string {
		return 'high';
	}

	/**
	 * {@inheritDoc}
	 */
	public function preview(): array {
		$orphaned = $this->find_orphaned_tables();

		return $this->success(
			sprintf( 'Found %d potentially orphaned tables.', count( $orphaned ) ),
			'',
			[
				'orphaned_tables' => $orphaned,
				'warning'         => 'Review each table carefully. Some may still be in use by custom code.',
				'requires'        => 'Pass confirm => true to apply.',
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		if ( empty( $params['confirm'] ) || true !== $params['confirm'] ) {
			return $this->error(
				'This is a risky operation. You must pass confirm => true to proceed.',
				[ 'hint' => 'Run preview() first to see what will be deleted.' ]
			);
		}

		$orphaned = $this->find_orphaned_tables();

		if ( empty( $orphaned ) ) {
			return $this->success( 'No orphaned tables found.' );
		}

		// Allow filtering specific tables.
		if ( ! empty( $params['tables'] ) ) {
			$allowed = (array) $params['tables'];
			$orphaned = array_filter(
				$orphaned,
				fn( $t ) => in_array( $t['name'], $allowed, true )
			);
		}

		// Backup table structures (CREATE TABLE statements).
		$backup_data = $this->backup_table_structures( $orphaned );

		$backup_id = $this->create_backup( [
			'tables'              => $backup_data,
			'action'              => 'delete_orphaned_tables',
		] );

		global $wpdb;

		$deleted = [];
		$errors  = [];

		foreach ( $orphaned as $table ) {
			$table_name = $table['name'];
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from SHOW TABLES.
			$result = $wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" );
			if ( false === $result ) {
				$errors[] = [
					'table' => $table_name,
					'error' => $wpdb->last_error,
				];
			} else {
				$deleted[] = $table_name;
			}
		}

		$message = sprintf( 'Dropped %d orphaned tables.', count( $deleted ) );
		if ( ! empty( $errors ) ) {
			$message .= sprintf( ' %d tables could not be dropped.', count( $errors ) );
		}

		return $this->success(
			$message,
			$backup_id,
			[
				'deleted' => $deleted,
				'errors'  => $errors,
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

		$tables = $backup['data']['tables'] ?? [];
		$this->delete_backup( $backup_id );

		$recreate_info = [];
		foreach ( $tables as $table_data ) {
			$recreate_info[] = [
				'table'            => $table_data['name'],
				'create_statement' => $table_data['create_sql'],
			];
		}

		return $this->error(
			'Table data has been permanently deleted. Only table structures were backed up.',
			[
				'note'             => 'You can recreate the table structures using the SQL below, but data cannot be restored.',
				'table_structures' => $recreate_info,
			]
		);
	}

	/**
	 * Find tables that don't belong to core WordPress or any known active plugin.
	 *
	 * @return array
	 */
	private function find_orphaned_tables(): array {
		global $wpdb;

		// Get all tables with the WP prefix.
		$all_tables = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME LIKE %s',
				DB_NAME,
				$wpdb->prefix . '%'
			)
		);

		// WordPress core tables.
		$core_tables = [
			$wpdb->prefix . 'commentmeta',
			$wpdb->prefix . 'comments',
			$wpdb->prefix . 'links',
			$wpdb->prefix . 'options',
			$wpdb->prefix . 'postmeta',
			$wpdb->prefix . 'posts',
			$wpdb->prefix . 'term_relationships',
			$wpdb->prefix . 'term_taxonomy',
			$wpdb->prefix . 'termmeta',
			$wpdb->prefix . 'terms',
			$wpdb->prefix . 'usermeta',
			$wpdb->prefix . 'users',
		];

		// Multisite core tables (if applicable).
		if ( is_multisite() ) {
			$core_tables = array_merge( $core_tables, [
				$wpdb->prefix . 'blogs',
				$wpdb->prefix . 'blogmeta',
				$wpdb->prefix . 'site',
				$wpdb->prefix . 'sitemeta',
				$wpdb->prefix . 'registration_log',
				$wpdb->prefix . 'signups',
			] );
		}

		// Known plugin table prefixes for active plugins.
		$known_prefixes = $this->get_known_plugin_table_prefixes();

		$orphaned = [];
		foreach ( $all_tables as $table ) {
			if ( in_array( $table, $core_tables, true ) ) {
				continue;
			}

			$is_known = false;
			foreach ( $known_prefixes as $prefix ) {
				if ( 0 === strpos( $table, $wpdb->prefix . $prefix ) ) {
					$is_known = true;
					break;
				}
			}

			if ( ! $is_known ) {
				$row_count = (int) $wpdb->get_var(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					"SELECT COUNT(*) FROM `{$table}`"
				);

				$table_status = $wpdb->get_row(
					$wpdb->prepare(
						'SELECT Data_length, Index_length FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s',
						DB_NAME,
						$table
					)
				);

				$orphaned[] = [
					'name'  => $table,
					'rows'  => $row_count,
					'size'  => size_format( ( $table_status->Data_length ?? 0 ) + ( $table_status->Index_length ?? 0 ) ),
				];
			}
		}

		return $orphaned;
	}

	/**
	 * Get table prefixes used by known active plugins.
	 *
	 * @return array
	 */
	private function get_known_plugin_table_prefixes(): array {
		$prefixes = [];

		$active_plugins = get_option( 'active_plugins', [] );

		// Map common plugin slugs to their table prefixes.
		$plugin_table_map = [
			'woocommerce'                 => [ 'woocommerce_', 'wc_' ],
			'yoast'                       => [ 'yoast_' ],
			'wp-seo'                      => [ 'yoast_' ],
			'redirection'                 => [ 'redirection_' ],
			'tablepress'                  => [ 'tablepress' ],
			'wordfence'                   => [ 'wfblockediplog', 'wfblocks', 'wfconfig', 'wfcrawlers', 'wffilechanges', 'wffilemods', 'wfhits', 'wfhoover', 'wfissues', 'wfknownfilelist', 'wflivetraffichuman', 'wflocs', 'wflogins', 'wfls_', 'wfnotifications', 'wfpendingissues', 'wfreversecache', 'wfsnipcache', 'wfstatus', 'wftrafficrates' ],
			'wpforms'                     => [ 'wpforms_' ],
			'actionscheduler'             => [ 'actionscheduler_' ],
			'mailchimp-for-woocommerce'   => [ 'mailchimp_' ],
		];

		foreach ( $active_plugins as $plugin_file ) {
			$slug = dirname( $plugin_file );
			foreach ( $plugin_table_map as $key => $table_prefixes ) {
				if ( false !== strpos( $slug, $key ) ) {
					$prefixes = array_merge( $prefixes, $table_prefixes );
				}
			}
		}

		return array_unique( $prefixes );
	}

	/**
	 * Backup the CREATE TABLE statements for orphaned tables.
	 *
	 * @param array $tables Orphaned table info.
	 *
	 * @return array
	 */
	private function backup_table_structures( array $tables ): array {
		global $wpdb;

		$backup = [];
		foreach ( $tables as $table ) {
			$create_sql = $wpdb->get_row(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SHOW CREATE TABLE `{$table['name']}`",
				ARRAY_N
			);

			$backup[] = [
				'name'       => $table['name'],
				'create_sql' => $create_sql[1] ?? '',
				'row_count'  => $table['rows'],
			];
		}

		return $backup;
	}
}
