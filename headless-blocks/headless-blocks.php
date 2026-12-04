<?php
/**
 * Plugin Name: Headless Blocks
 * Description: Exposes Gutenberg blocks and their CSS as JSON and adds a Section block.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function hl_clean_blocks( $blocks ) {
	$out = [];

	foreach ( $blocks as $block ) {
		if ( empty( $block['blockName'] ) ) continue;

		// Our own blocks: send settings + inner blocks. Others: send HTML.
		$is_custom = strpos( $block['blockName'], 'headless/' ) === 0;

		$out[] = [
			'name'        => $block['blockName'],
			'attrs'       => (object) $block['attrs'],
			'html'        => $is_custom ? '' : render_block( $block ),
			'innerBlocks' => $is_custom ? hl_clean_blocks( $block['innerBlocks'] ) : [],
		];
	}

	return $out;
}

// Render a page's blocks once, and grab the layout CSS WordPress generated
function hl_page_data( $post_id ) {
	static $cache = [];

	if ( ! isset( $cache[ $post_id ] ) ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return [ 'blocks' => [], 'css' => '' ];
		}

		$blocks = hl_clean_blocks( parse_blocks( $post->post_content ) );

		$css = '';
		if ( function_exists( 'wp_style_engine_get_stylesheet_from_context' ) ) {
			$css = wp_style_engine_get_stylesheet_from_context( 'block-supports', [ 'prettify' => false ] );
		}

		$cache[ $post_id ] = [ 'blocks' => $blocks, 'css' => $css ];
	}

	return $cache[ $post_id ];
}

add_action( 'rest_api_init', function () {

	foreach ( [ 'page', 'post' ] as $type ) {
		register_rest_field( $type, 'headless_blocks', [
			'get_callback' => function ( $object, $field, $request ) {
				// The block editor loads with context=edit: skip the heavy work there
				if ( $request->get_param( 'context' ) === 'edit' ) return null;
				return hl_page_data( $object['id'] )['blocks'];
			},
		] );

		register_rest_field( $type, 'headless_styles', [
			'get_callback' => function ( $object, $field, $request ) {
				if ( $request->get_param( 'context' ) === 'edit' ) return null;
				return hl_page_data( $object['id'] )['css'];
			},
		] );
	}

	// Site-wide CSS: global styles (theme.json) + core block library
	register_rest_route( 'headless/v1', '/styles', [
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$css = '';

			if ( function_exists( 'wp_get_global_stylesheet' ) ) {
				$css .= wp_get_global_stylesheet();
			}

			$file = ABSPATH . WPINC . '/css/dist/block-library/style.min.css';
			if ( file_exists( $file ) ) {
				$css .= file_get_contents( $file );
			}

			return [ 'css' => $css ];
		},
	] );
} );

// Load the Section block in the editor
add_action( 'enqueue_block_editor_assets', function () {
	$file = __DIR__ . '/blocks/section/editor.js';

	wp_enqueue_script(
		'hl-section-editor',
		plugins_url( 'blocks/section/editor.js', __FILE__ ),
		[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components' ],
		file_exists( $file ) ? filemtime( $file ) : '1.0',
		true
	);
} );