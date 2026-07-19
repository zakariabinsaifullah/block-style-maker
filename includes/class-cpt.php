<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSM_CPT {

	public function init() {
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	public function register_post_type() {
		$labels = array(
			'name'                  => _x( 'Block Styles', 'Post Type General Name', 'block-styles-manager' ),
			'singular_name'         => _x( 'Block Style', 'Post Type Singular Name', 'block-styles-manager' ),
			'menu_name'             => __( 'Block Styles', 'block-styles-manager' ),
			'name_admin_bar'        => __( 'Block Style', 'block-styles-manager' ),
			'archives'              => __( 'Item Archives', 'block-styles-manager' ),
			'attributes'            => __( 'Item Attributes', 'block-styles-manager' ),
			'parent_item_colon'     => __( 'Parent Item:', 'block-styles-manager' ),
			'all_items'             => __( 'All Styles', 'block-styles-manager' ),
			'add_new_item'          => __( 'Add New Style', 'block-styles-manager' ),
			'add_new'               => __( 'Add New', 'block-styles-manager' ),
			'new_item'              => __( 'New Style', 'block-styles-manager' ),
			'edit_item'             => __( 'Edit Style', 'block-styles-manager' ),
			'update_item'           => __( 'Update Style', 'block-styles-manager' ),
			'view_item'             => __( 'View Style', 'block-styles-manager' ),
			'view_items'            => __( 'View Block Styles', 'block-styles-manager' ),
			'search_items'          => __( 'Search Block Style', 'block-styles-manager' ),
			'not_found'             => __( 'Not found', 'block-styles-manager' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'block-styles-manager' ),
			'featured_image'        => __( 'Featured Image', 'block-styles-manager' ),
			'set_featured_image'    => __( 'Set featured image', 'block-styles-manager' ),
			'remove_featured_image' => __( 'Remove featured image', 'block-styles-manager' ),
			'use_featured_image'    => __( 'Use as featured image', 'block-styles-manager' ),
			'insert_into_item'      => __( 'Insert into item', 'block-styles-manager' ),
			'uploaded_to_this_item' => __( 'Uploaded to this item', 'block-styles-manager' ),
			'items_list'            => __( 'Items list', 'block-styles-manager' ),
			'items_list_navigation' => __( 'Items list navigation', 'block-styles-manager' ),
			'filter_items_list'     => __( 'Filter items list', 'block-styles-manager' ),
		);
		$args   = array(
			'label'               => __( 'Block Style', 'block-styles-manager' ),
			'description'         => __( 'Custom Block Styles', 'block-styles-manager' ),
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
			// Match the save-time permission model: only users who can edit
			// theme options (admins) can manage block styles at all.
			'capabilities'        => array(
				'edit_post'              => 'edit_theme_options',
				'read_post'              => 'edit_theme_options',
				'delete_post'            => 'edit_theme_options',
				'edit_posts'             => 'edit_theme_options',
				'edit_others_posts'      => 'edit_theme_options',
				'delete_posts'           => 'edit_theme_options',
				'delete_others_posts'    => 'edit_theme_options',
				'delete_published_posts' => 'edit_theme_options',
				'edit_published_posts'   => 'edit_theme_options',
				'publish_posts'          => 'edit_theme_options',
				'read_private_posts'     => 'edit_theme_options',
				'create_posts'           => 'edit_theme_options',
			),
			'menu_icon'           => 'dashicons-art',
		);
		register_post_type( 'blsm_style', $args );
	}
}
