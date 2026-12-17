<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared XL hooks are public compatibility APIs.
// phpcs:disable WordPress.WP.I18n.TextDomainMismatch -- Shared XL core intentionally uses the 'xlplugins' text domain.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


/**
 * This class is a mail loader class for dashboard page , controls and sets up all the necessary actions
 *
 * @author XLPlugins
 * @package XLCore
 */
#[AllowDynamicProperties]
class XL_dashboard {

	public static $currentPage;
	public static $parent;
	public static $selected = '';
	public static $pagefullurl = '';
	public static $is_dashboard_page = false;
	public static $loader_url = '';
	protected static $expectedurl;
	protected static $expectedslug;
	public static $is_core_menu = false;

	/**
	 * Function Loads the html and required javascript to render on dashboard page
	 */
	public static function load_page() {

		//do_action
		do_action( 'xl_before_dashboard_page' );

		/** Security: $selected can come from the request (?tab=) or be set by other code, so re-validate it right before use */
		self::$selected = self::sanitize_tab( self::$selected );

		$model     = apply_filters( 'xl_tabs_modal_' . self::$selected, array() );
		$view_file = self::get_tab_view_file( self::$selected );
		?>
        <div class="wrap">
            <div class="icon32" id="icon-themes"><br></div>
            <div class="xl_dashboard_tab_content" id="<?php echo esc_attr( self::$selected ); ?>">
				<?php
				if ( '' !== $view_file ) {
					include_once $view_file;
				}
				?>
            </div>
        </div>
		<?php
	}

	/**
	 * Normalize a dashboard tab slug to lowercase letters, digits, dashes and underscores.
	 * This removes path separators and dots, so a tab value can never point outside the views folder.
	 *
	 * @param mixed $tab Raw tab value.
	 *
	 * @return string
	 */
	public static function sanitize_tab( $tab ) {
		if ( ! is_string( $tab ) ) {
			return 'plugins';
		}

		$tab = sanitize_key( $tab );

		return ( '' === $tab ) ? 'plugins' : $tab;
	}

	/**
	 * Absolute path of the view file for a tab, only when that file really exists inside xl/views/.
	 *
	 * @param string $tab Sanitized tab slug.
	 *
	 * @return string Empty string when there is no matching view.
	 */
	public static function get_tab_view_file( $tab ) {
		$views_dir = realpath( self::$loader_url . 'views' );
		if ( false === $views_dir ) {
			return '';
		}

		$file      = $views_dir . DIRECTORY_SEPARATOR . 'xl-tabs-' . self::sanitize_tab( $tab ) . '.phtml';
		$real_file = realpath( $file );

		if ( false === $real_file || ! is_file( $real_file ) || 0 !== strpos( $real_file, $views_dir . DIRECTORY_SEPARATOR ) ) {
			return '';
		}

		return $real_file;
	}

	/**
	 * Init function hooked on `admin_init`
	 * Set the required variables and register some important hooks
	 */
	public static function init() {
		global $xl_ultimate_latest_core;

		self::$loader_url = $xl_ultimate_latest_core['plugin_path'] . '/xl/';

		$allowed_tabs = array( 'plugins', 'licenses', 'support', 'tools' );
		$selected     = isset( $_GET['tab'] ) ? self::sanitize_tab( wp_unslash( $_GET['tab'] ) ) : 'plugins'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_tab() applies sanitize_key(), followed by an allowlist; read-only tab switch.
		if ( ! in_array( $selected, $allowed_tabs, true ) ) {
			$selected = 'plugins';
		}

		self::$selected = $selected;

		/**
		 * The license form and the deactivate link are handled while XL_licenses is built, so build it
		 * here (same time as before) for those requests only. The form can post to admin.php?page=... with no tab.
		 */
		$license_action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only, XL_licenses verifies the nonce.
		if ( in_array( $license_action, array( 'xl_activate-products', 'xl_deactivate-product' ), true ) ) {
			XL_licenses::get_instance();
		}

		/**
		 * Function to trigger error message at WordPress plugins page when we have update but license invalid
		 * Only the plugins and updates screens show it, so XL_licenses is not loaded on every admin request.
		 */
		add_action( 'load-plugins.php', array( __CLASS__, 'add_notice_unlicensed_product' ) );
		add_action( 'load-update-core.php', array( __CLASS__, 'add_notice_unlicensed_product' ) );
	}

	/**
	 * Getting and parsing all our licensing products and checking if there update is available
	 */
	public static function add_notice_unlicensed_product() {

		/**
		 * Getting necessary data
		 */
		$licenses = XL_licenses::get_instance()->get_data();

		/**
		 * Looping over to check how many licenses are invalid and pushing notification and error accordingly
		 */
		if ( $licenses && count( $licenses ) > 0 ) {
			foreach ( $licenses as $key => $license ) {
				if ( $license['product_status'] == 'invalid' ) {
					add_action( 'in_plugin_update_message-' . $key, array( __CLASS__, 'need_license_message' ), 10, 2 );
				}
			}
		}
	}

