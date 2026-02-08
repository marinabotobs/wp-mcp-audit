<?php
/**
 * Base REST Controller.
 *
 * Provides shared functionality for all REST API controllers.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Api;

defined( 'ABSPATH' ) || exit;

use WP_REST_Controller;
use WP_REST_Request;

/**
 * Class Rest_Controller
 */
abstract class Rest_Controller extends WP_REST_Controller {

	/**
	 * API namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'wp-mcp-audit/v1';

	/**
	 * Check if the current user has read permission.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return bool
	 */
	public function read_permission( WP_REST_Request $request ): bool {
		return current_user_can( 'wp_mcp_audit_read' );
	}

	/**
	 * Check if the current user can apply safe fixes.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return bool
	 */
	public function fix_safe_permission( WP_REST_Request $request ): bool {
		return current_user_can( 'wp_mcp_audit_fix_safe' );
	}

	/**
	 * Check if the current user can apply risky fixes.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return bool
	 */
	public function fix_risky_permission( WP_REST_Request $request ): bool {
		return current_user_can( 'wp_mcp_audit_fix_risky' );
	}

	/**
	 * Check if the current user has manage permission.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return bool
	 */
	public function manage_permission( WP_REST_Request $request ): bool {
		return current_user_can( 'wp_mcp_audit_manage' );
	}

	/**
	 * Format a success response.
	 *
	 * @param mixed $data    Response data.
	 * @param int   $status  HTTP status code.
	 *
	 * @return \WP_REST_Response
	 */
	protected function success( $data, int $status = 200 ): \WP_REST_Response {
		return new \WP_REST_Response(
			[
				'success' => true,
				'data'    => $data,
			],
			$status
		);
	}

	/**
	 * Format an error response.
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 * @param int    $status  HTTP status code.
	 *
	 * @return \WP_Error
	 */
	protected function error( string $code, string $message, int $status = 400 ): \WP_Error {
		return new \WP_Error( $code, $message, [ 'status' => $status ] );
	}
}
