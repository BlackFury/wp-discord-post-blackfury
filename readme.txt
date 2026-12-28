=== BlackFury Relay ===
Tags: discord, post, publish, server, chat, gaming, streaming, twitch, community, blog, woocommerce, contact form 7, jetpack
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 2.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Preview, route and track WordPress article notifications sent to Discord.

== Description ==

BlackFury Relay is developed and maintained by BlackFury.
Original project credits and source provenance are preserved in docs/UPSTREAM.md.
Version 2.2 adds webhook-only article delivery, saved-draft previews, category routing,
per-article opt-out, and a delivery journal. See docs/RELAY.md for the user guide.
Version 2.1.1 replaces the unsafe meme GET link with a capability- and nonce-protected POST action,
uses HTTPS for Giphy and omits private request data from debug logs.
BlackFury Relay installs independently under blackfury-relay. Deactivate the
old plugin without deleting it, then use BlackFury Relay > Migration to import
settings and sent markers. This importer is scheduled for removal in 2.5.
WordPress can discover newer stable GitHub Releases and install them when automatic
updates are enabled for Relay. Beta releases use manual ZIP installation.
See README.md and docs for the audit, exact test scope, deployment and rollback.
The legacy integration descriptions below are retained from upstream, not a claim of current compatibility.

WP Discord Post is a free plugin for WordPress that uses a Discord bot and Webhook URL to write in your desired channel in your Discord server whenever a new post is published on your blog.

You can configure it by going to Settings > WP Discord Post and filling in all the details. The fields are all required. Click on the links “Learn more” in the description of the fields to learn how to get the necessary data.

= Compatible with contact forms =

WP Discord Post is compatible with Contact Form 7, Jetpack Contact Form, and Gravity Forms sending the content of each form to your Discord before it is sent via email as well.

= Compatible with WooCommerce =

WP Discord Post is also compatible with WooCommerce, sending a new message to Discord every time a new order is created on your shop, or when a new product is added to the catalog.

= Compatible with any custom post type =

