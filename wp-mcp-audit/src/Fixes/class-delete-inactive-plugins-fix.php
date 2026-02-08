<?php
/**
 * Delete Inactive Plugins Fix.
 *
 * Deletes inactive plugins from the filesystem. Requires explicit confirmation.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Delete_Inactive_Plugins_Fix
 */
class Delete_Inactive_Plugins_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'delete_inactive_plugins';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_type(): string {
		return 'risky';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return 'Delete Inactive Plugins';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Permanently deletes inactive plugins from the filesystem. Requires explicit confirmation. Plugin files cannot be restored after deletion.';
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
		$all_plugins    = get_plugins();
		$active_plugins = get_option( 'active_plugins', [] );

		$inactive = [];
		foreach ( $all_plugins as $file => $data ) {
			if ( ! in_array( $file, $active_plugins, true ) ) {
				$plugin_dir  = WP_PLUGIN_DIR . '/' . dirname( $file );
				$dir_size    = $this->get_directory_size( $plugin_dir );

				$inactive[] = [
					'file'    => $file,
					'name'    => $data['Name'],
					'version' => $data['Version'],
					'size'    => size_format( $dir_size ),
				];
			}
		}

		return $this->success(
			sprintf( 'Found %d inactive plugins that can be deleted.', count( $inactive ) ),
			'',
			[
				'inactive_plugins' => $inactive,
				'warning'          => 'Deleting plugins is irreversible. Ensure you have backups before proceeding.',
				'requires'         => 'Pass confirm => true to apply.',
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		if ( empty( $params['confirm'] ) || true !== $params['confirm'] ) {
			return $this->error(
				'This is a risky operation. You must pass confirm => true to proceed.',
				[ 'hint' => 'Run preview() first to see what will be deleted.' ]
			);
		}

		$all_plugins    = get_plugins();
		$active_plugins = get_option( 'active_plugins', [] );

		$to_delete = [];
		foreach ( $all_plugins as $file => $data ) {
			if ( ! in_array( $file, $active_plugins, true ) ) {
				// Allow excluding specific plugins.
				if ( ! empty( $params['exclude'] ) && in_array( $file, (array) $params['exclude'], true ) ) {
					continue;
				}
				$to_delete[ $file ] = $data;
			}
		}

		if ( empty( $to_delete ) ) {
			return $this->success( 'No inactive plugins to delete.' );
		}

		// Backup plugin metadata (not files) for reference.
		$backup_id = $this->create_backup( [
			'deleted_plugins' => $to_delete,
		] );

		$deleted = [];
		$errors  = [];

		foreach ( $to_delete as $file => $data ) {
			$result = delete_plugins( [ $file ] );
			if ( is_wp_error( $result ) ) {
				$errors[] = [
					'file'  => $file,
					'error' => $result->get_error_message(),
				];
			} else {
				$deleted[] = [
					'file' => $file,
					'name' => $data['Name'],
				];
			}
		}

		$message = sprintf( 'Deleted %d inactive plugins.', count( $deleted ) );
		if ( ! empty( $errors ) ) {
			$message .= sprintf( ' %d plugins could not be deleted.', count( $errors ) );
		}

		return $this->success(
			$message,
			$backup_id,
			[
				'deleted' => $deleted,
				'errors'  => $errors,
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

		$plugins = $backup['data']['deleted_plugins'] ?? [];
		$this->delete_backup( $backup_id );

		$reinstall_info = [];
		foreach ( $plugins as $file => $data ) {
			$reinstall_info[] = [
				'name'    => $data['Name'],
				'version' => $data['Version'],
				'uri'     => $data['PluginURI'] ?? '',
			];
		}

		return $this->error(
			'Plugin files have been permanently deleted and cannot be automatically restored.',
			[
				'note'              => 'You must manually reinstall the following plugins:',
				'deleted_plugins'   => $reinstall_info,
				'wp_cli'            => 'wp plugin install <plugin-slug> --version=<version>',
			]
		);
	}

	/**
	 * Calculate directory size recursively.
	 *
	 * @param string $dir Directory path.
	 *
	 * @return int Size in bytes.
	 */
	private function get_directory_size( string $dir ): int {
		$size = 0;

		if ( ! is_dir( $dir ) ) {
			return is_file( $dir ) ? (int) filesize( $dir ) : 0;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::SELF_FIRST
		);

		foreach ( $iterator as $file ) {
			if ( $file->isFile() ) {
				$size += $file->getSize();
			}
		}

		return $size;
	}
}
