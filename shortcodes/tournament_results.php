<?php 
/**
 * 4Thrives - Tournament Results Shortcode
 *
 * Usage: [ft_tournament_results]
 * Custom Post Type: ft_tournament
 * Requires: Advanced Custom Fields
 */

add_shortcode('ft_tournament_results', 'ft_render_tournament_results');

function ft_render_tournament_results($atts) {

    $atts = shortcode_atts([
        'limit' => -1,
    ], $atts, 'ft_tournament_results');

    $limit = intval($atts['limit']);

    if ($limit === 0 || $limit < -1) {
        $limit = -1;
    }

    $args = [
        'post_type'      => 'ft_tournament',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'meta_query'     => [
            [
                'key'     => 'ft_show_in_results',
                'value'   => '1',
                'compare' => '='
            ],
            [
                'key'     => 'ft_result_date',
                'compare' => 'EXISTS'
            ]
        ],
        'meta_key'       => 'ft_result_date',
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC'
    ];

    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return '<p class="ft-results-empty">No tournament results available.</p>';
    }

    ob_start();
    ?>

    <div class="ft-results-wrapper">

        <?php while ($query->have_posts()) : $query->the_post();

            $post_id = get_the_ID();

            $rank = get_field('ft_result_rank', $post_id);
            $tier = get_field('ft_result_tier', $post_id);
            $date = get_field('ft_result_date', $post_id);
            $prize = get_field('ft_result_prize', $post_id);
            $currency = get_field('ft_result_currency', $post_id);
            $external_url = get_field('ft_result_url', $post_id);

            $title = get_the_title($post_id);

            // Format ranking.
            $rank_number = (int) $rank;

            if ($rank_number > 0) {
                $last_two = $rank_number % 100;
                $last_one = $rank_number % 10;

                if ($last_two >= 11 && $last_two <= 13) {
                    $suffix = 'th';
                } else {
                    $suffix = match ($last_one) {
                        1 => 'st',
                        2 => 'nd',
                        3 => 'rd',
                        default => 'th'
                    };
                }

                $rank_display = $rank_number . $suffix;
            } else {
                $rank_display = '—';
            }

            // ACF Date Picker raw format: Ymd.
            $raw_date = get_post_meta(
                $post_id,
                'ft_result_date',
                true
            );

            $date_object = DateTimeImmutable::createFromFormat(
                '!Ymd',
                (string) $raw_date
            );

            $date_display = $date_object
                ? strtoupper($date_object->format('F Y'))
                : '';

            // Currency formatting.
            $currency_symbols = [
                'USD' => '$',
                'PKR' => 'Rs ',
                'EUR' => '€',
                'GBP' => '£'
            ];

            $symbol = $currency_symbols[$currency] ?? '$';

            $prize_display = is_numeric($prize)
                ? $symbol . number_format_i18n((float) $prize, 0)
                : '—';

            // Link to external result or tournament page.
            $result_url = !empty($external_url)
                ? $external_url
                : get_permalink($post_id);

        ?>

            <article class="ft-result-row">

                <!-- RANK -->
                <div class="ft-result-rank">
                    <?php echo esc_html($rank_display); ?>
                </div>

                <!-- TOURNAMENT INFORMATION -->
                <div class="ft-result-info">

                    <div class="ft-result-meta">
                        <?php echo esc_html($date_display); ?>

                        <?php if (!empty($tier)) : ?>
                            <span class="ft-meta-divider"> / </span>
                            <?php echo esc_html($tier); ?>
                        <?php endif; ?>
                    </div>

                    <h3 class="ft-result-title">
                        <a href="<?php echo esc_url($result_url); ?>">
                            <?php echo esc_html($title); ?>
                        </a>
                    </h3>

                </div>

                <!-- PRIZE -->
                <div class="ft-result-prize">

                    <div class="ft-prize-amount">
                        <?php echo esc_html($prize_display); ?>
                    </div>

                    <div class="ft-prize-label">
                        PRIZE EARNED
                    </div>

                </div>

            </article>

        <?php endwhile; ?>

    </div>
	
	<style>
	
