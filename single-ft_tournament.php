
<?php
/**
 * Single Tournament Detail Template
 * Post Type: ft_tournament
 * Theme: Hello Elementor Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

/**
 * Read normal ACF fields, grouped fields, or native post meta.
 *
 * Update the group names below if your ACF field group
 * uses a different parent field name.
 */
if ( ! function_exists( 'ft_detail_field' ) ) {
    function ft_detail_field( $name, $post_id = 0 ) {
        $post_id = $post_id ?: get_the_ID();

        if ( function_exists( 'get_field' ) ) {
            $value = get_field( $name, $post_id );

            if ( $value !== null && $value !== false && $value !== '' ) {
                return $value;
            }

            foreach ( array( 'tournament_schedule', 'ft_tournament_schedule' ) as $group_name ) {
                $group = get_field( $group_name, $post_id );

                if ( is_array( $group ) && isset( $group[ $name ] ) ) {
                    return $group[ $name ];
                }
            }
        }

        return get_post_meta( $post_id, $name, true );
    }
}

/** Read image URL regardless of ACF image return format. */
if ( ! function_exists( 'ft_detail_image' ) ) {
    function ft_detail_image( $image ) {
        if ( is_array( $image ) ) {
            return $image['sizes']['medium'] ?? $image['url'] ?? '';
        }

        if ( is_numeric( $image ) ) {
            return wp_get_attachment_image_url( (int) $image, 'medium' ) ?: '';
        }

        return is_string( $image ) ? $image : '';
    }
}

/** Convert ACF dates into timestamps for reliable sorting. */
if ( ! function_exists( 'ft_detail_date_timestamp' ) ) {
    function ft_detail_date_timestamp( $value ) {
        if ( ! is_scalar( $value ) || ! $value ) {
            return 0;
        }

        $value = trim( (string) $value );
        $timezone = wp_timezone();

        foreach ( array( '!Ymd', '!d/m/Y', '!Y-m-d' ) as $format ) {
            $date = DateTimeImmutable::createFromFormat(
                $format,
                $value,
                $timezone
            );

            if ( $date && $date->format( substr( $format, 1 ) ) === $value ) {
                return $date->getTimestamp();
            }
        }

        return 0;
    }
}

while ( have_posts() ) :
    the_post();

    $post_id = get_the_ID();

    // Existing fields: adjust names to match ACF.
    $game          = ft_detail_field( 'ft_game_name' );
    $tier          = ft_detail_field( 'ft_event_tier' );
    $months        = ft_detail_field( 'ft_display_months' );
    $date_text     = ft_detail_field( 'ft_date_description' );
    $watch_url     = ft_detail_field( 'ft_watch_url' );
    $details_url   = ft_detail_field( 'ft_details_url' );
    $event_date    = ft_detail_field( 'ft_start_date' );

    // New recommended fields.
    $event_stage   = ft_detail_field( 'event_stage' );
    $is_live       = ft_detail_field( 'is_live_streaming' );
    $team_1        = ft_detail_field( 'team_1_name' );
    $team_2        = ft_detail_field( 'team_2_new_name' );
    $logo_1        = ft_detail_image( ft_detail_field( 'team_1_logo' ) );
    $logo_2        = ft_detail_image( ft_detail_field( 'team_2_new_image' ) );
    $schedule      = ft_detail_field( 'ft_start_date' );
    $venue         = ft_detail_field( 'match_venue' );
    $description   = ft_detail_field( 'match_description' );

    $banner = get_the_post_thumbnail_url( $post_id, 'full' );

    // Only allow properly formatted http/https URLs.
    $watch_url = is_string( $watch_url ) ? esc_url( $watch_url, array( 'http', 'https' ) ) : '';
    $details_url = is_string( $details_url ) ? esc_url( $details_url, array( 'http', 'https' ) ) : '';

    $event_stage = is_scalar( $event_stage ) ? $event_stage : '';
    $game = is_scalar( $game ) ? $game : '';
    $tier = is_scalar( $tier ) ? $tier : '';
    $months = is_scalar( $months ) ? $months : '';
    $date_text = is_scalar( $date_text ) ? $date_text : '';
    $schedule = is_scalar( $schedule ) ? $schedule : '';
    $venue = is_scalar( $venue ) ? $venue : '';
    $team_1 = is_scalar( $team_1 ) ? $team_1 : '';
    $team_2 = is_scalar( $team_2 ) ? $team_2 : '';

    // Upcoming tournaments, ordered using their event dates.
    // No calendar-checkbox meta_query here, because grouped ACF
    // fields may use prefixed keys.
    $candidate_posts = get_posts( array(
        'post_type'      => 'ft_tournament',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'post__not_in'   => array( $post_id ),
        'orderby'        => 'date',
        'order'          => 'DESC',
        'suppress_filters' => false,
    ) );

    $upcoming = array();
    $today = ( new DateTimeImmutable( 'today', wp_timezone() ) )->getTimestamp();

    foreach ( $candidate_posts as $candidate ) {
        $candidate_date = ft_detail_date_timestamp(
            ft_detail_field( 'ft_start_date', $candidate->ID )
        );

        if ( $candidate_date && $candidate_date >= $today ) {
            $upcoming[] = array(
                'post' => $candidate,
                'date' => $candidate_date,
            );
        }
    }

    usort( $upcoming, function( $a, $b ) {
        return $a['date'] <=> $b['date'];
    } );

    $upcoming = array_slice( $upcoming, 0, 3 );
