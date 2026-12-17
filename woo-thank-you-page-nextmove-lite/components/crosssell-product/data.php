<?php
defined( 'ABSPATH' ) || exit;

$xlwcty_config             = array();
$xlwcty_config['slug']     = '_xlwcty_cross_sell_product';
$xlwcty_config['title']    = __( 'Cross-Sell', 'woo-thank-you-page-nextmove-lite' );
$xlwcty_config['instance'] = require __DIR__ . '/instance.php';
$xlwcty_config['fields']   = array(
	'id'                     => $xlwcty_config['slug'],
	'position'               => 80,
	'xlwcty_accordion_title' => $xlwcty_config['title'],
	'xlwcty_icon'            => 'xlwcty-fa xlwcty-fa-random',
	'xlwcty_disabled'        => 'yes',
	'fields'                 => array(),
);
$xlwcty_config['default']  = array();

return $xlwcty_config;
