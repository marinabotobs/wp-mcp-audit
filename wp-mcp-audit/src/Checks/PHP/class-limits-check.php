<?php
/**
 * PHP limits check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\PHP;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Limits_Check
 *
 * Checks memory_limit, max_execution_time, upload_max_filesize, and post_max_size.
 */
class Limits_Check extends Abstract_Check {

	public function get_id(): string {
		return 'limits';
	}

	public function get_category(): string {
		return 'PHP';
	}

	public function get_label(): string {
		return 'PHP Limits';
	}

	public function run(): array {
		$limits = [
			'memory_limit'        => [
				'current'     => ini_get( 'memory_limit' ),
				'recommended' => '256M',
			],
			'max_execution_time'  => [
				'current'     => ini_get( 'max_execution_time' ),
				'recommended' => '300',
			],
			'upload_max_filesize' => [
				'current'     => ini_get( 'upload_max_filesize' ),
				'recommended' => '64M',
			],
			'post_max_size'       => [
				'current'     => ini_get( 'post_max_size' ),
				'recommended' => '64M',
			],
			'max_input_vars'      => [
				'current'     => ini_get( 'max_input_vars' ),
				'recommended' => '3000',
			],
		];

		$issues = [];

		if ( $this->to_bytes( $limits['memory_limit']['current'] ) < $this->to_bytes( '128M' ) ) {
			$issues[] = sprintf( 'memory_limit is %s (minimum 128M recommended).', $limits['memory_limit']['current'] );
		}

		if ( (int) $limits['max_execution_time']['current'] > 0 && (int) $limits['max_execution_time']['current'] < 30 ) {
			$issues[] = sprintf( 'max_execution_time is %ss (30s+ recommended).', $limits['max_execution_time']['current'] );
		}

		if ( $this->to_bytes( $limits['upload_max_filesize']['current'] ) < $this->to_bytes( '8M' ) ) {
			$issues[] = sprintf( 'upload_max_filesize is %s (8M+ recommended).', $limits['upload_max_filesize']['current'] );
		}

		$upload_size = $this->to_bytes( $limits['upload_max_filesize']['current'] );
		$post_size   = $this->to_bytes( $limits['post_max_size']['current'] );
		if ( $upload_size > $post_size ) {
			$issues[] = 'upload_max_filesize exceeds post_max_size. Uploads will be limited by post_max_size.';
		}

		if ( (int) $limits['max_input_vars']['current'] < 1000 ) {
			$issues[] = sprintf( 'max_input_vars is %s (1000+ recommended).', $limits['max_input_vars']['current'] );
		}

		$details = [
			'limits' => $limits,
			'issues' => $issues,
		];

		if ( count( $issues ) > 2 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d PHP limit(s) below recommended values.', count( $issues ) ),
				$details,
				[ 'id' => 'adjust-php-limits', 'type' => 'config' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d PHP limit recommendation(s).', count( $issues ) ),
				$details,
				[ 'id' => 'adjust-php-limits', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'PHP limits are within recommended ranges.', $details );
	}

	private function to_bytes( string $value ): int {
		$value = trim( $value );
		$last  = strtolower( substr( $value, -1 ) );
		$num   = (int) $value;

		switch ( $last ) {
			case 'g':
				$num *= 1024 * 1024 * 1024;
				break;
			case 'm':
				$num *= 1024 * 1024;
				break;
			case 'k':
				$num *= 1024;
				break;
		}

		return $num;
	}
}
