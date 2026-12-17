<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared XL hooks are public compatibility APIs.
// phpcs:disable WordPress.WP.I18n.TextDomainMismatch -- Shared XL core intentionally uses the 'xlplugins' text domain.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


/**
 * Class that is responsible for pushing , removing and sometimes handling the way notifications comes from the core.
 * @since 1.0.0
 * @package XLCore
 * @author XLPlugins
 */
#[AllowDynamicProperties]
class XL_admin_notifications {

	public static $all_notifications;

	/**
	 * Add notification
	 * <br/> This function will add the notification
	 *
	 * @param array $args configuration for notification
	 *
	 * <br/>
	 *
	 * @since 1.0.0
	 */
	public static function add_notification( $args ) {
		$default = array(
			'type'           => 'success',
			'content'        => '',
			'is_dismissible' => true,
			'callback'       => null,
			'show_only'      => false,
		);

		$notification = $args[ key( $args ) ];
		/** Hosts such as Finale still send the old misspelled key, so honour it */
		if ( is_array( $notification ) && ! isset( $notification['is_dismissible'] ) && isset( $notification['is_dismissable'] ) ) {
			$notification['is_dismissible'] = (bool) $notification['is_dismissable'];
		}

		self::$all_notifications[ key( $args ) ] = wp_parse_args( $notification, $default );
	}

	/**
	 * Hide notices to show under dashboard
	 * <br/> Its a handler function to any request come to hide the notice
	 * <br/> save the slug in Database so that it wont come again
	 */
	public static function hide_notices() {
		if ( isset( $_GET['xl-hide-notice'] ) && isset( $_GET['_xl_notice_nonce'] ) ) {
			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_xl_notice_nonce'] ) ), 'xl_hide_notices_nonce' ) ) {
				wp_die( esc_html__( 'Action failed. Please refresh the page and retry.', 'xlplugins' ) );
			}

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Cheating huh?', 'xlplugins' ) );
			}

			$hide_notice = sanitize_text_field( wp_unslash( $_GET['xl-hide-notice'] ) );
			self::remove_notice( $hide_notice );
			do_action( 'xl_hide_' . $hide_notice . '_notice' );
		}
	}

	/**
	 * Remove a notice from being displayed
	 *
	 * @param string $name
	 */
	public static function remove_notice( $name ) {
		/** Older code saved array_push()'s return value (an int), so never trust the stored type */
		$removed = get_option( 'xl_admin_notices', array() );
		$removed = is_array( $removed ) ? $removed : array();

		$removed[] = (string) $name;
		update_option( 'xl_admin_notices', array_values( array_unique( $removed ) ), false );
	}

	/**
	 * Get all removed notifications from database
	 * So that we can filter the push notification with the removed ones
	 * @return array
	 */
	public static function get_all_removed() {
		$removed = get_option( 'xl_admin_notices', array() );

		return is_array( $removed ) ? $removed : array();
	}

	/**
	 * Filter function that will filter pushed notification against the removed ones
	 * A notice registered with 'is_dismissible' => false always shows.
	 */
	public static function filter_before_render() {
		$clone           = self::$all_notifications;
		$get_all_removed = self::get_all_removed();
		if ( ! is_null( self::$all_notifications ) && ! empty( self::$all_notifications ) && ! empty( $get_all_removed ) ) {
			foreach ( self::$all_notifications as $slug => $notification ) {
				if ( isset( $notification['is_dismissible'] ) && false === $notification['is_dismissible'] ) {
					continue;
				}
				if ( in_array( (string) $slug, $get_all_removed, true ) ) {
					unset( $clone[ $slug ] );
				}
			}
		}
		self::$all_notifications = $clone;
	}

	/**
	 * Render all the notifications after filtering
	 * @since 1.0.0
	 */
	public static function render() {
		self::filter_before_render();
		if ( ! is_null( self::$all_notifications ) && ! empty( self::$all_notifications ) ) {
			foreach ( self::$all_notifications as $slug => $notification ) {
				?>

                <div id="message" class="notice notice-<?php echo esc_attr( $notification['type'] ); ?>"><?php echo wp_kses_post( $notification['content'] ); ?></div>
				<?php
			}
		}
	}

	/**
	 * Check whether has notification pushed?
	 * @since 1.0.0
	 */
	public static function has_notification( $slug ) {

		if ( is_null( self::$all_notifications ) ) :
			return false;
		endif;

		return array_key_exists( $slug, self::$all_notifications );
	}

}
