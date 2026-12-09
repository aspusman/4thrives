<?php
/**
 * Header mega menus driven by Appearance → Menus.
 *
 * A top-level item with children opens a panel.
 * Child style "Link" is the left list. "Product" is a product card.
 * "Feature" is a large image card (title, line under it, optional button).
 */

/**
 * Swap in the mega walker for the Elementor header menu.
 *
 * @param array $args Menu args.
 * @return array
 */
function thrives_mega_menu_args( $args ) {
	if ( empty( $args['menu_class'] ) || false === strpos( $args['menu_class'], 'elementor-nav-menu' ) ) {
		return $args;
	}

	$args['walker'] = new Thrives_Mega_Walker();

	return $args;
}
add_filter( 'wp_nav_menu_args', 'thrives_mega_menu_args', 20 );

/**
 * Walker that keeps Elementor's top-level markup and renders children as a panel.
 */
class Thrives_Mega_Walker extends Walker_Nav_Menu {

	/**
	 * Menu items grouped by parent id.
	 *
	 * @var array<int, array<int, WP_Post>>
	 */
	private $by_parent = array();

	/**
	 * The second Elementor render is the mobile drawer.
	 *
	 * @var bool
	 */
	private $is_dropdown = false;

	/**
	 * Index children before the list is printed.
	 *
	 * @param array $elements Menu items.
	 * @param int   $max_depth Depth.
	 * @param mixed ...$args Menu args.
	 * @return string
	 */
	public function walk( $elements, $max_depth, ...$args ) {
		$this->by_parent = array();
		foreach ( $elements as $element ) {
			$parent                         = isset( $element->menu_item_parent ) ? (int) $element->menu_item_parent : 0;
			$this->by_parent[ $parent ][] = $element;
		}

		$menu_args         = isset( $args[0] ) ? $args[0] : null;
		$menu_id           = is_object( $menu_args ) && isset( $menu_args->menu_id ) ? (string) $menu_args->menu_id : '';
		$this->is_dropdown = 0 === strpos( $menu_id, 'menu-2-' );

		return parent::walk( $elements, $max_depth, ...$args );
	}

