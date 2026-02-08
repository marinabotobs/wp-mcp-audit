<?php
/**
 * Fix Registry.
 *
 * Manages registration, discovery, and retrieval of fixes.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Registry;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Fixes\Fix;

/**
 * Class Fix_Registry
 */
class Fix_Registry {

	/**
	 * Registered fixes indexed by ID.
	 *
	 * @var array<string, Fix>
	 */
	private array $fixes = [];

	/**
	 * Register a fix.
	 *
	 * @param Fix $fix The fix to register.
	 */
	public function register( Fix $fix ): void {
		$this->fixes[ $fix->get_id() ] = $fix;
	}

	/**
	 * Get all registered fixes.
	 *
	 * @return Fix[]
	 */
	public function get_all(): array {
		return array_values( $this->fixes );
	}

	/**
	 * Get a fix by ID.
	 *
	 * @param string $id Fix ID.
	 *
	 * @return Fix|null
	 */
	public function get_by_id( string $id ): ?Fix {
		return $this->fixes[ $id ] ?? null;
	}

	/**
	 * Get fixes by type.
	 *
	 * @param string $type Fix type (auto, manual, risky).
	 *
	 * @return Fix[]
	 */
	public function get_by_type( string $type ): array {
		return array_values(
			array_filter(
				$this->fixes,
				fn( Fix $fix ) => $fix->get_type() === $type
			)
		);
	}

	/**
	 * Auto-discover and register all fix classes from the Fixes directory.
	 *
	 * Scans src/Fixes/ for class files and instantiates any concrete class
	 * implementing the Fix interface.
	 */
	public function auto_discover(): void {
		$fixes_dir = dirname( __DIR__ ) . '/Fixes';

		if ( ! is_dir( $fixes_dir ) ) {
			return;
		}

		$files = glob( $fixes_dir . '/class-*.php' );
		if ( ! is_array( $files ) ) {
			return;
		}

		foreach ( $files as $file ) {
			$this->load_fix_file( $file );
		}
	}

	/**
	 * Load a fix class from a file and register it.
	 *
	 * @param string $file File path.
	 */
	private function load_fix_file( string $file ): void {
		$filename = basename( $file, '.php' );

		// Convert filename to class name: class-update-wordpress -> Update_Wordpress.
		$class_part = substr( $filename, 6 ); // Remove 'class-'.
		$class_part = str_replace( '-', '_', $class_part );
		$class_part = implode( '_', array_map( 'ucfirst', explode( '_', $class_part ) ) );

		$fqcn = 'WpMcpAudit\\Fixes\\' . $class_part;

		if ( ! class_exists( $fqcn ) ) {
			require_once $file;
		}

		if ( class_exists( $fqcn ) && ! ( new \ReflectionClass( $fqcn ) )->isAbstract() ) {
			$instance = new $fqcn();
			if ( $instance instanceof Fix ) {
				$this->register( $instance );
			}
		}
	}
}
