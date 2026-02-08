<?php
/**
 * User enumeration check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Security;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Enumeration_Check
 *
 * Checks for user enumeration protection.
 */
class Enumeration_Check extends Abstract_Check {

	public function get_id(): string {
		return 'enumeration';
	}

	public function get_category(): string {
		return 'Security';
	}

	public function get_label(): string {
		return 'User Enumeration';
	}

	public function run(): array {
		$rest_users_accessible = true;
		$author_archives       = true;

		// Check if REST API users endpoint is restricted.
		$rest_url = rest_url( 'wp/v2/users' );
		$response = wp_remote_get( $rest_url, [
			'timeout'   => 5,
			'sslverify' => false,
		] );

		if ( ! is_wp_error( $response ) ) {
			$code = wp_remote_retrieve_response_code( $response );
			$rest_users_accessible = ( 200 === $code );
		}

		// Check if author query parameter is blocked.
		$author_url = add_query_arg( 'author', '1', home_url( '/' ) );
		$author_response = wp_remote_get( $author_url, [
			'timeout'     => 5,
			'sslverify'   => false,
			'redirection' => 0,
		] );

		if ( ! is_wp_error( $author_response ) ) {
			$code = wp_remote_retrieve_response_code( $author_response );
			$author_archives = in_array( $code, [ 200, 301, 302 ], true );
		}

		$details = [
			'rest_users_accessible' => $rest_users_accessible,
			'author_archives'       => $author_archives,
		];

		$issues = [];
		if ( $rest_users_accessible ) {
			$issues[] = 'REST API users endpoint is publicly accessible.';
		}
		if ( $author_archives ) {
			$issues[] = 'Author archives allow user enumeration via ?author=N.';
		}

		$details['issues'] = $issues;

		if ( count( $issues ) === 2 ) {
			return $this->result(
				'warning',
				6,
				'User enumeration is possible via REST API and author archives.',
				$details,
				[ 'id' => 'block-enumeration', 'type' => 'config' ]
			);
		}

		if ( ! empty( $issues ) ) {
			return $this->result(
				'info',
				4,
				$issues[0],
				$details,
				[ 'id' => 'block-enumeration', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'User enumeration is properly restricted.', $details );
	}
}
