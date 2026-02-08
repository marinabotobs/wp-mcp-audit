<?php
/**
 * Rate Limiter.
 *
 * Transient-based rate limiting per API key or IP address.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class Rate_Limiter
 */
class Rate_Limiter {

	/**
	 * Default rate limits per type.
	 *
	 * @var array<string, int>
	 */
	const DEFAULT_LIMITS = [
		'read'  => 60,
		'write' => 10,
	];

	/**
	 * Window size in seconds.
	 *
	 * @var int
	 */
	const WINDOW_SECONDS = 60;

	/**
	 * Check if a request is within rate limits.
	 *
	 * @param string $identifier IP address or API key ID.
	 * @param string $type       Request type: 'read' or 'write'.
	 *
	 * @return array{allowed: bool, remaining: int, reset_at: int, retry_after: int}
	 */
	public function check( string $identifier, string $type = 'read' ): array {
		$limit       = $this->get_limit( $type );
		$transient   = $this->get_transient_data( $identifier, $type );
		$count       = $transient['count'];
		$reset_at    = $transient['reset_at'];
		$remaining   = max( 0, $limit - $count );
		$retry_after = max( 0, $reset_at - time() );

		return [
			'allowed'     => $count < $limit,
			'remaining'   => $remaining,
			'reset_at'    => $reset_at,
			'retry_after' => $retry_after,
		];
	}

	/**
	 * Record a request against the rate limit.
	 *
	 * @param string $identifier IP address or API key ID.
	 * @param string $type       Request type: 'read' or 'write'.
	 */
	public function record( string $identifier, string $type = 'read' ): void {
		$key       = $this->transient_key( $identifier, $type );
		$transient = $this->get_transient_data( $identifier, $type );

		$transient['count']++;
		set_transient( $key, $transient, self::WINDOW_SECONDS );
	}

	/**
	 * Get remaining requests for an identifier.
	 *
	 * @param string $identifier IP address or API key ID.
	 * @param string $type       Request type: 'read' or 'write'.
	 *
	 * @return int
	 */
	public function get_remaining( string $identifier, string $type = 'read' ): int {
		$limit     = $this->get_limit( $type );
		$transient = $this->get_transient_data( $identifier, $type );

		return max( 0, $limit - $transient['count'] );
	}

	/**
	 * Get the configured limit for a given type.
	 *
	 * @param string $type Request type.
	 *
	 * @return int
	 */
	private function get_limit( string $type ): int {
		$settings = get_option( 'wp_mcp_audit_settings', [] );

		if ( 'read' === $type && ! empty( $settings['rate_limit_read'] ) ) {
			return (int) $settings['rate_limit_read'];
		}

		if ( 'write' === $type && ! empty( $settings['rate_limit_write'] ) ) {
			return (int) $settings['rate_limit_write'];
		}

		return self::DEFAULT_LIMITS[ $type ] ?? 60;
	}

	/**
	 * Build the transient key for a given identifier and type.
	 *
	 * @param string $identifier IP or key ID.
	 * @param string $type       Request type.
	 *
	 * @return string
	 */
	private function transient_key( string $identifier, string $type ): string {
		$safe_id = substr( md5( $identifier ), 0, 12 );
		return "wp_mcp_audit_rate_{$type}_{$safe_id}";
	}

	/**
	 * Get existing transient data or initialize a new window.
	 *
	 * @param string $identifier IP or key ID.
	 * @param string $type       Request type.
	 *
	 * @return array{count: int, reset_at: int}
	 */
	private function get_transient_data( string $identifier, string $type ): array {
		$key  = $this->transient_key( $identifier, $type );
		$data = get_transient( $key );

		if ( false === $data || ! is_array( $data ) || empty( $data['reset_at'] ) ) {
			return [
				'count'    => 0,
				'reset_at' => time() + self::WINDOW_SECONDS,
			];
		}

		return $data;
	}
}
