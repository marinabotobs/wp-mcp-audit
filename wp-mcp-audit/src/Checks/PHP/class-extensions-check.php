<?php
/**
 * PHP extensions check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\PHP;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Extensions_Check
 *
 * Verifies required and recommended PHP extensions for WordPress.
 */
class Extensions_Check extends Abstract_Check {

	public function get_id(): string {
		return 'extensions';
	}

	public function get_category(): string {
		return 'PHP';
	}

	public function get_label(): string {
		return 'PHP Extensions';
	}

	public function run(): array {
		$required = [
			'curl'      => 'HTTP requests (updates, API calls)',
			'dom'       => 'XML/HTML parsing',
			'json'      => 'JSON encoding/decoding',
			'mbstring'  => 'Multibyte string handling',
			'mysqli'    => 'Database connectivity',
			'openssl'   => 'SSL/TLS encryption',
		];

		$recommended = [
			'exif'        => 'Image metadata reading',
			'gd'          => 'Image manipulation',
			'imagick'     => 'Advanced image processing',
			'intl'        => 'Internationalization',
			'sodium'      => 'Modern cryptography',
			'zip'         => 'Plugin/theme installation',
			'xml'         => 'XML parsing (feeds, sitemaps)',
			'xmlreader'   => 'XML stream reading',
			'opcache'     => 'Opcode caching for performance',
		];

		$missing_required    = [];
		$missing_recommended = [];

		foreach ( $required as $ext => $purpose ) {
			if ( ! extension_loaded( $ext ) ) {
				$missing_required[] = [ 'extension' => $ext, 'purpose' => $purpose ];
			}
		}

		foreach ( $recommended as $ext => $purpose ) {
			if ( ! extension_loaded( $ext ) ) {
				$missing_recommended[] = [ 'extension' => $ext, 'purpose' => $purpose ];
			}
		}

		$loaded = get_loaded_extensions();

		$details = [
			'loaded_count'        => count( $loaded ),
			'missing_required'    => $missing_required,
			'missing_recommended' => $missing_recommended,
		];

		if ( ! empty( $missing_required ) ) {
			return $this->result(
				'critical',
				9,
				sprintf( '%d required PHP extension(s) missing.', count( $missing_required ) ),
				$details,
				[ 'id' => 'install-php-extensions', 'type' => 'manual' ]
			);
		}

		if ( count( $missing_recommended ) > 3 ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d recommended PHP extension(s) missing.', count( $missing_recommended ) ),
				$details,
				[ 'id' => 'install-php-extensions', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $missing_recommended ) ) {
			return $this->result(
				'info',
				2,
				sprintf( '%d optional PHP extension(s) not loaded.', count( $missing_recommended ) ),
				$details
			);
		}

		return $this->result( 'good', 1, 'All required and recommended PHP extensions are loaded.', $details );
	}
}
