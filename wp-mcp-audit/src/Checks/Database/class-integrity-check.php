<?php
/**
 * Database integrity check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Database;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Integrity_Check
 *
 * Checks database table structure integrity.
 */
class Integrity_Check extends Abstract_Check {

	public function get_id(): string {
		return 'integrity';
	}

	public function get_category(): string {
		return 'Database';
	}

	public function get_label(): string {
		return 'Database Integrity';
	}

	public function run(): array {
		global $wpdb;

		$core_tables = [
			$wpdb->posts,
			$wpdb->postmeta,
			$wpdb->comments,
			$wpdb->commentmeta,
			$wpdb->terms,
			$wpdb->term_taxonomy,
			$wpdb->term_relationships,
			$wpdb->options,
			$wpdb->users,
			$wpdb->usermeta,
			$wpdb->links,
		];

		$missing  = [];
		$damaged  = [];
		$checked  = 0;

		foreach ( $core_tables as $table ) {
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			if ( ! $exists ) {
				$missing[] = $table;
				continue;
			}

			$checked++;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$result = $wpdb->get_row( "CHECK TABLE `{$table}` FAST" );
			if ( $result && isset( $result->Msg_type ) && 'error' === strtolower( $result->Msg_type ) ) {
				$damaged[] = [
					'table'   => $table,
					'message' => $result->Msg_text ?? 'Unknown error',
				];
			}
		}

		$details = [
			'tables_checked' => $checked,
			'missing_tables' => $missing,
			'damaged_tables' => $damaged,
		];

		if ( ! empty( $missing ) ) {
			return $this->result(
				'critical',
				10,
				sprintf( '%d core table(s) missing: %s', count( $missing ), implode( ', ', $missing ) ),
				$details,
				[ 'id' => 'repair-database', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $damaged ) ) {
			return $this->result(
				'critical',
				9,
				sprintf( '%d table(s) report errors.', count( $damaged ) ),
				$details,
				[ 'id' => 'repair-database', 'type' => 'automatic' ]
			);
		}

		return $this->result( 'good', 1, 'All core database tables are intact.', $details );
	}
}
