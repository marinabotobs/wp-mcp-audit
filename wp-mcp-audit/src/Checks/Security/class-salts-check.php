<?php
/**
 * Authentication salts check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Security;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Salts_Check
 *
 * Checks auth keys and salts for proper configuration.
 */
class Salts_Check extends Abstract_Check {

	public function get_id(): string {
		return 'salts';
	}

	public function get_category(): string {
		return 'Security';
	}

	public function get_label(): string {
		return 'Authentication Salts';
	}

	public function run(): array {
		$salt_constants = [
			'AUTH_KEY',
			'SECURE_AUTH_KEY',
			'LOGGED_IN_KEY',
			'NONCE_KEY',
			'AUTH_SALT',
			'SECURE_AUTH_SALT',
			'LOGGED_IN_SALT',
			'NONCE_SALT',
		];

		$default_value = 'put your unique phrase here';
		$issues        = [];
		$salt_status   = [];

		foreach ( $salt_constants as $const ) {
			$defined = defined( $const );
			$value   = $defined ? constant( $const ) : '';
			$is_default = ( $value === $default_value || empty( $value ) );
			$is_weak    = $defined && strlen( $value ) < 32;

			$salt_status[ $const ] = [
				'defined'    => $defined,
				'is_default' => $is_default,
				'is_weak'    => $is_weak,
				'length'     => strlen( $value ),
			];

			if ( ! $defined || $is_default ) {
				$issues[] = sprintf( '%s is not properly set.', $const );
			} elseif ( $is_weak ) {
				$issues[] = sprintf( '%s appears weak (only %d chars).', $const, strlen( $value ) );
			}
		}

		// Check for duplicate values.
		$values = [];
		foreach ( $salt_constants as $const ) {
			if ( defined( $const ) ) {
				$val = constant( $const );
				if ( isset( $values[ $val ] ) ) {
					$issues[] = sprintf( '%s and %s share the same value.', $values[ $val ], $const );
				}
				$values[ $val ] = $const;
			}
		}

		$details = [
			'salt_status' => $salt_status,
			'issues'      => $issues,
		];

		if ( count( $issues ) > 4 ) {
			return $this->result(
				'critical',
				9,
				'Multiple authentication salts are missing or weak. Sessions are insecure.',
				$details,
				[ 'id' => 'regenerate-salts', 'type' => 'config' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d authentication salt issue(s) found.', count( $issues ) ),
				$details,
				[ 'id' => 'regenerate-salts', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'All authentication salts are properly configured.', $details );
	}
}
