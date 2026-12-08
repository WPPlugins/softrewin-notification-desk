<?php

defined( 'ABSPATH' ) || exit;

define( 'SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS', 'softrewin_notification_desk_email_notifications' );

require_once __DIR__ . '/push/icon-settings.php';
require_once __DIR__ . '/push/web-push.php';

function softrewin_notification_desk_email_notification_groups() {
	return array(
		'plugins-themes' => array(
			'plugins'     => array( __( 'Plugin updates', 'softrewin-notification-desk' ), 'issues', __( 'Plugins updated by WordPress in the background.', 'softrewin-notification-desk' ) ),
			'themes'      => array( __( 'Theme updates', 'softrewin-notification-desk' ), 'issues', __( 'Themes updated by WordPress in the background.', 'softrewin-notification-desk' ) ),
		),
		'core' => array(
			'core_success'  => array( __( 'Successful update', 'softrewin-notification-desk' ), 'off', __( 'When the new WordPress version installs successfully.', 'softrewin-notification-desk' ) ),
			'core_fail'     => array( __( 'Failed update', 'softrewin-notification-desk' ), 'allow', __( 'When WordPress cannot install the new version.', 'softrewin-notification-desk' ) ),
			'core_critical' => array( __( 'Critical update error', 'softrewin-notification-desk' ), 'allow', __( 'For example, when copying files or rolling back fails during an update.', 'softrewin-notification-desk' ) ),
			'update_debug'  => array( __( 'Detailed update report', 'softrewin-notification-desk' ), 'inherit', __( 'WordPress usually sends this technical report on development versions.', 'softrewin-notification-desk' ) ),
		),
		'comments-users' => array(
			'comment_author'     => array( __( 'New comment', 'softrewin-notification-desk' ), 'allow', __( 'Sent to the post author.', 'softrewin-notification-desk' ) ),
			'comment_moderator'  => array( __( 'Comment awaiting moderation', 'softrewin-notification-desk' ), 'allow', __( 'Sent when a comment awaits a moderator’s approval.', 'softrewin-notification-desk' ) ),
			'new_user_admin'     => array( __( 'New user', 'softrewin-notification-desk' ), 'allow', __( 'Registration notice sent to the site administrator.', 'softrewin-notification-desk' ) ),
		),
		'account-changes' => array(
			'password_changed' => array( __( 'Password changed', 'softrewin-notification-desk' ), 'allow', __( 'Sent to the account owner after a password change.', 'softrewin-notification-desk' ) ),
			'email_changed'    => array( __( 'Email address changed', 'softrewin-notification-desk' ), 'allow', __( 'Sent to the previous address after an email address change.', 'softrewin-notification-desk' ) ),
		),
	);
}

function softrewin_notification_desk_email_notification_choices( $key ) {
	if ( in_array( $key, array( 'plugins', 'themes' ), true ) ) {
		return array(
			'issues'  => __( 'Only when an update fails', 'softrewin-notification-desk' ),
			'all'     => __( 'Success and failure notifications', 'softrewin-notification-desk' ),
			'success' => __( 'Only if all updates succeed', 'softrewin-notification-desk' ),
			'off'     => __( 'Off', 'softrewin-notification-desk' ),
		);
	}

	if ( 'update_debug' === $key ) {
		return array(
			'inherit' => __( 'WordPress default', 'softrewin-notification-desk' ),
			'off'     => __( 'Off', 'softrewin-notification-desk' ),
		);
	}

	return array(
		'allow' => __( 'When WordPress sends it', 'softrewin-notification-desk' ),
		'off'   => __( 'Off', 'softrewin-notification-desk' ),
	);
}

/**
 * Use the initial plugin behavior for missing entries and ignore unknown keys.
 */
function softrewin_notification_desk_sanitize_email_notifications( $input ) {
	$input = is_array( $input ) ? $input : array();
	$preferences = array();

	foreach ( softrewin_notification_desk_email_notification_groups() as $fields ) {
		foreach ( $fields as $key => list( $label, $default ) ) {
			$value = $input[ $key ] ?? null;
			$choices = softrewin_notification_desk_email_notification_choices( $key );
			$preferences[ $key ] = is_string( $value ) && isset( $choices[ $value ] ) ? $value : $default;
		}
	}

	return $preferences;
}

function softrewin_notification_desk_email_preference( $key ) {
	$preferences = softrewin_notification_desk_sanitize_email_notifications( get_option( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS, array() ) );
	return $preferences[ $key ];
}

