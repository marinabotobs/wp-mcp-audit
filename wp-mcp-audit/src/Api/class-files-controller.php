<?php
/**
 * Files REST Controller.
 *
 * Provides read/write access to plugin and theme files for remote debugging
 * and code-level fixes.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Api;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;

/**
 * Class Files_Controller
 */
class Files_Controller extends Rest_Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'files';

	/**
	 * Option prefix for file backups.
	 *
	 * @var string
	 */
	private const BACKUP_PREFIX = '_wp_mcp_audit_file_backup_';

	/**
	 * Maximum file size for reading (1 MB).
	 *
	 * @var int
	 */
	private const MAX_READ_SIZE = 1048576;

	/**
	 * File extensions allowed for reading/writing.
	 *
	 * @var string[]
	 */
	private const ALLOWED_EXTENSIONS = [
		'php', 'css', 'js', 'json', 'txt', 'html', 'htm',
		'xml', 'ini', 'htaccess', 'yaml', 'yml', 'md',
		'twig', 'mustache', 'hbs', 'svg', 'sql',
	];

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// GET /files/plugins - List plugin directories.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/plugins',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'list_plugins' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// GET /files/themes - List theme directories.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/themes',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'list_themes' ],
				'permission_callback' => [ $this, 'read_permission' ],
			]
		);

		// GET /files/plugins/{slug} - List files in a plugin.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/plugins/(?P<slug>[a-z0-9_-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'list_plugin_files' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'slug' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_file_name',
					],
				],
			]
		);

		// GET /files/themes/{slug} - List files in a theme.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/themes/(?P<slug>[a-z0-9_-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'list_theme_files' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'slug' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_file_name',
					],
				],
			]
		);

		// POST /files/read - Read a file's contents.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/read',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'read_file' ],
				'permission_callback' => [ $this, 'read_permission' ],
				'args'                => [
					'type' => [
						'required' => true,
						'type'     => 'string',
						'enum'     => [ 'plugin', 'theme' ],
					],
					'slug' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_file_name',
					],
					'file' => [
						'required' => true,
						'type'     => 'string',
					],
				],
			]
		);

		// POST /files/write - Write contents to a file (with backup).
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/write',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'write_file' ],
				'permission_callback' => [ $this, 'fix_risky_permission' ],
				'args'                => [
					'type' => [
						'required' => true,
						'type'     => 'string',
						'enum'     => [ 'plugin', 'theme' ],
					],
					'slug' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_file_name',
					],
					'file' => [
						'required' => true,
						'type'     => 'string',
					],
					'content' => [
						'required' => true,
						'type'     => 'string',
					],
				],
			]
		);

		// POST /files/patch - Apply a search-and-replace patch to a file (with backup).
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/patch',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'patch_file' ],
				'permission_callback' => [ $this, 'fix_risky_permission' ],
				'args'                => [
					'type' => [
						'required' => true,
						'type'     => 'string',
						'enum'     => [ 'plugin', 'theme' ],
					],
					'slug' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_file_name',
					],
					'file' => [
						'required' => true,
						'type'     => 'string',
					],
					'search' => [
						'required' => true,
						'type'     => 'string',
					],
					'replace' => [
						'required' => true,
						'type'     => 'string',
					],
				],
			]
		);

		// POST /files/rollback - Rollback a file change.
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/rollback',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'rollback_file' ],
				'permission_callback' => [ $this, 'fix_risky_permission' ],
				'args'                => [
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
	 * List installed plugin directories.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function list_plugins( WP_REST_Request $request ): WP_REST_Response {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();
		$result  = [];

		foreach ( $plugins as $file => $data ) {
			$slug = dirname( $file );
			if ( '.' === $slug ) {
				$slug = basename( $file, '.php' );
			}

			$result[] = [
				'slug'       => $slug,
				'name'       => $data['Name'] ?? $slug,
				'version'    => $data['Version'] ?? '',
				'active'     => is_plugin_active( $file ),
				'main_file'  => $file,
			];
		}

		return $this->success( $result );
	}

	/**
	 * List installed themes.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function list_themes( WP_REST_Request $request ): WP_REST_Response {
		$themes = wp_get_themes();
		$active = get_stylesheet();
		$result = [];

		foreach ( $themes as $slug => $theme ) {
			$result[] = [
				'slug'    => $slug,
				'name'    => $theme->get( 'Name' ),
				'version' => $theme->get( 'Version' ),
				'active'  => $slug === $active,
				'parent'  => $theme->parent() ? $theme->parent()->get_stylesheet() : null,
			];
		}

		return $this->success( $result );
	}

	/**
	 * List files in a plugin directory.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function list_plugin_files( WP_REST_Request $request ) {
		$slug = $request->get_param( 'slug' );
		$dir  = WP_PLUGIN_DIR . '/' . $slug;

		if ( ! is_dir( $dir ) ) {
			return $this->error( 'plugin_not_found', "Plugin directory '{$slug}' not found.", 404 );
		}

		return $this->success( $this->scan_directory( $dir, $slug ) );
	}

	/**
	 * List files in a theme directory.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function list_theme_files( WP_REST_Request $request ) {
		$slug = $request->get_param( 'slug' );
		$dir  = get_theme_root() . '/' . $slug;

		if ( ! is_dir( $dir ) ) {
			return $this->error( 'theme_not_found', "Theme directory '{$slug}' not found.", 404 );
		}

		return $this->success( $this->scan_directory( $dir, $slug ) );
	}

	/**
	 * Read a plugin or theme file.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function read_file( WP_REST_Request $request ) {
		$type     = $request->get_param( 'type' );
		$slug     = $request->get_param( 'slug' );
		$rel_file = $request->get_param( 'file' );

		$abs_path = $this->resolve_path( $type, $slug, $rel_file );
		if ( is_wp_error( $abs_path ) ) {
			return $abs_path;
		}

		if ( ! is_file( $abs_path ) ) {
			return $this->error( 'file_not_found', 'File not found.', 404 );
		}

		$size = filesize( $abs_path );
		if ( $size > self::MAX_READ_SIZE ) {
			return $this->error(
				'file_too_large',
				sprintf( 'File is %s bytes. Maximum readable size is %s bytes.', $size, self::MAX_READ_SIZE ),
				413
			);
		}

		$content = file_get_contents( $abs_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		return $this->success( [
			'type'      => $type,
			'slug'      => $slug,
			'file'      => $rel_file,
			'size'      => $size,
			'modified'  => gmdate( 'c', filemtime( $abs_path ) ),
			'mime_type' => $this->get_mime_type( $abs_path ),
			'content'   => $content,
		] );
	}

	/**
	 * Write new contents to a file, creating a backup of the original.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function write_file( WP_REST_Request $request ) {
		$type     = $request->get_param( 'type' );
		$slug     = $request->get_param( 'slug' );
		$rel_file = $request->get_param( 'file' );
		$content  = $request->get_param( 'content' );

		$abs_path = $this->resolve_path( $type, $slug, $rel_file );
		if ( is_wp_error( $abs_path ) ) {
			return $abs_path;
		}

		// Create backup if file exists.
		$backup_id     = '';
		$original_size = 0;
		if ( is_file( $abs_path ) ) {
			$original      = file_get_contents( $abs_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$original_size = strlen( $original );
			$backup_id     = $this->create_file_backup( $type, $slug, $rel_file, $original );
		}

		$result = file_put_contents( $abs_path, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === $result ) {
			return $this->error( 'write_failed', 'Failed to write file. Check file permissions.' );
		}

		// Invalidate OPcache for PHP files.
		if ( function_exists( 'opcache_invalidate' ) && str_ends_with( $abs_path, '.php' ) ) {
			opcache_invalidate( $abs_path, true );
		}

		return $this->success( [
			'type'          => $type,
			'slug'          => $slug,
			'file'          => $rel_file,
			'backup_id'     => $backup_id,
			'bytes_written' => $result,
			'original_size' => $original_size,
			'new_size'      => strlen( $content ),
		] );
	}

	/**
	 * Apply a search-and-replace patch to a file.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function patch_file( WP_REST_Request $request ) {
		$type     = $request->get_param( 'type' );
		$slug     = $request->get_param( 'slug' );
		$rel_file = $request->get_param( 'file' );
		$search   = $request->get_param( 'search' );
		$replace  = $request->get_param( 'replace' );

		$abs_path = $this->resolve_path( $type, $slug, $rel_file );
		if ( is_wp_error( $abs_path ) ) {
			return $abs_path;
		}

		if ( ! is_file( $abs_path ) ) {
			return $this->error( 'file_not_found', 'File not found.', 404 );
		}

		$original = file_get_contents( $abs_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $original ) {
			return $this->error( 'read_failed', 'Failed to read file.' );
		}

		if ( strpos( $original, $search ) === false ) {
			return $this->error(
				'search_not_found',
				'The search string was not found in the file. No changes made.',
				404
			);
		}

		$count   = 0;
		$patched = str_replace( $search, $replace, $original, $count );

		// Create backup of original.
		$backup_id = $this->create_file_backup( $type, $slug, $rel_file, $original );

		$result = file_put_contents( $abs_path, $patched ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === $result ) {
			return $this->error( 'write_failed', 'Failed to write patched file. Check file permissions.' );
		}

		// Invalidate OPcache for PHP files.
		if ( function_exists( 'opcache_invalidate' ) && str_ends_with( $abs_path, '.php' ) ) {
			opcache_invalidate( $abs_path, true );
		}

		return $this->success( [
			'type'           => $type,
			'slug'           => $slug,
			'file'           => $rel_file,
			'backup_id'      => $backup_id,
			'replacements'   => $count,
			'original_size'  => strlen( $original ),
			'new_size'       => strlen( $patched ),
		] );
	}

	/**
	 * Rollback a file to its backup.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|\WP_Error
	 */
	public function rollback_file( WP_REST_Request $request ) {
		$backup_id = $request->get_param( 'backup_id' );
		$backup    = get_option( self::BACKUP_PREFIX . $backup_id );

		if ( ! is_array( $backup ) || empty( $backup['content'] ) ) {
			return $this->error( 'backup_not_found', 'Backup not found or expired.', 404 );
		}

		// Check expiration (24 hours).
		if ( isset( $backup['expires_at'] ) && time() > $backup['expires_at'] ) {
			delete_option( self::BACKUP_PREFIX . $backup_id );
			return $this->error( 'backup_expired', 'Backup has expired.', 410 );
		}

		$abs_path = $this->resolve_path( $backup['type'], $backup['slug'], $backup['file'] );
		if ( is_wp_error( $abs_path ) ) {
			return $abs_path;
		}

		$result = file_put_contents( $abs_path, $backup['content'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === $result ) {
			return $this->error( 'rollback_failed', 'Failed to restore file. Check file permissions.' );
		}

		if ( function_exists( 'opcache_invalidate' ) && str_ends_with( $abs_path, '.php' ) ) {
			opcache_invalidate( $abs_path, true );
		}

		// Remove the used backup.
		delete_option( self::BACKUP_PREFIX . $backup_id );

		return $this->success( [
			'type'     => $backup['type'],
			'slug'     => $backup['slug'],
			'file'     => $backup['file'],
			'restored' => true,
			'size'     => strlen( $backup['content'] ),
		] );
	}

	/**
	 * Resolve a relative file path to an absolute path within a plugin or theme.
	 *
	 * @param string $type     'plugin' or 'theme'.
	 * @param string $slug     Plugin or theme slug.
	 * @param string $rel_file Relative file path within the slug directory.
	 *
	 * @return string|\WP_Error Absolute path or error.
	 */
	private function resolve_path( string $type, string $slug, string $rel_file ) {
		// Sanitize the relative file path.
		$rel_file = ltrim( str_replace( '\\', '/', $rel_file ), '/' );

		// Block path traversal.
		if ( preg_match( '/(?:^|\/)\.\.\/?/', $rel_file ) ) {
			return $this->error( 'invalid_path', 'Path traversal is not allowed.', 400 );
		}

		// Check file extension.
		$ext = strtolower( pathinfo( $rel_file, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, self::ALLOWED_EXTENSIONS, true ) ) {
			return $this->error(
				'disallowed_extension',
				"File extension '.{$ext}' is not allowed. Allowed: " . implode( ', ', self::ALLOWED_EXTENSIONS ),
				403
			);
		}

		if ( 'plugin' === $type ) {
			$base_dir = WP_PLUGIN_DIR . '/' . $slug;
		} elseif ( 'theme' === $type ) {
			$base_dir = get_theme_root() . '/' . $slug;
		} else {
			return $this->error( 'invalid_type', "Type must be 'plugin' or 'theme'.", 400 );
		}

		if ( ! is_dir( $base_dir ) ) {
			return $this->error( 'directory_not_found', "Directory for '{$slug}' not found.", 404 );
		}

		$abs_path = realpath( $base_dir ) . '/' . $rel_file;

		// Ensure the resolved path is still inside the base directory.
		if ( 0 !== strpos( $abs_path, realpath( $base_dir ) . '/' ) ) {
			return $this->error( 'path_escape', 'Resolved path is outside the allowed directory.', 403 );
		}

		return $abs_path;
	}

	/**
	 * Recursively scan a directory and return file metadata.
	 *
	 * @param string $dir  Absolute directory path.
	 * @param string $slug Slug used as the base for relative paths.
	 *
	 * @return array
	 */
	private function scan_directory( string $dir, string $slug ): array {
		$files    = [];
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::LEAVES_ONLY
		);

		foreach ( $iterator as $file ) {
			/** @var \SplFileInfo $file */
			if ( ! $file->isFile() ) {
				continue;
			}

			$ext = strtolower( $file->getExtension() );
			if ( ! in_array( $ext, self::ALLOWED_EXTENSIONS, true ) ) {
				continue;
			}

			$rel_path = str_replace( $dir . '/', '', $file->getPathname() );

			$files[] = [
				'file'     => $rel_path,
				'size'     => $file->getSize(),
				'modified' => gmdate( 'c', $file->getMTime() ),
			];
		}

		// Sort by relative path.
		usort( $files, function ( $a, $b ) {
			return strcmp( $a['file'], $b['file'] );
		} );

		return [
			'slug'       => $slug,
			'total'      => count( $files ),
			'files'      => $files,
		];
	}

	/**
	 * Create a file backup stored in wp_options.
	 *
	 * @param string $type    'plugin' or 'theme'.
	 * @param string $slug    Plugin or theme slug.
	 * @param string $file    Relative file path.
	 * @param string $content Original file content.
	 *
	 * @return string Backup ID.
	 */
	private function create_file_backup( string $type, string $slug, string $file, string $content ): string {
		$backup_id = wp_generate_uuid4();

		$backup = [
			'type'       => $type,
			'slug'       => $slug,
			'file'       => $file,
			'content'    => $content,
			'created_at' => time(),
			'expires_at' => time() + 86400, // 24 hours.
		];

		update_option( self::BACKUP_PREFIX . $backup_id, $backup, false );

		return $backup_id;
	}

	/**
	 * Get MIME type for a file.
	 *
	 * @param string $path Absolute file path.
	 *
	 * @return string
	 */
	private function get_mime_type( string $path ): string {
		$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		$map = [
			'php'  => 'application/x-php',
			'js'   => 'application/javascript',
			'css'  => 'text/css',
			'json' => 'application/json',
			'xml'  => 'application/xml',
			'html' => 'text/html',
			'htm'  => 'text/html',
			'txt'  => 'text/plain',
			'md'   => 'text/markdown',
			'yaml' => 'text/yaml',
			'yml'  => 'text/yaml',
			'svg'  => 'image/svg+xml',
			'sql'  => 'application/sql',
		];

		return $map[ $ext ] ?? 'text/plain';
	}
}
