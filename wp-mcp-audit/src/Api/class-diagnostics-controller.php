<?php
/**
 * Diagnostics REST Controller.
 *
 * Handles endpoints for running diagnostic checks.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Api;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;
use WpMcpAudit\Registry\Check_Registry;

/**
 * Class Diagnostics_Controller
 */
class Diagnostics_Controller extends Rest_Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'diagnostics';

	/**
	 * Check registry.
	 *
	 * @var Check_Registry
	 */
	private Check_Registry $registry;

	/**
	 * Constructor.
	 *
	 * @param Check_Registry $registry Check registry instance.
	 */
	public function __construct( Check_Registry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// GET /diagnostics - Run all checks.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_all_diagnostics' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// GET /diagnostics/summary - Severity counts.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/summary',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_summary' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// GET /diagnostics/{category} - Run category checks.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<category>[a-z0-9_-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_category_diagnostics' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'category' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
				],
			]
		);

		// GET /diagnostics/{category}/{check_id} - Run single check.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<category>[a-z0-9_-]+)/(?P<check_id>[a-z0-9_-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_single_diagnostic' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'category' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
					'check_id' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
				],
			]
		);
	}

	/**
	 * Run all diagnostic checks.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function get_all_diagnostics( WP_REST_Request $request ): WP_REST_Response {
		$checks  = $this->registry->get_all();
		$results = [];

		foreach ( $checks as $check ) {
			$results[] = $check->run();
		}

		return $this->success( [
			'total'   => count( $results ),
			'results' => $results,
		] );
	}

	/**
	 * Run checks for a specific category.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function get_category_diagnostics( WP_REST_Request $request ) {
		$category = $request->get_param( 'category' );
		$checks   = $this->registry->get_by_category( $category );

		if ( empty( $checks ) ) {
			return $this->error( 'category_not_found', 'No checks found for this category.', 404 );
		}

		$results = [];
		foreach ( $checks as $check ) {
			$results[] = $check->run();
		}

		return $this->success( [
			'category' => $category,
			'total'    => count( $results ),
			'results'  => $results,
		] );
	}

	/**
	 * Run a single diagnostic check.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function get_single_diagnostic( WP_REST_Request $request ) {
		$category = $request->get_param( 'category' );
		$check_id = $request->get_param( 'check_id' );
		$check    = $this->registry->get_by_id( $category, $check_id );

		if ( ! $check ) {
			return $this->error( 'check_not_found', 'Check not found.', 404 );
		}

		return $this->success( $check->run() );
	}

	/**
	 * Get a summary of severity counts across all checks.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function get_summary( WP_REST_Request $request ): WP_REST_Response {
		$checks = $this->registry->get_all();
		$counts = [
			'good'     => 0,
			'info'     => 0,
			'warning'  => 0,
			'critical' => 0,
			'total'    => 0,
		];

		foreach ( $checks as $check ) {
			$result = $check->run();
			$status = $result['status'] ?? 'info';

			if ( isset( $counts[ $status ] ) ) {
				$counts[ $status ]++;
			}
			$counts['total']++;
		}

		return $this->success( [
			'summary'    => $counts,
			'categories' => $this->registry->get_categories(),
		] );
	}
}
