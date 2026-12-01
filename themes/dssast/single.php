<?php get_header(); ?>
<main>
    <?php while ( have_posts() ) : the_post();
        $section = '';
        foreach ( array( 'announcements', 'news' ) as $candidate ) {
            $term = dssast_home_feed_term( $candidate );
            if ( $term && has_term( $term->term_id, 'category' ) ) {
                $section = $candidate;
                break;
            }
        }
        $label = 'announcements' === $section ? '公告' : ( 'news' === $section ? '新闻' : '文章' );
        $back_url = $section ? dssast_editorial_url( $section ) : home_url( '/' );
        ?>
        <article class="editorial-reader">
            <p class="editorial-reader__back"><a href="<?php echo esc_url( $back_url ); ?>"><?php echo esc_html( $section ? '返回' . $label . '列表' : '返回首页' ); ?></a></p>
            <div class="editorial-reader__meta"><span><?php echo esc_html( $label ); ?></span><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'Y年n月j日' ) ); ?></time></div>
            <h1><?php the_title(); ?></h1>
            <?php if ( ! post_password_required() && has_post_thumbnail() ) : ?><div class="editorial-reader__cover"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
            <div class="editorial-reader__body">
                <?php the_content(); ?>
                <?php wp_link_pages(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
