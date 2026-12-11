<?php 

if( function_exists('acf_add_local_field_group') ):

acf_add_local_field_group(array(
	'key' => 'group_6762f17239690',
	'title' => 'Module: Alumni Posts',
	'fields' => array(
	),
	'location' => array(
		array(
			array(
				'param' => 'post_type',
				'operator' => '==',
				'value' => 'post',
			),
		),
	),
	'menu_order' => 0,
	'position' => 'normal',
	'style' => 'default',
	'label_placement' => 'left',
	'instruction_placement' => 'label',
	'hide_on_screen' => '',
	'active' => false,
	'description' => '',
	'show_in_rest' => 0,
	'display_title' => '',
	'enable_acf_abilities' => true,
	'ai_description' => '',
	'modified' => 1797000113,
	'acfe' => array(
		'autosync' => array(
			0 => 'php',
		),
	),
));

endif;