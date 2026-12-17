<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared XL hooks are public compatibility APIs.
// phpcs:disable WordPress.WP.I18n.TextDomainMismatch -- Shared XL core intentionally uses the 'xlplugins' text domain.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * @author XLPlugins
 * @package XLCore
 */
#[AllowDynamicProperties]
class XL_Support {

	protected static $instance;
	public $validation = true;
	public $is_submitted;

	/**
	 *
	 * XL_Support constructor.
	 */
	public function __construct() {
		add_filter( 'extra_plugin_headers', array( $this, 'extra_woocommerce_headers' ) );
		add_action( 'wp_ajax_xl_fetch_tools_data', array( $this, 'fetch_tools_data' ) );
		add_action( 'admin_footer', array( $this, 'js_script' ) );

		add_action( 'xl_tools_right_area', array( $this, 'tools_right_area' ) );

		//      add_action('wp_ajax_xl_fetch_tools_data')
	}

	/**
	 * Creates and instance of the class
	 * @return XL_Support
	 */
	public static function get_instance() {
		if ( null == self::$instance ) {
			self::$instance = new self;
		}

		return self::$instance;
	}

	/**
	 * Prepares the system information report.
	 *
	 * @access public
	 * @return string|array $report
	 */
	public function prepare_system_information_report( $return = false ) {
		global $wpdb, $wp_version;
		$output = array();

		/* Queue up needed information. */
		$php_extensions         = get_loaded_extensions();
		$php_ini_get            = array( 'memory_limit', 'max_execution_time', 'upload_max_filesize', 'max_file_uploads', 'post_max_size', 'max_input_vars' );
		$mysql_version          = $wpdb->get_var( $wpdb->prepare( 'SELECT VERSION() AS %s', 'version' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- system status report, reads server values once per request.
		$db_character_set       = $wpdb->get_var( 'SELECT @@character_set_database' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- system status report, reads server values once per request.
		$db_collation           = $wpdb->get_var( 'SELECT @@collation_database' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- system status report, reads server values once per request.
		$plugins                = get_plugins();
		$active_plugins         = get_option( 'active_plugins', array() );
		$active_network_plugins = is_multisite() ? get_site_option( 'active_sitewide_plugins', array() ) : array();
		$has_log_files          = false;
		$theme                  = array();
		$get_theme_info         = wp_get_theme();
		$theme['name']          = $get_theme_info->get( 'Name' );
		$theme['uri']           = $get_theme_info->get( 'ThemeURI' );
		$theme['version']       = $get_theme_info->get( 'Version' );
		$theme['author']        = $get_theme_info->get( 'Author' );
		$theme['author_uri']    = $get_theme_info->get( 'AuthorURI' );

		/* Begin report. */
		$report = '#### System Information Report ####' . "\n\n";

		/* PHP information. */
		$report                      .= '*** PHP Information ***' . "\n";
		$report                      .= 'Version: ' . phpversion() . "\n";
		$output['php']['phpversion'] = phpversion();

		foreach ( $php_ini_get as $ini_get ) {
			$report                    .= $ini_get . ': ' . ini_get( $ini_get ) . "\n";
			$output['php']["$ini_get"] = ini_get( $ini_get );
		}

		$report                              .= 'cURL Enabled: ' . ( function_exists( 'curl_init' ) ? 'Yes' : 'No' ) . "\n";
		$output['php']['curl']               = ( function_exists( 'curl_init' ) ? 'Yes' : 'No' );
		$report                              .= 'Mcrypt Enabled: ' . ( function_exists( 'mcrypt_encrypt' ) ? 'Yes' : 'No' ) . "\n";
		$output['php']['mcrypt']             = ( function_exists( 'mcrypt_encrypt' ) ? 'Yes' : 'No' );
		$report                              .= 'Mbstring Enabled: ' . ( function_exists( 'mb_strlen' ) ? 'Yes' : 'No' ) . "\n";
		$output['php']['mbstring']           = ( function_exists( 'mb_strlen' ) ? 'Yes' : 'No' );
		$report                              .= 'Loaded Extensions: ' . implode( ', ', $php_extensions ) . "\n\n";
		$output['php']['loaded_extenstions'] = $php_extensions;
		/* MySQL information. */
		$report                           .= '*** MySQL Information ***' . "\n";
		$report                           .= 'Version: ' . $mysql_version . "\n";
		$output['php']['mysql_version']   = $mysql_version;
		$report                           .= 'Database Character Set: ' . $db_character_set . "\n";
		$output['php']['mysql_charset']   = $db_character_set;
		$report                           .= 'Database Collation: ' . $db_collation . "\n\n";
		$output['php']['mysql_collation'] = $db_collation;

		/* Web server information. */
		/** $_SERVER keys are missing under WP-CLI and some SAPIs */
		$server_software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '';
		$server_port     = isset( $_SERVER['SERVER_PORT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_PORT'] ) ) : '';
		$document_root   = isset( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : '';

		$report                            .= '*** Web Server Information ***' . "\n";
		$report                            .= 'Software: ' . $server_software . "\n";
		$output['server']['software']      = $server_software;
		$report                            .= 'Port: ' . $server_port . "\n";
		$output['server']['port']          = $server_port;
		$output['server']['post']          = $server_port; // Old misspelled key, kept for existing readers.
		$report                            .= 'Document Root: ' . $document_root . "\n\n";
		$output['server']['document_root'] = $document_root;

		/* WordPress information. */
		$report                                 .= '*** WordPress Information ***' . "\n";
		$report                                 .= 'WP_VERSION: ' . ( $wp_version ) . "\n";
		$output['wordpress']['wp_version']      = $wp_version;
		$report                                 .= 'WP_DEBUG: ' . ( WP_DEBUG ? 'Enabled' : 'Disabled' ) . "\n";
		$output['wordpress']['wp_debug']        = ( WP_DEBUG ? 'Enabled' : 'Disabled' );
		$report                                 .= 'WP_DEBUG_LOG: ' . ( WP_DEBUG_LOG ? 'Enabled' : 'Disabled' ) . "\n";
		$output['wordpress']['wp_debug_log']    = ( WP_DEBUG_LOG ? 'Enabled' : 'Disabled' );
		$report                                 .= 'WP_MEMORY_LIMIT: ' . WP_MEMORY_LIMIT . "\n";
		$output['wordpress']['wp_memory_limit'] = WP_MEMORY_LIMIT;
		$report                                 .= 'Multisite: ' . ( is_multisite() ? 'Enabled' : 'Disabled' ) . "\n";
		$output['wordpress']['mutltisite']      = ( is_multisite() ? 'Enabled' : 'Disabled' );
		$report                                 .= 'Site URL: ' . get_site_url() . "\n";
		$output['wordpress']['site_url']        = get_site_url();
		$report                                 .= 'Home URL: ' . get_home_url() . "\n\n";
		$output['wordpress']['home_url']        = get_home_url();
		$output['wordpress']['timezone_string'] = get_option( 'timezone_string' );
		$output['wordpress']['gmt_offset']      = get_option( 'gmt_offset' );

		if ( class_exists( 'WooCommerce' ) ) {
			$payment_gateways = WC()->payment_gateways->payment_gateways();
			$sections         = array();
			foreach ( $payment_gateways as $gateway ) {
				if ( 'yes' === $gateway->enabled ) {
					$sections[] = esc_html( $gateway->get_title() );
				}
			}

			$output['woocommerce']['payement_gateways'] = $sections;
			/* WordPress information. */
			$report .= '*** WooCommerce Information ***' . "\n";
			$report .= 'WC_GATEWAYS: ' . implode( ' || ', $sections ) . "\n\n";
		}

		/* Current Theme Info. */
		$report                        .= '*** Theme Information ***' . "\n";
		$report                        .= 'Name: ' . $theme['name'] . "\n";
		$output['theme']['name']       = $theme['name'];
		$report                        .= 'URI: ' . $theme['uri'] . "\n";
		$output['theme']['uri']        = $theme['uri'];
		$report                        .= 'Version: ' . $theme['version'] . "\n";
		$output['theme']['version']    = $theme['version'];
		$report                        .= 'Author: ' . $theme['author'] . "\n";
		$output['theme']['author']     = $theme['author'];
		$report                        .= 'Author URI: ' . $theme['author_uri'] . "\n";
		$output['theme']['author_uri'] = $theme['author_uri'];

		/* Plugin information. */
		$report .= '*** Active Plugins ***' . "\n";
		foreach ( $plugins as $plugin_path => $plugin ) {
			if ( in_array( $plugin_path, $active_plugins ) ) {
				$report                                        .= $plugin['Name'] . ' (' . $plugin['Version'] . ')' . "\n";
				$output['active_plugins']["{$plugin['Name']}"] = $plugin['Version'];
			} else {
				$output['inactive_plugins']["{$plugin['Name']}"] = $plugin['Version'];
			}
		}
		$report .= "\n";

		/* Multi site plugin information. */
		if ( is_multisite() && ! empty( $active_network_plugins ) ) {
			$report                 .= '*** Network Active Plugins ***' . "\n";
			$active_network_plugins = (array) maybe_unserialize( $active_network_plugins );
			foreach ( $active_network_plugins as $plugin_slug => $activated ) {
				$plugin                                         = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin_slug );
				$report                                         .= $plugin['Name'] . ' (' . $plugin['Version'] . ')' . "\n";
				$output['network_plugins']["{$plugin['Name']}"] = $plugin['Version'];
			}
			$report .= "\n";
		}

		$report .= "\n" . '#### System Information Report ####';
		if ( $return ) {
			return $output;
		}

		return $report;

	}

	/**
	 * Blank function nothing to execute
	 * Exists to support fallback
	 *
	 * @param $posted_data
	 *
	 * @uses XL_API used to fire api request to generate request
	 * @uses XL_admin_notifications pushing success and failure notifications
	 * @since 1.0.4
	 */
	public function xl_maybe_push_support_request( $posted_data ) {
		//
	}

	/**
	 * Adding XL Header to tell WordPress to read one extra params while reading plugin's header info. <br/>
	 * Hooked over `extra_plugin_headers`
	 *
	 * @param array $headers already registered arrays
	 *
	 * @return
	 * @since 1.0.0
	 *
	 */
	public function extra_woocommerce_headers( $headers ) {
		array_push( $headers, 'XL' );
		array_push( $headers, 'XLTOOLS' );

		return $headers;
	}

	public function fetch_tools_data() {
		// Verify nonce for CSRF protection.
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'xl_fetch_tools_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'xlplugins' ) ), 403 );
		}

		// Verify user has appropriate capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'xlplugins' ) ), 403 );
		}

		if ( isset( $_POST['plugins'] ) && $_POST['plugins'] != '' ) {
			$plugins = explode( '/', sanitize_text_field( wp_unslash( $_POST['plugins'] ) ) );
			do_action( 'xl_fetch_tools_data', end( $plugins ), wp_unslash( $_POST ) );
		}
		exit;
	}

	public function js_script() {
		// Only output on the XL dashboard page (register_dashboard() ran), where the add-on selector lives.
		if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'XL_dashboard' ) || true !== XL_dashboard::$is_dashboard_page ) {
			return;
		}

