<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared XL hooks are public compatibility APIs.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * @author XLPlugins
 * @package XLCore
 */
if ( ! class_exists( 'XL_Transient' ) ) {
	#[AllowDynamicProperties]
	class XL_Transient {

		/**
		 * Classes a transient file may hold. Both have no __wakeup, __destruct or other magic methods.
		 *
		 * @var string[]
		 */
		protected static $file_safe_classes = array( 'WP_Post', 'stdClass' );

		protected static $instance;

		/**
		 * One Xl_File_Api per site and component for the request, instead of one per call.
		 *
		 * @var array
		 */
		protected $file_apis = array();

		/**
		 * XL_Transient constructor.
		 */
		public function __construct() {

		}

		/**
		 * Creates an instance of the class
		 * @return XL_Transient
		 */
		public static function get_instance() {

			if ( null == self::$instance ) {
				self::$instance = new self;
			}

			return self::$instance;
		}

		/**
		 * Get the shared file API object for a component.
		 *
		 * @param string $component Component folder, for example 'finale-transient'.
		 *
		 * @return Xl_File_Api
		 */
		protected function get_file_api( $component ) {
			$key = ( function_exists( 'get_current_blog_id' ) ? get_current_blog_id() : 0 ) . '|' . $component;
			if ( ! isset( $this->file_apis[ $key ] ) ) {
				$this->file_apis[ $key ] = new Xl_File_Api( $component );
			}

			return $this->file_apis[ $key ];
		}

		/**
		 * Set the transient contents by key and group within page scope
		 *
		 * @param $key
		 * @param $value
		 * @param int $expiration | default 1 hour
		 * @param string $plugin_short_name
		 */
		public function set_transient( $key, $value, $expiration = 3600, $plugin_short_name = 'finale' ) {

			$transient_key   = '_xlcore_transient_' . $plugin_short_name . '_' . $key;
			$transient_value = array(
				'time'  => time() + (int) $expiration,
				'value' => $value,
			);

			$file_writing = $this->is_file_saving_enabled();

			/**
			 * Files under uploads/ are stored as JSON, so reading them can never build PHP objects.
			 * Values that hold only WP_Post and stdClass objects (Finale caches WP_Post lists) are serialized, and read
			 * back with allowed_classes limited to those two classes, which run no code when restored.
			 * Anything else JSON cannot hold as-is (other objects, invalid UTF-8) goes to the option instead.
			 */
			$json_value = $this->is_json_safe( $value ) ? json_encode( $transient_value, JSON_PRESERVE_ZERO_FRACTION ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- strict: fail on invalid UTF-8 instead of rewriting the value.
			if ( false === $json_value && $this->is_json_safe( $value, 0, true ) ) {
				$json_value = serialize( $transient_value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- read back with allowed_classes WP_Post and stdClass only.
			}

			if ( class_exists( 'Xl_File_Api' ) && true === $file_writing && false === $json_value ) {
				$file_api = $this->get_file_api( $plugin_short_name . '-transient' );
				if ( $file_api->exists( $transient_key ) ) {
					$file_api->delete_file( $transient_key );
				}
				update_option( $transient_key, $transient_value, false );
			} elseif ( class_exists( 'Xl_File_Api' ) && true === $file_writing ) {
				$file_api = $this->get_file_api( $plugin_short_name . '-transient' );
				$file_api->touch( $transient_key );
				if ( $file_api->is_writable( $transient_key ) && $file_api->is_readable( $transient_key ) && false !== $file_api->put_contents( $transient_key, $json_value ) ) {
					/** The file is now the only copy: an older option value would come back once the file expires */
					delete_option( $transient_key );
				} else {
					/** Folder not writable or the write failed: drop any partial file and keep the value in the option */
					if ( $file_api->exists( $transient_key ) ) {
						$file_api->delete_file( $transient_key );
					}
					update_option( $transient_key, $transient_value, false );
				}
			} else {
				// xl file api method not available
				update_option( $transient_key, $transient_value, false );
			}
		}

		/**
		 * Get the transient contents by the transient key or group.
		 *
		 * @param $key
		 * @param string $plugin_short_name
		 *
		 * @return bool|mixed
		 */
		public function get_transient( $key, $plugin_short_name = 'finale' ) {

			$transient_key = '_xlcore_transient_' . $plugin_short_name . '_' . $key;

			$file_writing = $this->is_file_saving_enabled();

			if ( class_exists( 'Xl_File_Api' ) && true === $file_writing ) {
				$file_api = $this->get_file_api( $plugin_short_name . '-transient' );
				if ( $file_api->is_writable( $transient_key ) && $file_api->is_readable( $transient_key ) ) {
					$data = $this->decode_file_data( $file_api->get_contents( $transient_key ) );
					if ( false !== $data ) {
						$value = $this->get_value( $transient_key, $data );
						if ( false === $value ) {
							$file_api->delete_file( $transient_key );
						}

						return $value;
					}

					/** Unreadable or unsafe file: drop it and treat it as a miss */
					$file_api->delete_file( $transient_key );
				}
			}

			// xl file api method not available
			$data = get_option( $transient_key, false );
			if ( false === $data ) {
				return false;
			}

			return $this->get_value( $transient_key, $data, true );
		}

		/**
		 * Decode a transient file.
		 * Most files hold JSON. Files with WP_Post or stdClass values, and files written by older cores, hold
		 * serialize() output: those are read with allowed_classes limited to WP_Post and stdClass, and kept only when
		 * every object in them is one of those two classes. Anything else is a cache miss.
		 *
		 * @param string|false $contents Raw file contents.
		 *
		 * @return array|false
		 */
		protected function decode_file_data( $contents ) {
			if ( ! is_string( $contents ) || '' === $contents ) {
				return false;
			}

			$data = json_decode( $contents, true );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $data ) && isset( $data['time'] ) ) {
				return $data;
			}

			if ( ! is_serialized( $contents ) ) {
				return false;
			}

			$data = @unserialize( trim( $contents ), array( 'allowed_classes' => self::$file_safe_classes ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- only WP_Post and stdClass, which have no magic methods.
			if ( ! is_array( $data ) || ! isset( $data['time'] ) || ! $this->is_json_safe( $data, 0, true ) ) {
				return false;
			}

			return $data;
		}

		/**
		 * Whether a value holds only scalars, null and arrays (no objects or resources), so JSON keeps it as is.
		 * With $allow_objects, WP_Post and stdClass objects (exact class) whose properties pass the same check are
		 * also accepted: such values are stored serialized.
		 *
		 * @param mixed $value         Value to check.
		 * @param int   $depth         Current depth.
		 * @param bool  $allow_objects Accept WP_Post and stdClass objects.
		 *
		 * @return bool
		 */
		protected function is_json_safe( $value, $depth = 0, $allow_objects = false ) {
			if ( $depth > 64 ) {
				return false;
			}
			if ( is_null( $value ) || is_bool( $value ) || is_int( $value ) || is_string( $value ) ) {
				return true;
			}
			if ( is_float( $value ) ) {
				return is_finite( $value );
			}
			if ( is_object( $value ) ) {
				if ( ! $allow_objects || ! in_array( get_class( $value ), self::$file_safe_classes, true ) ) {
					return false;
				}
				$value = get_object_vars( $value );
			}
			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					if ( ! $this->is_json_safe( $item, $depth + 1, $allow_objects ) ) {
						return false;
					}
				}

				return true;
			}

			return false;
		}

		public function get_value( $transient_key, $data, $db_call = false ) {
			$current_time = time();
			if ( is_array( $data ) && isset( $data['time'] ) ) {
				if ( $current_time > (int) $data['time'] ) {
					if ( true === $db_call ) {
						delete_option( $transient_key );
					}

					return false;
				} else {
					return $data['value'];
				}
			}

			return false;
		}


		/**
		 * Delete the transient by key
		 *
		 * @param $key
		 * @param string $plugin_short_name
		 */
		public function delete_transient( $key, $plugin_short_name = 'finale' ) {
			$transient_key = '_xlcore_transient_' . $plugin_short_name . '_' . $key;

			$file_writing = $this->is_file_saving_enabled();
			if ( class_exists( 'Xl_File_Api' ) && true === $file_writing ) {
				$file_api = $this->get_file_api( $plugin_short_name . '-transient' );

				if ( $file_api->exists( $transient_key ) ) {
					$file_api->delete_file( $transient_key );
				}
			}

			// removing db transient
			delete_option( $transient_key );
		}

		/**
		 * Delete all the transients
		 *
		 * @param $plugin_short_name
		 *
		 * @return void
		 */
		public function delete_all_transients( $plugin_short_name = '' ) {
			global $wpdb;

			/** removing db transient */
			/** Prefix match on '_xlcore_transient_{short}_', so clearing 'finale' leaves 'finale2' alone */
			$option_name = ( '' === (string) $plugin_short_name ) ? '_xlcore_transient_' : "_xlcore_transient_{$plugin_short_name}_";
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE `option_name` LIKE %s", $wpdb->esc_like( $option_name ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- prepared bulk delete of XL transients; no cache API covers a prefix delete.

			/** removing files if file api exist */
			$file_writing = $this->is_file_saving_enabled();
			if ( class_exists( 'Xl_File_Api' ) && true === $file_writing ) {
				$file_api = $this->get_file_api( $plugin_short_name . '-transient' );
				$file_api->delete_all( $plugin_short_name . '-transient', true );
			}
			$this->file_apis = array();
		}


		/**
		 * Delete all xlplugins plugins transients
		 *
		 * @return void
		 */
		public function delete_force_transients() {
			global $wpdb;

			/** removing db transient */
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE `option_name` LIKE %s", '%' . $wpdb->esc_like( '_xlcore_transient_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- prepared bulk delete of XL transients; no cache API covers a prefix delete.

			/** removing files if file api exist */
			$file_writing = $this->is_file_saving_enabled();
			if ( class_exists( 'Xl_File_Api' ) && true === $file_writing ) {
				$file_api = new Xl_File_Api( 'finale-transient' );

				$upload      = wp_upload_dir();
				$folder_path = $upload['basedir'] . '/xlplugins';
				$file_api->delete_folder( $folder_path, true );
			}
			$this->file_apis = array();
		}

		/**
		 * Can modify the file writing via filter hook
		 *
		 * @return bool
		 */
		protected function is_file_saving_enabled() {
			return apply_filters( 'xl_transient_file_saving', true );
		}
	}
}
