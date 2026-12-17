<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are scoped to this included render template.
// phpcs:disable WordPress.WP.I18n.TextDomainMismatch -- Native WooCommerce labels use WooCommerce translations.

// Security: Check if order_data exists before using it
if ( empty( $order_data ) || ! is_object( $order_data ) || ! method_exists( $order_data, 'has_status' ) ) {
	return false;
}

$show_purchase_note = $order_data->has_status( apply_filters( 'woocommerce_purchase_note_order_statuses', array( 'completed', 'processing' ) ) ); ?>
    <div class="xlwcty_Box xlwcty_order_details_2_col<?php echo esc_attr( $this->get_visibility_classes() ); ?>">
		<?php
		$heading_parsed = $this->data->heading ? XLWCTY_Common::maype_parse_merge_tags( $this->data->heading ) : '';
		echo $heading_parsed ? '<div class="xlwcty_title">' . wp_kses_post( $heading_parsed ) . '</div>' : '<div class="xlwcty_title">' . esc_html( __( 'Order details', 'woocommerce' ) ) . '</div>';
		echo wp_kses_post( $heading_desc );
		foreach ( $order_data->get_items() as $item_id => $item ) {
			if ( ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {
				continue;
			}

			$product = apply_filters( 'woocommerce_order_item_product', XLWCTY_Compatibility::get_product_from_item( $order_data, $item ), $item );

			$is_visible        = $product && $product->is_visible();
			$purchase_note     = XLWCTY_Compatibility::get_purchase_note( $product );
			$product_permalink = apply_filters( 'woocommerce_order_item_permalink', $is_visible ? $product->get_permalink( $item ) : '', $item, $order_data );

			$image_enable = false;
			if ( 'yes' === $this->data->display_images ) {
				$image_enable = true;
			}
			?>
            <div class="xlwcty_pro_list <?php echo ( false === $image_enable ) ? 'xlwcty_without_img' : ''; ?> xlwcty_clearfix">
                <div class="xlwcty_leftDiv xlwcty_clearfix">
					<?php
					if ( $image_enable ) {
						?>
                        <div class="xlwcty_p_img">
							<?php
							$thumbnail = ( $product ) ? $product->get_image( 'woocommerce_gallery_thumbnail' ) : '';
							if ( ! $product_permalink ) {
								echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC_Product::get_image() returns attribute-escaped <img> HTML from wp_get_attachment_image()/wc_placeholder_img(); printed raw as in WooCommerce core templates (wp_kses_post() would strip srcset/sizes/decoding).
							} else {
								printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC_Product::get_image() returns attribute-escaped <img> HTML from wp_get_attachment_image()/wc_placeholder_img(); printed raw as in WooCommerce core templates (wp_kses_post() would strip srcset/sizes/decoding).
							}
							?>
                            <span class="xlwcty_qty"><?php echo esc_html( XLWCTY_Compatibility::get_qty_from_item( $order_data, $item ) ); ?></span>
                        </div>
						<?php
					}
					?>
                    <div class="xlwcty_p_name">
						<?php
						$product_permalink = apply_filters( 'woocommerce_order_item_permalink', $is_visible ? $product->get_permalink( $item ) : '', $item, $order_data );
						if ( $image_enable ) {
							echo wp_kses_post( apply_filters( 'woocommerce_order_item_name', $product_permalink ? sprintf( '<a href="%s"><span class="xlwcty_t">%s</span></a>', $product_permalink, XLWCTY_Compatibility::get_productname_from_item( $order_data, $item ) ) : XLWCTY_Compatibility::get_productname_from_item( $order_data, $item ), $item, $is_visible ) );
						} else {
							echo wp_kses_post( apply_filters( 'woocommerce_order_item_name', $product_permalink ? sprintf( '<a href="%s"><span class="xlwcty_t">%s <span class="xlwcty_inner_qty">&times; <strong>%s</strong></span></span></a>', $product_permalink, XLWCTY_Compatibility::get_productname_from_item( $order_data, $item ), XLWCTY_Compatibility::get_qty_from_item( $order_data, $item ) ) : XLWCTY_Compatibility::get_productname_from_item( $order_data, $item ) . sprintf( '<span class="xlwcty_inner_qty">&times; <strong>%s</strong></span>', XLWCTY_Compatibility::get_qty_from_item( $order_data, $item ) ), $item, $is_visible ) );
						}

						echo '<div class="xlwcty_info">';
						do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order_data, false );
						XLWCTY_Compatibility::get_display_item_meta( $order_data, $item );

						if ( 'inline' === $this->data->downloads ) {
							XLWCTY_Compatibility::get_display_item_downloads( $order_data, $item );
						}

						do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order_data, false );
						echo '</div>';
						?>
                    </div>
                </div>
                <div class="xlwcty_rightDiv"><?php echo $order_data->get_formatted_line_subtotal( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC_Order::get_formatted_line_subtotal() returns wc_price() HTML escaped by WooCommerce; printed raw as in WooCommerce core templates (wp_kses_post() would strip <bdi>). ?></div>
            </div>
			<?php if ( $show_purchase_note && $purchase_note ) : ?>
                <div class="xlwcty_leftDiv xlwcty_clearfix">
                    <div class="xlwcty_p_name"><?php echo wpautop( do_shortcode( wp_kses_post( $purchase_note ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- purchase note is passed through wp_kses_post() before shortcode expansion, identical to WooCommerce core order-details-item.php. ?></div>
                </div>
			<?php
			endif;
		}
		// Current hook; WooCommerce's deprecated-hook mapper also runs legacy woocommerce_order_items_table callbacks (with a notice).
		do_action( 'woocommerce_order_details_after_order_table_items', $order_data );
		?>
        <table>
            <tfoot>
			<?php
			$item_total = $order_data->get_order_item_totals();
			if ( isset( $item_total['order_total'] ) ) {
				$total = $item_total['order_total'];
				unset( $item_total['order_total'] );
				$item_total['order_total'] = $total;
			}
			foreach ( $item_total as $key => $total ) {
				?>
                <tr>
                    <th scope="row"><?php echo wp_kses_post( $total['label'] ); ?></th>
                    <td><?php echo wp_kses_post( $total['value'] ); ?></td>
                </tr>
				<?php
			}
			?>
            </tfoot>
        </table>
		<?php
		do_action( 'woocommerce_before_order_items_below_desc', $order_data );

		echo $after_desc ? wp_kses_post( $after_desc ) : '';

		do_action( 'woocommerce_after_order_items_below_desc', $order_data );

		if ( 'section' === $this->data->downloads ) {
			$downloads      = $order_data->get_downloadable_items();
			$show_downloads = $order_data->has_downloadable_item() && $order_data->is_download_permitted();

			if ( $show_downloads ) {
				include __DIR__ . '/order-downloads-custom.php';
			}
		}
		?>
    </div>
<?php
do_action( 'xlwcty_woocommerce_order_details_after_order_table', $order_data );
