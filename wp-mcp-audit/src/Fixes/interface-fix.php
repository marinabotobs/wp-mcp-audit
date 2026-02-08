<?php
/**
 * Fix interface.
 *
 * All automated fixes must implement this interface.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Interface Fix
 */
interface Fix {

	/**
	 * Get the unique identifier for this fix.
	 *
	 * @return string
	 */
	public function get_id(): string;

	/**
	 * Get the fix type.
	 *
	 * @return string One of: auto, manual, risky.
	 */
	public function get_type(): string;

	/**
	 * Get the human-readable label for this fix.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * Get a description of what this fix does.
	 *
	 * @return string
	 */
	public function get_description(): string;

	/**
	 * Get the risk level of applying this fix.
	 *
	 * @return string One of: low, medium, high.
	 */
	public function get_risk_level(): string;

	/**
	 * Preview the fix without applying it (dry-run).
	 *
	 * @return array Preview data showing what would change.
	 */
	public function preview(): array;

	/**
	 * Apply the fix.
	 *
	 * @param array $params Optional parameters for the fix.
	 *
	 * @return array Result data including backup_id for rollback.
	 */
	public function apply( array $params = [] ): array;

	/**
	 * Rollback a previously applied fix.
	 *
	 * @param string $backup_id The backup ID returned from apply().
	 *
	 * @return array Result data.
	 */
	public function rollback( string $backup_id ): array;
}
