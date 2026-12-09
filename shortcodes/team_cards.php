<?php

/**
 * 4THRIVES - Meet Team Players Grid Shortcode
 *
 * Usage:
 * [ft_team_players]
 * [ft_team_players limit="5"]
 * [ft_team_players limit="10"]
 * [ft_team_players limit="-1"]
 * [ft_team_players exclude_current="yes"]
 *
 * Custom Post Type: meet_team
 * ACF Fields:
 * - mt_card
 * - mt_portrait
 * - mt_real_name  (shown under the card title)
 * - nick_name     (fallback if real name is empty)
 */

if ( ! function_exists( 'ft_team_players_shortcode' ) ) {

    function ft_team_players_shortcode( $atts ) {

        $atts = shortcode_atts(
            array(
                'limit'           => -1,
                'exclude_current' => 'no',
            ),
            $atts,
            'ft_team_players'
        );

        $limit = intval( $atts['limit'] );

        if ( 0 === $limit || $limit < -1 ) {
            $limit = -1;
        }

        $exclude_ids = array();

        // Optionally exclude current player.
        if (
            'yes' === $atts['exclude_current']
            && is_singular( 'meet_team' )
        ) {
            $exclude_ids[] = get_queried_object_id();
        }

        $players = new WP_Query(
            array(
                'post_type'           => 'meet_team',
                'post_status'         => 'publish',
                'posts_per_page'      => $limit,
                'post__not_in'        => $exclude_ids,
                'orderby'             => array(
                    'menu_order' => 'ASC',
                    'date'       => 'DESC',
                ),
                'ignore_sticky_posts' => true,
                'no_found_rows'       => true,
            )
        );

        if ( ! $players->have_posts() ) {
            return '<p class="ft-team-empty">No players found.</p>';
        }

        // Convert ACF image formats into a URL.
        $get_image_url = function( $image ) {

            if ( empty( $image ) ) {
                return '';
            }

            // ACF image returning an array.
            if ( is_array( $image ) ) {

                if ( ! empty( $image['sizes']['large'] ) ) {
                    return $image['sizes']['large'];
                }

                if ( ! empty( $image['url'] ) ) {
                    return $image['url'];
                }

                if ( ! empty( $image['ID'] ) ) {
                    return wp_get_attachment_image_url(
                        intval( $image['ID'] ),
                        'large'
                    );
                }
            }

            // ACF image returning attachment ID.
            if ( is_numeric( $image ) ) {
                return wp_get_attachment_image_url(
                    intval( $image ),
                    'large'
                );
            }

            // ACF image returning URL.
            if ( is_string( $image ) ) {
                return $image;
            }

            return '';
        };

        // ACF helper with post-meta fallback.
        $get_field_value = function( $key, $post_id ) {

            if ( function_exists( 'get_field' ) ) {
                return get_field( $key, $post_id );
            }

            return get_post_meta(
                $post_id,
                $key,
                true
            );
        };

        // Turn any ACF value into a clean text label.
        $to_label = function( $value ) {

            if ( is_scalar( $value ) ) {
                return trim( (string) $value );
            }

            if ( is_array( $value ) ) {
                return trim(
                    implode(
                        ', ',
                        array_filter( $value, 'is_scalar' )
                    )
                );
            }

            return '';
        };

        ob_start();
        ?>

        <section class="ft-team-roster-section">

            <div class="ft-team-roster-grid">

                <?php
                while ( $players->have_posts() ) :

                    $players->the_post();

                    $player_id   = get_the_ID();
                    $player_name = get_the_title();
                    $player_link = get_permalink();

                    // Real name (ACF: mt_real_name), fallback to nickname.
                    $real_name_label = $to_label(
                        $get_field_value(
                            'mt_real_name',
                            $player_id
                        )
                    );

                    if ( '' === $real_name_label ) {
                        $real_name_label = $to_label(
                            $get_field_value(
                                'nick_name',
                                $player_id
                            )
                        );
                    }

                    // Primary player card image.
                    $player_image = $get_image_url(
                        $get_field_value(
                            'mt_card',
                            $player_id
                        )
                    );

                    // Fallback portrait.
                    if ( ! $player_image ) {
                        $player_image = $get_image_url(
                            $get_field_value(
                                'mt_portrait',
                                $player_id
                            )
                        );
                    }

                    // Final fallback featured image.
                    if (
                        ! $player_image
                        && has_post_thumbnail( $player_id )
                    ) {
                        $player_image = get_the_post_thumbnail_url(
                            $player_id,
                            'large'
                        );
                    }
                    ?>

                    <a
                        href="<?php echo esc_url( $player_link ); ?>"
                        class="ft-team-roster-card"
                        aria-label="<?php echo esc_attr( 'View ' . $player_name . ' profile' ); ?>"
                    >

                        <div class="ft-team-roster-photo">

                            <?php if ( $player_image ) : ?>

                                <img
                                    src="<?php echo esc_url( $player_image ); ?>"
                                    alt="<?php echo esc_attr( $player_name ); ?>"
                                    loading="lazy"
                                    decoding="async"
                                >

                            <?php else : ?>

                                <div class="ft-team-roster-placeholder">
                                    <span>4THRIVES</span>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="ft-team-roster-details">

                            <h3 class="ft-team-roster-name">
                                <?php echo esc_html( $player_name ); ?>
                            </h3>

                            <?php if ( $real_name_label ) : ?>

                                <span class="ft-team-roster-role">
                                    <?php echo esc_html( $real_name_label ); ?>
                                </span>

                            <?php endif; ?>

                        </div>

                    </a>

                <?php endwhile; ?>

            </div>

        </section>

        <?php
        wp_reset_postdata();

        return ob_get_clean();
    }
}

