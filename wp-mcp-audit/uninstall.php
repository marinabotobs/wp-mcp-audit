<?php
/**
 * Uninstall handler for WP MCP Audit.
 *
 * Removes all plugin data: custom tables, options, roles, and capabilities.
 *
 * @package WpMcpAudit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Drop audit log table.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mcp_audit_log" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Delete all plugin options.
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_wp_mcp_audit_%'"
); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wp_mcp_audit_%'"
); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Remove custom capabilities from all roles.
$capabilities = [
	'wp_mcp_audit_read',
	'wp_mcp_audit_fix_safe',
	'wp_mcp_audit_fix_risky',
	'wp_mcp_audit_manage',
];

$roles = wp_roles();
foreach ( $roles->role_objects as $role ) {
	foreach ( $capabilities as $cap ) {
		$role->remove_cap( $cap );
	}
}

// Remove custom Auditor role.
remove_role( 'wp_mcp_auditor' );
