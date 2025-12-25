<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BSM_CPT {

	public function init() {
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	public function register_post_type() {
		$labels = array(
			'name'                  => _x( 'Block Styles', 'Post Type General Name', 'block-style-maker' ),
			'singular_name'         => _x( 'Block Style', 'Post Type Singular Name', 'block-style-maker' ),
			'menu_name'             => __( 'Block Styles', 'block-style-maker' ),
			'name_admin_bar'        => __( 'Block Style', 'block-style-maker' ),
			'archives'              => __( 'Item Archives', 'block-style-maker' ),
			'attributes'            => __( 'Item Attributes', 'block-style-maker' ),
			'parent_item_colon'     => __( 'Parent Item:', 'block-style-maker' ),
			'all_items'             => __( 'All Block Styles', 'block-style-maker' ),
			'add_new_item'          => __( 'Add New Block Style', 'block-style-maker' ),
			'add_new'               => __( 'Add New', 'block-style-maker' ),
			'new_item'              => __( 'New Item', 'block-style-maker' ),
			'edit_item'             => __( 'Edit Block Style', 'block-style-maker' ),
			'update_item'           => __( 'Update Block Style', 'block-style-maker' ),
			'view_item'             => __( 'View Block Style', 'block-style-maker' ),
			'view_items'            => __( 'View Block Styles', 'block-style-maker' ),
			'search_items'          => __( 'Search Block Style', 'block-style-maker' ),
			'not_found'             => __( 'Not found', 'block-style-maker' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'block-style-maker' ),
			'featured_image'        => __( 'Featured Image', 'block-style-maker' ),
			'set_featured_image'    => __( 'Set featured image', 'block-style-maker' ),
			'remove_featured_image' => __( 'Remove featured image', 'block-style-maker' ),
			'use_featured_image'    => __( 'Use as featured image', 'block-style-maker' ),
			'insert_into_item'      => __( 'Insert into item', 'block-style-maker' ),
			'uploaded_to_this_item' => __( 'Uploaded to this item', 'block-style-maker' ),
			'items_list'            => __( 'Items list', 'block-style-maker' ),
			'items_list_navigation' => __( 'Items list navigation', 'block-style-maker' ),
			'filter_items_list'     => __( 'Filter items list', 'block-style-maker' ),
		);
		$args   = array(
			'label'               => __( 'Block Style', 'block-style-maker' ),
			'description'         => __( 'Custom Block Styles', 'block-style-maker' ),
			'labels'              => $labels,
			'supports'            => array( 'title' ), // We use title for label, slug is auto-generated or editable
			'hierarchical'        => false,
			'public'              => false, // Not queryable on frontend
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 5,
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'capability_type'     => 'page',
			'menu_icon'           => 'dashicons-art',
		);
		register_post_type( 'bsm_style', $args );
	}
}