?>

<div class="ft-page">

    <!-- PAGE HEADING -->
    <header class="ft-page-heading">
        <div>
            <span class="ft-eyebrow">ESPORTS SCHEDULE</span>
            <h1>ON THE CALENDAR</h1>
        </div>
        <span class="ft-heading-line"></span>
    </header>

    <!-- FEATURED BANNER -->
    <section class="ft-banner"
        <?php if ( $banner ) : ?>
            style="background-image:linear-gradient(0deg,rgba(0,0,0,.84),rgba(0,0,0,.12) 70%),url('<?php echo esc_url( $banner ); ?>')"
        <?php endif; ?>
    >
        <?php if ( $is_live ) : ?>
            <span class="ft-live">
                <span class="ft-live-dot"></span>
                LIVE STREAMING
            </span>
        <?php endif; ?>

        <div class="ft-banner-content">
            <?php if ( $event_stage ) : ?>
                <span class="ft-eyebrow">
                    <?php echo esc_html( $event_stage ); ?>
                </span>
            <?php endif; ?>

            <h2><?php the_title(); ?></h2>
        </div>
    </section>

    <!-- MAIN TWO-COLUMN AREA -->
    <div class="ft-layout">

        <!-- LEFT COLUMN -->
        <main class="ft-main">

            <!-- WATCH BUTTON -->
            <?php if ( $watch_url ) : ?>
                <a class="ft-watch-bar"
                   href="<?php echo esc_url( $watch_url ); ?>"
                   target="_blank"
                   rel="noopener noreferrer">
                    WATCH
                    <span class="ft-play">▶</span>
                </a>
            <?php else : ?>
                <div class="ft-watch-bar ft-watch-disabled">
                    STREAM NOT AVAILABLE
                </div>
            <?php endif; ?>

            <!-- MATCHUP -->
            <section class="ft-section">
                <h3>Team Rosters &amp; Matchup</h3>

                <div class="ft-matchup">
                    <div class="ft-team">
                        <?php if ( $logo_1 ) : ?>
                            <img src="<?php echo esc_url( $logo_1 ); ?>"
                                 alt="<?php echo esc_attr( $team_1 ); ?>"
                                 loading="lazy">
                        <?php endif; ?>

                        <strong>
                            <?php echo esc_html( $team_1 ?: 'Team 1 TBC' ); ?>
                        </strong>
                    </div>

                    <div class="ft-versus">VS</div>

                    <div class="ft-team">
                        <?php if ( $logo_2 ) : ?>
                            <img src="<?php echo esc_url( $logo_2 ); ?>"
                                 alt="<?php echo esc_attr( $team_2 ); ?>"
                                 loading="lazy">
                        <?php endif; ?>

                        <strong>
                            <?php echo esc_html( $team_2 ?: 'Team 2 TBC' ); ?>
                        </strong>
                    </div>
                </div>
            </section>

            <!-- MATCH INFORMATION -->
            <section class="ft-section">
                <h3>Match Information</h3>

                <div class="ft-information">

                    <div class="ft-info-row">
                        <span class="ft-info-label">◷ &nbsp; Schedule</span>
                        <span>
                            <?php
                            echo esc_html(
                                $schedule ?: ( $date_text ?: 'To be confirmed' )
                            );
                            ?>
                        </span>
                    </div>

                    <div class="ft-info-row">
                        <span class="ft-info-label">⌖ &nbsp; Venue</span>
                        <span>
                            <?php echo esc_html( $venue ?: 'To be announced' ); ?>
                        </span>
                    </div>

                    <div class="ft-about-match">
                        <span class="ft-info-label">About this match</span>

                        <div class="ft-description">
                            <?php
                            if ( ! empty( $description ) && is_string( $description ) ) {
                                echo wp_kses_post( wpautop( $description ) );
                            } else {
                                the_content();
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <!-- RIGHT COLUMN -->
        <aside class="ft-sidebar">

            <div class="ft-sidebar-heading">
                <h3>Upcoming Matches</h3>
                <a href="<?php echo esc_url( get_post_type_archive_link( 'ft_tournament' ) ?: home_url( '/' ) ); ?>">
                    VIEW ALL
                </a>
            </div>

            <?php if ( $upcoming ) : ?>
                <?php foreach ( $upcoming as $item ) :
                    $upcoming_post = $item['post'];
                    $upcoming_id = $upcoming_post->ID;

                    $u_game = ft_detail_field( 'ft_game_name', $upcoming_id );
                    $u_tier = ft_detail_field( 'ft_event_tier', $upcoming_id );
                    $u_months = ft_detail_field( 'ft_display_months', $upcoming_id );
                    $u_date_text = ft_detail_field( 'ft_date_description', $upcoming_id );
                    $u_watch = ft_detail_field( 'ft_watch_url', $upcoming_id );
                    $u_details = ft_detail_field( 'ft_details_url', $upcoming_id );

                    $u_game = is_scalar( $u_game ) ? $u_game : '';
                    $u_tier = is_scalar( $u_tier ) ? $u_tier : '';
                    $u_months = is_scalar( $u_months ) ? $u_months : '';
                    $u_date_text = is_scalar( $u_date_text ) ? $u_date_text : '';

                    $u_watch = is_string( $u_watch ) ? esc_url( $u_watch, array( 'http', 'https' ) ) : '';
                    $u_details = is_string( $u_details ) ? esc_url( $u_details, array( 'http', 'https' ) ) : '';

                    // Details fallback to the tournament single page.
                    $u_details = $u_details ?: get_permalink( $upcoming_id );
                ?>

                    <article class="ft-event-card">

                        <div class="ft-card-top">
                            <span><?php echo esc_html( $u_game ?: 'ESPORTS' ); ?></span>
                            <span><?php echo esc_html( $u_tier ); ?></span>
                        </div>

                        <div class="ft-card-middle">
                            <div class="ft-card-month">
                                <?php
                                echo nl2br(
                                    esc_html(
                                        $u_months ?: wp_date( 'M', $item['date'] )
                                    )
                                );
                                ?>
                            </div>

                            <h4>
                                <a href="<?php echo esc_url( get_permalink( $upcoming_id ) ); ?>">
                                    <?php echo esc_html( get_the_title( $upcoming_id ) ); ?>
                                </a>
                            </h4>

                            <?php if ( $u_watch ) : ?>
                                <a class="ft-card-watch"
                                   href="<?php echo esc_url( $u_watch ); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer">
                                    WATCH <span class="ft-watch-icon" aria-hidden="true">&#9654;</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="ft-card-bottom">
                            <span>
                                <?php echo esc_html( $u_date_text ?: wp_date( 'F Y', $item['date'] ) ); ?>
                            </span>

                            <a href="<?php echo esc_url( $u_details ); ?>"
                               <?php if ( $u_details !== get_permalink( $upcoming_id ) ) : ?>
                                   target="_blank" rel="noopener noreferrer"
                               <?php endif; ?>>
                                DETAILS
                            </a>
                        </div>

                    </article>

                <?php endforeach; ?>
            <?php else : ?>
                <div class="ft-empty">No upcoming tournaments announced yet.</div>
            <?php endif; ?>

        </aside>
    </div>
</div>

<style>
/* =============================
   4THRIVES TOURNAMENT TEMPLATE
============================= */

.ft-page,
.ft-page * {
    box-sizing: border-box;
}

.ft-page {
    --ft-cyan: #A3151D;
    --ft-black: #101010;
    --ft-muted: #84939b;
    --ft-light: #f5f5f5;
    width: min(100% - 32px, 1440px);
    margin: 35px auto 75px;
    color: var(--ft-black);
    font-family: inherit;
}

/* HEADING */
.ft-page-heading {
    display: flex;
    align-items: end;
    justify-content: space-between;
    margin-bottom: 20px;
}

.ft-eyebrow {
    display: block;
    font-size: 12px;
    letter-spacing: 1.2px;
    font-weight: 800;
    color: var(--ft-cyan);
    text-transform: uppercase;
}

.ft-page-heading h1 {
    font-size: clamp(24px, 3vw, 34px);
    line-height: 1.1;
    font-weight: 900;
    margin: 5px 0 0;
    letter-spacing: -.7px;
}

.ft-heading-line {
    width: 52px;
    height: 1px;
    background: #777;
}

/* BANNER */
.ft-banner {
    min-height: 340px;
    position: relative;
    background-color: #171717;
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: end;
    padding: 30px;
    overflow: hidden;
    margin-bottom: 24px;
}

.ft-banner-content {
    position: relative;
    z-index: 2;
    max-width: 100%;
}

.ft-banner h2 {
    font-size: clamp(25px, 3vw, 42px);
    line-height: 1.13;
    margin: 6px 0 0;
    font-weight: 900;
    color: #fff;
    letter-spacing: .2px;
    text-transform: uppercase;
}

.ft-live {
    position: absolute;
    top: 18px;
    right: 18px;
    border: 1px solid #cc3636;
    background: rgba(0,0,0,.7);
    color: white;
    font-size: 10px;
    font-weight: 600;
    padding: 8px 11px;
    display: inline-flex;
    gap: 6px;
    align-items: center;
}

.ft-live-dot {
    width: 6px;
    height: 6px;
    background: #ff3445;
    border-radius: 100%;
    animation: ftPulse 1.5s infinite;
}

@keyframes ftPulse {
    50% { opacity: .25; }
}

/* TWO COLUMN LAYOUT */
.ft-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(300px, 1fr);
    gap: 24px;
    align-items: start;
}

