<?php
/**
 * Light or dark header, and the announcement bar above it.
 *
 * The bar is turned off under Appearance → Customize → Header.
 * A page, post, or product uses the light menu from its Header setting.
 */

/**
 * Pages, posts, and products can choose a menu.
 *
 * @return string[]
 */
function thrives_header_style_types() {
	return array( 'page', 'post', 'product' );
}

/**
 * The content being viewed, including shop, cart, and checkout.
 *
 * @return int
 */
function thrives_header_context_id() {
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return (int) wc_get_page_id( 'shop' );
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return (int) wc_get_page_id( 'cart' );
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return (int) wc_get_page_id( 'checkout' );
	}
	if ( is_singular( thrives_header_style_types() ) ) {
		return (int) get_queried_object_id();
	}

	return 0;
}

/**
 * Saved light/dark choice for one post, or empty when unset.
 *
 * @param int $id Post ID.
 * @return string
 */
function thrives_header_stored_style( $id ) {
	$id = (int) $id;
	if ( $id < 1 ) {
		return '';
	}

	$stored = get_post_meta( $id, '_thrives_header_style', true );
	if ( 'light' === $stored || 'dark' === $stored ) {
		return $stored;
	}

	$settings = get_post_meta( $id, '_elementor_page_settings', true );
	if ( is_array( $settings ) && isset( $settings['thrives_header_style'] ) && ( 'light' === $settings['thrives_header_style'] || 'dark' === $settings['thrives_header_style'] ) ) {
		return $settings['thrives_header_style'];
	}

	return '';
}

/**
 * Whether this view uses the white menu.
 * Single product, cart, and checkout default to light.
 *
 * @return bool
 */
function thrives_header_is_light() {
	$id     = thrives_header_context_id();
	$stored = thrives_header_stored_style( $id );

	if ( 'dark' === $stored ) {
		return false;
	}
	if ( 'light' === $stored ) {
		return true;
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		return true;
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return true;
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return true;
	}

	return false;
}

/**
 * @param string[] $classes Body classes.
 * @return string[]
 */
function thrives_header_body_class( $classes ) {
	if ( thrives_header_is_light() ) {
		$classes[] = 'thrives-header-light';
	}
	if ( thrives_topbar_enabled() && '' !== thrives_topbar_text() ) {
		$classes[] = 'thrives-has-topbar';
	}
	if ( is_front_page() ) {
		$classes[] = 'thrives-has-banner';
	}

	return $classes;
}
add_filter( 'body_class', 'thrives_header_body_class' );

/**
 * @return bool
 */
function thrives_topbar_enabled() {
	return (bool) get_theme_mod( 'thrives_topbar_enabled', true );
}

/**
 * Announcement line. Empty hides the bar.
 *
 * @return string
 */
function thrives_topbar_text() {
	$text = get_theme_mod( 'thrives_topbar_text', '4THRIVES WALEE — GAMING. CULTURE. COMMUNITY.' );
	return is_string( $text ) ? trim( $text ) : '';
}

/**
 * Print the bar before the Elementor header.
 */
function thrives_topbar() {
	if ( ! thrives_topbar_enabled() ) {
		return;
	}
	$text = thrives_topbar_text();
	if ( '' === $text ) {
		return;
	}

	echo '<div class="thrives-topbar"><p>' . esc_html( $text ) . '</p></div>';
}
add_action( 'wp_body_open', 'thrives_topbar', 1 );

