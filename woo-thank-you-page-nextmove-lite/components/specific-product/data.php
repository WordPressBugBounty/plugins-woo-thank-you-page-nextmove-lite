<?php
defined( 'ABSPATH' ) || exit;

$xlwcty_config             = array();
$xlwcty_config['slug']     = '_xlwcty_specific_product';
$xlwcty_config['title']    = __( 'Specific Products', 'woo-thank-you-page-nextmove-lite' );
$xlwcty_config['instance'] = require __DIR__ . '/instance.php';
$xlwcty_config['fields']   = array(
	'id'                     => $xlwcty_config['slug'],
	'position'               => 70,
	'xlwcty_accordion_title' => __( 'Specific Products', 'woo-thank-you-page-nextmove-lite' ),
	'xlwcty_icon'            => 'xlwcty-fa xlwcty-fa-th-list',
	'xlwcty_disabled'        => 'yes',
	'fields'                 => array(),
);

$xlwcty_config['default'] = array();

return $xlwcty_config;
