<?php
/**
 * API Keys Page.
 *
 * Admin page for managing API keys under Tools > API Keys.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Admin;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Security\Api_Key_Manager;

/**
 * Class Api_Keys_Page
 */
class Api_Keys_Page {

	/**
	 * Page slug.
	 *
	 * @var string
	 */
	const MENU_SLUG = 'wp-mcp-audit-api-keys';

	/**
	 * API Key Manager instance.
	 *
	 * @var Api_Key_Manager
	 */
	private Api_Key_Manager $key_manager;

	/**
	 * Constructor.
	 *
	 * @param Api_Key_Manager|null $key_manager Optional key manager instance.
	 */
	public function __construct( ?Api_Key_Manager $key_manager = null ) {
		$this->key_manager = $key_manager ?? new Api_Key_Manager();
	}

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
		add_action( 'admin_init', [ $this, 'handle_actions' ] );
	}

	/**
	 * Add submenu page under Tools.
	 */
	public function add_menu_page(): void {
		add_management_page(
			__( 'API Keys - WP MCP Audit', 'wp-mcp-audit' ),
			__( 'API Keys', 'wp-mcp-audit' ),
			'wp_mcp_audit_manage',
			self::MENU_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Handle form submissions.
	 */
	public function handle_actions(): void {
		if ( ! isset( $_POST['wp_mcp_audit_key_action'] ) ) {
			return;
		}

		if ( ! current_user_can( 'wp_mcp_audit_manage' ) ) {
			return;
		}

		$action = sanitize_text_field( wp_unslash( $_POST['wp_mcp_audit_key_action'] ) );

		if ( 'generate' === $action ) {
			$this->handle_generate();
		} elseif ( 'revoke' === $action ) {
			$this->handle_revoke();
		}
	}

	/**
	 * Handle key generation.
	 */
	private function handle_generate(): void {
		check_admin_referer( 'wp_mcp_audit_generate_key' );

		$label       = isset( $_POST['key_label'] ) ? sanitize_text_field( wp_unslash( $_POST['key_label'] ) ) : '';
		$permissions = isset( $_POST['key_permissions'] ) && is_array( $_POST['key_permissions'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['key_permissions'] ) )
			: [];

		if ( empty( $label ) ) {
			add_settings_error( 'wp_mcp_audit_keys', 'empty_label', __( 'Please provide a label for the API key.', 'wp-mcp-audit' ) );
			return;
		}

		if ( empty( $permissions ) ) {
			add_settings_error( 'wp_mcp_audit_keys', 'no_permissions', __( 'Please select at least one permission.', 'wp-mcp-audit' ) );
			return;
		}

		$result = $this->key_manager->generate_key( $label, $permissions );

		set_transient( 'wp_mcp_audit_new_key_' . get_current_user_id(), $result['key'], 60 );

		add_settings_error(
			'wp_mcp_audit_keys',
			'key_generated',
			__( 'API key generated successfully. Copy it now - it will not be shown again.', 'wp-mcp-audit' ),
			'success'
		);
	}

	/**
	 * Handle key revocation.
	 */
	private function handle_revoke(): void {
		check_admin_referer( 'wp_mcp_audit_revoke_key' );

		$key_id = isset( $_POST['key_id'] ) ? sanitize_text_field( wp_unslash( $_POST['key_id'] ) ) : '';

		if ( empty( $key_id ) ) {
			return;
		}

		if ( $this->key_manager->revoke_key( $key_id ) ) {
			add_settings_error(
				'wp_mcp_audit_keys',
				'key_revoked',
				__( 'API key revoked successfully.', 'wp-mcp-audit' ),
				'success'
			);
		} else {
			add_settings_error( 'wp_mcp_audit_keys', 'revoke_failed', __( 'Failed to revoke API key.', 'wp-mcp-audit' ) );
		}
	}

	/**
	 * Render the API Keys page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'wp_mcp_audit_manage' ) ) {
			return;
		}

		$keys    = $this->key_manager->get_keys();
		$new_key = get_transient( 'wp_mcp_audit_new_key_' . get_current_user_id() );

		if ( false !== $new_key ) {
			delete_transient( 'wp_mcp_audit_new_key_' . get_current_user_id() );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'API Keys - WP MCP Audit', 'wp-mcp-audit' ); ?></h1>

			<?php settings_errors( 'wp_mcp_audit_keys' ); ?>

			<?php if ( false !== $new_key ) : ?>
				<div class="notice notice-warning">
					<p><strong><?php esc_html_e( 'Your new API key (copy it now, it will not be shown again):', 'wp-mcp-audit' ); ?></strong></p>
					<p><code style="font-size: 14px; padding: 8px; display: inline-block; background: #f0f0f1; user-select: all;"><?php echo esc_html( $new_key ); ?></code></p>
				</div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Generate New Key', 'wp-mcp-audit' ); ?></h2>
			<form method="post" action="">
				<?php wp_nonce_field( 'wp_mcp_audit_generate_key' ); ?>
				<input type="hidden" name="wp_mcp_audit_key_action" value="generate" />

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="key_label"><?php esc_html_e( 'Label', 'wp-mcp-audit' ); ?></label>
						</th>
						<td>
							<input type="text" id="key_label" name="key_label" class="regular-text" required />
							<p class="description"><?php esc_html_e( 'A descriptive name for this API key.', 'wp-mcp-audit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Permissions', 'wp-mcp-audit' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( Api_Key_Manager::VALID_PERMISSIONS as $perm ) : ?>
									<label>
										<input type="checkbox" name="key_permissions[]" value="<?php echo esc_attr( $perm ); ?>" />
										<?php echo esc_html( ucfirst( str_replace( '_', ' ', $perm ) ) ); ?>
									</label><br />
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Generate API Key', 'wp-mcp-audit' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Existing Keys', 'wp-mcp-audit' ); ?></h2>

			<?php if ( empty( $keys ) ) : ?>
				<p><?php esc_html_e( 'No API keys have been generated yet.', 'wp-mcp-audit' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Label', 'wp-mcp-audit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Permissions', 'wp-mcp-audit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Created', 'wp-mcp-audit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Last Used', 'wp-mcp-audit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Actions', 'wp-mcp-audit' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $keys as $key_id => $key_data ) : ?>
							<tr>
								<td><?php echo esc_html( $key_data['label'] ); ?></td>
								<td>
									<?php
									echo esc_html(
										implode( ', ', array_map(
											function ( $p ) {
												return ucfirst( str_replace( '_', ' ', $p ) );
											},
											$key_data['permissions']
										) )
									);
									?>
								</td>
								<td><?php echo esc_html( $key_data['created_at'] ); ?></td>
								<td><?php echo $key_data['last_used'] ? esc_html( $key_data['last_used'] ) : esc_html__( 'Never', 'wp-mcp-audit' ); ?></td>
								<td>
									<form method="post" action="" style="display: inline;">
										<?php wp_nonce_field( 'wp_mcp_audit_revoke_key' ); ?>
										<input type="hidden" name="wp_mcp_audit_key_action" value="revoke" />
										<input type="hidden" name="key_id" value="<?php echo esc_attr( $key_id ); ?>" />
										<?php
										submit_button(
											__( 'Revoke', 'wp-mcp-audit' ),
											'delete small',
											'submit',
											false,
											[ 'onclick' => 'return confirm("' . esc_js( __( 'Are you sure you want to revoke this API key?', 'wp-mcp-audit' ) ) . '");' ]
										);
										?>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
