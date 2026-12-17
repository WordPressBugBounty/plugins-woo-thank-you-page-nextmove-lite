<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Including WordPress Filesystem API
 * Only the base and direct classes are needed. WP_Filesystem() is not called here any more: it ran on
 * every request and, without FS_METHOD, wrote and removed a test file in wp-content each time.
 */
include_once ABSPATH . '/wp-admin/includes/file.php';
if ( ! class_exists( 'WP_Filesystem_Base' ) ) {
	require_once ABSPATH . '/wp-admin/includes/class-wp-filesystem-base.php';
}
if ( ! class_exists( 'WP_Filesystem_Direct' ) ) {
	require_once ABSPATH . '/wp-admin/includes/class-wp-filesystem-direct.php';
}

if ( class_exists( 'WP_Filesystem_Direct' ) ) {
	#[AllowDynamicProperties]
	class Xl_File_Api extends WP_Filesystem_Direct {
		private $upload_dir;
		private static $ins = null;
		private static $legacy_folders_cleaned = false;
		private $core_dir = 'xlplugins';
		private $component = '';
		private $dirs_ready = false;

		/**
		 * Core folders whose protection files were checked in this request, keyed by path.
		 *
		 * @var array
		 */
		private static $protection_checked = array();

		public function __construct( $component ) {
			self::maybe_define_fs_constants();

			$upload            = wp_upload_dir();
			$this->upload_dir  = $upload['basedir'];
			$this->xl_core_dir = $this->upload_dir . '/' . $this->core_dir;
			$this->set_component( $component );

			/** Folders are created on the first write (touch / put_contents), not on every read */

			self::maybe_cleanup_legacy_upload_folders( $this );

			$this->maybe_repair_protection_files();
		}

		/**
		 * Repair the protection files of an existing core folder once per folder per request.
		 * Sites upgraded from older cores keep the old .htaccess, which allowed *.txt, until this runs.
		 * Requests that only read caches never write, so this cannot wait for the first write.
		 * New folders are still created lazily, on the first write.
		 */
		private function maybe_repair_protection_files() {
			if ( isset( self::$protection_checked[ $this->xl_core_dir ] ) ) {
				return;
			}
			self::$protection_checked[ $this->xl_core_dir ] = true;

			if ( parent::is_dir( $this->xl_core_dir ) && parent::is_writable( $this->xl_core_dir ) ) {
				$this->maybe_write_protection_files();
			}
		}

		/**
		 * The permission constants are normally set by WP_Filesystem(), which is no longer called on load.
		 * Same values WordPress computes.
		 */
		private static function maybe_define_fs_constants() {
			if ( ! defined( 'FS_CHMOD_DIR' ) ) {
				define( 'FS_CHMOD_DIR', ( fileperms( ABSPATH ) & 0777 | 0755 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress-owned filesystem constant.
			}
			if ( ! defined( 'FS_CHMOD_FILE' ) ) {
				define( 'FS_CHMOD_FILE', ( fileperms( ABSPATH . 'index.php' ) & 0777 | 0644 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress-owned filesystem constant.
			}
		}

		/**
		 * Create the folders and protection files once per instance, before the first write.
		 */
		private function maybe_makedirs() {
			if ( true === $this->dirs_ready ) {
				return;
			}
			$this->dirs_ready = true;
			$this->makedirs();
		}

		/**
		 * Remove legacy upload folders once. Previously ran on every transient read/write.
		 */
		private static function maybe_cleanup_legacy_upload_folders( $file_api ) {
			if ( self::$legacy_folders_cleaned ) {
				return;
			}
			self::$legacy_folders_cleaned = true;

			/**
			 * '1' (true) = done. 'retry-{timestamp}' = a folder could not be removed: try again a day later.
			 */
			$state = get_option( 'xl_legacy_upload_folders_cleaned', false );
			if ( true === $state || '1' === $state || 1 === $state ) {
				return;
			}
			if ( is_string( $state ) && 0 === strpos( $state, 'retry-' ) && ( time() - (int) substr( $state, 6 ) ) < DAY_IN_SECONDS ) {
				return;
			}

			$folder_arr = array(
				'xl_support',
				'finale-woocommerce-sales-countdown-timer-discount',
				'woo-thank-you-page-nextmove-lite',
				'xl-woocommerce-sales-triggers',
				'finale-woocommerce-sales-countdown-timer-discount-plugin',
				'wcct-finale-lite',
			);

			$all_gone = true;
			foreach ( $folder_arr as $folder_name ) {
				$folder_path = $file_api->upload_dir . '/' . $folder_name;
				$file_api->delete_folder( $folder_path, true );
				if ( $file_api->is_dir( $folder_path ) ) {
					$all_gone = false;
				}
			}

			update_option( 'xl_legacy_upload_folders_cleaned', $all_gone ? true : 'retry-' . time(), false );
		}


		public function set_component( $component ) {
			if ( '' != $component ) {
				$this->component = $component;
			}
		}

		public function get_component_dir() {
			return $this->xl_core_dir . '/' . $this->component;
		}

		public function touch( $file, $time = 0, $atime = 0 ) {
			$this->maybe_makedirs();
			$file = $this->file_path( $file );

			return parent::touch( $file, $time, $atime );
		}

		public function file_path( $file ) {
			$file_path = $this->xl_core_dir . '/' . $this->component . '/' . $file;

			return $file_path;
		}

		public function folder_path( $folder_name ) {
			$folder_path = $this->xl_core_dir . '/' . $folder_name . '/';

			return $folder_path;
		}

		public function is_readable( $file ) {
			$file = $this->file_path( $file );

			return parent::is_readable( $file );
		}

		public function is_writable( $file ) {
			$file = $this->file_path( $file );

			return parent::is_writable( $file );
		}

		public function put_contents( $file, $contents, $mode = false ) {
			$this->maybe_makedirs();
			$file = $this->file_path( $file );

			return parent::put_contents( $file, $contents, $mode );
		}

		public function delete_file( $file, $recursive = false, $type = false ) {
			$file = $this->file_path( $file );

			return parent::delete( $file, $recursive, $type );
		}

		public function delete_all( $folder_name, $recursive = false ) {
			$folder_path      = $this->folder_path( $folder_name );
			$this->dirs_ready = false;

			return parent::rmdir( $folder_path, $recursive );
		}

		public function delete_folder( $folder_path, $recursive = false ) {
			$this->dirs_ready = false;

			return parent::rmdir( $folder_path, $recursive );
		}

		/**
		 * Overriding as files are not removing after WP 5.3
		 * Directory is not readable
		 */
		public function dirlist( $path, $include_hidden = true, $recursive = false ) {
			if ( $this->is_file( $path ) ) {
				$limit_file = basename( $path );
				$path       = dirname( $path );
			} else {
				$limit_file = false;
			}

			if ( ! $this->is_dir( $path ) ) {
				return false;
			}

			$dir = @dir( $path );
			if ( ! $dir ) {
				return false;
			}

			$ret = array();

			while ( false !== ( $entry = $dir->read() ) ) {
				$struc         = array();
				$struc['name'] = $entry;

				if ( '.' == $struc['name'] || '..' == $struc['name'] ) {
					continue;
				}

				if ( ! $include_hidden && '.' == $struc['name'][0] ) {
					continue;
				}

				if ( $limit_file && $struc['name'] != $limit_file ) {
					continue;
				}

				$struc['perms']       = $this->gethchmod( $path . '/' . $entry );
				$struc['permsn']      = $this->getnumchmodfromh( $struc['perms'] );
				$struc['number']      = false;
				$struc['owner']       = $this->owner( $path . '/' . $entry );
				$struc['group']       = $this->group( $path . '/' . $entry );
				$struc['size']        = $this->size( $path . '/' . $entry );
				$struc['lastmodunix'] = $this->mtime( $path . '/' . $entry );
				$struc['lastmod']     = gmdate( 'M j', $struc['lastmodunix'] );
				$struc['time']        = gmdate( 'h:i:s', $struc['lastmodunix'] );
				$struc['type']        = $this->is_dir( $path . '/' . $entry ) ? 'd' : 'f';

				if ( 'd' == $struc['type'] ) {
					if ( $recursive ) {
						$struc['files'] = $this->dirlist( $path . '/' . $struc['name'], $include_hidden, $recursive );
					} else {
						$struc['files'] = array();
					}
				}

				$ret[ $struc['name'] ] = $struc;
			}
			$dir->close();
			unset( $dir );

			return $ret;
		}

		public function exists( $file ) {
			$file = $this->file_path( $file );

			return parent::exists( $file );
		}

		public function get_contents( $file ) {
			$file = $this->file_path( $file );

			return parent::get_contents( $file );
		}

		/**
		 * Contents of the .htaccess file that blocks web access to the core folder.
		 * Denies everything on Apache 2.4 (mod_authz_core) and Apache 2.2, with no file type exception.
		 *
		 * @return string
		 */
		public static function get_htaccess_rules() {
			/** Keep byte-identical to the rules Finale Lite writes (0848747), so the two never rewrite each other's file */
			return "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder Allow,Deny\nDeny from all\n</IfModule>\n";
		}

		/**
		 * Write .htaccess when it is missing or its content differs (older cores allowed *.txt),
		 * and empty index.php files so servers without .htaccess support do not list the folders.
		 */
		protected function maybe_write_protection_files() {
			$base     = trailingslashit( $this->xl_core_dir );
			$rules    = self::get_htaccess_rules();
			$htaccess = $base . '.htaccess';

			if ( ! parent::is_file( $htaccess ) || $rules !== parent::get_contents( $htaccess ) ) {
				parent::put_contents( $htaccess, $rules );
			}

			$this->maybe_write_index_file( $base );
		}

		/**
		 * Add an empty index.php to a folder when it has none.
		 *
		 * @param string $folder Folder path.
		 */
		protected function maybe_write_index_file( $folder ) {
			$index = trailingslashit( $folder ) . 'index.php';
			if ( parent::is_dir( $folder ) && ! parent::is_file( $index ) ) {
				parent::put_contents( $index, "<?php\n// Silence is golden.\n" );
			}
		}

		public function makedirs() {
			$component = $this->component;

			if ( parent::is_writable( $this->upload_dir ) ) {
				if ( false === $this->is_dir( $this->xl_core_dir ) ) {
					$this->mkdir( $this->xl_core_dir );
				}

				$this->maybe_write_protection_files();

				$dir = $this->xl_core_dir . '/' . $component;
				if ( false === $this->is_dir( $dir ) ) {
					$this->mkdir( $dir );
				}
				$this->maybe_write_index_file( $dir );
			}
		}
	}
}
