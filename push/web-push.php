<?php
defined( 'ABSPATH' ) || exit;

const SOFTREWIN_NOTIFICATION_DESK_PUSH_OPTION = 'softrewin_notification_desk_push_delivery';
const SOFTREWIN_NOTIFICATION_DESK_PUSH_DEVICES = 'softrewin_notification_desk_push_devices';
const SOFTREWIN_NOTIFICATION_DESK_PUSH_KEYS = 'softrewin_notification_desk_push_vapid';

function softrewin_notification_desk_push_ready() {
	return PHP_VERSION_ID >= 80200 && extension_loaded( 'curl' )
		&& extension_loaded( 'mbstring' ) && extension_loaded( 'openssl' )
		&& is_readable( __DIR__ . '/vendor/autoload.php' );
}

function softrewin_notification_desk_push_config( $allow_key_creation = true ) {
	if ( ! softrewin_notification_desk_push_ready() || ( $allow_key_creation && ! is_ssl() ) ) {
		return array();
	}

	try {
		require_once __DIR__ . '/vendor/autoload.php';
		$keys = get_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_KEYS, array() );
		if ( empty( $keys ) && $allow_key_creation ) {
			add_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_KEYS, \SoftrewinNotificationDeskVendor\Minishlink\WebPush\VAPID::createVapidKeys(), '', false );
			$keys = get_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_KEYS, array() );
		}
		return $keys;
	} catch ( \Throwable $error ) {
		return array();
	}
}

/** Permit browser push services only. Redirects are disabled in the sender. */
function softrewin_notification_desk_push_endpoint_valid( $endpoint ) {
	if ( ! is_string( $endpoint ) || strlen( $endpoint ) > 4096 || preg_match( '/[\x00-\x20\\\\]/', $endpoint ) ) {
		return false;
	}

	$parts = wp_parse_url( $endpoint );
	if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' )
		|| isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] )
		|| isset( $parts['fragment'] ) || empty( $parts['path'] ) ) {
		return false;
	}
	$host = strtolower( $parts['host'] ?? '' );

	return in_array( $host, array( 'fcm.googleapis.com', 'updates.push.services.mozilla.com', 'web.push.apple.com' ), true )
		|| preg_match( '/^[a-z0-9-]+\.push\.apple\.com$/D', $host );
}

function softrewin_notification_desk_push_decode_key( $key ) {
	if ( ! is_string( $key ) || ! preg_match( '/^[A-Za-z0-9_-]{20,100}={0,2}$/D', $key ) ) {
		return false;
	}
	return base64_decode( strtr( $key, '-_', '+/' ), true );
}

function softrewin_notification_desk_push_subscription( $value ) {
	if ( ! is_array( $value ) || ! softrewin_notification_desk_push_endpoint_valid( $value['endpoint'] ?? null )
		|| ! is_array( $value['keys'] ?? null ) ) {
		return null;
	}
	$public = softrewin_notification_desk_push_decode_key( $value['keys']['p256dh'] ?? null );
	$auth = softrewin_notification_desk_push_decode_key( $value['keys']['auth'] ?? null );
	if ( false === $public || 65 !== strlen( $public ) || "\x04" !== $public[0]
		|| false === $auth || 16 !== strlen( $auth ) ) {
		return null;
	}
	return array( 'endpoint' => $value['endpoint'], 'contentEncoding' => 'aes128gcm', 'keys' => array(
		'p256dh' => $value['keys']['p256dh'],
		'auth'   => $value['keys']['auth'],
	) );
}

function softrewin_notification_desk_push_devices() {
	$devices = get_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_DEVICES, array() );
	return is_array( $devices ) ? $devices : array();
}

function softrewin_notification_desk_push_mode() {
	$mode = get_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_OPTION, 'email' );
	return in_array( $mode, array( 'email', 'both', 'push' ), true ) ? $mode : 'email';
}

function softrewin_notification_desk_push_page_url() {
	return admin_url( 'options-general.php?page=softrewin-email-notifications' );
}

