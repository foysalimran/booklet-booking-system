<?php
/**
 * Plugin Name:       Booklet – Restaurant Table Booking Form
 * Plugin URI:        https://wordpress.org/plugins/booklet-booking-system/
 * Description:       A simple table booking form for restaurants and cafés. Guests send a request, you approve it, and they get a confirmation email.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            ThemeAtelier
 * Author URI:        https://themeatelier.net/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       booklet-booking-system
 * Domain Path:       /languages
 *
 * @package Booklet
 */

defined( 'ABSPATH' ) || exit;

define( 'BOOKLET_VERSION', '1.2.0' );
define( 'BOOKLET_FILE', __FILE__ );
define( 'BOOKLET_URL', plugin_dir_url( __FILE__ ) );

// Names kept from earlier versions so existing bookings and settings keep working.
define( 'BOOKLET_POST_TYPE', 'restaurant-booking' );
define( 'BOOKLET_OPTION', 'booklet_option_name' );

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/post-type.php';
require_once __DIR__ . '/includes/form.php';
require_once __DIR__ . '/includes/mail.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
	require_once __DIR__ . '/includes/settings.php';
}
