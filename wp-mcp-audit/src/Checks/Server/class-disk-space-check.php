<?php
/**
 * Disk space check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Server;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Disk_Space_Check
 *
 * Checks available disk space.
 */
class Disk_Space_Check extends Abstract_Check {

	public function get_id(): string {
		return 'disk-space';
	}

	public function get_category(): string {
		return 'Server';
	}

	public function get_label(): string {
		return 'Disk Space';
	}

	public function run(): array {
		$path       = ABSPATH;
		$free       = @disk_free_space( $path );
		$total      = @disk_total_space( $path );

		if ( false === $free || false === $total || 0 === $total ) {
			return $this->result(
				'info',
				2,
				'Unable to determine disk space.',
				[ 'path' => $path ]
			);
		}

		$used            = $total - $free;
		$percent_used    = round( ( $used / $total ) * 100, 1 );
		$free_mb         = round( $free / 1024 / 1024 );

		$upload_dir      = wp_upload_dir();
		$uploads_path    = $upload_dir['basedir'] ?? '';
		$uploads_size    = $this->dir_size( $uploads_path );

		$details = [
			'total_bytes'      => $total,
			'free_bytes'       => $free,
			'used_bytes'       => $used,
			'percent_used'     => $percent_used,
			'total_human'      => size_format( $total ),
			'free_human'       => size_format( $free ),
			'uploads_size'     => size_format( $uploads_size ),
		];

		if ( $percent_used > 95 || $free_mb < 500 ) {
			return $this->result(
				'critical',
				9,
				sprintf( 'Disk nearly full: %.1f%% used, %s free.', $percent_used, size_format( $free ) ),
				$details,
				[ 'id' => 'free-disk-space', 'type' => 'manual' ]
			);
		}

		if ( $percent_used > 85 ) {
			return $this->result(
				'warning',
				6,
				sprintf( 'Disk usage at %.1f%%. %s free.', $percent_used, size_format( $free ) ),
				$details,
				[ 'id' => 'free-disk-space', 'type' => 'manual' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( 'Disk usage: %.1f%% (%s free).', $percent_used, size_format( $free ) ),
			$details
		);
	}

	private function dir_size( string $path ): int {
		if ( ! $path || ! is_dir( $path ) ) {
			return 0;
		}

		$size = 0;
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $path, \RecursiveDirectoryIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::LEAVES_ONLY
		);

		$count = 0;
		foreach ( $iterator as $file ) {
			if ( $file->isFile() ) {
				$size += $file->getSize();
				$count++;
				if ( $count > 10000 ) {
					break; // Limit iteration for large directories.
				}
			}
		}

		return $size;
	}
}
