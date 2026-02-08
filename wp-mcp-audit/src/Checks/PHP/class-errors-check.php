<?php
/**
 * PHP error reporting check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\PHP;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Errors_Check
 *
 * Checks PHP error reporting and display settings.
 */
class Errors_Check extends Abstract_Check {

	public function get_id(): string {
		return 'errors';
	}

	public function get_category(): string {
		return 'PHP';
	}

	public function get_label(): string {
		return 'PHP Error Reporting';
	}

	public function run(): array {
		$display_errors     = ini_get( 'display_errors' );
		$display_startup    = ini_get( 'display_startup_errors' );
		$error_reporting    = error_reporting();
		$log_errors         = ini_get( 'log_errors' );
		$error_log          = ini_get( 'error_log' );
		$expose_php         = ini_get( 'expose_php' );

		$details = [
			'display_errors'         => $display_errors,
			'display_startup_errors' => $display_startup,
			'error_reporting'        => $error_reporting,
			'log_errors'             => $log_errors,
			'error_log'              => $error_log,
			'expose_php'             => $expose_php,
		];

		$issues = [];

		if ( in_array( $display_errors, [ '1', 'On', 'stdout' ], true ) ) {
			$issues[] = 'display_errors is on. PHP errors visible to visitors.';
		}

		if ( ! in_array( $log_errors, [ '1', 'On' ], true ) ) {
			$issues[] = 'log_errors is off. Errors are not being logged.';
		}

		if ( in_array( $expose_php, [ '1', 'On' ], true ) ) {
			$issues[] = 'expose_php is on. PHP version exposed in headers.';
		}

		$details['issues'] = $issues;

		if ( ! empty( $issues ) && in_array( $display_errors, [ '1', 'On', 'stdout' ], true ) ) {
			return $this->result(
				'critical',
				8,
				'PHP errors are displayed to visitors. Security and UX risk.',
				$details,
				[ 'id' => 'fix-php-errors-display', 'type' => 'config' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d PHP error setting issue(s) found.', count( $issues ) ),
				$details,
				[ 'id' => 'fix-php-errors-display', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'PHP error settings are properly configured.', $details );
	}
}
