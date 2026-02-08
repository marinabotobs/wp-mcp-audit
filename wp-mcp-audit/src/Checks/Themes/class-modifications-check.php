<?php
/**
 * Theme modifications check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Themes;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Modifications_Check
 *
 * Detects direct modifications to theme files (outside of child themes).
 */
class Modifications_Check extends Abstract_Check {

	public function get_id(): string {
		return 'modifications';
	}

	public function get_category(): string {
		return 'Themes';
	}

	public function get_label(): string {
		return 'Theme Modifications';
	}

	public function run(): array {
		$theme     = wp_get_theme();
		$is_child  = (bool) $theme->parent();
		$theme_dir = $theme->get_stylesheet_directory();
		$mods      = get_theme_mods();
		$custom_css = wp_get_custom_css();

		$mod_count = is_array( $mods ) ? count( $mods ) : 0;
		$has_custom_css = ! empty( trim( $custom_css ) );

		$modified_core_files = [];
		if ( ! $is_child ) {
			$check_files = [ 'functions.php', 'header.php', 'footer.php', 'style.css' ];
			foreach ( $check_files as $file ) {
				$path = $theme_dir . '/' . $file;
				if ( file_exists( $path ) ) {
					$mtime = filemtime( $path );
					$theme_installed = $theme->get( 'LastUpdated' );
					if ( $mtime && $mtime > strtotime( '-30 days' ) ) {
						$modified_core_files[] = [
							'file'     => $file,
							'modified' => gmdate( 'c', $mtime ),
						];
					}
				}
			}
		}

		$details = [
			'is_child_theme'      => $is_child,
			'theme_mods_count'    => $mod_count,
			'has_custom_css'      => $has_custom_css,
			'recently_modified'   => $modified_core_files,
		];

		if ( ! $is_child && ! empty( $modified_core_files ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d theme file(s) recently modified without a child theme. Updates may overwrite changes.', count( $modified_core_files ) ),
				$details,
				[ 'id' => 'create-child-theme', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, 'No risky theme modifications detected.', $details );
	}
}
