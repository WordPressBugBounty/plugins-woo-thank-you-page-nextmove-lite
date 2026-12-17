<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared XL hooks are public compatibility APIs.
// phpcs:disable WordPress.WP.I18n.TextDomainMismatch -- Shared XL core intentionally uses the 'xlplugins' text domain.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

/**
 * Class XL_Updater_Licenses_Table
 * @package XLCore
 */
#[AllowDynamicProperties]
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Shared XL class name retained for cross-plugin compatibility.
class XL_Updater_Licenses_Table extends WP_List_Table {

	public $per_page = 100;
	public $data;

	/**
	 * Constructor.
	 * @since  1.0.0
	 */
	public function __construct( $args = array() ) {
		global $status, $page;

		/** One parent call: a second parent::__construct( $args ) used to wipe singular / plural (table classes, bulk nonce name) */
		parent::__construct( wp_parse_args( $args, array(
			'singular' => 'license', //singular name of the listed records
			'plural'   => 'licenses', //plural name of the listed records
			'ajax'     => false,        //does this table support ajax?
		) ) );
		$status = 'all';

		$page = $this->get_pagenum();

		$this->data = array();

		// Make sure this file is loaded, so we have access to plugins_api(), etc.
		require_once( ABSPATH . '/wp-admin/includes/plugin-install.php' );
	}

	// End __construct()

	/**
	 * Text to display if no items are present.
	 * @return  void
	 * @since  1.0.0
	 */
	public function no_items() {
		echo wp_kses_post( wpautop( esc_html__( 'No plugins available for activation.', 'xlplugins' ) ) );
	}

	// End no_items(0)

	/**
	 * The content of each column.
	 *
	 * @param array $item The current item in the list.
	 * @param string $column_name The key of the current column.
	 *
	 * @return string              Output for the current column.
	 * @since  1.0.0
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'plugin':
			case 'product_status':
			case 'product_version':
			case 'license_expiry':
				return $item[ $column_name ];
				break;
		}
	}

	// End column_default()

	/**
	 * Content for the "product_name" column.
	 *
	 * @param array $item The current item.
	 *
	 * @return string       The content of this column.
	 * @since  1.0.0
	 */
	public function column_plugin( $item ) {
		return wpautop( '<strong>' . esc_html( $item['plugin'] ) . '</strong>' );
	}

	// End get_sortable_columns()

	/**
	 * Content for the "product_version" column.
	 *
	 * @param array $item The current item.
	 *
	 * @return string       The content of this column.
	 * @since  1.0.0
	 */
	public function column_product_version( $item ) {
		if ( isset( $item['latest_version'], $item['product_version'] ) && version_compare( $item['product_version'], $item['latest_version'], '<' ) ) {
			/* translators: %1$s: latest plugin version number */
			$version_text = '<strong>' . esc_html( $item['product_version'] ) . '<span class="update-available"> - ' . sprintf( __( 'version %1$s available', 'xlplugins' ), esc_html( $item['latest_version'] ) ) . '</span></strong>' . "\n";
		} else {
			$version_text = '<strong class="latest-version">' . esc_html( $item['product_version'] ) . '</strong>' . "\n";
		}

		return wpautop( $version_text );
	}

	// End get_columns()

