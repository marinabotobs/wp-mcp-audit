<?php
/**
 * Flush Cache Fix.
 *
 * Flushes object cache, rewrite rules, and page cache headers.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Flush_Cache_Fix
 */
class Flush_Cache_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'flush_cache';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_type(): string {
		return 'auto';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return 'Flush All Caches';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Flushes the object cache, rewrite rules, and page cache headers to resolve stale data issues.';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_risk_level(): string {
		return 'low';
	}

	/**
	 * {@inheritDoc}
	 */
	public function preview(): array {
		$details = [
			'object_cache'  => function_exists( 'wp_cache_flush' ) ? 'Will flush object cache' : 'Object cache not available',
			'rewrite_rules' => 'Will regenerate rewrite rules',
			'page_cache'    => 'Will send cache-clearing headers',
		];

		if ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ) {
			$details['external_object_cache'] = true;
		}

		return $this->success( 'Preview: caches that will be flushed.', '', $details );
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		$backup_id = $this->create_backup( [ 'action' => 'flush_cache' ] );
		$flushed   = [];

		// Flush object cache.
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
			$flushed[] = 'object_cache';
		}

		// Flush rewrite rules.
		flush_rewrite_rules();
		$flushed[] = 'rewrite_rules';

		// Clear page cache via common actions/hooks.
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
			$flushed[] = 'wp_super_cache';
		}

		// Trigger generic cache purge action used by many caching plugins.
		do_action( 'litespeed_purge_all' );
		do_action( 'wp_mcp_audit_cache_flush' );

		$flushed[] = 'page_cache_hooks';

		return $this->success(
			'All caches flushed successfully.',
			$backup_id,
			[ 'flushed' => $flushed ]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function rollback( string $backup_id ): array {
		$backup = $this->get_backup( $backup_id );
		if ( ! $backup ) {
			return $this->error( 'Backup not found or expired.' );
		}

		// Cache flush is not truly reversible, but we acknowledge the rollback.
		$this->delete_backup( $backup_id );

		return $this->success(
			'Cache flush acknowledged. Note: cache contents cannot be restored, but caches will rebuild naturally.',
			'',
			[ 'note' => 'Cache data is ephemeral and will repopulate on next access.' ]
		);
	}
}
