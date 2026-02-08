<?php
/**
 * Manual Update Fix.
 *
 * Provides step-by-step instructions for core, plugin, and theme updates.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Manual_Update_Fix
 */
class Manual_Update_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'manual_update';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_type(): string {
		return 'manual';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return 'Update Instructions (Core/Plugins/Themes)';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Provides step-by-step instructions for updating WordPress core, plugins, and themes. No changes are made automatically.';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_risk_level(): string {
		return 'medium';
	}

	/**
	 * {@inheritDoc}
	 */
	public function preview(): array {
		$updates = $this->gather_pending_updates();

		return $this->success(
			'Available updates detected.',
			'',
			$updates
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		$target = $params['target'] ?? 'all';
		$updates = $this->gather_pending_updates();
		$instructions = [];

		if ( in_array( $target, [ 'all', 'core' ], true ) && ! empty( $updates['core'] ) ) {
			$instructions['core'] = [
				'title' => 'WordPress Core Update',
				'steps' => [
					'1. Create a full backup of your site (files + database).',
					'2. Navigate to Dashboard > Updates.',
					'3. Click "Update to version ' . ( $updates['core']['new_version'] ?? 'latest' ) . '".',
					'4. Wait for the update to complete. Do not close the browser.',
					'5. Verify your site loads correctly after the update.',
					'6. Check for any plugin/theme compatibility issues.',
				],
				'wp_cli' => 'wp core update && wp core update-db',
			];
		}

		if ( in_array( $target, [ 'all', 'plugins' ], true ) && ! empty( $updates['plugins'] ) ) {
			$plugin_names = array_column( $updates['plugins'], 'name' );
			$instructions['plugins'] = [
				'title'   => 'Plugin Updates',
				'plugins' => $plugin_names,
				'steps'   => [
					'1. Create a backup of your site.',
					'2. Navigate to Dashboard > Updates or Plugins > Installed Plugins.',
					'3. Review the changelog for each plugin update.',
					'4. Update plugins one at a time for easier troubleshooting.',
					'5. After each update, verify site functionality.',
					'6. If issues occur, deactivate the recently updated plugin.',
				],
				'wp_cli'  => 'wp plugin update --all',
			];
		}

		if ( in_array( $target, [ 'all', 'themes' ], true ) && ! empty( $updates['themes'] ) ) {
			$theme_names = array_column( $updates['themes'], 'name' );
			$instructions['themes'] = [
				'title'  => 'Theme Updates',
				'themes' => $theme_names,
				'steps'  => [
					'1. Create a backup of your site, especially any theme customizations.',
					'2. If using a child theme, ensure customizations are in the child theme.',
					'3. Navigate to Dashboard > Updates or Appearance > Themes.',
					'4. Update each theme.',
					'5. After updating, review your site appearance for any issues.',
					'6. Re-apply any direct theme file modifications if necessary.',
				],
				'wp_cli' => 'wp theme update --all',
			];
		}

		if ( empty( $instructions ) ) {
			return $this->success( 'Everything is up to date. No updates needed.' );
		}

		return $this->success(
			'Update instructions generated. These are manual steps -- no changes have been made.',
			'',
			[ 'instructions' => $instructions ]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function rollback( string $backup_id ): array {
		return $this->error( 'Manual fix: no automated changes were made, so rollback is not applicable.' );
	}

	/**
	 * Gather all pending updates.
	 *
	 * @return array
	 */
	private function gather_pending_updates(): array {
		$updates = [];

		// Core updates.
		$core_updates = get_site_transient( 'update_core' );
		if ( ! empty( $core_updates->updates ) ) {
			foreach ( $core_updates->updates as $update ) {
				if ( 'upgrade' === ( $update->response ?? '' ) ) {
					$updates['core'] = [
						'current_version' => get_bloginfo( 'version' ),
						'new_version'     => $update->version ?? 'unknown',
					];
					break;
				}
			}
		}

		// Plugin updates.
		$plugin_updates = get_site_transient( 'update_plugins' );
		if ( ! empty( $plugin_updates->response ) ) {
			$all_plugins = get_plugins();
			foreach ( $plugin_updates->response as $file => $data ) {
				$updates['plugins'][] = [
					'file'            => $file,
					'name'            => $all_plugins[ $file ]['Name'] ?? $file,
					'current_version' => $all_plugins[ $file ]['Version'] ?? 'unknown',
					'new_version'     => $data->new_version ?? 'unknown',
				];
			}
		}

		// Theme updates.
		$theme_updates = get_site_transient( 'update_themes' );
		if ( ! empty( $theme_updates->response ) ) {
			foreach ( $theme_updates->response as $slug => $data ) {
				$theme = wp_get_theme( $slug );
				$updates['themes'][] = [
					'slug'            => $slug,
					'name'            => $theme->exists() ? $theme->get( 'Name' ) : $slug,
					'current_version' => $theme->exists() ? $theme->get( 'Version' ) : 'unknown',
					'new_version'     => $data['new_version'] ?? 'unknown',
				];
			}
		}

		return $updates;
	}
}
