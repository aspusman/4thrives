<?php
/**
 * Hero slider shortcode and dashboard settings.
 *
 * Shortcode: [thrives_slider]
 */

/**
 * Sample slide used until settings are saved.
 *
 * @return array<string, mixed>
 */
function thrives_slider_default_settings() {
	return array(
		'autoplay' => 1,
		'interval' => 6,
		'slides'   => array(
			array(
				'image_id'    => 0,
				'eyebrow'     => '4THRIVES WALEE',
				'line_1'      => 'THE NEXT',
				'line_2'      => 'GENERATION',
				'button_text' => 'Explore',
				'button_url'  => home_url( '/shop/' ),
			),
		),
	);
}

/**
 * Saved settings, or the sample slide when nothing has been stored yet.
 *
 * @return array<string, mixed>
 */
function thrives_slider_get_settings() {
	$saved    = get_option( 'thrives_slider_settings', false );
	$defaults = thrives_slider_default_settings();

	if ( ! is_array( $saved ) ) {
		return $defaults;
	}

	$interval = isset( $saved['interval'] ) ? (int) $saved['interval'] : $defaults['interval'];
	$interval = max( 2, min( 30, $interval ) );

	$slides = array();
	if ( ! empty( $saved['slides'] ) && is_array( $saved['slides'] ) ) {
		foreach ( $saved['slides'] as $slide ) {
			if ( ! is_array( $slide ) ) {
				continue;
			}
			$slides[] = array(
				'image_id'        => isset( $slide['image_id'] ) ? absint( $slide['image_id'] ) : 0,
				'mobile_image_id' => isset( $slide['mobile_image_id'] ) ? absint( $slide['mobile_image_id'] ) : 0,
				'eyebrow'         => isset( $slide['eyebrow'] ) ? sanitize_text_field( $slide['eyebrow'] ) : '',
				'line_1'          => isset( $slide['line_1'] ) ? sanitize_text_field( $slide['line_1'] ) : '',
				'line_2'          => isset( $slide['line_2'] ) ? sanitize_text_field( $slide['line_2'] ) : '',
				'button_text'     => isset( $slide['button_text'] ) ? sanitize_text_field( $slide['button_text'] ) : '',
				'button_url'      => isset( $slide['button_url'] ) ? esc_url_raw( $slide['button_url'] ) : '',
			);
		}
	}

	return array(
		'autoplay' => empty( $saved['autoplay'] ) ? 0 : 1,
		'interval' => $interval,
		'slides'   => $slides,
	);
}

/**
 * Front-end script for the hero slider and the mobile menu drawer.
 */
