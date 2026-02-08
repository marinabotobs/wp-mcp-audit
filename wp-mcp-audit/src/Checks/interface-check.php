<?php
/**
 * Check interface.
 *
 * All diagnostic checks must implement this interface.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks;

defined( 'ABSPATH' ) || exit;

/**
 * Interface Check
 */
interface Check {

	/**
	 * Get the unique identifier for this check.
	 *
	 * @return string
	 */
	public function get_id(): string;

	/**
	 * Get the category this check belongs to.
	 *
	 * @return string
	 */
	public function get_category(): string;

	/**
	 * Get the human-readable label for this check.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * Run the diagnostic check.
	 *
	 * @return array Standardized result array.
	 */
	public function run(): array;
}