function softrewin_notification_desk_push_status( $user_id ) {
	$keys = softrewin_notification_desk_push_config();
	$devices = softrewin_notification_desk_push_devices();
	$owned = array();
	foreach ( $devices as $id => $device ) {
		if ( $user_id === ( $device['user'] ?? 0 ) ) {
			$owned[] = array( 'id' => $id, 'name' => $device['name'] );
		}
	}
	return array(
		'available' => ! empty( $keys['publicKey'] ),
		'publicKey' => $keys['publicKey'] ?? '',
		'channel'   => softrewin_notification_desk_push_mode(),
		'devices'   => $owned,
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'softrewin-email/v1', '/push', array(
		'methods'             => array( 'GET', 'POST' ),
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => 'softrewin_notification_desk_push_rest',
	) );
} );

function softrewin_notification_desk_push_device_label( $label ) {
	return is_string( $label ) ? wp_html_excerpt( sanitize_text_field( $label ), 50, '' ) : '';
}

function softrewin_notification_desk_push_rest( $request ) {
	$user = get_current_user_id();
	if ( 'GET' === $request->get_method() ) {
		$response = rest_ensure_response( softrewin_notification_desk_push_status( $user ) );
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	$data = $request->get_json_params();
	if ( ! is_array( $data ) || ! is_string( $data['action'] ?? null ) ) {
		return new WP_Error( 'invalid_action', '', array( 'status' => 400 ) );
	}
	$action = $data['action'];
	$devices = softrewin_notification_desk_push_devices();
	$id = is_string( $data['id'] ?? null ) ? $data['id'] : '';
	$owned = $user === ( $devices[ $id ]['user'] ?? 0 );

	switch ( $action ) {
		case 'subscribe':
			$subscription = softrewin_notification_desk_push_subscription( $data['subscription'] ?? null );
			if ( ! $subscription || empty( softrewin_notification_desk_push_config() ) ) {
				return new WP_Error( 'invalid_subscription', '', array( 'status' => 400 ) );
			}
			$id = hash( 'sha256', $subscription['endpoint'] );
			if ( ( isset( $devices[ $id ] ) && $user !== $devices[ $id ]['user'] )
				|| ( ! isset( $devices[ $id ] ) && count( $devices ) >= 8 ) ) {
				return new WP_Error( 'device_limit', '', array( 'status' => 409 ) );
			}
			$name = softrewin_notification_desk_push_device_label( $data['name'] ?? null );
			$devices[ $id ] = array(
				'user' => $user,
				'name' => '' !== $name ? $name : __( 'This device', 'softrewin-notification-desk' ),
				'subscription' => $subscription,
			);
			update_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_DEVICES, $devices, false );
			break;
		case 'rename':
			if ( ! $owned ) {
				return new WP_Error( 'device_missing', '', array( 'status' => 404 ) );
			}
			$name = softrewin_notification_desk_push_device_label( $data['name'] ?? null );
			if ( '' === $name ) {
				return new WP_Error( 'invalid_device_name', '', array( 'status' => 400 ) );
			}
			$devices[ $id ]['name'] = $name;
			update_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_DEVICES, $devices, false );
			break;
		case 'unsubscribe':
			if ( $owned ) {
				unset( $devices[ $id ] );
				update_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_DEVICES, $devices, false );
			}
			break;
		case 'test':
			if ( ! $owned ) {
				return new WP_Error( 'device_missing', '', array( 'status' => 404 ) );
			}
			$rate_key = 'softrewin_notification_desk_push_test_' . $user;
			if ( get_transient( $rate_key ) ) {
				return new WP_Error( 'test_rate_limit', '', array( 'status' => 429 ) );
			}
			set_transient( $rate_key, 1, 10 );
			if ( ! softrewin_notification_desk_push_send( array( $id => $devices[ $id ] ), 'test' ) ) {
				return new WP_Error( 'push_failed', '', array( 'status' => 503 ) );
			}
			break;
		case 'channel':
			$channel = $data['channel'] ?? null;
			if ( ! in_array( $channel, array( 'email', 'both', 'push' ), true ) || ( 'email' !== $channel && empty( $devices ) ) ) {
				return new WP_Error( 'invalid_channel', '', array( 'status' => 400 ) );
			}
			update_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_OPTION, $channel, false );
			break;
		default:
			return new WP_Error( 'invalid_action', '', array( 'status' => 400 ) );
	}

	$response = rest_ensure_response( softrewin_notification_desk_push_status( $user ) );
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

