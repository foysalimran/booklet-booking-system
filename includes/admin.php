<?php
/**
 * Bookings screens in the dashboard.
 *
 * @package Booklet
 */

defined( 'ABSPATH' ) || exit;

/**
 * Booking details box on the edit screen.
 */
function booklet_add_meta_box() {
	add_meta_box( 'restaurant_booking_info', __( 'Booking details', 'booklet-booking-system' ), 'booklet_render_meta_box', BOOKLET_POST_TYPE, 'normal', 'high' );
}
add_action( 'add_meta_boxes_' . BOOKLET_POST_TYPE, 'booklet_add_meta_box' );

/**
 * Input type for a value in the edit box. Dates and times saved by versions
 * before 1.2.0 were free text; they stay in a text box so they are not lost.
 *
 * @param string $key   Field key.
 * @param string $type  Preferred type.
 * @param string $value Saved value.
 * @return string
 */
function booklet_admin_input_type( $key, $type, $value ) {
	if ( '' === $value ) {
		return $type;
	}
	if ( 'date' === $type && ! booklet_is_date( $value ) ) {
		return 'text';
	}
	if ( 'time' === $type && ! booklet_is_time( $value ) ) {
		return 'text';
	}
	if ( 'number' === $type && ! ctype_digit( $value ) ) {
		return 'text';
	}
	if ( 'email' === $type && ! is_email( $value ) ) {
		return 'text';
	}
	return $type;
}

/**
 * Render the booking details box.
 *
 * @param WP_Post $post Booking.
 */
function booklet_render_meta_box( $post ) {
	wp_nonce_field( 'booklet_save_booking', 'booklet_meta_nonce' );
	$booking = booklet_get_booking( $post->ID );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( booklet_fields() as $key => $field ) {
		$id   = 'booklet-' . $key;
		$type = booklet_admin_input_type( $key, $field['type'], $booking[ $key ] );
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="booklet[%4$s]" value="%5$s" class="%6$s" %7$s/></td></tr>',
			esc_attr( $id ),
			esc_html( $field['label'] ),
			esc_attr( $type ),
			esc_attr( $key ),
			esc_attr( $booking[ $key ] ),
			esc_attr( 'number' === $type ? 'small-text' : 'regular-text' ),
			'number' === $type ? 'min="1"' : ''
		);
	}
	echo '</tbody></table>';

	if ( 'publish' !== $post->post_status ) {
		echo '<p class="description">' . esc_html__( 'Click “Approve” to confirm this booking. The guest will get a confirmation email.', 'booklet-booking-system' ) . '</p>';
	}
}

/**
 * Save the booking details.
 *
 * @param int $post_id Booking ID.
 */
function booklet_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['booklet_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['booklet_meta_nonce'] ) ), 'booklet_save_booking' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$raw = isset( $_POST['booklet'] ) && is_array( $_POST['booklet'] ) ? wp_unslash( $_POST['booklet'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.

	foreach ( booklet_fields() as $key => $field ) {
		if ( ! isset( $raw[ $key ] ) || ! is_scalar( $raw[ $key ] ) ) {
			continue;
		}
		$value = sanitize_text_field( (string) $raw[ $key ] );
		if ( 'email' === $field['type'] && is_email( $value ) ) {
			$value = sanitize_email( $value );
		}
		update_post_meta( $post_id, '_booklate_rest_' . $key, $value );
	}
}
add_action( 'save_post_' . BOOKLET_POST_TYPE, 'booklet_save_meta_box' );

/**
 * Give a booking without a title the guest's name.
 *
 * @param array $data    Post data.
 * @param array $postarr Submitted data.
 * @return array
 */
