<?php
/**
 * 4Thrives tournament archive
 * Place in: wp-content/themes/hello-elementor-child/archive-ft_tournament.php
 * Shows every published ft_tournament post, three cards per desktop row.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

// Fields in the user's ACF group are individual fields and use these exact names.
function ft_archive_value( $key, $id ) {
    $value = function_exists( 'get_field' ) ? get_field( $key, $id ) : get_post_meta( $id, $key, true );
    return is_scalar( $value ) ? trim( (string) $value ) : '';
}

$all_tournaments = new WP_Query( array(
    'post_type'           => 'ft_tournament',
    'post_status'         => 'publish',
    'posts_per_page'      => -1, // Every published tournament, no date filtering.
    'orderby'             => 'date',
    'order'               => 'DESC',
    'ignore_sticky_posts' => true,
) );
?>
<main class="ft-archive">
    <header class="ft-archive-header">
        <div>
            <span class="ft-archive-eyebrow">ESPORTS SCHEDULE</span>
            <h1>ALL TOURNAMENTS</h1>
        </div>
        <span class="ft-archive-heading-line" aria-hidden="true"></span>
    </header>

    <?php if ( $all_tournaments->have_posts() ) : ?>
        <div class="ft-archive-grid">
            <?php while ( $all_tournaments->have_posts() ) : $all_tournaments->the_post();
                $id          = get_the_ID();
                $game        = ft_archive_value( 'ft_game_name', $id );
                $tier        = ft_archive_value( 'ft_event_tier', $id );
                $months      = ft_archive_value( 'ft_display_months', $id );
                $date_text   = ft_archive_value( 'ft_date_description', $id );
                $watch       = ft_archive_value( 'ft_watch_url', $id );
                $details     = ft_archive_value( 'ft_details_url', $id );
                $start       = ft_archive_value( 'ft_start_date', $id );
                $permalink   = get_permalink( $id );

                // ACF date picker returns YYYYMMDD by default.
                $date_obj = false;
                foreach ( array( 'Ymd', 'd/m/Y', 'Y-m-d' ) as $format ) {
                    $parsed = DateTimeImmutable::createFromFormat( '!' . $format, $start, wp_timezone() );
                    if ( $parsed && $parsed->format( $format ) === $start ) {
                        $date_obj = $parsed;
                        break;
                    }
                }
                if ( ! $months && $date_obj ) { $months = strtoupper( wp_date( 'M', $date_obj->getTimestamp() ) ); }
                if ( ! $date_text && $date_obj ) { $date_text = wp_date( 'F Y', $date_obj->getTimestamp() ); }
                $watch = filter_var( $watch, FILTER_VALIDATE_URL ) && in_array( strtolower( (string) wp_parse_url( $watch, PHP_URL_SCHEME ) ), array( 'https', 'http' ), true ) ? $watch : '';
                $details = filter_var( $details, FILTER_VALIDATE_URL ) && in_array( strtolower( (string) wp_parse_url( $details, PHP_URL_SCHEME ) ), array( 'https', 'http' ), true ) ? $details : '';
                $details = $details ?: $permalink;
            ?>
                <article class="ft-archive-card">
                    <div class="ft-archive-card-top">
                        <span><?php echo esc_html( $game ?: 'ESPORTS' ); ?></span>
                        <span><?php echo esc_html( $tier ); ?></span>
                    </div>
                    <div class="ft-archive-card-main">
                        <div class="ft-archive-month"><?php echo nl2br( esc_html( strtoupper( $months ) ) ); ?></div>
                        <h2><a href="<?php echo esc_url( $permalink ); ?>"><?php the_title(); ?></a></h2>
                        <?php if ( $watch ) : ?>
                            <a class="ft-archive-watch" href="<?php echo esc_url( $watch ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Watch <?php echo esc_attr( get_the_title() ); ?>">
                                WATCH <span class="ft-archive-play" aria-hidden="true">&#9654;</span>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="ft-archive-card-bottom">
                        <span><?php echo esc_html( $date_text ?: 'Dates TBC' ); ?></span>
                        <a href="<?php echo esc_url( $details ); ?>" <?php if ( $details !== $permalink ) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>DETAILS</a>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <?php wp_reset_postdata(); ?>
    <?php else : ?>
        <p class="ft-archive-empty">No tournaments have been published yet.</p>
    <?php endif; ?>
</main>

<style>
.ft-archive,.ft-archive *{box-sizing:border-box}
.ft-archive{--ft-accent:#A3151D;width:min(calc(100% - 36px),1440px);margin:36px auto 80px;color:#111}
.ft-archive-header{display:flex;align-items:end;justify-content:space-between;margin-bottom:26px;gap:20px}
.ft-archive-eyebrow{display:block;color:var(--ft-accent);font-size:13px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase}
.ft-archive-header h1{margin:4px 0 0;font-size:clamp(25px,3vw,38px);font-weight:900;line-height:1.1;letter-spacing:-.6px;color:#111}
.ft-archive-heading-line{width:48px;height:1px;background:#777}
.ft-archive-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px;align-items:stretch}
.ft-archive-card{display:flex;flex-direction:column;min-width:0;border:1px solid #e3e3e3;padding:22px 22px 0;background:#fff;transition:border-color .2s,transform .2s}
.ft-archive-card:hover{border-color:#a5b7b8;transform:translateY(-2px)}
.ft-archive-card-top{display:flex;justify-content:space-between;gap:12px;color:#7f929b;font-size:11px;line-height:1.3;font-weight:500;text-transform:uppercase}
.ft-archive-card-main{display:grid;grid-template-columns:minmax(0,80px) minmax(0,1fr) auto;align-items:center;gap:12px;min-height:116px;padding:15px 0 18px}
.ft-archive-month{font-size:clamp(22px,2vw,27px);color:var(--ft-accent);font-weight:900;line-height:1.04;white-space:pre-line;overflow-wrap:anywhere;text-transform:uppercase}
.ft-archive-card-main h2{min-width:0;margin:0!important;padding:0;font-size:clamp(19px,1.85vw,25px);font-weight:900;line-height:1.08;letter-spacing:-.45px;text-transform:uppercase;overflow-wrap:anywhere;color:#070707}
.ft-archive-card-main h2 a{color:inherit!important;text-decoration:none!important}
.ft-archive-card-main h2 a:hover{color:var(--ft-accent)!important}
.ft-archive-watch{display:inline-flex;align-items:center;gap:6px;text-decoration:none!important;white-space:nowrap;color:#80929a!important;font-size:10px;font-weight:800}
.ft-archive-play{display:inline-flex;align-items:center;justify-content:center;width:20px;height:15px;border-radius:4px;background:#81939b;color:#fff;font-size:9px;line-height:1}
.ft-archive-watch:hover{color:var(--ft-accent)!important}
.ft-archive-watch:hover .ft-archive-play{background:var(--ft-accent)}
.ft-archive-card-bottom{margin-top:auto;min-height:52px;padding:12px 0;display:flex;align-items:center;justify-content:space-between;gap:12px;border-top:1px solid #e5e5e5;font-size:11px;line-height:1.4}
.ft-archive-card-bottom span{min-width:0;color:#111}
.ft-archive-card-bottom a{flex-shrink:0;color:#111!important;text-decoration:none!important;font-size:11px;font-weight:600}
.ft-archive-card-bottom a:hover{color:var(--ft-accent)!important}
.ft-archive-empty{background:#f5f5f5;padding:25px;color:#666}
@media(max-width:1100px){.ft-archive-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ft-archive-card-main{grid-template-columns:90px minmax(0,1fr) auto}.ft-archive-card-main h2{font-size:24px}}
@media(max-width:650px){.ft-archive{width:calc(100% - 28px);margin:24px auto 55px}.ft-archive-grid{grid-template-columns:minmax(0,1fr);gap:16px}.ft-archive-card{padding:20px 18px 0}.ft-archive-card-main{grid-template-columns:67px minmax(0,1fr) auto;gap:10px;min-height:100px}.ft-archive-month{font-size:24px}.ft-archive-card-main h2{font-size:20px}.ft-archive-watch{font-size:9px}.ft-archive-card-bottom{font-size:11px}}
@media(max-width:390px){.ft-archive-card-main{grid-template-columns:60px minmax(0,1fr)}.ft-archive-watch{grid-column:2}}
@media(prefers-reduced-motion:reduce){.ft-archive-card{transition:none}}
</style>
<?php get_footer();
