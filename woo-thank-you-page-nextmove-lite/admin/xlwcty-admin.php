<?php
defined( 'ABSPATH' ) || exit;

#[AllowDynamicProperties]
class xlwcty_Admin {

    protected static $instance = null;
    protected static $default;
    protected $is_builder_page = false;

    public function __construct() {
        $this->setup_default();
        $this->includes();
        $this->hooks();
    }

    public static function setup_default() {
        self::$default = XLWCTY_Common::get_default_settings();
    }

    /**
     * Include files
     */
    public function includes() {
        /**
         * Loading dependencies
         */
        if ( file_exists( WP_PLUGIN_DIR . '/cmb2/init.php' ) && defined( 'CMB2_LOADED' ) ) {
            require_once WP_PLUGIN_DIR . '/cmb2/init.php';
        } else {
            include_once $this->get_admin_uri() . 'includes/vendor/cmb2/init.php';
        }

        include_once $this->get_admin_uri() . 'includes/cmb2-addons/switch/switch.php';
        include_once $this->get_admin_uri() . 'includes/cmb2-addons/conditional/cmb2-conditionals.php';

        /**
         * Loading custom classes for product and option page.
         */
        include_once $this->get_admin_uri() . 'includes/xlwcty-admin-cmb2-support.php';
        include_once $this->get_admin_uri() . 'includes/xlwcty-admin-wcthankyou-options.php';
    }

    /**
     * Get Admin path
     * @return string plugin admin path
     */
    public function get_admin_uri() {
        return plugin_dir_path( XLWCTY_PLUGIN_FILE ) . '/admin/';
    }

    public function hooks() {

        add_action( 'admin_enqueue_scripts', array( $this, 'xlwcty_post_xlwcty_load_assets' ), 19 );
        add_action( 'admin_enqueue_scripts', array( $this, 'xlwcty_insert_default_options' ), 19 );

        /**
         * Running product meta info setup
         */
        add_filter( 'cmb2_init', array( $this, 'xlwcty_add_options_countdown_metabox' ) );

        /**
         * Running product meta info setup
         */
        add_filter( 'cmb2_init', array( $this, 'xlwcty_add_options_menu_order_metabox' ) );
        add_filter( 'cmb2_init', array( $this, 'xlwcty_add_cmb2_multiselect' ) );
        add_filter( 'cmb2_init', array( $this, 'xlwcty_add_cmb2_post_select' ) );

        /**
         * Loading js and css
         */
        /**
         * Remove Plugin update transient
         */
        add_action( 'admin_enqueue_scripts', array( $this, 'xlwcty_remove_plugin_update_transient' ), 10 );
        add_action( 'admin_footer', array( $this, 'xlwcty_enqueue_admin_assets' ), 20 );

        /**
         * Loading cmb2 assets
         */
        add_action( 'admin_enqueue_scripts', array( $this, 'cmb2_load_toggle_button_assets' ), 20 );

        /**
         * Allowing conditionals to work on custom page
         */
        add_filter( 'xl_cmb2_add_conditional_script_page', array( 'XLWCTY_Admin_CMB2_Support', 'xlwcty_push_support_form_cmb_conditionals' ) );
        /**
         * Handle tabs ordering
         */
        add_filter( 'xlwcty_cmb2_modify_field_tabs', array( $this, 'xlwcty_admin_reorder_tabs' ), 99 );
        /**
         * Adds HTML field to cmb2 config
         */
        add_action( 'cmb2_render_xlwcty_html_content_field', array( $this, 'xlwcty_html_content_fields' ), 10, 5 );
        add_action( 'cmb2_render_xlwcty_multiselect', array( $this, 'xlwcty_multiselect' ), 10, 5 );
        add_action( 'cmb2_render_xlwcty_post_select', array( $this, 'xlwcty_post_select' ), 10, 5 );

        /**
         * Keeping meta box open
         */
        add_filter( 'postbox_classes_product_xlwcty_product_option_tabs', array( $this, 'xlwcty_metabox_always_open' ) );
        /**
         * Pushing Deactivation For XL Core
         */
        add_filter( 'plugin_action_links_' . XLWCTY_PLUGIN_BASENAME, array( $this, 'xlwcty_plugin_actions' ) );
        /**
         * Adding New Tab in WooCommerce Settings API
         */
        add_filter( 'woocommerce_settings_tabs_array', array( $this, 'modify_woocommerce_settings' ), 98 );
        /**
         * Removing/deque-ing WC settings javascript on some of our pages to escape conflict
         */
        add_filter( 'woocommerce_settings_tabs_array', array( $this, 'deque_wc_settings_javascript' ), 98 );
        /**
         * Adding Customer HTML On setting page for WooCommerce
         */
        add_action( 'woocommerce_settings_' . XLWCTY_Common::get_wc_settings_tab_slug(), array( $this, 'xlwcty_woocommerce_options_page' ) );
        /**
         * Modifying Publish meta box for our posts
         */
        add_action( 'post_submitbox_misc_actions', array( $this, 'xlwcty_post_publish_box' ) );
        /**
         * Adding `Return To` Notice Out Post Pages
         */
        add_action( 'edit_form_top', array( $this, 'xlwcty_edit_form_top' ) );

        /**
         * Modifying Post update messages
         */
        add_filter( 'post_updated_messages', array( $this, 'post_updated_messages' ) );
        /**
         * Hooks to check if activation and deactivation request for post.
         */
        add_action( 'admin_init', array( $this, 'maybe_activate_post' ) );
        add_action( 'admin_init', array( $this, 'maybe_deactivate_post' ) );
        add_action( 'save_post_' . XLWCTY_Common::get_thank_you_page_post_type_slug(), array( $this, 'save_menu_order' ), 10, 2 );
        add_action( 'wp_print_scripts', array( $this, 'xlwcty_wp_print_scripts' ), 999 );
        add_action( 'admin_menu', array( $this, 'xlwcty_wc_admin_menu' ), 10 );
        add_action( 'admin_menu', array( $this, 'xlwcty_builder' ), 10 );

        /**
         * Add text for  help popup
         */
        add_action( 'admin_footer', array( $this, 'xlwcty_add_mergetag_text' ) );
        add_action( 'edit_form_after_title', array( $this, 'xlwcty_add_editor_button' ) );
        add_filter( 'plugin_row_meta', array( $this, 'xlwcty_plugin_row_actions' ), 10, 2 );
        add_action( 'admin_head', array( $this, 'xlwcty_admin_head' ), 99 );
        add_action( 'admin_footer', array( $this, 'xlwcty_admin_footer' ), 99 );
        add_action( 'admin_head', array( $this, 'remove_nav_pages' ), 99 );

        /**
         * added when admin menu editor plugin rebuilt the menu, so hide our menus from there
         */
        add_action( 'admin_menu_editor-menu_replaced', array( $this, 'remove_nav_pages' ), 99 );
        add_filter( 'redirect_post_location', array( $this, 'maybe_redirect_after_new_post' ), 10, 2 );
        add_action( 'admin_init', array( $this, 'maybe_builder_page' ) );
        add_action( 'admin_init', array( $this, 'add_metaboxes_newpost' ) );
        add_filter( 'theme_' . XLWCTY_Common::get_thank_you_page_post_type_slug() . '_templates', array( $this, 'allow_page_templates_on_thankyou_post_types' ), 10, 4 );
        /**
         * CMB2 AFTER SAVE METADATA HOOK
         */
        add_action( 'cmb2_save_post_fields_xlwcty_global_settings', array( $this, 'handle_icl_on_settings_save' ), 999 );
        add_action( 'cmb2_save_post_fields_xlwcty_builder_settings', array( $this, 'clear_transients' ), 999 );
        add_Action( 'admin_notices', array( $this, 'maybe_show_paypal_notice' ), 10 );
        add_action( 'current_screen', array( $this, 'xlwcty_save_component_screen' ), 99 );
        add_action( 'xlwcty_after_save_component', array( $this, 'set_local_storage' ) );
        add_action( 'delete_post', array( $this, 'clear_transients_on_delete' ), 10 );
        add_action( 'delete_post', array( $this, 'remove_custom_thank_you_page_entry' ), 10 );
        add_action( 'save_post_' . XLWCTY_Common::get_thank_you_page_post_type_slug(), array( $this, 'maybe_add_default_page_meta' ), 20 );
        add_action( 'admin_init', array( $this, 'maybe_repair_default_page_meta' ), 20 );

        /**
         * Altering WP admin footer text on NextMove pages
         */
        add_filter( 'admin_footer_text', array( $this, 'admin_footer_text' ), 99 );
        add_filter( 'admin_notices', array( $this, 'maybe_show_advanced_update_notification' ), 999 );

        /** Validating & removing scripts on page load */
        add_action( 'admin_print_styles', array( $this, 'removing_scripts_finale_campaign_load' ), - 1 );
        add_action( 'admin_print_scripts', array( $this, 'removing_scripts_finale_campaign_load' ), - 1 );
        add_action( 'admin_print_footer_scripts', array( $this, 'removing_scripts_finale_campaign_load' ), - 1 );

        add_action( 'admin_init', array( $this, 'hide_plugins_update_notices' ) );

        add_action( 'in_admin_header', array( $this, 'maybe_remove_all_notices_on_page' ) );

    }

