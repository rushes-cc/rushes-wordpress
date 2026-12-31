<?php
/**
 * Turns rushes links into the rushes player.
 *
 * WordPress only turns links into players for the sites it trusts, so this
 * class adds rushes to that list (pointing at rushes' public oEmbed
 * address), then shapes what comes back: the player fills the content
 * column at the video's own shape, and any player options the site has
 * chosen are applied on top of the creator's own embed settings.
 *
 * @package RushesVideoEmbeds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The oEmbed provider, the player markup, the shortcode and the block.
 */
final class Rushes_Embed {

	/** Where rushes answers oEmbed requests. */
	const OEMBED_ENDPOINT = 'https://www.rushes.cc/oembed';

	/** Links WordPress should send to rushes: video pages and player pages. */
	const LINK_PATTERN = '#^https?://(www\.)?rushes\.cc/(video|embed)/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/?(\?.*)?$#i';

	/** Player address path: /embed/{video id}. */
	const PLAYER_PATH = '#^/embed/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/?$#i';

	/** Hosts the player may come from. */
	const PLAYER_HOSTS = array( 'rushes.cc', 'www.rushes.cc' );

	/** The only markup this plugin puts on a page: the player, or a link. */
	const ALLOWED_HTML = array(
		'div'    => array(
			'class' => true,
			'style' => true,
		),
		'iframe' => array(
			'src'             => true,
			'width'           => true,
			'height'          => true,
			'title'           => true,
			'loading'         => true,
			'frameborder'     => true,
			'allow'           => true,
			'allowfullscreen' => true,
			'referrerpolicy'  => true,
		),
		'a'      => array(
			'href' => true,
		),
	);

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'embed_oembed_html', array( __CLASS__, 'filter_embed_html' ), 10, 4 );
		add_action( 'init', array( __CLASS__, 'register_style' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue_editor_style' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_block_variation' ) );
	}

	/**
	 * Trust rushes links and add the [rushes] shortcode.
	 */
	public static function register() {
		wp_oembed_add_provider( self::LINK_PATTERN, self::OEMBED_ENDPOINT, true );
		add_shortcode( 'rushes', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The stylesheet that sizes the player. Registered early, because block
	 * themes render the content before the page head, and loaded only on
	 * pages that show a player (see render()).
	 */
	public static function register_style() {
		wp_register_style(
			'rushes-cc-video-embeds',
			RUSHES_VIDEO_EMBEDS_URL . 'assets/rushes-embed.css',
			array(),
			RUSHES_VIDEO_EMBEDS_VERSION
		);
	}

	/**
	 * The same stylesheet inside the block editor.
	 */
	public static function enqueue_editor_style() {
		if ( is_admin() ) {
			wp_enqueue_style( 'rushes-cc-video-embeds' );
		}
	}

	/**
	 * Adds "rushes" to the block inserter, next to YouTube and Vimeo.
	 */
	public static function enqueue_block_variation() {
		wp_enqueue_script(
			'rushes-cc-video-embeds-block',
			RUSHES_VIDEO_EMBEDS_URL . 'assets/rushes-block.js',
			array( 'wp-blocks', 'wp-dom-ready', 'wp-element', 'wp-i18n' ),
			RUSHES_VIDEO_EMBEDS_VERSION,
			true
		);
	}

	/**
	 * Reshape rushes players wherever WordPress shows an embed: pasted links,
	 * [embed] and the embed block all pass through here, cached or not.
	 *
	 * @param string|false         $html    The embed HTML.
	 * @param string               $url     The link that was embedded.
	 * @param array<string, mixed> $attr    Embed attributes, ours included.
	 * @param int                  $post_id Post the embed is in.
	 * @return string|false
	 */
	public static function filter_embed_html( $html, $url, $attr = array(), $post_id = 0 ) {
		unset( $post_id );
		if ( ! is_string( $html ) || ! self::is_rushes_link( $url ) ) {
			return $html;
		}
		$overrides = Rushes_Options::site();
		if ( isset( $attr['rushes_overrides'] ) && is_string( $attr['rushes_overrides'] ) ) {
			$embed     = Rushes_Options::sanitize( (array) json_decode( $attr['rushes_overrides'], true ) );
			$overrides = Rushes_Options::merge( $overrides, $embed );
		}
		return self::escape( self::render( $html, $overrides, $url ) );
	}

	/**
	 * [rushes url="https://www.rushes.cc/video/…" autoplay="on" title="off"]
	 *
	 * Any option left out follows the site's settings, then the video's.
	 *
	 * @param array<string, string>|string $atts    Shortcode attributes.
	 * @param string|null                  $content Link between the tags, if any.
	 * @return string
	 */
	public static function shortcode( $atts, $content = null ) {
		$atts = is_array( $atts ) ? $atts : array();
		$url  = isset( $atts['url'] ) ? trim( $atts['url'] ) : trim( (string) $content );
		if ( '' === $url || ! self::is_rushes_link( $url ) ) {
			return '';
		}
		$embed_attr = array();
		if ( isset( $atts['width'] ) && absint( $atts['width'] ) > 0 ) {
			$embed_attr['width'] = absint( $atts['width'] );
		}
		$overrides = Rushes_Options::sanitize( $atts );
		if ( Rushes_Options::any( $overrides ) ) {
			// Carried through WordPress' embed cache to filter_embed_html().
			$embed_attr['rushes_overrides'] = wp_json_encode( $overrides );
		}
		$html = $GLOBALS['wp_embed']->shortcode( $embed_attr, $url );

		// The options were applied in filter_embed_html(). Rendering again with
		// none keeps the player as it is and drops anything that isn't one.
		$html = self::render( is_string( $html ) ? $html : '', Rushes_Options::sanitize( array() ), $url );
		return self::escape( $html );
	}

	/**
	 * Whether a link is a rushes video or player link.
	 *
	 * @param string $url Link.
	 * @return bool
	 */
	public static function is_rushes_link( $url ) {
		return is_string( $url ) && 1 === preg_match( self::LINK_PATTERN, trim( $url ) );
	}

	/**
	 * Rebuild the player from the oEmbed HTML.
	 *
	 * Only a rushes player address is used. The markup is written here rather
	 * than passed through, and without a player the visitor gets a plain link
	 * to the video, so nothing else in the response can reach the page.
	 *
	 * @param string                $html      oEmbed HTML (or our own, from an earlier pass).
	 * @param array<string, string> $overrides Player options to apply.
	 * @param string                $url       The rushes link that was embedded.
	 * @return string
	 */
	public static function render( $html, $overrides, $url ) {
		$player = self::read_player( $html );
		if ( null === $player ) {
			return sprintf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html( $url ) );
		}
		$src = self::apply_overrides( $player['src'], $overrides );
		wp_enqueue_style( 'rushes-cc-video-embeds' );

		return sprintf(
			'<div class="rushes-embed" style="%1$s"><iframe src="%2$s" width="%3$d" height="%4$d" title="%5$s" loading="lazy" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>',
			esc_attr( '--rushes-ratio: ' . self::ratio( $player['width'], $player['height'] ) . ';' ),
			esc_url( $src ),
			$player['width'],
			$player['height'],
			esc_attr( $player['title'] )
		);
	}

	/**
	 * Escape finished markup for output: the player or a link, nothing else.
	 *
	 * @param string $html Markup from render().
	 * @return string
	 */
	private static function escape( $html ) {
		add_filter( 'safe_style_css', array( __CLASS__, 'allow_ratio_property' ) );
		$html = wp_kses( $html, self::ALLOWED_HTML, array( 'http', 'https' ) );
		remove_filter( 'safe_style_css', array( __CLASS__, 'allow_ratio_property' ) );
		return $html;
	}

	/**
	 * Lets the player's own shape property through wp_kses(). Only hooked
	 * while escape() runs.
	 *
	 * @param string[] $properties CSS properties WordPress allows inline.
	 * @return string[]
	 */
	public static function allow_ratio_property( $properties ) {
		$properties[] = '--rushes-ratio';
		return $properties;
	}

	/**
	 * The player's address, size and title, if $html holds a rushes player.
	 *
	 * @param string $html Embed HTML.
	 * @return array{src: string, width: int, height: int, title: string}|null
	 */
	private static function read_player( $html ) {
		if ( ! preg_match( '/<iframe\b[^>]*>/i', $html, $tag ) ) {
			return null;
		}
		$attrs = array();
		if ( preg_match_all( '/\s([a-z-]+)\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $tag[0], $found, PREG_SET_ORDER ) ) {
			foreach ( $found as $pair ) {
				$value                            = isset( $pair[4] ) && '' !== $pair[4] ? $pair[4] : $pair[3];
				$attrs[ strtolower( $pair[1] ) ] = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
			}
		}
		if ( empty( $attrs['src'] ) || ! self::is_player_address( $attrs['src'] ) ) {
			return null;
		}
		$width  = isset( $attrs['width'] ) ? absint( $attrs['width'] ) : 0;
		$height = isset( $attrs['height'] ) ? absint( $attrs['height'] ) : 0;
		if ( $width < 1 || $height < 1 ) {
			$width  = 1920;
			$height = 1080;
		}
		return array(
			'src'    => $attrs['src'],
			'width'  => $width,
			'height' => $height,
			'title'  => isset( $attrs['title'] ) ? $attrs['title'] : __( 'rushes video', 'rushes-cc-video-embeds' ),
		);
	}

	/**
	 * Whether an address is the rushes player: https, a rushes host, /embed/{id}.
	 *
	 * @param string $src Address.
	 * @return bool
	 */
	private static function is_player_address( $src ) {
		$parts = wp_parse_url( $src );
		return is_array( $parts )
			&& isset( $parts['scheme'], $parts['host'], $parts['path'] )
			&& 'https' === strtolower( $parts['scheme'] )
			&& in_array( strtolower( $parts['host'] ), self::PLAYER_HOSTS, true )
			&& ! isset( $parts['user'] )
			&& ! isset( $parts['pass'] )
			&& ! isset( $parts['port'] )
			&& 1 === preg_match( self::PLAYER_PATH, $parts['path'] );
	}

	/**
	 * Apply the site's player options to the player address.
	 *
	 * rushes hands out player addresses that follow the creator's saved
	 * embed settings (`?v=2`): the player applies every saved setting the
	 * address does not name itself. So the plugin names only the options
	 * the site sets, "on" as `=1` and "off" as `=0`, and anything the
	 * creator changes later on rushes still reaches the site.
	 *
	 * An older address (cached by WordPress before rushes moved to `v=2`)
	 * carries the creator's settings in full instead: the plugin changes
	 * the parameters the site sets and adds `nosaved=1`, so the player uses
	 * the address as given rather than re-reading the saved settings, which
	 * would undo the change.
	 *
	 * @param string                $src       Player address from rushes.
	 * @param array<string, string> $overrides Player options.
	 * @return string
	 */
	public static function apply_overrides( $src, $overrides ) {
		if ( ! Rushes_Options::any( $overrides ) ) {
			return $src;
		}
		$query  = (string) wp_parse_url( $src, PHP_URL_QUERY );
		$base   = '' === $query ? $src : substr( $src, 0, -strlen( $query ) - 1 );
		$params = array();
		foreach ( '' === $query ? array() : explode( '&', $query ) as $pair ) {
			$bits = explode( '=', $pair, 2 );
			// Kept encoded as rushes wrote them, so nothing is re-encoded differently.
			$params[ rawurldecode( $bits[0] ) ] = isset( $bits[1] ) ? $bits[1] : '';
		}
		$follows_saved = isset( $params['v'] ) && '2' === $params['v'];

		foreach ( Rushes_Options::toggles() as $key => $def ) {
			if ( Rushes_Options::INHERIT === $overrides[ $key ] ) {
				continue;
			}
			$flag_on = ( '1' === $overrides[ $key ] ) !== $def[2];
			if ( $flag_on ) {
				$params[ $def[0] ] = '1';
			} elseif ( $follows_saved ) {
				$params[ $def[0] ] = '0';
			} else {
				unset( $params[ $def[0] ] );
			}
		}
		foreach ( Rushes_Options::colours() as $key => $def ) {
			if ( Rushes_Options::INHERIT !== $overrides[ $key ] ) {
				$params[ $def[0] ] = $overrides[ $key ];
			}
		}
		if ( Rushes_Options::INHERIT !== $overrides['start'] ) {
			$params['t'] = $overrides['start'];
		}
		if ( ! $follows_saved ) {
			$params['nosaved'] = '1';
		}

		$pairs = array();
		foreach ( $params as $name => $value ) {
			$pairs[] = rawurlencode( $name ) . '=' . $value;
		}
		return $base . '?' . implode( '&', $pairs );
	}

	/**
	 * Width divided by height, to four decimal places.
	 *
	 * @param int $width  Width.
	 * @param int $height Height.
	 * @return string
	 */
	private static function ratio( $width, $height ) {
		return rtrim( rtrim( number_format( $width / $height, 4, '.', '' ), '0' ), '.' );
	}
}
