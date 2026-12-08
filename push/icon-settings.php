<?php
defined( 'ABSPATH' ) || exit;

const SOFTREWIN_NOTIFICATION_DESK_PUSH_ICON = 'softrewin_notification_desk_push_icon_attachment';

/**
 * Return the image variants available for the selected attachment.
 */
function softrewin_notification_desk_push_custom_icons( $attachment_id ) {
	$mime = get_post_mime_type( $attachment_id );
	if ( 'attachment' !== get_post_type( $attachment_id ) || 'trash' === get_post_status( $attachment_id )
		|| ! in_array( $mime, array( 'image/png', 'image/jpeg' ), true ) ) {
		return array();
	}

	$icons = array();
	foreach ( array( 192, 512 ) as $size ) {
		$image = wp_get_attachment_image_src( $attachment_id, 'softrewin-notification-' . $size );
		if ( ! $image || $size !== (int) $image[1] || $size !== (int) $image[2] ) {
			return array();
		}
		$url = esc_url_raw( $image[0], array( 'https', 'http' ) );
		if ( ! $url ) {
			return array();
		}
		// Image editors may convert the source format when saving a smaller variant.
		$type = wp_check_filetype( wp_parse_url( $url, PHP_URL_PATH ) ?? '' )['type'] ?: $mime;
		$icons[] = array( 'src' => $url, 'sizes' => $size . 'x' . $size, 'type' => $type );
	}
	return $icons;
}

function softrewin_notification_desk_push_default_icons() {
	return array(
		array( 'src' => plugins_url( 'icon-192.png', __FILE__ ), 'sizes' => '192x192', 'type' => 'image/png' ),
		array( 'src' => plugins_url( 'icon-512.png', __FILE__ ), 'sizes' => '512x512', 'type' => 'image/png' ),
	);
}

function softrewin_notification_desk_push_icons() {
	$id = absint( get_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_ICON, 0 ) );
	return ( $id ? softrewin_notification_desk_push_custom_icons( $id ) : array() ) ?: softrewin_notification_desk_push_default_icons();
}

/**
 * Generate sizes on demand for the selected image, rather than for every upload.
 */
function softrewin_notification_desk_push_prepare_icon( $attachment_id ) {
	$full = wp_get_attachment_image_src( $attachment_id, 'full' );
	$metadata = wp_get_attachment_metadata( $attachment_id );
	if ( 'attachment' !== get_post_type( $attachment_id ) || 'trash' === get_post_status( $attachment_id )
		|| ! in_array( get_post_mime_type( $attachment_id ), array( 'image/png', 'image/jpeg' ), true )
		|| ! $full || ! is_array( $metadata ) || (int) $full[1] < 512 || (int) $full[1] !== (int) $full[2] ) {
		return false;
	}

	if ( softrewin_notification_desk_push_custom_icons( $attachment_id ) ) {
		return true;
	}

	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_readable( $file ) ) {
		return false;
	}

	$changed = false;
	foreach ( array( 192, 512 ) as $size ) {
		if ( $size === (int) $full[1] ) {
			continue;
		}
		$key = 'softrewin-notification-' . $size;
		if ( ! empty( $metadata['sizes'][ $key ]['file'] ) ) {
			continue;
		}
		$variant = image_make_intermediate_size( $file, $size, $size, true );
		if ( ! is_array( $variant ) ) {
			// Persist any size already produced so WordPress can manage that file.
			if ( $changed ) {
				wp_update_attachment_metadata( $attachment_id, $metadata );
			}
			return false;
		}
		$metadata['sizes'][ $key ] = $variant;
		$changed = true;
	}
	if ( $changed ) {
		wp_update_attachment_metadata( $attachment_id, $metadata );
	}
	return (bool) softrewin_notification_desk_push_custom_icons( $attachment_id );
}

add_action( 'admin_post_softrewin_save_push_icon', function () {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'upload_files' ) ) {
		wp_die( esc_html__( 'Administrator access is required.', 'softrewin-notification-desk' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'softrewin_save_push_icon' );

	$value = isset( $_POST['softrewin_push_icon_id'] ) && is_string( $_POST['softrewin_push_icon_id'] )
		? sanitize_text_field( wp_unslash( $_POST['softrewin_push_icon_id'] ) ) : '';
	$saved = false;
	if ( ctype_digit( $value ) ) {
		$id = absint( $value );
		if ( 0 === $id || ( current_user_can( 'edit_post', $id ) && softrewin_notification_desk_push_prepare_icon( $id ) ) ) {
			update_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_ICON, $id, false );
			$saved = true;
		}
	}

	set_transient( 'softrewin_notification_desk_icon_notice_' . get_current_user_id(), $saved ? 'saved' : 'invalid', MINUTE_IN_SECONDS );
	wp_safe_redirect( softrewin_notification_desk_push_page_url() . '#push' );
	exit;
} );

function softrewin_notification_desk_push_icon_ui() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return;
	}
	$id = absint( get_option( SOFTREWIN_NOTIFICATION_DESK_PUSH_ICON, 0 ) );
	$custom = $id ? softrewin_notification_desk_push_custom_icons( $id ) : array();
	$defaults = softrewin_notification_desk_push_default_icons();
	$notice_key = 'softrewin_notification_desk_icon_notice_' . get_current_user_id();
	$notice = get_transient( $notice_key );
	if ( $notice ) {
		delete_transient( $notice_key );
	}
	?>
	<div class="softrewin-push-icon">
		<h3><?php esc_html_e( 'Home Screen icon', 'softrewin-notification-desk' ); ?></h3>
		<p><?php esc_html_e( 'Choose a square PNG or JPEG of at least 512 × 512 pixels. This icon is used on this site’s notification shortcut.', 'softrewin-notification-desk' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="softrewin-push-icon-form"
			data-default="<?php echo esc_url( $defaults[0]['src'] ); ?>"
			data-choose="<?php esc_attr_e( 'Choose icon', 'softrewin-notification-desk' ); ?>"
			data-invalid="<?php esc_attr_e( 'Choose a square PNG or JPEG of at least 512 × 512 pixels.', 'softrewin-notification-desk' ); ?>">
			<input type="hidden" name="action" value="softrewin_save_push_icon">
			<input type="hidden" name="softrewin_push_icon_id" value="<?php echo esc_attr( $custom ? $id : 0 ); ?>">
			<?php wp_nonce_field( 'softrewin_save_push_icon' ); ?>
			<img width="64" height="64" src="<?php echo esc_url( $custom[0]['src'] ?? $defaults[0]['src'] ); ?>" alt="<?php esc_attr_e( 'Icon preview', 'softrewin-notification-desk' ); ?>">
			<div class="softrewin-push-icon-buttons">
				<button type="button" class="button" data-icon-action="choose"><?php esc_html_e( 'Choose icon', 'softrewin-notification-desk' ); ?></button>
				<button type="button" class="button" data-icon-action="reset"><?php esc_html_e( 'Restore default', 'softrewin-notification-desk' ); ?></button>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save icon', 'softrewin-notification-desk' ); ?></button>
			</div>
		</form>
		<p class="description" data-icon-status role="status"><?php
			if ( 'saved' === $notice ) {
				esc_html_e( 'Home Screen icon saved.', 'softrewin-notification-desk' );
			} elseif ( 'invalid' === $notice ) {
				esc_html_e( 'The icon could not be prepared. The previous icon is still in use.', 'softrewin-notification-desk' );
			}
		?></p>
	</div>
	<?php
}
