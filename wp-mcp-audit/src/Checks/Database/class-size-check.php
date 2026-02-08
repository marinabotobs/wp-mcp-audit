<?php
/**
 * Database size check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Database;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Size_Check
 *
 * Checks database and table sizes and identifies bloat.
 */
class Size_Check extends Abstract_Check {

	public function get_id(): string {
		return 'size';
	}

	public function get_category(): string {
		return 'Database';
	}

	public function get_label(): string {
		return 'Database Size';
	}

	public function run(): array {
		global $wpdb;

		$tables = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT table_name AS `table`,
				        ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb,
				        table_rows AS row_count
				 FROM information_schema.TABLES
				 WHERE table_schema = %s
				 ORDER BY (data_length + index_length) DESC",
				DB_NAME
			)
		);

		$total_mb     = 0;
		$large_tables = [];
		$table_list   = [];

		foreach ( $tables as $table ) {
			$size_mb   = (float) $table->size_mb;
			$total_mb += $size_mb;
			$table_list[] = [
				'table'     => $table->table,
				'size_mb'   => $size_mb,
				'row_count' => (int) $table->row_count,
			];
			if ( $size_mb > 100 ) {
				$large_tables[] = $table->table . ' (' . $size_mb . ' MB)';
			}
		}

		$details = [
			'total_size_mb' => round( $total_mb, 2 ),
			'table_count'   => count( $tables ),
			'large_tables'  => $large_tables,
			'top_tables'    => array_slice( $table_list, 0, 10 ),
		];

		if ( $total_mb > 2000 ) {
			return $this->result(
				'warning',
				7,
				sprintf( 'Database is %.0f MB. Consider optimization.', $total_mb ),
				$details,
				[ 'id' => 'optimize-database', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $large_tables ) ) {
			return $this->result(
				'info',
				4,
				sprintf( '%d large table(s) detected (>100 MB).', count( $large_tables ) ),
				$details,
				[ 'id' => 'optimize-database', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, sprintf( 'Database size is %.0f MB.', $total_mb ), $details );
	}
}
