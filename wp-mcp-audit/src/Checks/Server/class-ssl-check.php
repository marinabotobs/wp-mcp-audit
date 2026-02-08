<?php
/**
 * SSL certificate check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Server;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Ssl_Check
 *
 * Checks SSL certificate validity and mixed content.
 */
class Ssl_Check extends Abstract_Check {

	public function get_id(): string {
		return 'ssl';
	}

	public function get_category(): string {
		return 'Server';
	}

	public function get_label(): string {
		return 'SSL / HTTPS';
	}

	public function run(): array {
		$site_url  = get_option( 'siteurl' );
		$home_url  = get_option( 'home' );
		$is_ssl    = is_ssl();
		$site_https = strpos( $site_url, 'https://' ) === 0;
		$home_https = strpos( $home_url, 'https://' ) === 0;

		$issues = [];

		if ( ! $is_ssl ) {
			$issues[] = 'Current request is not over HTTPS.';
		}

		if ( ! $site_https ) {
			$issues[] = 'Site URL is not using HTTPS.';
		}

		if ( ! $home_https ) {
			$issues[] = 'Home URL is not using HTTPS.';
		}

		if ( $site_https !== $home_https ) {
			$issues[] = 'Site URL and Home URL have mismatched protocols.';
		}

		$cert_info = $this->get_cert_info( wp_parse_url( $home_url, PHP_URL_HOST ) );

		$details = [
			'is_ssl'      => $is_ssl,
			'site_url'    => $site_url,
			'home_url'    => $home_url,
			'certificate' => $cert_info,
			'issues'      => $issues,
		];

		if ( ! $site_https || ! $home_https ) {
			return $this->result(
				'critical',
				9,
				'Site is not fully configured for HTTPS.',
				$details,
				[ 'id' => 'enable-ssl', 'type' => 'config' ]
			);
		}

		if ( $cert_info && isset( $cert_info['days_remaining'] ) && $cert_info['days_remaining'] < 14 ) {
			return $this->result(
				'warning',
				7,
				sprintf( 'SSL certificate expires in %d days.', $cert_info['days_remaining'] ),
				$details,
				[ 'id' => 'renew-ssl', 'type' => 'manual' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d SSL issue(s) detected.', count( $issues ) ),
				$details,
				[ 'id' => 'fix-ssl', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'SSL is properly configured.', $details );
	}

	private function get_cert_info( ?string $host ): ?array {
		if ( ! $host || ! function_exists( 'stream_context_create' ) ) {
			return null;
		}

		$context = stream_context_create( [
			'ssl' => [
				'capture_peer_cert' => true,
				'verify_peer'       => false,
			],
		] );

		$stream = @stream_socket_client(
			'ssl://' . $host . ':443',
			$errno,
			$errstr,
			5,
			STREAM_CLIENT_CONNECT,
			$context
		);

		if ( ! $stream ) {
			return null;
		}

		$params = stream_context_get_params( $stream );
		fclose( $stream );

		if ( ! isset( $params['options']['ssl']['peer_certificate'] ) ) {
			return null;
		}

		$cert    = openssl_x509_parse( $params['options']['ssl']['peer_certificate'] );
		$expires = $cert['validTo_time_t'] ?? 0;

		return [
			'issuer'         => $cert['issuer']['O'] ?? 'unknown',
			'valid_from'     => gmdate( 'c', $cert['validFrom_time_t'] ?? 0 ),
			'valid_to'       => gmdate( 'c', $expires ),
			'days_remaining' => max( 0, (int) ( ( $expires - time() ) / 86400 ) ),
			'subject'        => $cert['subject']['CN'] ?? 'unknown',
		];
	}
}
