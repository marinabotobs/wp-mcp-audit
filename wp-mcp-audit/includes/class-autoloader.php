<?php
/**
 * PSR-4 style autoloader for WpMcpAudit namespace.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit;

defined( 'ABSPATH' ) || exit;

/**
 * Autoloader class.
 *
 * Maps the WpMcpAudit namespace to the src/ directory plus includes/ for
 * root-level classes. Works without Composer.
 */
class Autoloader {

	/**
	 * Namespace prefix.
	 *
	 * @var string
	 */
	private static string $prefix = 'WpMcpAudit\\';

	/**
	 * Base directory for the src namespace.
	 *
	 * @var string
	 */
	private static string $src_dir = '';

	/**
	 * Base directory for includes (root-level classes).
	 *
	 * @var string
	 */
	private static string $includes_dir = '';

	/**
	 * Register the autoloader with SPL.
	 */
	public static function register(): void {
		self::$src_dir      = dirname( __DIR__ ) . '/src/';
		self::$includes_dir = dirname( __DIR__ ) . '/includes/';
		spl_autoload_register( [ __CLASS__, 'autoload' ] );
	}

	/**
	 * Autoload callback.
	 *
	 * Converts a fully-qualified class name to a file path using WordPress
	 * naming conventions (class-*.php, interface-*.php, abstract-*.php).
	 *
	 * @param string $class Fully-qualified class name.
	 */
	public static function autoload( string $class ): void {
		// Only handle our namespace.
		if ( 0 !== strpos( $class, self::$prefix ) ) {
			return;
		}

		// Strip the namespace prefix.
		$relative = substr( $class, strlen( self::$prefix ) );

		// Split into parts.
		$parts     = explode( '\\', $relative );
		$classname = array_pop( $parts );

		// Build subdirectory path.
		$subdir = '';
		if ( ! empty( $parts ) ) {
			$subdir = implode( '/', $parts ) . '/';
		}

		// Determine file prefix based on naming convention.
		$file_prefix = 'class-';
		if ( 0 === strpos( $classname, 'Abstract_' ) ) {
			$file_prefix = 'abstract-';
			$classname   = substr( $classname, 9 ); // Remove 'Abstract_'.
		} elseif ( substr( $classname, -10 ) === '_Interface' || $classname === 'Check' || $classname === 'Fix' ) {
			$file_prefix = 'interface-';
		}

		// Convert class name to filename: CamelCase -> kebab-case.
		$filename = strtolower( (string) preg_replace( '/(?<!^)[A-Z]/', '-$0', $classname ) );
		$filename = str_replace( '_', '-', $filename );
		$filename = (string) preg_replace( '/-{2,}/', '-', $filename );

		// Try src/ first (for namespaced classes).
		$file = self::$src_dir . $subdir . $file_prefix . $filename . '.php';
		if ( file_exists( $file ) ) {
			require_once $file;
			return;
		}

		// Fall back to includes/ for root-level classes (e.g., WpMcpAudit\Plugin).
		if ( empty( $subdir ) ) {
			$file = self::$includes_dir . $file_prefix . $filename . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	}
}
