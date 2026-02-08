<?php
/**
 * Update Option Fix.
 *
 * Safely updates a WordPress option with automatic backup of the old value.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Update_Option_Fix
 */
class Update_Option_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'update_option';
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
		return 'Update WordPress Option';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Safely updates a WordPress option value with backup of the previous value for rollback.';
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
		return $this->success(
			'Preview: provide option_name and new_value parameters to update a WordPress option.',
			'',
			[
				'required_params' => [
					'option_name' => 'The option key to update.',
					'new_value'   => 'The new value to set.',
				],
				'example'         => [
					'option_name' => 'blogdescription',
					'new_value'   => 'My Updated Tagline',
				],
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		if ( empty( $params['option_name'] ) ) {
			return $this->error( 'Missing required parameter: option_name.' );
		}

		if ( ! array_key_exists( 'new_value', $params ) ) {
			return $this->error( 'Missing required parameter: new_value.' );
		}

		$option_name = sanitize_key( $params['option_name'] );
		$new_value   = $params['new_value'];

		// Block modification of critical security options.
		$blocked = [ 'siteurl', 'home', 'admin_email', 'users_can_register', 'default_role' ];
		if ( in_array( $option_name, $blocked, true ) ) {
			return $this->error( "Option '{$option_name}' is protected and cannot be modified via this fix." );
		}

		$old_value = get_option( $option_name );
		$backup_id = $this->create_backup( [
			'option_name' => $option_name,
			'old_value'   => $old_value,
		] );

		$updated = update_option( $option_name, $new_value );

		if ( ! $updated && get_option( $option_name ) !== $new_value ) {
			$this->delete_backup( $backup_id );
			return $this->error( "Failed to update option '{$option_name}'." );
		}

		return $this->success(
			"Option '{$option_name}' updated successfully.",
			$backup_id,
			[
				'option_name' => $option_name,
				'old_value'   => $old_value,
				'new_value'   => $new_value,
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

		$option_name = $backup['data']['option_name'];
		$old_value   = $backup['data']['old_value'];

		update_option( $option_name, $old_value );
		$this->delete_backup( $backup_id );

		return $this->success(
			"Option '{$option_name}' restored to previous value.",
			'',
			[
				'option_name'    => $option_name,
				'restored_value' => $old_value,
			]
		);
	}
}