function softrewin_notification_desk_push_message( $kind ) {
	$messages = array(
		'plugins' => __( 'A plugin update needs attention.', 'softrewin-notification-desk' ),
		'themes'  => __( 'A theme update needs attention.', 'softrewin-notification-desk' ),
		'core'    => __( 'A WordPress update needs attention.', 'softrewin-notification-desk' ),
		'test'    => __( 'This device can receive WordPress notifications.', 'softrewin-notification-desk' ),
	);
	return $messages[ $kind ];
}

function softrewin_notification_desk_push_send( $devices, $kind ) {
	$keys = softrewin_notification_desk_push_config( false );
	if ( empty( $devices ) || empty( $keys['privateKey'] ) ) {
		return false;
	}

	$url = softrewin_notification_desk_push_page_url();
	$accepted = false;
	$expired = array();
	try {
		require_once __DIR__ . '/class-softrewin-notification-desk-http-client.php';
		$factory = new \SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\HttpFactory();
		$sender = new \SoftrewinNotificationDeskVendor\Minishlink\WebPush\WebPush(
			array( 'VAPID' => array_merge( $keys, array( 'subject' => home_url( '/' ) ) ) ),
			array( 'TTL' => 3600, 'urgency' => 'normal', 'batchSize' => 8 ),
			new Softrewin_Notification_Desk_HTTP_Client(),
			$factory,
			$factory
		);

		foreach ( $devices as $id => $device ) {
			$owner = get_userdata( $device['user'] );
			$subscription = softrewin_notification_desk_push_subscription( $device['subscription'] ?? null );
			if ( ! $owner || ! user_can( $owner, 'manage_options' ) || ! $subscription ) {
				$expired[] = $id;
				continue;
			}
			$switched = switch_to_user_locale( $owner->ID );
			$payload = wp_json_encode( array(
				'title' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'body'  => softrewin_notification_desk_push_message( $kind ),
				'url'   => $url,
				'tag'   => 'softrewin-' . $kind,
			) );
			if ( $switched ) {
				restore_previous_locale();
			}
			$sender->queueNotification( \SoftrewinNotificationDeskVendor\Minishlink\WebPush\Subscription::create( $subscription ), $payload );
		}

		foreach ( $sender->flush() as $report ) {
			$status = $report->getResponse()?->getStatusCode() ?? 0;
			$accepted = $accepted || ( $report->isSuccess() && $status >= 200 && $status < 300 );
			if ( $report->isSubscriptionExpired() ) {
				$expired[] = hash( 'sha256', $report->getEndpoint() );
			}
		}
	} catch ( \Throwable $error ) {
		// Keep the native email on transport or dependency errors.
	}

	if ( $expired ) {
		$saved = softrewin_notification_desk_push_devices();
		foreach ( $expired as $id ) {
			unset( $saved[ $id ] );
		}
		update_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_DEVICES, $saved, false );
	}

	return $accepted;
}

function softrewin_notification_desk_push_route_failure( $send, $kind ) {
	if ( ! $send || 'email' === softrewin_notification_desk_push_mode() ) {
		return $send;
	}
	$accepted = softrewin_notification_desk_push_send( softrewin_notification_desk_push_devices(), $kind );
	return 'push' !== softrewin_notification_desk_push_mode() || ! $accepted;
}

