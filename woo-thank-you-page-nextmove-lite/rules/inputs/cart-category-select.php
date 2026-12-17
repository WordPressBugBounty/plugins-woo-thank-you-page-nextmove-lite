<?php
defined( 'ABSPATH' ) || exit;

#[AllowDynamicProperties]
class xlwcty_Input_Cart_Category_Select {

	/**
	 * Input type.
	 *
	 * @var string
	 */
	public $type;

	/**
	 * Default field values.
	 *
	 * @var array
	 */
	public $defaults;

	public function __construct() {
		// vars
		$this->type = 'Cart_Category_Select';

		$this->defaults = array(
			'multiple'      => 0,
			'allow_null'    => 0,
			'choices'       => array(),
			'default_value' => array(),
			'class'         => '',
		);
	}

	public function render( $field, $value = null ) {

		$field = array_merge( $this->defaults, $field );
		if ( ! isset( $field['id'] ) ) {
			$field['id'] = sanitize_title( $field['id'] );
		}

		$current = isset( $value['categories'] ) ? $value['categories'] : array();
		$choices = $field['choices'];
		?>
        <table style="width:100%;">
            <tr>
                <td style="width:32px;"><?php esc_html_e( 'Quantity', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                <td><?php esc_html_e( 'Categories', 'woo-thank-you-page-nextmove-lite' ); ?></td>
            </tr>
            <tr>
                <td style="width:32px; vertical-align:top;">
                    <input type="text" id="<?php echo esc_attr( $field['id'] ); ?>_qty" name="<?php echo xlwcty_Input_Builder::esc_name( $field['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_name() is esc_attr() that only restores the <%= %> JS template tokens ?>[qty]" value="<?php echo esc_attr( isset( $value['qty'] ) ? $value['qty'] : 1 ); ?>"/>
                </td>
                <td>
                    <select id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo xlwcty_Input_Builder::esc_name( $field['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_name() is esc_attr() that only restores the <%= %> JS template tokens ?>[categories][]" class="chosen_select <?php echo esc_attr( $field['class'] ); ?>" multiple="multiple" data-placeholder="<?php echo esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : __( 'Search...', 'woo-thank-you-page-nextmove-lite' ) ); ?>">
						<?php
						foreach ( $choices as $choice => $title ) {
							$selected = in_array( $choice, $current );
							echo '<option value="' . esc_attr( $choice ) . '" ' . selected( $selected, true, false ) . '">' . esc_html( $title ) . '</option>';
						}
						?>
                    </select>
                </td>
            </tr>
        </table>

		<?php
	}

}