	/**
	 * Children are printed inside the parent panel.
	 *
	 * @param string $output Markup.
	 * @param int    $depth Depth.
	 * @param mixed  $args Args.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * @param string $output Markup.
	 * @param int    $depth Depth.
	 * @param mixed  $args Args.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * @param string  $output Markup.
	 * @param WP_Post $item Item.
	 * @param int     $depth Depth.
	 * @param mixed   $args Args.
	 * @param int     $id Id.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		if ( $depth > 0 ) {
			return;
		}

		$classes   = empty( $item->classes ) ? array() : (array) $item->classes;
		$classes[] = 'menu-item-' . $item->ID;
		$children  = isset( $this->by_parent[ (int) $item->ID ] ) ? $this->by_parent[ (int) $item->ID ] : array();
		$drawer    = ( $children && $this->is_dropdown ) ? thrives_mega_drawer_list( $children ) : '';
		$has_panel = $children && ( ! $this->is_dropdown || '' !== $drawer );
		if ( $has_panel ) {
			$classes[] = 'menu-item-has-children';
			$classes[] = 'thrives-mega';
		}

		$class_names = implode( ' ', array_map( 'esc_attr', array_filter( $classes ) ) );
		$output     .= '<li class="' . $class_names . '">';

		$link_class = 'elementor-item';
		if ( in_array( 'current-menu-item', $classes, true ) || in_array( 'current_page_item', $classes, true ) ) {
			$link_class .= ' elementor-item-active';
		}
		if ( '#' === $item->url ) {
			$link_class .= ' elementor-item-anchor';
		}

		$title = apply_filters( 'the_title', $item->title, $item->ID );
		$output .= '<a class="' . esc_attr( $link_class ) . '" href="' . esc_url( $item->url ) . '"';
		if ( in_array( 'current-menu-item', $classes, true ) ) {
			$output .= ' aria-current="page"';
		}
		if ( $this->is_dropdown ) {
			$output .= ' tabindex="-1"';
		}
		$output .= '>' . esc_html( $title ) . '</a>';

		if ( ! $has_panel ) {
			return;
		}

		if ( $this->is_dropdown ) {
			$output .= $drawer;
			return;
		}

		$output .= thrives_mega_panel( $item, $children );
	}

	/**
	 * @param string  $output Markup.
	 * @param WP_Post $item Item.
	 * @param int     $depth Depth.
	 * @param mixed   $args Args.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		if ( $depth > 0 ) {
			return;
		}
		$output .= "</li>\n";
	}
}

/**
 * How a menu item should render inside a panel.
 *
 * @param WP_Post $item Menu item.
 * @return string link|product|feature
 */
function thrives_mega_item_style( $item ) {
	$style = get_post_meta( $item->ID, '_thrives_menu_style', true );
	if ( in_array( $style, array( 'link', 'product', 'feature' ), true ) ) {
		return $style;
	}
	if ( isset( $item->object ) && 'product' === $item->object ) {
		return 'product';
	}

	return 'link';
}

/**
 * Simple list used inside the mobile drawer.
 *
 * @param array<int, WP_Post> $children Child items.
 * @return string
 */
function thrives_mega_drawer_list( $children ) {
	$items = '';
	foreach ( $children as $child ) {
		if ( 'feature' === thrives_mega_item_style( $child ) ) {
			continue;
		}
		$url = isset( $child->url ) ? (string) $child->url : '';
		if ( '' === $url || '#' === $url ) {
			continue;
		}
		$title  = apply_filters( 'the_title', $child->title, $child->ID );
		$items .= '<li class="menu-item"><a class="elementor-item" href="' . esc_url( $url ) . '" tabindex="-1">' . esc_html( $title ) . '</a></li>';
	}
	if ( '' === $items ) {
		return '';
	}

	return '<ul class="thrives-mega__sub">' . $items . '</ul>';
}

/**
 * Desktop panel.
 *
 * @param WP_Post             $parent Parent item.
 * @param array<int, WP_Post> $children Child items.
 * @return string
 */
function thrives_mega_panel( $parent, $children ) {
	$links    = array();
	$products = array();
	$features = array();

	foreach ( $children as $child ) {
		$style = thrives_mega_item_style( $child );
		if ( 'feature' === $style ) {
			$features[] = $child;
		} elseif ( 'product' === $style ) {
			$products[] = $child;
		} else {
			$links[] = $child;
		}
	}

	$label = get_post_meta( $parent->ID, '_thrives_menu_label', true );
	if ( ! is_string( $label ) || '' === trim( $label ) ) {
		$label = __( 'Category', 'hello-elementor-child' );
	}

	$html  = '<div class="thrives-mega__panel">';
	$html .= '<div class="thrives-mega__inner">';
	$html .= '<div class="thrives-mega__links">';
	$html .= '<p class="thrives-mega__label">' . esc_html( $label ) . '</p>';
	if ( $links ) {
		$html .= '<div class="thrives-mega__list">';
		foreach ( $links as $link ) {
			$title = apply_filters( 'the_title', $link->title, $link->ID );
			$html .= '<a class="thrives-mega__row" href="' . esc_url( $link->url ) . '"><span>' . esc_html( $title ) . '</span><svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M4 12L12 4M6.5 4H12V9.5" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a>';
		}
		$html .= '</div>';
	}
	$html .= '</div>';

	if ( $products || $features ) {
		$cards = $features ? $features : $products;
		$html .= '<div class="thrives-mega__cards' . ( $features ? ' is-features' : '' ) . '">';
		foreach ( $cards as $card ) {
			$html .= $features ? thrives_mega_feature_card( $card ) : thrives_mega_product_card( $card );
		}
		$html .= '</div>';
	}

	$html .= '</div></div>';

	return $html;
}

/**
 * Product card for a menu item.
 *
 * @param WP_Post $item Menu item.
 * @return string
 */
function thrives_mega_product_card( $item ) {
	$product = ( 'product' === $item->object && function_exists( 'wc_get_product' ) ) ? wc_get_product( (int) $item->object_id ) : null;
	$name    = $product ? $product->get_name() : apply_filters( 'the_title', $item->title, $item->ID );
	$price   = ( $product && function_exists( 'thrives_products_price_text' ) ) ? thrives_products_price_text( $product ) : '';
	$badge   = ( $product && function_exists( 'thrives_products_badge' ) ) ? thrives_products_badge( $product->get_id() ) : '';
	$image   = thrives_mega_image_html( $item, $product ? $product->get_image_id() : 0, $name );

	$html  = '<a class="thrives-mega__card" href="' . esc_url( $item->url ) . '">';
	$html .= '<span class="thrives-mega__media">' . $image;
	if ( '' !== $badge ) {
		$html .= '<span class="thrives-mega__badge">' . esc_html( $badge ) . '</span>';
	}
	$html .= '</span>';
	$html .= '<span class="thrives-mega__card-meta"><span class="thrives-mega__card-name">' . esc_html( $name ) . '</span>';
	if ( '' !== $price ) {
		$html .= '<span class="thrives-mega__card-price">' . esc_html( $price ) . '</span>';
	}
	$html .= '</span></a>';

	return $html;
}

/**
 * Large image card.
 *
 * @param WP_Post $item Menu item.
 * @return string
 */
function thrives_mega_feature_card( $item ) {
	$title  = apply_filters( 'the_title', $item->title, $item->ID );
	$kicker = get_post_meta( $item->ID, '_thrives_menu_kicker', true );
	$button = get_post_meta( $item->ID, '_thrives_menu_button', true );
	$src    = thrives_mega_image_url( $item, 0 );

	$html = '<a class="thrives-mega__feature" href="' . esc_url( $item->url ) . '">';
	if ( $src ) {
		$html .= '<img class="thrives-mega__feature-img" src="' . esc_url( $src ) . '" alt="">';
	}
	$html .= '<span class="thrives-mega__feature-shade"></span>';
	$html .= '<span class="thrives-mega__feature-copy">';
	$html .= '<span class="thrives-mega__feature-title">' . esc_html( $title ) . '</span>';
	if ( is_string( $kicker ) && '' !== trim( $kicker ) ) {
		$html .= '<span class="thrives-mega__feature-sub">' . esc_html( $kicker ) . '</span>';
	}
	$html .= '</span>';
	if ( is_string( $button ) && '' !== trim( $button ) ) {
		$html .= '<span class="thrives-mega__feature-button">' . esc_html( $button ) . '</span>';
	}
	$html .= '</a>';

	return $html;
}

/**
 * Image markup for a card.
 *
 * @param WP_Post $item Menu item.
 * @param int     $fallback_id Attachment from the linked product.
 * @param string  $alt Alt text.
 * @return string
 */
function thrives_mega_image_html( $item, $fallback_id, $alt ) {
	$image_id = (int) get_post_meta( $item->ID, '_thrives_menu_image', true );
	if ( ! $image_id ) {
		$image_id = (int) $fallback_id;
	}
	if ( ! $image_id ) {
		return '';
	}

	return wp_get_attachment_image(
		$image_id,
		'large',
		false,
		array(
			'class' => 'thrives-mega__img',
			'alt'   => $alt,
		)
	);
}

/**
 * Image URL for a feature background.
 *
 * @param WP_Post $item Menu item.
 * @param int     $fallback_id Attachment id.
 * @return string
 */
function thrives_mega_image_url( $item, $fallback_id ) {
	$image_id = (int) get_post_meta( $item->ID, '_thrives_menu_image', true );
	if ( ! $image_id && 'post_type' === $item->type ) {
		$image_id = (int) get_post_thumbnail_id( (int) $item->object_id );
	}
	if ( ! $image_id ) {
		$image_id = (int) $fallback_id;
	}
	if ( ! $image_id ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $image_id, 'large' );

	return $url ? $url : '';
}

/**
 * Fields on each item in Appearance → Menus.
 *
 * @param int     $item_id Item id.
 * @param WP_Post $item Item.
 * @param int     $depth Depth.
 */
function thrives_mega_menu_fields( $item_id, $item, $depth ) {
	$style  = get_post_meta( $item_id, '_thrives_menu_style', true );
	$kicker = get_post_meta( $item_id, '_thrives_menu_kicker', true );
	$button = get_post_meta( $item_id, '_thrives_menu_button', true );
	$image  = (int) get_post_meta( $item_id, '_thrives_menu_image', true );
	$label  = get_post_meta( $item_id, '_thrives_menu_label', true );
	$thumb  = $image ? wp_get_attachment_image_url( $image, 'thumbnail' ) : '';

	wp_nonce_field( 'thrives_mega_menu', 'thrives_mega_nonce' );
	?>
	<p class="description description-wide thrives-mega-field">
		<label for="thrives-menu-style-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Mega menu style', 'hello-elementor-child' ); ?></label><br>
		<select id="thrives-menu-style-<?php echo esc_attr( (string) $item_id ); ?>" name="thrives_menu_style[<?php echo esc_attr( (string) $item_id ); ?>]">
			<option value="" <?php selected( $style, '' ); ?>><?php esc_html_e( 'Automatic', 'hello-elementor-child' ); ?></option>
			<option value="link" <?php selected( $style, 'link' ); ?>><?php esc_html_e( 'Link (left list)', 'hello-elementor-child' ); ?></option>
			<option value="product" <?php selected( $style, 'product' ); ?>><?php esc_html_e( 'Product card', 'hello-elementor-child' ); ?></option>
			<option value="feature" <?php selected( $style, 'feature' ); ?>><?php esc_html_e( 'Feature card', 'hello-elementor-child' ); ?></option>
		</select>
	</p>
	<?php if ( 0 === (int) $depth ) : ?>
		<p class="description description-wide thrives-mega-field">
			<label for="thrives-menu-label-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Panel label', 'hello-elementor-child' ); ?></label><br>
			<input id="thrives-menu-label-<?php echo esc_attr( (string) $item_id ); ?>" type="text" class="widefat" name="thrives_menu_label[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( is_string( $label ) ? $label : '' ); ?>" placeholder="<?php esc_attr_e( 'Category', 'hello-elementor-child' ); ?>">
		</p>
	<?php endif; ?>
	<p class="description description-wide thrives-mega-field">
		<label for="thrives-menu-kicker-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Line under the title', 'hello-elementor-child' ); ?></label><br>
		<input id="thrives-menu-kicker-<?php echo esc_attr( (string) $item_id ); ?>" type="text" class="widefat" name="thrives_menu_kicker[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( is_string( $kicker ) ? $kicker : '' ); ?>" placeholder="<?php esc_attr_e( 'Pakistan / PUBG Mobile', 'hello-elementor-child' ); ?>">
	</p>
	<p class="description description-wide thrives-mega-field">
		<label for="thrives-menu-button-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Feature button label', 'hello-elementor-child' ); ?></label><br>
		<input id="thrives-menu-button-<?php echo esc_attr( (string) $item_id ); ?>" type="text" class="widefat" name="thrives_menu_button[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( is_string( $button ) ? $button : '' ); ?>">
	</p>
	<p class="description description-wide thrives-mega-field">
		<label for="thrives-menu-image-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Image', 'hello-elementor-child' ); ?></label><br>
		<?php if ( $thumb ) : ?>
			<img src="<?php echo esc_url( $thumb ); ?>" alt="" style="display:block;width:60px;height:60px;object-fit:cover;margin:6px 0;">
		<?php endif; ?>
		<input id="thrives-menu-image-<?php echo esc_attr( (string) $item_id ); ?>" type="number" min="0" class="small-text" name="thrives_menu_image[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( (string) $image ); ?>">
		<button type="button" class="button thrives-mega-pick" data-target="thrives-menu-image-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Select image', 'hello-elementor-child' ); ?></button>
	</p>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'thrives_mega_menu_fields', 10, 3 );

/**
 * Save the menu item fields.
 *
 * @param int $menu_id Menu term id.
 * @param int $item_id Item id.
 */
function thrives_mega_menu_save( $menu_id, $item_id ) {
	if ( ! isset( $_POST['thrives_mega_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['thrives_mega_nonce'] ) ), 'thrives_mega_menu' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$style = isset( $_POST['thrives_menu_style'][ $item_id ] ) ? sanitize_key( wp_unslash( $_POST['thrives_menu_style'][ $item_id ] ) ) : '';
	if ( ! in_array( $style, array( '', 'link', 'product', 'feature' ), true ) ) {
		$style = '';
	}
	update_post_meta( $item_id, '_thrives_menu_style', $style );

	$kicker = isset( $_POST['thrives_menu_kicker'][ $item_id ] ) ? sanitize_text_field( wp_unslash( $_POST['thrives_menu_kicker'][ $item_id ] ) ) : '';
	$button = isset( $_POST['thrives_menu_button'][ $item_id ] ) ? sanitize_text_field( wp_unslash( $_POST['thrives_menu_button'][ $item_id ] ) ) : '';
	$label  = isset( $_POST['thrives_menu_label'][ $item_id ] ) ? sanitize_text_field( wp_unslash( $_POST['thrives_menu_label'][ $item_id ] ) ) : '';
	$image  = isset( $_POST['thrives_menu_image'][ $item_id ] ) ? absint( $_POST['thrives_menu_image'][ $item_id ] ) : 0;

	update_post_meta( $item_id, '_thrives_menu_kicker', $kicker );
	update_post_meta( $item_id, '_thrives_menu_button', $button );
	update_post_meta( $item_id, '_thrives_menu_label', $label );
	update_post_meta( $item_id, '_thrives_menu_image', $image );
}
add_action( 'wp_update_nav_menu_item', 'thrives_mega_menu_save', 10, 2 );

/**
 * Media picker on the Menus screen.
 *
 * @param string $hook Screen hook.
 */
function thrives_mega_menu_admin( $hook ) {
	if ( 'nav-menus.php' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_add_inline_script(
		'jquery',
		"document.addEventListener('click',function(event){var button=event.target.closest('.thrives-mega-pick');if(!button||!window.wp||!wp.media){return;}event.preventDefault();var input=document.getElementById(button.getAttribute('data-target'));if(!input){return;}var frame=wp.media({title:'Menu image',multiple:false,library:{type:'image'}});frame.on('select',function(){var file=frame.state().get('selection').first().toJSON();input.value=file.id;});frame.open();});"
	);
}
add_action( 'admin_enqueue_scripts', 'thrives_mega_menu_admin' );

/**
 * Add the designed children once, when Shop or Esports has none yet.
 */
function thrives_mega_seed() {
	if ( ! is_admin() || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	if ( '1' === get_option( 'thrives_mega_seeded' ) ) {
		return;
	}
	if ( isset( $_POST['save_menu'] ) || isset( $_POST['menu-item'] ) ) {
		return;
	}

	$menus = wp_get_nav_menus();
	if ( ! $menus ) {
		return;
	}

	foreach ( $menus as $menu ) {
		$items = wp_get_nav_menu_items( $menu->term_id );
		if ( ! $items ) {
			continue;
		}
		$parents = array();
		foreach ( $items as $item ) {
			$parents[ (int) $item->menu_item_parent ] = true;
		}
		foreach ( $items as $item ) {
			if ( 0 !== (int) $item->menu_item_parent || ! empty( $parents[ (int) $item->ID ] ) ) {
				continue;
			}
			$title = strtolower( trim( wp_strip_all_tags( $item->title ) ) );
			if ( 'shop' === $title ) {
				thrives_mega_seed_shop( (int) $menu->term_id, (int) $item->ID );
			} elseif ( 'esports' === $title ) {
				thrives_mega_seed_esports( (int) $menu->term_id, (int) $item->ID );
			}
		}
	}

	update_option( 'thrives_mega_seeded', '1' );
}
add_action( 'admin_init', 'thrives_mega_seed' );

/**
 * @param int $menu_id Menu id.
 * @param int $parent Parent item id.
 */
function thrives_mega_seed_shop( $menu_id, $parent ) {
	update_post_meta( $parent, '_thrives_menu_label', 'Category' );

	$links = array(
		array( 'Shop All', 'shop' ),
		array( 'New Drop', 'new-drop' ),
		array( 'Apparel', 'apparel' ),
		array( 'Gaming', 'gaming' ),
		array( 'Accessories', 'accessories' ),
	);
	foreach ( $links as $link ) {
		if ( 'shop' === $link[1] ) {
			thrives_mega_add_custom( $menu_id, $parent, $link[0], function_exists( 'thrives_cart_shop_url' ) ? thrives_cart_shop_url() : home_url( '/shop/' ), 'link' );
			continue;
		}
		$term = get_term_by( 'slug', $link[1], 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			thrives_mega_add_term( $menu_id, $parent, $link[0], $term );
		} else {
			thrives_mega_add_custom( $menu_id, $parent, $link[0], home_url( '/shop/' ), 'link' );
		}
	}

	$product_slugs = array(
		array( '4t-wordmark-tee' ),
		array( 'competition-jersey', '4t-competition-jersey' ),
		array( '4t-essential-hoodie' ),
		array( '4t-bottle' ),
	);
	foreach ( $product_slugs as $slugs ) {
		foreach ( $slugs as $slug ) {
			$product = get_page_by_path( $slug, OBJECT, 'product' );
			if ( $product ) {
				thrives_mega_add_product( $menu_id, $parent, (int) $product->ID );
				break;
			}
		}
	}
}

/**
 * The first seed looked for the wrong jersey address, so add it once.
 */
function thrives_mega_repair_jersey() {
	if ( ! is_admin() || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	if ( '1' === get_option( 'thrives_mega_jersey' ) ) {
		return;
	}
	if ( isset( $_POST['save_menu'] ) || isset( $_POST['menu-item'] ) ) {
		return;
	}

	$product = get_page_by_path( 'competition-jersey', OBJECT, 'product' );
	if ( ! $product ) {
		$product = get_page_by_path( '4t-competition-jersey', OBJECT, 'product' );
	}
	if ( ! $product ) {
		return;
	}

	$menus = wp_get_nav_menus();
	if ( ! $menus ) {
		return;
	}

	$done = false;
	foreach ( $menus as $menu ) {
		$items = wp_get_nav_menu_items( $menu->term_id );
		if ( ! $items ) {
			continue;
		}

		$shop_id   = 0;
		$tee_order = 0;
		foreach ( $items as $item ) {
			$title = strtolower( trim( wp_strip_all_tags( $item->title ) ) );
			if ( 0 === (int) $item->menu_item_parent && 'shop' === $title ) {
				$shop_id = (int) $item->ID;
			}
		}
		if ( ! $shop_id ) {
			continue;
		}

		$has_jersey = false;
		foreach ( $items as $item ) {
			if ( (int) $item->menu_item_parent !== $shop_id ) {
				continue;
			}
			if ( 'product' === $item->object && (int) $item->object_id === (int) $product->ID ) {
				$has_jersey = true;
			}
			if ( false !== strpos( strtolower( wp_strip_all_tags( $item->title ) ), 'wordmark' ) ) {
				$tee_order = (int) $item->menu_order;
			}
		}
		if ( $has_jersey ) {
			$done = true;
			continue;
		}

		$item_id = thrives_mega_add_product( (int) $menu->term_id, $shop_id, (int) $product->ID );
		if ( ! $item_id ) {
			continue;
		}
		if ( $tee_order ) {
			$target = $tee_order + 1;
			foreach ( $items as $item ) {
				if ( (int) $item->menu_order >= $target ) {
					wp_update_post(
						array(
							'ID'         => (int) $item->ID,
							'menu_order' => (int) $item->menu_order + 1,
						)
					);
				}
			}
			wp_update_post(
				array(
					'ID'         => (int) $item_id,
					'menu_order' => $target,
				)
			);
		}
		$done = true;
	}

	if ( $done ) {
		update_option( 'thrives_mega_jersey', '1' );
	}
}
add_action( 'admin_init', 'thrives_mega_repair_jersey' );

/**
 * @param int $menu_id Menu id.
 * @param int $parent Parent item id.
 */
function thrives_mega_seed_esports( $menu_id, $parent ) {
	update_post_meta( $parent, '_thrives_menu_label', 'Category' );
	foreach ( array( 'All', 'Team', 'Tournaments', 'Culture', 'Merch' ) as $title ) {
		thrives_mega_add_custom( $menu_id, $parent, $title, '#', 'link' );
	}
	thrives_mega_add_custom( $menu_id, $parent, 'Meet the Five.', '#', 'feature', 'Pakistan / PUBG Mobile' );
	thrives_mega_add_custom( $menu_id, $parent, 'Meet the Five.', '#', 'feature', 'Pakistan / PUBG Mobile' );
}

/**
 * @param int    $menu_id Menu id.
 * @param int    $parent Parent item id.
 * @param string $title Title.
 * @param string $url URL.
 * @param string $style Style.
 * @param string $kicker Kicker.
 */
function thrives_mega_add_custom( $menu_id, $parent, $title, $url, $style, $kicker = '' ) {
	$item_id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => $title,
			'menu-item-url'       => $url,
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'custom',
			'menu-item-parent-id' => $parent,
		)
	);
	if ( ! is_wp_error( $item_id ) && $item_id ) {
		update_post_meta( $item_id, '_thrives_menu_style', $style );
		if ( '' !== $kicker ) {
			update_post_meta( $item_id, '_thrives_menu_kicker', $kicker );
		}
	}
}

/**
 * @param int     $menu_id Menu id.
 * @param int     $parent Parent item id.
 * @param string  $title Title.
 * @param WP_Term $term Term.
 */
function thrives_mega_add_term( $menu_id, $parent, $title, $term ) {
	$item_id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => $title,
			'menu-item-object'    => 'product_cat',
			'menu-item-object-id' => (int) $term->term_id,
			'menu-item-type'      => 'taxonomy',
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent,
		)
	);
	if ( ! is_wp_error( $item_id ) && $item_id ) {
		update_post_meta( $item_id, '_thrives_menu_style', 'link' );
	}
}

/**
 * @param int $menu_id Menu id.
 * @param int $parent Parent item id.
 * @param int $product_id Product id.
 * @return int
 */
function thrives_mega_add_product( $menu_id, $parent, $product_id ) {
	$item_id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => get_the_title( $product_id ),
			'menu-item-object'    => 'product',
			'menu-item-object-id' => $product_id,
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent,
		)
	);
	if ( is_wp_error( $item_id ) || ! $item_id ) {
		return 0;
	}

	update_post_meta( $item_id, '_thrives_menu_style', 'product' );

	return (int) $item_id;
}
