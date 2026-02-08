<?php
/**
 * WooCommerce templates check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\WooCommerce;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Templates_Check
 *
 * Checks for overridden WooCommerce templates and their compatibility.
 */
class Templates_Check extends Abstract_Check {

	public function get_id(): string {
		return 'templates';
	}

	public function get_category(): string {
		return 'WooCommerce';
	}

	public function get_label(): string {
		return 'WooCommerce Templates';
	}

	public function run(): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( 'info', 1, 'WooCommerce is not installed.', [ 'installed' => false ] );
		}

		$template_path = get_stylesheet_directory() . '/woocommerce/';
		$overrides     = [];
		$outdated      = [];

		if ( is_dir( $template_path ) ) {
			$iterator = new \RecursiveIteratorIterator(
				new \RecursiveDirectoryIterator( $template_path, \RecursiveDirectoryIterator::SKIP_DOTS )
			);

			foreach ( $iterator as $file ) {
				if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
					continue;
				}

				$relative    = str_replace( $template_path, '', $file->getPathname() );
				$core_file   = WC()->plugin_path() . '/templates/' . $relative;
				$is_outdated = false;

				if ( file_exists( $core_file ) ) {
					$override_version = $this->get_template_version( $file->getPathname() );
					$core_version     = $this->get_template_version( $core_file );

					if ( $override_version && $core_version && version_compare( $override_version, $core_version, '<' ) ) {
						$is_outdated = true;
						$outdated[] = [
							'template'         => $relative,
							'override_version' => $override_version,
							'core_version'     => $core_version,
						];
					}
				}

				$overrides[] = [
					'template'   => $relative,
					'is_outdated' => $is_outdated,
				];
			}
		}

		$details = [
			'override_count' => count( $overrides ),
			'outdated_count' => count( $outdated ),
			'outdated'       => $outdated,
			'overrides'      => array_slice( $overrides, 0, 20 ),
		];

		if ( ! empty( $outdated ) ) {
			return $this->result(
				'warning',
				7,
				sprintf( '%d overridden WooCommerce template(s) are outdated.', count( $outdated ) ),
				$details,
				[ 'id' => 'update-wc-templates', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $overrides ) ) {
			return $this->result(
				'info',
				2,
				sprintf( '%d WooCommerce template override(s) found. All up to date.', count( $overrides ) ),
				$details
			);
		}

		return $this->result( 'good', 1, 'No WooCommerce template overrides.', $details );
	}

	private function get_template_version( string $file_path ): ?string {
		$content = file_get_contents( $file_path );
		if ( preg_match( '/@version\s+(\S+)/i', $content, $match ) ) {
			return $match[1];
		}
		return null;
	}
}
