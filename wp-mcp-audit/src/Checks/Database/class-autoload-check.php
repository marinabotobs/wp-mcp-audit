<?php
/**
 * Autoloaded options check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Database;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Autoload_Check
 *
 * Detects large autoloaded options that slow database queries.
 */
class Autoload_Check extends Abstract_Check {

	public function get_id(): string {
		return 'autoload';
	}

	public function get_category(): string {
		return 'Database';
	}

	public function get_label(): string {
		return 'Autoloaded Options';
	}

	public function run(): array {
		global $wpdb;

		$total_autoload_size = (int) $wpdb->get_var(
			"SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload = 'yes'"
		);

		$large_options = $wpdb->get_results(
			"SELECT option_name, LENGTH(option_value) AS size_bytes
			 FROM {$wpdb->options}
			 WHERE autoload = 'yes'
			 ORDER BY LENGTH(option_value) DESC
			 LIMIT 20"
		);

		$autoload_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE autoload = 'yes'"
		);

		$large_list = [];
		foreach ( $large_options as $opt ) {
			$large_list[] = [
				'option_name' => $opt->option_name,
				'size_bytes'  => (int) $opt->size_bytes,
				'size_human'  => size_format( (int) $opt->size_bytes ),
			];
		}

		$total_human = size_format( $total_autoload_size );

		$details = [
			'total_autoload_size'  => $total_autoload_size,
			'total_autoload_human' => $total_human,
			'autoload_count'       => $autoload_count,
			'largest_options'      => $large_list,
		];

		if ( $total_autoload_size > 2 * 1024 * 1024 ) {
			return $this->result(
				'critical',
				8,
				sprintf( 'Autoloaded options total %s. This severely impacts performance.', $total_human ),
				$details,
				[ 'id' => 'optimize-autoload', 'type' => 'manual' ]
			);
		}

		if ( $total_autoload_size > 800 * 1024 ) {
			return $this->result(
				'warning',
				6,
				sprintf( 'Autoloaded options total %s. Consider optimization.', $total_human ),
				$details,
				[ 'id' => 'optimize-autoload', 'type' => 'manual' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( 'Autoloaded options size is %s (%d options).', $total_human, $autoload_count ),
			$details
		);
	}
}
