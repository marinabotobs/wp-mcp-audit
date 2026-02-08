<?php
/**
 * Database REST Controller.
 *
 * Provides safe read-only query access and common database operations
 * for remote debugging and auditing.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Api;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;

/**
 * Class Database_Controller
 */
class Database_Controller extends Rest_Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'database';

	/**
	 * Maximum rows per query result.
	 *
	 * @var int
	 */
	private const MAX_ROWS = 500;

	/**
	 * Maximum query execution time in seconds.
	 *
	 * @var int
	 */
	private const MAX_QUERY_TIME = 10;

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// POST /database/query - Run a read-only SQL query (SELECT only).
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/query',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'run_query' ],
				'permission_callback' => [ $this, 'manage_permission' ],
				'args'                => [
					'sql' => [
						'required' => true,
						'type'     => 'string',
					],
				],
			]
		);

		// GET /database/tables - List all database tables with sizes.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/tables',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'list_tables' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// GET /database/tables/{table}/schema - Show table structure.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/tables/(?P<table>[a-zA-Z0-9_]+)/schema',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'table_schema' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'table' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
				],
			]
		);

		// GET /database/tables/{table}/sample - Preview rows from a table.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/tables/(?P<table>[a-zA-Z0-9_]+)/sample',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'table_sample' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'table' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
					'limit' => [
						'type'    => 'integer',
						'default' => 20,
					],
				],
			]
		);

		// POST /database/options/get - Read one or more WP options.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/options/get',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'get_options' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'names' => [
						'required' => true,
						'type'     => 'array',
						'items'    => [ 'type' => 'string' ],
					],
				],
			]
		);

		// POST /database/options/search - Search options by name pattern.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/options/search',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'search_options' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'pattern' => [
						'required' => true,
						'type'     => 'string',
					],
					'limit' => [
						'type'    => 'integer',
						'default' => 50,
					],
				],
			]
		);

		// POST /database/execute - Run a write SQL query (INSERT/UPDATE/DELETE).
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/execute',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'execute_query' ],
				'permission_callback' => [ $this, 'fix_risky_permission' ],
				'args'                => [
					'sql' => [
						'required' => true,
						'type'     => 'string',
					],
					'confirm' => [
						'type'    => 'boolean',
						'default' => false,
					],
				],
			]
		);
	}

	/**
	 * Run a read-only SQL query (SELECT / SHOW / DESCRIBE / EXPLAIN only).
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function run_query( WP_REST_Request $request ) {
		global $wpdb;

		$sql = trim( $request->get_param( 'sql' ) );

		// Only allow read-only statements.
		$allowed_starts = [ 'SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN' ];
		$first_word     = strtoupper( strtok( $sql, " \t\n\r" ) );

		if ( ! in_array( $first_word, $allowed_starts, true ) ) {
			return $this->error(
				'read_only',
				'Only SELECT, SHOW, DESCRIBE, and EXPLAIN queries are allowed. Use /database/execute for write operations.',
				403
			);
		}

		// Block subquery attacks in comments or string literals that contain write ops.
		$upper = strtoupper( $sql );
		$forbidden = [ 'INSERT ', 'UPDATE ', 'DELETE ', 'DROP ', 'ALTER ', 'TRUNCATE ', 'CREATE ', 'RENAME ', 'GRANT ', 'REVOKE ' ];
		foreach ( $forbidden as $word ) {
			if ( strpos( $upper, $word ) !== false ) {
				return $this->error(
					'forbidden_keyword',
					"Query contains forbidden keyword: " . trim( $word ),
					403
				);
			}
		}

		// Add LIMIT if not present.
		if ( 'SELECT' === $first_word && stripos( $sql, 'LIMIT' ) === false ) {
			$sql = rtrim( $sql, '; ' ) . ' LIMIT ' . self::MAX_ROWS;
		}

		$start   = microtime( true );
		$results = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$elapsed = round( microtime( true ) - $start, 4 );

		if ( $wpdb->last_error ) {
			return $this->error( 'query_error', $wpdb->last_error, 400 );
		}

		return $this->success( [
			'rows'         => $results,
			'row_count'    => count( $results ),
			'elapsed_sec'  => $elapsed,
			'query'        => $sql,
		] );
	}

	/**
	 * Execute a write SQL query (INSERT / UPDATE / DELETE).
	 * Requires confirm=true and fix_risky permission.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function execute_query( WP_REST_Request $request ) {
		global $wpdb;

		$sql     = trim( $request->get_param( 'sql' ) );
		$confirm = (bool) $request->get_param( 'confirm' );

		// Block truly destructive DDL.
		$upper      = strtoupper( $sql );
		$first_word = strtoupper( strtok( $sql, " \t\n\r" ) );
		$blocked    = [ 'DROP', 'TRUNCATE', 'ALTER', 'CREATE', 'RENAME', 'GRANT', 'REVOKE' ];

		if ( in_array( $first_word, $blocked, true ) ) {
			return $this->error(
				'blocked_operation',
				"DDL operations ({$first_word}) are blocked for safety. Use phpMyAdmin or WP-CLI for schema changes.",
				403
			);
		}

		$allowed_write = [ 'INSERT', 'UPDATE', 'DELETE', 'REPLACE' ];
		if ( ! in_array( $first_word, $allowed_write, true ) ) {
			return $this->error(
				'invalid_query',
				'Only INSERT, UPDATE, DELETE, and REPLACE queries are allowed. Use /database/query for reads.',
				403
			);
		}

		if ( ! $confirm ) {
			return $this->error(
				'confirmation_required',
				'Write queries require confirm=true. This is a destructive operation - review the query carefully.',
				400
			);
		}

		$start   = microtime( true );
		$result  = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$elapsed = round( microtime( true ) - $start, 4 );

		if ( false === $result ) {
			return $this->error( 'query_error', $wpdb->last_error, 400 );
		}

		return $this->success( [
			'affected_rows' => $result,
			'elapsed_sec'   => $elapsed,
			'query'         => $sql,
		] );
	}

	/**
	 * List all database tables with sizes and row counts.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function list_tables( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$tables = $wpdb->get_results(
			"SELECT
				TABLE_NAME as table_name,
				ENGINE as engine,
				TABLE_ROWS as row_count,
				ROUND(DATA_LENGTH / 1024 / 1024, 2) as data_mb,
				ROUND(INDEX_LENGTH / 1024 / 1024, 2) as index_mb,
				ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as total_mb,
				TABLE_COLLATION as collation
			FROM information_schema.TABLES
			WHERE TABLE_SCHEMA = DATABASE()
			ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC",
			ARRAY_A
		);

		$wp_prefix = $wpdb->prefix;
		$total_mb  = 0;

		foreach ( $tables as &$table ) {
			$table['is_wordpress'] = strpos( $table['table_name'], $wp_prefix ) === 0;
			$total_mb             += (float) $table['total_mb'];
		}
		unset( $table );

		return $this->success( [
			'database'    => $wpdb->dbname,
			'prefix'      => $wp_prefix,
			'total_mb'    => round( $total_mb, 2 ),
			'table_count' => count( $tables ),
			'tables'      => $tables,
		] );
	}

	/**
	 * Show the schema (columns) for a specific table.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function table_schema( WP_REST_Request $request ) {
		global $wpdb;

		$table = $request->get_param( 'table' );

		// Verify table exists in current database.
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s",
				$table
			)
		);

		if ( ! $exists ) {
			return $this->error( 'table_not_found', "Table '{$table}' not found.", 404 );
		}

		$columns = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					COLUMN_NAME as name,
					COLUMN_TYPE as type,
					IS_NULLABLE as nullable,
					COLUMN_KEY as `key`,
					COLUMN_DEFAULT as `default`,
					EXTRA as extra
				FROM information_schema.COLUMNS
				WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s
				ORDER BY ORDINAL_POSITION",
				$table
			),
			ARRAY_A
		);

		$indexes = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					INDEX_NAME as name,
					COLUMN_NAME as column_name,
					NON_UNIQUE as non_unique,
					SEQ_IN_INDEX as seq
				FROM information_schema.STATISTICS
				WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s
				ORDER BY INDEX_NAME, SEQ_IN_INDEX",
				$table
			),
			ARRAY_A
		);

		return $this->success( [
			'table'   => $table,
			'columns' => $columns,
			'indexes' => $indexes,
		] );
	}

	/**
	 * Preview sample rows from a table.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function table_sample( WP_REST_Request $request ) {
		global $wpdb;

		$table = $request->get_param( 'table' );
		$limit = min( (int) $request->get_param( 'limit' ), self::MAX_ROWS );

		// Verify table exists.
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s",
				$table
			)
		);

		if ( ! $exists ) {
			return $this->error( 'table_not_found', "Table '{$table}' not found.", 404 );
		}

		// Use backticks for table name since it can't be parameterized.
		$safe_table = '`' . str_replace( '`', '``', $table ) . '`';
		$rows       = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$safe_table} LIMIT %d", $limit ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$total = $wpdb->get_var( "SELECT COUNT(*) FROM {$safe_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return $this->success( [
			'table'     => $table,
			'total'     => (int) $total,
			'returned'  => count( $rows ),
			'rows'      => $rows,
		] );
	}

	/**
	 * Read specific WordPress options by name.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function get_options( WP_REST_Request $request ): WP_REST_Response {
		$names   = $request->get_param( 'names' );
		$options = [];

		foreach ( $names as $name ) {
			$name  = sanitize_text_field( $name );
			$value = get_option( $name, '___NOT_FOUND___' );

			$options[ $name ] = [
				'exists' => $value !== '___NOT_FOUND___',
				'value'  => $value !== '___NOT_FOUND___' ? $value : null,
				'type'   => $value !== '___NOT_FOUND___' ? gettype( $value ) : null,
			];
		}

		return $this->success( $options );
	}

	/**
	 * Search options by name pattern (LIKE query).
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function search_options( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$pattern = $request->get_param( 'pattern' );
		$limit   = min( (int) $request->get_param( 'limit' ), self::MAX_ROWS );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value, autoload, LENGTH(option_value) as value_length
				FROM {$wpdb->options}
				WHERE option_name LIKE %s
				ORDER BY option_name
				LIMIT %d",
				'%' . $wpdb->esc_like( $pattern ) . '%',
				$limit
			),
			ARRAY_A
		);

		// Truncate large values for the listing.
		foreach ( $results as &$row ) {
			if ( strlen( $row['option_value'] ) > 500 ) {
				$row['option_value'] = substr( $row['option_value'], 0, 500 ) . '... [truncated]';
				$row['truncated']    = true;
			} else {
				$row['truncated'] = false;
			}
		}
		unset( $row );

		return $this->success( [
			'pattern' => $pattern,
			'count'   => count( $results ),
			'options' => $results,
		] );
	}
}
