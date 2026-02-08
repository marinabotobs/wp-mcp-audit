<?php
/**
 * Plugin Name: WP MCP Audit
 * Plugin URI:  https://github.com/OBSTechnologies/wp-mcp-audit
 * Description: Security and performance auditing for WordPress via MCP (Model Context Protocol).
 * Version:     1.0.0
 * Author:      OBS Technologies
 * Author URI:  https://obtechnologies.gr
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-mcp-audit
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * @package WpMcpAudit
 */

defined( 'ABSPATH' ) || exit;

// PHP version check.
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action( 'admin_notices', function () {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'WP MCP Audit requires PHP 7.4 or higher. Please upgrade your PHP version.', 'wp-mcp-audit' )
		);
	} );
	return;
}

// Plugin constants.
define( 'WP_MCP_AUDIT_VERSION', '1.0.0' );
define( 'WP_MCP_AUDIT_FILE', __FILE__ );
define( 'WP_MCP_AUDIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_MCP_AUDIT_URL', plugin_dir_url( __FILE__ ) );

// Autoloader.
require_once WP_MCP_AUDIT_DIR . 'includes/class-autoloader.php';
WpMcpAudit\Autoloader::register();

// Activation / Deactivation.
register_activation_hook( __FILE__, [ WpMcpAudit\Plugin::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ WpMcpAudit\Plugin::class, 'deactivate' ] );

// Bootstrap.
add_action( 'plugins_loaded', [ WpMcpAudit\Plugin::class, 'init' ] );
