<?php
/**
 * PHP error log check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\PHP;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Error_Log_Check
 *
 * Parses recent PHP error log entries.
 */
class Error_Log_Check extends Abstract_Check {

	public function get_id(): string {
		return 'error-log';
	}

	public function get_category(): string {
		return 'PHP';
	}

	public function get_label(): string {
		return 'PHP Error Log';
	}

	public function run(): array {
		$log_path = ini_get( 'error_log' );
		$wp_debug_log = WP_CONTENT_DIR . '/debug.log';

		$paths_checked = [];
		$errors        = [];
		$log_size      = 0;

		foreach ( [ $log_path, $wp_debug_log ] as $path ) {
			if ( ! $path || ! file_exists( $path ) || ! is_readable( $path ) ) {
				continue;
			}

			$paths_checked[] = $path;
			$size            = filesize( $path );
			$log_size       += $size;

			$lines = $this->tail_file( $path, 50 );
			$fatal_count   = 0;
			$warning_count = 0;

			foreach ( $lines as $line ) {
				if ( stripos( $line, 'Fatal error' ) !== false ) {
					$fatal_count++;
				} elseif ( stripos( $line, 'Warning' ) !== false ) {
					$warning_count++;
				}
			}

			$errors[] = [
				'path'          => $path,
				'size_bytes'    => $size,
				'size_human'    => size_format( $size ),
				'fatal_recent'  => $fatal_count,
				'warning_recent' => $warning_count,
				'last_lines'    => array_slice( $lines, -5 ),
			];
		}

		$details = [
			'paths_checked' => $paths_checked,
			'total_size'    => $log_size,
			'logs'          => $errors,
		];

		if ( empty( $paths_checked ) ) {
			return $this->result(
				'info',
				2,
				'No accessible error log found.',
				$details
			);
		}

		$total_fatals = array_sum( array_column( $errors, 'fatal_recent' ) );

		if ( $total_fatals > 0 ) {
			return $this->result(
				'critical',
				8,
				sprintf( '%d fatal error(s) found in recent log entries.', $total_fatals ),
				$details,
				[ 'id' => 'investigate-fatal-errors', 'type' => 'manual' ]
			);
		}

		if ( $log_size > 100 * 1024 * 1024 ) {
			return $this->result(
				'warning',
				5,
				sprintf( 'Error log is large (%s). Consider rotating.', size_format( $log_size ) ),
				$details,
				[ 'id' => 'rotate-error-log', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, 'Error log is clean.', $details );
	}

	private function tail_file( string $path, int $lines ): array {
		$file = new \SplFileObject( $path, 'r' );
		$file->seek( PHP_INT_MAX );
		$total = $file->key();

		$start = max( 0, $total - $lines );
		$result = [];

		$file->seek( $start );
		while ( ! $file->eof() ) {
			$line = trim( $file->fgets() );
			if ( '' !== $line ) {
				$result[] = $line;
			}
		}

		return $result;
	}
}
