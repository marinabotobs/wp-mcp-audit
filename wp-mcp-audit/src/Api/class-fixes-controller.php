<?php
/**
 * Fixes REST Controller.
 *
 * Handles endpoints for listing, previewing, applying, and rolling back fixes.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Api;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;
use WpMcpAudit\Registry\Fix_Registry;

/**
 * Class Fixes_Controller
 */
class Fixes_Controller extends Rest_Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'fixes';

	/**
	 * Fix registry.
	 *
	 * @var Fix_Registry
	 */
	private Fix_Registry $registry;

	/**
	 * Constructor.
	 *
	 * @param Fix_Registry $registry Fix registry instance.
	 */
	public function __construct( Fix_Registry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// GET /fixes - List available fixes.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_fixes' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// POST /fixes/{fix_id}/preview - Dry-run a fix.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<fix_id>[a-z0-9_-]+)/preview',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'preview_fix' ],
				'permission_callback' => [ $this, 'fix_safe_permission' ],
				'args'                => [
					'fix_id' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
				],
			]
		);

		// POST /fixes/{fix_id}/apply - Apply a fix.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<fix_id>[a-z0-9_-]+)/apply',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'apply_fix' ],
				'permission_callback' => [ $this, 'check_fix_permission' ],
				'args'                => [
					'fix_id' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
				],
			]
		);

		// POST /fixes/{fix_id}/rollback - Rollback a fix.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<fix_id>[a-z0-9_-]+)/rollback',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'rollback_fix' ],
				'permission_callback' => [ $this, 'check_fix_permission' ],
				'args'                => [
					'fix_id' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					],
					'backup_id' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					],
				],
			]
		);
	}

	/**
	 * Check fix permission based on the fix type.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return bool
	 */
	public function check_fix_permission( WP_REST_Request $request ): bool {
		$fix_id = $request->get_param( 'fix_id' );
		$fix    = $this->registry->get_by_id( $fix_id );

		if ( ! $fix ) {
			// Let the callback handle the 404.
			return current_user_can( 'wp_mcp_audit_fix_safe' );
		}

		if ( 'risky' === $fix->get_type() ) {
			return current_user_can( 'wp_mcp_audit_fix_risky' );
		}

		return current_user_can( 'wp_mcp_audit_fix_safe' );
	}

	/**
	 * List all available fixes.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function get_fixes( WP_REST_Request $request ): WP_REST_Response {
		$fixes = $this->registry->get_all();
		$data  = [];

		foreach ( $fixes as $fix ) {
			$data[] = [
				'id'          => $fix->get_id(),
				'type'        => $fix->get_type(),
				'label'       => $fix->get_label(),
				'description' => $fix->get_description(),
				'risk_level'  => $fix->get_risk_level(),
			];
		}

		return $this->success( [
			'total' => count( $data ),
			'fixes' => $data,
		] );
	}

	/**
	 * Preview a fix (dry-run).
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function preview_fix( WP_REST_Request $request ) {
		$fix = $this->registry->get_by_id( $request->get_param( 'fix_id' ) );

		if ( ! $fix ) {
			return $this->error( 'fix_not_found', 'Fix not found.', 404 );
		}

		return $this->success( $fix->preview() );
	}

	/**
	 * Apply a fix.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function apply_fix( WP_REST_Request $request ) {
		$fix = $this->registry->get_by_id( $request->get_param( 'fix_id' ) );

		if ( ! $fix ) {
			return $this->error( 'fix_not_found', 'Fix not found.', 404 );
		}

		$params = $request->get_json_params();
		$result = $fix->apply( is_array( $params ) ? $params : [] );

		if ( ! empty( $result['success'] ) ) {
			return $this->success( $result );
		}

		return $this->error( 'fix_failed', $result['message'] ?? 'Fix failed.', 500 );
	}

	/**
	 * Rollback a previously applied fix.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function rollback_fix( WP_REST_Request $request ) {
		$fix = $this->registry->get_by_id( $request->get_param( 'fix_id' ) );

		if ( ! $fix ) {
			return $this->error( 'fix_not_found', 'Fix not found.', 404 );
		}

		$backup_id = $request->get_param( 'backup_id' );
		if ( empty( $backup_id ) ) {
			return $this->error( 'missing_backup_id', 'A backup_id is required for rollback.', 400 );
		}

		$result = $fix->rollback( $backup_id );

		if ( ! empty( $result['success'] ) ) {
			return $this->success( $result );
		}

		return $this->error( 'rollback_failed', $result['message'] ?? 'Rollback failed.', 500 );
	}
}
