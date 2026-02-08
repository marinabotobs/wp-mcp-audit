<?php
/**
 * Abstract fix base class.
 *
 * Provides backup/restore helpers for all fix implementations.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Abstract_Fix
 */
abstract class Abstract_Fix implements Fix {

	/**
	 * Option prefix for backups.
	 *
	 * @var string
	 */
	private const BACKUP_PREFIX = '_wp_mcp_audit_backup_';

	/**
	 * Backup expiration in seconds (24 hours).
	 *
	 * @var int
	 */
	private const BACKUP_TTL = 86400;

	/**
	 * Create a backup of data before applying a fix.
	 *
	 * @param mixed $data Data to back up.
	 *
	 * @return string Backup ID.
	 */
	protected function create_backup( $data ): string {
		$backup_id = wp_generate_uuid4();

		$backup = [
			'fix_id'     => $this->get_id(),
			'data'       => $data,
			'created_at' => time(),
			'expires_at' => time() + self::BACKUP_TTL,
		];

		update_option( self::BACKUP_PREFIX . $backup_id, $backup, false );

		return $backup_id;
	}

	/**
	 * Retrieve backup data.
	 *
	 * @param string $backup_id The backup ID.
	 *
	 * @return array|null Backup data or null if not found/expired.
	 */
	protected function get_backup( string $backup_id ): ?array {
		$backup = get_option( self::BACKUP_PREFIX . $backup_id );

		if ( ! is_array( $backup ) ) {
			return null;
		}

		// Check expiration.
		if ( isset( $backup['expires_at'] ) && time() > $backup['expires_at'] ) {
			$this->delete_backup( $backup_id );
			return null;
		}

		return $backup;
	}

	/**
	 * Delete a backup.
	 *
	 * @param string $backup_id The backup ID.
	 */
	protected function delete_backup( string $backup_id ): void {
		delete_option( self::BACKUP_PREFIX . $backup_id );
	}

	/**
	 * Build a success result from applying a fix.
	 *
	 * @param string $message   Success message.
	 * @param string $backup_id Backup ID for rollback.
	 * @param array  $details   Additional details.
	 *
	 * @return array
	 */
	protected function success( string $message, string $backup_id = '', array $details = [] ): array {
		return [
			'success'   => true,
			'fix_id'    => $this->get_id(),
			'message'   => $message,
			'backup_id' => $backup_id,
			'details'   => $details,
			'timestamp' => gmdate( 'c' ),
		];
	}

	/**
	 * Build an error result.
	 *
	 * @param string $message Error message.
	 * @param array  $details Additional details.
	 *
	 * @return array
	 */
	protected function error( string $message, array $details = [] ): array {
		return [
			'success'   => false,
			'fix_id'    => $this->get_id(),
			'message'   => $message,
			'backup_id' => '',
			'details'   => $details,
			'timestamp' => gmdate( 'c' ),
		];
	}
}
