=== ChatWaw ===
Contributors: chatwaw
Tags: live chat, chat, customer support, chat widget
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live chat for your website. See who is online, and answer your visitors from inside WordPress.

== Description ==

ChatWaw adds a live chat widget to your site. Visitors write to you from any page, and you answer from the Inbox page in your WordPress admin or from the ChatWaw dashboard.

The Inbox page shows ChatWaw's own inbox in a sandboxed frame. You connect it once per browser session by approving in a ChatWaw window. WordPress stores no ChatWaw password, token or API key: only your public widget key. The inbox needs an admin opened over HTTPS.

You need a ChatWaw account to receive and answer messages.

== External services ==

This plugin loads the ChatWaw widget script from https://cdn.chatwaw.io on your public pages. The widget connects to https://api.chatwaw.io to start a chat session and to send and receive messages. When a visitor loads a page with the widget, ChatWaw receives your site's widget key, the visitor's IP address and browser details, and a random identifier stored in the visitor's browser so a returning visitor keeps their conversation. Messages a visitor writes are sent to ChatWaw so you can read and answer them.

The Inbox page in the admin loads https://app.chatwaw.io in a frame, for the administrators who open it. It is loaded only on that page.

Terms of service: https://chatwaw.io/terms
Privacy policy: https://chatwaw.io/privacy

== Installation ==

1. Upload the plugin and activate it.
2. Open ChatWaw in the WordPress menu.
3. Under Settings, press Connect to ChatWaw, log in or create a free account, and confirm. You are sent back with the chat switched on.
4. Open Inbox and press Connect.

== Frequently Asked Questions ==

= Where do I find my widget key? =

In your ChatWaw dashboard, on the install screen. You can paste the key or the whole install code.

= Does the widget slow my site down? =

The script is small and loads asynchronously, after your page.

== Changelog ==

= 0.3.2 =
* The chat now shows on sites whose cache plugin merges or delays scripts (LiteSpeed Cache, WP Rocket).

= 0.3.1 =
* Tested with WordPress 7.2.

= 0.3.0 =
* One-click connection: press Connect to ChatWaw, confirm, and the chat is live. No key to copy.

= 0.2.0 =
* Inbox inside WordPress: read and answer conversations and see live visitors from the admin.
* New settings page.

= 0.1.0 =
* First release.
