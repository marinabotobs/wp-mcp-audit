<?php
/**
 * Abstract check base class.
 *
 * Provides common response formatting for all diagnostic checks.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks;

defined( 'ABSPATH' ) || exit;

/**
 * Class Abstract_Check
 */
abstract class Abstract_Check implements Check {

	/**
	 * Build a standardized result array.
	 *
	 * @param string     $status      One of: good, warning, critical, info.
	 * @param int        $severity    Severity from 1 (low) to 10 (critical).
	 * @param string     $description Human-readable description of the finding.
	 * @param array      $details     Additional structured details.
	 * @param array|null $fix         Fix reference: ['id' => '...', 'type' => '...'] or null.
	 *
	 * @return array
	 */
	protected function result( string $status, int $severity, string $description, array $details = [], ?array $fix = null ): array {
		return [
			'id'          => $this->get_id(),
			'category'    => $this->get_category(),
			'label'       => $this->get_label(),
			'status'      => $status,
			'severity'    => $severity,
			'description' => $description,
			'details'     => $details,
			'fix'         => $fix,
			'timestamp'   => gmdate( 'c' ),
		];
	}
}
