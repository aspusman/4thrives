
<?php
/**
 * 4Thrives - Single Blog Post Template
 * Theme: Hello Elementor Child
 *
 * Dynamic editorial header + Elementor content
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

while ( have_posts() ) :
    the_post();

    $post_id = get_the_ID();

    // Article information.
    $title   = get_the_title( $post_id );
    $excerpt = get_the_excerpt( $post_id );
    $author  = get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) );
    $date    = get_the_date( 'F d, Y', $post_id );

    // Categories.
    $categories = get_the_category( $post_id );

    $primary_category = '';

    if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
        $primary_category = $categories[0]->name;
    }

    // Tags.
    $tags = get_the_tags( $post_id );

    $tag_names = array();

    if ( $tags && ! is_wp_error( $tags ) ) {
        foreach ( $tags as $tag ) {
            $tag_names[] = $tag->name;
        }
    }

    // Bottom-right article taxonomy text.
    $meta_parts = array();

    if ( $primary_category ) {
        $meta_parts[] = $primary_category;
    }

    if ( ! empty( $tag_names ) ) {
        $meta_parts[] = implode( ', ', $tag_names );
    }

    $article_meta = implode( ' · ', $meta_parts );

    // Calculate reading time from post content.
    // Elementor's stored content may need separate handling
    // if the post body is built entirely with Elementor.
    $raw_content = get_post_field( 'post_content', $post_id );
    $clean_text  = wp_strip_all_tags(
        strip_shortcodes( $raw_content )
    );

    $word_count = str_word_count( $clean_text );
    $read_time  = max( 1, (int) ceil( $word_count / 200 ) );

    // Journal / blog listing URL.
    $posts_page_id = (int) get_option( 'page_for_posts' );

    $journal_url = $posts_page_id
        ? get_permalink( $posts_page_id )
        : home_url( '/journal' );

    ?>

    <main class="ft-article-page">

        <!-- ARTICLE HEADER -->
        <header class="ft-article-header">

            <div class="ft-article-header-inner">

                <!-- TOP NAVIGATION -->
                <div class="ft-article-topbar">

                    <a class="ft-back-journal"
                       href="<?php echo esc_url( $journal_url ); ?>">
                        <span aria-hidden="true">←</span>
                        BACK TO JOURNAL
                    </a>

                    <?php if ( $primary_category ) : ?>
                        <span class="ft-article-category">
                            THE JOURNEY / <?php echo esc_html( $primary_category ); ?>
                        </span>
                    <?php endif; ?>

                </div>

                <!-- MAIN TITLE -->
                <h1 class="ft-article-title">
                    <?php echo esc_html( $title ); ?>
                </h1>

                <!-- EXCERPT + READING TIME -->
                <div class="ft-article-intro">

                    <?php if ( $excerpt ) : ?>
                        <div class="ft-article-excerpt">
                            <?php echo esc_html( $excerpt ); ?>
                        </div>
                    <?php endif; ?>

                    <div class="ft-reading-time">
                        <?php echo esc_html( $read_time ); ?> MIN READ
                    </div>

                </div>

                <!-- ARTICLE META BAR -->
                <div class="ft-article-meta">

                    <div class="ft-article-meta-left">
                        BY <?php echo esc_html( $author ); ?>
                        <span class="ft-meta-slash">/</span>
                        <?php echo esc_html( $date ); ?>
                    </div>

                    <?php if ( $article_meta ) : ?>
                        <div class="ft-article-meta-right">
                            <?php echo esc_html( $article_meta ); ?>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

        </header>

        <!-- ELEMENTOR ARTICLE BODY -->
        <div class="ft-article-content">
            <?php the_content(); ?>
        </div>

    </main>

    <style>
        /* BASE */
        .ft-article-page,
        .ft-article-page * {
            box-sizing: border-box;
        }

        .ft-article-page {
            width: 100%;
            margin: 0;
            padding: 0;
            background: #fff;
            color: #080808;
        }

        /* EDITORIAL HEADER */
        .ft-article-header {
            width: 100%;
            background: #fff;
            padding: 35px 24px 22px;
        }

        .ft-article-header-inner {
            max-width: 1440px;
            margin: 0 auto;
        }

        /* TOP NAVIGATION */
        .ft-article-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            margin-bottom: 28px;
        }

        .ft-back-journal,
        .ft-article-category {
            font-size: 12px;
            line-height: 1.4;
            font-weight: 800;
            text-transform: uppercase;
            color: #080808;
        }

        .ft-back-journal {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: color .2s ease;
        }

        .ft-back-journal:hover {
            color: #A3151D;
        }

        .ft-back-journal span {
            font-size: 17px;
        }

        .ft-article-category {
            text-align: right;
        }

        /* TITLE */
        .ft-article-title {
            max-width: 1100px;
            margin: 0 0 18px;
            padding: 0;
                font-size: clamp(42px, 4.3vw, 90px);
            line-height: 1.4;
            letter-spacing: -.035em;
            font-weight: 900;
            text-transform: uppercase;
            color: #000;
            overflow-wrap: anywhere;
        }

        /* EXCERPT AND READ TIME */
        .ft-article-intro {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 24px;
            margin-bottom: 25px;
        }

        .ft-article-excerpt {
            max-width: 810px;
            font-size: clamp(16px, 1.5vw, 22px);
            line-height: 1.35;
            font-weight: 400;
            color: #353535;
        }

        .ft-reading-time {
            flex-shrink: 0;
            font-size: 11px;
            font-weight: 700;
            color: #7c929f;
            white-space: nowrap;
            text-transform: uppercase;
        }

        /* META BAR */
        .ft-article-meta {
            width: 100%;
            padding: 17px 0;
            border-top: 1px solid #d8d8d8;
            border-bottom: 1px solid #d8d8d8;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .ft-article-meta-left,
        .ft-article-meta-right {
            font-size: 11px;
            line-height: 1.5;
            font-weight: 500;
            text-transform: uppercase;
        }

        .ft-article-meta-left {
            color: #111;
        }

        .ft-article-meta-right {
            color: #7c929f;
            text-align: right;
        }

        .ft-meta-slash {
            display: inline-block;
            padding: 0 8px;
        }

        /* ELEMENTOR ARTICLE CONTENT */
        .ft-article-content {
            width: 100%;
            padding: 0;
            margin: 0;
        }

        .ft-article-content .elementor {
            width: 100%;
        }

        /* TABLET */
        @media (max-width: 1024px) {

            .ft-article-header {
                padding: 30px 20px 20px;
            }

            .ft-article-title {
                font-size: clamp(40px, 6.5vw, 68px);
            }

            .ft-article-excerpt {
                font-size: 17px;
            }
        }

        /* MOBILE */
        @media (max-width: 767px) {

            .ft-article-header {
                padding: 24px 16px 18px;
            }

            .ft-article-topbar {
                align-items: flex-start;
                margin-bottom: 26px;
                gap: 12px;
            }

            .ft-back-journal,
            .ft-article-category {
                font-size: 10px;
            }

            .ft-article-title {
                font-size: clamp(36px, 9vw, 54px);
                
                line-height: 1.3;
                margin-bottom: 20px;
            }

            .ft-article-intro {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
                margin-bottom: 22px;
            }

            .ft-article-excerpt {
                max-width: 100%;
                font-size: 15px;
                line-height: 1.5;
            }

            .ft-reading-time {
                font-size: 10px;
            }

            .ft-article-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
                padding: 14px 0;
            }

            .ft-article-meta-left,
            .ft-article-meta-right {
                font-size: 10px;
            }

            .ft-article-meta-right {
                text-align: left;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .ft-back-journal {
                transition: none;
            }
        }
    </style>

    <?php

endwhile;

get_footer();
