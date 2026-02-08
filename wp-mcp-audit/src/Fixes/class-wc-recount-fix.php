<?php
/**
 * WooCommerce Recount Fix.
 *
 * Recounts product terms and updates order statistics.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Fixes;

defined( 'ABSPATH' ) || exit;

/**
 * Class Wc_Recount_Fix
 */
class Wc_Recount_Fix extends Abstract_Fix {

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'wc_recount';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_type(): string {
		return 'auto';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return 'WooCommerce Recount Terms & Stats';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_description(): string {
		return 'Recounts WooCommerce product category/tag terms and regenerates order statistics.';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_risk_level(): string {
		return 'low';
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @return bool
	 */
	private function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function preview(): array {
		if ( ! $this->is_woocommerce_active() ) {
			return $this->error( 'WooCommerce is not active on this site.' );
		}

		$product_count = wp_count_posts( 'product' );
		$order_count   = wp_count_posts( 'shop_order' );

		$taxonomies = [ 'product_cat', 'product_tag' ];
		$term_info  = [];
		foreach ( $taxonomies as $tax ) {
			$terms = get_terms( [
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'fields'     => 'count',
			] );
			$term_info[ $tax ] = is_wp_error( $terms ) ? 0 : (int) $terms;
		}

		return $this->success(
			'Preview: WooCommerce data that will be recounted.',
			'',
			[
				'products'   => $product_count->publish ?? 0,
				'orders'     => $order_count->{'wc-completed'} ?? 0,
				'taxonomies' => $term_info,
			]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( array $params = [] ): array {
		if ( ! $this->is_woocommerce_active() ) {
			return $this->error( 'WooCommerce is not active on this site.' );
		}

		$backup_id = $this->create_backup( [ 'action' => 'wc_recount' ] );
		$results   = [];

		// Recount product terms.
		$product_cats = get_terms( [
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'fields'     => 'ids',
		] );

		if ( ! is_wp_error( $product_cats ) && ! empty( $product_cats ) ) {
			foreach ( $product_cats as $term_id ) {
				_wc_term_recount( [ (object) [ 'term_id' => $term_id ] ], get_taxonomy( 'product_cat' ) );
			}
			$results['product_cat_recounted'] = count( $product_cats );
		}

		$product_tags = get_terms( [
			'taxonomy'   => 'product_tag',
			'hide_empty' => false,
			'fields'     => 'ids',
		] );

		if ( ! is_wp_error( $product_tags ) && ! empty( $product_tags ) ) {
			foreach ( $product_tags as $term_id ) {
				_wc_term_recount( [ (object) [ 'term_id' => $term_id ] ], get_taxonomy( 'product_tag' ) );
			}
			$results['product_tag_recounted'] = count( $product_tags );
		}

		// Update order stats if WC Analytics is available.
		if ( class_exists( 'Automattic\\WooCommerce\\Admin\\API\\Reports\\Cache' ) ) {
			\Automattic\WooCommerce\Admin\API\Reports\Cache::invalidate();
			$results['order_stats_invalidated'] = true;
		}

		// Clear WooCommerce transients.
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
			$results['product_transients_cleared'] = true;
		}

		return $this->success(
			'WooCommerce term counts and stats updated.',
			$backup_id,
			$results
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

		$this->delete_backup( $backup_id );

		return $this->success(
			'Recount rollback acknowledged. Term counts are recalculated from actual data and are always accurate.',
			'',
			[ 'note' => 'Recounting terms is non-destructive; counts reflect the actual state of data.' ]
		);
	}
}
