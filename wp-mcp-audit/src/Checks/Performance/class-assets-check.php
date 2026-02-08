<?php
/**
 * Enqueued assets check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Performance;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Assets_Check
 *
 * Checks enqueued scripts and styles count and render-blocking resources.
 */
class Assets_Check extends Abstract_Check {

	public function get_id(): string {
		return 'assets';
	}

	public function get_category(): string {
		return 'Performance';
	}

	public function get_label(): string {
		return 'Enqueued Assets';
	}

	public function run(): array {
		global $wp_scripts, $wp_styles;

		$script_count = 0;
		$style_count  = 0;
		$blocking_scripts = [];
		$blocking_styles  = [];

		if ( $wp_scripts instanceof \WP_Scripts ) {
			$script_count = count( $wp_scripts->registered );
			foreach ( $wp_scripts->registered as $handle => $script ) {
				// Scripts in header without async/defer are render-blocking.
				$extra = $script->extra ?? [];
				$in_footer = ! empty( $extra['group'] );
				if ( ! $in_footer && ! empty( $script->src ) ) {
					$blocking_scripts[] = $handle;
				}
			}
		}

		if ( $wp_styles instanceof \WP_Styles ) {
			$style_count = count( $wp_styles->registered );
			foreach ( $wp_styles->registered as $handle => $style ) {
				$media = $style->args ?? 'all';
				if ( 'all' === $media || '' === $media ) {
					$blocking_styles[] = $handle;
				}
			}
		}

		$details = [
			'registered_scripts'  => $script_count,
			'registered_styles'   => $style_count,
			'blocking_scripts'    => count( $blocking_scripts ),
			'blocking_styles'     => count( $blocking_styles ),
			'top_blocking_scripts' => array_slice( $blocking_scripts, 0, 10 ),
			'top_blocking_styles'  => array_slice( $blocking_styles, 0, 10 ),
		];

		$total = $script_count + $style_count;

		if ( $total > 100 ) {
			return $this->result(
				'warning',
				7,
				sprintf( '%d scripts and %d styles registered. High asset count impacts load time.', $script_count, $style_count ),
				$details,
				[ 'id' => 'optimize-assets', 'type' => 'manual' ]
			);
		}

		if ( count( $blocking_scripts ) > 15 ) {
			return $this->result(
				'warning',
				5,
				sprintf( '%d render-blocking scripts detected.', count( $blocking_scripts ) ),
				$details,
				[ 'id' => 'defer-scripts', 'type' => 'manual' ]
			);
		}

		if ( $total > 50 ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d total assets registered. Consider consolidation.', $total ),
				$details
			);
		}

		return $this->result(
			'good',
			1,
			sprintf( '%d scripts and %d styles registered.', $script_count, $style_count ),
			$details
		);
	}
}
