<?php
/**
 * Emails: a notice to you for each new booking request, and a confirmation to
 * the guest when you approve the booking.
 *
 * @package Booklet
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mail headers with the "From" address from the settings, if one is set.
 *
 * @param string $reply_to Optional Reply-To address.
 * @return string[]
 */
function booklet_mail_headers( $reply_to = '' ) {
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	$from    = booklet_settings()['from_email'];
	if ( is_email( $from ) ) {
		$name      = str_replace( array( '"', "\r", "\n" ), '', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$headers[] = sprintf( 'From: "%s" <%s>', $name, $from );
	}
	if ( is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	return $headers;
}

/**
 * The booking details as plain text lines.
 *
 * @param array $booking Booking details.
 * @return string
 */
function booklet_booking_summary( $booking ) {
	$lines = array();
	foreach ( booklet_fields() as $key => $field ) {
		if ( ! isset( $booking[ $key ] ) || '' === $booking[ $key ] ) {
			continue;
		}
		$value = $booking[ $key ];
		if ( 'date' === $key ) {
			$value = booklet_format_date( $value );
		} elseif ( 'time' === $key ) {
			$value = booklet_format_time( $value );
		}
		$lines[] = $field['label'] . ': ' . $value;
	}
	return implode( "\n", $lines );
}

/**
 * Tell the site owner about a new booking request.
 *
 * @param int   $post_id Booking ID.
 * @param array $booking Booking details.
 */
function booklet_notify_admin( $post_id, $booking ) {
	$to = booklet_settings()['notify_email'];
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}
	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

	/* translators: 1: guest name, 2: site name. */
	$subject = sprintf( __( 'New booking request from %1$s – %2$s', 'booklet-booking-system' ), $booking['name'], $site );
	$message = __( 'You have a new booking request:', 'booklet-booking-system' ) . "\n\n"
		. booklet_booking_summary( $booking ) . "\n\n"
		. __( 'To confirm it, open the booking and click “Approve”. The guest will then get a confirmation email.', 'booklet-booking-system' ) . "\n"
		. admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ) . "\n";

	wp_mail( $to, $subject, $message, booklet_mail_headers( $booking['email'] ) );
}
add_action( 'booklet_booking_received', 'booklet_notify_admin', 10, 2 );

/**
 * Email the guest when a booking is approved (published) for the first time.
 *
 * Runs on wp_after_insert_post so details changed in the same save are used.
 *
 * @param int          $post_id     Booking ID.
 * @param WP_Post      $post        Booking.
 * @param bool         $update      Whether this is an update.
 * @param WP_Post|null $post_before Booking before the save.
 */
function booklet_send_confirmation( $post_id, $post, $update, $post_before ) {
	if ( BOOKLET_POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
		return;
	}
	if ( $post_before && 'publish' === $post_before->post_status ) {
		return;
	}

	$booking = booklet_get_booking( $post_id );
	if ( ! is_email( $booking['email'] ) ) {
		update_post_meta( $post_id, '_booklet_confirmation', 'no-email' );
		return;
	}

	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

	/* translators: %s: site name. */
	$subject = sprintf( __( 'Your booking at %s is confirmed', 'booklet-booking-system' ), $site );
	/* translators: %s: guest name. */
	$message = sprintf( __( 'Hello %s,', 'booklet-booking-system' ), $booking['name'] ) . "\n\n"
		. __( 'Your booking is confirmed:', 'booklet-booking-system' ) . "\n\n"
		. booklet_booking_summary( $booking ) . "\n\n"
		. __( 'Thank you, we look forward to seeing you.', 'booklet-booking-system' ) . "\n"
		. $site . "\n";

	$sent = wp_mail( $booking['email'], $subject, $message, booklet_mail_headers() );
	update_post_meta( $post_id, '_booklet_confirmation', $sent ? 'sent' : 'failed' );
}
add_action( 'wp_after_insert_post', 'booklet_send_confirmation', 10, 4 );
