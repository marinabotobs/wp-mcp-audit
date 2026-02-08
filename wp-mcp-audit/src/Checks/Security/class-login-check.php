<?php
/**
 * Login security check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Security;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Login_Check
 *
 * Checks login security (limit attempts, 2FA availability).
 */
class Login_Check extends Abstract_Check {

	public function get_id(): string {
		return 'login';
	}

	public function get_category(): string {
		return 'Security';
	}

	public function get_label(): string {
		return 'Login Security';
	}

	public function run(): array {
		$issues = [];

		// Check for common login security plugins.
		$active      = get_option( 'active_plugins', [] );
		$has_limiter = false;
		$has_2fa     = false;

		$limiter_plugins = [
			'limit-login-attempts-reloaded',
			'loginizer',
			'wordfence',
			'sucuri-scanner',
			'ithemes-security',
			'all-in-one-wp-security-and-firewall',
			'defender-security',
		];

		$twofa_plugins = [
			'two-factor',
			'wordfence',
			'google-authenticator',
			'miniOrange-2-factor-authentication',
			'duo-wordpress',
		];

		foreach ( $active as $plugin ) {
			$slug = dirname( $plugin );
			if ( in_array( $slug, $limiter_plugins, true ) ) {
				$has_limiter = true;
			}
			if ( in_array( $slug, $twofa_plugins, true ) ) {
				$has_2fa = true;
			}
		}

		if ( ! $has_limiter ) {
			$issues[] = 'No login rate-limiting plugin detected. Brute force attacks are possible.';
		}

		if ( ! $has_2fa ) {
			$issues[] = 'No two-factor authentication plugin detected.';
		}

		// Check for admin user with ID 1 using 'admin' username.
		$admin_user = get_user_by( 'login', 'admin' );
		if ( $admin_user ) {
			$issues[] = 'Default "admin" username exists. This is commonly targeted.';
		}

		$details = [
			'has_login_limiter' => $has_limiter,
			'has_2fa'           => $has_2fa,
			'admin_user_exists' => (bool) $admin_user,
			'issues'            => $issues,
		];

		if ( count( $issues ) >= 3 ) {
			return $this->result(
				'critical',
				8,
				'Multiple login security weaknesses detected.',
				$details,
				[ 'id' => 'harden-login', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d login security recommendation(s).', count( $issues ) ),
				$details,
				[ 'id' => 'harden-login', 'type' => 'manual' ]
			);
		}

		return $this->result( 'good', 1, 'Login security is well configured.', $details );
	}
}
