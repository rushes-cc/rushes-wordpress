/**
 * rushes.cc video embeds: a "rushes" entry in the block inserter, next to
 * YouTube and Vimeo. It is the standard embed block, so pasting a rushes
 * link anywhere in the editor gives the same block.
 */
( function ( wp ) {
	'use strict';

	var __ = wp.i18n.__;
	var el = wp.element.createElement;

	var icon = el(
		'svg',
		{ xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true },
		el( 'rect', { x: 2.75, y: 4.75, width: 18.5, height: 14.5, rx: 2.5, fill: 'none', stroke: 'currentColor', strokeWidth: 1.5 } ),
		el( 'path', { d: 'M10 9.25v5.5L14.75 12z', fill: 'currentColor' } )
	);

	wp.domReady( function () {
		wp.blocks.registerBlockVariation( 'core/embed', {
			name: 'rushes',
			title: 'rushes',
			icon: icon,
			description: __( 'Embed a video from rushes.', 'rushes-cc-video-embeds' ),
			keywords: [ 'rushes', __( 'video', 'rushes-cc-video-embeds' ), __( 'film', 'rushes-cc-video-embeds' ) ],
			patterns: [ /^https?:\/\/(www\.)?rushes\.cc\/(video|embed)\/.+/i ],
			attributes: { providerNameSlug: 'rushes', responsive: true },
			isActive: function ( blockAttributes ) {
				return blockAttributes.providerNameSlug === 'rushes';
			},
			scope: [ 'inserter', 'block' ]
		} );
	} );
} )( window.wp );
