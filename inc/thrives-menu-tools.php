<?php
/**
 * Header marks.
 *
 * Shortcodes:
 * [thrives_menu_tools] Search and cart mark. Search opens search. The bag opens the cart drawer.
 * [thrives_ticker]     Running "4THRIVES WALEE / BUILT TO THRIVE" bar.
 * [thrives_products]                         Latest four products, four cards in a row.
 * [thrives_products slider="yes" slides="3"] Drag slider that also advances on its own. slides is how many fit on one screen.
 */

/**
 * Render the search wordmark and cart mark.
 *
 * @return string
 */
function thrives_menu_tools_shortcode() {
	$clip = wp_unique_id( 'thrives-menu-tools-' );

	ob_start();
	?>
	<div class="thrives-menu-tools">
		<svg width="183" height="59" viewBox="0 0 183 59" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
			<path class="thrives-menu-tools__glass" d="M2.375 28.3125C2.375 31.5895 5.0355 34.25 8.3125 34.25C11.5895 34.25 14.25 31.5895 14.25 28.3125C14.25 25.0355 11.5895 22.375 8.3125 22.375C5.0355 22.375 2.375 25.0355 2.375 28.3125H2.375" stroke="white" stroke-width="1.1875"/>
			<path class="thrives-menu-tools__glass" d="M12.6666 32.6667L17.4166 37.4167" stroke="white" stroke-width="1.1875"/>
			<path class="thrives-menu-tools__word" d="M33.72 34.682H33.314C28.428 34.682 27.868 32.47 27.868 31.224V31.07H31.004C31.046 31.532 31.242 32.568 33.454 32.568H33.552C35.722 32.568 36.002 31.91 36.002 31.322C36.002 30.706 35.596 30.3 33.874 30.244L32.488 30.202C29.072 30.104 27.98 28.732 27.98 27.164V27.038C27.98 25.428 28.848 23.958 33.16 23.958H33.636C38.242 23.958 38.872 25.638 38.872 27.01V27.164H35.778C35.708 26.702 35.442 26.016 33.44 26.016H33.3C31.452 26.016 31.018 26.366 31.018 26.94C31.018 27.472 31.396 27.864 33.034 27.934L34.476 27.99C38.186 28.13 39.082 29.348 39.082 31.042V31.21C39.082 32.736 38.382 34.682 33.72 34.682ZM40.7353 24.084H50.2693V26.352H43.5773V28.046H50.0593V30.398H43.5773V32.204H50.3533V34.5H40.7353V24.084ZM59.4231 30.426L57.5331 26.184L55.6991 30.426H59.4231ZM61.2431 34.5L60.3891 32.568H54.7611L53.9211 34.5H51.0231L55.6431 24.084H59.5071L64.3371 34.5H61.2431ZM68.1583 26.38V28.592H72.1763C73.3523 28.592 73.6743 28.088 73.6743 27.486V27.458C73.6743 26.87 73.3523 26.38 72.1763 26.38H68.1583ZM74.5003 29.488C75.9143 29.81 76.7683 30.664 76.7683 32.19V33.268C76.7683 34.052 76.8523 34.262 76.9363 34.43V34.5H73.9543C73.9123 34.43 73.8563 34.234 73.8563 33.772V32.918C73.8563 31.574 73.3663 30.958 71.9103 30.958H68.1583V34.5H65.2743V24.084H72.2883C76.2503 24.084 76.6983 25.736 76.6983 26.87V27.01C76.6983 28.312 75.8023 29.194 74.5003 29.488ZM84.7166 34.654H84.0726C79.3126 34.654 78.0526 31.602 78.0526 29.474V29.054C78.0526 26.884 79.3126 23.93 84.0726 23.93H84.7166C89.0846 23.93 90.5406 26.072 90.5406 28.046V28.074H87.5726C87.5306 27.78 87.1526 26.31 84.3946 26.31C81.8466 26.31 81.0486 27.738 81.0486 29.138V29.334C81.0486 30.622 81.8606 32.26 84.4086 32.26C87.1806 32.26 87.5306 30.748 87.5726 30.426H90.5406V30.468C90.5406 32.372 89.1406 34.654 84.7166 34.654ZM92.1103 34.5V24.084H94.9943V27.948H100.804V24.084H103.688V34.5H100.804V30.314H94.9943V34.5H92.1103Z" fill="white"/>
			<rect class="thrives-menu-tools__badge" x="135" y="5.5" width="48" height="48" rx="24" fill="white" fill-opacity="0.12"/>
			<g clip-path="url(#<?php echo esc_attr( $clip ); ?>)">
				<path class="thrives-menu-tools__bag" d="M151.896 24.5521H166.146L166.938 37.2188H151.104L151.896 24.5521V24.5521" stroke="white" stroke-width="1.48438"/>
				<path class="thrives-menu-tools__bag" d="M156.195 24.0417V21.6667C156.195 19.9189 157.614 18.5 159.362 18.5C161.11 18.5 162.529 19.9189 162.529 21.6667V24.0417" stroke="white" stroke-width="1.48438"/>
			</g>
			<path class="thrives-menu-tools__count" d="M160.138 34.5H159.259V28.8994C159.047 29.1012 158.769 29.3031 158.424 29.5049C158.082 29.7067 157.774 29.8581 157.501 29.959V29.1094C157.993 28.8783 158.422 28.5983 158.79 28.2695C159.158 27.9408 159.418 27.6217 159.571 27.3125H160.138V34.5Z" fill="white"/>
			<defs>
				<clipPath id="<?php echo esc_attr( $clip ); ?>">
					<rect width="23.75" height="26.25" fill="white" transform="translate(147.125 16.375)"/>
				</clipPath>
			</defs>
		</svg>
		<button type="button" class="thrives-menu-tools__search" aria-haspopup="dialog" aria-controls="thrives-search" aria-expanded="false">
			<svg class="thrives-menu-tools__glyph" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<circle cx="10.5" cy="10.5" r="6.25" fill="none" stroke="currentColor" stroke-width="1.6"/>
				<path d="M15.2 15.2L20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
			</svg>
			<span class="thrives-menu-tools__label"><?php esc_html_e( 'Search', 'hello-elementor-child' ); ?></span>
		</button>
		<?php $bag_count = thrives_bag_count(); ?>
		<button type="button" class="thrives-menu-tools__cart" aria-haspopup="dialog" aria-controls="thrives-bag" aria-expanded="false" aria-label="<?php echo esc_attr( sprintf( _n( 'Open your bag, %d item', 'Open your bag, %d items', $bag_count, 'hello-elementor-child' ), $bag_count ) ); ?>">
			<svg class="thrives-menu-tools__glyph" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<path d="M6.4 8.4h11.2l.7 11.2H5.7L6.4 8.4z" fill="none" stroke="currentColor" stroke-width="1.5"/>
				<path d="M9 8.4V6.8a3 3 0 0 1 6 0v1.6" fill="none" stroke="currentColor" stroke-width="1.5"/>
			</svg>
			<span class="thrives-menu-tools__live"><?php echo esc_html( thrives_bag_count_text( $bag_count ) ); ?></span>
		</button>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'thrives_menu_tools', 'thrives_menu_tools_shortcode' );

