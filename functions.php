<?php
/**
 * Enqueue the child theme stylesheet.
 */
function hello_elementor_child_enqueue_styles() {
	wp_enqueue_style(
		'hello-elementor-child-style',
		get_stylesheet_uri(),
		[ 'hello-elementor-theme-style' ],
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'hello_elementor_child_enqueue_styles', 20 );



/**
 * Whether the store is still in preview mode (sample copy, no-purchase notices).
 * Turn off under Appearance → Customize → Store when going live.
 *
 * @return bool
 */
function thrives_store_preview() {
	return (bool) rest_sanitize_boolean( get_theme_mod( 'thrives_store_preview', true ) );
}


require_once get_stylesheet_directory() . '/inc/thrives-slider.php';
require_once get_stylesheet_directory() . '/inc/thrives-menu-tools.php';
require_once get_stylesheet_directory() . '/meet-team-functions.php';
require_once get_stylesheet_directory() . '/inc/thrives-cart.php';
require_once get_stylesheet_directory() . '/inc/thrives-checkout.php';
require_once get_stylesheet_directory() . '/inc/thrives-shop.php';
require_once get_stylesheet_directory() . '/inc/thrives-product.php';
require_once get_stylesheet_directory() . '/inc/thrives-personalize.php';
require_once get_stylesheet_directory() . '/inc/thrives-seed.php';
require_once get_stylesheet_directory() . '/inc/thrives-mega-menu.php';
require_once get_stylesheet_directory() . '/inc/thrives-header.php';
require_once get_stylesheet_directory() . '/inc/thrives-order-statuses.php';





/*  team grid use on different pages shortcode  */
require_once get_stylesheet_directory() . '/shortcodes/team_cards.php';

/*  Shortcode for tournament results */
require_once get_stylesheet_directory() . '/shortcodes/tournament_results.php'; 




//Get Blog post 



/**
 * 4THRIVES - DYNAMIC WORDPRESS POSTS GRID
 *
 * Shortcode: [fourthrives_more_posts]
 *
 * Features:
 * - Latest 3 published WordPress posts
 * - Featured imagesf
 * - Post categories
 * - Post titles
 * - Clickable post cards
 * - Responsive desktop, tablet, and mobile layout
 *
 * Removed:
 * - All / Team / Tournament / Culture navigation
 * - MORE 4THRIVES heading
 * - EXPLORE button
 */

add_shortcode('fourthrives_more_posts', function () {

    $posts = new WP_Query([
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => 3,
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);

    ob_start();
    ?>

    <section class="ft-more-posts">

        <div class="ft-post-grid">

            <?php if ($posts->have_posts()): ?>

                <?php while ($posts->have_posts()): $posts->the_post(); ?>

                    <article class="ft-post-card">

                        <a href="<?php echo esc_url(get_permalink()); ?>">

                            <div class="ft-post-image">

                                <?php
                                if (has_post_thumbnail()) {
                                    the_post_thumbnail('large', [
                                        'loading' => 'lazy',
                                    ]);
                                }
                                ?>

                            </div>

                            <div class="ft-post-content">

                                <span class="ft-post-category">
                                    <?php
                                    $categories = get_the_category();

                                    if (!empty($categories)) {
                                        echo esc_html($categories[0]->name);
                                    }
                                    ?>
                                </span>

                                <h3>
                                    <?php echo esc_html(get_the_title()); ?>
                                </h3>

                            </div>

                        </a>

                    </article>

                <?php endwhile; ?>

                <?php wp_reset_postdata(); ?>

            <?php else: ?>

                <p>No posts available.</p>

            <?php endif; ?>

        </div>

    </section>

    <style>

    /* MAIN SECTION */
    .ft-more-posts {
        width: 100%;
    }

    /* POSTS GRID */
    .ft-post-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
    }

    /* POST CARD */
    .ft-post-card {
        min-width: 0;
    }

    .ft-post-card > a {
        display: block;
        text-decoration: none;
    }

    /* FEATURED IMAGE */
    .ft-post-image {
        width: 100%;
        aspect-ratio: 1.32;
        background: #e8eeee;
        overflow: hidden;
    }

    .ft-post-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    /* POST CONTENT */
    .ft-post-content {
        padding-top: 12px;
    }

    /* POST CATEGORY */
    .ft-post-category {
        display: block;
        color: #80939a;
        font-size: 11px;
        text-transform: uppercase;
        margin-bottom: 4px;
    }

    /* POST TITLE */
    .ft-post-card h3 {
        margin: 0;
        font-size: clamp(15px, 1.4vw, 20px);
        font-weight: 900;
        line-height: 1.2;
        text-transform: uppercase;
        color: #080808;
    }

    /* TABLET */
    @media (max-width: 1024px) {
        .ft-post-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
    }

    /* MOBILE */
    @media (max-width: 767px) {
        .ft-post-grid {
            grid-template-columns: 1fr;
            gap: 28px;
        }

        .ft-post-card h3 {
            font-size: 19px;
        }
    }

    </style>

    <?php

    return ob_get_clean();
});




//tournament section 

/**
 * 4THRIVES - ESPORTS CALENDAR
 *
 * Shortcode:
 * [fourthrives_calendar]
 *
 * Features:
 * - Custom post type
 * - ACF integration
 * - Dynamic tournament cards
 * - Optional featured image backgrounds
 * - Watch and Details links
 * - Responsive desktop/tablet/mobile design
 * - Editable WordPress display ordering
 * - No JavaScript or animations
 */

/* =====================================
   1. REGISTER CUSTOM POST TYPE
===================================== */

add_action('init', function () {

    register_post_type('ft_tournament', [
        'labels' => [
            'name'          => 'Esports Calendar',
            'singular_name' => 'Tournament',
            'add_new_item'  => 'Add New Tournament',
            'edit_item'     => 'Edit Tournament',
            'all_items'     => 'All Tournaments',
        ],
        'public'       => true,
        'has_archive'  => true,
        'show_in_rest' => true,
        'menu_icon'    => 'dashicons-calendar-alt',
        'supports'     => [
            'title',
            'editor',
            'thumbnail',
            'page-attributes',
        ],
        'rewrite' => [
            'slug' => 'esports-calendar',
        ],
    ]);
});


/* =====================================
   2. CALENDAR SHORTCODE
===================================== */

add_shortcode('fourthrives_calendar', function ($atts) {

    $atts = shortcode_atts([
        'limit'       => 2,
    ], $atts, 'fourthrives_calendar');

    $limit = max(1, min(20, absint($atts['limit'])));

    $query = new WP_Query([
		'post_type'      => 'ft_tournament',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,

		// ACF True / False field stores 1 when enabled.
		'meta_query' => [
				[
					'key'     => 'calander',
					'value'   => '1',
					'compare' => '=',
				],
			],

		'orderby' => [
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		],

		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	]);

    $archive_url = get_post_type_archive_link('ft_tournament');

    ob_start();
    ?>

    <section class="ft-calendar">

        

        <div class="ft-calendar-grid">

            <?php if ($query->have_posts()): ?>

                <?php while ($query->have_posts()):
                    $query->the_post();
					
					$permalink   = get_permalink( $id );
					
					
					
					
					
					
					
					

                    $post_id = get_the_ID();
					
					
					

                    // Read ACF fields.
                    // Falls back to post meta if ACF is unavailable.
                    $fields = [
                        'game'        => 'ft_game_name',
                        'tier'        => 'ft_event_tier',
                        'months'      => 'ft_display_months',
                        'description' => 'ft_date_description',
                        'watch'       => 'ft_watch_url',
                        'details'     => 'ft_details_url',
                        'start_date'  => 'ft_start_date',
                    ];

                    $data = [];

                    foreach ($fields as $key => $field) {
                        $value = function_exists('get_field')
                            ? get_field($field, $post_id)
                            : get_post_meta($post_id, $field, true);

                        $data[$key] = is_scalar($value)
                            ? (string) $value
                            : '';
                    }

                    $game = $data['game'] ?: 'PUBG MOBILE';
                    $tier = $data['tier'];
                    // Show the editable date description in the card footer.
                    // If empty, fall back to the event start date (ACF Date Picker).
                    $date_description = trim($data['description']);

                    if ($date_description === '' && $data['start_date'] !== '') {
                        $raw_date = trim($data['start_date']);
                        $date_obj = null;

                        // ACF Date Picker usually returns Ymd when called by get_field().
                        foreach (['Ymd', 'Y-m-d', 'd/m/Y', 'm/d/Y'] as $format) {
                            $parsed = DateTimeImmutable::createFromFormat('!' . $format, $raw_date);
                            if ($parsed && $parsed->format($format) === $raw_date) {
                                $date_obj = $parsed;
                                break;
                            }
                        }

                        if ($date_obj) {
                            $date_description = wp_date('F j, Y', $date_obj->getTimestamp());
                        }
                    }

                    if ($date_description === '') { 
                        $date_description = 'Dates TBC';
                    }

                    // Support single or multiple months:
                    // OCT
                    // NOV,DEC
                    $months = preg_split(
                        '/[,|\/]+/',
                        $data['months']
                    );

                    $months = array_slice(
                        array_filter(array_map('trim', $months)),
                        0,
                        2
                    );

                    $watch_url = $data['watch'];

                    $details_url = $data['details']
                        ?: get_permalink($post_id);

                    $background = get_the_post_thumbnail_url(
                        $post_id,
                        'large'
                    );

                    $card_style = $background
                        ? 'background-image: linear-gradient(rgba(255,255,255,.82),rgba(255,255,255,.88)),url("' .
                          esc_url($background) . '");'
                        : '';
                ?>

                    <article
                        class="ft-calendar-card"
                        <?php if ($card_style): ?>
                            style="<?php //echo esc_attr($card_style); ?>"
                        <?php endif; ?>
                    >

                        <!-- TOP META -->

                        <div class="ft-calendar-top">

                            <span class="ft-calendar-game">
                                <?php echo esc_html($game); ?>
                            </span>

                            <span class="ft-calendar-tier">
                                <?php echo esc_html($tier); ?>
                            </span>

                        </div>

                        <!-- MAIN CONTENT -->

                        <div class="ft-calendar-main">

                            <div class="ft-calendar-months">

                                <?php foreach ($months as $month): ?>
                                    <span>
                                        <?php echo esc_html($month); ?>
                                    </span>
                                <?php endforeach; ?>

                            </div>

                            <div class="ft-calendar-title">
                                <h3>
								
                                    <?php echo esc_html(get_the_title()); ?>
                                </h3>
                            </div>

                            <?php if (!empty($watch_url)): ?>

                                <a
                                    class="ft-calendar-watch"
                                    href="<?php echo esc_url($watch_url); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="<?php echo esc_attr('Watch ' . get_the_title()); ?>"
                                >
                                    WATCH
                                    <span aria-hidden="true" class="ft-watch-icon">
                                        &#9654;
                                    </span>
                                </a>

                            <?php endif; ?>

                        </div>

                        <!-- CARD FOOTER -->

                        <div class="ft-calendar-footer">

                            <span class="ft-calendar-date">
                                <?php echo esc_html($date_description); ?>
                            </span>
                            <a href="<?php echo esc_url( $permalink ); ?>">
                                DETAILS
                            </a>

                        </div>

                    </article>

                <?php endwhile; ?>

                <?php wp_reset_postdata(); ?>

            <?php else: ?>

                <p class="ft-calendar-empty">
                    No tournaments scheduled yet.
                </p>

            <?php endif; ?>

        </div>

    </section>

    <style>

    /* =====================================
       MAIN CALENDAR
    ===================================== */

    .ft-calendar,
    .ft-calendar * {
        box-sizing: border-box;
    }

    .ft-calendar {
        width: 100%;
        max-width: 100%;
        font-family: inherit;
    }

    /* =====================================
       SECTION HEADER
    ===================================== */

    .ft-calendar-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 20px;
        margin-bottom: 16px;
    }

    .ft-calendar-heading-text {
        min-width: 0;
    }

    .ft-calendar-eyebrow {
        display: block;
        color: #A3151D;
        font-size: 12px;
        line-height: 1.3;
        font-weight: 800;
        margin-bottom: 4px;
    }

    .ft-calendar-heading h2 {
        margin: 0;
        padding: 0;
        color: #080808;
        font-family: inherit;
        font-size: clamp(22px, 2.1vw, 30px);
        font-weight: 900;
        line-height: 1.15;
        text-transform: uppercase;
    }

    .ft-calendar-view-all {
        flex-shrink: 0;
        color: #111 !important;
        font-size: 11px;
        font-weight: 700;
        text-decoration: underline !important;
        text-underline-offset: 5px;
        margin-bottom: 4px;
    }

    /* =====================================
       CARDS GRID
    ===================================== */

    .ft-calendar-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        width: 100%;
    }

    .ft-calendar-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
        min-height: 190px;

        border: 1px solid #e4e5e5;
        background-color: #fff;
        background-position: center;
        background-size: cover;
        background-repeat: no-repeat;

        color: #111;
        overflow: hidden;
    }

    /* =====================================
       TOP LABELS
    ===================================== */

    .ft-calendar-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 18px 20px 0;
    }

    .ft-calendar-game,
    .ft-calendar-tier {
        color: #80959b;
        font-size: 11px;
        font-weight: 500;
        line-height: 1.3;
        text-transform: uppercase;
    }

    /* =====================================
       MAIN TOURNAMENT INFORMATION
    ===================================== */

    .ft-calendar-main {
        display: flex;
        align-items: center;
        gap: 20px;
        min-width: 0;
        padding: 24px 20px;
    }

    .ft-calendar-months {
        display: flex;
        flex-direction: column;
        justify-content: center;
        flex: 0 0 60px;
        gap: 2px;
    }

    .ft-calendar-months span {
        display: block;
        color: #A3151D;
        font-size: clamp(19px, 1.65vw, 26px);
        font-weight: 900;
        line-height: 1;
        text-transform: uppercase;
    }

    .ft-calendar-title {
        flex: 1 1 auto;
        min-width: 0;
    }

    .ft-calendar-title h3 {
        margin: 0;
        padding: 0;
        color: #070707;
        font-family: inherit;
        font-size: clamp(18px, 1.7vw, 25px);
        font-weight: 900;
        line-height: 1.08;
        text-transform: uppercase;
        overflow-wrap: anywhere;
    }

    /* =====================================
       WATCH LINK
    ===================================== */

    .ft-calendar-watch {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex: 0 0 auto;

        color: #82949a !important;
        font-size: 10px;
        font-weight: 700;
        text-decoration: none !important;
        white-space: nowrap;
    }

    .ft-watch-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 14px;

        border-radius: 4px;
        background: #82949a;
        color: #fff;

        font-size: 8px;
        line-height: 1;
    }

    /* =====================================
       CARD FOOTER
    ===================================== */

    .ft-calendar-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;

        padding: 13px 20px;
        border-top: 1px solid #ededed;
    }

    .ft-calendar-date {
        color: #222;
        font-size: 11px;
        line-height: 1.5;
    }

    .ft-calendar-footer a {
        color: #111 !important;
        font-size: 10px;
        font-weight: 600;
        text-decoration: none !important;
        white-space: nowrap;
    }

    .ft-calendar-footer a:hover,
    .ft-calendar-watch:hover {
        color: #A3151D !important;
    }

    .ft-calendar-empty {
        grid-column: 1 / -1;
        color: #777;
    }

    /* =====================================
       TABLET
    ===================================== */

    @media (max-width: 1024px) {

        .ft-calendar-grid {
            gap: 14px;
        }

        .ft-calendar-main {
            gap: 12px;
            padding: 22px 15px;
        }

        .ft-calendar-top {
            padding: 15px 15px 0;
        }

        .ft-calendar-months {
            flex-basis: 50px;
        }

        .ft-calendar-title h3 {
            font-size: 18px;
        }

        .ft-calendar-footer {
            padding: 12px 15px;
        }

    }

    /* =====================================
       MOBILE
    ===================================== */

    @media (max-width: 767px) {

        .ft-calendar-heading {
            gap: 12px;
        }

        .ft-calendar-heading h2 {
            font-size: 23px;
        }

        .ft-calendar-eyebrow {
            font-size: 11px;
        }

        .ft-calendar-grid {
            grid-template-columns: 1fr;
            gap: 14px;
        }

        .ft-calendar-card {
            min-height: 175px;
        }

        .ft-calendar-main {
            gap: 14px;
            padding: 22px 16px;
        }

        .ft-calendar-months {
            flex-basis: 48px;
        }

        .ft-calendar-months span {
            font-size: 20px;
        }

        .ft-calendar-title h3 {
            font-size: 19px;
        }

        .ft-calendar-watch {
            font-size: 9px;
        }

        .ft-calendar-top {
            padding: 16px 16px 0;
        }

        .ft-calendar-footer {
            padding: 13px 16px;
        }

    }

    /* SMALL MOBILE */

    @media (max-width: 380px) {

        .ft-calendar-main {
            flex-wrap: wrap;
        }

        .ft-calendar-watch {
            margin-left: auto;
        }

        .ft-calendar-title h3 {
            font-size: 17px;
        }

        .ft-calendar-date {
            font-size: 10px;
        }

    }

    </style>

    <?php

    return ob_get_clean();
});