function softrewin_notification_desk_push_asset_url( $name ) {
	return add_query_arg( 'action', 'softrewin_push_' . $name, admin_url( 'admin-ajax.php' ) );
}

function softrewin_notification_desk_push_app_names() {
	$site_name = trim( wp_strip_all_tags( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), true ) );
	if ( '' === $site_name ) {
		$site_name = 'WordPress';
	}
	return array(
		/* translators: %s: Website name. */
		'name'       => sprintf( __( '%s Notifications', 'softrewin-notification-desk' ), $site_name ),
		/* translators: %s: Website name. WP is the abbreviation for WordPress. */
		'short_name' => sprintf( __( '%s WP', 'softrewin-notification-desk' ), $site_name ),
	);
}

function softrewin_notification_desk_push_manifest() {
	header( 'Content-Type: application/manifest+json; charset=utf-8' );
	echo wp_json_encode( array_merge( softrewin_notification_desk_push_app_names(), array(
		'id'               => softrewin_notification_desk_push_page_url(),
		'start_url'        => softrewin_notification_desk_push_page_url() . '#push',
		'scope'            => admin_url(),
		'display'          => 'standalone',
		'background_color' => '#f0f0f1',
		'theme_color'      => '#142942',
		'icons' => softrewin_notification_desk_push_icons(),
	) ) );
	exit;
}