.ft-main,
.ft-sidebar {
    min-width: 0;
}

/* WATCH */
.ft-watch-bar {
    min-height: 48px;
    padding: 12px;
    background: #111;
    color: #fff !important;
    font-size: 11px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none !important;
    transition: background .25s ease;
}

a.ft-watch-bar:hover {
    background: var(--ft-cyan);
}

.ft-watch-disabled {
    background: #555;
}

.ft-play {
    background: white;
    color: #111;
    padding: 2px 5px;
    border-radius: 4px;
    font-size: 9px;
}

/* SECTIONS */
.ft-section {
    margin-top: 21px;
}

.ft-section h3,
.ft-sidebar-heading h3 {
    font-size: clamp(18px, 1.8vw, 22px);
    line-height: 1.3;
    font-weight: 900;
    margin: 0 0 12px;
    color: #111;
}

/* TEAM MATCHUP */
.ft-matchup {
    min-height: 150px;
    padding: 20px;
    background: #f3f3f3;
    display: grid;
    grid-template-columns: 1fr 55px 1fr;
    align-items: center;
    gap: 8px;
}

.ft-team {
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    text-align: center;
}

.ft-team img {
    width: 67px;
    height: 67px;
    object-fit: contain;
}

.ft-team strong {
    font-size: clamp(14px, 1.5vw, 19px);
    line-height: 1.2;
    font-weight: 900;
    overflow-wrap: anywhere;
}

