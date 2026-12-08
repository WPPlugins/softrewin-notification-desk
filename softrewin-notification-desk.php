<?php
/**
 * Plugin Name: Softrewin Notification Desk
 * Description: Manage WordPress email and push notifications from a single settings screen.
 * Version: 1.6.1
 * Requires at least: 6.2
 * Requires PHP: 8.2
 * Author: Softrewin
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: softrewin-notification-desk
 */

defined( 'ABSPATH' ) || exit;

define( 'SOFTREWIN_NOTIFICATION_DESK_FILE', __FILE__ );
define( 'SOFTREWIN_NOTIFICATION_DESK_VERSION', '1.6.1' );

require_once __DIR__ . '/migration.php';

register_activation_hook( __FILE__, 'softrewin_notification_desk_activate' );

// Both packages use the same settings URL and Web Push routes. Load only one.
if ( ! softrewin_notification_desk_legacy_active() ) {
	require_once __DIR__ . '/settings.php';
}
