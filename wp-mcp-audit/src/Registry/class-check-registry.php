<?php
/**
 * Check Registry.
 *
 * Manages registration, discovery, and retrieval of diagnostic checks.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Registry;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Check;

/**
 * Class Check_Registry
 */
class Check_Registry {

	/**
	 * Registered checks indexed by category and ID.
	 *
	 * @var array<string, array<string, Check>>
	 */
	private array $checks = [];

	/**
	 * Register a check.
	 *
	 * @param Check $check The check to register.
	 */
	public function register( Check $check ): void {
		$category = $check->get_category();
		$id       = $check->get_id();

		if ( ! isset( $this->checks[ $category ] ) ) {
			$this->checks[ $category ] = [];
		}

		$this->checks[ $category ][ $id ] = $check;
	}

	/**
	 * Get all registered checks.
	 *
	 * @return Check[]
	 */
	public function get_all(): array {
		$all = [];
		foreach ( $this->checks as $category_checks ) {
			foreach ( $category_checks as $check ) {
				$all[] = $check;
			}
		}
		return $all;
	}

	/**
	 * Get checks by category.
	 *
	 * @param string $category Category slug.
	 *
	 * @return Check[]
	 */
	public function get_by_category( string $category ): array {
		$key = $this->resolve_category_key( $category );
		if ( null === $key ) {
			return [];
		}
		return array_values( $this->checks[ $key ] );
	}

	/**
	 * Get a single check by category and ID.
	 *
	 * @param string $category Category slug.
	 * @param string $id       Check ID.
	 *
	 * @return Check|null
	 */
	public function get_by_id( string $category, string $id ): ?Check {
		$key = $this->resolve_category_key( $category );
		if ( null === $key ) {
			return null;
		}
		return $this->checks[ $key ][ $id ] ?? null;
	}

	/**
	 * Get all registered categories.
	 *
	 * @return string[]
	 */
	public function get_categories(): array {
		return array_keys( $this->checks );
	}

	/**
	 * Resolve a category key case-insensitively.
	 *
	 * @param string $category Category name (any case).
	 *
	 * @return string|null The actual registered key, or null if not found.
	 */
	private function resolve_category_key( string $category ): ?string {
		if ( isset( $this->checks[ $category ] ) ) {
			return $category;
		}
		$lower = strtolower( $category );
		foreach ( array_keys( $this->checks ) as $key ) {
			if ( strtolower( $key ) === $lower ) {
				return $key;
			}
		}
		return null;
	}

	/**
	 * Auto-discover and register all check classes from the Checks directory.
	 *
	 * Scans subdirectories of src/Checks/ for class files and instantiates
	 * any concrete class implementing the Check interface.
	 */
	public function auto_discover(): void {
		$checks_dir = dirname( __DIR__ ) . '/Checks';

		if ( ! is_dir( $checks_dir ) ) {
			return;
		}

		$directories = glob( $checks_dir . '/*', GLOB_ONLYDIR );
		if ( ! is_array( $directories ) ) {
			return;
		}

		foreach ( $directories as $dir ) {
			$category_name = basename( $dir );
			$files         = glob( $dir . '/class-*.php' );

			if ( ! is_array( $files ) ) {
				continue;
			}

			foreach ( $files as $file ) {
				$this->load_check_file( $file, $category_name );
			}
		}
	}

	/**
	 * Load a check class from a file and register it.
	 *
	 * @param string $file          File path.
	 * @param string $category_name Category directory name.
	 */
	private function load_check_file( string $file, string $category_name ): void {
		$filename = basename( $file, '.php' );

		// Convert filename to class name: class-wp-version -> Wp_Version.
		$class_part = substr( $filename, 6 ); // Remove 'class-'.
		$class_part = str_replace( '-', '_', $class_part );
		$class_part = implode( '_', array_map( 'ucfirst', explode( '_', $class_part ) ) );

		$fqcn = 'WpMcpAudit\\Checks\\' . $category_name . '\\' . $class_part;

		if ( ! class_exists( $fqcn ) ) {
			require_once $file;
		}

		if ( class_exists( $fqcn ) && ! ( new \ReflectionClass( $fqcn ) )->isAbstract() ) {
			$instance = new $fqcn();
			if ( $instance instanceof Check ) {
				$this->register( $instance );
			}
		}
	}
}