/*   blog page all posts here  */

/**
 * ============================================
 * 4THRIVES - POSTS GALLERY WITH PAGINATION
 * ============================================
 *
 * Shortcode: [fourthrives_posts_gallery]
 *
 * - 9 posts per page
 * - 3 columns on desktop
 * - 2 columns on tablet
 * - 1 column on mobile
 * - Featured images, categories and titles
 * - Previous / Next pagination
 * - No JavaScript required
 */

add_shortcode('fourthrives_posts_gallery', function ($atts) {

    $atts = shortcode_atts([
        'per_page' => 9,
    ], $atts, 'fourthrives_posts_gallery');

    $per_page = max(1, min(30, absint($atts['per_page'])));

    // Separate pagination parameter to prevent
    // conflicts with WordPress/Elementor pagination.
    $page_number = 1;

    if (isset($_GET['ft_gallery_page']) &&
        is_scalar($_GET['ft_gallery_page'])) {

        $page_number = max(
            1,
            absint(wp_unslash($_GET['ft_gallery_page']))
        );
    }

    // Retrieve published WordPress posts.
    $gallery_query = new WP_Query([
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $per_page,
        'paged'               => $page_number,
        'orderby'             => 'date',
        'order'               => 'DESC',
        'ignore_sticky_posts' => true,
    ]);

    $total_pages = max(
        1,
        (int) $gallery_query->max_num_pages
    );

    // Build pagination links using the current page URL.
    $current_url = get_permalink(get_queried_object_id());

    if (!$current_url) {
        $current_url = home_url('/');
    }

    $gallery_url = function ($page) use ($current_url) {

        $page = max(1, absint($page));

        // Preserve other page query parameters.
        $url = remove_query_arg(
            'ft_gallery_page',
            $current_url
        );

        if ($page > 1) {
            $url = add_query_arg(
                'ft_gallery_page',
                $page,
                $url
            );
        }

        return $url . '#ft-post-gallery';
    };

    ob_start();
    ?>

    <section
        id="ft-post-gallery"
        class="ft-gallery-section"
        aria-label="4Thrives posts gallery"
    >

        <!-- POSTS GRID -->
        <div class="ft-gallery-grid">

            <?php if ($gallery_query->have_posts()): ?>

                <?php while ($gallery_query->have_posts()):
                    $gallery_query->the_post();

                    $post_id = get_the_ID();
                    $post_link = get_permalink($post_id);
                    $categories = get_the_category($post_id);

                    $category_name = !empty($categories)
                        ? $categories[0]->name
                        : '';
                ?>

                    <article class="ft-gallery-card">

                        <a
                            class="ft-gallery-card-link"
                            href="<?php echo esc_url($post_link); ?>"
                        >

                            <!-- FEATURED IMAGE -->
                            <div class="ft-gallery-image">

                                <?php if (has_post_thumbnail($post_id)): ?>

                                    <?php
                                    echo get_the_post_thumbnail(
                                        $post_id,
                                        'large',
                                        [
                                            'class'    => 'ft-gallery-img',
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                        ]
                                    );
                                    ?>

                                <?php else: ?>

                                    <div class="ft-gallery-placeholder">
                                        <span>4THRIVES</span>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- POST CONTENT -->
                            <div class="ft-gallery-content">

                                <?php if ($category_name): ?>

                                    <span class="ft-gallery-category">
                                        <?php echo esc_html($category_name); ?>
                                    </span>

                                <?php endif; ?>

                                <h3 class="ft-gallery-title">
                                    <?php echo esc_html(get_the_title()); ?>
                                </h3>

                            </div>

                        </a>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="ft-gallery-empty">
                    No posts available.
                </p>

            <?php endif; ?>

        </div>

        <?php wp_reset_postdata(); ?>

        <!-- PAGINATION -->
        <?php if ($total_pages > 1): ?>

            <nav
                class="ft-gallery-pagination"
                aria-label="Gallery pagination"
            >

                <?php if ($page_number > 1): ?>

                    <a
                        class="ft-gallery-page-btn"
                        href="<?php echo esc_url(
                            $gallery_url($page_number - 1)
                        ); ?>"
                        rel="prev"
                    >
                        PREV
                    </a>

                <?php else: ?>

                    <span
                        class="ft-gallery-page-btn is-disabled"
                        aria-disabled="true"
                    >
                        PREV
                    </span>

                <?php endif; ?>

                <span
                    class="ft-gallery-page-info"
                    aria-live="polite"
                >
                    PAGE <?php echo esc_html(
                        min($page_number, $total_pages)
                    ); ?>
                    OF
                    <?php echo esc_html($total_pages); ?>
                </span>

                <?php if ($page_number < $total_pages): ?>

                    <a
                        class="ft-gallery-page-btn"
                        href="<?php echo esc_url(
                            $gallery_url($page_number + 1)
                        ); ?>"
                        rel="next"
                    >
                        NEXT
                    </a>

                <?php else: ?>

                    <span
                        class="ft-gallery-page-btn is-disabled"
                        aria-disabled="true"
                    >
                        NEXT
                    </span>

                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </section>


    <style>

    /* ========================================
       MAIN GALLERY
    ======================================== */

    .ft-gallery-section,
    .ft-gallery-section * {
        box-sizing: border-box;
    }

    .ft-gallery-section {
        width: 100%;
        max-width: 100%;
        font-family: inherit;
        scroll-margin-top: 100px;
    }

    /* ========================================
       POSTS GRID
    ======================================== */

    .ft-gallery-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        column-gap: 16px;
        row-gap: 18px;
        width: 100%;
    }

    /* ========================================
       POST CARD
    ======================================== */

    .ft-gallery-card {
        min-width: 0;
        margin: 0;
        padding: 0;
    }

    .ft-gallery-card-link {
        display: block;
        width: 100%;
        color: inherit;
        text-decoration: none !important;
    }

    /* ========================================
       FEATURED IMAGE
    ======================================== */

    .ft-gallery-image {
        position: relative;
        display: block;

        width: 100%;
        aspect-ratio: 1.32 / 1;

        overflow: hidden;
        background: #e8e8e8;
    }

    .ft-gallery-img,
    .ft-gallery-image img {
        display: block;
        width: 100%;
        height: 100%;

        object-fit: cover;
        object-position: center;

        border-radius: 0 !important;
        margin: 0;
    }

    /* Placeholder for posts without images */
    .ft-gallery-placeholder {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
        height: 100%;

        background: #082b2e;
        color: #A3151D;
        font-size: 18px;
        font-weight: 900;
        letter-spacing: 2px;
    }

    /* ========================================
       POST CONTENT
    ======================================== */

    .ft-gallery-content {
        padding-top: 7px;
        min-width: 0;
    }

    .ft-gallery-category {
        display: block;

        color: #80949b;
        font-size: 11px;
        font-weight: 400;
        line-height: 1.3;

        text-transform: uppercase;
        margin-bottom: 3px;
    }

    /* ========================================
       POST TITLE
    ======================================== */

    .ft-gallery-section .ft-gallery-title {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;

        overflow: hidden;

        color: #080808;
        font-family: inherit;
        font-size: clamp(15px, 1.3vw, 20px);
        font-weight: 900;
        line-height: 1.12;
        letter-spacing: -0.3px;
        text-transform: uppercase;

        margin: 0;
        padding: 0;
    }

    .ft-gallery-card-link:hover .ft-gallery-title {
        color: #A3151D;
    }

    .ft-gallery-card-link:focus-visible {
        outline: 2px solid #A3151D;
        outline-offset: 3px;
    }

    /* ========================================
       PAGINATION
    ======================================== */

    .ft-gallery-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;

        gap: 18px;

        width: 100%;

        border-top: 1px solid #e6e6e6;

        margin-top: 28px;
        padding-top: 18px;
    }

    /* PREV / NEXT BUTTONS */
    .ft-gallery-page-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;

        min-width: 54px;
        min-height: 34px;

        padding: 10px 14px;

        background: #080808;
        color: #ffffff !important;

        font-size: 10px;
        font-weight: 700;
        line-height: 1;

        text-align: center;
        text-decoration: none !important;
        border: 1px solid #080808;
        border-radius: 0;
    }

    .ft-gallery-page-btn:hover {
        background: #A3151D;
        border-color: #A3151D;
        color: #ffffff !important;
    }

    /* DISABLED BUTTONS */
    .ft-gallery-page-btn.is-disabled {
        opacity: 0.35;
        cursor: default;
    }

    /* PAGE NUMBER */
    .ft-gallery-page-info {
        display: inline-block;

        color: #81939a;
        font-size: 10px;
        font-weight: 600;
        line-height: 1.3;

        text-transform: uppercase;
        white-space: nowrap;
    }

    /* EMPTY STATE */
    .ft-gallery-empty {
        grid-column: 1 / -1;
        padding: 30px 0;
        color: #777;
        font-size: 15px;
    }

    /* ========================================
       TABLET / IPAD
    ======================================== */

    @media (max-width: 1024px) {

        .ft-gallery-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px 14px;
        }

        .ft-gallery-section .ft-gallery-title {
            font-size: 18px;
        }

        .ft-gallery-category {
            font-size: 10px;
        }

    }

    /* ========================================
       MOBILE
    ======================================== */

    @media (max-width: 767px) {

        .ft-gallery-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 25px;
        }

        .ft-gallery-image {
            aspect-ratio: 1.32 / 1;
        }

        .ft-gallery-content {
            padding-top: 9px;
        }

        .ft-gallery-section .ft-gallery-title {
            font-size: 19px;
            line-height: 1.15;
        }

        .ft-gallery-category {
            font-size: 11px;
        }

        .ft-gallery-pagination {
            gap: 14px;
            margin-top: 26px;
            padding-top: 18px;
        }

        .ft-gallery-page-btn {
            min-width: 50px;
            min-height: 34px;
            padding: 9px 12px;
            font-size: 10px;
        }

        .ft-gallery-page-info {
            font-size: 10px;
        }

    }

    /* ========================================
       SMALL MOBILE
    ======================================== */

    @media (max-width: 380px) {

        .ft-gallery-section .ft-gallery-title {
            font-size: 17px;
        }

        .ft-gallery-pagination {
            gap: 10px;
        }

    }

    </style>

    <?php

    return ob_get_clean();
});




