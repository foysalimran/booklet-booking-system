<?php
/**
 * The [booklet-form] shortcode and form handling.
 *
 * @package Booklet
 */

defined( 'ABSPATH' ) || exit;

/**
 * Errors and entered values of a submission that failed, so the form can be
 * shown again with the guest's input kept.
 *
 * @param array|null $set New state.
 * @return array{errors:array,values:array}
 */
function booklet_form_state( $set = null ) {
	static $state = array(
		'errors' => array(),
		'values' => array(),
	);
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

/**
 * Handle a submitted booking before the page is shown.
 *
 * On success the guest is redirected back to the page with ?booklet=sent, so
 * refreshing the page does not send the booking twice.
 */
function booklet_handle_submission() {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST['booklet_submit'] ) ) {
		return;
	}

	$nonce_ok = isset( $_POST['booklet_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['booklet_nonce'] ) ), 'booklet_booking' );
	$raw      = isset( $_POST['booklet'] ) && is_array( $_POST['booklet'] ) ? wp_unslash( $_POST['booklet'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.

	$fields = booklet_fields();
	$values = array();
	foreach ( $fields as $key => $field ) {
		$value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
		switch ( $field['type'] ) {
			case 'email':
				$values[ $key ] = sanitize_email( $value );
				break;
			case 'number':
				$values[ $key ] = '' === trim( $value ) ? '' : (string) absint( $value );
				break;
			default:
				$values[ $key ] = sanitize_text_field( $value );
		}
	}

	$errors = array();
	if ( ! $nonce_ok ) {
		$errors[] = __( 'The form had expired. Please check your details and send it again.', 'booklet-booking-system' );
	}
	foreach ( $fields as $key => $field ) {
		if ( $field['required'] && '' === $values[ $key ] ) {
			/* translators: %s: field name, such as "Phone". */
			$errors[ $key ] = sprintf( __( 'Please fill in: %s.', 'booklet-booking-system' ), $field['label'] );
		}
	}

	$today = current_time( 'Y-m-d' );
	if ( '' !== $values['date'] && ! isset( $errors['date'] ) ) {
		if ( ! booklet_is_date( $values['date'] ) ) {
			$errors['date'] = __( 'Please choose a valid date.', 'booklet-booking-system' );
		} elseif ( $values['date'] < $today ) {
			$errors['date'] = __( 'Please choose a date that is not in the past.', 'booklet-booking-system' );
		}
	}
	if ( '' !== $values['time'] && ! isset( $errors['time'] ) ) {
		if ( ! booklet_is_time( $values['time'] ) ) {
			$errors['time'] = __( 'Please choose a valid time.', 'booklet-booking-system' );
		} elseif ( $values['date'] === $today && $values['time'] < current_time( 'H:i' ) ) {
			$errors['time'] = __( 'Please choose a time that is not in the past.', 'booklet-booking-system' );
		}
	}
	if ( '' !== $values['persion'] && ! isset( $errors['persion'] ) && ( (int) $values['persion'] < 1 || (int) $values['persion'] > 1000 ) ) {
		$errors['persion'] = __( 'Please enter the number of guests.', 'booklet-booking-system' );
	}
	$raw_email = isset( $raw['email'] ) && is_scalar( $raw['email'] ) ? trim( (string) $raw['email'] ) : '';
	if ( '' !== $raw_email && ! is_email( $values['email'] ) ) {
		$errors['email'] = __( 'Please enter a valid email address.', 'booklet-booking-system' );
		$values['email'] = sanitize_text_field( $raw_email );
	}

	if ( $errors ) {
		booklet_form_state(
			array(
				'errors' => $errors,
				'values' => $values,
			)
		);
		return;
	}

	// Spam bots fill in every field, including this one people cannot see.
	$is_bot = ! empty( $_POST['booklet_website'] );

	if ( ! $is_bot ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => BOOKLET_POST_TYPE,
				'post_status' => 'pending',
				'post_title'  => $values['name'],
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			booklet_form_state(
				array(
					'errors' => array( __( 'Sorry, your booking could not be saved. Please try again.', 'booklet-booking-system' ) ),
					'values' => $values,
				)
			);
			return;
		}

		foreach ( $values as $key => $value ) {
			update_post_meta( $post_id, '_booklate_rest_' . $key, $value );
		}

		/**
		 * Fires after a guest sends a booking request.
		 *
		 * @param int   $post_id Booking ID.
		 * @param array $values  Booking details.
		 */
		do_action( 'booklet_booking_received', $post_id, $values );
	}

	wp_safe_redirect( add_query_arg( 'booklet', 'sent', booklet_current_url() ) . '#booklet-form' );
	exit;
}
add_action( 'template_redirect', 'booklet_handle_submission' );

/**
 * The address of the current page without ?booklet=.
 *
 * @return string
 */
function booklet_current_url() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$home = wp_parse_url( home_url() );
	$host = ( isset( $home['host'] ) ? $home['host'] : '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	$url  = set_url_scheme( 'http://' . $host . $uri );
	$url = remove_query_arg( 'booklet', $url );
	return wp_validate_redirect( $url, home_url( '/' ) );
}

/**
 * Register the stylesheet, and load it early on pages that use the shortcode.
 */
function booklet_enqueue_assets() {
	wp_register_style( 'booklet', BOOKLET_URL . 'assets/css/booklet.css', array(), BOOKLET_VERSION );

	$post = get_post();
	if ( is_singular() && $post && has_shortcode( $post->post_content, 'booklet-form' ) ) {
		wp_enqueue_style( 'booklet' );
	}
}
add_action( 'wp_enqueue_scripts', 'booklet_enqueue_assets' );

/**
 * The [booklet-form] shortcode.
 *
 * @return string
 */
function booklet_form_shortcode() {
	// Also covers widgets, page builders and template parts.
	wp_enqueue_style( 'booklet' );

	$settings = booklet_settings();
	$title    = '' !== $settings['title'] ? $settings['title'] : __( 'Restaurant Booking Form', 'booklet-booking-system' );
	$state    = booklet_form_state();
	$errors   = $state['errors'];
	$values   = $state['values'];
	$sent     = ! $errors && isset( $_GET['booklet'] ) && 'sent' === $_GET['booklet']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message.

	ob_start();
	?>
	<div class="booklet-form" id="booklet-form">
		<div class="booklet-form__header">
			<h2 class="booklet-form__title"><?php echo esc_html( $title ); ?></h2>
			<?php if ( '' !== $settings['subtitle'] ) : ?>
				<p class="booklet-form__subtitle"><?php echo esc_html( $settings['subtitle'] ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $sent ) : ?>
			<div class="booklet-form__notice booklet-form__notice--success" role="status">
				<p><?php esc_html_e( 'Thank you! Your booking request has been sent. We will email you when it is confirmed.', 'booklet-booking-system' ); ?></p>
			</div>
		<?php else : ?>
			<?php if ( $errors ) : ?>
				<div class="booklet-form__notice booklet-form__notice--error" role="alert">
					<p><?php esc_html_e( 'Your booking was not sent yet:', 'booklet-booking-system' ); ?></p>
					<ul>
						<?php foreach ( $errors as $error ) : ?>
							<li><?php echo esc_html( $error ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<form class="booklet-form__form" method="post" action="#booklet-form">
				<?php wp_nonce_field( 'booklet_booking', 'booklet_nonce', false ); ?>
				<div class="booklet-form__fields">
					<?php
					foreach ( booklet_fields() as $key => $field ) {
						$id    = 'booklet-' . $key;
						$value = isset( $values[ $key ] ) ? $values[ $key ] : '';
						$attrs = array(
							'type'  => $field['type'],
							'id'    => $id,
							'name'  => 'booklet[' . $key . ']',
							'value' => $value,
						);
						if ( $field['required'] ) {
							$attrs['required'] = 'required';
						}
						if ( isset( $errors[ $key ] ) ) {
							$attrs['aria-invalid'] = 'true';
						}
						switch ( $key ) {
							case 'date':
								$attrs['min'] = current_time( 'Y-m-d' );
								break;
							case 'persion':
								$attrs['min']       = '1';
								$attrs['max']       = '1000';
								$attrs['inputmode'] = 'numeric';
								break;
							case 'name':
								$attrs['autocomplete'] = 'name';
								break;
							case 'email':
								$attrs['autocomplete'] = 'email';
								break;
							case 'phone':
								$attrs['autocomplete'] = 'tel';
								break;
							case 'address':
								$attrs['autocomplete'] = 'street-address';
								break;
						}

						echo '<p class="booklet-form__field booklet-form__field--' . esc_attr( $key ) . '">';
						echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] );
						if ( ! $field['required'] ) {
							echo ' <span class="booklet-form__optional">' . esc_html__( '(optional)', 'booklet-booking-system' ) . '</span>';
						}
						echo '</label>';
						echo '<input';
						foreach ( $attrs as $attr => $attr_value ) {
							echo ' ' . esc_attr( $attr ) . '="' . esc_attr( $attr_value ) . '"';
						}
						echo ' />';
						echo '</p>';
					}
					?>
				</div>
				<p class="booklet-form__hp" aria-hidden="true">
					<label for="booklet-website"><?php esc_html_e( 'Leave this field empty', 'booklet-booking-system' ); ?></label>
					<input type="text" id="booklet-website" name="booklet_website" value="" tabindex="-1" autocomplete="off" />
				</p>
				<p class="booklet-form__actions">
					<button type="submit" name="booklet_submit" value="1" class="booklet-form__button wp-element-button"><?php esc_html_e( 'Send booking request', 'booklet-booking-system' ); ?></button>
				</p>
			</form>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'booklet-form', 'booklet_form_shortcode' );
