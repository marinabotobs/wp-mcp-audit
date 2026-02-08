<?php
/**
 * Settings Page.
 *
 * Admin settings page under Tools for WP MCP Audit configuration.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings_Page
 */
class Settings_Page {

	/**
	 * Option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wp_mcp_audit_settings';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const MENU_SLUG = 'wp-mcp-audit';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Add submenu page under Tools.
	 */
	public function add_menu_page(): void {
		add_management_page(
			__( 'WP MCP Audit', 'wp-mcp-audit' ),
			__( 'WP MCP Audit', 'wp-mcp-audit' ),
			'wp_mcp_audit_manage',
			self::MENU_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Register settings, sections, and fields.
	 */
	public function register_settings(): void {
		register_setting( self::MENU_SLUG, self::OPTION_NAME, [
			'type'              => 'array',
			'sanitize_callback' => [ $this, 'sanitize_settings' ],
			'default'           => self::get_defaults(),
		] );

		// General section.
		add_settings_section(
			'wp_mcp_audit_general',
			__( 'General', 'wp-mcp-audit' ),
			[ $this, 'render_general_section' ],
			self::MENU_SLUG
		);

		add_settings_field(
			'api_enabled',
			__( 'Enable API', 'wp-mcp-audit' ),
			[ $this, 'render_checkbox_field' ],
			self::MENU_SLUG,
			'wp_mcp_audit_general',
			[
				'field'       => 'api_enabled',
				'description' => __( 'Enable or disable the REST API endpoints.', 'wp-mcp-audit' ),
			]
		);

		// Rate Limiting section.
		add_settings_section(
			'wp_mcp_audit_rate_limiting',
			__( 'Rate Limiting', 'wp-mcp-audit' ),
			'__return_null',
			self::MENU_SLUG
		);

		add_settings_field(
			'rate_limit_read',
			__( 'Read Limit (per minute)', 'wp-mcp-audit' ),
			[ $this, 'render_number_field' ],
			self::MENU_SLUG,
			'wp_mcp_audit_rate_limiting',
			[
				'field'   => 'rate_limit_read',
				'min'     => 1,
				'max'     => 1000,
				'default' => 60,
			]
		);

		add_settings_field(
			'rate_limit_write',
			__( 'Write Limit (per minute)', 'wp-mcp-audit' ),
			[ $this, 'render_number_field' ],
			self::MENU_SLUG,
			'wp_mcp_audit_rate_limiting',
			[
				'field'   => 'rate_limit_write',
				'min'     => 1,
				'max'     => 1000,
				'default' => 10,
			]
		);

		// Logging section.
		add_settings_section(
			'wp_mcp_audit_logging',
			__( 'Logging', 'wp-mcp-audit' ),
			'__return_null',
			self::MENU_SLUG
		);

		add_settings_field(
			'log_retention_days',
			__( 'Log Retention (days)', 'wp-mcp-audit' ),
			[ $this, 'render_number_field' ],
			self::MENU_SLUG,
			'wp_mcp_audit_logging',
			[
				'field'   => 'log_retention_days',
				'min'     => 1,
				'max'     => 365,
				'default' => 30,
			]
		);
	}

	/**
	 * Render the settings page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'wp_mcp_audit_manage' ) ) {
			return;
		}

		$settings = wp_parse_args( get_option( self::OPTION_NAME, [] ), self::get_defaults() );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<div class="card" style="max-width: 600px; margin-bottom: 20px;">
				<h2><?php esc_html_e( 'Plugin Status', 'wp-mcp-audit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'API Status', 'wp-mcp-audit' ); ?></th>
						<td>
							<?php if ( ! empty( $settings['api_enabled'] ) ) : ?>
								<span style="color: green;">&#9679;</span> <?php esc_html_e( 'Enabled', 'wp-mcp-audit' ); ?>
							<?php else : ?>
								<span style="color: red;">&#9679;</span> <?php esc_html_e( 'Disabled', 'wp-mcp-audit' ); ?>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'API Endpoint', 'wp-mcp-audit' ); ?></th>
						<td><code><?php echo esc_url( rest_url( 'wp-mcp-audit/v1/' ) ); ?></code></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Version', 'wp-mcp-audit' ); ?></th>
						<td><?php echo esc_html( WP_MCP_AUDIT_VERSION ); ?></td>
					</tr>
				</table>
			</div>

			<form action="options.php" method="post">
				<?php
				settings_fields( self::MENU_SLUG );
				do_settings_sections( self::MENU_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render the General section description.
	 */
	public function render_general_section(): void {
		echo '<p>' . esc_html__( 'Configure the general plugin settings.', 'wp-mcp-audit' ) . '</p>';
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_checkbox_field( array $args ): void {
		$settings = wp_parse_args( get_option( self::OPTION_NAME, [] ), self::get_defaults() );
		$field    = $args['field'];
		$value    = ! empty( $settings[ $field ] ) ? 1 : 0;
		?>
		<label>
			<input type="checkbox"
				name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field . ']' ); ?>"
				value="1"
				<?php checked( $value, 1 ); ?>
			/>
			<?php if ( ! empty( $args['description'] ) ) : ?>
				<?php echo esc_html( $args['description'] ); ?>
			<?php endif; ?>
		</label>
		<?php
	}

	/**
	 * Render a number input field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_number_field( array $args ): void {
		$settings = wp_parse_args( get_option( self::OPTION_NAME, [] ), self::get_defaults() );
		$field    = $args['field'];
		$value    = $settings[ $field ] ?? $args['default'];
		?>
		<input type="number"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			min="<?php echo esc_attr( $args['min'] ); ?>"
			max="<?php echo esc_attr( $args['max'] ); ?>"
			class="small-text"
		/>
		<?php
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array $input Raw input.
	 *
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ): array {
		$sanitized = [];

		$sanitized['api_enabled']        = ! empty( $input['api_enabled'] ) ? 1 : 0;
		$sanitized['rate_limit_read']    = isset( $input['rate_limit_read'] ) ? max( 1, min( 1000, (int) $input['rate_limit_read'] ) ) : 60;
		$sanitized['rate_limit_write']   = isset( $input['rate_limit_write'] ) ? max( 1, min( 1000, (int) $input['rate_limit_write'] ) ) : 10;
		$sanitized['log_retention_days'] = isset( $input['log_retention_days'] ) ? max( 1, min( 365, (int) $input['log_retention_days'] ) ) : 30;

		return $sanitized;
	}

	/**
	 * Get default settings.
	 *
	 * @return array
	 */
	public static function get_defaults(): array {
		return [
			'api_enabled'        => 1,
			'rate_limit_read'    => 60,
			'rate_limit_write'   => 10,
			'log_retention_days' => 30,
		];
	}
}