function booklet_default_title( $data, $postarr ) {
	if ( BOOKLET_POST_TYPE === $data['post_type'] && '' === trim( $data['post_title'] ) && isset( $postarr['booklet']['name'] ) && is_scalar( $postarr['booklet']['name'] ) ) {
		$data['post_title'] = sanitize_text_field( wp_unslash( (string) $postarr['booklet']['name'] ) );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'booklet_default_title', 10, 2 );

/**
 * Columns of the bookings list.
 *
 * @param array $columns Columns.
 * @return array
 */
function booklet_columns( $columns ) {
	return array(
		'cb'             => $columns['cb'],
		'title'          => __( 'Name', 'booklet-booking-system' ),
		'booklet_date'   => __( 'Booking date', 'booklet-booking-system' ),
		'booklet_guests' => __( 'Guests', 'booklet-booking-system' ),
		'booklet_phone'  => __( 'Phone', 'booklet-booking-system' ),
		'booklet_email'  => __( 'Email', 'booklet-booking-system' ),
		'booklet_status' => __( 'Status', 'booklet-booking-system' ),
		'date'           => __( 'Received', 'booklet-booking-system' ),
	);
}
add_filter( 'manage_' . BOOKLET_POST_TYPE . '_posts_columns', 'booklet_columns' );

/**
 * Column contents.
 *
 * @param string $column  Column.
 * @param int    $post_id Booking ID.
 */
function booklet_column_content( $column, $post_id ) {
	$booking = booklet_get_booking( $post_id );
	switch ( $column ) {
		case 'booklet_date':
			echo esc_html( trim( booklet_format_date( $booking['date'] ) . ' ' . booklet_format_time( $booking['time'] ) ) );
			if ( '' !== $booking['table'] ) {
				/* translators: %s: table. */
				echo '<br /><span class="description">' . esc_html( sprintf( __( 'Table: %s', 'booklet-booking-system' ), $booking['table'] ) ) . '</span>';
			}
			break;
		case 'booklet_guests':
			echo esc_html( $booking['persion'] );
			break;
		case 'booklet_phone':
			echo esc_html( $booking['phone'] );
			break;
		case 'booklet_email':
			if ( is_email( $booking['email'] ) ) {
				echo '<a href="' . esc_url( 'mailto:' . $booking['email'] ) . '">' . esc_html( $booking['email'] ) . '</a>';
			} else {
				echo esc_html( $booking['email'] );
			}
			break;
		case 'booklet_status':
			if ( 'publish' === get_post_status( $post_id ) ) {
				echo '<strong>' . esc_html__( 'Approved', 'booklet-booking-system' ) . '</strong>';
			} elseif ( 'trash' !== get_post_status( $post_id ) ) {
				echo esc_html__( 'Awaiting approval', 'booklet-booking-system' );
			}
			break;
	}
}
add_action( 'manage_' . BOOKLET_POST_TYPE . '_posts_custom_column', 'booklet_column_content', 10, 2 );

/**
 * On the booking edit screen, call the Publish button "Approve".
 */
function booklet_edit_screen_labels() {
	$screen = get_current_screen();
	if ( $screen && BOOKLET_POST_TYPE === $screen->post_type ) {
		add_filter( 'gettext', 'booklet_approve_label', 10, 3 );
	}
}
add_action( 'load-post.php', 'booklet_edit_screen_labels' );
add_action( 'load-post-new.php', 'booklet_edit_screen_labels' );

/**
 * Publish → Approve.
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $domain      Text domain.
 * @return string
 */
function booklet_approve_label( $translation, $text, $domain ) {
	if ( 'default' === $domain && 'Publish' === $text ) {
		return __( 'Approve', 'booklet-booking-system' );
	}
	return $translation;
}

/**
 * Messages after saving a booking.
 *
 * @param array $messages Messages.
 * @return array
 */
function booklet_updated_messages( $messages ) {
	$post     = get_post();
	$approved = __( 'Booking approved.', 'booklet-booking-system' );
	if ( $post ) {
		$result = get_post_meta( $post->ID, '_booklet_confirmation', true );
		if ( 'sent' === $result ) {
			$approved .= ' ' . __( 'A confirmation email was sent to the guest.', 'booklet-booking-system' );
		} elseif ( 'failed' === $result ) {
			$approved .= ' ' . __( 'The confirmation email could not be sent. Please check that your site can send email, or contact the guest yourself.', 'booklet-booking-system' );
		} elseif ( 'no-email' === $result ) {
			$approved .= ' ' . __( 'No confirmation email was sent because the booking has no valid email address.', 'booklet-booking-system' );
		}
	}

	$messages[ BOOKLET_POST_TYPE ] = array(
		0  => '',
		1  => __( 'Booking updated.', 'booklet-booking-system' ),
		4  => __( 'Booking updated.', 'booklet-booking-system' ),
		6  => $approved,
		7  => __( 'Booking saved.', 'booklet-booking-system' ),
		8  => __( 'Booking saved.', 'booklet-booking-system' ),
		10 => __( 'Booking saved.', 'booklet-booking-system' ),
	);
	return $messages;
}
add_filter( 'post_updated_messages', 'booklet_updated_messages' );

/**
 * Messages after bulk actions on bookings.
 *
 * @param array $messages Messages.
 * @param array $counts   Counts.
 * @return array
 */
function booklet_bulk_messages( $messages, $counts ) {
	$messages[ BOOKLET_POST_TYPE ] = array(
		/* translators: %s: number of bookings. */
		'updated'   => _n( '%s booking updated.', '%s bookings updated.', $counts['updated'], 'booklet-booking-system' ),
		/* translators: %s: number of bookings. */
		'locked'    => _n( '%s booking not updated, somebody is editing it.', '%s bookings not updated, somebody is editing them.', $counts['locked'], 'booklet-booking-system' ),
		/* translators: %s: number of bookings. */
		'deleted'   => _n( '%s booking permanently deleted.', '%s bookings permanently deleted.', $counts['deleted'], 'booklet-booking-system' ),
		/* translators: %s: number of bookings. */
		'trashed'   => _n( '%s booking moved to the Trash.', '%s bookings moved to the Trash.', $counts['trashed'], 'booklet-booking-system' ),
		/* translators: %s: number of bookings. */
		'untrashed' => _n( '%s booking restored from the Trash.', '%s bookings restored from the Trash.', $counts['untrashed'], 'booklet-booking-system' ),
	);
	return $messages;
}
add_filter( 'bulk_post_updated_messages', 'booklet_bulk_messages', 10, 2 );