    /**
     * Return an instance of this class.
     * @return    object    A single instance of this class.
     * @since     1.0.0
     */
    public static function get_instance() {
        if ( ! is_super_admin() ) {
            return;
        }
        if ( null == self::$instance ) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    /**
     * Hooked over Activation
     * Checks and insert plugin options(data)  in wp_options
     */
    public static function handle_activation() {
        // Register post type first to avoid map_meta_cap warnings during wp_insert_post.
        // Activation hook runs after 'init' has passed, so post type isn't registered yet.
        XLWCTY_Common::register_wcthankyou_post_type();

        $default_config = self::$default;
        /**
         * Handle optIn option
         */
        if ( 'no' == get_option( 'xl_is_opted', 'no' ) ) {
            delete_option( 'xl_is_opted' );
        }

        $defaults = array(
            array(
                'components'       => array(
                    array(
                        'component' => '_xlwcty_order',
                    ),
                    array(
                        'component' => '_xlwcty_customer_information',
                    ),
                    array(
                        'component' => '_xlwcty_order_details',
                    ),
                    array(
                        'component' => '_xlwcty_additional_info',
                    ),
                ),
                'layout'           => 'basic',
                'component_layout' => array(
                    'basic'      => array(
                        'first' => array(
                            array(
                                'slug'      => '_xlwcty_order',
                                'component' => '_xlwcty_order',
                                'name'      => __( 'Order Confirmation', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_customer_information',
                                'component' => '_xlwcty_customer_information',
                                'name'      => __( 'Customer Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_order_details',
                                'component' => '_xlwcty_order_details',
                                'name'      => __( 'Order Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_additional_info',
                                'component' => '_xlwcty_additional_info',
                                'name'      => __( 'Additional Information', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                        ),
                    ),
                    'two_column' => array(
                        'first'  => array(
                            array(
                                'slug'      => '_xlwcty_order',
                                'component' => '_xlwcty_order',
                                'name'      => __( 'Order Confirmation', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_customer_information',
                                'component' => '_xlwcty_customer_information',
                                'name'      => __( 'Customer Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_order_details',
                                'component' => '_xlwcty_order_details',
                                'name'      => __( 'Order Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_additional_info',
                                'component' => '_xlwcty_additional_info',
                                'name'      => __( 'Additional Information', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                        ),
                        'second' => array(),
                        'third'  => array(),
                    ),
                    'mobile'     => array(
                        'first' => array(
                            array(
                                'slug'      => '_xlwcty_order',
                                'component' => '_xlwcty_order',
                                'name'      => __( 'Order Confirmation', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_customer_information',
                                'component' => '_xlwcty_customer_information',
                                'name'      => __( 'Customer Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_order_details',
                                'component' => '_xlwcty_order_details',
                                'name'      => __( 'Order Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_additional_info',
                                'component' => '_xlwcty_additional_info',
                                'name'      => __( 'Additional Information', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                        ),
                    ),
                ),
            ),
        );

        $is_default_added = get_option( 'xlwcty_default_posts', 'no' );

        if ( 'no' == $is_default_added ) {
            foreach ( $defaults as $default_setup ) {
                $id = wp_insert_post( array(
                    'post_type'    => XLWCTY_Common::get_thank_you_page_post_type_slug(),
                    'post_title'   => __( 'Thank You', 'woo-thank-you-page-nextmove-lite' ),
                    'post_name'    => sanitize_title( __( 'Thank You', 'woo-thank-you-page-nextmove-lite' ) ),
                    'post_status'  => 'publish',
                    'menu_order'   => '1',
                    'post_content' => '[xlwcty_load]',
                ) );
                foreach ( $default_setup['components'] as $component_data ) {
                    update_post_meta( $id, $component_data['component'] . '_enable', '1' );
                }
                if ( $default_setup['layout'] ) {
                    update_post_meta( $id, '_xlwcty_builder_template', $default_setup['layout'] );
                }
                if ( $default_setup['component_layout'] ) {
                    update_post_meta( $id, '_xlwcty_builder_layout', wp_json_encode( $default_setup['component_layout'] ) );
                }
                update_post_meta( $id, '_xlwcty_menu_order', 1 );
                update_post_meta( $id, '_wp_page_template', 'default' );
            }
            update_option( 'xlwcty_default_posts', 'yes', false );
        }

        wp_schedule_single_event( time() + 2, 'xlwcty_installed' );
    }

    public function xlwcty_insert_default_options() {
        global $post;
        if ( $post instanceof WP_Post && ( XLWCTY_Common::is_load_admin_assets( 'builder' ) || XLWCTY_Common::is_load_admin_assets( 'single' ) ) ) {
            $is_default = get_post_meta( $post->ID, '_xlwcty_is_default', true );
            if ( empty( $is_default ) ) {
                $default_component_layout = array(
                    'basic'      => array(
                        'first' => array(
                            array(
                                'slug'      => '_xlwcty_order',
                                'component' => '_xlwcty_order',
                                'name'      => __( 'Order Confirmation', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_customer_information',
                                'component' => '_xlwcty_customer_information',
                                'name'      => __( 'Customer Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_order_details',
                                'component' => '_xlwcty_order_details',
                                'name'      => __( 'Order Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_additional_info',
                                'component' => '_xlwcty_additional_info',
                                'name'      => __( 'Additional Information', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                        ),
                    ),
                    'two_column' => array(
                        'first'  => array(
                            array(
                                'slug'      => '_xlwcty_order',
                                'component' => '_xlwcty_order',
                                'name'      => __( 'Order Confirmation', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_customer_information',
                                'component' => '_xlwcty_customer_information',
                                'name'      => __( 'Customer Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_order_details',
                                'component' => '_xlwcty_order_details',
                                'name'      => __( 'Order Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_additional_info',
                                'component' => '_xlwcty_additional_info',
                                'name'      => __( 'Additional Information', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                        ),
                        'second' => array(),
                        'third'  => array(),
                    ),
                    'mobile'     => array(
                        'first' => array(
                            array(
                                'slug'      => '_xlwcty_order',
                                'component' => '_xlwcty_order',
                                'name'      => __( 'Order Confirmation', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_customer_information',
                                'component' => '_xlwcty_customer_information',
                                'name'      => __( 'Customer Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_order_details',
                                'component' => '_xlwcty_order_details',
                                'name'      => __( 'Order Details', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                            array(
                                'slug'      => '_xlwcty_additional_info',
                                'component' => '_xlwcty_additional_info',
                                'name'      => __( 'Additional Information', 'woo-thank-you-page-nextmove-lite' ),
                            ),
                        ),
                    ),
                );
                update_post_meta( $post->ID, '_xlwcty_builder_template', 'basic' );
                update_post_meta( $post->ID, '_xlwcty_builder_layout', wp_json_encode( $default_component_layout ) );
                update_post_meta( $post->ID, '_xlwcty_order_details_enable', '1' );
                update_post_meta( $post->ID, '_xlwcty_customer_information_enable', '1' );
                update_post_meta( $post->ID, '_xlwcty_order_enable', '1' );
                update_post_meta( $post->ID, '_xlwcty_is_default', 'yes' );
            }
        }
    }

    /**
     * Sorter function to sort array by internal key called priority
     *
     * @param type $a
     * @param type $b
     *
     * @return int
     */
    public static function _sort_by_priority( $a, $b ) {
        if ( $a['position'] == $b['position'] ) {
            return 0;
        }

        return ( $a['position'] < $b['position'] ) ? - 1 : 1;
    }

    public static function add_metaboxes() {
        /**
         * Add Rules metabox
         */
        add_meta_box( 'xlwcty_rules', __( 'Rules', 'woo-thank-you-page-nextmove-lite' ), array(
            __CLASS__,
            'rules_metabox',
        ), XLWCTY_Common::get_thank_you_page_post_type_slug(), 'normal', 'high' );

        /**
         * Add custom thank you page selection metabox.
         */
        add_meta_box( 'xlwcty-custom-page', __( 'Select Custom Page', 'woo-thank-you-page-nextmove-lite' ), array(
            __CLASS__,
            'xlwcty_select_custom_thank_you_page',
        ), XLWCTY_Common::get_thank_you_page_post_type_slug(), 'side', 'core' );

        /**
         * Add shortcode metabox
         */
        add_meta_box( 'xlwcty_shortcodes', __( 'Available Shortcodes', 'woo-thank-you-page-nextmove-lite' ), array(
            __CLASS__,
            'available_shortcodes_metabox',
        ), XLWCTY_Common::get_thank_you_page_post_type_slug(), 'normal', 'high' );
    }

    public static function add_metaboxes_newpost() {
        if ( ! isset( $_GET['post'] ) && empty( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            add_meta_box( 'xlwcty_new_post', __( 'Getting Started', 'woo-thank-you-page-nextmove-lite' ), array( __CLASS__, 'new_post_metabox' ), XLWCTY_Common::get_thank_you_page_post_type_slug(), 'normal', 'high' );
        }
    }

    public static function rules_metabox() {
        include_once plugin_dir_path( XLWCTY_PLUGIN_FILE ) . 'admin/views/metabox-rules.php';
    }

    public static function xlwcty_select_custom_thank_you_page() {
        ?>
        <p><strong><?php echo esc_html__( 'Redirect to Custom Page', 'woo-thank-you-page-nextmove-lite' ); ?></strong></p>
        <?php wp_nonce_field( 'xlwcty_save_thankyou_page_' . get_the_ID(), 'xlwcty_thankyou_page_nonce', false ); ?>
        <select name="xlwcty_custom_thank_you_page" id="xlwcty_custom_thank_you_page">
            <option value=""><?php echo esc_attr( __( 'Use current page', 'woo-thank-you-page-nextmove-lite' ) ); ?></option>

            <?php
            $custom_pages = get_option( 'xlwcty_custom_thank_you_pages', array() );
            $post_id      = isset( $_REQUEST['post'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['post'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            $pages        = get_pages();

            foreach ( $pages as $page ) {
                $selected = ( isset( $custom_pages[ $post_id ] ) && $page->ID == $custom_pages[ $post_id ] ) ? 'selected' : '';
                $option   = '<option value="' . esc_attr( $page->ID ) . '" ' . $selected . '>';
                $option   .= esc_html( $page->post_title );
                $option   .= '</option>';

                echo $option; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
            }
            ?>
        </select>
        <p><?php echo esc_html__( 'Choose a page above if you want to redirect buyer to a custom thank you page. This page will show once rules are validated.', 'woo-thank-you-page-nextmove-lite' ); ?></p>
        <script>
            jQuery(document).ready(function ($) {
                $('#xlwcty_custom_thank_you_page').select2();
            });
        </script>
        <?php
    }

    public static function available_shortcodes_metabox() {
        if ( ! isset( $_REQUEST['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            return;
        }
        $item_id            = sanitize_text_field( wp_unslash( $_REQUEST['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
        $data               = XLWCTY_Common::get_item_data( $item_id );
        $premium_components = XLWCTY_Common::get_premium_components();
        echo '<div class="xlwcty_tb_content" id="xlwcty_merge_tags_invenotry_bar_help">';
        echo '<table class="table widefat xlwcty_available_shortcodes">';
        echo '<thead>';
        echo '<tr>';
        echo '<th><strong>' . esc_html__( 'Component', 'woo-thank-you-page-nextmove-lite' ) . '</strong></th>';
        echo '<th><strong>' . esc_html__( 'Shortcode', 'woo-thank-you-page-nextmove-lite' ) . '</strong></th>';
        echo '</tr>';
        echo '</thead>';

        echo '<tbody>';
        echo '<tr>';
        echo '<td>' . esc_html__( 'All Components', 'woo-thank-you-page-nextmove-lite' ) . '</td>';
        echo '<td><input type="text" style="width: 75%;" onClick="this.select()" readonly value="[xlwcty_load]"><br> <span class="desc">' . esc_html__( 'This shortcode is used to display the whole thank you page layout according to the selected template', 'woo-thank-you-page-nextmove-lite' ) . '</span></td>';
        echo '</tr>';
        if ( isset( $data['builder_template'] ) && '' !== $data['builder_template'] ) {
            $builder_layout = ( isset( $data['builder_layout'] ) ) ? $data['builder_layout'] : false;
            if ( false !== $builder_layout ) {
                $builder_layout = json_decode( $builder_layout, true );

                if ( isset( $builder_layout[ $data['builder_template'] ] ) ) {
                    foreach ( $builder_layout[ $data['builder_template'] ] as $section ) {
                        if ( is_array( $section ) && count( $section ) > 0 ) {
                            foreach ( $section as $component ) {
                                // for premium components
                                if ( in_array( $component['slug'], $premium_components, true ) ) {
                                    continue;
                                }

                                $slug = substr( $component['slug'], 1 );
                                echo '<tr>';
                                echo '<td>' . esc_attr( $component['name'] ) . '</td>';
                                echo '<td><input type="text" style="width: 75%;" onClick="this.select()" readonly value="' . esc_html( '[' . $slug . ']' ) . '"></td>';
                                echo '</tr>';
                            }
                        }
                    }
                }
            }
        }
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    public static function new_post_metabox() {
        ?>
        <h3><?php esc_html_e( "Congrats! You're on your way to creating a new Thank You Page. Follow these 4 simple steps:", 'woo-thank-you-page-nextmove-lite' ); ?></h3>
        <ul>
            <li>
                <strong><?php esc_html_e( 'Step 1', 'woo-thank-you-page-nextmove-lite' ); ?></strong>: <?php esc_html_e( 'Enter the page title above to name your Thank you page.', 'woo-thank-you-page-nextmove-lite' ); ?>
            </li>
            <li>
                <strong><?php esc_html_e( 'Step 2', 'woo-thank-you-page-nextmove-lite' ); ?></strong>: <?php esc_html_e( 'Select the Rules below. The page will open when set rules were matched.', 'woo-thank-you-page-nextmove-lite' ); ?>
            </li>
            <li>
                <strong><?php esc_html_e( 'Step 3', 'woo-thank-you-page-nextmove-lite' ); ?></strong>: <?php esc_html_e( 'Input the page priority on the right sidebar.', 'woo-thank-you-page-nextmove-lite' ); ?>
            </li>
            <li>
                <strong><?php esc_html_e( 'Step 4', 'woo-thank-you-page-nextmove-lite' ); ?></strong>: <?php esc_html_e( 'Press the Publish button on the top right sidebar. You will be automatically redirected to a components UI.', 'woo-thank-you-page-nextmove-lite' ); ?>
            </li>
            <li>
                <strong><?php esc_html_e( 'Step 5', 'woo-thank-you-page-nextmove-lite' ); ?></strong>: <?php esc_html_e( "Choose the components you'd like to display, edit and arrange them in order.", 'woo-thank-you-page-nextmove-lite' ); ?>
            </li>
            <li>
                <strong><?php esc_html_e( 'Step 6', 'woo-thank-you-page-nextmove-lite' ); ?></strong>: <?php esc_html_e( "Hit Preview and you're all set to go live!", 'woo-thank-you-page-nextmove-lite' ); ?>
            </li>
        </ul>
        <?php
    }

    public function xlwcty_add_options_countdown_metabox() {
        XLWCTY_Admin_Post_Options::prepere_default_config();
        XLWCTY_Admin_Post_Options::setup_fields();
    }

    public function xlwcty_add_options_menu_order_metabox() {
        XLWCTY_Admin_Post_Options::menu_order_metabox_fields();
    }

    /**
     * Render options for woocommerce custom option page
     */
    public function xlwcty_woocommerce_options_page() {
        if ( 'blank' === get_option( 'xlp_is_opted', 'blank' ) ) {
            include_once( 'views/optin-temp.php' );
        } else {
            require_once( $this->get_admin_uri() . 'includes/xlwcty-post-table.php' );
            $unlock_pro_link = add_query_arg( array(
                'utm_source'   => 'nextmove-lite',
                'utm_medium'   => 'sidebar',
                'utm_campaign' => 'plugin-resource',
                'utm_term'     => 'buy_now_unlock_pro',
            ), 'https://xlplugins.com/woocommerce-thank-you-page-nextmove/' );
            ?>
            <style>
                body {
                    position: relative;
                    height: auto;
                }
            </style>
            <div class="wrap cmb2-options-page xlwcty_global_option">
                <?php
                if ( filter_input( INPUT_GET, 'section' ) == 'settings' && filter_input( INPUT_GET, 'tab' ) == 'xl-thank-you' ) {
                    $this->xlwcty_admin_page_settings_render();
                } else {
                    if ( 'yes' == filter_input( INPUT_GET, 'activated' ) && XLWCTY_VERSION !== get_option( 'xlwcty_rewrite_flushed_version' ) ) {
                        /** Flush once per activation/version, not on every load of a URL that carries ?activated=yes */
                        flush_rewrite_rules();
                        update_option( 'xlwcty_rewrite_flushed_version', XLWCTY_VERSION, false );
                    }
                    ?>
                    <h1 class="wp-heading-inline"><?php echo esc_html__( 'Thank You Pages', 'woo-thank-you-page-nextmove-lite' ); ?></h1>
                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . XLWCTY_Common::get_thank_you_page_post_type_slug() ) ); ?>"
                       class="page-title-action"><?php esc_html_e( 'Add New', 'woo-thank-you-page-nextmove-lite' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=xl-thank-you&section=settings' ) ); ?>"
                       class="page-title-action xlwcty-a-blue"><?php esc_html_e( 'Settings', 'woo-thank-you-page-nextmove-lite' ); ?></a>

                    <div class="clearfix"></div>
                    <?php XLWCTY_Admin_CMB2_Support::render_trigger_nav(); ?>

                    <div id="poststuff">
                        <div class="inside">
                            <div class="inside">
                                <div class="xlwcty_options_page_col2_wrap">
                                    <div class="xlwcty_options_page_left_wrap">
                                        <?php
                                        $table       = new XLWCTY_Post_Table();
                                        $table->data = XLWCTY_Common::get_post_table_data( XLWCTY_Admin_CMB2_Support::get_current_trigger() );
                                        $table->prepare_items();
                                        $table->display();
                                        ?>
                                        <div class="postbox xlwcty_side_content" style="margin-top=20px;">
                                            <div class="inside">
                                                <h3><i class="dashicons dashicons-plus-alt" style="color: #d54e21;font-size: 18px;"></i><?php esc_html_e( 'Get More Out of NextMove', 'woo-thank-you-page-nextmove-lite' ); ?></h3>
                                                <p><?php esc_html_e( "Don't miss out these features:", 'woo-thank-you-page-nextmove-lite' ); ?></p>
                                                <ul class="icon_cross">
                                                    <li><strong><?php esc_html_e( 'Personalized & Dynamic Coupons', 'woo-thank-you-page-nextmove-lite' ); ?></strong> – <?php esc_html_e( 'Reveal personalized coupon code to nudge your buyers to buy again.', 'woo-thank-you-page-nextmove-lite' ); ?></li>
                                                    <li><strong><?php esc_html_e( 'Smart Bribe', 'woo-thank-you-page-nextmove-lite' ); ?></strong> – <?php esc_html_e( 'Unlock a discount coupon in return for a share. Best way to go viral.', 'woo-thank-you-page-nextmove-lite' ); ?></li>
                                                    <li><strong><?php esc_html_e( 'Recently Viewed & Recommended Products', 'woo-thank-you-page-nextmove-lite' ); ?></strong> – <?php esc_html_e( "Help buyers discover products they'll like.", 'woo-thank-you-page-nextmove-lite' ); ?></li>
                                                    <li><strong><?php esc_html_e( 'Social Share', 'woo-thank-you-page-nextmove-lite' ); ?></strong> – <?php esc_html_e( 'Encourage buyers to share their recent purchase with their friends on social channels. Reach the right audience.', 'woo-thank-you-page-nextmove-lite' ); ?>
                                                    </li>
                                                </ul>
                                                <p><?php esc_html_e( 'And the list goes on ...', 'woo-thank-you-page-nextmove-lite' ); ?></p>
                                                <center><a class="button-primary" href="<?php echo esc_url( $unlock_pro_link ); ?>"><?php esc_html_e( 'Unlock all the Awesome Features now', 'woo-thank-you-page-nextmove-lite' ); ?></a></center>
                                                <p></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="xlwcty_options_page_right_wrap">
                                        <?php do_action( 'xlwcty_options_page_right_content' ); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <?php
        }
    }

    public function xlwcty_admin_page_settings_render() {
        $xlwcty_faq = array(
            __( 'I was unable to set up Thank You Page?', 'woo-thank-you-page-nextmove-lite' )                                        => __( 'Kindly visit our <a href="https://xlplugins.com/documentation/nextmove-woocommerce-thank-you-page/getting-started/">documentation</a> to know more about how to setup thank you pages. ', 'woo-thank-you-page-nextmove-lite' ),
            __( 'Thank You page is not coming on frontend?', 'woo-thank-you-page-nextmove-lite' )                                     => __( 'Visit this step-by-step <a href="https://xlplugins.com/documentation/nextmove-woocommerce-thank-you-page/troubleshooting-guides/thank-you-page-didnt-show/">documentation guide</a> to uncover the reasons for why Thank You Page may not be showing up.. ', 'woo-thank-you-page-nextmove-lite' ),
            __( 'Who is Next Move ideal for?', 'woo-thank-you-page-nextmove-lite' )                                                   => __( 'Next Move is for WooCommerce store owners who want to generate repeat orders on autopilot. They understand the real potential of Thank You pages in the funnel but never had the right tools to exploit it.', 'woo-thank-you-page-nextmove-lite' ),
            __( 'Does NextMove Modify existing Thank You page or creates a new Thank You page?', 'woo-thank-you-page-nextmove-lite' ) => __( 'NextMove generates a new thank you page and adds components as defined by you.', 'woo-thank-you-page-nextmove-lite' ),
            __( 'What is referred to as a component?', 'woo-thank-you-page-nextmove-lite' )                                           => __( 'Each section on the WooCommerce Thank You page such as Order Confirmation, Items, Billing Information, Text, Image, HTML, Videos etc are referred to as a component.', 'woo-thank-you-page-nextmove-lite' ),
            __( 'What kind of components can I add to my Thank You Pages?', 'woo-thank-you-page-nextmove-lite' )                      => __( "There are 17 different components or what we call the building blocks in Thank You pages. See the pricing table to refer. You can choose and add whatever components you want on your Thank You Pages. It's as zippy and hassle-free as it sounds!", 'woo-thank-you-page-nextmove-lite' ),
            __( "Can I customize the components to match my site's themes?", 'woo-thank-you-page-nextmove-lite' )                     => __( "Yes, all the components of Next Move can be customized. Match the skin colors to your store's theme, add borders, change the font size and more. Nothing is rigid here.", 'woo-thank-you-page-nextmove-lite' ),
            __( 'Can I turn off individual components?', 'woo-thank-you-page-nextmove-lite' )                                         => __( 'Absolutely! You can turn off different components based your choice and requirements.', 'woo-thank-you-page-nextmove-lite' ),
            __( 'Can I set up multiple Thank You Pages based on product or categories?', 'woo-thank-you-page-nextmove-lite' )         => __( 'Yes, You can set up as many Thank you pages as you like. You can dive deep and show Thank you pages to customers based on their order value, items purchased, payment gateways, shipping methods used, country of visitor and other parameters. Sky is the limit. Quite literally.', 'woo-thank-you-page-nextmove-lite' ),
            __( 'What is Rule Builder?', 'woo-thank-you-page-nextmove-lite' )                                                         => __( 'Rule builder allows you set up different rules and only when conditions are met a particular thank you page is shown.<br/>Say you want to show specific thank you page based on different items purchased. You can set up the rule to show different pages when rules are met.', 'woo-thank-you-page-nextmove-lite' ),
            __( 'Do I need to make an order every time to preview the page?', 'woo-thank-you-page-nextmove-lite' )                    => __( 'No, We have the feature to choose the preview order and look at how Thank You page would look. Once you are satisfied with the look, you can switch it.', 'woo-thank-you-page-nextmove-lite' ),
            __( 'Can I build Thank You page in sandbox mode until I finalized the page?', 'woo-thank-you-page-nextmove-lite' )        => __( "Yes, There is a global setting in which you can choose to switch NextMove Mode to sandbox mode while building pages. Don't forget to switch to Live mode when done :)", 'woo-thank-you-page-nextmove-lite' ),
            __( 'I run my website in a different language. Can I change the text?', 'woo-thank-you-page-nextmove-lite' )              => __( 'Yes, you can easily create Thank You Pages in your language. We are also compatible with WPML.', 'woo-thank-you-page-nextmove-lite' ),
        );
        ?>
        <div class="notice">
            <p><?php
                /* translators: 1: NextMove listing URL, 2: plugin name. */
                printf( wp_kses_post( __( 'Back to <a href="%1$s">%2$s</a> listing.', 'woo-thank-you-page-nextmove-lite' ) ), esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() ) ), esc_html( XLWCTY_FULL_NAME ) );
                ?></p>
        </div>
        <div class="wrap xlwcty_global_option">
            <h1 class="wp-heading-inline"><?php esc_html_e( 'Settings', 'woo-thank-you-page-nextmove-lite' ); ?></h1>
            <div class="wrap cmb2-options-page xlwcty_global_option">
                <div class="xlwcty-help-half-left">
                    <div class="inside">
                        <?php cmb2_metabox_form( 'xlwcty_global_settings', 'xlwcty_global_settings' ); ?>
                    </div>
                </div>
                <div class="xlwcty-help-half-right xlwcty-debug-wrap">
                    <div id="poststuff" class="wrap">
                        <h3> <?php esc_html_e( 'Troubleshoot Your Page', 'woo-thank-you-page-nextmove-lite' ); ?></h3>
                        <div class="postbox-container">
                            <div class="postbox xlwcty_debug_option">
                                <div class="inside">
                                    <?php cmb2_metabox_form( 'xlwcty_debug_settings', 'xlwcty_debug_settings' ); ?>
                                </div>
                            </div>
                            <div class="accordion-container">
                                <h3> <?php esc_html_e( 'FAQs', 'woo-thank-you-page-nextmove-lite' ); ?></h3>
                                <ul class="outer-border">
                                    <?php
                                    $index = 0;
                                    foreach ( $xlwcty_faq as $key => $val ) {
                                        ?>
                                        <li class="control-section accordion-section" id="">
                                            <h4 class="accordion-section-title hndle" tabindex="<?php echo esc_attr( $index ); ?>">
                                                <?php echo esc_html( $key ); ?>
                                            </h4>
                                            <div class="accordion-section-content ">
                                                <?php echo wp_kses_post( $val ); ?>
                                            </div><!-- .accordion-section-content -->
                                        </li><!-- .accordion-section -->
                                        <?php
                                        $index ++;
                                    }
                                    ?>
                                </ul><!-- .outer-border -->
                            </div>
                        </div>
                        <div class="clear"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Loading additional assets for toggle/switch button
     */
    public function cmb2_load_toggle_button_assets() {

        if ( XLWCTY_Common::is_load_admin_assets( 'all' ) ) {
            wp_enqueue_style( 'cmb2_switch-css', $this->get_admin_url() . '/includes/cmb2-addons/switch/switch_metafield.css', array(), XLWCTY_VERSION );
            //CMB2 Switch Styling
            wp_enqueue_script( 'cmb2_switch-js', $this->get_admin_url() . '/includes/cmb2-addons/switch/switch_metafield.js', array(), XLWCTY_VERSION, true );
        }
    }

    /**
     * Get Admin path
     * @return string plugin admin path
     */
    public function get_admin_url() {
        return plugin_dir_url( XLWCTY_PLUGIN_FILE ) . 'admin';
    }

    /**
     * Hooked over `admin_enqueue_scripts`
     * Enqueue scripts and css to wp-admin
     */
    public function xlwcty_enqueue_admin_assets() {
        if ( XLWCTY_Common::is_load_admin_assets( 'all' ) ) {
            if ( XLWCTY_Common::is_load_admin_assets( 'builder' ) ) {
                wp_enqueue_style( 'xlwcty-mCustomScrollbar-css', $this->get_admin_url() . '/assets/css/jquery.mCustomScrollbar.min.css', array(), XLWCTY_VERSION );
            }
            wp_enqueue_style( 'xlwcty_admin-css', $this->get_admin_url() . '/assets/css/xlwcty-admin-style.css', array(), XLWCTY_VERSION );
            if ( XLWCTY_Common::is_load_admin_assets( 'builder' ) ) {
                wp_enqueue_style( 'xlwcty_admin-builder-css', $this->get_admin_url() . '/assets/css/xlwcty-admin-builder.css', array(), XLWCTY_VERSION );
                if ( is_rtl() ) {
                    wp_enqueue_style( 'xlwcty_admin-builder-css-rtl', $this->get_admin_url() . '/assets/css/xlwcty-admin-builder-rtl.css', array(), XLWCTY_VERSION );
                }
            }

            if ( XLWCTY_Common::is_load_admin_assets( 'builder' ) ) {
                wp_enqueue_style( 'xlwcty-swal-css', $this->get_admin_url() . '/assets/css/sweetalert.css', array(), XLWCTY_VERSION );
                wp_enqueue_script( 'xlwcty-swal-js', $this->get_admin_url() . '/assets/js/sweetalert2.min.js', array(), XLWCTY_VERSION, false );
            }
            wp_register_script( 'jquery-masked-input', $this->get_admin_url() . '/assets/js/jquery.maskedinput.min.js', array( 'jquery' ), XLWCTY_VERSION, false );

            if ( XLWCTY_Common::is_load_admin_assets( 'single' ) ) {
                wp_enqueue_script( 'jquery-masked-input' );
            }
            wp_enqueue_script( 'xlwcty_admin-js', $this->get_admin_url() . '/assets/js/xlwcty-admin.js', array(
                'jquery',
                'cmb2-scripts',
                'xlwcty-cmb2-conditionals',
                'wp-util',
            ), XLWCTY_VERSION, true );
            wp_register_script( 'xlwcty-modal', $this->get_admin_url() . '/assets/js/xlwcty-modal.min.js', array( 'jquery' ), XLWCTY_VERSION, false );
            wp_register_style( 'xlwcty-modal', $this->get_admin_url() . '/assets/css/xlwcty-modal.css', array(), XLWCTY_VERSION );

            wp_enqueue_script( 'xlwcty-modal' );
            wp_enqueue_style( 'xlwcty-modal' );
            wp_enqueue_script( 'jquery' );
            wp_enqueue_script( 'jquery-ui-sortable' );
            wp_enqueue_script( 'jquery-ui-draggable' );
            wp_enqueue_script( 'jquery-ui-droppable' );
            wp_enqueue_script( 'accordion' );
            if ( XLWCTY_Common::is_load_admin_assets( 'builder' ) ) {
                wp_enqueue_script( 'xlwcty-mCustomScrollbar-js', $this->get_admin_url() . '/assets/js/jquery.mCustomScrollbar.min.js', array(), XLWCTY_VERSION, false );
            }

            wp_localize_script( 'xlwcty_admin-js', 'xlwcty_localized_texts', array(
                'no_orders'        => array(
                    'title' => __( 'Oops!', 'woo-thank-you-page-nextmove-lite' ),
                    'text'  => __( 'We do not have any orders to generate preview.', 'woo-thank-you-page-nextmove-lite' ),
                ),
                'no_component'     => array(
                    'title' => __( 'Oops!', 'woo-thank-you-page-nextmove-lite' ),
                    'text'  => __( 'Please chose at least one component.', 'woo-thank-you-page-nextmove-lite' ),
                ),
                'changes'          => array(
                    'title'             => __( 'Changes have been made!', 'woo-thank-you-page-nextmove-lite' ),
                    'text'              => __( 'You need to save changes before generating preview.', 'woo-thank-you-page-nextmove-lite' ),
                    'confirmButtonText' => __( 'Yes, Save It!', 'woo-thank-you-page-nextmove-lite' ),
                ),
                'no_orders'        => array(
                    'title' => __( 'Oops!', 'woo-thank-you-page-nextmove-lite' ),
                    'text'  => __( 'We do not have any orders to generate preview.', 'woo-thank-you-page-nextmove-lite' ),
                ),
                'saving'           => array(
                    'title' => __( 'Saving Your Data', 'woo-thank-you-page-nextmove-lite' ),
                    'text'  => '',
                ),
                'reset_permalinks' => array(
                    'title' => __( 'Warning', 'woo-thank-you-page-nextmove-lite' ),
                    'text'  => __( 'You would need to reset permalinks to generate Preview. Go to Admin -> Settings -> Permalinks and Reset. ', 'woo-thank-you-page-nextmove-lite' ),
                ),
            ) );

            wp_localize_script( 'xlwcty_admin-js', 'builder_page_url', array( admin_url( 'admin.php?page=xlwcty_builder' ) ) );
            wp_localize_script( 'xlwcty_admin-js', 'xlwcty_site_url', array( site_url() ) );
            wp_localize_script( 'xlwcty_admin-js', 'xlwcty_admin_permalink', array( admin_url( 'options-permalink.php' ) ) );
            wp_localize_script( 'xlwcty_admin-js', 'xlwctyParams', array(
                'ajax_nonce'            => wp_create_nonce( 'xlwctyaction-admin' ),
                'ajax_url'              => admin_url( 'admin-ajax.php' ),
                'search_products_nonce' => wp_create_nonce( 'search-products' ),
            ) );
            wp_localize_script( 'xlwcty_admin-js', 'xlwcty_nonces', array(
                'xlwcty_get_pages_for_order' => wp_create_nonce( 'xlwcty_get_pages_for_order' ),
            ) );

            $go_pro_link = add_query_arg( array(
                'utm_source'   => 'nextmove-lite',
                'utm_medium'   => 'modals-click',
                'utm_campaign' => 'optin-modals',
                'utm_term'     => 'go-pro{current_slug}',
            ), 'https://xlplugins.com/woocommerce-thank-you-page-nextmove/' );
            wp_localize_script( 'xlwcty_admin-js', 'buy_pro_helper', array(
                'buy_now_link'        => $go_pro_link,
                'call_to_action_text' => __( 'Upgrade To PRO &nbsp;<i class="dashicons dashicons-arrow-right-alt"></i>', 'woo-thank-you-page-nextmove-lite' ),
                'protabs'             => array(),
                'proacc'              => array(
                    '_xlwcty_recently_viewed_product',
                    '_xlwcty_related_product',
                    '_xlwcty_specific_product',
                    '_xlwcty_cross_sell_product',
                    '_xlwcty_upsell_product',
                    '_xlwcty_coupon',
                    '_xlwcty_social_coupons',
                    '_xlwcty_share_order',
                    '_xlwcty_social_sharing',
                    '_xlwcty_birth_date',
                ),
                'popups'              => array(
                    '_xlwcty_recently_viewed_product' => array(
                        'title'   => __( 'Recently Viewed is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'While browsing your store, shoppers may have come across products they liked but did not buy. Show recently viewed items, to remind them about what they left behind.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_related_product'         => array(
                        'title'   => __( 'Related Products is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Related products are items related to what your buyers bought.  Help them discover products that they are likely to buy based on recent purchase.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_specific_product'        => array(
                        'title'   => __( 'Specific Products is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'You can now add specific products to the list to show to your buyers. These may be the ones you think people will like because they are best sellers or most reviewed.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_cross_sell_product'      => array(
                        'title'   => __( 'Cross Sell Products is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Cross-sells are products that are complementary/better quality products. Use the prime real estate on Thank You page to make buyers spend more.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_upsell_product'          => array(
                        'title'   => __( 'UpSell Products is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Upsells are products that are complementary/better quality products. Use the prime real estate on Thank You page to make buyers spend more.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_coupon'                  => array(
                        'title'   => __( 'Coupons is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Nudge your customers to get the items they like by unlocking a personalized time-bound coupon code. This gives them a reason to make their next purchase soon.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_social_coupons'          => array(
                        'title'   => __( 'Smart Bribe is a PRO Feature ', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Use Smart Bribe to reward your buyers with a discount coupon for promoting your store to their personal audience of friends. It\'s an audience you\'d have to spend to otherwise reach out to.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_share_order'             => array(
                        'title'   => __( 'Social Share is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Encourage people to share their recent purchase with their friends on social channels. Since they\'ve just bought, they trust you and are more likely to agree to your request.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_social_sharing'          => array(
                        'title'   => __( 'Join Us is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Encourage your buyers to become your fans and followers on popular social networks. Having social plugins on Thank You pages means building followers on automation.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                    '_xlwcty_birth_date'              => array(
                        'title'   => __( 'Birth Date is a PRO Feature', 'woo-thank-you-page-nextmove-lite' ),
                        'content' => __( 'Birth date is a powerful feature introduced on popular demand. It asks your buyers their birthday and follows up with them with a special discount code.', 'woo-thank-you-page-nextmove-lite' ),
                    ),
                ),
            ) );

            $this->xlwcty_admin_head_temp_preview();
            global $template_previews;
            global $template_previews_template;
            global $xlwcty_template_previews_default;

            wp_localize_script( 'xlwcty_admin-js', 'xlwcty_layout_preview', array( $template_previews ) );
            wp_localize_script( 'xlwcty_admin-js', 'xlwcty_layout_preview_template', array( $template_previews_template ) );

            wp_localize_script( 'xlwcty_admin-js', 'xlwcty_layout_preview_default', array( $xlwcty_template_previews_default ) );
            $g_settings = XLWCTY_Core()->data->get_option();
            global $xlwcty_components_message;
            if ( is_array( $g_settings ) && count( $g_settings ) > 0 ) {
                $xlwcty_components_message = array();
                if ( empty( $g_settings['google_map_api'] ) ) {
                    $xlwcty_components_message['_xlwcty_google_map'] = $g_settings['google_map_error_txt'];
                }
                if ( count( $xlwcty_components_message ) > 0 ) {
                    wp_localize_script( 'xlwcty_admin-js', 'xlwcty_components_message', $xlwcty_components_message );
                }
            }
        }
        $cmb2_nonce = wp_create_nonce( 'cmb2_nonce' );
        wp_localize_script( 'xlwcty_admin-js', 'cmb2_vars', array(
            'nonce' => $cmb2_nonce,
        ) );

        $page = filter_input( INPUT_GET, 'page' );
        if ( empty( $page ) ) {
            return;
        }
        if ( in_array( $page, [ 'xl-cart', 'xl-checkout', 'xl-automations', 'xl-payments' ], true ) ) {
            wp_enqueue_style( 'xlwcty_admin-css', $this->get_admin_url() . '/assets/css/xl-submenu-pages.min.css', array(), XLWCTY_VERSION );
            wp_enqueue_script( 'xl-addon-installer', $this->get_admin_url() . '/assets/js/xl-addon-installer.js', array( 'jquery' ), XLWCTY_VERSION, true );
            $xl_installer_data['nonce'] = wp_create_nonce( 'xl_addon_installation_nonce' );
            wp_localize_script( 'xl-addon-installer', 'xl_installer_data', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => $xl_installer_data['nonce'],  // Add nonce to xl_installer_data
            ) );
        }

        if ( 'wc-settings' === $page && 'xl-thank-you' === filter_input( INPUT_GET, 'tab' ) && 'blank' === get_option( 'xlp_is_opted', 'blank' ) ) {
            wp_enqueue_style( 'xlo-optin-css', $this->get_admin_url() . '/assets/css/xlo-optin.css', array(), XLWCTY_VERSION );
            wp_enqueue_script( 'xlo-optin-js', $this->get_admin_url() . '/assets/js/xlo-optin.js', array( 'jquery' ), XLWCTY_VERSION, true );
            $xlo_optin_nonce = wp_create_nonce( 'xlo_optin_nonce' );
            wp_localize_script( 'xlo-optin-js', 'xlo_optin_vars', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => $xlo_optin_nonce,
            ) );

            echo "<style>#xlo-wrap .xlo-actions .xlo_loader { background: url('" . esc_url( admin_url( 'images/spinner.gif' ) ) . "') no-repeat rgba(238, 238, 238, 0.5); }</style>";
        }
    }

    public function xlwcty_admin_head_temp_preview() {
        global $template_previews;
        global $template_previews_template;
        global $xlwcty_template_previews_default;

        if ( filter_input( INPUT_GET, 'id' ) == null ) {
            return;
        }
        $temp_preview_post_id = absint( filter_input( INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT ) );
        if ( ! $temp_preview_post_id ) {
            return;
        }
        $template_previews = array();
        $template          = get_post_meta( $temp_preview_post_id, '_xlwcty_builder_template', true );
        $layout            = get_post_meta( $temp_preview_post_id, '_xlwcty_builder_layout', true );

        $template_previews_template = $template != '' ? $template : 'basic';
        //basic default components
        $template_previews['basic']['first'] = array();
        //two_column default components
        $template_previews['two_column']['first']  = array();
        $template_previews['two_column']['second'] = array();
        $template_previews['two_column']['third']  = array();
        $template_previews['mobile']['first']      = array();
        $xlwcty_template_previews_default                 = $template_previews;
        if ( $layout != '' ) {
            $template_data = json_decode( $layout, true );
            if ( $template_data ) {
                $template_previews = wp_parse_args( $template_data, $template_previews );
                foreach ( $template_previews['basic']['first'] as $key => $val ) {
                    if ( isset( $val['$$hashKey'] ) ) {
                        unset( $val['$$hashKey'] );
                        $template_previews['basic']['first'][ $key ] = $val;
                    }
                }

                foreach ( $template_previews['two_column']['first'] as $key => $val ) {
                    if ( isset( $val['$$hashKey'] ) ) {
                        unset( $val['$$hashKey'] );
                        $template_previews['two_column']['first'][ $key ] = $val;
                    }
                }
                foreach ( $template_previews['two_column']['second'] as $key => $val ) {
                    if ( isset( $val['$$hashKey'] ) ) {
                        unset( $val['$$hashKey'] );
                        $template_previews['two_column']['second'][ $key ] = $val;
                    }
                }
            }
        }
    }

    /**
     * Hooked over `admin_enqueue_scripts`
     * Force remove Plugin update transient
     * Requires the update_plugins capability and a nonce (action: xlwcty_remove_update_transient).
     */
    public function xlwcty_remove_plugin_update_transient() {
        if ( ! isset( $_GET['remove_update_transient'] ) || '1' !== $_GET['remove_update_transient'] ) {
            return;
        }
        if ( ! current_user_can( 'update_plugins' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'xlwcty_remove_update_transient' ) ) {
            return;
        }
        delete_site_transient( 'update_plugins' );
    }

    public function xlwcty_admin_page_debug_render() {
        include_once plugin_dir_path( XLWCTY_PLUGIN_FILE ) . '/admin/views/page-help.php';
    }

    /**
     * Hooked over `xlwcty_cmb2_modify_field_tabs`
     * Sorts Tabs for settings
     *
     * @param $tabs Array of tabs
     *
     * @return mixed Sorted array
     */
    public function xlwcty_admin_reorder_tabs( $tabs ) {
        usort( $tabs, array( $this, '_sort_by_priority' ) );

        return $tabs;
    }

    /**
     * Hooked over `cmb2_render_xlwcty_html_content_field`
     * Render Html for `xlwcty_html_content` Field
     *
     * @param $field CMB@ Field object
     * @param $escaped_value Value
     * @param $object_id object ID
     * @param $object_type Obeect Type
     * @param $field_type_object Field Tpe Object
     */
    public function xlwcty_html_content_fields( $field, $escaped_value, $object_id, $object_type, $field_type_object ) {

        $cmbtypes                 = new CMB2_Types( $field );
        $switch                   = '';
        $conditional_value        = ( isset( $field->args['attributes']['data-conditional-value'] ) ? 'data-conditional-value="' . esc_attr( $field->args['attributes']['data-conditional-value'] ) . '"' : '' );
        $conditional_id           = ( isset( $field->args['attributes']['data-conditional-id'] ) ? ' data-conditional-id="' . esc_attr( $field->args['attributes']['data-conditional-id'] ) . '"' : '' );
        $xlwcty_conditional_value = ( isset( $field->args['attributes']['data-xlwcty-conditional-value'] ) ? 'data-xlwcty-conditional-value="' . esc_attr( $field->args['attributes']['data-xlwcty-conditional-value'] ) . '"' : '' );
        $xlwcty_conditional_id    = ( isset( $field->args['attributes']['data-xlwcty-conditional-id'] ) ? ' data-xlwcty-conditional-id="' . esc_attr( $field->args['attributes']['data-xlwcty-conditional-id'] ) . '"' : '' );
        $switch                   = '<div ' . $conditional_value . $conditional_id . $xlwcty_conditional_value . $xlwcty_conditional_id . $cmbtypes->concat_attrs( $field->args['attributes'] ) . ' class="cmb2-xlwcty_html" id="' . esc_attr( $field->args['id'] ) . '">';

        $switch .= ( $field->args['content'] );
        $switch .= '</div>';
        echo $switch; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped above; 'content' is developer-defined field markup (includes <script type="text/html"> templates that wp_kses would strip).
    }

    /**
     * Hooked over `postbox_classes_product_xlwcty_product_option_tabs`
     * Always open for meta boxes
     * removing closed class
     *
     * @param $classes classes
     *
     * @return mixed array of classes
     */
    public function xlwcty_metabox_always_open( $classes ) {
        if ( ( $key = array_search( 'closed', $classes ) ) !== false ) {
            unset( $classes[ $key ] );
        }

        return $classes;
    }

    /**
     * Hooked over 'plugin_action_links_{PLUGIN_BASENAME}' WordPress hook to add deactivate popup support
     *
     * @param array $links array of existing links
     *
     * @return array modified array
     */
    public function xlwcty_plugin_actions( $links ) {
        $go_pro_link         = add_query_arg( array(
            'utm_source'   => 'nextmove-lite',
            'utm_medium'   => 'text-click',
            'utm_campaign' => 'plugin-actions',
            'utm_term'     => 'go-pro',
        ), 'https://xlplugins.com/woocommerce-thank-you-page-nextmove/' );
        $links['settings']   = '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() ) . '" class="edit">' . esc_html__( 'Settings', 'woo-thank-you-page-nextmove-lite' ) . '</a>';
        $links['deactivate'] .= '<i class="xl-slug" data-slug="' . XLWCTY_PLUGIN_BASENAME . '"></i>';
        $links['go_pro']     = '<a style="font-weight: 700; color:#39b54a" href="' . $go_pro_link . '" class="go_pro_a">' . __( 'Go Pro', 'woo-thank-you-page-nextmove-lite' ) . '</a>';

        return $links;
    }

    /*     * ******** Functions For Rules Functionality Starts ************************************* */

    /**
     * Hooked to `woocommerce_settings_tabs_array`
     * Adding new tab in woocommerce settings
     *
     * @param $settings
     *
     * @return mixed
     */
    public function modify_woocommerce_settings( $settings ) {
        $settings[ XLWCTY_Common::get_wc_settings_tab_slug() ] = __( 'NextMove Lite: XLPlugins', 'woo-thank-you-page-nextmove-lite' );

        return $settings;
    }

    /**
     * Loading assets for Rules functionality
     *
     * @param $handle : handle current page
     */
    public function xlwcty_post_xlwcty_load_assets( $handle ) {
        wp_enqueue_style( 'xlwcty-admin-all', $this->get_admin_url() . '/assets/css/xlwcty-admin-all.css', array(), XLWCTY_VERSION );

        if ( XLWCTY_Common::is_load_admin_assets( 'single' ) ) {
            wp_enqueue_script( 'select2' );
        }

        if ( XLWCTY_Common::is_load_admin_assets( 'all' ) ) {
            if ( XLWCTY_Common::is_load_admin_assets( 'builder' ) ) {
                wp_enqueue_style( 'xlwcty_faicons', plugin_dir_url( XLWCTY_PLUGIN_FILE ) . 'assets/fonts/fa.css', array(), XLWCTY_VERSION );
            }
            wp_enqueue_style( 'woocommerce_admin_styles', WC()->plugin_url() . '/assets/css/admin.css', array(), XLWCTY_VERSION );
            wp_enqueue_style( 'xlwcty-admin-app', $this->get_admin_url() . '/assets/css/xlwcty-admin-app.css', array(), XLWCTY_VERSION );
            wp_enqueue_style( 'xl-chosen-css', $this->get_admin_url() . '/assets/css/chosen.css', array(), XLWCTY_VERSION );
            wp_enqueue_style( 'xl-confirm-css', $this->get_admin_url() . '/assets/css/jquery-confirm.min.css', array(), XLWCTY_VERSION );

            wp_register_script( 'xl-chosen', $this->get_admin_url() . '/assets/js/chosen/chosen.jquery.min.js', array( 'jquery' ), XLWCTY_VERSION, false );
            wp_register_script( 'xl-ajax-chosen', $this->get_admin_url() . '/assets/js/chosen/ajax-chosen.jquery.min.js', array( 'jquery', 'xl-chosen' ), XLWCTY_VERSION, false );

            if ( is_rtl() ) {
                wp_register_script( 'xl-chosen-rtl', $this->get_admin_url() . '/assets/js/chosen/chosen-rtl.min.js', array(), XLWCTY_VERSION, false );
                wp_enqueue_script( 'xl-chosen-rtl' );
            }
            wp_enqueue_script( 'xl-ajax-chosen' );
            wp_enqueue_script( 'xlwcty-admin-app', $this->get_admin_url() . '/assets/js/xlwcty-admin-app.min.js', array(
                'jquery',
                'jquery-ui-datepicker',
                'underscore',
                'backbone',
                'xl-ajax-chosen',
            ), XLWCTY_VERSION, false );
            wp_enqueue_script( 'xl-confirm-js', $this->get_admin_url() . '/assets/js/jquery-confirm.min.js', array( 'jquery' ), XLWCTY_VERSION, false );

            wp_register_script( 'xlwcty-angular-js', $this->get_admin_url() . '/assets/js/angular.min.js', array( 'jquery' ), XLWCTY_VERSION, false );
            wp_register_script( 'xlwcty-angular-app-js', $this->get_admin_url() . '/assets/js/angular-app.js', array( 'xlwcty-angular-js' ), XLWCTY_VERSION, false );
            wp_enqueue_script( 'xlwcty-angular-js' );
            wp_enqueue_script( 'xlwcty-angular-app-js' );
            $data = array(
                'ajax_nonce'            => wp_create_nonce( 'xlwctyaction-admin' ),
                'plugin_url'            => plugin_dir_url( XLWCTY_PLUGIN_FILE ),
                'ajax_url'              => admin_url( 'admin-ajax.php' ),
                'admin_url'             => admin_url(),
                'ajax_chosen'           => wp_create_nonce( 'json-search' ),
                'search_products_nonce' => wp_create_nonce( 'search-products' ),
                'text_or'               => __( 'or', 'woo-thank-you-page-nextmove-lite' ),
                'text_apply_when'       => __( 'Open this page when these conditions are matched', 'woo-thank-you-page-nextmove-lite' ),
                'remove_text'           => __( 'Remove', 'woo-thank-you-page-nextmove-lite' ),
            );
            wp_localize_script( 'xlwcty-admin-app', 'xlwctyParams', $data );
        }


        if ( $this->is_builder_page ) {
            add_filter( 'wp_default_editor', function ( $editor ) {
                return 'html';
            }, 999 );
        }
    }

    public function xlwcty_post_publish_box() {
        global $post;
        if ( XLWCTY_Common::get_thank_you_page_post_type_slug() !== $post->post_type ) {
            return;
        }
        $trigger_status = 'Activated';
        if ( $post->post_status === XLWCTY_SHORT_SLUG . 'disabled' ) {
            $trigger_status = 'Deactivated';
        }
        if ( $post->post_date ) {
            $date_format  = get_option( 'date_format' );
            $date_format  = $date_format ? $date_format : 'M d, Y';
            $publich_date = gmdate( $date_format, strtotime( $post->post_date ) );
        }
        if ( $post->post_status !== 'auto-draft' ) {
            ?>
            <div class="misc-pub-section misc-pub-post-status xlwcty_always_show">
                <?php esc_html_e( 'Status:', 'woo-thank-you-page-nextmove-lite' ); ?> <span id="post-status-display"><?php echo esc_html( $trigger_status ); ?></span>
            </div>
            <?php
        }
        if ( $post->post_date ) {
            ?>
            <div class="misc-pub-section curtime misc-pub-curtime xlwcty_always_show">
                <span id="timestamp"><?php esc_html_e( 'Added on:', 'woo-thank-you-page-nextmove-lite' ); ?> <b><?php echo esc_html( $publich_date ); ?></b></span>
            </div>
            <?php
        }
    }

    public function xlwcty_edit_form_top() {
        global $post;

        if ( XLWCTY_Common::get_thank_you_page_post_type_slug() !== $post->post_type ) {
            return;
        }
        ?>
        <div class="notice">
            <p><?php
                /* translators: 1: NextMove listing URL, 2: plugin name. */
                printf( wp_kses_post( __( 'Back to <a href="%1$s">%2$s</a> listing.', 'woo-thank-you-page-nextmove-lite' ) ), esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() ) ), esc_html( XLWCTY_FULL_NAME ) );
                ?></p>
        </div>
        <?php
    }

    public function post_updated_messages( $messages ) {
        global $post, $post_ID;

        $messages[ XLWCTY_Common::get_thank_you_page_post_type_slug() ] = array(
            0  => '', // Unused. Messages start at index 1.
            1  => sprintf( __( 'Thankyou Pages updated.', 'woo-thank-you-page-nextmove-lite' ), admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() . '' ) ),
            2  => __( 'Custom field updated.', 'woo-thank-you-page-nextmove-lite' ),
            3  => __( 'Custom field deleted.', 'woo-thank-you-page-nextmove-lite' ),
            4  => sprintf( __( 'Thankyou Pages updated. ', 'woo-thank-you-page-nextmove-lite' ), admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() . '' ) ),
            /* translators: %s: revision title */
            5  => isset( $_GET['revision'] ) ? sprintf( __( 'Trigger restored to revision from %s', 'woo-thank-you-page-nextmove-lite' ), wp_post_revision_title( (int) $_GET['revision'], false ) ) : false, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            6  => sprintf( __( 'Thankyou Pages updated. ', 'woo-thank-you-page-nextmove-lite' ), admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() . '' ) ),
            7  => sprintf( __( 'Trigger saved. ', 'woo-thank-you-page-nextmove-lite' ), admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() . '' ) ),
            8  => sprintf( __( 'Thankyou Pages updated. ', 'woo-thank-you-page-nextmove-lite' ), admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() . '' ) ),
            /* translators: %1$s: scheduled date */
            9  => sprintf( __( 'Trigger scheduled for: <strong>%1$s</strong>.', 'woo-thank-you-page-nextmove-lite' ), date_i18n( 'M j, Y @ G:i', strtotime( $post->post_date ) ) ),
            10 => __( 'Trigger draft updated.', 'woo-thank-you-page-nextmove-lite' ),
            11 => sprintf( __( 'Thankyou Pages updated. ', 'woo-thank-you-page-nextmove-lite' ), admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() . '' ) ),
        );

        return $messages;
    }

    public function maybe_activate_post() {
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'xlwcty-post-activate' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $this->change_thankyou_page_status( 'xlwcty-post-activate', 'publish', __( 'Unable to Activate', 'woo-thank-you-page-nextmove-lite' ) );
        }
    }

    public function maybe_deactivate_post() {
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'xlwcty-post-deactivate' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $this->change_thankyou_page_status( 'xlwcty-post-deactivate', XLWCTY_SHORT_SLUG . 'disabled', __( 'Unable to Deactivate', 'woo-thank-you-page-nextmove-lite' ) );
        }
    }

    /**
     * Activate/deactivate a NextMove thank you page from the listing row actions.
     * Requires a per-post nonce, the NextMove post type and edit_post capability on that post.
     *
     * @param string $action Nonce action prefix (also the `action` query arg).
     * @param string $status Post status to set.
     * @param string $error_message Message shown when the request is rejected.
     */
    protected function change_thankyou_page_status( $action, $status, $error_message ) {
        $post_id = isset( $_GET['postid'] ) ? absint( wp_unslash( $_GET['postid'] ) ) : 0;
        $nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

        if ( 0 === $post_id || ! wp_verify_nonce( $nonce, $action . '_' . $post_id ) ) {
            wp_die( esc_html( $error_message ), '', array( 'response' => 403 ) );
        }

        if ( XLWCTY_Common::get_thank_you_page_post_type_slug() !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            wp_die( esc_html( $error_message ), '', array( 'response' => 403 ) );
        }

        wp_update_post( array(
            'ID'          => $post_id,
            'post_status' => $status,
        ) );

        $section      = isset( $_GET['trigger'] ) ? sanitize_text_field( wp_unslash( $_GET['trigger'] ) ) : '';
        $redirect_url = add_query_arg( array(
            'page'    => 'wc-settings',
            'tab'     => XLWCTY_Common::get_wc_settings_tab_slug(),
            'section' => rawurlencode( $section ),
        ), admin_url( 'admin.php' ) );

        $paged = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 0;
        if ( $paged > 0 ) {
            $redirect_url = add_query_arg( array(
                'paged' => $paged,
            ), $redirect_url );
        }

        wp_safe_redirect( $redirect_url );
        exit;
    }

    public function save_menu_order( $post_id, $post = null ) {
        //Check it's not an auto save routine
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        //Perform permission checks! For example:
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        if ( class_exists( 'XL_Transient' ) ) {
            $xl_transient_obj = XL_Transient::get_instance();
        }

        // Only trust the posted values when they come from our own metabox form.
        $nonce          = isset( $_POST['xlwcty_thankyou_page_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xlwcty_thankyou_page_nonce'] ) ) : '';
        $is_valid_nonce = ( '' !== $nonce && false !== wp_verify_nonce( $nonce, 'xlwcty_save_thankyou_page_' . $post_id ) );

        //If calling wp_update_post, unhook this function so it doesn't loop infinitely
        remove_action( 'save_post_' . XLWCTY_Common::get_thank_you_page_post_type_slug(), array( $this, 'save_menu_order' ) );
        if ( $post !== null ) {
            if ( $post && $post->post_type === XLWCTY_Common::get_thank_you_page_post_type_slug() ) {
                /**
                 * Save external thank you page id in option.
                 */
                if ( $is_valid_nonce && isset( $_POST['xlwcty_custom_thank_you_page'] ) ) {
                    $custom_pages = get_option( 'xlwcty_custom_thank_you_pages', array() );
                    $custom_pages = is_array( $custom_pages ) ? $custom_pages : array();
                    $custom_page  = absint( wp_unslash( $_POST['xlwcty_custom_thank_you_page'] ) );
                    if ( $custom_page > 0 ) {
                        $custom_pages[ $post_id ] = $custom_page;
                    } else {
                        unset( $custom_pages[ $post_id ] );
                    }
                    update_option( 'xlwcty_custom_thank_you_pages', $custom_pages );
                }

                /**
                 * Update menu order and post content for thank you page
                 */
                if ( $is_valid_nonce && isset( $_POST['_xlwcty_menu_order'] ) ) {
                    $menu_order = absint( wp_unslash( $_POST['_xlwcty_menu_order'] ) );
                    if ( empty( $post->post_content ) ) {
                        /**
                         * Check for Elementor plugin
                         */
                        $check_elementor_builder = get_post_meta( $post_id, '_elementor_edit_mode', true );
                        if ( empty( $check_elementor_builder ) ) {
                            wp_update_post( array(
                                'ID'           => $post_id,
                                'menu_order'   => $menu_order,
                                'post_content' => '[xlwcty_load]',
                            ) );
                        } else {
                            wp_update_post( array(
                                'ID'         => $post_id,
                                'menu_order' => $menu_order,
                            ) );
                        }
                    } else {
                        wp_update_post( array(
                            'ID'         => $post_id,
                            'menu_order' => $menu_order,
                        ) );
                    }
                }

                // clear only NextMove's own caches.
                self::clear_nextmove_cache( $post_id );
            }
        }
        // re-hook this function
        add_action( 'save_post_' . XLWCTY_Common::get_thank_you_page_post_type_slug(), array( $this, 'save_menu_order' ), 10, 2 );
    }

    /**
     * Remove a deleted thank you page from the custom page redirect map.
     *
     * @hooked over `delete_post`
     *
     * @param int $post_id Post id being deleted.
     */
    public function remove_custom_thank_you_page_entry( $post_id ) {
        $custom_pages = get_option( 'xlwcty_custom_thank_you_pages', array() );
        if ( is_array( $custom_pages ) && isset( $custom_pages[ $post_id ] ) ) {
            unset( $custom_pages[ $post_id ] );
            update_option( 'xlwcty_custom_thank_you_pages', $custom_pages );
        }
    }

    /**
     * dequeue script from single thank_you_page page
     * @global type $wp_scripts
     */
    public function xlwcty_wp_print_scripts() {
        global $wp_scripts;
        if ( XLWCTY_Common::is_load_admin_assets( 'listing' ) ) {
            ?>
            <style>
                .wrap.woocommerce p.submit, p.submit, .woocommerce-layout__header-tasks-reminder-bar {
                    display: none !important;
                }

                #xlwcty_MB_ajaxContent ol {
                    font-weight: bold
                }
            </style>
            <?php
        }
    }

    public function xlwcty_wc_admin_menu() {
        add_submenu_page( 'woocommerce', __( 'Thank You Page', 'woo-thank-you-page-nextmove-lite' ), __( 'Thank You Page', 'woo-thank-you-page-nextmove-lite' ), 'manage_woocommerce', 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug(), false );
    }

    public function xlwcty_add_mergetag_text() {

        if ( XLWCTY_Common::is_load_admin_assets( 'all' ) ) {
            ?>
            <div style="display:none;" class="xlwcty_tb_content" id="xlwcty_merge_tags_invenotry_bar_help">
                <h3><?php esc_html_e( 'Order Merge Tags', 'woo-thank-you-page-nextmove-lite' ); ?></h3>
                <table class="table widefat">
                    <thead>
                    <tr>
                        <td> <?php esc_html_e( 'Name', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                        <td> <?php esc_html_e( 'Syntax', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ( XLWCTY_Dynamic_Merge_Tags::get_all_tags() as $tag ) : ?>
                        <tr>
                            <td>
                                <?php echo esc_html( $tag['name'] ); ?>
                            </td>
                            <td>
                                <input type="text" style="width: 75%;" onClick="this.select()" readonly
                                       value='<?php echo esc_attr( '{{' . $tag['tag'] . '}}' ); ?>'/>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td><?php esc_html_e( 'Order Meta', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                        <td>
                            <input type="text" style="width: 75%;" onClick="this.select()" readonly
                                   value='{{order_meta key="order_meta_key" label="Meta Key Label: "}}'/>
                            <p>
                                <?php esc_html_e( "'key' is a required field.", 'woo-thank-you-page-nextmove-lite' ); ?><br/>
                                <?php esc_html_e( "'label' is an optional field. If given then will only display if the key has value.", 'woo-thank-you-page-nextmove-lite' ); ?>
                            </p>
                        </td>
                    </tr>
                    <?php
                    /** If JILT exists and allows user registration for guest users */
                    if ( function_exists( 'wc_jilt' ) && wc_jilt()->get_integration()->allow_post_checkout_registration() ) {
                        ?>
                        <tr>
                            <td><?php esc_html_e( 'Jilt User Registration', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                            <td>
                                <input type="text" style="width: 75%;" onClick="this.select()" readonly value='{{jilt_post_registration_html}}'/>
                                <p>
                                    <?php esc_html_e( 'This will output the Jilt registration html for guest user.', 'woo-thank-you-page-nextmove-lite' ); ?><br/>
                                </p>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                    </tbody>
                </table>
                <h3><?php esc_html_e( 'Basic Merge Tags', 'woo-thank-you-page-nextmove-lite' ); ?></h3>
                <table class="table widefat">
                    <thead>
                    <tr>
                        <td> <?php esc_html_e( 'Name', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                        <td> <?php esc_html_e( 'Syntax', 'woo-thank-you-page-nextmove-lite' ); ?></td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ( XLWCTY_Static_Merge_Tags::get_all_tags() as $tag ) : ?>
                        <tr>
                            <td>
                                <?php echo esc_html( $tag['name'] ); ?>
                            </td>
                            <td>
                                <input type="text" style="width: 75%;" onClick="this.select()" readonly
                                       value='<?php echo esc_attr( '{{' . $tag['tag'] . '}}' ); ?>'/>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php
        }
    }

    public function xlwcty_plugin_row_actions( $links, $file ) {
        if ( $file == XLWCTY_PLUGIN_BASENAME ) {
            $links[] = '<a href="' . add_query_arg( array(
                    'utm_source'   => 'nextmove-lite',
                    'utm_campaign' => 'plugin-action',
                    'utm_medium'   => 'text-click',
                    'utm_term'     => 'Docs',
                ), 'https://xlplugins.com/documentation/nextmove-woocommerce-thank-you-page/' ) . '">' . esc_html__( 'Docs', 'woo-thank-you-page-nextmove-lite' ) . '</a>';
            $links[] = '<a href="' . admin_url( 'admin.php?page=xlplugins&tab=support' ) . '">' . esc_html__( 'Support', 'woo-thank-you-page-nextmove-lite' ) . '</a>';
            $links[] = '<a href="https://wordpress.org/support/view/plugin-reviews/woo-thank-you-page-nextmove-lite/" target="_blank"><span class="dashicons dashicons-thumbs-up"></span> Vote!</a>';
        }

        return $links;
    }

    public function xlwcty_admin_components_fields() {
        return include __DIR__ . '/includes/cmb2-wcthankyou-meta-config.php';
    }

    /**
     * Used on single thank you page to display build component button
     */
    public function xlwcty_add_editor_button() {
        if ( XLWCTY_Common::is_load_admin_assets( 'single' ) && filter_input( INPUT_GET, 'post' ) !== null ) {
            ?>
            <div class="xlwcty-builder-button-wrap">
                <button id="xlwcty-builder-button-primary" class="xlwcty-builder-button button button-primary button-hero xlwcsy_nav_editor">
                    <i class=""></i>
                    <?php echo wp_kses_post( __( '<span>XL</span> Manage Components', 'woo-thank-you-page-nextmove-lite' ) ); ?>
                </button>
            </div>
            <?php
        }
    }

    public function xlwcty_builder() {
        $page_title = __( 'Thank You Page Builder', 'woo-thank-you-page-nextmove-lite' );
        add_menu_page( $page_title, $page_title, 'manage_woocommerce', 'xlwcty_builder', array( $this, 'xlwcty_admin_page_builder_render' ) );
    }

    public function xlwcty_admin_page_builder_render() {
        if ( ! isset( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            wp_safe_redirect( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() );
            exit;
        }
        $builder_post_id = absint( $_GET['id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
        if ( ! $builder_post_id || ! current_user_can( 'edit_post', $builder_post_id ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() ) );
            exit;
        }
        $builder_post = get_post( $builder_post_id );
        if ( ! $builder_post || $builder_post->post_type !== XLWCTY_Common::get_thank_you_page_post_type_slug() ) {
            wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=' . XLWCTY_Common::get_wc_settings_tab_slug() ) );
            exit;
        }
        ?>
        <div id="poststuff" class="wrap xlwcty_builder_wide_wrap">
            <div class="xlwcty_builder_right_wrap" ng-app="xlwcty-builder" ng-controller="xlwcty_builder_pre">
                <div class="postbox xlwcty_inner_height">
                    <div class="inside">
                        <div style="display:none" class="xlwcty_freeze_screen"></div>
                        <?php echo XLWCTY_Admin_Post_Options::xlwcty_builder_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped where built in xlwcty_builder_html(); contains Angular ng-* attributes that wp_kses would strip. ?>
                    </div>
                </div>
            </div>
            <div class="postbox-container xlwcty_builder_left_wrap">
                <div class="xlwcty_builder_left_wrap_gap">
                    <div id="xlwcty_metabox_customizer_settings">
                        <div class="postbox xlwcty_inner_height">
                            <div class="inside">
                                <div class="xlwcty_metabox_head"><span>2</span> <?php esc_html_e( 'Edit Component', 'woo-thank-you-page-nextmove-lite' ); ?></div>
                                <div class="xlwcty_h20"></div>
                                <div style="display:none" class="xlwcty_freeze_screen"></div>
                                <?php cmb2_metabox_form( 'xlwcty_builder_settings', $builder_post_id ); ?>
                            </div>
                        </div>
                    </div>
                    <div id="xlwcty_metabox_field_settings">
                        <div class="postbox xlwcty_inner_height">
                            <?php
                            $first_display = get_option( 'xlwcty_scroll_components', false );
                            if ( $first_display === false ) {
                                ?>
                                <div class="xlwcty_below_indication">
                                    <div class="xlwcty_b">
                                        <div class="xlwcty_h"><?php esc_html_e( 'Scroll Down to see all Components', 'woo-thank-you-page-nextmove-lite' ); ?></div>
                                        <img src="<?php echo esc_url( plugin_dir_url( XLWCTY_PLUGIN_FILE ) . 'admin/assets/img/scroll-down.gif' ); ?>" width="100"/>
                                    </div>
                                </div>
                                <?php
                                update_option( 'xlwcty_scroll_components', gmdate( 'Y-m-d H:i:s' ), false );
                            }
                            ?>
                            <div class="inside">
                                <div class="xlwcty_metabox_head"><span>1</span> <?php esc_html_e( 'Select Components', 'woo-thank-you-page-nextmove-lite' ); ?></div>
                                <div class="xlwcty_clear_20"></div>
                                <?php echo XLWCTY_Admin_Post_Options::xlwcty_button_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped where built in xlwcty_button_html(). ?>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
            <div class="clear"></div>
        </div>
        <?php
    }

    public function xlwcty_add_cmb2_multiselect() {
        include_once $this->get_admin_uri() . 'includes/cmb2-addons/multiselect/CMB2_Type_MultiSelect.php';
    }

    public function xlwcty_add_cmb2_post_select() {
        include_once $this->get_admin_uri() . 'includes/cmb2-addons/post-select/CMB2_Type_PostSelect.php';
    }

    /**
     * Hooked over `cmb2_render_xlwcty_multiselect`
     * Render Html for `xlwcty_multiselect` Field
     *
     * @param $field CMB@ Field object
     * @param $escaped_value Value
     * @param $object_id object ID
     * @param $object_type Object Type
     * @param $field_type_object Field Type Object
     */
    public function xlwcty_multiselect( $field, $escaped_value, $object_id, $object_type, $field_type_object ) {
        $field_obj = new CMB2_Type_XLWCTY_MultiSelect( $field_type_object );
        echo $field_obj->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CMB2 field type render() returns form-control markup escaped by CMB2_Type_Base; wp_kses would strip <select>/<option>.
    }

    /**
     * Hooked over `cmb2_render_xlwcty_post_select`
     * Render Html for `xlwcty_xlwcty_post_select` Field
     *
     * @param $field CMB@ Field object
     * @param $escaped_value Value
     * @param $object_id object ID
     * @param $object_type Object Type
     * @param $field_type_object Field Type Object
     */
    public function xlwcty_post_select( $field, $escaped_value, $object_id, $object_type, $field_type_object ) {
        $field_obj = new CMB2_Type_XLWCTY_PostSelect( $field_type_object );
        echo $field_obj->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CMB2 field type render() returns form-control markup escaped by CMB2_Type_Base; wp_kses would strip <select>/<option>.
    }

    public function xlwcty_admin_head() {
        if ( XLWCTY_Common::is_load_admin_assets( 'builder' ) ) {
            add_filter( 'screen_options_show_screen', '__return_false' );
            $this->get_xlwcty_loading_screen();
        }
    }

    public function xlwcty_admin_footer() {
        if ( XLWCTY_Common::is_load_admin_assets( 'builder' ) ) {
            $this->get_xlwcty_sticky_html();
        }
    }

    public function get_xlwcty_sticky_html() {
        if ( isset( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            $post_id = absint( $_GET['id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
                return;
            }
            $post_type_check = get_post_type( $post_id );
            if ( $post_type_check !== XLWCTY_Common::get_thank_you_page_post_type_slug() ) {
                return;
            }
            $thank_you_page_title = get_the_title( $post_id );
            $mode_html            = '<span class="xlwcty_plugin_mode_wrap"> <strong>' . esc_html__( 'Mode:', 'woo-thank-you-page-nextmove-lite' ) . '</strong> ';
            $last_order           = $this->get_last_order( $post_id );
            $default_settings     = XLWCTY_Core()->data->get_option();
            if ( isset( $default_settings['xlwcty_preview_mode'] ) && $default_settings['xlwcty_preview_mode'] == 'sandbox' ) {
                $mode_html .= '<span class="xlwcty_plugin_mode_sandbox">' . esc_html__( 'Sandbox', 'woo-thank-you-page-nextmove-lite' ) . '</span>';
            } else {
                $mode_html .= '<span class="xlwcty_plugin_mode_live">' . esc_html__( 'Live', 'woo-thank-you-page-nextmove-lite' ) . '</span>';
            }
            //$mode_html .= '</span> (<a target="_blank" href="' . admin_url( "admin.php?page=wc-settings&tab=xl-thank-you&section=settings" ) . '">Change</a>)';
            ob_start();
            ?>
            <div class="xlwcty_admin_sticky_bar">
                <div class="xlwcty_table">
                    <div class="xlwcty_table_cell">
                        <div class="xlwcty_fl_lt">
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=xl-thank-you' ) ); ?>" class="button"><i class="dashicons dashicons-arrow-left-alt" style="
	margin-top: 2px;
"></i></a>
                            <?php
                            echo $thank_you_page_title ? '<div class="xlwcty_pagename"><strong>' . esc_html__( 'Now Editing:', 'woo-thank-you-page-nextmove-lite' ) . '</strong> ' . esc_html( $thank_you_page_title ) . '</div>' : '';
                            echo wp_kses_post( $mode_html );
                            ?>
                        </div>
                        <div class="xlwcty_fl_rt">
                            <?php
                            $templates = wp_get_theme()->get_page_templates( null, 'page' );
                            if ( is_array( $templates ) && count( $templates ) > 0 ) {
                                $choosed_template = get_post_meta( $post_id, '_wp_page_template', true );
                                ?>
                                <form target="_blank" id="choose_template_form" action="<?php echo esc_url( get_the_permalink( $post_id ) ); ?>">
                                    <label><?php esc_html_e( 'Template', 'woo-thank-you-page-nextmove-lite' ); ?> &nbsp;</label>
                                    <select id="_xlwcty_choose_template" data-placeholder="<?php echo esc_attr( __( 'Choose a Template', 'woo-thank-you-page-nextmove-lite' ) ); ?>">
                                        <?php
                                        echo "<option value='default'>" . esc_html__( 'Default', 'woo-thank-you-page-nextmove-lite' ) . '</option>';
                                        foreach ( $templates as $key => $val ) {
                                            echo '<option value="' . esc_attr( $key ) . '"' . ( ( $choosed_template == $key ) ? ' selected="selected"' : '' ) . '>' . esc_html( $val ) . '</option>';
                                        }
                                        ?>
                                    </select>
                                </form>
                                <?php
                            }
                            $order_preview_id = get_post_meta( $post_id, '_xlwcty_chosen_order_preview', true );
                            $permalink_str    = get_option( 'permalink_structure' );
                            $preview_action   = get_the_permalink( $post_id );
                            if ( $permalink_str == '' ) {
                                $preview_action = site_url();
                            }
                            ?>

                            <form target="_blank" id="order_preview_form" action="<?php echo esc_url( $preview_action ); ?>">
                                <label><?php esc_html_e( 'Order', 'woo-thank-you-page-nextmove-lite' ); ?> &nbsp;</label>
                                <?php if ( $permalink_str == '' ) { ?>
                                    <input type="hidden" name="xlwcty_thankyou" value="thank-you"/>
                                    <?php
                                }
                                ?>
                                <?php
                                if ( class_exists( 'SitePress' ) ) {
                                    $post_language_information = wpml_get_language_information( null, $post_id );
                                    if ( is_array( $post_language_information ) && count( $post_language_information ) > 0 && isset( $post_language_information['language_code'] ) ) {
                                        echo '<input type="hidden" name="lang" value="' . esc_attr( $post_language_information['language_code'] ) . '"/>';
                                    }
                                }
                                ?>
                                <select class="preview_order_id" data-pre-data="<?php echo esc_attr( wp_json_encode( $this->get_last_order( $post_id, true ) ) ); ?>"
                                        data-placeholder="<?php echo esc_attr( __( 'Choose an Order', 'woo-thank-you-page-nextmove-lite' ) ); ?>">
                                    <?php
                                    if ( count( $last_order ) > 0 ) {
                                        $get_chosen_order = get_post_meta( $post_id, '_xlwcty_chosen_order_preview', true );

                                        foreach ( $last_order as $key => $val ) {
                                            $opt_value = $val['key'] . '||' . $val['value'];
                                            echo '<option ' . ( ( $get_chosen_order == $val['value'] ) ? 'selected="selected"' : '' ) . ' value="' . esc_attr( $opt_value ) . '">' . esc_html( $val['label'] ) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                                <input type="hidden" name="mode" value="preview">
                                <input type="hidden" name="key" value=""/>
                                <input type="hidden" name="order_id" value=""/>
                                <input type="submit" class="button button-danger" value="<?php esc_attr_e( 'PREVIEW', 'woo-thank-you-page-nextmove-lite' ); ?>">
                            </form>

                            <a class="button button-primary builder_fields_save"><?php esc_html_e( 'SAVE', 'woo-thank-you-page-nextmove-lite' ); ?></a>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered markup above escapes every dynamic value at output; contains <form>/<select>/<input> that wp_kses_post would strip.
        }
    }

    public function get_xlwcty_loading_screen() {
        if ( isset( $_GET['id'] ) && absint( $_GET['id'] ) > 0 ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, no state change
            ?>
            <div style="position:fixed;top:0;right:0;bottom:0;left:0;background-color:#fff;z-index:999999;  width: 100vw; height: 100vh;" class="xlwcty_screen_load">
                <div class="xlwcty_screen_wrap">
                    <div class="xlwcty_load_pattern"></div>
                    <div class="xlicon"></div>
                    <?php
                    // Security fix: Sanitize and validate cookie value before use
                    $preview_url = isset( $_COOKIE['xlwcty_preview_data'] ) && $_COOKIE['xlwcty_preview_data'] !== '' ? esc_url( sanitize_text_field( wp_unslash( $_COOKIE['xlwcty_preview_data'] ) ) ) : '';
                    if ( ! empty( $preview_url ) ) { ?>
                        <div class="xlwcty_load_info"><?php echo wp_kses_post( __( "Your preview will open in new window automatically.<br/>If it doesn't click on Preview button again or allow Pop-ups for your domain.", 'woo-thank-you-page-nextmove-lite' ) ); ?></div>
                        <a style="visibility:hidden;" target="_blank" href="<?php echo esc_url( $preview_url ); ?>"></a>
                    <?php } ?>
                </div>
            </div>
            <?php
        }
    }

    public function get_last_order( $id, $is_data = false ) {
        $data     = array();
        $pre_data = array();
        $args     = array(
            'status' => XLWCTY_Core()->data->get_option( 'allowed_order_statuses' ),
            'limit'  => 10,
        );

        $orders = wc_get_orders( $args );

        $get_chosen_order = get_post_meta( $id, '_xlwcty_chosen_order_preview', true );
        if ( ! empty( $get_chosen_order ) && $get_chosen_order > 0 ) {
            $selected_order = wc_get_order( $get_chosen_order );

            if ( $selected_order instanceof WC_Order ) {
                $order_key    = XLWCTY_Compatibility::get_order_data( $selected_order, 'order_key' );
                $order_status = wc_get_order_status_name( $selected_order->get_status() );
                $label        = '#' . XLWCTY_Compatibility::get_order_id( $selected_order ) . ' (' . $order_status . ') ' . XLWCTY_Compatibility::get_order_data( $selected_order, 'billing_email' ) . '';
                $data[]       = array(
                    'key'   => $order_key,
                    'label' => $label,
                    'value' => XLWCTY_Compatibility::get_order_id( $selected_order ),
                );
            }
        }

        if ( is_array( $orders ) && count( $orders ) > 0 ) {
            foreach ( $orders as $order ) {

                if ( XLWCTY_Compatibility::get_order_id( $order ) == $get_chosen_order ) {
                    continue;
                }
                $order_key    = XLWCTY_Compatibility::get_order_data( $order, 'order_key' );
                $order_status = wc_get_order_status_name( $order->get_status() );

                $label  = '#' . XLWCTY_Compatibility::get_order_id( $order ) . ' (' . $order_status . ') ' . XLWCTY_Compatibility::get_order_data( $order, 'billing_email' ) . '';
                $data[] = array(
                    'key'   => $order_key,
                    'label' => $label,
                    'value' => XLWCTY_Compatibility::get_order_id( $order ),
                );
                if ( $is_data ) {
                    $pre_data[] = array(
                        'text'  => $label,
                        'value' => XLWCTY_Compatibility::get_order_id( $order ),
                    );
                }
            }
        }
        if ( $is_data ) {
            return $pre_data;
        }

        return $data;
    }

    public function remove_nav_pages() {
        global $menu;
        $new_menu = array();
        if ( is_array( $menu ) && count( $menu ) > 0 ) {
            foreach ( $menu as $key => $single_menu ) {
                if ( $single_menu[2] === 'xlwcty_builder' || $single_menu[2] === 'xlwcty_settings_admin_menu' ) {
                    continue;
                }
                $new_menu[ $key ] = $single_menu;
            }
            $menu = $new_menu;
        }
    }

    public function maybe_redirect_after_new_post( $location, $post ) {
        if ( isset( $_COOKIE[ 'xlwcty_is_new_post_' . $post ] ) ) {
            return admin_url( 'admin.php?page=xlwcty_builder&id=' . $post );
        }

        return $location;
    }

    public function maybe_builder_page() {

        if ( filter_input( INPUT_GET, 'page' ) == 'xlwcty_builder' && filter_input( INPUT_GET, 'id' ) !== null ) {
            $this->is_builder_page = true;
        }
    }

    public function deque_wc_settings_javascript( $array ) {

        if ( XLWCTY_Common::is_load_admin_assets( 'settings' ) || XLWCTY_Common::is_load_admin_assets( 'debug' ) ) {
            wp_dequeue_script( 'woocommerce_settings' );
        }

        return $array;
    }


    /**
     * @hooked over 'admin_footer'
     * Shows notice and checks for permalink state for the thank you page we have created
     */
    public function maybe_show_notice_for_page_not_found() {

        $args = array(
            'post_type'        => XLWCTY_Common::get_thank_you_page_post_type_slug(),
            'post_status'      => 'publish',
            'nopaging'         => true,
            'meta_key'         => '_xlwcty_menu_order', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- orders the plugin's own CPT by its menu-order meta, returns 1 id.
            'orderby'          => 'meta_value_num',
            'order'            => 'ASC',
            'fields'           => 'ids',
            'suppress_filters' => false,
            'showposts'        => 1,
        );

        $get_posts = get_posts( $args );

        if ( $get_posts && is_array( $get_posts ) && count( $get_posts ) > 0 ) {
            $get_link = get_permalink( $get_posts[0] );
            $remote   = wp_remote_head( $get_link );
            $response = wp_remote_retrieve_response_code( $remote );

            if ( $response == 404 ) {
                $this->show_permalink_notice();
            }
        }

    }


    /**
     * @hooked over theme_{POST_TYPE}_templates
     * Tells WordPress that our post type has same templates as posttype page has
     *
     * @param array $post_templates current templates found for the post types
     * @param $object
     * @param $post current post
     * @param $post_type current post type
     *
     * @return array
     */
    public function allow_page_templates_on_thankyou_post_types( $post_templates, $object, $post, $post_type ) {
        $all_templates = wp_get_theme()->get_post_templates();

        return isset( $all_templates['page'] ) ? $all_templates['page'] : array();
    }


    /**
     * Renders notice for the wrong permalink structure
     */
    public function show_permalink_notice() {
        ?>
        <div id="message" class="notice notice-error">
            <p>
                <?php
                printf(
                    /* translators: %s: URL of the Settings > Permalinks screen. */
                    wp_kses_post( __( '<strong>Urgent Action Required: </strong>Reset the permalinks to make NextMove Thank You Page <i>visible</i>. Go to Settings-> Permalinks. <a class="button button-primary" href="%s">Reset Permalinks</a>', 'woo-thank-you-page-nextmove-lite' ) ),
                    esc_url( admin_url( 'options-permalink.php' ) )
                );
                ?>
            </p>
        </div>
        <?php
    }


    /**
     * Hooked over `cmb2_save_post_fields_xlwcty_global_settings`
     * Let this function tell WPML to take the string in the string translation that is just saved.
     *
     * @param $post_id
     */
    public function handle_icl_on_settings_save( $post_id ) {
        if ( function_exists( 'icl_register_string' ) && isset( $_POST['google_map_error_txt'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- fires from CMB2::save_fields(), reached only after cmb2_metabox_form() verified the CMB2 box nonce.

            icl_register_string( 'admin_texts_xlwcty_global_settings', 'google_map_error_txt', sanitize_textarea_field( wp_unslash( $_POST['google_map_error_txt'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above, CMB2 nonce already verified.

        }
    }


    public function maybe_show_paypal_notice() {
        $sections = array();
        if ( 'wc-settings' === filter_input( INPUT_GET, 'page' ) && 'xl-thank-you' === filter_input( INPUT_GET, 'tab' ) && 'settings' !== filter_input( INPUT_GET, 'section' ) ) {
            $payment_gateways = WC()->payment_gateways->payment_gateways();
            foreach ( $payment_gateways as $k => $gateway ) {
                if ( 'yes' === $gateway->enabled ) {
                    $sections[ $k ] = esc_html( $gateway->get_title() );

                }
            }
            if ( $sections && count( $sections ) > 0 ) {

                $get_paypal_state    = array_search( 'paypal', array_keys( $sections ) );
                $get_paypalpro_state = array_search( 'paypal_pro', array_keys( $sections ) );

                $get_all_allowed_stasuses = XLWCTY_Core()->data->get_option( 'allowed_order_statuses' );
                if ( ( $get_paypal_state > - 1 || - 1 < $get_paypalpro_state ) && false == in_array( 'wc-pending', (array) $get_all_allowed_stasuses, true ) ) {
                    ?>
                    <div class="notice notice-error is-dismissible">
                        <p> <?php
                        /* translators: 1: NextMove settings URL, 2: button text. */
                        printf( wp_kses_post( __( '<strong>NextMove Notice</strong>: It seems you have PayPal payment gateway enabled. You need to select \'Pending Payment\' order status in NextMove settings to show \'NextMove Thank You\' page for orders process through PayPal.<br/><br/> <a href="%1$s" class="button">%2$s</a>', 'woo-thank-you-page-nextmove-lite' ) ), esc_url( admin_url( 'admin.php?page=wc-settings&tab=xl-thank-you&section=settings' ) ), esc_html__( 'Check Settings', 'woo-thank-you-page-nextmove-lite' ) );
                        ?>
                        </p></div>
                    <?php
                }
            }
        }

    }

    public function xlwcty_save_component_screen( $current_screen ) {
        if ( is_object( $current_screen ) && isset( $current_screen->base ) && ( 'toplevel_page_xlwcty_builder' == $current_screen->base ) && isset( $_POST['submit-cmb'] ) ) {
            /** Same nonce CMB2 checks before saving this box (CMB2::nonce() of `xlwcty_builder_settings`), so we act only when the save itself is allowed */
            $cmb       = function_exists( 'cmb2_get_metabox' ) ? cmb2_get_metabox( 'xlwcty_builder_settings' ) : false;
            $nonce_key = $cmb ? $cmb->nonce() : 'nonce_CMB2phpxlwcty_builder_settings';
            if ( ! isset( $_POST[ $nonce_key ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce_key ] ) ), $nonce_key ) ) {
                return;
            }
            self::clear_nextmove_cache( absint( filter_input( INPUT_GET, 'id' ) ) );

            do_action( 'xlwcty_after_save_component', $_POST );
        }
    }

    public function set_local_storage( $post_data ) {
        if ( is_array( $post_data ) && count( $post_data ) > 0 ) {
            /** Runs on current_screen (before the admin <!DOCTYPE>), so print the snippet in the footer */
            add_action( 'admin_footer', array( $this, 'print_local_storage_script' ) );
        }
    }

    public function print_local_storage_script() {
        ?>
        <script>
            if (typeof (Storage) !== "undefined") {
                var aa = new Date();
                localStorage.setItem('xlwcty_local_storage', aa.getTime());
            }
        </script>
        <?php
    }

    /**
     * Change WordPress admin footer text on all NextMove pages
     *
     * @param $footer_text
     *
     * @return string
     */
    public function admin_footer_text( $footer_text ) {
        if ( XLWCTY_Common::is_load_admin_assets( 'all' ) ) {
            /* translators: 1: plugin name, 2: rating link with stars. */
            $footer_text = sprintf( __( 'If you like <strong>%1$s</strong>, please leave us a %2$s rating. A huge thanks in advance!', 'woo-thank-you-page-nextmove-lite' ), esc_html( XLWCTY_FULL_NAME ), '<a href="https://wordpress.org/support/plugin/woo-thank-you-page-nextmove-lite/reviews/?rate=5#new-post" target="_blank" class="wc-rating-link" data-rated="' . esc_attr__( 'Thanks :)', 'woo-thank-you-page-nextmove-lite' ) . '">&#9733;&#9733;&#9733;&#9733;&#9733;</a>' );
        }

        return $footer_text;
    }

    /**
     * Check the screen and check if plugins update available to show notification to the admin to update the plugin
     */
    public function maybe_show_advanced_update_notification() {
        $screen = get_current_screen();

        if ( ! is_object( $screen ) ) {
            return;
        }

        if ( ! ( 'plugins.php' == $screen->parent_file || 'index.php' == $screen->parent_file || 'xl-thank-you' == filter_input( INPUT_GET, 'tab' ) ) ) {
            return;
        }

        // option to permanently hide the update notice
        $hide_notice = get_option( 'xlplugin_nextmove_lite_hide_update_notice', 'no' );

        if ( 'yes' === $hide_notice ) {
            return;
        }

        $plugins = get_site_transient( 'update_plugins' );
        if ( ! isset( $plugins->response ) || ! is_array( $plugins->response ) ) {
            return;
        }

        $plugins = array_keys( $plugins->response );

        if ( ! is_array( $plugins ) || count( $plugins ) <= 0 || ! in_array( XLWCTY_PLUGIN_BASENAME, $plugins ) ) {
            return;
        }

        ?>
        <div class="xlplugin-notice-message notice notice-warning is-dismissible">
            <a class="xlplugin-message-close notice-dismiss" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'xlplugin-nextmove-lite-update-notice', 'hide' ), 'xlplugin_nextmove_lite_update_notice_nonce', '_xlplugin_nextmove_lite_update_notice_nonce' ) ); ?>">
                <?php esc_html_e( 'Dismiss', 'woo-thank-you-page-nextmove-lite' ); ?>
            </a>
            <p>
                <?php
                printf(
                    /* translators: 1: plugin name, 2: Plugins screen URL. */
                    wp_kses_post( __( 'Attention: There is an update available of <strong>%1$s</strong> plugin. &nbsp;<a href="%2$s" class="">Go to updates</a>', 'woo-thank-you-page-nextmove-lite' ) ),
                    esc_html( XLWCTY_FULL_NAME ),
                    esc_url( admin_url( 'plugins.php?s=nextmove&plugin_status=all' ) )
                );
                ?>
            </p>
        </div>
        <style>
            div.xlplugin-notice-message {
                overflow: hidden;
                position: relative;
            }

            .xlplugin-notice-message a.xlplugin-message-close {
                position: static;
                float: right;
                padding: 0px 15px 5px 28px;
                margin-top: -10px;
                line-height: 14px;
                text-decoration: none;
            }

            .xlplugin-notice-message a.xlplugin-message-close:before {
                position: relative;
                top: 18px;
                left: -20px;
                transition: all .1s ease-in-out;
            }
        </style>
        <?php
    }

    /**
     * Set option to hide xl plugin nextmove lite update notice
     */
    public static function hide_plugins_update_notices() {

        if ( ! isset( $_GET['xlplugin-nextmove-lite-update-notice'] ) || ! isset( $_GET['_xlplugin_nextmove_lite_update_notice_nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_xlplugin_nextmove_lite_update_notice_nonce'] ) ), 'xlplugin_nextmove_lite_update_notice_nonce' ) ) {
            wp_die( esc_html__( 'Action failed. Please refresh the page and retry.', 'woo-thank-you-page-nextmove-lite' ) );
        }

        update_option( 'xlplugin_nextmove_lite_hide_update_notice', 'yes' );

        $redirect_link = add_query_arg( array(
            'page' => 'wc-settings',
            'tab'  => 'xl-thank-you',
        ), admin_url( 'admin.php' ) );

        wp_safe_redirect( $redirect_link );
        exit;
    }

    /**
     * @hooked over `cmb2 after field save`
     *
     * @param $post_id
     */
    public function clear_transients( $post_id ) {
        self::clear_nextmove_cache( $post_id );
    }

    /**
     * Clear only NextMove's own caches instead of flushing the whole object cache.
     *
     * - XL_Transient 'nextmove' entries (options/files), plus the object-cache copies of those
     *   options, since XL_Transient::delete_all_transients() deletes them with a raw SQL query.
     * - The in-request XL_Cache 'nextmove' group.
     * - The per-page meta cache key `xlwcty_thankyou_meta_<id>`.
     *
     * @param int $post_id NextMove page id, 0 if not known.
     */
    public static function clear_nextmove_cache( $post_id = 0 ) {
        global $wpdb;

        if ( class_exists( 'XL_Transient' ) ) {
            $option_names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_xlcore_transient_nextmove' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

            $xl_transient_obj = XL_Transient::get_instance();
            $xl_transient_obj->delete_all_transients( 'nextmove' );

            if ( is_array( $option_names ) ) {
                foreach ( $option_names as $option_name ) {
                    wp_cache_delete( $option_name, 'options' );
                }
            }
        }

        if ( class_exists( 'XL_Cache' ) ) {
            $xl_cache_obj = XL_Cache::get_instance();
            $xl_cache_obj->reset_cache( 'nextmove' );
        }

        $post_id = absint( $post_id );
        if ( $post_id > 0 ) {
            wp_cache_delete( '_xlcore_transient_nextmove_xlwcty_thankyou_meta_' . $post_id, 'options' );
            clean_post_cache( $post_id );
        }
    }

    /**
     * @hooked over `delete_post`
     *
     * @param $post_id
     */
    public function clear_transients_on_delete( $post_id ) {

        $get_post_type = get_post_type( $post_id );

        if ( XLWCTY_Common::get_thank_you_page_post_type_slug() === $get_post_type ) {
            self::clear_nextmove_cache( $post_id );
        }
    }

    /**
     * Remove CMB2 any style or script that have cmb2 name in the src
     */
    public function removing_scripts_finale_campaign_load() {
        global $wp_scripts, $wp_styles;

        if ( false === XLWCTY_Common::is_load_admin_assets( 'single' ) ) {
            return;
        }

        $mod_wp_scripts = $wp_scripts;
        $assets         = $wp_scripts;

        if ( 'admin_print_styles' == current_action() ) {
            $mod_wp_scripts = $wp_styles;
            $assets         = $wp_styles;
        }

        if ( is_object( $assets ) && isset( $assets->registered ) && count( $assets->registered ) > 0 ) {
            foreach ( $assets->registered as $handle => $script_obj ) {
                if ( ! isset( $script_obj->src ) || empty( $script_obj->src ) ) {
                    continue;
                }
                $src = $script_obj->src;

                /** Remove scripts of massive autonami plugin */
                if ( strpos( $src, 'wp-marketing-automations/modules/abandoned-cart/' ) !== false ) {
                    unset( $mod_wp_scripts->registered[ $handle ] );
                }

                /** Remove scripts of massive VC addons plugin */
                if ( strpos( $src, 'mpc-massive/' ) !== false ) {
                    unset( $mod_wp_scripts->registered[ $handle ] );
                }

                /** Remove scripts of wp editor plugin */
                if ( strpos( $src, 'wp-editor/' ) !== false ) {
                    unset( $mod_wp_scripts->registered[ $handle ] );
                }

                /** If script doesn't belong to a theplus_elementor_addon continue */
                if ( strpos( $src, 'plus-options/cmb2-conditionals.js' ) !== false ) {
                    unset( $mod_wp_scripts->registered[ $handle ] );
                }

                /** wp bakery vc-tab-min js conflict with thankyou rule js **/

                if ( strpos( $src, 'js_composer/assets/lib/vc_tabs/vc-tabs.min.js' ) !== false ) {
                    unset( $mod_wp_scripts->registered[ $handle ] );
                }

                /** If no cmb2 in src continue */
                if ( strpos( $src, 'cmb2' ) === false ) {
                    continue;
                }

                /** If script doesn't belong to a theme continue */
                if ( strpos( $src, 'themes/' ) === false ) {
                    continue;
                }

                /** Unset cmb2 script */
                unset( $mod_wp_scripts->registered[ $handle ] );

            }
        }

        if ( 'admin_print_styles' === current_action() ) {
            $wp_styles = $mod_wp_scripts;
        } else {
            $wp_scripts = $mod_wp_scripts;
        }

    }

    public function maybe_remove_all_notices_on_page() {
        $page = filter_input( INPUT_GET, 'page' );
        if ( empty( $page ) ) {
            return;
        }
        if ( in_array( $page, [ 'xl-cart', 'xl-checkout', 'xl-automations', 'xl-payments' ], true ) ) {
            remove_all_actions( 'admin_notices' );
        }
    }

    /**
     * Ensure a thank-you page has the meta the page queries rely on (`_xlwcty_menu_order` is used as meta_key).
     * add_post_meta() with $unique = true never overwrites an existing value.
     *
     * @param int $post_id
     */
    public function maybe_add_default_page_meta( $post_id ) {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        add_post_meta( $post_id, '_xlwcty_menu_order', 0, true );
        add_post_meta( $post_id, '_wp_page_template', 'default', true );
    }

    /**
     * One-time repair for existing thank-you pages saved without the default meta
     * (previously done as a side effect of rendering the list table).
     */
    public function maybe_repair_default_page_meta() {
        if ( 'yes' === get_option( 'xlwcty_default_meta_repaired', 'no' ) || ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        $ids = get_posts( array(
            'post_type'        => XLWCTY_Common::get_thank_you_page_post_type_slug(),
            'post_status'      => 'any',
            'fields'           => 'ids',
            'posts_per_page'   => 500,
            'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- one-time repair must reach every thank-you page regardless of language/query filters (WPML/Polylang).
            'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                'relation' => 'OR',
                array(
                    'key'     => '_xlwcty_menu_order',
                    'compare' => 'NOT EXISTS',
                ),
                array(
                    'key'     => '_wp_page_template',
                    'compare' => 'NOT EXISTS',
                ),
            ),
        ) );
        foreach ( $ids as $id ) {
            $this->maybe_add_default_page_meta( $id );
        }
        update_option( 'xlwcty_default_meta_repaired', 'yes', false );
    }
}

new xlwcty_Admin();

