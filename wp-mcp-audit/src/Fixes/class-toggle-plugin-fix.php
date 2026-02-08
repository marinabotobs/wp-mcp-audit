<?php
/**
 * Toggle Plugin Fix.
 *
 * Enables or disables a specified plugin.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Toggle_Plugin_Fix
 */
class Toggle_Plugin_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'toggle_plugin';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_type(): string {
		return 'auto';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return 'Toggle Plugin';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Activates or deactivates a specified plugin, with automatic state backup for rollback.';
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
		$active_plugins = get_option( 'active_plugins', [] );
		$all_plugins    = get_plugins();

		$plugin_list = [];
		foreach ( $all_plugins as $file => $data ) {
			$plugin_list[] = [
				'file'    => $file,
				'name'    => $data['Name'],
				'version' => $data['Version'],
				'active'  => in_array( $file, $active_plugins, true ),
			];
		}

		return $this->success(
			'Preview: available plugins and their current state.',
			'',
			[ 'plugins' => $plugin_list ]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		if ( empty( $params['plugin'] ) ) {
			return $this->error( 'Missing required parameter: plugin (plugin file path, e.g. "akismet/akismet.php").' );
		}

		$plugin = sanitize_text_field( $params['plugin'] );
		$action = $params['action'] ?? 'deactivate';

		if ( ! in_array( $action, [ 'activate', 'deactivate' ], true ) ) {
			return $this->error( 'Invalid action. Must be "activate" or "deactivate".' );
		}

		// Verify plugin exists.
		$all_plugins = get_plugins();
		if ( ! isset( $all_plugins[ $plugin ] ) ) {
			return $this->error( "Plugin not found: {$plugin}" );
		}

		$was_active = is_plugin_active( $plugin );
		$backup_id  = $this->create_backup( [
			'plugin'     => $plugin,
			'was_active' => $was_active,
		] );

		if ( 'activate' === $action ) {
			if ( $was_active ) {
				return $this->success( "Plugin '{$plugin}' is already active.", $backup_id );
			}
			$result = activate_plugin( $plugin );
			if ( is_wp_error( $result ) ) {
				$this->delete_backup( $backup_id );
				return $this->error( "Failed to activate plugin: {$result->get_error_message()}" );
			}
		} else {
			if ( ! $was_active ) {
				return $this->success( "Plugin '{$plugin}' is already inactive.", $backup_id );
			}
			deactivate_plugins( $plugin );
		}

		return $this->success(
			"Plugin '{$plugin}' has been {$action}d.",
			$backup_id,
			[
				'plugin'         => $plugin,
				'action'         => $action,
				'previous_state' => $was_active ? 'active' : 'inactive',
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function rollback( string $backup_id ): array {
		$backup = $this->get_backup( $backup_id );
		if ( ! $backup ) {
			return $this->error( 'Backup not found or expired.' );
		}

		$plugin     = $backup['data']['plugin'];
		$was_active = $backup['data']['was_active'];

		if ( $was_active ) {
			$result = activate_plugin( $plugin );
			if ( is_wp_error( $result ) ) {
				return $this->error( "Failed to reactivate plugin: {$result->get_error_message()}" );
			}
		} else {
			deactivate_plugins( $plugin );
		}

		$this->delete_backup( $backup_id );

		return $this->success(
			"Plugin '{$plugin}' restored to previous state.",
			'',
			[ 'restored_state' => $was_active ? 'active' : 'inactive' ]
		);
	}
}