	/**
	 * Message displayed if license not activated. <br/>
	 *
	 * @param array $plugin_data
	 * @param object $r
	 *
	 * @return void
	 */
	public static function need_license_message( $plugin_data, $r ) {
		if ( empty( $r->package ) ) {
			echo wp_kses_post( '<div class="xl-updater-plugin-upgrade-notice">' . __( 'To enable this update please activate your XL license by visiting the Dashboard Page.', 'xlplugins' ) . '</div>' );
		}
	}

	/**
	 * Register dashboard function just initializes the execution by firing some hooks that helps getting and rendering data
	 *
	 * @param type $attrs
	 */
	public static function register_dashboard( $attrs ) {

		self::$is_dashboard_page = true;
		self::$currentPage       = ( isset( $attrs['name'] ) ) ? $attrs['name'] : null;
		self::$parent            = ( isset( $attrs['parent'] ) ) ? $attrs['parent'] : null;

		//registering necessary hooks
		//making sure these hooks loads only when register for dashboard happens (specific page)
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'xl_dashboard_scripts' ) );
		add_action( 'xl_tabs_modal_licenses', array( __CLASS__, 'xl_licenses_data' ), 99 );
		add_action( 'xl_tabs_modal_support', array( __CLASS__, 'xl_support_data' ), 99 );
		add_action( 'xl_tabs_modal_tools', array( __CLASS__, 'xl_tools_data' ), 99 );

	}

	/**
	 * Setting expected url , some time i need to access url for dashboard even when register function doesn't hit
	 * <br/> To get over with this issue we set expected url before register executes
	 *
	 * @param type $url
	 */
	public static function set_expected_url( $urls ) {
		self::$expectedurl = $urls;
	}

	public static function get_expected_slug() {
		return self::$expectedslug;
	}

	public static function set_expected_slug( $slug ) {
		self::$expectedslug = $slug;
	}


	/**
	 * Model function to fire over licensing page. <br/>
	 * Hooked over 'xl_tabs_modal_licenses'. <br/>
	 * @return mixed false on failure and data on success
	 */
	public static function xl_licenses_data() {

		if ( false === XL_API::get_xl_status() ) {
			return;
		}
		$get_list = array();

		$License = XL_licenses::get_instance();

		return (object) array_merge( (array) $get_list, (array) array(
			'additional_tabs' => apply_filters( 'xl_additional_tabs', array(
				array(
					'slug'  => 'tools',
					'label' => __( 'Tools', 'xlplugins' ),
				),
			) ),
			'licenses'        => $License->get_data(),
			'current_tab'     => self::$selected,
		) );
	}


	/**
	 * Model function to fire over licensing page. <br/>
	 * Hooked over 'xl_tabs_modal_licenses'. <br/>
	 * @return mixed false on failure and data on success
	 */
	public static function xl_tools_data() {

		if ( false === XL_API::get_xl_status() ) {
			return;
		}
		$get_list = array();

		return (object) array_merge( (array) $get_list, (array) array(
			'additional_tabs' => apply_filters( 'xl_additional_tabs', array(
				array(
					'slug'  => 'tools',
					'label' => __( 'Tools', 'xlplugins' ),
				),
			) ),

			'current_tab' => self::$selected,
		) );
	}


	/**
	 * Model function to fire over support page. <br/>
	 * Hooked over 'xl_tabs_modal_support'. <br/>
	 * @return mixed false on failure and data on success
	 */
	public static function xl_support_data( $data ) {

		//getting plugins list and tabs data
		$get_list = array();

		/** creating instance of XL_licenses and getting all installed plugins */
		$License       = XL_licenses::get_instance();
		$get_installed = XL_addons::get_installed_plugins();

		//Creating Instance of support class for further operations (like system info)
		$object_support = XL_Support::get_instance();

		return (object) array_merge( (array) $get_list, (array) array(
			'additional_tabs' => apply_filters( 'xl_additional_tabs', array(
				array(
					'slug'  => 'tools',
					'label' => __( 'Tools', 'xlplugins' ),
				),
			) ),
			'installed'       => $get_installed,
			'system_info'     => $object_support->prepare_system_information_report(),
			'licenses'        => $License->get_data(),
			'email'           => get_bloginfo( 'admin_email' ),
			'current_tab'     => self::$selected,
		) );
	}


	/**
	 * Get current admin url for dashboard page. <br/>
	 * To be used in view files. <br/>
	 * @return type
	 */
	public static function get_current_url() {
		return admin_url( 'admin.php?page=' . self::$currentPage );
	}

	/**
	 * Get current admin url for dashboard page. <br/>
	 * To be used in view files. <br/>
	 * @return type
	 */
	public static function get_current_license_management() {
		return admin_url( 'admin.php?page=' . self::$currentPage . '&tab=licenses' );
	}

	/**
	 * Hooked over 'admin_enqueue_scripts' under the register function, cannot run on every admin page
	 * Enqueues `updates` handle script,  core script that is responsible for plugin updates
	 */
	public static function xl_dashboard_scripts() {
		/** Was an inline <style> block printed from admin_enqueue_scripts; now a real stylesheet */
		wp_enqueue_style( 'xl-dashboard-css', plugin_dir_url( __FILE__ ) . 'assets/css/xl-dashboard.css', array(), '1.0' );
	}

}

//Initialize the instance so that some necessary hooks can run on each load
add_action( 'admin_init', array( 'XL_dashboard', 'init' ), 11 );
