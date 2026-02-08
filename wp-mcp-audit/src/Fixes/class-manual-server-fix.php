<?php
/**
 * Manual Server Fix.
 *
 * Provides instructions for server-level changes: PHP upgrade, file permissions,
 * .htaccess configuration, and SSL setup.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Manual_Server_Fix
 */
class Manual_Server_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'manual_server';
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
		return 'Server Configuration Instructions';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Provides instructions for PHP upgrades, file permissions, .htaccess, and SSL configuration. No changes are made automatically.';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_risk_level(): string {
		return 'high';
	}

	/**
	 * {@inheritDoc}
	 */
	public function preview(): array {
		$server_info = [
			'php_version'     => PHP_VERSION,
			'php_recommended' => '8.2',
			'server_software' => sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ?? 'unknown' ) ),
			'is_ssl'          => is_ssl(),
			'abspath'         => ABSPATH,
		];

		return $this->success(
			'Current server environment information.',
			'',
			$server_info
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		$topic = $params['topic'] ?? 'all';
		$instructions = [];

		if ( in_array( $topic, [ 'all', 'php' ], true ) ) {
			$instructions['php_upgrade'] = $this->get_php_instructions();
		}

		if ( in_array( $topic, [ 'all', 'permissions' ], true ) ) {
			$instructions['file_permissions'] = $this->get_permissions_instructions();
		}

		if ( in_array( $topic, [ 'all', 'htaccess' ], true ) ) {
			$instructions['htaccess'] = $this->get_htaccess_instructions();
		}

		if ( in_array( $topic, [ 'all', 'ssl' ], true ) ) {
			$instructions['ssl'] = $this->get_ssl_instructions();
		}

		return $this->success(
			'Server configuration instructions generated. These are manual steps -- no changes have been made.',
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
	 * Get PHP upgrade instructions.
	 *
	 * @return array
	 */
	private function get_php_instructions(): array {
		return [
			'title'           => 'PHP Version Upgrade',
			'current_version' => PHP_VERSION,
			'recommended'     => '8.2+',
			'steps'           => [
				'1. Check plugin/theme PHP compatibility before upgrading.',
				'2. Create a full site backup (files + database).',
				'3. Contact your hosting provider or use cPanel/Plesk to change PHP version.',
				'   - cPanel: Select PHP Version > Choose PHP 8.2 or higher.',
				'   - Plesk: Websites & Domains > PHP Settings > Select version.',
				'4. After switching, test your site thoroughly.',
				'5. Check error logs at: ' . ini_get( 'error_log' ),
				'6. If issues occur, switch back to the previous PHP version.',
			],
			'wp_cli_check'    => 'wp eval "echo phpversion();"',
		];
	}

	/**
	 * Get file permissions instructions.
	 *
	 * @return array
	 */
	private function get_permissions_instructions(): array {
		return [
			'title' => 'File Permissions',
			'steps' => [
				'1. Connect to your server via SSH or SFTP.',
				'2. Set directory permissions to 755:',
				'   find ' . ABSPATH . ' -type d -exec chmod 755 {} \\;',
				'3. Set file permissions to 644:',
				'   find ' . ABSPATH . ' -type f -exec chmod 644 {} \\;',
				'4. Secure wp-config.php:',
				'   chmod 600 ' . ABSPATH . 'wp-config.php',
				'5. Secure .htaccess:',
				'   chmod 644 ' . ABSPATH . '.htaccess',
				'6. Set wp-content/uploads to 755:',
				'   chmod -R 755 ' . WP_CONTENT_DIR . '/uploads',
				'7. Ensure the web server user owns the files (typically www-data or apache).',
			],
			'recommended' => [
				'directories'   => '755',
				'files'         => '644',
				'wp-config.php' => '600',
				'.htaccess'     => '644',
			],
		];
	}

	/**
	 * Get .htaccess instructions.
	 *
	 * @return array
	 */
	private function get_htaccess_instructions(): array {
		return [
			'title' => '.htaccess Security Hardening',
			'steps' => [
				'1. Back up your current .htaccess file.',
				'2. Add the following rules to your .htaccess file:',
			],
			'rules' => [
				'disable_directory_browsing' => [
					'description' => 'Prevent directory listing',
					'code'        => 'Options -Indexes',
				],
				'protect_wp_config'          => [
					'description' => 'Block access to wp-config.php',
					'code'        => "<files wp-config.php>\norder allow,deny\ndeny from all\n</files>",
				],
				'block_xmlrpc'               => [
					'description' => 'Disable XML-RPC (if not needed)',
					'code'        => "<files xmlrpc.php>\norder allow,deny\ndeny from all\n</files>",
				],
				'security_headers'           => [
					'description' => 'Add security headers',
					'code'        => "<IfModule mod_headers.c>\nHeader set X-Content-Type-Options \"nosniff\"\nHeader set X-Frame-Options \"SAMEORIGIN\"\nHeader set X-XSS-Protection \"1; mode=block\"\nHeader set Referrer-Policy \"strict-origin-when-cross-origin\"\n</IfModule>",
				],
			],
		];
	}

	/**
	 * Get SSL instructions.
	 *
	 * @return array
	 */
	private function get_ssl_instructions(): array {
		return [
			'title'      => 'SSL/HTTPS Configuration',
			'current'    => is_ssl() ? 'SSL is active' : 'SSL is NOT active',
			'steps'      => [
				'1. Obtain an SSL certificate:',
				'   - Free: Use Let\'s Encrypt via your hosting panel or Certbot.',
				'   - Paid: Purchase from a certificate authority.',
				'2. Install the certificate via your hosting control panel.',
				'3. Update WordPress URLs:',
				'   - Navigate to Settings > General.',
				'   - Change both WordPress Address and Site Address to https://.',
				'4. Add HTTPS redirect to .htaccess:',
				'   RewriteEngine On',
				'   RewriteCond %{HTTPS} off',
				'   RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]',
				'5. Update wp-config.php (if behind a reverse proxy):',
				'   define(\'FORCE_SSL_ADMIN\', true);',
				'6. Search-replace old HTTP URLs in database:',
				'   wp search-replace "http://yourdomain.com" "https://yourdomain.com" --dry-run',
				'7. Test your SSL configuration at ssllabs.com/ssltest/',
			],
			'wp_cli'     => 'wp option update siteurl "https://yourdomain.com" && wp option update home "https://yourdomain.com"',
		];
	}
}
