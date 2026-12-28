<?php
/**
 * The player options a site can override, and how they map onto the
 * rushes player address.
 *
 * Every option is either left to the video (the creator's own embed
 * settings on rushes), or set on or off by the site. Options are only ever
 * ones the creator can change on any plan, so nothing here can switch on a
 * paid feature such as hiding the rushes badge.
 *
 * @package RushesVideoEmbeds
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option definitions, sanitising and merging.
 */
final class Rushes_Options {

	/** Name of the site-wide option in the options table. */
	const OPTION = 'rushes_video_embeds';

	/** Leave the option to the video's own settings. */
	const INHERIT = '';

	/**
	 * On/off options: key => [ player address parameter, label, inverted ].
	 *
	 * The parameter is a flag the player reads as `=1`. "On" sets it and
	 * "off" removes it, except for inverted options, where the flag hides
	 * something ("show the controls: off" sets `nocontrols=1`).
	 *
	 * @return array<string, array{0: string, 1: string, 2: bool}>
	 */
	public static function toggles() {
		return array(
			'title'    => array( 'title', __( 'Show the title', 'rushes-cc-video-embeds' ), false ),
			'profile'  => array( 'profile', __( 'Show the profile picture', 'rushes-cc-video-embeds' ), false ),
			'username' => array( 'username', __( 'Show the username', 'rushes-cc-video-embeds' ), false ),
			'autoplay' => array( 'autoplay', __( 'Autoplay', 'rushes-cc-video-embeds' ), false ),
			'muted'    => array( 'muted', __( 'Start muted', 'rushes-cc-video-embeds' ), false ),
			'loop'     => array( 'loop', __( 'Loop', 'rushes-cc-video-embeds' ), false ),
			'controls' => array( 'nocontrols', __( 'Show the controls', 'rushes-cc-video-embeds' ), true ),
		);
	}

	/**
	 * Colour options: key => [ player address parameter, label ].
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function colours() {
		return array(
			'primary' => array( 'primary', __( 'Primary colour', 'rushes-cc-video-embeds' ) ),
			'accent'  => array( 'accent', __( 'Accent colour', 'rushes-cc-video-embeds' ) ),
		);
	}

	/**
	 * Every option key, with nothing overridden.
	 *
	 * @return array<string, string>
	 */
	public static function empty_set() {
		$keys = array_merge( array_keys( self::toggles() ), array_keys( self::colours() ), array( 'start' ) );
		return array_fill_keys( $keys, self::INHERIT );
	}

	/**
	 * The site-wide overrides saved on Settings > rushes.
	 *
	 * @return array<string, string>
	 */
	public static function site() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Clean a set of overrides from any source (settings form, shortcode).
	 *
	 * Toggles accept on/off words; colours accept a six-digit hex value with
	 * or without '#'; start accepts whole seconds or a time such as 1:30.
	 * Anything unreadable is left to the video.
	 *
	 * @param array<string, mixed> $raw Raw values.
	 * @return array<string, string>
	 */
	public static function sanitize( $raw ) {
		$clean = self::empty_set();
		foreach ( array_keys( self::toggles() ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
				$clean[ $key ] = self::toggle_value( (string) $raw[ $key ] );
			}
		}
		foreach ( array_keys( self::colours() ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
				$clean[ $key ] = self::hex_value( (string) $raw[ $key ] );
			}
		}
		if ( isset( $raw['start'] ) && is_scalar( $raw['start'] ) ) {
			$clean['start'] = self::start_value( (string) $raw['start'] );
		}
		return $clean;
	}

	/**
	 * Layer overrides: any value set in $top replaces the one in $base.
	 *
	 * @param array<string, string> $base Lower layer (site-wide).
	 * @param array<string, string> $top  Upper layer (one embed).
	 * @return array<string, string>
	 */
	public static function merge( $base, $top ) {
		foreach ( $top as $key => $value ) {
			if ( self::INHERIT !== $value ) {
				$base[ $key ] = $value;
			}
		}
		return $base;
	}

	/**
	 * Whether a set overrides anything at all.
	 *
	 * @param array<string, string> $set Overrides.
	 * @return bool
	 */
	public static function any( $set ) {
		foreach ( $set as $value ) {
			if ( self::INHERIT !== $value ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Read an on/off word: '1' (on), '0' (off) or '' (the video decides).
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private static function toggle_value( $value ) {
		$value = strtolower( trim( $value ) );
		if ( in_array( $value, array( '1', 'on', 'yes', 'true', 'show' ), true ) ) {
			return '1';
		}
		if ( in_array( $value, array( '0', 'off', 'no', 'false', 'hide' ), true ) ) {
			return '0';
		}
		return self::INHERIT;
	}

	/**
	 * A six-digit hex colour without '#', lower case, or ''.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private static function hex_value( $value ) {
		$value = ltrim( trim( $value ), '#' );
		return preg_match( '/^[0-9a-fA-F]{6}$/', $value ) ? strtolower( $value ) : self::INHERIT;
	}

	/**
	 * Start time in whole seconds as a string, or ''. Takes 90, 1:30 or 1:02:03.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private static function start_value( $value ) {
		$value = trim( $value );
		if ( ! preg_match( '/^\d+(:\d{1,2}){0,2}$/', $value ) ) {
			return self::INHERIT;
		}
		$seconds = 0;
		foreach ( explode( ':', $value ) as $part ) {
			$seconds = $seconds * 60 + (int) $part;
		}
		return $seconds > 0 ? (string) $seconds : self::INHERIT;
	}
}