add_action( 'woocommerce_email', function( $mailer ) {
    remove_action(
        'woocommerce_email_footer',
        array( $mailer->emails['WC_Email_New_Order'], 'mobile_messaging' ),
        9
    );
} );






add_action( 'wp_enqueue_scripts', function () {
    if ( is_front_page() ) {
        wp_dequeue_style( 'woocommerce-general' );     // woocommerce.css
        wp_dequeue_style( 'woocommerce-layout' );      // woocommerce-layout.css
        wp_dequeue_style( 'woocommerce-smallscreen' ); // mobile WooCommerce CSS
        wp_dequeue_style( 'wc-blocks-style' );         // block styles, if loaded
    }
}, 99 ); 


add_action('wp_enqueue_scripts', function(){
    wp_enqueue_script('wc-cart-fragments');
});
add_filter('woocommerce_add_to_cart_fragments', function($f){
    $f['.thrives-menu-tools__count'] = '<span class="thrives-menu-tools__count">'
        . WC()->cart->get_cart_contents_count() . '</span>';
    return $f;
});








// Card badge field in Product data → General
add_action( 'woocommerce_product_options_general_product_data', function () {
	woocommerce_wp_text_input( array(
		'id'          => '_thrives_badge',
		'label'       => 'Card badge',
		'desc_tip'    => true,
		'description' => 'Text on the product card badge, e.g. TLC / 01. Leave empty to show the category name.',
	) );
} );

