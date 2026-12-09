
<?php
/**
 * Single Meet Team Player Template
 * Theme: Hello Elementor Child
 * CPT: meet_team
 * URL: /meet-team/player-slug/
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

while ( have_posts() ) :
    the_post();

    $player_id = get_the_ID();

    // ACF field helper with WordPress post-meta fallback.
    $get_player_field = static function ( $field_name, $post_id ) {
        if ( function_exists( 'get_field' ) ) {
            return get_field( $field_name, $post_id );
        }

        return get_post_meta( $post_id, $field_name, true );
    };

    // Convert an ACF image ID, array or URL into an image URL.
    $get_image_url = static function ( $image, $size = 'full' ) {
        if ( is_numeric( $image ) && absint( $image ) ) {
            return wp_get_attachment_image_url( absint( $image ), $size );
        }

        if ( is_array( $image ) ) {
            if ( ! empty( $image['ID'] ) ) {
                return wp_get_attachment_image_url( absint( $image['ID'] ), $size );
            }

            return ! empty( $image['url'] ) ? $image['url'] : '';
        }

        return is_string( $image ) ? $image : '';
    };

    // Dynamic player information.
    $nickname  = $get_player_field( 'nick_name', $player_id );//get_the_title();
    $real_name = $get_player_field( 'mt_real_name', $player_id );
    $role      = $get_player_field( 'mt_role', $player_id );
    $country   = $get_player_field( 'mt_country', $player_id );
    $age       = $get_player_field( 'mt_age', $player_id );
    $game      = $get_player_field( 'mt_game', $player_id );
    $joined    = $get_player_field( 'mt_joined', $player_id );
    $bio       = $get_player_field( 'mt_bio', $player_id );

    $instagram = $get_player_field( 'mt_instagram', $player_id );
    $x_url     = $get_player_field( 'mt_x', $player_id );
    $youtube   = $get_player_field( 'mt_youtube', $player_id );

    $portrait = $get_image_url(
        $get_player_field( 'mt_portrait', $player_id ),
        'full'
    );

    if ( ! $portrait && has_post_thumbnail( $player_id ) ) {
        $portrait = get_the_post_thumbnail_url( $player_id, 'full' );
    }
?>

<main class="mt-page">

    <!-- =========================================
         SECTION 1: PLAYER HERO - DYNAMIC
    ========================================== -->
    <section class="mt-hero" aria-labelledby="mt-player-title">

        <div class="mt-hero-visual">

            <?php if ( $portrait ) : ?>
                <img
                    class="mt-hero-image"
                    src="<?php echo esc_url( $portrait ); ?>"
                    alt="<?php echo esc_attr( $nickname ); ?>"
                    fetchpriority="high"
                >
            <?php else : ?>
                <div class="mt-photo-placeholder">
                    4THRIVES
                </div>
            <?php endif; ?>

        </div>

        <div class="mt-hero-details">

            <p class="mt-eyebrow">
                4THRIVES PLAYER
                <?php if ( $game ) : ?>
                    / <?php echo esc_html( $game ); ?>
                <?php endif; ?>
            </p>

            <h1 id="mt-player-title">
                <?php echo esc_html( $nickname ); ?>
            </h1>

            <?php if ( $real_name ) : ?>
                <p class="mt-real-name">
                    <?php echo esc_html( $real_name ); ?>
                </p>
            <?php endif; ?>

            <dl class="mt-facts">

                <?php if ( $role ) : ?>
                    <div>
                        <dt>Role</dt>
                        <dd><?php echo esc_html( $role ); ?></dd>
                    </div>
                <?php endif; ?>

                <?php if ( $country ) : ?>
                    <div>
                        <dt>Country</dt>
                        <dd><?php echo esc_html( $country ); ?></dd>
                    </div>
                <?php endif; ?>

                <?php if ( $age !== false && $age !== null && $age !== '' ) : ?>
                    <div>
                        <dt>Age</dt>
                        <dd><?php echo esc_html( $age ); ?></dd>
                    </div>
                <?php endif; ?>

                <?php if ( $joined ) : ?>
                    <div>
                        <dt>Joined</dt>
                        <dd><?php echo esc_html( $joined ); ?></dd>
                    </div>
                <?php endif; ?>

            </dl>

            <?php if ( $bio ) : ?>
                <div class="mt-bio">
                    <?php echo wpautop( esc_html( $bio ) ); ?>
                </div>
            <?php endif; ?>

            <?php if ( $instagram || $x_url || $youtube ) : ?>

                <div class="mt-socials" aria-label="Player social profiles">

                    <?php if ( $instagram ) : ?>
                        <a
                            href="<?php echo esc_url( $instagram ); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Instagram"
                        >IG</a>
                    <?php endif; ?>

                    <?php if ( $x_url ) : ?>
                        <a
                            href="<?php echo esc_url( $x_url ); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="X Twitter"
                        >X</a>
                    <?php endif; ?>

                    <?php if ( $youtube ) : ?>
                        <a
                            href="<?php echo esc_url( $youtube ); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="YouTube"
                        >YT</a>
                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- =========================================
         SECTION 2: THE BIG PICTURE - STATIC
    ========================================== -->
    <section class="mt-picture">

        <div>
            <p class="mt-eyebrow">
                UNDERSTANDING THE ROLE / IN-GAME LEADER
            </p>

            <h2>THE BIG PICTURE.</h2>
        </div>

        <p>
            The in-game leader role brings the squad's decisions
            together: reading the game, calling rotations and
            coordinating the team's approach throughout a match.
        </p>

    </section>


    <!-- =========================================
         SECTION 3: TEAM BANNER - STATIC
    ========================================== -->
    <section class="mt-team-banner" aria-labelledby="mt-banner-title">

        <div class="mt-banner-shade"></div>

        <div class="mt-banner-content">

            <p class="mt-eyebrow">
                FIVE PLAYERS. ONE PURPOSE.
            </p>

            <h2 id="mt-banner-title">
                PART OF<br>
                SOMETHING BIGGER.
            </h2>

            <a
                href="<?php echo esc_url( home_url( '/team/' ) ); ?>"
                class="mt-banner-link"
            >
                Our Team Journey
                <span aria-hidden="true">↗</span>
            </a>

        </div>

        <span class="mt-banner-vertical" aria-hidden="true">
            THRIVES TOGETHER
        </span>

    </section>


    <!-- =========================================
         SECTION 4: OTHER PLAYERS - DYNAMIC
    ========================================== -->

    <?php
    $other_players = new WP_Query( array(
        'post_type'           => 'meet_team',
        'post_status'         => 'publish',
        'posts_per_page'      => 4,
        'post__not_in'        => array( $player_id ),
        'orderby'             => array(
            'menu_order' => 'ASC',
            'date'       => 'DESC',
        ),
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ) );
    ?>

    <?php if ( $other_players->have_posts() ) : ?>

        <section class="mt-roster" aria-label="Other team players">

            <div class="mt-roster-grid">

                <?php
                while ( $other_players->have_posts() ) :
                    $other_players->the_post();

                    $card_id   = get_the_ID();
                    $card_name = get_the_title();

                    $card_role = $get_player_field( 'mt_role', $card_id );

                    $card_img = $get_image_url(
                        $get_player_field( 'mt_card', $card_id ),
                        'large'
                    );

                    // Fallback to player portrait.
                    if ( ! $card_img ) {
                        $card_img = $get_image_url(
                            $get_player_field( 'mt_portrait', $card_id ),
                            'large'
                        );
                    }

                    // Fallback to WordPress featured image.
                    if ( ! $card_img && has_post_thumbnail( $card_id ) ) {
                        $card_img = get_the_post_thumbnail_url( $card_id, 'large' );
                    }
                ?>

                    <a
                        class="mt-player-card"
                        href="<?php echo esc_url( get_permalink( $card_id ) ); ?>"
                        aria-label="<?php echo esc_attr( 'View ' . $card_name . ' profile' ); ?>"
                    >

                        <div class="mt-card-photo">

                            <?php if ( $card_img ) : ?>

                                <img
                                    src="<?php echo esc_url( $card_img ); ?>"
                                    alt="<?php echo esc_attr( $card_name ); ?>"
                                    loading="lazy"
                                >

                            <?php else : ?>

                                <span class="mt-card-placeholder">
                                    4THRIVES
                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="mt-card-caption">

                            <h3>
                                <?php echo esc_html( $card_name ); ?>
                            </h3>

                            <?php if ( $card_role ) : ?>
                                <span>
                                    <?php echo esc_html( $card_role ); ?>
                                </span>
                            <?php endif; ?>

                        </div>

                    </a>

                <?php endwhile; ?>

            </div>

        </section>

    <?php endif; ?>

    <?php wp_reset_postdata(); ?>


    <!-- =========================================
         SECTION 5: CLOSING CTA - STATIC
    ========================================== -->
    <section class="mt-closing">

        <p class="mt-eyebrow">
            ONLY ONE OF THE STORIES
        </p>

        <h2>
            THE STORY CONTINUES.
        </h2>

        <a
            href="<?php echo esc_url( home_url( '/team/' ) ); ?>"
            class="mt-closing-link"
        >
            EXPLORE THE TEAM
        </a>

    </section>

</main>

<?php
endwhile;

get_footer();