function thrives_slider_register_assets() {
	wp_enqueue_script(
		'thrives-slider',
		get_stylesheet_directory_uri() . '/assets/js/thrives-slider.js',
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'thrives_slider_register_assets' );

/**
 * Banner image markup.
 *
 * @param int    $image_id Attachment id.
 * @param bool   $active   First slide.
 * @param string $class    Image class.
 * @return string
 */
function thrives_slider_image_html( $image_id, $active, $class ) {
	if ( ! $image_id ) {
		return '';
	}

	$url = wp_get_attachment_image_url( (int) $image_id, 'full' );
	if ( ! $url ) {
		return '';
	}

	return sprintf(
		'<img class="%1$s" src="%2$s" alt="" decoding="async" loading="%3$s" fetchpriority="%4$s" draggable="false" />',
		esc_attr( $class ),
		esc_url( $url ),
		$active ? 'eager' : 'lazy',
		$active ? 'high' : 'low'
	);
}

/**
 * Render one slide.
 *
 * @param array<string, mixed> $slide Slide fields.
 * @param int                  $index Slide index.
 */
function thrives_slider_render_slide( $slide, $index ) {
	$active    = 0 === $index;
	$image_id  = isset( $slide['image_id'] ) ? (int) $slide['image_id'] : 0;
	$mobile_id = isset( $slide['mobile_image_id'] ) ? (int) $slide['mobile_image_id'] : 0;
	$has_pair  = $image_id && $mobile_id && $image_id !== $mobile_id;
	$image     = thrives_slider_image_html( $image_id ? $image_id : $mobile_id, $active, $has_pair ? 'thrives-slider__media thrives-slider__media--desk' : 'thrives-slider__media' );
	$mobile    = $has_pair ? thrives_slider_image_html( $mobile_id, $active, 'thrives-slider__media thrives-slider__media--phone' ) : '';

	// Perf: each device downloads only its own banner (classes and layout unchanged).
	// Phones get a 1px placeholder for the desktop image, desktops get one for the phone image.
	if ( $has_pair ) {
		$blank  = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
		$image  = $image ? '<picture style="display:contents"><source media="(max-width: 767px)" srcset="' . $blank . '">' . $image . '</picture>' : '';
		$mobile = $mobile ? '<picture style="display:contents"><source media="(min-width: 768px)" srcset="' . $blank . '">' . $mobile . '</picture>' : '';
	}

	$lines = array();
	if ( '' !== $slide['line_1'] ) {
		$lines[] = $slide['line_1'];
	}
	if ( '' !== $slide['line_2'] ) {
		$lines[] = $slide['line_2'];
	}
	?>
	<article class="thrives-slider__slide<?php echo $active ? ' is-active' : ''; ?>" <?php echo $active ? '' : 'inert'; ?> aria-hidden="<?php echo $active ? 'false' : 'true'; ?>">
		<?php if ( $image ) : ?>
			<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in thrives_slider_image_html(). ?>
		<?php endif; ?>
		<?php if ( $mobile ) : ?>
			<?php echo $mobile; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in thrives_slider_image_html(). ?>
		<?php endif; ?>
		<div class="thrives-slider__shade" aria-hidden="true"></div>
		<div class="thrives-slider__content">
			<?php if ( '' !== $slide['eyebrow'] ) : ?>
				<p class="thrives-slider__eyebrow"><?php echo esc_html( $slide['eyebrow'] ); ?></p>
			<?php endif; ?>
			<?php if ( $lines ) : ?>
				<h2 class="thrives-slider__title">
					<?php foreach ( $lines as $line ) : ?>
						<span><?php echo esc_html( $line ); ?></span>
					<?php endforeach; ?>
				</h2>
			<?php endif; ?>
			<?php if ( '' !== $slide['button_text'] && '' !== $slide['button_url'] ) : ?>
				<a class="thrives-slider__cta" href="<?php echo esc_url( $slide['button_url'] ); ?>"><?php echo esc_html( $slide['button_text'] ); ?></a>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/**
 * [thrives_slider] markup.
 *
 * @return string
 */
function thrives_slider_shortcode() {
	$settings = thrives_slider_get_settings();
	$slides   = $settings['slides'];

	if ( ! $slides ) {
		return '';
	}

	wp_enqueue_script( 'thrives-slider' );

	$count    = count( $slides );
	$autoplay = ! empty( $settings['autoplay'] ) && $count > 1;
	$interval = (int) $settings['interval'] * 1000;

	ob_start();
	?>
	<section
		class="thrives-slider<?php echo $autoplay ? ' is-playing' : ' is-paused'; ?>"
		data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
		data-interval="<?php echo esc_attr( (string) $interval ); ?>"
		data-count="<?php echo esc_attr( (string) $count ); ?>"
		style="--thrives-interval: <?php echo esc_attr( (string) $interval ); ?>ms;"
		role="region"
		aria-roledescription="<?php esc_attr_e( 'carousel', 'hello-elementor-child' ); ?>"
		aria-label="<?php esc_attr_e( 'Featured', 'hello-elementor-child' ); ?>"
	>
		<div class="thrives-slider__viewport">
			<?php
			foreach ( $slides as $index => $slide ) {
				thrives_slider_render_slide( $slide, (int) $index );
			}
			?>
		</div>

		<button type="button" class="thrives-slider__arrow thrives-slider__arrow--prev" aria-label="<?php esc_attr_e( 'Previous slide', 'hello-elementor-child' ); ?>">
			<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false">
				<path fill="currentColor" d="M12.6 3.4 11.2 2l-8 8 8 8 1.4-1.4L6 10z"/>
			</svg>
		</button>
		<button type="button" class="thrives-slider__arrow thrives-slider__arrow--next" aria-label="<?php esc_attr_e( 'Next slide', 'hello-elementor-child' ); ?>">
			<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false">
				<path fill="currentColor" d="M7.4 3.4 8.8 2l8 8-8 8-1.4-1.4L14 10z"/>
			</svg>
		</button>

		<div class="thrives-slider__footer">
			<div class="thrives-slider__progress" role="progressbar" aria-valuemin="1" aria-valuemax="<?php echo esc_attr( (string) $count ); ?>" aria-valuenow="1" aria-label="<?php esc_attr_e( 'Slide progress', 'hello-elementor-child' ); ?>">
				<?php for ( $segment = 0; $segment < $count; $segment++ ) : ?>
					<span class="thrives-slider__progress-segment<?php echo 0 === $segment ? ' is-active' : ''; ?>">
						<span class="thrives-slider__progress-fill"></span>
					</span>
				<?php endfor; ?>
			</div>
			<p class="thrives-slider__count">
				<span data-current><?php echo esc_html( sprintf( '%02d', 1 ) ); ?></span><span class="thrives-slider__slash" aria-hidden="true">/</span><span data-total><?php echo esc_html( sprintf( '%02d', $count ) ); ?></span>
			</p>
			<button type="button" class="thrives-slider__pause" aria-pressed="<?php echo $autoplay ? 'false' : 'true'; ?>" aria-label="<?php echo $autoplay ? esc_attr__( 'Pause slides', 'hello-elementor-child' ) : esc_attr__( 'Play slides', 'hello-elementor-child' ); ?>">
				<svg class="thrives-slider__icon-pause" viewBox="0 0 27 27" width="27" height="27" aria-hidden="true" focusable="false">
					<path fill="currentColor" d="M11.4 9h1.1v9h-1.1zm4.1 0h1.1v9h-1.1z"/>
				</svg>
				<svg class="thrives-slider__icon-play" viewBox="0 0 27 27" width="27" height="27" aria-hidden="true" focusable="false">
					<path fill="currentColor" d="M11 9.2v8.6l7-4.3z"/>
				</svg>
			</button>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'thrives_slider', 'thrives_slider_shortcode' );

/**
 * Dashboard menu.
 */
function thrives_slider_admin_menu() {
	add_menu_page(
		__( 'Hero Slider', 'hello-elementor-child' ),
		__( 'Hero Slider', 'hello-elementor-child' ),
		'manage_options',
		'thrives-slider',
		'thrives_slider_render_admin_page',
		'dashicons-images-alt2',
		58
	);
}
add_action( 'admin_menu', 'thrives_slider_admin_menu' );

/**
 * Admin assets for the settings screen.
 *
 * @param string $hook_suffix Current admin page.
 */
function thrives_slider_admin_assets( $hook_suffix ) {
	if ( 'toplevel_page_thrives-slider' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style(
		'thrives-slider-admin',
		get_stylesheet_directory_uri() . '/assets/css/thrives-slider-admin.css',
		array(),
		wp_get_theme()->get( 'Version' )
	);
	wp_enqueue_script(
		'thrives-hero-media',
		get_stylesheet_directory_uri() . '/assets/js/thrives-hero-media.js',
		array( 'jquery' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'admin_enqueue_scripts', 'thrives_slider_admin_assets' );

/**
 * Persist settings from the dashboard form.
 */
function thrives_slider_handle_save() {
	if ( empty( $_POST['thrives_slider_nonce'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['thrives_slider_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'thrives_slider_save' ) ) {
		return;
	}

	$raw      = isset( $_POST['thrives_slider'] ) ? wp_unslash( $_POST['thrives_slider'] ) : array();
	$raw      = is_array( $raw ) ? $raw : array();
	$interval = isset( $raw['interval'] ) ? (int) $raw['interval'] : 6;
	$slides   = array();

	if ( ! empty( $raw['slides'] ) && is_array( $raw['slides'] ) ) {
		foreach ( $raw['slides'] as $slide ) {
			if ( ! is_array( $slide ) ) {
				continue;
			}

			$clean = array(
				'image_id'        => isset( $slide['image_id'] ) ? absint( $slide['image_id'] ) : 0,
				'mobile_image_id' => isset( $slide['mobile_image_id'] ) ? absint( $slide['mobile_image_id'] ) : 0,
				'eyebrow'         => isset( $slide['eyebrow'] ) ? sanitize_text_field( $slide['eyebrow'] ) : '',
				'line_1'          => isset( $slide['line_1'] ) ? sanitize_text_field( $slide['line_1'] ) : '',
				'line_2'          => isset( $slide['line_2'] ) ? sanitize_text_field( $slide['line_2'] ) : '',
				'button_text'     => isset( $slide['button_text'] ) ? sanitize_text_field( $slide['button_text'] ) : '',
				'button_url'      => isset( $slide['button_url'] ) ? esc_url_raw( $slide['button_url'] ) : '',
			);

			$has_content = $clean['image_id'] || $clean['mobile_image_id'] || $clean['eyebrow'] || $clean['line_1'] || $clean['line_2'] || $clean['button_text'];
			if ( $has_content ) {
				$slides[] = $clean;
			}
		}
	}

	update_option(
		'thrives_slider_settings',
		array(
			'autoplay' => empty( $raw['autoplay'] ) ? 0 : 1,
			'interval' => max( 2, min( 30, $interval ) ),
			'slides'   => $slides,
		)
	);

	wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=thrives-slider' ) ) );
	exit;
}
add_action( 'admin_init', 'thrives_slider_handle_save' );

/**
 * One slide card in the settings form.
 *
 * @param int                  $index  Row index.
 * @param array<string, mixed> $slide  Slide fields.
 */
/**
 * One image picker inside a slide card.
 *
 * @param string $name      Field name.
 * @param string $key       image_id or mobile_image_id.
 * @param int    $image_id  Attachment id.
 * @param string $label     Field label.
 * @param string $help      Short note.
 */
function thrives_slider_admin_image_field( $name, $key, $image_id, $label, $help ) {
	$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
	?>
	<div class="thrives-admin-slide__shot">
		<span class="thrives-admin-slide__label"><?php echo esc_html( $label ); ?></span>
		<img class="thrives-admin-slide__preview" alt="" src="<?php echo esc_url( $image_url ); ?>" <?php echo $image_url ? '' : 'hidden'; ?> />
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $image_id ); ?>" data-image-id />
		<button type="button" class="button thrives-hero-pick"><?php esc_html_e( 'Select image', 'hello-elementor-child' ); ?></button>
		<button type="button" class="button-link thrives-hero-clear" <?php echo $image_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove image', 'hello-elementor-child' ); ?></button>
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * One slide card in the settings form.
 *
 * @param int                  $index  Row index.
 * @param array<string, mixed> $slide  Slide fields.
 */
function thrives_slider_admin_slide_fields( $index, $slide ) {
	$image_id  = isset( $slide['image_id'] ) ? (int) $slide['image_id'] : 0;
	$mobile_id = isset( $slide['mobile_image_id'] ) ? (int) $slide['mobile_image_id'] : 0;
	$name      = 'thrives_slider[slides][' . (int) $index . ']';
	?>
	<div class="thrives-admin-slide">
		<div class="thrives-admin-slide__media">
			<?php
			thrives_slider_admin_image_field( $name, 'image_id', $image_id, __( 'Image', 'hello-elementor-child' ), '' );
			thrives_slider_admin_image_field(
				$name,
				'mobile_image_id',
				$mobile_id,
				__( 'Mobile image', 'hello-elementor-child' ),
				__( 'Optional. Phones use this. The main image is used when it is empty.', 'hello-elementor-child' )
			);
			?>
		</div>
		<div class="thrives-admin-slide__fields">
			<label>
				<span><?php esc_html_e( 'Red label', 'hello-elementor-child' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[eyebrow]" value="<?php echo esc_attr( $slide['eyebrow'] ?? '' ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Heading line 1', 'hello-elementor-child' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[line_1]" value="<?php echo esc_attr( $slide['line_1'] ?? '' ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Heading line 2', 'hello-elementor-child' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[line_2]" value="<?php echo esc_attr( $slide['line_2'] ?? '' ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Button text', 'hello-elementor-child' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[button_text]" value="<?php echo esc_attr( $slide['button_text'] ?? '' ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Button link', 'hello-elementor-child' ); ?></span>
				<input type="url" name="<?php echo esc_attr( $name ); ?>[button_url]" value="<?php echo esc_attr( $slide['button_url'] ?? '' ); ?>" placeholder="https://" />
			</label>
		</div>
		<div class="thrives-admin-slide__actions">
			<button type="button" class="button thrives-admin-up"><?php esc_html_e( 'Up', 'hello-elementor-child' ); ?></button>
			<button type="button" class="button thrives-admin-down"><?php esc_html_e( 'Down', 'hello-elementor-child' ); ?></button>
			<button type="button" class="button-link-delete thrives-admin-remove"><?php esc_html_e( 'Delete slide', 'hello-elementor-child' ); ?></button>
		</div>
	</div>
	<?php
}

/**
 * Settings screen.
 */
function thrives_slider_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$settings = thrives_slider_get_settings();
	$slides = $settings['slides'];
	if ( ! $slides ) {
		$slides = array(
			array(
				'image_id'        => 0,
				'mobile_image_id' => 0,
				'eyebrow'         => '',
				'line_1'          => '',
				'line_2'          => '',
				'button_text'     => '',
				'button_url'      => '',
			),
		);
	}
	?>
	<div class="wrap thrives-admin">
		<h1><?php esc_html_e( 'Hero Slider', 'hello-elementor-child' ); ?></h1>
		<?php if ( ! empty( $_GET['updated'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Slider settings saved.', 'hello-elementor-child' ); ?></p></div>
		<?php endif; ?>
		<p class="thrives-admin__intro">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: shortcode */
					__( 'Add the slider with the shortcode %s. Put it in a full-width Elementor Shortcode widget.', 'hello-elementor-child' ),
					'<code>[thrives_slider]</code>'
				),
				array( 'code' => array() )
			);
			?>
		</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'thrives_slider_save', 'thrives_slider_nonce' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Autoplay', 'hello-elementor-child' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="thrives_slider[autoplay]" value="1" <?php checked( ! empty( $settings['autoplay'] ) ); ?> />
							<?php esc_html_e( 'Advance slides automatically', 'hello-elementor-child' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="thrives-slider-interval"><?php esc_html_e( 'Seconds per slide', 'hello-elementor-child' ); ?></label></th>
					<td>
						<input id="thrives-slider-interval" type="number" min="2" max="30" step="1" name="thrives_slider[interval]" value="<?php echo esc_attr( (string) $settings['interval'] ); ?>" />
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Slides', 'hello-elementor-child' ); ?></h2>
			<div id="thrives-admin-slides">
				<?php
				foreach ( array_values( $slides ) as $index => $slide ) {
					thrives_slider_admin_slide_fields( (int) $index, $slide );
				}
				?>
			</div>

			<p>
				<button type="button" class="button button-secondary" id="thrives-admin-add"><?php esc_html_e( 'Add slide', 'hello-elementor-child' ); ?></button>
			</p>

			<?php submit_button( __( 'Save slider', 'hello-elementor-child' ) ); ?>
		</form>

		<template id="thrives-admin-slide-template">
			<?php thrives_slider_admin_slide_fields( 9999, array() ); ?>
		</template>
	</div>
	<?php
}