		$nonce = wp_create_nonce( 'xl_fetch_tools_nonce' );
		?>
        <script>
            (function ($) {
                var xlToolsNonce = '<?php echo esc_js( $nonce ); ?>';
                var xlAjaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;

                function xl_core() {
                    $(".xl_dashboard_tab_content #choose_addon").on("change", function () {
                        var hasTools = $(this).find("option:selected").attr('data-tools');
                        var plugin = $(this).val();
                        if (hasTools == 1) {
                            $(".xl_system_info_url").val("");
                            $.ajax({
                                method: 'post',
                                url: xlAjaxUrl,
                                data: {
                                    action: 'xl_fetch_tools_data',
                                    plugins: plugin,
                                    security: xlToolsNonce
                                },
                                success: function (resp) {
                                    if (resp != "") {
                                        $(".xl_system_info_url").val(resp);
                                        $(".xl_system_info").hide();
                                    } else {
                                        $(".xl_system_info").show();
                                    }
                                }
                            });
                        } else {
                            $(".xl_system_info").show();
                        }
                    });
                }

                setTimeout(function () {
                    xl_core();
                }, 1500);
            })(jQuery);
        </script>
		<?php
	}

	/**
	 * Whether the current request is an admin running a Tools tab action with a valid nonce.
	 *
	 * @param string $param  Query arg name.
	 * @param string $value  Expected value.
	 * @param string $action Nonce action.
	 *
	 * @return bool|null Null when the action was not requested, false when it fails the checks.
	 */
	protected function is_tool_request( $param, $value, $action ) {
		if ( ! isset( $_GET[ $param ] ) || $value !== sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only, the nonce is verified below.
			return null;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		return current_user_can( 'manage_options' ) && false !== wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Print a Tools tab notice.
	 *
	 * @param string $message Message.
	 * @param string $type    success or error.
	 */
	protected function print_tool_notice( $message, $type = 'success' ) {
		?>
        <div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
		<?php
	}

	public function tools_right_area() {
		$clear_request = $this->is_tool_request( 'xl_transient', 'clear', 'xl_tools_clear_transients' );
		if ( true === $clear_request ) {
			$xl_transient_obj = XL_Transient::get_instance();
			$xl_transient_obj->delete_force_transients();

			$this->print_tool_notice( __( 'All Plugins transients cleared.', 'xlplugins' ) );
		}

		$reset_request = $this->is_tool_request( 'xl_tracking', 'reset', 'xl_tools_reset_tracking' );
		if ( true === $reset_request ) {
			delete_option( 'xlp_is_opted' );

			if ( wp_next_scheduled( 'xl_new_maybe_track_usage_scheduled' ) ) {
				wp_clear_scheduled_hook( 'xl_new_maybe_track_usage_scheduled' );
			}

			$this->print_tool_notice( __( 'Usage tracking settings successfully reset.', 'xlplugins' ) );
		}

		if ( false === $clear_request || false === $reset_request ) {
			$this->print_tool_notice( __( 'The link has expired or you are not allowed to do this. Please try again.', 'xlplugins' ), 'error' );
		}

		/**
		 * Link back to the admin page that is showing the tab, as the tab links in the views do: hosts register
		 * the dashboard under different menu slugs (xlplugins, xlplugins-support, ...). XL_dashboard::$currentPage
		 * is a host id such as 'wcct', not a menu slug, so it cannot be used here.
		 */
		$page_slug           = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, builds a link.
		$tools_url           = add_query_arg( array(
			'page' => ( '' !== $page_slug ) ? $page_slug : 'xlplugins',
			'tab'  => 'tools',
		), admin_url( 'admin.php' ) );
		$clear_transient_url = wp_nonce_url( add_query_arg( 'xl_transient', 'clear', $tools_url ), 'xl_tools_clear_transients' );
		$reset_tracking_url  = wp_nonce_url( add_query_arg( 'xl_tracking', 'reset', $tools_url ), 'xl_tools_reset_tracking' );
		ob_start();
		?>
        <table class="widefat" cellspacing="0">
            <tbody class="tools">
            <tr>
                <th>
                    <strong class="name"><?php esc_html_e( 'XLPlugins transients', 'xlplugins' ); ?></strong>
                    <p class="description"><?php esc_html_e( 'This tool will clear all the XLPlugins plugins transients cache.', 'xlplugins' ); ?></p>
                </th>
                <td class="run-tool">
                    <a href="<?php echo esc_url( $clear_transient_url ); ?>" class="button button-large"><?php esc_html_e( 'Clear transients', 'xlplugins' ); ?></a>
                </td>
            </tr>
            <tr>
                <th>
                    <strong class="name"><?php esc_html_e( 'Reset usage tracking', 'xlplugins' ); ?></strong>
                    <p class="description"><?php esc_html_e( 'This will reset your usage tracking settings, causing it to show the opt-in again, so that you can manage your preferences.', 'xlplugins' ); ?></p>
                </th>
                <td class="run-tool">
                    <a href="<?php echo esc_url( $reset_tracking_url ); ?>" class="button button-large"><?php esc_html_e( 'Reset', 'xlplugins' ); ?></a>
                </td>
            </tr>
            </tbody>
        </table>
		<?php
		echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered markup above escapes every dynamic value.
	}
}

/** Register the Tools tab hooks (AJAX, tools list) and the XL plugin headers on every load, not only while the Support tab renders */
XL_Support::get_instance();
