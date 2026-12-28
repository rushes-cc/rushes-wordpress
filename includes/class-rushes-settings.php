<?php
/**
 * Settings > rushes: player options for every rushes video on the site.
 *
 * @package RushesVideoEmbeds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings page.
 */
final class Rushes_Settings {

	/** Settings page slug. */
	const PAGE = 'rushes-cc-video-embeds';

	/**
	 * Hook up the page.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RUSHES_VIDEO_EMBEDS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings > rushes.
	 */
	public static function add_page() {
		add_options_page(
			__( 'rushes.cc video embeds', 'rushes-cc-video-embeds' ),
			'rushes',
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * A "Settings" link on the Plugins screen.
	 *
	 * @param array<int|string, string> $links Existing links.
	 * @return array<int|string, string>
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'rushes-cc-video-embeds' ) . '</a>' );
		return $links;
	}

	/**
	 * Register the option and its fields.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			Rushes_Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Rushes_Options', 'sanitize' ),
				'default'           => Rushes_Options::empty_set(),
			)
		);

		add_settings_section(
			'rushes_player',
			__( 'Player options', 'rushes-cc-video-embeds' ),
			array( __CLASS__, 'render_section' ),
			self::PAGE
		);

		foreach ( Rushes_Options::toggles() as $key => $def ) {
			add_settings_field(
				'rushes_' . $key,
				$def[1],
				array( __CLASS__, 'render_toggle' ),
				self::PAGE,
				'rushes_player',
				array(
					'key'       => $key,
					'label_for' => 'rushes_' . $key,
				)
			);
		}
		foreach ( Rushes_Options::colours() as $key => $def ) {
			add_settings_field(
				'rushes_' . $key,
				$def[1],
				array( __CLASS__, 'render_colour' ),
				self::PAGE,
				'rushes_player',
				array(
					'key'       => $key,
					'label_for' => 'rushes_' . $key,
				)
			);
		}
	}

	/**
	 * Section intro.
	 */
	public static function render_section() {
		echo '<p>' . esc_html__( 'These apply to every rushes video on this site. Anything left on "Video\'s setting" follows the embed settings the creator chose on rushes, so you only change what you need to.', 'rushes-cc-video-embeds' ) . '</p>';
		echo '<p>' . esc_html__( 'Browsers only autoplay videos that start muted, so turn on "Start muted" with "Autoplay".', 'rushes-cc-video-embeds' ) . '</p>';
	}

	/**
	 * Video's setting / On / Off.
	 *
	 * @param array{key: string, label_for: string} $args Field arguments.
	 */
	public static function render_toggle( $args ) {
		$current = Rushes_Options::site()[ $args['key'] ];
		$choices = array(
			Rushes_Options::INHERIT => __( "Video's setting", 'rushes-cc-video-embeds' ),
			'1'                     => __( 'On', 'rushes-cc-video-embeds' ),
			'0'                     => __( 'Off', 'rushes-cc-video-embeds' ),
		);
		printf(
			'<select id="%1$s" name="%2$s">',
			esc_attr( $args['label_for'] ),
			esc_attr( Rushes_Options::OPTION . '[' . $args['key'] . ']' )
		);
		foreach ( $choices as $value => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $value ),
				selected( $current, (string) $value, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
	}

	/**
	 * A hex colour, or empty for the video's colour.
	 *
	 * @param array{key: string, label_for: string} $args Field arguments.
	 */
	public static function render_colour( $args ) {
		$current = Rushes_Options::site()[ $args['key'] ];
		printf(
			'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text code" placeholder="#ffffff" pattern="#?[0-9a-fA-F]{6}" aria-describedby="%1$s-help"> <p class="description" id="%1$s-help">%4$s</p>',
			esc_attr( $args['label_for'] ),
			esc_attr( Rushes_Options::OPTION . '[' . $args['key'] . ']' ),
			esc_attr( '' === $current ? '' : '#' . $current ),
			esc_html__( "Leave empty to use the video's colour.", 'rushes-cc-video-embeds' )
		);
	}

	/**
	 * The page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'rushes.cc video embeds', 'rushes-cc-video-embeds' ) . '</h1>';
		echo '<p>' . esc_html__( 'Paste a rushes video link on its own line in any post or page, or use the rushes block, and it becomes the player.', 'rushes-cc-video-embeds' ) . '</p>';
		echo '<form action="options.php" method="post">';
		settings_fields( self::PAGE );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form>';

		echo '<h2>' . esc_html__( 'Options for one video', 'rushes-cc-video-embeds' ) . '</h2>';
		echo '<p>' . esc_html__( 'To change the options for a single video, use the shortcode. Each option takes on or off; anything left out follows the settings above.', 'rushes-cc-video-embeds' ) . '</p>';
		echo '<p><code>[rushes url="https://www.rushes.cc/video/…" autoplay="on" muted="on" title="off"]</code></p>';
		echo '<p>' . esc_html__( 'Options: title, profile, username, autoplay, muted, loop, controls (on shows them, off hides them), primary and accent (a colour such as #ff5500), and start (a time such as 1:30).', 'rushes-cc-video-embeds' ) . '</p>';
		echo '</div>';
	}
}
