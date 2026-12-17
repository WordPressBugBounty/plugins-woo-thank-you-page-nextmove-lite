<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- License Manager for WooCommerce external hook name.

#[AllowDynamicProperties]
class XLWCTY_Dynamic_Merge_Tags {

	public static $threshold_to_date = 30;
	protected static $_data_shortcode = array();

	/**
	 * Whether customer-supplied values are escaped when substituted.
	 * XLWCTY_Common::maype_parse_merge_tags_in_url() turns it off for link fields,
	 * which are passed through esc_url() at output instead.
	 *
	 * @var bool
	 */
	public static $escape_customer_data = true;

	/**
	 * Tags whose value is typed by the customer at checkout.
	 *
	 * @var string[]
	 */
	protected static $customer_data_tags = array(
		'customer_first_name',
		'customer_last_name',
		'customer_full_name',
		'customer_first_name_cap',
		'customer_last_name_cap',
		'customer_full_name_cap',
		'customer_email',
		'customer_phone',
		'order_ip',
	);

	/**
	 * Maybe try and parse content to found the xlwcty merge tags
	 * And converts them to the standard wp shortcode way
	 * So that it can be used as do_shortcode in future
	 *
	 * @param string $content
	 *
	 * @return mixed|string
	 */
	public static function maybe_parse_merge_tags( $content = '' ) {
		$get_all      = self::get_all_tags();
		$get_all_tags = wp_list_pluck( $get_all, 'tag' );
		if ( ! $get_all_tags || ! is_array( $get_all_tags ) || count( $get_all_tags ) === 0 ) {
			return $content;
		}

		$tag_patterns = array_map(
			function ( $tag ) {
				return preg_quote( $tag, '/' );
			},
			$get_all_tags
		);
		$re           = '/\{\{(' . implode( '|', $tag_patterns ) . ')(.*?)\}\}/';
		preg_match_all( $re, $content, $matches, PREG_OFFSET_CAPTURE );

		$parsed_content = $content;
		for ( $i = count( $matches[0] ) - 1; $i >= 0; $i-- ) {
			$single = strtolower( $matches[1][ $i ][0] . $matches[2][ $i ][0] );
			if ( ! method_exists( __CLASS__, $single ) ) {
				continue;
			}

			$get_parsed_value = call_user_func( array( __CLASS__, $single ) );
			if ( self::$escape_customer_data && is_string( $get_parsed_value ) && in_array( $single, self::$customer_data_tags, true ) ) {
				$context          = self::get_customer_data_context( $content, $matches[0][ $i ][1] );
				$get_parsed_value = self::escape_customer_data_for_context( $get_parsed_value, $context );
			}
			if ( is_string( $get_parsed_value ) ) {
				$get_parsed_value = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $get_parsed_value );
			}

			$parsed_content = substr_replace( $parsed_content, $get_parsed_value, $matches[0][ $i ][1], strlen( $matches[0][ $i ][0] ) );
		}

