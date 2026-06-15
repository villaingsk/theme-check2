<?php

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- insecure output fixture for analyzer tests.
echo $title;
echo esc_html( $safe_title );
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- insecure output fixture for analyzer tests.
printf( '<div>%s</div>', $name );
printf( '<div>%s</div>', esc_html( $safe_name ) );
?>
<span><?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- insecure output fixture for analyzer tests.
echo $excerpt;
?></span>
<span><?= esc_html( $safe_excerpt ) ?></span>