.ft-versus {
    font-size: 22px;
    font-weight: 900;
    text-align: center;
}

/* MATCH INFO */
.ft-information {
    padding: 18px 22px;
    background: #f5f5f5;
}

.ft-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #dedede;
    font-size: 13px;
}

.ft-info-row > span:last-child {
    text-align: right;
}

.ft-info-label {
    color: #777;
    font-size: 12px;
    font-weight: 400;
}

.ft-about-match {
    padding-top: 15px;
}

.ft-description {
    font-size: 13px;
    line-height: 1.7;
    color: #181818;
}

.ft-description p {
    margin: 5px 0 0;
}

/* SIDEBAR */
.ft-sidebar-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

.ft-sidebar-heading h3 {
    margin-bottom: 0;
}

.ft-sidebar-heading a {
    font-size: 11px;
    color: #111;
    text-decoration: underline;
    font-weight: 700;
    white-space: nowrap;
}

/* EVENT CARD - compact design matching the supplied reference */
.ft-sidebar .ft-event-card {
    border: 1px solid #e2e2e2;
    border-radius: 0;
    padding: 26px 30px 0;
    margin: 0 0 18px;
    background: #fff;
    box-shadow: none;
    transition: border-color .2s ease;
}
.ft-sidebar .ft-event-card:hover { border-color: #bfc7c9; }

.ft-sidebar .ft-card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    color: #7c909a;
    font-size: 14px;
    font-weight: 400;
    line-height: 1.2;
    text-transform: uppercase;
}

