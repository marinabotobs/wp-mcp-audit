<?php
/**
 * Audit Logger.
 *
 * Logs all REST API access to a custom database table.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class Audit_Logger
 */
class Audit_Logger {

	/**
	 * Cron hook name.
	 *
	 * @var string
	 */
	const CRON_HOOK = 'wp_mcp_audit_log_cleanup';

	/**
	 * Default retention in days.
	 *
	 * @var int
	 */
	const DEFAULT_RETENTION_DAYS = 30;

	/**
	 * Get the audit log table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'mcp_audit_api_log';
	}

	/**
	 * Create the audit log table. Called on plugin activation.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			timestamp datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			api_key_label varchar(255) DEFAULT NULL,
			endpoint varchar(255) NOT NULL,
			method varchar(10) NOT NULL,
			ip_address varchar(45) NOT NULL,
			request_params text,
			response_status int(5) unsigned NOT NULL DEFAULT 0,
			response_summary text,
			PRIMARY KEY  (id),
			KEY timestamp (timestamp),
			KEY user_id (user_id),
			KEY endpoint (endpoint(191))
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Log an API access entry.
	 *
	 * @param array $data {
	 *     Log entry data.
	 *
	 *     @type int    $user_id          WordPress user ID.
	 *     @type string $api_key_label    Label of the API key used, if any.
	 *     @type string $endpoint         REST route.
	 *     @type string $method           HTTP method.
	 *     @type string $ip_address       Client IP address.
	 *     @type array  $request_params   Request parameters.
	 *     @type int    $response_status  HTTP response status code.
	 *     @type string $response_summary Brief response summary.
	 * }
	 *
	 * @return int|false Inserted row ID or false on failure.
	 */
	public function log( array $data ) {
		global $wpdb;

		$result = $wpdb->insert(
			self::table_name(),
			[
				'timestamp'        => current_time( 'mysql', true ),
				'user_id'          => $data['user_id'] ?? get_current_user_id(),
				'api_key_label'    => $data['api_key_label'] ?? null,
				'endpoint'         => $data['endpoint'] ?? '',
				'method'           => $data['method'] ?? 'GET',
				'ip_address'       => $data['ip_address'] ?? self::get_client_ip(),
				'request_params'   => isset( $data['request_params'] ) ? wp_json_encode( $data['request_params'] ) : null,
				'response_status'  => $data['response_status'] ?? 0,
				'response_summary' => $data['response_summary'] ?? null,
			],
			[ '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ]
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return false !== $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Query log entries with filters and pagination.
	 *
	 * @param array $filters {
	 *     Optional filters.
	 *
	 *     @type string $date_from  Start date (Y-m-d H:i:s).
	 *     @type string $date_to    End date (Y-m-d H:i:s).
	 *     @type int    $user_id    Filter by user.
	 *     @type string $endpoint   Filter by endpoint (partial match).
	 *     @type string $method     Filter by HTTP method.
	 *     @type int    $per_page   Results per page (default 20).
	 *     @type int    $page       Page number (default 1).
	 *     @type string $orderby    Column to order by (default 'timestamp').
	 *     @type string $order      ASC or DESC (default 'DESC').
	 * }
	 *
	 * @return array{items: array, total: int, page: int, per_page: int, total_pages: int}
	 */
	public function get_logs( array $filters = [] ): array {
		global $wpdb;

		$table    = self::table_name();
		$where    = [];
		$values   = [];
		$per_page = max( 1, min( 100, (int) ( $filters['per_page'] ?? 20 ) ) );
		$page     = max( 1, (int) ( $filters['page'] ?? 1 ) );
		$offset   = ( $page - 1 ) * $per_page;

		if ( ! empty( $filters['date_from'] ) ) {
			$where[]  = 'timestamp >= %s';
			$values[] = $filters['date_from'];
		}
		if ( ! empty( $filters['date_to'] ) ) {
			$where[]  = 'timestamp <= %s';
			$values[] = $filters['date_to'];
		}
		if ( isset( $filters['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$values[] = (int) $filters['user_id'];
		}
		if ( ! empty( $filters['endpoint'] ) ) {
			$where[]  = 'endpoint LIKE %s';
			$values[] = '%' . $wpdb->esc_like( $filters['endpoint'] ) . '%';
		}
		if ( ! empty( $filters['method'] ) ) {
			$where[]  = 'method = %s';
			$values[] = strtoupper( $filters['method'] );
		}

		$where_clause = '';
		if ( ! empty( $where ) ) {
			$where_clause = 'WHERE ' . implode( ' AND ', $where );
		}

		$allowed_order = [ 'ASC', 'DESC' ];
		$order         = isset( $filters['order'] ) && in_array( strtoupper( $filters['order'] ), $allowed_order, true )
			? strtoupper( $filters['order'] )
			: 'DESC';

		$allowed_columns = [ 'id', 'timestamp', 'user_id', 'endpoint', 'method', 'response_status' ];
		$orderby         = isset( $filters['orderby'] ) && in_array( $filters['orderby'], $allowed_columns, true )
			? $filters['orderby']
			: 'timestamp';

		// Count total.
		$count_sql = "SELECT COUNT(*) FROM {$table} {$where_clause}";
		if ( ! empty( $values ) ) {
			$count_sql = $wpdb->prepare( $count_sql, $values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$total = (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		// Fetch rows.
		$query = "SELECT * FROM {$table} {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$query_values = array_merge( $values, [ $per_page, $offset ] );
		$items = $wpdb->get_results(
			$wpdb->prepare( $query, $query_values ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			ARRAY_A
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return [
			'items'       => $items ?: [],
			'total'       => $total,
			'page'        => $page,
			'per_page'    => $per_page,
			'total_pages' => (int) ceil( $total / $per_page ),
		];
	}

	/**
	 * Delete log entries older than the given number of days.
	 *
	 * @param int $days Number of days to retain.
	 *
	 * @return int Number of rows deleted.
	 */
	public function cleanup( int $days = self::DEFAULT_RETENTION_DAYS ): int {
		global $wpdb;

		$table    = self::table_name();
		$cutoff   = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
		$deleted  = $wpdb->query(
			$wpdb->prepare( "DELETE FROM {$table} WHERE timestamp < %s", $cutoff ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return (int) $deleted;
	}

	/**
	 * Schedule the daily cleanup cron job.
	 */
	public static function schedule_cleanup(): void {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Unschedule the cleanup cron job.
	 */
	public static function unschedule_cleanup(): void {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
	}

	/**
	 * Cron callback: run cleanup with configured retention.
	 */
	public static function cron_cleanup(): void {
		$settings = get_option( 'wp_mcp_audit_settings', [] );
		$days     = ! empty( $settings['log_retention_days'] ) ? (int) $settings['log_retention_days'] : self::DEFAULT_RETENTION_DAYS;

		$logger = new self();
		$logger->cleanup( $days );
	}

	/**
	 * Get the client IP address.
	 *
	 * @return string
	 */
	private static function get_client_ip(): string {
		$ip = '';

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return $ip;
	}
}