	/**
	 * Content for the "status" column.
	 *
	 * @param array $item The current item.
	 *
	 * @return string       The content of this column.
	 * @since  1.0.0
	 */
	public function column_product_status( $item ) {

		$response = '';

		if ( 'active' == $item['product_status'] ) {
			$page_param     = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page context; the generated action URL receives its own nonce.
			$filepath_safe  = isset( $item['product_file_path'] ) ? sanitize_text_field( wp_unslash( $item['product_file_path'] ) ) : '';
			$base_url       = add_query_arg( array( 'tab' => 'licenses', 'page' => $page_param ), network_admin_url( 'admin.php' ) );
			$deactivate_url = wp_nonce_url( add_query_arg( array( 'action' => 'xl_deactivate-product', 'filepath' => $filepath_safe ), $base_url ), 'bulk-licenses' );

			$key                   = $item['existing_key'];
			$last_six              = substr( $key, - 6 );
			$initial_string        = str_replace( $last_six, '', $key );
			$initial_string_length = strlen( $initial_string );
			$final_string          = str_repeat( 'x', $initial_string_length ) . $last_six;

			$response = '<p>' . esc_html( $final_string ) . '</p>';
			$response .= '<a href="' . esc_url( $deactivate_url ) . '">' . esc_html__( 'Deactivate', 'xlplugins' ) . '</a>' . "\n";
		} else {
			$response .= '<input name="license_keys[' . esc_attr( $item['product_file_path'] ) . ']" id="license_keys-' . esc_attr( $item['product_file_path'] ) . '" type="text" size="37" aria-required="true" value="' . esc_attr( $item['existing_key'] ) . '" placeholder="' . esc_attr__( '
Place your license key here', 'xlplugins' ) . '" />' . "\n";

			if ( $item['existing_key'] && $item['existing_key'] !== '' ) {

				if ( isset( $item['license_info'] ) && $item['license_info'] ) {

					$license_info = $item['license_info'];

				} else {
					$license_info = get_option( $this->edd_slugify_module_name( $item['plugin'] ) . 'license_data' );
				}

				if ( isset( $license_info->error ) && ( 'expired' == $license_info->error ) ) {
					if ( isset( $license_info->expires ) && $license_info->expires && ( strtotime( $license_info->expires ) < current_time( 'timestamp' ) ) ) {
						/* translators: %s: XLPlugins account login URL */
						$response_notice = '<span class="below_input_message">' . sprintf( __( 'This license has expired. Login to <a target="_blank" href="%s">Your Account</a> and renew your license.', 'xlplugins' ), esc_url( 'https://xlplugins.com/login/' ) ) . '</span>';
					} else {
						/* translators: %s: XLPlugins support URL */
						$response_notice = '<span class="below_input_message">' . sprintf( __( 'There is some issue with the license. Contact the XLPlugins <a target="_blank" href="%s">Support Team</a>.', 'xlplugins' ), esc_url( 'https://xlplugins.com/support/' ) ) . '</span>';
					}
				} elseif ( isset( $license_info->activations_left ) && $license_info->activations_left == '0' ) {
					/* translators: %s: documentation URL about moving a license to another site */
					$response_notice = '<span class="below_input_message">' . sprintf( __( 'This license is associated with another site(s). And usage quota for this license has exceeded it\'s limit.  Purchase a new license or <a target="_blank" href="%s">transfer your license from one site to another</a>', 'xlplugins' ), esc_url( 'https://xlplugins.com/documentation/general-documentation/transfer-license-from-one-site-to-another/' ) ) . '</span>';
				} else {
					$response_notice = '<span class="below_input_message">' . __( 'Invalid Key', 'xlplugins' ) . '</span>';
				}
				$response .= apply_filters( 'xl_license_notice_bewlow_field', $response_notice, $item );

			}
		}

		return $response;
	}

	public function edd_slugify_module_name( $name ) {
		return preg_replace( '/[^a-zA-Z0-9_\s]/', '', str_replace( ' ', '_', strtolower( $name ) ) );
	}

	// End column_product_name()

	public function column_product_expiry( $item ) {

		$expiry = isset( $item['license_expiry'] ) && is_scalar( $item['license_expiry'] ) ? (string) $item['license_expiry'] : '';

		if ( '' !== $expiry && '-' !== $expiry && 'Please Activate' !== $expiry && 'lifetime' !== strtolower( $expiry ) ) {
			/** The license API can send values DateTime cannot parse: show them as text instead of stopping the Licenses tab */
			try {
				$date = new DateTime( $expiry );

				return esc_html( $date->format( get_option( 'date_format' ) ) );
			} catch ( Exception $e ) {
				return esc_html( $expiry );
			}
		}

		return esc_html( ucfirst( $expiry ) );
	}

	// End column_product_version()

	/**
	 * Retrieve an array of possible bulk actions.
	 * @return array
	 * @since  1.0.0
	 */
	public function get_bulk_actions() {
		$actions = array();

		return $actions;
	}

	// End column_status()

	/**
	 * Prepare an array of items to be listed.
	 * @return array Prepared items.
	 * @since  1.0.0
	 */
	public function prepare_items() {
		$columns               = $this->get_columns();
		$hidden                = array();
		$sortable              = $this->get_sortable_columns();
		$this->_column_headers = array( $columns, $hidden, $sortable );

		$total_items = count( $this->data );

		$this->set_pagination_args( array(
			'total_items' => $total_items, //WE have to calculate the total number of items
			'per_page'    => $total_items,                   //WE have to determine how many items to show on a page
		) );
		$this->items = $this->data;
	}

	public function get_columns() {
		$columns = array(
			'plugin'          => __( 'Plugin', 'xlplugins' ),
			'product_version' => __( 'Version', 'xlplugins' ),
			'product_status'  => __( 'Key', 'xlplugins' ),
			'product_expiry'  => __( 'Renews On', 'xlplugins' ),
		);

		return $columns;
	}

	// End get_bulk_actions()

	public function get_sortable_columns() {
		return array();
	}

}
