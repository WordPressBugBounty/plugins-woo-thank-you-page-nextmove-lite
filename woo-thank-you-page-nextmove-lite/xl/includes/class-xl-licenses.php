<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared XL hooks are public compatibility APIs.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Plugin licenses data class / we do not handle license activation and deactivation at this class
 *
 * @author XLPlugins
 * @package XLCore
 */
#[AllowDynamicProperties]
class XL_licenses {

	public $plugins_list;
	protected static $instance;

	public function __construct() {
		//calling appropriate hooks by identifying the request
		$this->maybe_submit();

		$this->maybe_deactivate();

		/** Update license key autoload, once the instance exists and hosts have registered their licenses */
		if ( did_action( 'admin_init' ) && ! doing_action( 'admin_init' ) ) {
			$this->update_license_autoload();
		} else {
			add_action( 'admin_init', array( $this, 'update_license_autoload' ), 99 );
		}
	}

	public function get_plugins_list() {
		$this->plugins_list = apply_filters( 'xl_plugins_license_needed', array() );
	}

	public function get_data() {
		if ( ! is_null( $this->plugins_list ) ) {
			return $this->plugins_list;
		}
		$this->get_plugins_list();

		return $this->plugins_list;
	}

	/**
	 * Pass to submission
	 * Hosts attach license activation to `xl_licenses_submitted`, so it fires only for an admin
	 * who submitted the real license form (its nonce field is `xlplugins` / `wt-helper-activate-license`).
	 */
	public function maybe_submit() {
		if ( ! isset( $_POST['action'] ) || 'xl_activate-products' !== $_POST['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only, the nonce is verified below.
			return;
		}

		$nonces = apply_filters( 'xl_license_submit_nonces', array( 'xlplugins' => 'wt-helper-activate-license' ) );
		if ( ! $this->is_authorized_license_request( $_POST, $nonces ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- this call verifies the nonce.
			return;
		}

		do_action( 'xl_licenses_submitted', $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above, hosts sanitize the fields they use.
	}

	/**
	 * Pass to deactivate hook
	 * Hosts attach license deactivation to `xl_deactivate_request`, so it fires only for an admin
	 * who followed the license table link (wp_nonce_url() with `bulk-licenses`).
	 */
	public function maybe_deactivate() {
		if ( ! isset( $_GET['action'] ) || 'xl_deactivate-product' !== $_GET['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only, the nonce is verified below.
			return;
		}

		$nonces = apply_filters( 'xl_license_deactivate_nonces', array( '_wpnonce' => 'bulk-licenses' ) );
		if ( ! $this->is_authorized_license_request( $_GET, $nonces ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this call verifies the nonce.
			return;
		}

		do_action( 'xl_deactivate_request', $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified above, hosts sanitize the fields they use.
	}

	/**
	 * Check that the current user is an admin and that the request carries one valid nonce.
	 *
	 * @param array $request Request data ($_POST or $_GET).
	 * @param array $nonces  Map of nonce field name => nonce action that are accepted.
	 *
	 * @return bool
	 */
	protected function is_authorized_license_request( $request, $nonces ) {
		if ( ! function_exists( 'current_user_can' ) || ! function_exists( 'wp_verify_nonce' ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		if ( ! is_array( $request ) || ! is_array( $nonces ) ) {
			return false;
		}

		foreach ( $nonces as $field => $action ) {
			if ( ! isset( $request[ $field ] ) || ! is_string( $request[ $field ] ) ) {
				continue;
			}
			$nonce = sanitize_text_field( wp_unslash( $request[ $field ] ) );
			if ( '' !== $nonce && false !== wp_verify_nonce( $nonce, $action ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Make sure XL license options are autoloaded.
	 * Only XL option names are touched: the `xl_licenses_` prefix and the `{slug}license_data` / `{slug}_license_active`
	 * options of the plugins listed through `xl_plugins_license_needed`. WP 6.6+ stores 'off' / 'auto-off' for
	 * non-autoloaded options, so those values are matched too. The option is never deleted.
	 * Runs again only when the list of XL option names changes.
	 */
	public function update_license_autoload() {
		global $wpdb;

		$names = array();
		$data  = $this->get_data();
		if ( is_array( $data ) ) {
			foreach ( $data as $license ) {
				if ( ! is_array( $license ) || empty( $license['plugin'] ) || ! is_string( $license['plugin'] ) ) {
					continue;
				}
				$slug    = preg_replace( '/[^a-zA-Z0-9_\s]/', '', str_replace( ' ', '_', strtolower( $license['plugin'] ) ) );
				$names[] = $slug . 'license_data';
				$names[] = $slug . '_license_active';
			}
		}
		$names = array_values( array_unique( $names ) );
		sort( $names );

		$xl_transient_obj = XL_Transient::get_instance();
		$key              = 'license_autoload_v2';
		$signature        = md5( implode( '|', $names ) );
		if ( $signature === $xl_transient_obj->get_transient( $key, 'core' ) ) {
			return;
		}

		$where = array( $wpdb->prepare( 'option_name LIKE %s', $wpdb->esc_like( 'xl_licenses_' ) . '%' ) );
		if ( ! empty( $names ) ) {
			$placeholders = implode( ', ', array_fill( 0, count( $names ), '%s' ) );
			$where[]      = $wpdb->prepare( "option_name IN ( {$placeholders} )", $names ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders only.
		}

		$option_names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE autoload IN ( 'no', 'off', 'auto-off' ) AND ( " . implode( ' OR ', $where ) . ' )' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- every part is prepared above.

		if ( is_array( $option_names ) && ! empty( $option_names ) ) {
			if ( function_exists( 'wp_set_option_autoload_values' ) ) {
				wp_set_option_autoload_values( array_fill_keys( $option_names, true ) );
			} else {
				/** WP < 6.4: update_option() ignores the autoload flag when the value is unchanged */
				foreach ( $option_names as $option_name ) {
					$wpdb->update( $wpdb->options, array( 'autoload' => 'yes' ), array( 'option_name' => $option_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					wp_cache_delete( $option_name, 'options' );
				}
				wp_cache_delete( 'alloptions', 'options' );
				wp_cache_delete( 'notoptions', 'options' );
			}
		}

		$xl_transient_obj->set_transient( $key, $signature, YEAR_IN_SECONDS, 'core' );
	}

	/**
	 * Creates and instance of the class
	 * @return XL_licenses
	 */
	public static function get_instance() {
		if ( null == self::$instance ) {
			self::$instance = new self;
		}

		return self::$instance;
	}
}
