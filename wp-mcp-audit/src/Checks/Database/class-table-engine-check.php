<?php
/**
 * Table engine check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Database;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Table_Engine_Check
 *
 * Verifies InnoDB vs MyISAM usage across WordPress tables.
 */
class Table_Engine_Check extends Abstract_Check {

	public function get_id(): string {
		return 'table-engine';
	}

	public function get_category(): string {
		return 'Database';
	}

	public function get_label(): string {
		return 'Table Engine';
	}

	public function run(): array {
		global $wpdb;

		$tables = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT table_name AS `table`, engine
				 FROM information_schema.TABLES
				 WHERE table_schema = %s AND table_name LIKE %s",
				DB_NAME,
				$wpdb->esc_like( $wpdb->prefix ) . '%'
			)
		);

		$engines     = [];
		$non_innodb  = [];

		foreach ( $tables as $table ) {
			$engine = strtolower( $table->engine ?? '' );
			$engines[ $engine ] = ( $engines[ $engine ] ?? 0 ) + 1;

			if ( 'innodb' !== $engine ) {
				$non_innodb[] = [
					'table'  => $table->table,
					'engine' => $table->engine,
				];
			}
		}

		$details = [
			'table_count'   => count( $tables ),
			'engines'       => $engines,
			'non_innodb'    => $non_innodb,
		];

		if ( count( $non_innodb ) > 5 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d table(s) not using InnoDB. Performance and crash recovery may be impacted.', count( $non_innodb ) ),
				$details,
				[ 'id' => 'convert-table-engine', 'type' => 'automatic' ]
			);
		}

		if ( ! empty( $non_innodb ) ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d table(s) using non-InnoDB engine.', count( $non_innodb ) ),
				$details,
				[ 'id' => 'convert-table-engine', 'type' => 'automatic' ]
			);
		}

		return $this->result( 'good', 1, 'All WordPress tables use InnoDB.', $details );
	}
}