		return $parsed_content;
	}

	protected static function get_customer_data_context( $content, $offset ) {
		$before       = substr( $content, 0, $offset );
		$script_open  = strripos( $before, '<script' );
		$script_close = strripos( $before, '</script' );
		if ( false !== $script_open && ( false === $script_close || $script_open > $script_close ) ) {
			$script_tag_end = strpos( $content, '>', $script_open );
			if ( false !== $script_tag_end && $script_tag_end < $offset ) {
				$script = substr( $content, $script_tag_end + 1, $offset - $script_tag_end - 1 );
				return self::get_javascript_context( $script );
			}
		}

		$tag_open  = strrpos( $before, '<' );
		$tag_close = strrpos( $before, '>' );
		if ( false === $tag_open || ( false !== $tag_close && $tag_close > $tag_open ) ) {
			return 'html';
		}

		$tag_prefix = substr( $before, $tag_open );
		if ( preg_match( '/\s(?:on[a-z0-9_-]+|srcdoc|style)\s*=\s*(?:"[^"]*|\'[^\']*|[^\s>]*)$/i', $tag_prefix ) ) {
			return 'restricted';
		}
		$url_attribute = '/\s(?:href|src|srcset|action|formaction|poster|data|background|cite|longdesc|manifest|profile|usemap|ping|xlink:href)\s*=\s*(?:"(?<double>[^"]*)|\'(?<single>[^\']*)|(?<unquoted>[^\s>]*))$/i';
		if ( preg_match( $url_attribute, $tag_prefix, $matches, PREG_UNMATCHED_AS_NULL ) ) {
			$url_prefix = $matches['double'] ?? $matches['single'] ?? $matches['unquoted'] ?? '';
			return array( 'url', (string) $url_prefix );
		}

		return 'attribute';
	}

	protected static function get_javascript_context( $script ) {
		$state       = 'code';
		$previous    = 'operator';
		$templates   = array();
		$regex_class = false;
		$length      = strlen( $script );

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $script[ $i ];
			$next = $i + 1 < $length ? $script[ $i + 1 ] : '';

			if ( 'line_comment' === $state ) {
				if ( "\n" === $char || "\r" === $char ) {
					$state = 'code';
				}
				continue;
			}
			if ( 'block_comment' === $state ) {
				if ( '*' === $char && '/' === $next ) {
					$state = 'code';
					$i++;
				}
				continue;
			}
			if ( 'single' === $state || 'double' === $state ) {
				if ( '\\' === $char ) {
					$i++;
					continue;
				}
				if ( ( 'single' === $state && "'" === $char ) || ( 'double' === $state && '"' === $char ) ) {
					$state    = 'code';
					$previous = 'value';
				}
				continue;
			}
			if ( 'template' === $state ) {
				if ( '\\' === $char ) {
					$i++;
					continue;
				}
				if ( '`' === $char ) {
					array_pop( $templates );
					$state    = 'code';
					$previous = 'value';
					continue;
				}
				if ( '$' === $char && '{' === $next && ! empty( $templates ) ) {
					$template = count( $templates ) - 1;
					$templates[ $template ]['interpolation'] = true;
					$templates[ $template ]['depth']         = 0;
					$state                                  = 'code';
					$previous                               = 'operator';
					$i++;
				}
				continue;
			}
			if ( 'regex' === $state ) {
				if ( '\\' === $char ) {
					$i++;
					continue;
				}
				if ( '[' === $char ) {
					$regex_class = true;
				} elseif ( ']' === $char ) {
					$regex_class = false;
				} elseif ( '/' === $char && ! $regex_class ) {
					$state    = 'code';
					$previous = 'value';
				}
				continue;
			}

			$template = count( $templates ) - 1;
			if ( $template >= 0 && $templates[ $template ]['interpolation'] ) {
				if ( '{' === $char ) {
					$templates[ $template ]['depth']++;
					$previous = 'operator';
					continue;
				}
				if ( '}' === $char ) {
					if ( 0 === $templates[ $template ]['depth'] ) {
						$templates[ $template ]['interpolation'] = false;
						$state                                  = 'template';
					} else {
						$templates[ $template ]['depth']--;
					}
					$previous = 'operator';
					continue;
				}
			}

			if ( ctype_space( $char ) ) {
				continue;
			}
			if ( '/' === $char && '/' === $next ) {
				$state = 'line_comment';
				$i++;
				continue;
			}
			if ( '/' === $char && '*' === $next ) {
				$state = 'block_comment';
				$i++;
				continue;
			}
			if ( "'" === $char ) {
				$state = 'single';
				continue;
			}
			if ( '"' === $char ) {
				$state = 'double';
				continue;
			}
			if ( '`' === $char ) {
				$templates[] = array( 'interpolation' => false, 'depth' => 0 );
				$state       = 'template';
				continue;
			}
			if ( '/' === $char ) {
				if ( 'value' !== $previous ) {
					$state       = 'regex';
					$regex_class = false;
				}
				$previous = 'operator';
				continue;
			}
			if ( ctype_alnum( $char ) || '_' === $char || '$' === $char ) {
				$word = $char;
				while ( $i + 1 < $length && ( ctype_alnum( $script[ $i + 1 ] ) || '_' === $script[ $i + 1 ] || '$' === $script[ $i + 1 ] ) ) {
					$word .= $script[ ++$i ];
				}
				$regex_keywords = array( 'return', 'throw', 'case', 'delete', 'void', 'typeof', 'instanceof', 'in', 'of', 'yield', 'await', 'else', 'do' );
				$previous       = in_array( strtolower( $word ), $regex_keywords, true ) ? 'operator' : 'value';
				continue;
			}

			$previous = in_array( $char, array( ')', ']' ), true ) ? 'value' : 'operator';
		}

		return in_array( $state, array( 'single', 'double', 'template' ), true ) ? 'script_string' : 'script';
	}

	protected static function escape_customer_data_for_context( $value, $context ) {
		$context_name = is_array( $context ) ? $context[0] : $context;
		if ( 'restricted' === $context_name ) {
			return '';
		}
		if ( 'url' === $context_name ) {
			$url_prefix = is_array( $context ) ? $context[1] : '';
			if ( '' === $url_prefix ) {
				return esc_attr( esc_url_raw( $value ) );
			}

			$scheme = wp_parse_url( $url_prefix . $value, PHP_URL_SCHEME );
			if ( is_string( $scheme ) && '' !== $scheme && ! in_array( strtolower( $scheme ), array_map( 'strtolower', wp_allowed_protocols() ), true ) ) {
				return '';
			}

			return esc_attr( $value );
		}
		if ( 'attribute' === $context_name ) {
			return esc_attr( $value );
		}
		if ( 'script' === $context_name || 'script_string' === $context_name ) {
			$value = wp_json_encode( $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
			if ( ! is_string( $value ) ) {
				return '';
			}

			$value = str_replace( array( '`', '$' ), array( '\u0060', '\u0024' ), $value );
			return 'script_string' === $context_name ? substr( $value, 1, -1 ) : $value;
		}

		return esc_html( $value );
	}

	public static function get_all_tags() {

		$tags = array(
			array(
				'name' => __( 'Customer ID', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_user_id',
			),
			array(
				'name' => __( 'Customer First Name', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_first_name',
			),
			array(
				'name' => __( 'Customer Last Name', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_last_name',
			),
			array(
				'name' => __( 'Customer Full Name', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_full_name',
			),
			array(
				'name' => __( 'Customer First Name Uppercase', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_first_name_cap',
			),
			array(
				'name' => __( 'Customer Last Name Uppercase', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_last_name_cap',
			),
			array(
				'name' => __( 'Customer Full Name Uppercase', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_full_name_cap',
			),
			array(
				'name' => __( 'Customer Email', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_email',
			),
			array(
				'name' => __( 'Customer Phone', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_phone',
			),
			array(
				'name' => __( 'Order Number', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_no',
			),
			array(
				'name' => __( 'Order Status', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_status',
			),
			array(
				'name' => __( 'Order Date', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_date',
			),
			array(
				'name' => __( 'Order Total', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_total',
			),
			array(
				'name' => __( 'Order Total Raw', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_total_raw',
			),
			array(
				'name' => __( 'Order Items Count', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_itemscount',
			),
			array(
				'name' => __( 'Order Shipping method', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_shipping_method',
			),
			array(
				'name' => __( 'Order payment method', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_payment_method',
			),
			array(
				'name' => __( 'Order Billing Country', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_billing_country',
			),
			array(
				'name' => __( 'Order Shipping Country', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_shipping_country',
			),
			array(
				'name' => __( 'Order Billing Address', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_billing_address',
			),
			array(
				'name' => __( 'Order Shipping Address', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_shipping_address',
			),
			/**
			 * merge tag depreciated
			 * since 2.5.0
			 */
			//          array(
			//              'name' => __( "Order Customer Note", 'woo-thank-you-page-nextmove-lite' ),
			//              'tag'  => 'order_customer_note'
			//          ),
			array(
				'name' => __( 'Users IP Address', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'order_ip',
			),
			array(
				'name' => __( 'Customer Provided Note', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'customer_provided_note',
			),
			array(
				'name' => __( 'Subscription ID', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'subscription_id',
			),
			array(
				'name' => __( 'Subscription Status', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'subscription_status',
			),
			array(
				'name' => __( 'Subscription Start Date', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'subscription_start_date',
			),
			array(
				'name' => __( 'Subscription Next Payment Date', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'subscription_next_payment_date',
			),
			array(
				'name' => __( 'Subscription End Date', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'subscription_end_date',
			),
			array(
				'name' => __( 'Coupon Expiry Date', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'coupon_expiry_date',
				'desc' => __( 'This tag will only work inside Smart Bribe or Dynamic Coupon components.', 'woo-thank-you-page-nextmove-lite' ),
			),
			array(
				'name' => __( 'Coupon Value', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'coupon_value',
				'desc' => __( 'This tag will only work inside Smart Bribe or Dynamic Coupon components.', 'woo-thank-you-page-nextmove-lite' ),
			),
		);
		if ( XLWCTY_Common::is_lmfwc_activated() ) {
			$tags[] = array(
				'name' => __( 'License Key', 'woo-thank-you-page-nextmove-lite' ),
				'tag'  => 'license_key',
			);
		}

		return $tags;
	}

	public static function customer_email() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return XLWCTY_Compatibility::get_order_data( $order, 'billing_email' );
	}

	public static function customer_user_id() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_user_id();
	}

	public static function customer_first_name_cap() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return strtoupper( self::customer_first_name() );
	}

	public static function customer_first_name() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return ucwords( XLWCTY_Compatibility::get_customer_first_name( $order ) );
	}

	public static function customer_last_name_cap() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return strtoupper( self::customer_last_name() );
	}

	public static function customer_last_name() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return ucwords( XLWCTY_Compatibility::get_customer_last_name( $order ) );
	}

	public static function customer_full_name_cap() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return strtoupper( self::customer_full_name() );
	}

	public static function customer_full_name() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		if ( self::customer_first_name() ) {
			$fullname = self::customer_first_name() . ( self::customer_last_name() ? ' ' . self::customer_last_name() : '' );
		} else {
			$fullname = self::customer_last_name();
		}

		return $fullname ? ucwords( $fullname ) : '';
	}

	public static function order_no() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_order_number();
	}

	public static function order_status() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return wc_get_order_status_name( $order->get_status() );
	}

	public static function order_date() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return XLWCTY_Compatibility::get_formatted_date( XLWCTY_Compatibility::get_order_date( $order ) );
	}

	public static function order_total() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_formatted_order_total();
	}

	public static function order_total_raw() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_total();
	}

	public static function order_itemscount() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_item_count();
	}

	public static function order_payment_method() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return XLWCTY_Compatibility::get_payment_method( $order );
	}

	public static function order_shipping_method() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_shipping_method();
	}

	public static function order_billing_country() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}
		$country_slug = XLWCTY_Compatibility::get_billing_country_from_order( $order );

		$countries = WC()->countries->get_countries();

		return isset( $countries[ $country_slug ] ) ? $countries[ $country_slug ] : $country_slug;
	}

	public static function order_shipping_country() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}
		$country_slug = XLWCTY_Compatibility::get_shipping_country_from_order( $order );
		$countries    = WC()->countries->get_countries();

		return isset( $countries[ $country_slug ] ) ? $countries[ $country_slug ] : $country_slug;
	}

	public static function order_billing_address() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_formatted_billing_address();
	}

	public static function order_shipping_address() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return $order->get_formatted_shipping_address();
	}

	public static function order_customer_note() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		$comments = array();
		if ( is_array( $order->get_customer_order_notes() ) && count( $order->get_customer_order_notes() ) > 0 ) {
			foreach ( $order->get_customer_order_notes() as $comment ) {
				$comments[] = $comment->comment_content;
			}
		}

		return implode( '<br/>', $comments );
	}

	public static function customer_provided_note() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return nl2br( esc_html( XLWCTY_Compatibility::get_customer_note( $order ) ) );
	}

	public static function order_ip() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return XLWCTY_Compatibility::get_customer_ip_address( $order );
	}

	public static function customer_phone() {

		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}

		return XLWCTY_Compatibility::get_order_data( $order, 'billing_phone' );
	}

	public static function coupon_expiry_date() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}
		$coupons = $order->get_coupon_codes();
		if ( ! is_array( $coupons ) || count( $coupons ) === 0 ) {
			return __return_empty_string();
		}
		$coupons = $order->get_coupon_codes();
		$coupons = self::get_coupon_expiry_dates_from_order( $coupons );

		return $coupons;
	}

	public static function get_coupon_expiry_dates_from_order( $coupons ) {
		$coupon_expiry_dates = array();

		foreach ( $coupons as $coupon_code ) {
			$coupon                = new WC_Coupon( $coupon_code );
			$expiry_date           = $coupon->get_date_expires();
			$coupon_expiry_dates[] = $coupon_code . ' = ' . ( $expiry_date ? wc_format_datetime( $expiry_date ) : __( 'No expiry date', 'woo-thank-you-page-nextmove-lite' ) );
		}

		return implode( ', ', $coupon_expiry_dates );

	}

	public static function coupon_value() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}
		$coupons = $order->get_coupon_codes();
		if ( ! is_array( $coupons ) || count( $coupons ) === 0 ) {
			return __return_empty_string();
		}
		$coupons = $order->get_coupon_codes();
		$coupons = implode( ',', $coupons );

		return $coupons;
	}

	public static function subscription_id() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return __return_empty_string();
		}

		$subscriptions = wcs_get_subscriptions_for_order( XLWCTY_Compatibility::get_order_id( $order ), array(
			'order_type' => 'any',
		) );

		if ( is_array( $subscriptions ) && count( $subscriptions ) > 0 ) {

			$get_all_ids = array_keys( $subscriptions );

			return $get_all_ids[0];
		}

		return __return_empty_string();
	}

	public static function subscription_status() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return __return_empty_string();
		}

		$subscriptions = wcs_get_subscriptions_for_order( XLWCTY_Compatibility::get_order_id( $order ), array(
			'order_type' => 'any',
		) );

		if ( is_array( $subscriptions ) && count( $subscriptions ) > 0 ) {
			$subscription = current( $subscriptions );
			if ( ! function_exists( 'wcs_get_subscription_status_name' ) ) {
				return $subscription->get_status();
			}

			return wcs_get_subscription_status_name( $subscription->get_status() );
		}

		return __return_empty_string();
	}

	public static function subscription_start_date() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return __return_empty_string();
		}

		$subscriptions = wcs_get_subscriptions_for_order( XLWCTY_Compatibility::get_order_id( $order ), array(
			'order_type' => 'any',
		) );

		if ( is_array( $subscriptions ) && count( $subscriptions ) > 0 ) {

			$subscription = current( $subscriptions );

			return $subscription->get_date_to_display( 'date_created' );
		}

		return __return_empty_string();
	}

	public static function subscription_next_payment_date() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return __return_empty_string();
		}

		$subscriptions = wcs_get_subscriptions_for_order( XLWCTY_Compatibility::get_order_id( $order ), array(
			'order_type' => 'any',
		) );

		if ( is_array( $subscriptions ) && count( $subscriptions ) > 0 ) {

			$subscription = current( $subscriptions );

			return $subscription->get_date_to_display( 'next_payment' );
		}

		return __return_empty_string();
	}

	public static function subscription_end_date() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return __return_empty_string();
		}

		$subscriptions = wcs_get_subscriptions_for_order( XLWCTY_Compatibility::get_order_id( $order ), array(
			'order_type' => 'any',
		) );

		if ( is_array( $subscriptions ) && count( $subscriptions ) > 0 ) {

			$subscription = current( $subscriptions );

			$date_type_map = array(
				'start_date'        => 'date_created',
				'last_payment_date' => 'last_order_date_created',
			);
			$date_type     = 'end_date';

			if ( 0 == $subscription->get_time( $date_type, 'gmt' ) ) {
				return __return_empty_string();
			} else {
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- The date format translation belongs to WooCommerce Subscriptions.
				return sprintf( '<time class="%s" title="%s">%s</time>', esc_attr( 'end_date' ), esc_attr( gmdate( __( 'Y/m/d g:i:s A', 'woocommerce-subscriptions' ), $subscription->get_time( $date_type, 'site' ) ) ), esc_html( $subscription->get_date_to_display( $date_type ) ) );
			}
		}

		return __return_empty_string();
	}

	public static function subscription_last_payment_date() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return __return_empty_string();
		}

		$subscriptions = wcs_get_subscriptions_for_order( XLWCTY_Compatibility::get_order_id( $order ), array(
			'order_type' => 'any',
		) );

		if ( is_array( $subscriptions ) && count( $subscriptions ) > 0 ) {

			$subscription = current( $subscriptions );

			return $subscription->get_date_to_display( 'last_order_date_created' );
		}

		return __return_empty_string();
	}

	public static function license_key() {
		$order = XLWCTY_Core()->data->get_order();
		if ( ! $order instanceof WC_Order ) {
			return __return_empty_string();
		}
		if ( XLWCTY_Common::is_lmfwc_activated() ) {
			$license_keys = array();
			$data         = apply_filters( 'lmfwc_get_customer_license_keys', $order );
			foreach ( $data as $productId => $row ) {
				foreach ( $row['keys'] as $license ) {
					$license_keys[] = $license->getDecryptedLicenseKey();
				}
			}

			return implode( ', ', $license_keys );
		}

		return __return_empty_string();
	}

}
