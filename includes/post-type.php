<?php
/**
 * The "Bookings" post type.
 *
 * Bookings hold guests' names, emails and phone numbers, so they are private:
 * they are only shown in the dashboard and never get a public page.
 *
 * @package Booklet
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the post type.
 */
function booklet_register_post_type() {
	register_post_type(
		BOOKLET_POST_TYPE,
		array(
			'labels'              => array(
				'name'                  => __( 'Bookings', 'booklet-booking-system' ),
				'singular_name'         => __( 'Booking', 'booklet-booking-system' ),
				'menu_name'             => __( 'Bookings', 'booklet-booking-system' ),
				'name_admin_bar'        => __( 'Booking', 'booklet-booking-system' ),
				'add_new'               => __( 'Add Booking', 'booklet-booking-system' ),
				'add_new_item'          => __( 'Add Booking', 'booklet-booking-system' ),
				'new_item'              => __( 'New Booking', 'booklet-booking-system' ),
				'edit_item'             => __( 'Edit Booking', 'booklet-booking-system' ),
				'view_item'             => __( 'View Booking', 'booklet-booking-system' ),
				'all_items'             => __( 'All Bookings', 'booklet-booking-system' ),
				'search_items'          => __( 'Search Bookings', 'booklet-booking-system' ),
				'not_found'             => __( 'No bookings yet. Add the [booklet-form] shortcode to a page to start taking bookings.', 'booklet-booking-system' ),
				'not_found_in_trash'    => __( 'No bookings found in Trash.', 'booklet-booking-system' ),
				'item_published'        => __( 'Booking approved.', 'booklet-booking-system' ),
				'item_updated'          => __( 'Booking updated.', 'booklet-booking-system' ),
				'filter_items_list'     => __( 'Filter bookings list', 'booklet-booking-system' ),
				'items_list_navigation' => __( 'Bookings list navigation', 'booklet-booking-system' ),
				'items_list'            => __( 'Bookings list', 'booklet-booking-system' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'menu_icon'           => 'dashicons-calendar-alt',
			'menu_position'       => 26,
			'query_var'           => false,
			'rewrite'             => false,
			'has_archive'         => false,
			'hierarchical'        => false,
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'booklet_booking', 'booklet_bookings' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'booklet_register_post_type' );