add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	if ( isset( $_POST['_thrives_badge'] ) ) {
		$product->update_meta_data( '_thrives_badge', sanitize_text_field( wp_unslash( $_POST['_thrives_badge'] ) ) );
	}
} );





/* this following code add order custom fields in order note to send it to leopard sheet special note    */

/**
 * Append order item details (SKU, Variation ID, Color, Size, Print name, Qty)
 * to the "Customer provided note" when an order is placed.
 */
/*function tw_add_items_to_customer_note( $order ) {
    if ( is_numeric( $order ) ) {
        $order = wc_get_order( $order );
    }
    if ( ! $order || $order->get_meta( '_tw_items_note_added' ) ) {
        return; // stop if no order, or if the note was already added
    }

    $lines = array();

    foreach ( $order->get_items() as $item ) {
        $product = $item->get_product();
        $parts   = array();

        $parts[] = $item->get_name();
        if ( $product && $product->get_sku() ) {
            $parts[] = 'SKU: ' . $product->get_sku();
        }
        if ( $item->get_variation_id() ) {
            $parts[] = 'Variation ID: ' . $item->get_variation_id();
        }

        // Color, Size, Print name, etc. (skips any "fee" lines)
        foreach ( $item->get_formatted_meta_data( '' ) as $meta ) {
            $key   = wp_strip_all_tags( $meta->display_key );
            $value = trim( wp_strip_all_tags( $meta->display_value ) );
            if ( stripos( $key, 'fee' ) !== false || $value === '' ) {
                continue;
            }
            $parts[] = $key . ': ' . $value;
        }

        $parts[] = 'Qty: ' . $item->get_quantity();
        $lines[] = implode( ' | ', $parts );
    }

    if ( empty( $lines ) ) {
        return;
    }

    $existing = trim( $order->get_customer_note() );
    $new_note = implode( "\n", $lines );
    if ( $existing !== '' ) {
        $new_note = $existing . "\n---\n" . $new_note; // keep the customer's own note first
    }

    $order->set_customer_note( $new_note );
    $order->update_meta_data( '_tw_items_note_added', 'yes' ); 
    $order->save();
}*/
