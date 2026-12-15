<?php
/**
 * Shared helpers.
 *
 * @package Booklet
 */

defined( 'ABSPATH' ) || exit;

/**
 * Saved settings with defaults filled in.
 *
 * @return array{title:string,subtitle:string,from_email:string,notify_email:string}
 */
function booklet_settings() {
	$saved = get_option( BOOKLET_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();

	return array(
		'title'        => isset( $saved['booklet_form_title'] ) ? (string) $saved['booklet_form_title'] : '',
		'subtitle'     => isset( $saved['booklet_form_subtitle'] ) ? (string) $saved['booklet_form_subtitle'] : '',
		'from_email'   => isset( $saved['booklet_from_email'] ) ? (string) $saved['booklet_from_email'] : '',
		'notify_email' => isset( $saved['booklet_notify_email'] ) ? (string) $saved['booklet_notify_email'] : '',
	);
}

/**
 * Booking fields. The keys are the meta keys used since 1.0
 * (_booklate_rest_{key}), so "persion" is the number of guests.
 *
 * @return array<string,array{label:string,type:string,required:bool}>
 */
function booklet_fields() {
	return array(
		'date'    => array(
			'label'    => __( 'Date', 'booklet-booking-system' ),
			'type'     => 'date',
			'required' => true,
		),
		'time'    => array(
			'label'    => __( 'Time', 'booklet-booking-system' ),
			'type'     => 'time',
			'required' => true,
		),
		'persion' => array(
			'label'    => __( 'Guests', 'booklet-booking-system' ),
			'type'     => 'number',
			'required' => true,
		),
		'table'   => array(
			'label'    => __( 'Table', 'booklet-booking-system' ),
			'type'     => 'text',
			'required' => false,
		),
		'name'    => array(
			'label'    => __( 'Name', 'booklet-booking-system' ),
			'type'     => 'text',
			'required' => true,
		),
		'email'   => array(
			'label'    => __( 'Email', 'booklet-booking-system' ),
			'type'     => 'email',
			'required' => true,
		),
		'phone'   => array(
			'label'    => __( 'Phone', 'booklet-booking-system' ),
			'type'     => 'tel',
			'required' => true,
		),
		'address' => array(
			'label'    => __( 'Address', 'booklet-booking-system' ),
			'type'     => 'text',
			'required' => false,
		),
	);
}

/**
 * All saved details of a booking.
 *
 * @param int $post_id Booking ID.
 * @return array<string,string>
 */
function booklet_get_booking( $post_id ) {
	$data = array();
	foreach ( array_keys( booklet_fields() ) as $key ) {
		$data[ $key ] = (string) get_post_meta( $post_id, '_booklate_rest_' . $key, true );
	}
	return $data;
}

/**
 * Show a saved date in the site's date format. Dates saved by versions before
 * 1.2.0 (for example 12/24/2025) are shown as they were entered.
 *
 * @param string $value Saved date.
 * @return string
 */
function booklet_format_date( $value ) {
	$date = DateTime::createFromFormat( '!Y-m-d', $value, wp_timezone() );
	if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
		return $value;
	}
	return wp_date( get_option( 'date_format' ), $date->getTimestamp() );
}

/**
 * Show a saved time in the site's time format. Older free-text times are
 * shown as they were entered.
 *
 * @param string $value Saved time.
 * @return string
 */
function booklet_format_time( $value ) {
	$time = DateTime::createFromFormat( '!H:i', $value, wp_timezone() );
	if ( ! $time || $time->format( 'H:i' ) !== $value ) {
		return $value;
	}
	return wp_date( get_option( 'time_format' ), $time->getTimestamp() );
}

/**
 * Whether a value is a valid date in Y-m-d format.
 *
 * @param string $value Value.
 * @return bool
 */
function booklet_is_date( $value ) {
	$date = DateTime::createFromFormat( '!Y-m-d', $value );
	return $date && $date->format( 'Y-m-d' ) === $value;
}

/**
 * Whether a value is a valid time in H:i format.
 *
 * @param string $value Value.
 * @return bool
 */
function booklet_is_time( $value ) {
	return (bool) preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value );
}

/**
 * Bookings may hold personal data, so only users who can edit other people's
 * posts (Editors and Administrators by default) can see and manage them.
 *
 * @param array $allcaps The user's capabilities.
 * @return array
 */
function booklet_grant_caps( $allcaps ) {
	if ( ! empty( $allcaps['edit_others_posts'] ) ) {
		foreach ( array( 'edit', 'edit_others', 'edit_published', 'edit_private', 'publish', 'read_private', 'delete', 'delete_others', 'delete_published', 'delete_private' ) as $cap ) {
			$allcaps[ $cap . '_booklet_bookings' ] = true;
		}
	}
	return $allcaps;
}
add_filter( 'user_has_cap', 'booklet_grant_caps' );
