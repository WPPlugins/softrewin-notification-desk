<?php
defined( 'ABSPATH' ) || exit;

function softrewin_notification_desk_legacy_active() {
	$previous_plugins = array(
		'site-alert-desk/site-alert-desk.php',
		'softrewin-update-emails/softrewin-update-emails.php',
	);
	$active_plugins   = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$active_plugins = array_merge( $active_plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	return (bool) array_intersect( $previous_plugins, $active_plugins );
}

function softrewin_notification_desk_activate() {
	if ( softrewin_notification_desk_legacy_active() ) {
		wp_die( esc_html__( 'Deactivate the previous notification plugin before activating this version.', 'softrewin-notification-desk' ), '', array( 'response' => 409, 'back_link' => true ) );
	}

	if ( get_option( 'softrewin_notification_desk_migrated', false ) ) {
		return;
	}

	// Use one source for both subscriptions and their original VAPID key.
	// An empty Site Alert Desk option must not revive an older setting.
	$previous_prefix = get_option( 'site_alert_desk_migrated', false ) ? 'site_alert_desk_' : 'softrewin_';
	$settings        = array( 'email_notifications', 'push_delivery', 'push_devices', 'push_vapid', 'push_icon_attachment' );

	foreach ( $settings as $setting ) {
		$value   = get_option( $previous_prefix . $setting, null );
		$current = 'softrewin_notification_desk_' . $setting;
		if ( null !== $value && ! add_option( $current, $value, '', false ) && null === get_option( $current, null ) ) {
			wp_die( esc_html__( 'The action could not be completed. Check permission or try again.', 'softrewin-notification-desk' ), '', array( 'response' => 500, 'back_link' => true ) );
		}
	}
	add_option( 'softrewin_notification_desk_migrated', true, '', false );
}