/**
 * Pass the search endpoint to the front-end script.
 */
function thrives_search_localize() {
	if ( ! wp_script_is( 'thrives-slider', 'enqueued' ) ) {
		return;
	}

	wp_localize_script(
		'thrives-slider',
		'thrivesSearch',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'thrives_search_localize', 30 );

/**
 * Whether the search text appears in a string.
 *
 * @param string $haystack Text to search.
 * @param string $needle   Search text.
 * @return bool
 */
function thrives_search_contains( $haystack, $needle ) {
	if ( function_exists( 'mb_stripos' ) ) {
		return false !== mb_stripos( $haystack, $needle, 0, 'UTF-8' );
	}

	return false !== stripos( $haystack, $needle );
}

/**
 * Visible text from a fragment of post HTML.
 *
 * @param string $html HTML fragment.
 * @return string
 */
function thrives_search_plain( $html ) {
	$html = preg_replace( '#<(script|style|noscript)\b[^>]*>.*?</\1>#is', ' ', $html );
	$text = wp_strip_all_tags( $html );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = preg_replace( '/\s+/u', ' ', $text );

	return trim( $text );
}

/**
 * Heading texts from the page, including Elementor heading widgets.
 *
 * @param string $html Post HTML.
 * @return string[]
 */
function thrives_search_headings( $html ) {
	$found = array();

	if ( preg_match_all( '#<h[1-6]\b[^>]*>(.*?)</h[1-6]>#is', $html, $heads ) ) {
		foreach ( $heads[1] as $inner ) {
			$found[] = thrives_search_plain( $inner );
		}
	}

	if ( preg_match_all( '#<([a-z0-9]+)\b[^>]*\bclass="[^"]*\belementor-heading-title\b[^"]*"[^>]*>(.*?)</\1>#is', $html, $widgets ) ) {
		foreach ( $widgets[2] as $inner ) {
			$found[] = thrives_search_plain( $inner );
		}
	}

	return $found;
}

/**
 * Title to show for a match.
 *
 * A page titled "IQ" can still be the right result for "falak" when that
 * name is the heading on the page. Image filenames are ignored.
 *
 * @param WP_Post $post Matched post.
 * @param string  $term Search text.
 * @return string Empty when the match is not visible text.
 */
function thrives_search_display_title( $post, $term ) {
	$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
	if ( thrives_search_contains( $title, $term ) ) {
		return $title;
	}

	$best   = '';
	$length = static function ( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	};

	foreach ( thrives_search_headings( $post->post_content ) as $heading ) {
		if ( '' === $heading || $length( $heading ) > 120 || ! thrives_search_contains( $heading, $term ) ) {
			continue;
		}
		if ( '' === $best || $length( $heading ) < $length( $best ) ) {
			$best = $heading;
		}
	}

	if ( '' !== $best ) {
		return $best;
	}

	if ( thrives_search_contains( thrives_search_plain( $post->post_content ), $term ) ) {
		return $title;
	}

	return '';
}

/**
 * Search published products, blog posts, and pages.
 *
 * @param string $term Search text.
 * @return array<int, array<string, string>>
 */
function thrives_search_results( $term ) {
	$term = trim( $term );
	if ( strlen( $term ) < 2 ) {
		return array();
	}

	$types = array(
		'product' => __( 'Shop', 'hello-elementor-child' ),
		'post'    => __( 'Blog', 'hello-elementor-child' ),
		'page'    => __( 'Page', 'hello-elementor-child' ),
	);
	$items = array();

	foreach ( $types as $type => $label ) {
		if ( ! post_type_exists( $type ) ) {
			continue;
		}

		$query = new WP_Query(
			array(
				'post_type'              => $type,
				's'                      => $term,
				'posts_per_page'         => 4,
				'post_status'            => 'publish',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		foreach ( $query->posts as $found ) {
			$display = thrives_search_display_title( $found, $term );
			if ( '' === $display ) {
				continue;
			}

			$items[] = array(
				'title' => $display,
				'url'   => get_permalink( $found ),
				'label' => $label,
			);
		}
	}

	return $items;
}

/**
 * Ajax search for the header panel.
 */
function thrives_search_ajax() {
	$term = isset( $_REQUEST['term'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['term'] ) ) : '';
	if ( function_exists( 'mb_substr' ) ) {
		$term = mb_substr( $term, 0, 80 );
	} else {
		$term = substr( $term, 0, 80 );
	}

	wp_send_json_success(
		array(
			'items' => thrives_search_results( $term ),
		)
	);
}
add_action( 'wp_ajax_thrives_search', 'thrives_search_ajax' );
add_action( 'wp_ajax_nopriv_thrives_search', 'thrives_search_ajax' );

/**
 * Search dialog, printed once so the header cannot clip it.
 */
function thrives_search_dialog() {
	?>
	<div class="thrives-search" id="thrives-search" hidden>
		<button type="button" class="thrives-search__overlay" aria-label="<?php esc_attr_e( 'Close search', 'hello-elementor-child' ); ?>"></button>
		<div class="thrives-search__panel" role="dialog" aria-modal="true" aria-labelledby="thrives-search-label">
			<div class="thrives-search__top">
				<div class="thrives-search__intro">
					<p class="thrives-search__heading" id="thrives-search-label"><?php esc_html_e( 'Search 4Thrives', 'hello-elementor-child' ); ?></p>
					<p class="thrives-search__sub"><?php esc_html_e( 'Find players, tournaments and more', 'hello-elementor-child' ); ?></p>
				</div>
				<button type="button" class="thrives-search__close" aria-label="<?php esc_attr_e( 'Close search', 'hello-elementor-child' ); ?>">
					<svg viewBox="0 0 14 14" fill="none" aria-hidden="true" focusable="false">
						<path d="M12.2 1.8L7 7M7 7L1.8 12.2M7 7L12.2 12.2M7 7L1.8 1.8" stroke="currentColor" stroke-width="1.4"/>
					</svg>
				</button>
			</div>
			<form class="thrives-search__form" role="search">
				<label class="thrives-search__label" for="thrives-search-input"><?php esc_html_e( 'Search', 'hello-elementor-child' ); ?></label>
				<input class="thrives-search__input" id="thrives-search-input" type="search" name="s" autocomplete="off" placeholder="<?php esc_attr_e( 'What are you looking for?', 'hello-elementor-child' ); ?>" />
			</form>
			<div class="thrives-search__rule"></div>
			<div class="thrives-search__results"></div>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'thrives_search_dialog' );

/**
 * One repeat of the ticker artwork, from the start of "4THRIVES" to the next one.
 *
 * @return string
 */
function thrives_ticker_unit_markup() {
	ob_start();
	?>
	<path class="thrives-ticker__word" fill="#fff" d="M-15.795 34.76V32.14L-7.655 23.02H-2.215V31.56H0.945001V34.76H-2.215V38H-6.295V34.76H-15.795ZM-6.295 31.56V25.82L-11.395 31.56H-6.295ZM7.93781 38V26.52H2.17781V23.12H17.7978V26.52H12.0378V38H7.93781ZM20.0588 38V23.12H24.1788V28.64H32.4788V23.12H36.5988V38H32.4788V32.02H24.1788V38H20.0588ZM43.8936 26.4V29.56H49.6336C51.3136 29.56 51.7736 28.84 51.7736 27.98V27.94C51.7736 27.1 51.3136 26.4 49.6336 26.4H43.8936ZM52.9536 30.84C54.9736 31.3 56.1936 32.52 56.1936 34.7V36.24C56.1936 37.36 56.3136 37.66 56.4336 37.9V38H52.1736C52.1136 37.9 52.0336 37.62 52.0336 36.96V35.74C52.0336 33.82 51.3336 32.94 49.2536 32.94H43.8936V38H39.7736V23.12H49.7936C55.4536 23.12 56.0936 25.48 56.0936 27.1V27.3C56.0936 29.16 54.8136 30.42 52.9536 30.84ZM63.0225 23.12V38H58.9025V23.12H63.0225ZM76.9355 38H71.5155L64.6155 23.12H69.4155L74.2555 34.4L79.1155 23.12H83.5955L76.9355 38ZM85.1877 23.12H98.8077V26.36H89.2477V28.78H98.5077V32.14H89.2477V34.72H98.9277V38H85.1877V23.12ZM109.479 38.26H108.899C101.919 38.26 101.119 35.1 101.119 33.32V33.1H105.599C105.659 33.76 105.939 35.24 109.099 35.24H109.239C112.339 35.24 112.739 34.3 112.739 33.46C112.739 32.58 112.159 32 109.699 31.92L107.719 31.86C102.839 31.72 101.279 29.76 101.279 27.52V27.34C101.279 25.04 102.519 22.94 108.679 22.94H109.359C115.939 22.94 116.839 25.34 116.839 27.3V27.52H112.419C112.319 26.86 111.939 25.88 109.079 25.88H108.879C106.239 25.88 105.619 26.38 105.619 27.2C105.619 27.96 106.159 28.52 108.499 28.62L110.559 28.7C115.859 28.9 117.139 30.64 117.139 33.06V33.3C117.139 35.48 116.139 38.26 109.479 38.26ZM133.416 38H128.636L123.516 23.12H127.936L131.216 33.82L134.336 23.12H139.136L142.276 33.86L145.536 23.12H149.596L144.656 38H139.736L136.576 27.58L133.416 38ZM160.775 32.18L158.075 26.12L155.455 32.18H160.775ZM163.375 38L162.155 35.24H154.115L152.915 38H148.775L155.375 23.12H160.895L167.795 38H163.375ZM169.348 23.12H173.468V34.5H182.568V38H169.348V23.12ZM184.883 23.12H198.503V26.36H188.943V28.78H198.203V32.14H188.943V34.72H198.623V38H184.883V23.12ZM201.414 23.12H215.034V26.36H205.474V28.78H214.734V32.14H205.474V34.72H215.154V38H201.414V23.12Z"/>
	<path class="thrives-ticker__mark" fill="#D30B2F" d="M262.812 31.8477L255.254 31.6367L260.75 36.8164L259.977 37.5898L254.797 32.0938L255.008 39.6523H253.93L254.141 32.0938L248.961 37.5898L248.188 36.8164L253.684 31.6367L246.125 31.8477V30.7695L253.684 31.0156L248.188 25.8242L248.961 25.0625L254.141 30.5586L253.93 23H255.008L254.797 30.5586L259.977 25.0625L260.75 25.8242L255.254 31.0156L262.812 30.8047V31.8477Z"/>
	<path class="thrives-ticker__word" fill="#fff" d="M299.934 38V23.12H310.794C315.054 23.12 316.114 24.98 316.114 26.64V26.86C316.114 28.72 314.494 29.66 313.374 29.8C315.054 30.04 316.854 31.1 316.854 33.48V33.7C316.854 35.72 315.634 38 310.854 38H299.934ZM310.194 26.22H304.054V28.88H310.194C311.434 28.88 311.814 28.28 311.814 27.58V27.54C311.814 26.82 311.414 26.22 310.194 26.22ZM310.514 31.8H304.054V34.74H310.514C311.974 34.74 312.374 34 312.374 33.24V33.16C312.374 32.42 311.974 31.8 310.514 31.8ZM327.278 38.22C319.978 38.22 319.138 33.64 319.138 30.68V23.12H323.258V30.58C323.258 32.28 323.738 34.72 327.518 34.72H327.618C331.418 34.72 331.838 32.28 331.838 30.58V23.12H335.938V30.68C335.938 33.66 334.878 38.22 327.858 38.22H327.278ZM343.132 23.12V38H339.012V23.12H343.132ZM346.305 23.12H350.425V34.5H359.525V38H346.305V23.12ZM363.789 38V26.52H358.029V23.12H373.649V26.52H367.889V38H363.789ZM386.032 38V26.52H380.272V23.12H395.892V26.52H390.132V38H386.032ZM405.925 22.88H406.805C413.765 22.88 415.745 26.98 415.745 30.22V30.82C415.745 34.02 413.765 38.24 406.805 38.24H405.925C398.965 38.24 396.985 34.02 396.985 30.82V30.22C396.985 26.98 398.965 22.88 405.925 22.88ZM411.465 30.38C411.465 28.54 410.565 26.28 406.365 26.28C402.205 26.28 401.265 28.54 401.265 30.38V30.66C401.265 32.46 402.265 34.82 406.365 34.82C410.545 34.82 411.465 32.46 411.465 30.66V30.38ZM428.379 38V26.52H422.619V23.12H438.239V26.52H432.479V38H428.379ZM440.5 38V23.12H444.62V28.64H452.92V23.12H457.04V38H452.92V32.02H444.62V38H440.5ZM464.335 26.4V29.56H470.075C471.755 29.56 472.215 28.84 472.215 27.98V27.94C472.215 27.1 471.755 26.4 470.075 26.4H464.335ZM473.395 30.84C475.415 31.3 476.635 32.52 476.635 34.7V36.24C476.635 37.36 476.755 37.66 476.875 37.9V38H472.615C472.555 37.9 472.475 37.62 472.475 36.96V35.74C472.475 33.82 471.775 32.94 469.695 32.94H464.335V38H460.215V23.12H470.235C475.895 23.12 476.535 25.48 476.535 27.1V27.3C476.535 29.16 475.255 30.42 473.395 30.84ZM483.464 23.12V38H479.344V23.12H483.464ZM497.377 38H491.957L485.057 23.12H489.857L494.697 34.4L499.557 23.12H504.037L497.377 38ZM505.629 23.12H519.249V26.36H509.689V28.78H518.949V32.14H509.689V34.72H519.369V38H505.629V23.12Z"/>
	<path class="thrives-ticker__mark" fill="#D30B2F" d="M567.5 31.8477L559.941 31.6367L565.438 36.8164L564.664 37.5898L559.484 32.0938L559.695 39.6523H558.617L558.828 32.0938L553.648 37.5898L552.875 36.8164L558.371 31.6367L550.812 31.8477V30.7695L558.371 31.0156L552.875 25.8242L553.648 25.0625L558.828 30.5586L558.617 23H559.695L559.484 30.5586L564.664 25.0625L565.438 25.8242L559.941 31.0156L567.5 30.8047V31.8477Z"/>
	<?php
	return ob_get_clean();
}

/**
 * Infinite black ticker bar.
 *
 * @return string
 */
function thrives_ticker_shortcode() {
	$id     = wp_unique_id( 'thrives-ticker-' );
	$period = 619.656;
	$copies = 16;
	$width  = $period * $copies;

	ob_start();
	?>
	<div class="thrives-ticker">
		<p class="thrives-ticker__label"><?php esc_html_e( '4Thrives Walee. Built to thrive.', 'hello-elementor-child' ); ?></p>
		<div class="thrives-ticker__track">
			<svg class="thrives-ticker__art" width="<?php echo esc_attr( (string) $width ); ?>" height="62.6523" viewBox="<?php echo esc_attr( '-15.795 0 ' . $width . ' 62.6523' ); ?>" fill="none" aria-hidden="true" focusable="false">
				<defs>
					<g id="<?php echo esc_attr( $id ); ?>">
						<?php echo thrives_ticker_unit_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG paths. ?>
					</g>
				</defs>
				<?php for ( $i = 0; $i < $copies; $i++ ) : ?>
					<use href="#<?php echo esc_attr( $id ); ?>" x="<?php echo esc_attr( (string) ( $i * $period ) ); ?>"/>
				<?php endfor; ?>
			</svg>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'thrives_ticker', 'thrives_ticker_shortcode' );

/**
 * Price line for a product card, matching "Rs. 4,990".
 *
 * @param WC_Product $product Product.
 * @return string
 */
function thrives_products_price_text( $product ) {
	$raw = $product->get_price();
	if ( '' === $raw ) {
		return '';
	}

	return thrives_bag_money( $raw );
}

/**
 * First visible product category, used as the card label.
 *
 * @param int $product_id Product ID.
 * @return string
 */
function thrives_products_badge( $product_id ) {
	$custom = get_post_meta( $product_id, '_thrives_badge', true );
	if ( is_string( $custom ) && '' !== trim( $custom ) ) {
		return trim( $custom );
	}

	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}

	foreach ( $terms as $term ) {
		if ( 'uncategorized' === $term->slug ) {
			continue;
		}
		return $term->name;
	}

	return '';
}

/**
 * One catalog card. Quick add is AJAX for a simple in-stock product.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function thrives_product_card( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$id    = $product->get_id();
	$name  = $product->get_name();
	$url   = $product->get_permalink();
	$badge = thrives_products_badge( $id );
	$price = thrives_products_price_text( $product );
	$image = $product->get_image_id();
	$ajax  = $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
	$quick = $ajax || ( $product->is_purchasable() && ! $product->is_type( 'simple' ) );

	ob_start();
	?>
	<article class="thrives-product">
		<div class="thrives-product__media">
			<a class="thrives-product__image" href="<?php echo esc_url( $url ); ?>">
				<?php
				if ( $image ) {
					echo wp_get_attachment_image(
						$image,
						'large',
						false,
						array(
							'class' => 'thrives-product__img',
							'alt'   => $name,
						)
					);
				} elseif ( function_exists( 'wc_placeholder_img' ) ) {
					echo wc_placeholder_img( 'large', array( 'class' => 'thrives-product__img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</a>
			<?php if ( '' !== $badge ) : ?>
				<span class="thrives-product__badge"><?php echo esc_html( $badge ); ?></span>
			<?php endif; ?>
			<?php if ( $quick ) : ?>
				<?php if ( $ajax ) : ?>
					<button type="button" class="thrives-product__quick" data-product-id="<?php echo esc_attr( (string) $id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Add %s to cart', 'hello-elementor-child' ), $name ) ); ?>">
						<span class="thrives-product__quick-label"><?php esc_html_e( 'Quick add', 'hello-elementor-child' ); ?></span>
						<span class="thrives-product__mark" aria-hidden="true">
							<svg class="thrives-product__plus" viewBox="0 0 10 10" focusable="false"><path d="M4.2 0H5.8V4.2H10V5.8H5.8V10H4.2V5.8H0V4.2H4.2Z" fill="currentColor"/></svg>
							<svg class="thrives-product__spinner" viewBox="0 0 16 16" focusable="false"><circle cx="8" cy="8" r="6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-dasharray="28 12"/></svg>
							<svg class="thrives-product__tick" viewBox="0 0 16 16" focusable="false"><path d="M3.2 8.2L6.3 11.3L12.8 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</span>
					</button>
				<?php else : ?>
					<a class="thrives-product__quick" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'View %s', 'hello-elementor-child' ), $name ) ); ?>">
						<span class="thrives-product__quick-label"><?php esc_html_e( 'Quick add', 'hello-elementor-child' ); ?></span>
						<span class="thrives-product__mark" aria-hidden="true">
							<svg class="thrives-product__plus" viewBox="0 0 10 10" focusable="false"><path d="M4.2 0H5.8V4.2H10V5.8H5.8V10H4.2V5.8H0V4.2H4.2Z" fill="currentColor"/></svg>
						</span>
					</a>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<div class="thrives-product__meta">
			<a class="thrives-product__name" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a>
			<?php if ( '' !== $price ) : ?>
				<span class="thrives-product__price"><?php echo esc_html( $price ); ?></span>
			<?php endif; ?>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Latest products. slider="yes" slides="3" turns the row into a drag slider.
 *
 * @param array<string, string>|string $atts Shortcode attributes.
 * @return string
 */
function thrives_products_shortcode( $atts ) {
	if ( ! function_exists( 'wc_get_product' ) || ! post_type_exists( 'product' ) ) {
		return '';
	}

	$atts = shortcode_atts(
		array(
			'slider' => 'no',
			'slides' => '4',
			'count'  => '',
		),
		$atts,
		'thrives_products'
	);

	$slider = in_array( strtolower( trim( (string) $atts['slider'] ) ), array( '1', 'yes', 'true', 'on' ), true );
	$slides = (int) $atts['slides'];
	if ( $slides < 1 ) {
		$slides = 4;
	}
	$slides = min( 6, $slides );

	$count = (int) $atts['count'];
	if ( $count < 1 ) {
		$count = $slider ? 12 : 4;
	}
	$count = min( 24, $count );

	$args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	);

	if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$visibility = wc_get_product_visibility_term_ids();
		$hidden     = isset( $visibility['exclude-from-catalog'] ) ? (int) $visibility['exclude-from-catalog'] : 0;
		if ( $hidden ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => array( $hidden ),
					'operator' => 'NOT IN',
				),
			);
		}
	}

	$query = new WP_Query( $args );
	if ( ! $query->have_posts() ) {
		return '';
	}

	$class = 'thrives-products';
	if ( $slider ) {
		$class .= ' is-slider is-slides-' . $slides;
	}

	ob_start();
	?>
	<div class="<?php echo esc_attr( $class ); ?>"<?php echo $slider ? ' tabindex="0" aria-label="' . esc_attr__( 'Products', 'hello-elementor-child' ) . '"' : ''; ?>>
		<?php
		foreach ( $query->posts as $found ) {
			$product = wc_get_product( $found );
			if ( ! $product ) {
				continue;
			}

			echo thrives_product_card( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</div>
	<?php
	wp_reset_postdata();
	return ob_get_clean();
}
add_shortcode( 'thrives_products', 'thrives_products_shortcode' );

/**
 * Cart endpoint for the product cards.
 */
function thrives_products_localize() {
	if ( ! wp_script_is( 'thrives-slider', 'enqueued' ) || ! class_exists( 'WC_AJAX' ) ) {
		return;
	}

	wp_localize_script(
		'thrives-slider',
		'thrivesProducts',
		array(
			'ajaxUrl' => WC_AJAX::get_endpoint( 'add_to_cart' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'thrives_products_localize', 30 );

/**
 * WooCommerce cart, when the session is available.
 *
 * @return WC_Cart|null
 */
function thrives_bag_cart() {
	if ( ! function_exists( 'WC' ) ) {
		return null;
	}

	$wc = WC();
	if ( ! $wc || ! isset( $wc->cart ) || ! $wc->cart ) {
		return null;
	}

	return $wc->cart;
}

/**
 * Units currently in the bag.
 *
 * @return int
 */
function thrives_bag_count() {
	$cart = thrives_bag_cart();
	if ( ! $cart ) {
		return 0;
	}

	return (int) $cart->get_cart_contents_count();
}

/**
 * Badge text. The circle only fits two digits.
 *
 * @param int $count Item count.
 * @return string
 */
function thrives_bag_count_text( $count ) {
	$count = (int) $count;
	if ( $count > 99 ) {
		return '99+';
	}

	return (string) $count;
}

/**
 * Format an amount as "Rs. 4,990".
 *
 * @param float|string $amount Price amount.
 * @return string
 */
function thrives_bag_money( $amount ) {
	if ( ! function_exists( 'wc_get_price_decimals' ) ) {
		return '';
	}

	$decimals  = (int) wc_get_price_decimals();
	$formatted = number_format( (float) $amount, $decimals, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
	$suffix    = wc_get_price_decimal_separator() . str_repeat( '0', $decimals );
	if ( $decimals > 0 && strlen( $formatted ) > strlen( $suffix ) && substr( $formatted, -strlen( $suffix ) ) === $suffix ) {
		$formatted = substr( $formatted, 0, -strlen( $suffix ) );
	}

	$symbol = html_entity_decode( wp_strip_all_tags( get_woocommerce_currency_symbol() ), ENT_QUOTES, 'UTF-8' );
	$symbol = trim( $symbol );
	if ( 'PKR' === get_woocommerce_currency() || '₨' === $symbol || false !== stripos( $symbol, 'rs' ) ) {
		$symbol = 'Rs.';
	}

	return $symbol . ' ' . $formatted;
}

/**
 * Delivery amount, or "Free" when there is no charge.
 *
 * @param float|string $amount Delivery amount.
 * @return string
 */
function thrives_delivery_money( $amount ) {
	if ( (float) $amount <= 0 ) {
		return __( 'Free', 'hello-elementor-child' );
	}

	return thrives_bag_money( $amount );
}

/**
 * Visible variation values, "Black / Red / L".
 *
 * @param WC_Product $product Cart product.
 * @return string
 */
function thrives_bag_variant_text( $product ) {
	$parts = array();
	if ( $product->is_type( 'variation' ) ) {
		foreach ( $product->get_variation_attributes() as $name => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}

			$taxonomy = str_replace( 'attribute_', '', (string) $name );
			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				$parts[] = ( $term && ! is_wp_error( $term ) ) ? $term->name : $value;
			} else {
				$parts[] = $value;
			}
		}
	}

	$text = implode( ' / ', $parts );
	if ( function_exists( 'thrives_personal_join' ) ) {
		$text = thrives_personal_join( $text, thrives_personal_product_text( $product ) );
	}

	return $text;
}

/**
 * Product title without the variation suffix.
 *
 * @param WC_Product $product Cart product.
 * @return string
 */
function thrives_bag_item_name( $product ) {
	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		if ( $parent ) {
			return $parent->get_name();
		}
	}

	return $product->get_name();
}

/**
 * Scrolling bag contents: line items, subtotal, and actions.
 *
 * @return string
 */
function thrives_bag_main_html() {
	$cart = thrives_bag_cart();
	$items = $cart ? $cart->get_cart() : array();

	ob_start();
	?>
	<div class="thrives-bag__main">
		<?php if ( empty( $items ) ) : ?>
			<p class="thrives-bag__empty"><?php esc_html_e( 'Your bag is empty.', 'hello-elementor-child' ); ?></p>
		<?php else : ?>
			<div class="thrives-bag__items">
				<?php
				foreach ( $items as $key => $item ) {
					$product = isset( $item['data'] ) ? $item['data'] : null;
					if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
						continue;
					}

					$qty   = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
					$max   = (int) $product->get_max_purchase_quantity();
					$name  = thrives_bag_item_name( $product );
					$url   = $product->get_permalink( $item );
					$image = $product->get_image_id();
					if ( ! $image && $product->is_type( 'variation' ) ) {
						$parent = wc_get_product( $product->get_parent_id() );
						$image  = $parent ? $parent->get_image_id() : 0;
					}
					$variant = thrives_bag_variant_text( $product );
					$price   = thrives_bag_money( $product->get_price() );
					?>
					<article class="thrives-bag__item" data-key="<?php echo esc_attr( (string) $key ); ?>" data-qty="<?php echo esc_attr( (string) $qty ); ?>" data-max="<?php echo esc_attr( (string) $max ); ?>">
						<a class="thrives-bag__media" href="<?php echo esc_url( $url ); ?>">
							<?php
							if ( $image ) {
								echo wp_get_attachment_image(
									$image,
									'woocommerce_thumbnail',
									false,
									array(
										'class' => 'thrives-bag__img',
										'alt'   => $name,
									)
								);
							} elseif ( function_exists( 'wc_placeholder_img' ) ) {
								echo wc_placeholder_img( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</a>
						<div class="thrives-bag__info">
							<div class="thrives-bag__row">
								<a class="thrives-bag__name" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a>
								<?php if ( '' !== $price ) : ?>
									<span class="thrives-bag__price"><?php echo esc_html( $price ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== $variant ) : ?>
								<p class="thrives-bag__variant"><?php echo esc_html( $variant ); ?></p>
							<?php endif; ?>
							<div class="thrives-bag__controls">
								<div class="thrives-bag__qty">
									<button type="button" class="thrives-bag__step" data-bag-delta="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'hello-elementor-child' ); ?>" <?php disabled( $qty <= 1 ); ?>>−</button>
									<span class="thrives-bag__num"><?php echo esc_html( (string) $qty ); ?></span>
									<button type="button" class="thrives-bag__step" data-bag-delta="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'hello-elementor-child' ); ?>" <?php disabled( $max > 0 && $qty >= $max ); ?>>+</button>
								</div>
								<button type="button" class="thrives-bag__remove" data-bag-remove="1"><?php esc_html_e( 'Remove', 'hello-elementor-child' ); ?></button>
							</div>
						</div>
					</article>
					<?php
				}
				?>
			</div>
			<div class="thrives-bag__foot">
				<div class="thrives-bag__sub">
					<span class="thrives-bag__sub-label"><?php esc_html_e( 'Subtotal', 'hello-elementor-child' ); ?></span>
					<span class="thrives-bag__sub-price"><?php echo esc_html( thrives_bag_money( method_exists( $cart, 'get_displayed_subtotal' ) ? $cart->get_displayed_subtotal() : $cart->get_subtotal() ) ); ?></span>
				</div>
				<a class="thrives-bag__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php echo esc_html( thrives_store_preview() ? __( 'Checkout preview →', 'hello-elementor-child' ) : __( 'Checkout →', 'hello-elementor-child' ) ); ?></a>
				<a class="thrives-bag__view" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View bag', 'hello-elementor-child' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/**
 * Keep the drawer and the header count in step with WooCommerce fragments.
 *
 * @param array<string, string> $fragments Cart fragments.
 * @return array<string, string>
 */
function thrives_bag_fragments( $fragments ) {
	$count = thrives_bag_count();
	$fragments['.thrives-bag__main']        = thrives_bag_main_html();
	$fragments['.thrives-menu-tools__live'] = '<span class="thrives-menu-tools__live">' . esc_html( thrives_bag_count_text( $count ) ) . '</span>';
	if ( function_exists( 'thrives_cart_html' ) ) {
		$fragments['.thrives-cart'] = thrives_cart_html();
	}

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'thrives_bag_fragments' );

/**
 * Change a line quantity. Zero removes the line.
 */
function thrives_bag_ajax() {
	check_ajax_referer( 'thrives_bag', 'nonce' );

	$cart = thrives_bag_cart();
	if ( ! $cart ) {
		wp_send_json_error();
	}

	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$qty = isset( $_POST['quantity'] ) ? (int) wp_unslash( $_POST['quantity'] ) : 0;
	$items = $cart->get_cart();
	if ( '' === $key || ! isset( $items[ $key ] ) ) {
		wp_send_json_error();
	}

	if ( $qty < 1 ) {
		$cart->remove_cart_item( $key );
	} else {
		$product = isset( $items[ $key ]['data'] ) ? $items[ $key ]['data'] : null;
		$max     = ( $product && is_a( $product, 'WC_Product' ) ) ? (int) $product->get_max_purchase_quantity() : -1;
		if ( $max > 0 && $qty > $max ) {
			$qty = $max;
		}
		$cart->set_quantity( $key, $qty, true );
	}

	wp_send_json_success(
		array(
			'html'  => thrives_bag_main_html(),
			'count' => thrives_bag_count_text( thrives_bag_count() ),
			'cart'  => function_exists( 'thrives_cart_html' ) ? thrives_cart_html() : '',
		)
	);
}
add_action( 'wc_ajax_thrives_bag', 'thrives_bag_ajax' );

/**
 * Cart drawer, printed once so the header cannot clip it.
 */
function thrives_bag_dialog() {
	?>
	<div class="thrives-bag" id="thrives-bag" hidden>
		<button type="button" class="thrives-bag__overlay" aria-label="<?php esc_attr_e( 'Close bag', 'hello-elementor-child' ); ?>"></button>
		<div class="thrives-bag__panel" role="dialog" aria-modal="true" aria-labelledby="thrives-bag-label">
			<div class="thrives-bag__head">
				<p class="thrives-bag__title" id="thrives-bag-label"><?php esc_html_e( 'Your bag', 'hello-elementor-child' ); ?></p>
				<button type="button" class="thrives-bag__close" aria-label="<?php esc_attr_e( 'Close bag', 'hello-elementor-child' ); ?>">
					<svg viewBox="0 0 14 14" fill="none" aria-hidden="true" focusable="false">
						<path d="M12.2 1.8L7 7M7 7L1.8 12.2M7 7L12.2 12.2M7 7L1.8 1.8" stroke="currentColor" stroke-width="1.4"/>
					</svg>
				</button>
			</div>
			<?php if ( thrives_store_preview() ) : ?>
				<p class="thrives-bag__notice"><?php esc_html_e( 'STORE PREVIEW - Sample products & prices. No purchases.', 'hello-elementor-child' ); ?></p>
			<?php endif; ?>
			<?php echo thrives_bag_main_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'thrives_bag_dialog' );

/**
 * Quantity endpoint for the cart drawer.
 */
function thrives_bag_localize() {
	if ( ! wp_script_is( 'thrives-slider', 'enqueued' ) || ! class_exists( 'WC_AJAX' ) ) {
		return;
	}

	wp_localize_script(
		'thrives-slider',
		'thrivesBag',
		array(
			'ajaxUrl' => WC_AJAX::get_endpoint( 'thrives_bag' ),
			'nonce'   => wp_create_nonce( 'thrives_bag' ),
			'preview' => thrives_store_preview() ? 1 : 0,
			'i18n'    => array(
				'added' => thrives_store_preview()
					? __( 'Added to your preview bag.', 'hello-elementor-child' )
					: __( 'Added to your bag.', 'hello-elementor-child' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'thrives_bag_localize', 30 );
