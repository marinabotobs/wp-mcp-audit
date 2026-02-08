<?php
/**
 * Parent theme check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Themes;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Parent_Theme_Check
 *
 * Checks that child theme parent exists and is compatible.
 */
class Parent_Theme_Check extends Abstract_Check {

	public function get_id(): string {
		return 'parent-theme';
	}

	public function get_category(): string {
		return 'Themes';
	}

	public function get_label(): string {
		return 'Parent Theme';
	}

	public function run(): array {
		$theme = wp_get_theme();

		if ( ! $theme->parent() ) {
			return $this->result(
				'good',
				1,
				'Active theme is not a child theme.',
				[ 'is_child_theme' => false ]
			);
		}

		$parent       = $theme->parent();
		$parent_exists = $parent && $parent->exists();

		$details = [
			'is_child_theme'   => true,
			'child_name'       => $theme->get( 'Name' ),
			'child_version'    => $theme->get( 'Version' ),
			'parent_name'      => $parent_exists ? $parent->get( 'Name' ) : $theme->get( 'Template' ),
			'parent_exists'    => $parent_exists,
			'parent_version'   => $parent_exists ? $parent->get( 'Version' ) : null,
		];

		if ( ! $parent_exists ) {
			return $this->result(
				'critical',
				9,
				sprintf( 'Parent theme "%s" is missing. Site may be broken.', $theme->get( 'Template' ) ),
				$details,
				[ 'id' => 'install-parent-theme', 'type' => 'manual' ]
			);
		}

		if ( $parent->errors() && is_wp_error( $parent->errors() ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( 'Parent theme "%s" has errors.', $parent->get( 'Name' ) ),
				$details,
				[ 'id' => 'fix-parent-theme', 'type' => 'manual' ]
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( 'Child theme "%s" with parent "%s" is properly configured.', $theme->get( 'Name' ), $parent->get( 'Name' ) ),
			$details
		);
	}
}
