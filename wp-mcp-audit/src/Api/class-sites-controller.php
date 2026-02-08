<?php
/**
 * Sites REST Controller.
 *
 * Provides site information and environment details.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Api;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;

/**
 * Class Sites_Controller
 */
class Sites_Controller extends Rest_Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'site-info';

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// GET /site-info - WordPress overview.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_site_info' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// GET /site-info/environment - Server environment.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/environment',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_environment' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);
	}

	/**
	 * Get WordPress site overview.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function get_site_info( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$plugins     = get_plugins();
		$active      = get_option( 'active_plugins', [] );
		$theme       = wp_get_theme();
		$users_count = count_users();
		$post_counts = wp_count_posts();

		$active_plugins = [];
		foreach ( $active as $plugin_file ) {
			$slug = dirname( $plugin_file );
			if ( '.' === $slug ) {
				$slug = basename( $plugin_file, '.php' );
			}
			$data = $plugins[ $plugin_file ] ?? [];
			$active_plugins[] = [
				'slug'    => $slug,
				'name'    => $data['Name'] ?? $slug,
				'version' => $data['Version'] ?? 'unknown',
			];
		}

		return $this->success( [
			'wordpress' => [
				'version'    => get_bloginfo( 'version' ),
				'site_url'   => get_site_url(),
				'home_url'   => get_home_url(),
				'multisite'  => is_multisite(),
				'language'   => get_locale(),
				'timezone'   => wp_timezone_string(),
			],
			'theme'     => [
				'name'       => $theme->get( 'Name' ),
				'version'    => $theme->get( 'Version' ),
				'template'   => $theme->get_template(),
				'stylesheet' => $theme->get_stylesheet(),
				'is_child'   => $theme->parent() ? true : false,
			],
			'plugins'   => [
				'total'    => count( $plugins ),
				'active'   => count( $active ),
				'inactive' => count( $plugins ) - count( $active ),
			],
			'active_plugins' => $active_plugins,
			'users'     => [
				'total'    => $users_count['total_users'] ?? 0,
				'by_role'  => $users_count['avail_roles'] ?? [],
			],
			'content'   => [
				'posts'    => (int) ( $post_counts->publish ?? 0 ),
				'pages'    => (int) wp_count_posts( 'page' )->publish,
				'comments' => (int) wp_count_comments()->approved,
			],
		] );
	}

	/**
	 * Get server environment details.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function get_environment( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		return $this->success( [
			'php'        => [
				'version'    => PHP_VERSION,
				'sapi'       => PHP_SAPI,
				'extensions' => get_loaded_extensions(),
				'memory_limit' => ini_get( 'memory_limit' ),
				'max_execution_time' => (int) ini_get( 'max_execution_time' ),
				'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
				'post_max_size' => ini_get( 'post_max_size' ),
			],
			'database'   => [
				'server'     => $wpdb->db_server_info(),
				'client'     => $wpdb->db_version(),
				'prefix'     => $wpdb->prefix,
				'charset'    => $wpdb->charset,
				'collate'    => $wpdb->collate,
			],
			'server'     => [
				'software'   => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
				'os'         => PHP_OS_FAMILY,
				'hostname'   => gethostname() ?: 'unknown',
			],
			'wordpress'  => [
				'abspath'    => ABSPATH,
				'debug'      => defined( 'WP_DEBUG' ) && WP_DEBUG,
				'debug_log'  => defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG,
				'cron'       => ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ),
				'cache'      => defined( 'WP_CACHE' ) && WP_CACHE,
			],
		] );
	}
}
