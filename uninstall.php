<?php
/**
 * Remove the settings when the plugin is deleted.
 *
 * Bookings are kept: they are your records and may be needed later. Delete them
 * under Bookings before deleting the plugin if you no longer need them.
 *
 * @package Booklet
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'booklet_option_name' );