function softrewin_notification_desk_update_batch_email( $send, $results, $key ) {
	if ( ! $send || empty( $results ) ) {
		return false;
	}

	$preference = softrewin_notification_desk_email_preference( $key );
	if ( 'off' === $preference ) {
		return false;
	}

	foreach ( $results as $update ) {
		if ( true !== $update->result ) {
			return softrewin_notification_desk_push_route_failure( in_array( $preference, array( 'all', 'issues' ), true ), $key );
		}
	}

	return in_array( $preference, array( 'all', 'success' ), true );
}

add_filter( 'auto_plugin_update_send_email', function ( $send, $results ) {
	return softrewin_notification_desk_update_batch_email( $send, $results, 'plugins' );
}, 10, 2 );

add_filter( 'auto_theme_update_send_email', function ( $send, $results ) {
	return softrewin_notification_desk_update_batch_email( $send, $results, 'themes' );
}, 10, 2 );

add_filter( 'auto_core_update_send_email', function ( $send, $type ) {
	$known_types = array( 'success', 'fail', 'critical' );
	$allowed = $send && ( ! in_array( $type, $known_types, true ) || 'off' !== softrewin_notification_desk_email_preference( 'core_' . $type ) );
	return in_array( $type, array( 'fail', 'critical' ), true ) ? softrewin_notification_desk_push_route_failure( $allowed, 'core' ) : $allowed;
}, 10, 2 );

add_filter( 'automatic_updates_send_debug_email', function ( $send ) {
	return $send && 'off' !== softrewin_notification_desk_email_preference( 'update_debug' );
} );

$softrewin_routine_email_hooks = array(
	'notify_post_author'                     => 'comment_author',
	'notify_moderator'                       => 'comment_moderator',
	'wp_send_new_user_notification_to_admin' => 'new_user_admin',
	'send_password_change_email'             => 'password_changed',
	'send_email_change_email'                => 'email_changed',
);

foreach ( $softrewin_routine_email_hooks as $softrewin_hook => $softrewin_key ) {
	add_filter( $softrewin_hook, function ( $send ) use ( $softrewin_key ) {
		return $send && 'off' !== softrewin_notification_desk_email_preference( $softrewin_key );
	} );
}

add_action( 'admin_init', function () {
	register_setting( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS, SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS, array(
		'type'              => 'array',
		'sanitize_callback' => 'softrewin_notification_desk_sanitize_email_notifications',
	) );
} );

add_action( 'admin_menu', function () {
	add_options_page(
		__( 'Notification settings', 'softrewin-notification-desk' ),
		__( 'Notification settings', 'softrewin-notification-desk' ),
		'manage_options',
		'softrewin-email-notifications',
		'softrewin_notification_desk_email_notifications_page'
	);
} );

add_action( 'admin_enqueue_scripts', function ( $page ) {
	if ( 'settings_page_softrewin-email-notifications' === $page ) {
		wp_enqueue_style(
			'softrewin-email-settings',
			plugins_url( 'admin.css', __FILE__ ),
			array(),
			SOFTREWIN_NOTIFICATION_DESK_VERSION
		);
		wp_enqueue_script( 'softrewin-email-settings', plugins_url( 'admin.js', __FILE__ ), array(), SOFTREWIN_NOTIFICATION_DESK_VERSION, true );
		wp_enqueue_script( 'softrewin-phone-notifications', plugins_url( 'push/ui.js', __FILE__ ), array( 'softrewin-email-settings' ), SOFTREWIN_NOTIFICATION_DESK_VERSION, true );
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'softrewin-notification-icon', plugins_url( 'push/icon-settings.js', __FILE__ ), array( 'media-editor' ), SOFTREWIN_NOTIFICATION_DESK_VERSION, true );
		}
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( SOFTREWIN_NOTIFICATION_DESK_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=softrewin-email-notifications' ) ) . '">' . esc_html__( 'Settings', 'softrewin-notification-desk' ) . '</a>' );
	return $links;
} );

