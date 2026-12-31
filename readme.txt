=== rushes.cc video embeds ===
Contributors: rushescc
Tags: video, embed, oembed, film, player
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Paste a rushes video link and it becomes the rushes player, at the video's own shape.

== Description ==

[rushes](https://www.rushes.cc) is European video hosting for filmmakers. This plugin lets you show your rushes videos on a WordPress site the same way you would a YouTube or Vimeo video.

WordPress only turns links into players for sites it already knows, so without this plugin a rushes link stays a plain link.

* **Paste a link.** Put a rushes video link on its own line in a post or page and it becomes the player. The block editor, the classic editor and the `[embed]` shortcode all work.
* **The video's own shape.** The player fills your content column at the video's shape, whether that's 16:9, 2.35:1 or vertical. Tall videos are kept small enough to fit on screen.
* **The creator's settings, unless you change them.** The player uses the embed settings chosen on rushes: colours, title, call to action, logo and the rest. Under Settings > rushes you can change any of them for your whole site, and anything you leave alone stays as the creator set it.
* **Options for one video.** The `[rushes]` shortcode changes options for a single video, for example `[rushes url="https://www.rushes.cc/video/…" autoplay="on" muted="on"]`.
* **A rushes block.** Find "rushes" in the block inserter, next to YouTube and Vimeo.
* **"Where it can be embedded" still applies.** If a video is limited to certain websites, it only plays on those.

Public and unlisted videos can be embedded this way. For a password-protected video, copy the embed code from the video's Embed settings on rushes instead.

== External services ==

This plugin connects to rushes (www.rushes.cc), the video service your embedded videos are hosted on. Without it there is no video to show.

* **When you add a rushes link to a post**, your site asks rushes' oEmbed service (https://www.rushes.cc/oembed) for the player. It sends the video link and the width of your content column. WordPress stores the answer for a while, so this does not happen on every page view.
* **When someone views a page with a rushes video**, their browser loads the player from https://www.rushes.cc/embed/. rushes then receives what any website receives from a visitor: their IP address, browser details and the address of the page the video is on. The player sets no cookies.

rushes [terms of service](https://www.rushes.cc/terms) and [privacy policy](https://www.rushes.cc/privacy).

== Installation ==

1. Install and activate the plugin from Plugins > Add New, or upload the plugin folder to `wp-content/plugins/`.
2. Paste a rushes video link on its own line in a post or page.
3. Optional: change player options for the whole site under Settings > rushes.

== Frequently Asked Questions ==

= Which links work? =

Video page links (`https://www.rushes.cc/video/…`) and player links (`https://www.rushes.cc/embed/…`) for public and unlisted videos.

= I changed my embed settings on rushes. Do I need to update my site? =

No. The player reads the video's saved settings each time the page is loaded. Anything you've set under Settings > rushes, or in a shortcode, still takes priority.

WordPress does keep the video's shape and its title for screen readers for a while. If you rename a video, or replace it with one of a different shape, open the post in the editor and update it to refresh them.

= Why doesn't autoplay work? =

Browsers only autoplay videos that start muted. Turn on "Start muted" as well.

= Can I hide the rushes badge? =

That follows the creator's rushes plan and their embed settings on rushes, so it isn't one of the plugin's options.

== Changelog ==

= 1.0.0 =
* First release.
