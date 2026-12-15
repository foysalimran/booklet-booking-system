<?php
/**
 * Bookings → Settings.
 *
 * @package Booklet
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings screen.
 */
class Booklet_Settings {

	// Kept from earlier versions.
	const PAGE  = 'booklet-setting-admin';
	const GROUP = 'booklet_option_group';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BOOKLET_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'edit.php?post_type=' . BOOKLET_POST_TYPE . '&page=' . self::PAGE );
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'booklet-booking-system' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . BOOKLET_POST_TYPE ) ) . '">' . esc_html__( 'Bookings', 'booklet-booking-system' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Menu item under Bookings.
	 */
	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . BOOKLET_POST_TYPE,
			__( 'Booklet Settings', 'booklet-booking-system' ),
			__( 'Settings', 'booklet-booking-system' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Register the setting and its fields.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			BOOKLET_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);

		add_settings_section( 'booklet_form', __( 'Booking form', 'booklet-booking-system' ), '__return_false', self::PAGE );
		add_settings_field(
			'booklet_form_title',
			__( 'Form title', 'booklet-booking-system' ),
			array( __CLASS__, 'field_text' ),
			self::PAGE,
			'booklet_form',
			array(
				'label_for'   => 'booklet_form_title',
				'placeholder' => __( 'Restaurant Booking Form', 'booklet-booking-system' ),
			)
		);
		add_settings_field(
			'booklet_form_subtitle',
			__( 'Form subtitle', 'booklet-booking-system' ),
			array( __CLASS__, 'field_text' ),
			self::PAGE,
			'booklet_form',
			array(
				'label_for'   => 'booklet_form_subtitle',
				'placeholder' => __( 'Optional, for example your opening hours', 'booklet-booking-system' ),
			)
		);

		add_settings_section( 'booklet_email', __( 'Emails', 'booklet-booking-system' ), array( __CLASS__, 'email_section' ), self::PAGE );
		add_settings_field(
			'booklet_notify_email',
			__( 'Send new booking requests to', 'booklet-booking-system' ),
			array( __CLASS__, 'field_email' ),
			self::PAGE,
			'booklet_email',
			array(
				'label_for'   => 'booklet_notify_email',
				'placeholder' => get_option( 'admin_email' ),
				'description' => __( 'Leave empty to use the site’s admin email address.', 'booklet-booking-system' ),
			)
		);
		add_settings_field(
			'booklet_from_email',
			__( 'Send emails from', 'booklet-booking-system' ),
			array( __CLASS__, 'field_email' ),
			self::PAGE,
			'booklet_email',
			array(
				'label_for'   => 'booklet_from_email',
				'placeholder' => 'bookings@' . wp_parse_url( home_url(), PHP_URL_HOST ),
				'description' => __( 'Use an address at your own domain, or leave empty to use the WordPress default. Addresses at other domains (such as Gmail) often end up in spam.', 'booklet-booking-system' ),
			)
		);
	}

	/**
	 * Sanitize the settings.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? wp_unslash( $input ) : array();
		$clean = array();

		foreach ( array( 'booklet_form_title', 'booklet_form_subtitle' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
		}

		$labels = array(
			'booklet_notify_email' => __( 'Send new booking requests to', 'booklet-booking-system' ),
			'booklet_from_email'   => __( 'Send emails from', 'booklet-booking-system' ),
		);
		foreach ( $labels as $key => $label ) {
			$value = isset( $input[ $key ] ) ? trim( sanitize_text_field( $input[ $key ] ) ) : '';
			if ( '' !== $value && ! is_email( $value ) ) {
				/* translators: %s: setting name. */
				add_settings_error( BOOKLET_OPTION, $key, sprintf( __( '“%s” is not a valid email address, so it was not saved.', 'booklet-booking-system' ), $label ) );
				$value = '';
			}
			$clean[ $key ] = sanitize_email( $value );
		}
		return $clean;
	}

	/**
	 * Intro of the email section.
	 */
	public static function email_section() {
		echo '<p>' . esc_html__( 'You get an email for each new booking request. When you approve a booking, the guest gets a confirmation email.', 'booklet-booking-system' ) . '</p>';
	}

	/**
	 * Text field.
	 *
	 * @param array $args Field arguments.
	 */
	public static function field_text( $args ) {
		$key      = $args['label_for'];
		$settings = get_option( BOOKLET_OPTION, array() );
		$value    = is_array( $settings ) && isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		printf(
			'<input type="text" class="regular-text" id="%1$s" name="%2$s[%1$s]" value="%3$s" placeholder="%4$s" />',
			esc_attr( $key ),
			esc_attr( BOOKLET_OPTION ),
			esc_attr( $value ),
			esc_attr( $args['placeholder'] )
		);
	}

	/**
	 * Email field.
	 *
	 * @param array $args Field arguments.
	 */
	public static function field_email( $args ) {
		$key      = $args['label_for'];
		$settings = get_option( BOOKLET_OPTION, array() );
		$value    = is_array( $settings ) && isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		printf(
			'<input type="email" class="regular-text" id="%1$s" name="%2$s[%1$s]" value="%3$s" placeholder="%4$s" />',
			esc_attr( $key ),
			esc_attr( BOOKLET_OPTION ),
			esc_attr( $value ),
			esc_attr( $args['placeholder'] )
		);
		echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
	}

	/**
	 * Page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Booklet Settings', 'booklet-booking-system' ); ?></h1>
			<?php settings_errors(); ?>
			<div class="card">
				<h2><?php esc_html_e( 'Show the booking form', 'booklet-booking-system' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: shortcode. */
						esc_html__( 'Add this shortcode to any page or post (in the block editor, use a Shortcode block): %s', 'booklet-booking-system' ),
						'<code>[booklet-form]</code>'
					);
					?>
				</p>
				<p>
					<?php
					printf(
						/* translators: %s: link to the bookings list. */
						esc_html__( 'Booking requests appear under %s. Open one and click “Approve” to confirm it.', 'booklet-booking-system' ),
						'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . BOOKLET_POST_TYPE ) ) . '">' . esc_html__( 'Bookings', 'booklet-booking-system' ) . '</a>'
					);
					?>
				</p>
			</div>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}

Booklet_Settings::init();
