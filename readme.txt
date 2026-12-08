=== Softrewin Notification Desk ===
Contributors: softrewin
Tags: notifications, email, web push, auto updates, site health
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage WordPress notification emails and get optional Web Push alerts when automatic updates fail.

== Description ==

Softrewin Notification Desk puts selected WordPress notification preferences under Settings > Notification settings.

* Control automatic plugin, theme and WordPress core update emails. The default mutes success-only update emails and leaves failure notifications enabled.
* Control select comment, registration and account-change information emails. Password-reset and email-verification links keep their normal WordPress behavior.
* Optionally register a device for Web Push alerts when WordPress would report an automatic update failure. Choose email, email and push, or push with native email fallback.
* Export notification preferences to JSON and restore them on another installation. The export excludes device subscriptions, the push delivery choice and private keys.
* The interface follows the administrator’s WordPress language when a translation is available through WordPress.org.
* Set a site-specific Home Screen icon from the WordPress Media Library.
* The Site Health tab links to WordPress Site Health. It does not monitor site uptime.

This release is intended for single-site installations. Web Push requires HTTPS, PHP 8.2 or later with cURL, mbstring and OpenSSL with elliptic-curve support, and a browser that uses one of the push services listed below. On iPhone or iPad, add the settings page to the Home Screen and launch it from there before granting permission. Browser and operating-system settings may affect delivery.

== External services and privacy ==

The administrator opts in on each device and grants the browser permission. Automatic alerts use email only by default. The plugin stores a WordPress user ID, device label, browser subscription endpoint and encryption parameters in this site's database. The site's Web Push private key remains in the database. The built-in test sends a push only when an administrator requests it.

To deliver push alerts, the site sends encrypted notification content and protocol data to the push service associated with the browser subscription. The message may include the site name, an event type and a link to the WordPress notification settings. No Softrewin account or Softrewin relay is used.

* Google Firebase Cloud Messaging for compatible Chromium browsers: [documentation](https://firebase.google.com/docs/cloud-messaging), [privacy](https://firebase.google.com/support/privacy).
* Mozilla Web Push for Firefox: [documentation](https://support.mozilla.org/kb/push-notifications-firefox), [privacy](https://www.mozilla.org/privacy/firefox/).
* Apple Web Push for compatible Safari and Home Screen web apps: [documentation](https://webkit.org/blog/13878/web-push-for-web-apps-on-ios-and-ipados/), [privacy](https://www.apple.com/legal/privacy/).

Administrators can remove their devices from Notification settings. The plugin drops invalid subscriptions reported as expired by the push service. Deleting a WordPress user removes that user’s device registrations on the current site. Uninstalling the plugin deletes its saved settings, devices and key pair on the current site. Browser permission can be revoked in browser or operating-system settings.

== Installation ==

1. Install and activate the plugin.
2. Go to Settings > Notification settings.
3. For push, open the Phone notifications tab on the device you want to register. Enable the device and grant notification permission.
4. Send a test notification. Once you see it, choose a delivery channel for update failures and save.

If you previously installed Site Alert Desk or Softrewin Notifications, deactivate it before activating this release. Leave the previous copy installed until the new version has copied your preferences, registered devices and push keys. After you have verified the new installation, you can delete the inactive package.

== Frequently Asked Questions ==

= Does Web Push replace all WordPress email? =

Push is available for supported automatic update failure alerts. Other settings on this screen manage the corresponding WordPress emails.

= What does email fallback cover? =

With the push-first setting, if no registered device is available or no push service accepts the alert, the plugin leaves WordPress's usual email decision in place. A push provider's acceptance is not proof that the phone displayed the notification.

= Will it alert me if my site goes offline? =

No. A separate monitor outside the site is needed for outage alerts.

= What code is bundled? =

Web Push encryption uses the open-source [Minishlink Web Push library](https://github.com/web-push-libs/web-push-php). Network requests use the WordPress HTTP API. Dependency versions and source repositories are recorded in `push/composer.lock`. The package includes PHP source and third-party license notices. Dependencies are prefixed to avoid conflicts with other plugins.

The bundled dependencies were installed from Composer's lockfile and prefixed using [PHP-Scoper](https://github.com/humbug/php-scoper) 0.18.20 with the `SoftrewinNotificationDeskVendor` namespace. The package includes the readable PHP sources and the corresponding upstream source locations in `push/composer.lock`.

== Screenshots ==

1. Choose email rules for automatic plugin, theme and WordPress updates.
2. Register a device, send a test notification and choose the delivery channel.
3. Open WordPress Site Health from the notification settings.

== Changelog ==

= 1.6.1 =
* Renamed the plugin to Softrewin Notification Desk and aligned its translation domain with the new slug.
* Moved translation delivery to WordPress.org language packs.
* Updated Guzzle PSR-7 and added migration from Site Alert Desk 1.6.0.

= 1.6.0 =
* Prepared the directory package and aligned its translation domain with the plugin slug.
* Added migration from the previously distributed ZIP.
* Updated the Web Push library and switched delivery to the WordPress HTTP API.
* Added original Site Alert Desk artwork.

= 1.5.1 =
* Renamed the plugin to Site Alert Desk.

= 1.5.0 =
* Expanded the interface to 20 languages, including regional Chinese and Portuguese catalogs.
* Audited existing catalogs, format strings and language fallbacks.

= 1.4.6 =
* Suggest a device name automatically and let administrators rename their registered device.

= 1.4.5 =
* Let site administrators replace or restore the Home Screen icon.
* Show the test notification button before device registration and explain how to enable it.

= 1.4.4 =
* Added a new Home Screen icon for the notification app.

= 1.4.3 =
* Name new Home Screen shortcuts after the site.

= 1.4.2 =
* Prepared public documentation, privacy information and uninstall cleanup.
* Improved handling of notification keys for background delivery and tightened import validation.

= 1.4.1 =
* Renamed the plugin to Softrewin Notifications.

= 1.4.0 =
* Added optional Web Push for update failures and a test notification.

== Upgrade Notice ==

= 1.6.1 =
Deactivate your existing Site Alert Desk or Softrewin Notifications installation before activating the renamed plugin. Its settings and devices are copied during activation.