function softrewin_notification_desk_push_worker() {
	header( 'Content-Type: application/javascript; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
	$filesystem = new WP_Filesystem_Direct( null );
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static JavaScript shipped with this plugin; no request data.
	echo $filesystem->get_contents( __DIR__ . '/worker.js' );
	exit;
}

foreach ( array( 'manifest', 'worker' ) as $softrewin_asset ) {
	add_action( 'wp_ajax_softrewin_push_' . $softrewin_asset, 'softrewin_notification_desk_push_' . $softrewin_asset );
	add_action( 'wp_ajax_nopriv_softrewin_push_' . $softrewin_asset, 'softrewin_notification_desk_push_' . $softrewin_asset );
}

add_action( 'admin_head-settings_page_softrewin-email-notifications', function () {
	$names = softrewin_notification_desk_push_app_names();
	printf(
		'<link rel="manifest" href="%s"><link rel="apple-touch-icon" href="%s"><meta name="apple-mobile-web-app-title" content="%s">',
		esc_url( softrewin_notification_desk_push_asset_url( 'manifest' ) ),
		esc_url( softrewin_notification_desk_push_icons()[0]['src'] ),
		esc_attr( $names['short_name'] )
	);
} );

function softrewin_notification_desk_push_ui() {
	?>
	<section class="softrewin-email-card softrewin-email-panel softrewin-push" id="softrewin-panel-push"
		data-api="<?php echo esc_url( rest_url( 'softrewin-email/v1/push' ) ); ?>"
		data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"
		data-worker="<?php echo esc_url( softrewin_notification_desk_push_asset_url( 'worker' ) ); ?>"
		data-scope="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">
		<h2><?php esc_html_e( 'Phone notifications', 'softrewin-notification-desk' ); ?></h2>
		<div class="softrewin-email-tools">
			<p><?php esc_html_e( 'Receive alerts for enabled WordPress, plugin and theme update failures.', 'softrewin-notification-desk' ); ?></p>
			<p><?php esc_html_e( 'Enabling this device stores its push subscription on this site. When a push is sent, the browser push provider receives encrypted notification data.', 'softrewin-notification-desk' ); ?></p>
			<p class="softrewin-push-help"><?php esc_html_e( 'On iPhone or iPad, add this page to the Home Screen and open it from its icon before enabling notifications.', 'softrewin-notification-desk' ); ?></p>
			<fieldset disabled class="softrewin-push-controls">
				<div class="softrewin-push-device">
					<label for="softrewin-device-name"><?php esc_html_e( 'Device name', 'softrewin-notification-desk' ); ?></label>
					<input id="softrewin-device-name" type="text" maxlength="50" autocomplete="off">
					<button type="button" class="button button-primary" data-push="subscribe"><?php esc_html_e( 'Enable on this device', 'softrewin-notification-desk' ); ?></button>
					<button type="button" class="button" data-push="rename" hidden disabled><?php esc_html_e( 'Save device name', 'softrewin-notification-desk' ); ?></button>
					<button type="button" class="button" data-push="test" aria-describedby="softrewin-push-test-help" disabled><?php esc_html_e( 'Send test notification', 'softrewin-notification-desk' ); ?></button>
					<button type="button" class="button" data-push="unsubscribe" hidden><?php esc_html_e( 'Turn off on this device', 'softrewin-notification-desk' ); ?></button>
				</div>
				<div class="softrewin-push-delivery">
					<label for="softrewin-push-channel"><?php esc_html_e( 'Update failure alerts', 'softrewin-notification-desk' ); ?></label>
					<select id="softrewin-push-channel">
						<option value="email"><?php esc_html_e( 'Email', 'softrewin-notification-desk' ); ?></option>
						<option value="both"><?php esc_html_e( 'Email and push', 'softrewin-notification-desk' ); ?></option>
						<option value="push"><?php esc_html_e( 'Push with email fallback', 'softrewin-notification-desk' ); ?></option>
					</select>
					<button type="button" class="button" data-push="channel"><?php esc_html_e( 'Save delivery', 'softrewin-notification-desk' ); ?></button>
				</div>
			</fieldset>
			<p class="description" id="softrewin-push-test-help"><?php esc_html_e( 'Enable notifications on this device to send a test.', 'softrewin-notification-desk' ); ?></p>
			<p class="description"><?php esc_html_e( 'If no push service accepts a failure alert, WordPress can still send its usual email.', 'softrewin-notification-desk' ); ?></p>
			<p class="softrewin-push-status" role="status" aria-live="polite"></p>
			<ul class="softrewin-push-devices"></ul>
			<div hidden>
				<span data-push-text="loading"><?php esc_html_e( 'Checking this device…', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="ready"><?php esc_html_e( 'This device is ready to subscribe.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="active"><?php esc_html_e( 'Push is enabled on this device.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="unsupported"><?php esc_html_e( 'This browser context does not support Web Push.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="unavailable"><?php esc_html_e( 'Push is unavailable on this site.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="denied"><?php esc_html_e( 'Notification permission is blocked. Check the browser or device settings.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="test"><?php esc_html_e( 'The push service accepted the test. Check your device.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="saved"><?php esc_html_e( 'Delivery preference saved.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="error"><?php esc_html_e( 'The action could not be completed. Check permission or try again.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="this-device"><?php esc_html_e( 'This device', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="renamed"><?php esc_html_e( 'Device name saved.', 'softrewin-notification-desk' ); ?></span>
				<span data-push-text="remove"><?php esc_html_e( 'Remove device', 'softrewin-notification-desk' ); ?></span>
			</div>
		</div>
		<?php softrewin_notification_desk_push_icon_ui(); ?>
	</section>
	<?php
}


add_action( 'admin_init', function () {
	wp_add_privacy_policy_content(
		'Softrewin Notification Desk',
		'<p>' . esc_html__( 'If administrators enable push, this site stores their user ID, device label and browser subscription. The browser’s push provider processes delivery of encrypted notifications. Administrators can remove devices in Notification settings.', 'softrewin-notification-desk' ) . '</p>'
	);
} );

function softrewin_notification_desk_push_remove_user_devices( $user_id ) {
	$devices = softrewin_notification_desk_push_devices();
	$retained = array_filter( $devices, function ( $device ) use ( $user_id ) {
		return (int) $user_id !== ( $device['user'] ?? 0 );
	} );
	if ( count( $retained ) !== count( $devices ) ) {
		update_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_DEVICES, $retained, false );
	}
}

add_action( 'deleted_user', 'softrewin_notification_desk_push_remove_user_devices' );
