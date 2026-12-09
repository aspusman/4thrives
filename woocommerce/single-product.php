<?php
/**
 * Single product.
 *
 * @package HelloElementorChild
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );
?>
<main id="content" class="site-main">
	<?php
	if ( function_exists( 'thrives_single_html' ) ) {
		echo thrives_single_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
</main>
<?php
get_footer( 'shop' );