add_shortcode(
    'ft_team_players',
    'ft_team_players_shortcode'
);


/**
 * 4THRIVES - Team Player Grid CSS
 */

if ( ! function_exists( 'ft_team_players_styles' ) ) {

    function ft_team_players_styles() {
        ?>

        <style>

        /* MAIN SECTION */

        .ft-team-roster-section {
            width: 100%;
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }

        .ft-team-roster-section *,
        .ft-team-roster-section *::before,
        .ft-team-roster-section *::after {
            box-sizing: border-box;
        }

        /* 5-COLUMN GRID */

        .ft-team-roster-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
            width: 100%;
            align-items: start;
        }

        /* PLAYER CARD */

        .ft-team-roster-card {
            display: block;
            width: 100%;
            min-width: 0;
            text-decoration: none !important;
            color: inherit;
            cursor: pointer;
        }

        /* IMAGE WRAPPER */

        .ft-team-roster-photo {
            position: relative;
            width: 100%;
            aspect-ratio: 190 / 240;
            overflow: hidden;
            background: #062e30;
            isolation: isolate;
        }

        /* PLAYER IMAGE */

        .ft-team-roster-photo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
            margin: 0;
            padding: 0;
            border: 0;
            transition:
                transform 0.6s cubic-bezier(.2,.75,.25,1);
        }

        /* IMAGE HOVER */

        .ft-team-roster-card:hover .ft-team-roster-photo img {
            transform: scale(1.055);
        }

        /* CARD DETAILS */

        .ft-team-roster-details {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            width: 100%;
            padding: 8px 0 0;
        }

        /* PLAYER NAME */

        .ft-team-roster-name {
            flex: 0 1 auto;
            min-width: 0;
            margin: 0 !important;
            padding: 0 !important;
            font-family: inherit;
            font-size: 14px !important;
            font-weight: 800 !important;
            line-height: 1.25;
            letter-spacing: -0.25px;
            text-transform: uppercase;
            color: #111111 !important;
            overflow-wrap: anywhere;
        }

        /* PLAYER REAL NAME */

        .ft-team-roster-role {
            flex: 0 1 auto;
            font-family: inherit;
            font-size: 9px;
            font-weight: 500;
            line-height: 1.4;
            text-align: right;
            text-transform: uppercase;
            color: #7c929e;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        /* IMAGE PLACEHOLDER */

        .ft-team-roster-placeholder {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: 100%;
            background:
                linear-gradient(
                    135deg,
                    #003d3e,
                    #071b20
                );
        }

        .ft-team-roster-placeholder span {
            font-size: 17px;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: 2px;
        }

        /* ACCESSIBILITY */

        .ft-team-roster-card:focus-visible {
            outline: 2px solid #A3151D;
            outline-offset: 4px;
        }

        /* RESPONSIVE - LAPTOP */

        @media (max-width: 1199px) {

            .ft-team-roster-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 12px;
            }

        }

        /* RESPONSIVE - TABLET */

        @media (max-width: 991px) {

            .ft-team-roster-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 14px;
            }

        }

        /* RESPONSIVE - MOBILE */

        @media (max-width: 767px) {

            .ft-team-roster-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .ft-team-roster-name {
                font-size: 13px !important;
            }

            .ft-team-roster-role {
                font-size: 9px;
            }

        }

        /* SMALL MOBILE */

        @media (max-width: 380px) {

            .ft-team-roster-grid {
                gap: 9px;
            }

            .ft-team-roster-name {
                font-size: 12px !important;
            }

            .ft-team-roster-role {
                font-size: 8px;
            }

        }

        /* REDUCE MOTION */

        @media (prefers-reduced-motion: reduce) {

            .ft-team-roster-photo img {
                transition: none;
            }

        }

        </style>

        <?php
    }
}

add_action(
    'wp_head',
    'ft_team_players_styles'
);