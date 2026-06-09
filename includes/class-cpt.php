<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSB_CPT {

	public function init() {
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	public function register_post_type() {
		$labels = array(
			'name'                  => _x( 'Block Styles', 'Post Type General Name', 'block-style-builder' ),
			'singular_name'         => _x( 'Block Style', 'Post Type Singular Name', 'block-style-builder' ),
			'menu_name'             => __( 'Block Styles', 'block-style-builder' ),
			'name_admin_bar'        => __( 'Block Style', 'block-style-builder' ),
			'archives'              => __( 'Item Archives', 'block-style-builder' ),
			'attributes'            => __( 'Item Attributes', 'block-style-builder' ),
			'parent_item_colon'     => __( 'Parent Item:', 'block-style-builder' ),
			'all_items'             => __( 'All Block Styles', 'block-style-builder' ),
			'add_new_item'          => __( 'Add New Style', 'block-style-builder' ),
			'add_new'               => __( 'Add New', 'block-style-builder' ),
			'new_item'              => __( 'New Style', 'block-style-builder' ),
			'edit_item'             => __( 'Edit Style', 'block-style-builder' ),
			'update_item'           => __( 'Update Style', 'block-style-builder' ),
			'view_item'             => __( 'View Style', 'block-style-builder' ),
			'view_items'            => __( 'View Block Styles', 'block-style-builder' ),
			'search_items'          => __( 'Search Block Style', 'block-style-builder' ),
			'not_found'             => __( 'Not found', 'block-style-builder' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'block-style-builder' ),
			'featured_image'        => __( 'Featured Image', 'block-style-builder' ),
			'set_featured_image'    => __( 'Set featured image', 'block-style-builder' ),
			'remove_featured_image' => __( 'Remove featured image', 'block-style-builder' ),
			'use_featured_image'    => __( 'Use as featured image', 'block-style-builder' ),
			'insert_into_item'      => __( 'Insert into item', 'block-style-builder' ),
			'uploaded_to_this_item' => __( 'Uploaded to this item', 'block-style-builder' ),
			'items_list'            => __( 'Items list', 'block-style-builder' ),
			'items_list_navigation' => __( 'Items list navigation', 'block-style-builder' ),
			'filter_items_list'     => __( 'Filter items list', 'block-style-builder' ),
		);
		$args   = array(
			'label'               => __( 'Block Style', 'block-style-builder' ),
			'description'         => __( 'Custom Block Styles', 'block-style-builder' ),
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
		register_post_type( 'blsb_style', $args );
	}
}