.ft-sidebar .ft-card-middle {
    display: grid;
    grid-template-columns: minmax(0, 125px) minmax(0, 1fr) auto;
    align-items: center;
    column-gap: 22px;
    min-height: 126px;
    padding: 18px 0 20px;
}
.ft-sidebar .ft-card-month {
    color: var(--ft-cyan);
    font-size: clamp(24px, 2.5vw, 32px);
    line-height: 1.05;
    font-weight: 900;
    text-transform: uppercase;
    white-space: normal;
    overflow-wrap: normal;
}
.ft-sidebar .ft-card-middle h4 {
    margin: 0 !important;
    padding: 0;
    font-size: clamp(23px, 2.5vw, 33px);
    line-height: 1.08;
    letter-spacing: -.6px;
    font-weight: 900;
    text-transform: uppercase;
    overflow-wrap: anywhere;
}
.ft-sidebar .ft-card-middle h4 a {
    color: #0b0b0b;
    text-decoration: none;
}
.ft-sidebar .ft-card-middle h4 a:hover { color: var(--ft-cyan); }
.ft-sidebar .ft-card-watch {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #80929a;
    font-size: 13px;
    font-weight: 800;
    line-height: 1;
    text-decoration: none;
    white-space: nowrap;
}
.ft-sidebar .ft-watch-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 17px;
    border-radius: 5px;
    background: #80929a;
    color: #fff;
    font-size: 10px;
    line-height: 1;
}
.ft-sidebar .ft-card-watch:hover { color: var(--ft-cyan); }
.ft-sidebar .ft-card-watch:hover .ft-watch-icon { background: var(--ft-cyan); }

.ft-sidebar .ft-card-bottom {
    min-height: 60px;
    border-top: 1px solid #e4e4e4;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    font-size: 14px;
    line-height: 1.35;
}
.ft-sidebar .ft-card-bottom span { min-width: 0; color: #121212; }
.ft-sidebar .ft-card-bottom a {
    color: #111;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
}
.ft-sidebar .ft-card-bottom a:hover { color: var(--ft-cyan); }

.ft-empty {
    padding: 25px;
    background: #f5f5f5;
    color: #777;
    font-size: 13px;
}

/* TABLET */
@media (max-width: 1024px) {
    .ft-layout {
        grid-template-columns: minmax(0,1fr) minmax(270px,.85fr);
        gap: 18px;
    }

    .ft-sidebar .ft-event-card { padding: 19px 20px 0; }
    .ft-sidebar .ft-card-top { font-size: 11px; }
    .ft-sidebar .ft-card-middle {
        grid-template-columns: 55px minmax(0,1fr);
        gap: 12px;
        min-height: 105px;
    }
    .ft-sidebar .ft-card-month { font-size: 22px; }
    .ft-sidebar .ft-card-middle h4 { font-size: 21px; }
    .ft-sidebar .ft-card-watch { grid-column: 2; font-size: 11px; }
    .ft-sidebar .ft-card-bottom { font-size: 11px; min-height: 50px; }
}

/* MOBILE */
@media (max-width: 767px) {
    .ft-page {
        width: calc(100% - 28px);
        margin: 20px auto 50px;
    }

    .ft-layout {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .ft-banner {
        min-height: 270px;
        padding: 20px;
    }

    .ft-banner h2 {
        font-size: 25px;
    }

    .ft-live {
        top: 12px;
        right: 12px;
    }

    .ft-matchup {
        grid-template-columns: 1fr 36px 1fr;
        gap: 5px;
        padding: 15px 10px;
    }

    .ft-team img {
        width: 52px;
        height: 52px;
    }

    .ft-versus {
        font-size: 17px;
    }

    .ft-team strong {
        font-size: 13px;
    }

    .ft-information {
        padding: 14px;
    }

    .ft-info-row {
        align-items: flex-start;
        font-size: 12px;
    }

    .ft-sidebar .ft-card-middle {
        grid-template-columns: 75px minmax(0,1fr) auto;
    }
    .ft-sidebar .ft-card-watch { grid-column: auto; }
}

@media (max-width: 420px) {
    .ft-sidebar .ft-card-middle {
        grid-template-columns: 65px minmax(0,1fr);
    }
    .ft-sidebar .ft-card-watch { grid-column: 2; }
}

@media (prefers-reduced-motion: reduce) {
    .ft-live-dot {
        animation: none;
    }

    .ft-event-card,
    .ft-watch-bar {
        transition: none;
    }
}
</style>

<?php
endwhile;

get_footer();
