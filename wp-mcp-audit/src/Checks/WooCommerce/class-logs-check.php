<?php
/**
 * WooCommerce logs check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Logs_Check
 *
 * Checks recent WooCommerce error logs.
 */
class Logs_Check extends Abstract_Check {

	public function get_id(): string {
		return 'logs';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'WooCommerce Logs';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( 'info', 1, 'WooCommerce is not installed.', [ 'installed' => false ] );
		}

		$log_dir = WC_LOG_DIR;

		if ( ! is_dir( $log_dir ) ) {
			return $this->result( 'info', 2, 'WooCommerce log directory does not exist.', [ 'log_dir' => $log_dir ] );
		}

		$log_files  = glob( $log_dir . '*.log' );
		$total_size = 0;
		$recent     = [];
		$error_count = 0;

		if ( is_array( $log_files ) ) {
			foreach ( $log_files as $file ) {
				$size       = filesize( $file );
				$total_size += $size;
				$basename   = basename( $file );
				$mtime      = filemtime( $file );

				// Only inspect recent logs (last 7 days).
				if ( $mtime > strtotime( '-7 days' ) ) {
					$content = file_get_contents( $file );
					$errors  = substr_count( strtolower( $content ), 'error' );
					$error_count += $errors;

					$recent[] = [
						'file'       => $basename,
						'size'       => size_format( $size ),
						'modified'   => gmdate( 'c', $mtime ),
						'errors'     => $errors,
					];
				}
			}
		}

		$details = [
			'log_dir'      => $log_dir,
			'total_files'  => count( $log_files ?: [] ),
			'total_size'   => size_format( $total_size ),
			'recent_logs'  => array_slice( $recent, 0, 10 ),
			'recent_errors' => $error_count,
		];

		if ( $error_count > 100 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d errors in recent WooCommerce logs. Investigate issues.', $error_count ),
				$details,
				[ 'id' => 'investigate-wc-errors', 'type' => 'manual' ]
			);
		}

		if ( $total_size > 100 * 1024 * 1024 ) {
			return $this->result(
				'info',
				3,
				sprintf( 'WooCommerce logs total %s. Consider cleanup.', size_format( $total_size ) ),
				$details,
				[ 'id' => 'clean-wc-logs', 'type' => 'automatic' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( '%d log file(s), %s total.', count( $log_files ?: [] ), size_format( $total_size ) ),
			$details
		);
	}
}
