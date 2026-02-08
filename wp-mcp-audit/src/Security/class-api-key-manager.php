<?php
/**
 * API Key Manager.
 *
 * Generates, validates, and revokes API keys for the REST API.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class Api_Key_Manager
 */
class Api_Key_Manager {

	/**
	 * Option name for stored API keys.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wp_mcp_audit_api_keys';

	/**
	 * Valid permission values.
	 *
	 * @var string[]
	 */
	const VALID_PERMISSIONS = [ 'read', 'fix_safe', 'fix_risky', 'manage' ];

	/**
	 * Generate a new API key.
	 *
	 * @param string   $label       Human-readable label for the key.
	 * @param string[] $permissions Array of permission strings.
	 *
	 * @return array{key: string, key_id: string} The plaintext key (shown once) and its ID.
	 */
	public function generate_key( string $label, array $permissions ): array {
		$permissions = array_intersect( $permissions, self::VALID_PERMISSIONS );
		$key_id      = wp_generate_uuid4();
		$raw_key     = 'wmca_' . bin2hex( random_bytes( 24 ) );

		$keys = $this->get_stored_keys();

		$keys[ $key_id ] = [
			'hash'        => wp_hash_password( $raw_key ),
			'label'       => sanitize_text_field( $label ),
			'created_at'  => current_time( 'mysql', true ),
			'last_used'   => null,
			'permissions' => array_values( $permissions ),
		];

		update_option( self::OPTION_NAME, $keys, false );

		return [
			'key'    => $raw_key,
			'key_id' => $key_id,
		];
	}

	/**
	 * Validate an API key and return its permissions.
	 *
	 * @param string $raw_key The plaintext API key.
	 *
	 * @return array{key_id: string, label: string, permissions: string[]}|false Key data or false if invalid.
	 */
	public function validate_key( string $raw_key ) {
		$keys = $this->get_stored_keys();

		foreach ( $keys as $key_id => $data ) {
			if ( wp_check_password( $raw_key, $data['hash'] ) ) {
				// Update last_used timestamp.
				$keys[ $key_id ]['last_used'] = current_time( 'mysql', true );
				update_option( self::OPTION_NAME, $keys, false );

				return [
					'key_id'      => $key_id,
					'label'       => $data['label'],
					'permissions' => $data['permissions'],
				];
			}
		}

		return false;
	}

	/**
	 * Revoke an API key by its ID.
	 *
	 * @param string $key_id The key UUID.
	 *
	 * @return bool True if the key was found and revoked.
	 */
	public function revoke_key( string $key_id ): bool {
		$keys = $this->get_stored_keys();

		if ( ! isset( $keys[ $key_id ] ) ) {
			return false;
		}

		unset( $keys[ $key_id ] );
		update_option( self::OPTION_NAME, $keys, false );

		return true;
	}

	/**
	 * Get all keys (metadata only, no hashes).
	 *
	 * @return array[] Array of key metadata keyed by key_id.
	 */
	public function get_keys(): array {
		$keys   = $this->get_stored_keys();
		$result = [];

		foreach ( $keys as $key_id => $data ) {
			$result[ $key_id ] = [
				'key_id'      => $key_id,
				'label'       => $data['label'],
				'created_at'  => $data['created_at'],
				'last_used'   => $data['last_used'],
				'permissions' => $data['permissions'],
			];
		}

		return $result;
	}

	/**
	 * Get stored keys from the database.
	 *
	 * @return array
	 */
	private function get_stored_keys(): array {
		$keys = get_option( self::OPTION_NAME, [] );
		return is_array( $keys ) ? $keys : [];
	}
}
