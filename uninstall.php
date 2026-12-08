<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'softrewin_notification_desk_email_notifications' );
delete_option( 'softrewin_notification_desk_push_delivery' );
delete_option( 'softrewin_notification_desk_push_devices' );
delete_option( 'softrewin_notification_desk_push_vapid' );
delete_option( 'softrewin_notification_desk_push_icon_attachment' );
delete_option( 'softrewin_notification_desk_migrated' );