/**
 * Customize → Header.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function thrives_header_customizer( $wp_customize ) {
	$wp_customize->add_section(
		'thrives_header',
		array(
			'title'    => __( 'Header', 'hello-elementor-child' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'thrives_topbar_enabled',
		array(
			'default'           => true,
			'sanitize_callback' => static function ( $value ) {
				return (bool) $value;
			},
		)
	);
	$wp_customize->add_control(
		'thrives_topbar_enabled',
		array(
			'label'   => __( 'Show the top bar', 'hello-elementor-child' ),
			'section' => 'thrives_header',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'thrives_topbar_text',
		array(
			'default'           => '4THRIVES WALEE — GAMING. CULTURE. COMMUNITY.',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'thrives_topbar_text',
		array(
			'label'   => __( 'Top bar text', 'hello-elementor-child' ),
			'section' => 'thrives_header',
			'type'    => 'text',
		)
	);

	$wp_customize->add_section(
		'thrives_store',
		array(
			'title'       => __( 'Store', 'hello-elementor-child' ),
			'description' => __( 'Preview mode shows sample/no-purchase notices around the bag, cart, shop, and checkout. Turn it off when the store goes live.', 'hello-elementor-child' ),
			'priority'    => 31,
		)
	);

	$wp_customize->add_setting(
		'thrives_store_preview',
		array(
			'default'           => true,
			'sanitize_callback' => static function ( $value ) {
				return (bool) rest_sanitize_boolean( $value );
			},
		)
	);
	$wp_customize->add_control(
		'thrives_store_preview',
		array(
			'label'       => __( 'Store preview mode', 'hello-elementor-child' ),
			'description' => __( 'Uncheck this when going live to hide preview notices and use live labels (Add to bag, Checkout, Order summary, and so on).', 'hello-elementor-child' ),
			'section'     => 'thrives_store',
			'type'        => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'thrives_header_customizer' );

/**
 * Header choice on the page editor.
 */
function thrives_header_meta_box() {
	foreach ( thrives_header_style_types() as $type ) {
		add_meta_box(
			'thrives_header_style',
			__( 'Header', 'hello-elementor-child' ),
			'thrives_header_meta_box_render',
			$type,
			'side',
			'default'
		);
	}
}
add_action( 'add_meta_boxes', 'thrives_header_meta_box' );

/**
 * @param WP_Post $post Post.
 */
function thrives_header_meta_box_render( $post ) {
	$style = get_post_meta( $post->ID, '_thrives_header_style', true );
	wp_nonce_field( 'thrives_header_style', 'thrives_header_style_nonce' );
	?>
	<p>
		<label for="thrives-header-style"><?php esc_html_e( 'Menu', 'hello-elementor-child' ); ?></label><br>
		<select id="thrives-header-style" name="thrives_header_style">
			<option value="" <?php selected( $style, '' ); ?>><?php esc_html_e( 'Dark', 'hello-elementor-child' ); ?></option>
			<option value="light" <?php selected( $style, 'light' ); ?>><?php esc_html_e( 'Light', 'hello-elementor-child' ); ?></option>
		</select>
	</p>
	<?php
}

/**
 * @param int $post_id Post id.
 */
function thrives_header_meta_box_save( $post_id ) {
	if ( ! isset( $_POST['thrives_header_style_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['thrives_header_style_nonce'] ) ), 'thrives_header_style' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$style = isset( $_POST['thrives_header_style'] ) ? sanitize_key( wp_unslash( $_POST['thrives_header_style'] ) ) : '';
	if ( 'light' === $style ) {
		update_post_meta( $post_id, '_thrives_header_style', 'light' );
		return;
	}
	delete_post_meta( $post_id, '_thrives_header_style' );
}
add_action( 'save_post', 'thrives_header_meta_box_save' );

/**
 * The same choice inside Elementor page settings.
 *
 * @param \Elementor\Core\Base\Document $document Document.
 */
function thrives_header_elementor_controls( $document ) {
	if ( ! class_exists( '\Elementor\Controls_Manager' ) || ! is_object( $document ) || ! method_exists( $document, 'get_main_id' ) ) {
		return;
	}
	$post = get_post( (int) $document->get_main_id() );
	if ( ! $post || ! in_array( $post->post_type, thrives_header_style_types(), true ) ) {
		return;
	}

	$document->start_controls_section(
		'thrives_header_section',
		array(
			'label' => __( 'Header', 'hello-elementor-child' ),
			'tab'   => \Elementor\Controls_Manager::TAB_SETTINGS,
		)
	);
	$document->add_control(
		'thrives_header_style',
		array(
			'label'   => __( 'Menu', 'hello-elementor-child' ),
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => array(
				''      => __( 'Dark', 'hello-elementor-child' ),
				'light' => __( 'Light', 'hello-elementor-child' ),
			),
			'default' => '',
		)
	);
	$document->end_controls_section();
}
add_action( 'elementor/documents/register_controls', 'thrives_header_elementor_controls' );
