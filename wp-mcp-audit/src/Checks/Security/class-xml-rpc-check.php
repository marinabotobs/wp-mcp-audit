<?php
/**
 * XML-RPC check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Security;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Xml_Rpc_Check
 *
 * Checks if XML-RPC is enabled (attack surface).
 */
class Xml_Rpc_Check extends Abstract_Check {

	public function get_id(): string {
		return 'xml-rpc';
	}

	public function get_category(): string {
		return 'Security';
	}

	public function get_label(): string {
		return 'XML-RPC';
	}

	public function run(): array {
		$xmlrpc_url = site_url( 'xmlrpc.php' );
		$enabled    = true;

		// Check if xmlrpc_enabled filter disables it.
		$filtered = apply_filters( 'xmlrpc_enabled', true );
		if ( ! $filtered ) {
			$enabled = false;
		}

		// Also check if the file exists.
		$file_exists = file_exists( ABSPATH . 'xmlrpc.php' );

		// Check if pingback is enabled.
		$pingback_enabled = (bool) get_option( 'default_pingback_flag' );

		$details = [
			'xmlrpc_enabled'   => $enabled,
			'file_exists'      => $file_exists,
			'pingback_enabled' => $pingback_enabled,
			'xmlrpc_url'       => $xmlrpc_url,
		];

		if ( $enabled && $file_exists ) {
			return $this->result(
				'warning',
				6,
				'XML-RPC is enabled. This increases the attack surface (brute force, DDoS amplification).',
				$details,
				[ 'id' => 'disable-xmlrpc', 'type' => 'config' ]
			);
		}

		if ( $pingback_enabled ) {
			return $this->result(
				'info',
				3,
				'Pingbacks are enabled. Consider disabling to prevent DDoS amplification.',
				$details,
				[ 'id' => 'disable-pingback', 'type' => 'config' ]
			);
		}

		return $this->result( 'good', 1, 'XML-RPC is properly restricted.', $details );
	}
}