/* ========================================
   4THRIVES - TOURNAMENT RESULTS
======================================== */

.ft-results-wrapper {
    width: 100%;
    max-width: 100%;
    margin: 0 auto;
    background: #ffffff;
}

/* RESULT ROW */
.ft-result-row {
    display: grid;
    grid-template-columns: 120px minmax(0, 1fr) 260px;
    column-gap: 24px;
    align-items: center;
    min-height: 126px;
    padding: 25px 0;
    border-bottom: 1px solid #e5e5e5;
    transition: background-color 0.25s ease;
}

.ft-result-row:last-child {
    border-bottom: none;
}

/* RANKING */
.ft-result-rank {
    font-size: clamp(38px, 3.2vw, 48px);
    font-weight: 900;
    line-height: 1;
    color: #A3151D;
    letter-spacing: -1.5px;
}

/* TOURNAMENT INFO */
.ft-result-info {
    min-width: 0;
}

/* DATE + TIER */
.ft-result-meta {
    font-size: 17px;
    font-weight: normal;
    line-height: 1.4;
    letter-spacing: 0.1px;
    color: #777c83;
    text-transform: uppercase;
    margin-bottom: 2px;
}

.ft-meta-divider {
    color: #777c83;
}

/* TOURNAMENT TITLE */
.ft-result-title {
    margin: 0 !important;
    padding: 0;
    font-size: clamp(23px, 1.9vw, 34px);
    font-weight: 900;
    line-height: 1.15;
    letter-spacing: -0.7px;
    text-transform: uppercase;
    color: #080808;
}

.ft-result-title a {
    color: inherit;
    text-decoration: none;
    transition: color 0.25s ease;
}

.ft-result-title a:hover {
    color: #A3151D;
}

/* PRIZE */
.ft-result-prize {
    text-align: right;
}

.ft-prize-amount {
    font-size: clamp(28px, 2.7vw, 40px);
    font-weight: 900;
    line-height: 1.1;
    letter-spacing: -0.8px;
    color: #080808;
    white-space: nowrap;
}

.ft-prize-label {
    font-size: 15px;
    font-weight: normal;
    line-height: 1.35;
    color: #777c83;
    text-transform: uppercase;
}

/* EMPTY STATE */
.ft-results-empty {
    text-align: center;
    padding: 50px 20px;
    color: #777c83;
    font-size: 17px;
}

/* TABLET */
@media (max-width: 1024px) {

    .ft-result-row {
        grid-template-columns: 90px minmax(0, 1fr) 190px;
        gap: 18px;
        min-height: 110px;
    }

    .ft-result-rank {
        font-size: 38px;
    }

    .ft-result-meta {
        font-size: 14px;
    }

    .ft-result-title {
        font-size: 25px;
    }

    .ft-prize-amount {
        font-size: 30px;
    }

    .ft-prize-label {
        font-size: 12px;
    }
}

/* MOBILE */
@media (max-width: 767px) {

    .ft-result-row {
        grid-template-columns: 70px minmax(0, 1fr);
        column-gap: 12px;
        row-gap: 14px;
        padding: 22px 0;
        min-height: auto;
    }

    .ft-result-rank {
        font-size: 32px;
        align-self: start;
    }

    .ft-result-meta {
        font-size: 11px;
        margin-bottom: 5px;
    }

    .ft-result-title {
        font-size: 19px;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }

    .ft-result-prize {
        grid-column: 2;
        text-align: left;
    }

    .ft-prize-amount {
        font-size: 26px;
    }

    .ft-prize-label {
        font-size: 11px;
    }
}

	</style>

    <?php

    wp_reset_postdata();

    return ob_get_clean();
}
