<?php
/**
 * Main plugin class.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Registry\Check_Registry;
use WpMcpAudit\Registry\Fix_Registry;
use WpMcpAudit\Api\Diagnostics_Controller;
use WpMcpAudit\Api\Fixes_Controller;
use WpMcpAudit\Api\Files_Controller;
use WpMcpAudit\Api\Database_Controller;
use WpMcpAudit\Api\Sites_Controller;
use WpMcpAudit\Api\WooCommerce_Controller;
use WpMcpAudit\Security\Audit_Logger;
use WpMcpAudit\Admin\Settings_Page;
use WpMcpAudit\Admin\Api_Keys_Page;
use WpMcpAudit\Abilities\Abilities_Registrar;

/**
 * Plugin singleton.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Check registry.
	 *
	 * @var Check_Registry
	 */
	private Check_Registry $check_registry;

	/**
	 * Fix registry.
	 *
	 * @var Fix_Registry
	 */
	private Fix_Registry $fix_registry;

	/**
	 * Private constructor for singleton.
	 */
	private function __construct() {
		$this->check_registry = new Check_Registry();
		$this->fix_registry   = new Fix_Registry();
	}

	/**
	 * Get singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the plugin. Hooked to plugins_loaded.
	 */
	public static function init(): void {
		$plugin = self::instance();

		// Auto-discover checks and fixes.
		$plugin->check_registry->auto_discover();
		$plugin->fix_registry->auto_discover();

		// Register REST API routes.
		add_action( 'rest_api_init', [ $plugin, 'register_routes' ] );

		// Register admin pages.
		if ( is_admin() ) {
			$settings_page = new Settings_Page();
			$settings_page->register();

			$api_keys_page = new Api_Keys_Page();
			$api_keys_page->register();
		}

		// Register audit log cleanup cron callback.
		add_action( Audit_Logger::CRON_HOOK, [ Audit_Logger::class, 'cron_cleanup' ] );
	}

	/**
	 * Register REST API routes.
	 */
	public function register_routes(): void {
		$diagnostics = new Diagnostics_Controller( $this->check_registry );
		$diagnostics->register_routes();

		$fixes = new Fixes_Controller( $this->fix_registry );
		$fixes->register_routes();

		$sites = new Sites_Controller();
		$sites->register_routes();

		$files = new Files_Controller();
		$files->register_routes();

		$database = new Database_Controller();
		$database->register_routes();

		$woocommerce = new WooCommerce_Controller();
		$woocommerce->register_routes();
	}

	/**
	 * Get the check registry.
	 *
	 * @return Check_Registry
	 */
	public function check_registry(): Check_Registry {
		return $this->check_registry;
	}

	/**
	 * Get the fix registry.
	 *
	 * @return Fix_Registry
	 */
	public function fix_registry(): Fix_Registry {
		return $this->fix_registry;
	}

	/**
	 * Plugin activation.
	 */
	public static function activate(): void {
		self::create_tables();
		Audit_Logger::create_table();
		Abilities_Registrar::register_capabilities();
		Abilities_Registrar::create_auditor_role();
		Audit_Logger::schedule_cleanup();
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation.
	 */
	public static function deactivate(): void {
		// Clean up transients.
		global $wpdb;
		$wpdb->query(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wp_mcp_audit_%' OR option_name LIKE '_transient_timeout_wp_mcp_audit_%'"
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		Audit_Logger::unschedule_cleanup();
		flush_rewrite_rules();
	}

	/**
	 * Create custom database tables.
	 */
	private static function create_tables(): void {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'mcp_audit_log';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			check_id varchar(100) NOT NULL,
			category varchar(50) NOT NULL,
			status varchar(20) NOT NULL,
			severity tinyint(2) unsigned NOT NULL DEFAULT 0,
			description text NOT NULL,
			details longtext,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY check_id (check_id),
			KEY category (category),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

}
