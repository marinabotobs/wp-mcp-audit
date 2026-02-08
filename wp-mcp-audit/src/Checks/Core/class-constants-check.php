<?php
/**
 * WordPress constants audit.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Core;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Constants_Check
 *
 * Audits important wp-config constants.
 */
class Constants_Check extends Abstract_Check {

	public function get_id(): string {
		return 'constants';
	}

	public function get_category(): string {
		return 'Core';
	}

	public function get_label(): string {
		return 'WordPress Constants';
	}

	public function run(): array {
		$constants = [
			'ABSPATH'             => defined( 'ABSPATH' ) ? ABSPATH : null,
			'WP_CONTENT_DIR'      => defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : null,
			'WP_PLUGIN_DIR'       => defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : null,
			'UPLOADS'             => defined( 'UPLOADS' ) ? UPLOADS : null,
			'WP_MEMORY_LIMIT'     => defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : null,
			'WP_MAX_MEMORY_LIMIT' => defined( 'WP_MAX_MEMORY_LIMIT' ) ? WP_MAX_MEMORY_LIMIT : null,
			'DISALLOW_FILE_EDIT'  => defined( 'DISALLOW_FILE_EDIT' ) ? DISALLOW_FILE_EDIT : null,
			'DISALLOW_FILE_MODS'  => defined( 'DISALLOW_FILE_MODS' ) ? DISALLOW_FILE_MODS : null,
			'FORCE_SSL_ADMIN'     => defined( 'FORCE_SSL_ADMIN' ) ? FORCE_SSL_ADMIN : null,
			'WP_AUTO_UPDATE_CORE' => defined( 'WP_AUTO_UPDATE_CORE' ) ? WP_AUTO_UPDATE_CORE : null,
			'AUTOMATIC_UPDATER_DISABLED' => defined( 'AUTOMATIC_UPDATER_DISABLED' ) ? AUTOMATIC_UPDATER_DISABLED : null,
			'WP_POST_REVISIONS'   => defined( 'WP_POST_REVISIONS' ) ? WP_POST_REVISIONS : null,
			'EMPTY_TRASH_DAYS'    => defined( 'EMPTY_TRASH_DAYS' ) ? EMPTY_TRASH_DAYS : null,
		];

		$issues = [];

		if ( empty( $constants['DISALLOW_FILE_EDIT'] ) ) {
			$issues[] = 'DISALLOW_FILE_EDIT is not set. Theme/plugin editor is accessible.';
		}

		if ( empty( $constants['FORCE_SSL_ADMIN'] ) ) {
			$issues[] = 'FORCE_SSL_ADMIN is not enabled.';
		}

		if ( isset( $constants['AUTOMATIC_UPDATER_DISABLED'] ) && $constants['AUTOMATIC_UPDATER_DISABLED'] ) {
			$issues[] = 'Automatic updater is disabled.';
		}

		$details = [
			'constants' => $constants,
			'issues'    => $issues,
		];

		if ( count( $issues ) > 2 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d constant configuration issues found.', count( $issues ) ),
				$details,
				[ 'id' => 'fix-constants', 'type' => 'config' ]
			);
		}

		if ( count( $issues ) > 0 ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d constant recommendation(s).', count( $issues ) ),
				$details,
				[ 'id' => 'fix-constants', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'WordPress constants are well configured.', $details );
	}
}
