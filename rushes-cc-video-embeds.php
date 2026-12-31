<?php
/**
 * Plugin Name:       rushes.cc video embeds
 * Plugin URI:        https://github.com/rushes-cc/rushes-wordpress
 * Description:       Paste a rushes video link into a post or page and it becomes the rushes player, sized to the video's own shape.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            rushes
 * Author URI:        https://www.rushes.cc
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rushes-cc-video-embeds
 *
 * @package RushesVideoEmbeds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RUSHES_VIDEO_EMBEDS_VERSION', '1.0.0' );
define( 'RUSHES_VIDEO_EMBEDS_FILE', __FILE__ );
define( 'RUSHES_VIDEO_EMBEDS_DIR', plugin_dir_path( __FILE__ ) );
define( 'RUSHES_VIDEO_EMBEDS_URL', plugin_dir_url( __FILE__ ) );

require_once RUSHES_VIDEO_EMBEDS_DIR . 'includes/class-rushes-options.php';
require_once RUSHES_VIDEO_EMBEDS_DIR . 'includes/class-rushes-embed.php';
require_once RUSHES_VIDEO_EMBEDS_DIR . 'includes/class-rushes-settings.php';

Rushes_Embed::init();
Rushes_Settings::init();
