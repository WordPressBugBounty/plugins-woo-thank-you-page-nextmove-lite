<?php
defined( 'ABSPATH' ) || exit;

$xlwcty_config             = array();
$xlwcty_config['slug']     = '_xlwcty_share_order';
$xlwcty_config['title']    = __( 'Social Share', 'woo-thank-you-page-nextmove-lite' );
$xlwcty_config['instance'] = require __DIR__ . '/instance.php';
$xlwcty_config['fields']   = array(
	'id'                     => $xlwcty_config['slug'],
	'position'               => 65,
	'xlwcty_accordion_title' => $xlwcty_config['title'],
	'xlwcty_icon'            => 'xlwcty-fa xlwcty-fa-share-alt',
	'xlwcty_disabled'        => 'yes',
	'fields'                 => array(),
);
$xlwcty_config['default']  = array();

return $xlwcty_config;
