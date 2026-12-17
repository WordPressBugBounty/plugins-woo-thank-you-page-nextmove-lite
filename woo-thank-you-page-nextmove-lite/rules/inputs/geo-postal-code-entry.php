<?php
defined( 'ABSPATH' ) || exit;

#[AllowDynamicProperties]
class xlwcty_Input_Geo_Postal_Code_Entry {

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
		$this->type = 'Geo_Postal_Code_Entry';

		$this->defaults = array(
			'multiple'      => 0,
			'allow_null'    => 0,
			'choices'       => array(),
			'default_value' => '',
			'class'         => '',
			'placeholder'   => '',
		);
	}

	public function render( $field, $value = null ) {
		$field = array_merge( $this->defaults, $field );
		if ( ! isset( $field['id'] ) ) {
			$field['id'] = sanitize_title( $field['id'] );
		}
		?>

        <table style="width:100%;">
            <tr>
                <td style="width:162px;"><?php esc_html_e( 'Distance ( km )', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                <td><?php esc_html_e( 'Zip/Postalcode ( One per line )', 'woo-thank-you-page-nextmove-lite' ); ?></td>
            </tr>
            <tr>
                <td style="width:162px; vertical-align:top;">
                    <input type="text" id="<?php echo esc_attr( $field['id'] ); ?>_qty" name="<?php echo xlwcty_Input_Builder::esc_name( $field['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_name() is esc_attr() that only restores the <%= %> JS template tokens ?>[qty]" value="<?php echo esc_attr( isset( $value['qty'] ) ? $value['qty'] : 1 ); ?>"/>
                </td>
                <td>
					<?php echo '<textarea style="width:100%" rows="20" name="' . xlwcty_Input_Builder::esc_name( $field['name'] ) . '[codes]" type="text" id="' . esc_attr( $field['id'] ) . '" class="' . esc_attr( $field['class'] ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '">' . esc_textarea( $value['codes'] ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_name() is esc_attr() that only restores the <%= %> JS template tokens ?>
                </td>
                </td>
            </tr>
        </table>
		<?php
	}

}