WP Discord Post supports any post type, with a bit of custom code. If you want to send a message for your custom post type add this code to your **functions.php** file in **wp-content/themes/your-child-theme-name/**:

`
add_action( 'publish_{post_type}', array( BlackFury_Relay_Plugin::instance()->post, 'send' ), 10, 2 );
`

Make sure to replace `{post_type}` with the slug of the post type that you want to use, for example if you registered a post type `book` you would use:

`
add_action( 'publish_book', array( BlackFury_Relay_Plugin::instance()->post, 'send' ), 10, 2 );
`

= Privacy Info =

This plugin  sends private user data to Discord. Different data are sent based on what features you use:

* Posts: Author name
* Contact Forms: Any user data collected via the form
* Orders: Customer and order details

Once the data are sent they are under Discord's control and the plugin cannot remove them from their servers.

Learn more about Discord's privacy policy at [https://discordapp.com/privacy](https://discordapp.com/privacy).

= Developers Resources =

WP Discord Post comes with some hooks that you can use to customize how the plugin works. Here is a list of them:

**Filters**

* `blackfury_relay_post_post_content`
* `blackfury_relay_post_post_embed`
* `blackfury_relay_post_embed_image_size`
* `blackfury_relay_post_woocommerce_order_content`
* `blackfury_relay_post_allowed_order_statuses`
* `blackfury_relay_post_product_embed`
* `blackfury_relay_post_order_embed`
* `blackfury_relay_post_{context}_webhook_url`
* `blackfury_relay_post_webhook_url`
* `blackfury_relay_post_request_body_args`
* `blackfury_relay_post_request_args`
* `blackfury_relay_post_process_old_posts`
* `blackfury_relay_post_is_new_post`
* `blackfury_relay_post_meme_tag`
* `blackfury_relay_post_meme_rating`
* `blackfury_relay_post_embed_enabled`

**Actions**

* `blackfury_relay_post_init`
* `blackfury_relay_post_before_request`
* `blackfury_relay_post_after_request`

= Roadmap =

* Option to mention `@everyone` on each post singularly
* Discord notification for post comments
* Discord notification when updating WooCommerce products (stock and sales updates)
* Sales reports for WooCommerce in Discord
* Discord notification on newsletter signup for MailChimp (TBC)
* Compatibility with Yoast SEO and OpenGraph
* Compatibility with WooCommerce Subscriptions
* Compatibility with WooCommerce Memberships
* More ideas? Tell me in the [support forum](https://wordpress.org/support/plugin/wp-discord-post/)

== Installation ==

= Minimum Requirements =

* WordPress 5.8 and PHP 7.4 or newer.

= Manual installation =

Download the BlackFury Relay installable ZIP. Upload it in WordPress under
Plugins > Add New > Upload Plugin. Use the migration screen when switching
from WP Discord Post.

= Updating =

Stable releases appear in WordPress when a newer verified ZIP is published on GitHub.
Automatic installation is enabled per plugin in the WordPress Plugins screen.

== Changelog ==

= 2.3.0 =
* phpBB destination with an independent companion extension, introductions and linked featured images.
* Per-destination histories, connection checks, independent delivery and article exclusions.
* Durable publication references and reconciliation after unconfirmed requests.
* Stable release of the phpBB and destination monitoring features. See docs/PHPBB.md for setup and validation.

= 2.2.0 =
* Stable release of BlackFury Relay after the 2.2 beta migration.
* Independent plugin folder, temporary import from WP Discord Post, and verified stable updates from GitHub Releases.
* Article routing, saved-draft previews, per-article opt-out and queued delivery tracking.
* The WP Discord Post importer is scheduled for removal in 2.5.

= 2.1.0 =
* New: added option to disable the embed content added by the plugin and use the default one by Discord.
* Fix: only post orders with status On Hold, Processing, or Completed.
* Fix: encoded HTML entities in Discord message, post title, and content.
* Dev: added parameter `$post` to the filter `wp_discord_post_is_new_post`.
* Dev: started writing PHP Unit tests.
* Dev: added filter `wp_discord_post_embed_enabled`.
* Dev: added filter `wp_discord_post_allowed_order_statuses`.

= 2.0.2 =
* Fix: content for posts was not being sent to Discord.
* Dev: added filters `wp_discord_post_{context}_webhook_url` and `wp_discord_post_webhook_url`.

= 2.0.1 =
* Fix: _wp_discord_post_published was not set when processing posts and products.

= 2.0.0 =
* New: support for Gravity Forms.
* New: support for random dank memes, because this is a Discord plugin after all... You don't get to choose what's being sent.
* New: options to specify separate webhooks for each post type (you can use this to send posts, orders, etc. in different channels, also private ones).
* Fix: options are hidden unless support for them is enabled (eg. enabling support for products will show the options to customize products messages).
* Fix: tags in the embed description.
* Fix: embed image size was 150x150px. It now uses the `full` size instead.
* Dev: reorganized parts of the plugin to avoid duplicated code.
* Dev: filter `wp_discord_post_embed_image_size` to change the image size if desired.
* Dev: added parameter `$webhook_url` to the filter `wp_discord_post_before_request`.

= 1.1.6 =
* Added embed content for posts, WooCommerce orders, Jetpack and Contact Forms 7 forms.
* Added support for WooCommerce products.
* Fixed issue with custom post types not being sent.
* Fixed missing actions and filters for the request and its args when using Jetpack and Contact Forms 7 forms.
* Tested with WooCommerce 3.4.3 and WordPress 4.9.7.

= 1.1.5 =
* Fixed issue with scheduled posts not being sent to Discord.

= 1.1.4 =
* Added file class-wp-discord-post-jetpack-contact-form.php gone missing by mistake.
* Tested with WooCommerce 3.4.1.

= 1.1.3 =
* Added logging functions for easy troubleshoot if needed.
* Added example content for the Privacy Policy page.
* Fixed posts not being sent properly when published.

= 1.1.2 =
* Removed option to process old posts because it was causing more troubles than benefits. You can use the filter `wp_discord_post_is_new_post` instead.
* Added privacy info to the readme for the GDPR regulations.

= 1.1.1 =
* Added support for Jetpack Contact Form. Enable it in Settings > WP Discord Post. Jetpack and the Contact Forms module must be active.
* Added filter `wp_discord_post_is_new_post`.

= 1.1.0 =

* Added support for Contact Form 7. Enable it in Settings > WP Discord Post. Contact Form 7 must be active.
* Added option to stop processing old posts when they are edited for the first time after installing the plugin. Disabled by default.
* Added several hooks. See the readme's description for a complete list.
* Moved all the settings to Settings > WP Discord Post.
* Reorganized the plugin's code for better quality and maintenance.
* Removed `$post` argument from the filter `wp_discord_request_args`.

= 1.0.9 =
* Added support for any custom post type (see description for instructions).
* Added placeholder `%post_type%` for the message format.
* WooCommerce options will not show anymore if WooCommerce is not active.

= 1.0.8 =
* Added support for WooCommerce orders to be sent to Discord. Enable it in Settings > WP Discord Post. WooCommerce must be active.
* Tested the plugin with  WordPress 4.9.3.

= 1.0.7 =
* Fixed the position of the `@everyone` mention which was appearing always before the author name. It now appears at the beginning of the message.
* Tested the plugin with  WordPress 4.9.

= 1.0.6 =
* Added option to format the message sent to Discord with placeholders.
* Added the parameter `$post` to the filter `wp_discord_request_args`.
* Fixed issue where updating posts would send a new message to Discord.
* Fixed the description of a setting in the admin.

= 1.0.5 =
* Added option to mention @everyone in Discord. Activate it from Settings > WP Discord Post.

= 1.0.4 =
* Removed quotes for the post title. They are only causing issues.

= 1.0.3 =
* Replace `&quot;` entity from the message sent to Discord with a plain `“` (quote symbol). Discord does not convert HTML entities to their respective symbol.

= 1.0.2 =

* Fixed a typo in the message sent to Discord.

= 1.0.1 =
* Added the article title in the message sent to Discord.
* Added the filter `wp_discord_request_args` to filter the request arguments before to send it to Discord.

= 1.0.0 =
* First release!