function softrewin_notification_desk_email_notifications_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$preferences = softrewin_notification_desk_sanitize_email_notifications( get_option( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS, array() ) );

	$tabs = array(
		'updates'  => array( __( 'Updates', 'softrewin-notification-desk' ), 'update' ),
		'accounts' => array( __( 'Comments and accounts', 'softrewin-notification-desk' ), 'admin-users' ),
		'push'     => array( __( 'Phone notifications', 'softrewin-notification-desk' ), 'smartphone' ),
		'health'   => array( __( 'Site health', 'softrewin-notification-desk' ), 'heart' ),
		'transfer' => array( __( 'Import and export', 'softrewin-notification-desk' ), 'leftright' ),
	);
	$headings = array(
		'plugins-themes'  => __( 'Plugins and themes', 'softrewin-notification-desk' ),
		'core'            => __( 'WordPress core', 'softrewin-notification-desk' ),
		'comments-users'  => __( 'Comments and users', 'softrewin-notification-desk' ),
		'account-changes' => __( 'Account changes', 'softrewin-notification-desk' ),
	);
	?>
	<div class="wrap softrewin-email-settings">
		<header class="softrewin-email-header">
			<div>
				<h1><?php esc_html_e( 'Notification settings', 'softrewin-notification-desk' ); ?></h1>
				<p class="softrewin-email-intro"><?php esc_html_e( 'Choose which WordPress emails to receive for this site.', 'softrewin-notification-desk' ); ?></p>
			</div>
			<img class="softrewin-email-header-icon" src="<?php echo esc_url( plugins_url( 'push/icon-192.png', SOFTREWIN_NOTIFICATION_DESK_FILE ) ); ?>" width="56" height="56" alt="">
		</header>
		<div class="softrewin-email-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Notification settings tabs', 'softrewin-notification-desk' ); ?>" hidden>
			<?php foreach ( $tabs as $key => list( $title, $icon ) ) : ?>
				<button type="button" role="tab" id="softrewin-tab-<?php echo esc_attr( $key ); ?>" aria-controls="softrewin-panel-<?php echo esc_attr( $key ); ?>">
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $title ); ?>
				</button>
			<?php endforeach; ?>
		</div>
		<?php
		$notice_key = 'softrewin_email_import_' . get_current_user_id();
		$import_status = get_transient( $notice_key );
		if ( false !== $import_status ) {
			delete_transient( $notice_key );
		}
		if ( 'saved' === $import_status ) :
			?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Notification preferences imported.', 'softrewin-notification-desk' ); ?></p></div>
		<?php elseif ( 'invalid' === $import_status ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Choose a valid Softrewin Notification Desk settings file. Existing preferences were kept.', 'softrewin-notification-desk' ); ?></p></div>
		<?php endif; ?>
		<form action="options.php" method="post" class="softrewin-email-preferences">
			<?php settings_fields( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS ); ?>
			<?php $groups = softrewin_notification_desk_email_notification_groups(); ?>
			<?php foreach ( array( 'updates' => array( 'plugins-themes', 'core' ), 'accounts' => array( 'comments-users', 'account-changes' ) ) as $tab_key => $sections ) : ?>
				<div class="softrewin-email-panel" id="softrewin-panel-<?php echo esc_attr( $tab_key ); ?>">
				<?php foreach ( $sections as $section ) : ?>
					<?php $fields = $groups[ $section ]; ?>
					<section class="softrewin-email-card">
						<h2><?php echo esc_html( $headings[ $section ] ); ?></h2>
						<?php foreach ( $fields as $key => list( $label, $default, $description ) ) : ?>
							<?php $field_id = 'softrewin-email-' . $key; ?>
							<div class="softrewin-email-row">
								<div>
									<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
									<p id="<?php echo esc_attr( $field_id . '-description' ); ?>" class="description"><?php echo esc_html( $description ); ?></p>
								</div>
								<select id="<?php echo esc_attr( $field_id ); ?>"
									name="<?php echo esc_attr( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS . '[' . $key . ']' ); ?>"
									aria-describedby="<?php echo esc_attr( $field_id . '-description' ); ?>">
									<?php foreach ( softrewin_notification_desk_email_notification_choices( $key ) as $value => $caption ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $preferences[ $key ], $value ); ?>><?php echo esc_html( $caption ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php endforeach; ?>
						<?php if ( isset( $fields['plugins'] ) ) : ?>
							<p class="softrewin-email-note"><?php esc_html_e( 'WordPress can combine plugin and theme results in one email.', 'softrewin-notification-desk' ); ?></p>
						<?php elseif ( isset( $fields['password_changed'] ) ) : ?>
							<p class="softrewin-email-note"><?php esc_html_e( 'WordPress sends password reset and new address verification links separately.', 'softrewin-notification-desk' ); ?></p>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
			<div class="softrewin-email-footer">
				<?php submit_button( __( 'Save changes', 'softrewin-notification-desk' ), 'primary', 'submit', false ); ?>
				<p><?php esc_html_e( 'These preferences apply to email notifications. Manage automatic updates and comments on their own settings screens.', 'softrewin-notification-desk' ); ?></p>
			</div>
		</form>
		<?php softrewin_notification_desk_push_ui(); ?>
		<section class="softrewin-email-card softrewin-email-panel" id="softrewin-panel-health">
			<h2><?php esc_html_e( 'Site health and availability', 'softrewin-notification-desk' ); ?></h2>
			<div class="softrewin-email-tools">
				<p><?php esc_html_e( 'WordPress can send a recovery email when it detects a critical PHP error. Alerts for a site outage require external monitoring.', 'softrewin-notification-desk' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'Open WordPress Site Health', 'softrewin-notification-desk' ); ?></a>
			</div>
		</section>
		<section class="softrewin-email-card softrewin-email-panel" id="softrewin-panel-transfer">
			<h2><?php esc_html_e( 'Import and export', 'softrewin-notification-desk' ); ?></h2>
			<div class="softrewin-email-tools">
				<p><?php esc_html_e( 'Download saved notification preferences as a JSON file or restore them from a previous export. Import changes only the preferences in the file.', 'softrewin-notification-desk' ); ?></p>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="softrewin-email-transfer">
					<input type="hidden" name="action" value="softrewin_export_email_preferences">
					<?php wp_nonce_field( 'softrewin_export_email_preferences' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Export settings', 'softrewin-notification-desk' ); ?></button>
				</form>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data" class="softrewin-email-transfer">
					<input type="hidden" name="action" value="softrewin_import_email_preferences">
					<?php wp_nonce_field( 'softrewin_import_email_preferences' ); ?>
					<label for="softrewin-preferences-file"><?php esc_html_e( 'Settings file', 'softrewin-notification-desk' ); ?></label>
					<input id="softrewin-preferences-file" name="softrewin_preferences_file" type="file" accept=".json,application/json" required>
					<button type="submit" class="button"><?php esc_html_e( 'Import settings', 'softrewin-notification-desk' ); ?></button>
				</form>
			</div>
		</section>
	</div>
	<?php
}


/**
 * Accept only this plugin's portable format and known preferences.
 */
function softrewin_notification_desk_decode_email_preferences( $json ) {
	$document = json_decode( $json, true, 8 );
	$formats = array( 'softrewin-notification-desk', 'site-alert-desk', 'softrewin-update-emails' );
	if ( ! is_array( $document ) || ! in_array( $document['format'] ?? null, $formats, true )
		|| 1 !== ( $document['version'] ?? null ) || empty( $document['preferences'] )
		|| ! is_array( $document['preferences'] ) ) {
		return null;
	}

	$preferences = $document['preferences'];
	$valid = softrewin_notification_desk_sanitize_email_notifications( $preferences );
	foreach ( $preferences as $key => $value ) {
		if ( ! isset( $valid[ $key ] ) || $value !== $valid[ $key ] ) {
			return null;
		}
	}

	return $preferences;
}

add_action( 'admin_post_softrewin_export_email_preferences', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Administrator access is required.', 'softrewin-notification-desk' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'softrewin_export_email_preferences' );

	$document = array(
		'format'      => 'softrewin-notification-desk',
		'version'     => 1,
		'preferences' => softrewin_notification_desk_sanitize_email_notifications( get_option( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS, array() ) ),
	);

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="softrewin-notification-desk-settings.json"' );
	echo wp_json_encode( $document, JSON_PRETTY_PRINT ) . "\n";
	exit;
} );

add_action( 'admin_post_softrewin_import_email_preferences', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Administrator access is required.', 'softrewin-notification-desk' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'softrewin_import_email_preferences' );

	$file = isset( $_FILES['softrewin_preferences_file']['tmp_name'] ) && is_string( $_FILES['softrewin_preferences_file']['tmp_name'] )
		? sanitize_text_field( wp_unslash( $_FILES['softrewin_preferences_file']['tmp_name'] ) ) : '';
	$upload_error = isset( $_FILES['softrewin_preferences_file']['error'] ) && is_int( $_FILES['softrewin_preferences_file']['error'] )
		? absint( $_FILES['softrewin_preferences_file']['error'] ) : UPLOAD_ERR_NO_FILE;
	$preferences = null;
	if ( UPLOAD_ERR_OK === $upload_error && is_uploaded_file( $file ) ) {
		$json = file_get_contents( $file, false, null, 0, 16385 );
		if ( is_string( $json ) && strlen( $json ) <= 16384 ) {
			$preferences = softrewin_notification_desk_decode_email_preferences( $json );
		}
	}

	if ( null !== $preferences ) {
		$current = softrewin_notification_desk_sanitize_email_notifications( get_option( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS, array() ) );
		update_option( SOFTREWIN_NOTIFICATION_DESK_EMAIL_OPTIONS, array_replace( $current, $preferences ) );
	}

	set_transient( 'softrewin_email_import_' . get_current_user_id(), null === $preferences ? 'invalid' : 'saved', MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'options-general.php?page=softrewin-email-notifications#transfer' ) );
	exit;
} );
