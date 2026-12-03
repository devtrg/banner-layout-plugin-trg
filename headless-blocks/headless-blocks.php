<?php
/**
 * Plugin Name: Headless Blocks
 * Description: Exposes Gutenberg blocks as JSON and regsiters custom blocks.
 */


if ( ! defined( 'ABSPATH' ) ) exit;

function hl_clean_blocks( $blocks ) {
    $out = [];

    foreach ( $blocks as $block ) {
        if ( empty( $block['blockName'] ) ) continue;

        $is_acf = strpos ( $block['blockName'], 'acf/' ) === 0;
        $attrs = $block['attrs'];
        
        if ( $is_acf && ! empty( $attrs['data'] ) ) {
            foreach ( $attrs['data'] as $key => $value ) {
                if ( strpos( $key, '_' ) === 0 ) continue;
                if ( is_numeric( $value ) && strpos( $key, 'image' ) !==false ) {
                    $url = wp_get_attachment_image_url( (int) $value, 'full' );
                    if ( $url ) {
                        $attrs['data'][ $key . '_url' ] = $url;
                    }
                }
            }
        }
        $out[] = [
            'name'    => $block['blockName'],
            'attrs'   => (object) $attrs,
            'html'    => $is_acf ? '' : render_block ( $block ),
            'innerBlocks' => $is_acf ? h1_clean_blocks( $block['innerBlocks'] ) : [],
        ];
    }
    return $out;
}


add_action( 'res_api_init', function () {
    foreach ( [ 'page', 'post' ] as $type ) {
        register_rest_field( $type, 'blocks', [
            'get_callback' => function ( $object ) {
                $post = get_post( $object['id'] );
                return hl_clean_blocks( parse_blocks( $post->post_content ) );
            },
        ]);
    }
});

add_action( 'init', function () {
    register_block_type( __DIR__ . '/blocks/hero' );
    register_block_type(__DIR__ . '/blocks/section' );
});