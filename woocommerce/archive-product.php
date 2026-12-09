<?php
/**
 * Shop, category, and tag archives.
 *
 * @package HelloElementorChild
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );
?>
<main id="content" class="site-main">
	<?php
	if ( function_exists( 'thrives_shop_html' ) ) {
		echo thrives_shop_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
</main>
<?php
get_footer( 'shop' );
