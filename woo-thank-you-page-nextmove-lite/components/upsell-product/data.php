<?php
defined( 'ABSPATH' ) || exit;

$xlwcty_config             = array();
$xlwcty_config['slug']     = '_xlwcty_upsell_product';
$xlwcty_config['title']    = __( 'Upsells', 'woo-thank-you-page-nextmove-lite' );
$xlwcty_config['instance'] = require __DIR__ . '/instance.php';
$xlwcty_config['fields']   = array(
	'id'                        => $xlwcty_config['slug'],
	'position'                  => 85,
	'xlwcty_accordion_title'    => $xlwcty_config['title'],
	'xlwcty_icon'               => 'xlwcty-fa xlwcty-fa-level-up',
	'xlwcty_accordion_head_end' => 'yes',
	'xlwcty_disabled'           => 'yes',
	'fields'                    => array(),
);

$xlwcty_config['default'] = array();

return $xlwcty_config;
