<?php
/**
 * The unit of measure field of products.
 *
 * @package OpenWPClub\OrderCodesReport
 */

namespace OpenWPClub\OrderCodesReport;

defined( 'ABSPATH' ) || exit;

/**
 * Adds "Unit of measure" to Product data → Shipping and to each variation. WooCommerce has no such field.
 * Empty means: the variation's parent value, then the default unit in the plugin settings.
 */
final class Product_Unit {

	/**
	 * Product meta key.
	 */
	public const META = '_ocrw_unit';

	/**
	 * The unit stored on a product, or an empty string.
	 *
	 * @param \WC_Product $product The product.
	 */
	public static function of( \WC_Product $product ): string {
		$unit = $product->get_meta( self::META, true );

		return is_scalar( $unit ) ? trim( (string) $unit ) : '';
	}

	/**
	 * Show the field in Product data → Shipping.
	 */
	public static function render_field(): void {
		global $product_object;

		woocommerce_wp_text_input(
			array(
				'id'          => 'ocrw_unit',
				'label'       => __( 'Unit of measure', 'order-codes-report-woocommerce' ),
				'placeholder' => Settings::default_unit( Settings::get() ),
				'desc_tip'    => true,
				'description' => __( 'Shown in the product codes report, for example pcs, kg, m or set. Leave empty for the default unit.', 'order-codes-report-woocommerce' ),
				'value'       => $product_object instanceof \WC_Product ? self::of( $product_object ) : '',
			)
		);
		wp_nonce_field( 'ocrw_product_unit', 'ocrw_product_unit_nonce' );
	}

	/**
	 * Save the field of a product.
	 *
	 * @param mixed $product The product being saved.
	 */
	public static function save( $product ): void {
		$nonce = isset( $_POST['ocrw_product_unit_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ocrw_product_unit_nonce'] ) ) : '';
		if ( ! $product instanceof \WC_Product || ! isset( $_POST['ocrw_unit'] ) || ! wp_verify_nonce( $nonce, 'ocrw_product_unit' ) ) {
			return;
		}

		$product->update_meta_data( self::META, self::clean( sanitize_text_field( wp_unslash( $_POST['ocrw_unit'] ) ) ) );
	}

	/**
	 * Show the field in a variation.
	 *
	 * @param int      $loop      Variation index.
	 * @param mixed    $data      Variation data.
	 * @param \WP_Post $variation Variation post.
	 */
	public static function render_variation_field( $loop, $data, $variation ): void {
		unset( $data );
		$product = wc_get_product( $variation->ID );

		woocommerce_wp_text_input(
			array(
				'id'            => 'ocrw_unit_' . (int) $loop,
				'name'          => 'ocrw_unit[' . (int) $loop . ']',
				'label'         => __( 'Unit of measure', 'order-codes-report-woocommerce' ),
				'placeholder'   => __( 'Same as parent', 'order-codes-report-woocommerce' ),
				'value'         => $product instanceof \WC_Product ? self::of( $product ) : '',
				'wrapper_class' => 'form-row form-row-full',
			)
		);
	}

	/**
	 * Save the field of a variation. WooCommerce has checked the save-variations nonce and the capability.
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $loop         Variation index.
	 */
	public static function save_variation( $variation_id, $loop ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the save-variations nonce before this action.
		if ( ! isset( $_POST['ocrw_unit'][ $loop ] ) || ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$variation = wc_get_product( $variation_id );
		if ( ! $variation instanceof \WC_Product ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
		$variation->update_meta_data( self::META, self::clean( sanitize_text_field( wp_unslash( $_POST['ocrw_unit'][ $loop ] ) ) ) );
		$variation->save();
	}

	/**
	 * Keep a short unit.
	 *
	 * @param string $unit Unit.
	 */
	public static function clean( string $unit ): string {
		return mb_substr( trim( $unit ), 0, 20 );
	}
}
