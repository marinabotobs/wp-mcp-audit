<?php
/**
 * Abilities Registrar.
 *
 * Registers custom capabilities and the Auditor role.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Abilities;

defined( 'ABSPATH' ) || exit;

/**
 * Class Abilities_Registrar
 */
class Abilities_Registrar {

	/**
	 * Custom capabilities.
	 *
	 * @var string[]
	 */
	const CAPABILITIES = [
		'wp_mcp_audit_read',
		'wp_mcp_audit_fix_safe',
		'wp_mcp_audit_fix_risky',
		'wp_mcp_audit_manage',
	];

	/**
	 * Auditor role slug.
	 *
	 * @var string
	 */
	const AUDITOR_ROLE = 'wp_mcp_auditor';

	/**
	 * Register capabilities and create the auditor role.
	 * Called on plugin activation.
	 */
	public static function register_capabilities(): void {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::CAPABILITIES as $cap ) {
				$admin->add_cap( $cap, true );
			}
		}
	}

	/**
	 * Create the Auditor role with limited capabilities.
	 * Called on plugin activation.
	 */
	public static function create_auditor_role(): void {
		add_role(
			self::AUDITOR_ROLE,
			__( 'Auditor', 'wp-mcp-audit' ),
			[
				'read'                   => true,
				'wp_mcp_audit_read'      => true,
				'wp_mcp_audit_fix_safe'  => true,
				'wp_mcp_audit_fix_risky' => false,
				'wp_mcp_audit_manage'    => false,
			]
		);
	}

	/**
	 * Remove all custom capabilities from all roles.
	 * Called on plugin uninstall.
	 */
	public static function remove_capabilities(): void {
		global $wp_roles;

		if ( ! isset( $wp_roles ) ) {
			$wp_roles = new \WP_Roles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}

		foreach ( $wp_roles->role_objects as $role ) {
			foreach ( self::CAPABILITIES as $cap ) {
				$role->remove_cap( $cap );
			}
		}
	}

	/**
	 * Remove the Auditor role.
	 * Called on plugin uninstall.
	 */
	public static function remove_auditor_role(): void {
		remove_role( self::AUDITOR_ROLE );
	}
}
