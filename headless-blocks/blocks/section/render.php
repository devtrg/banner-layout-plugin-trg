<?php
$type = get_field( 'background_type' );
$style = '';

if ( $type === 'color' && get_field( 'background_color' ) ) {
    $style = 'background:' . get_field ( 'background_color' ) . ';';
} elseif ( $type === 'image' && get_field( 'background_image' ) ) {
    $url = wp_get_attachment_image_url(get_field( 'background_image' ), 'large' );
    $style = 'background:url(' .$url . ') center/cover;';    
    
}

if ( get_field( 'text' ) === 'light' ) {
    $style .= 'color:#fff;';
}
?>

<div style="padding:24px; border:1px dashed #999; <?php echo esc_attr( $style ); ?>">
    <InnerBlocks />

</div>