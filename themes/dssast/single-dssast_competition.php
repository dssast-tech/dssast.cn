<?php get_header(); ?>
<main>
    <?php while ( have_posts() ) : the_post(); $event = dssast_event_data( get_post() ); ?>
        <article class="event-reader">
            <p class="event-reader__back"><a href="<?php echo esc_url( dssast_events_url() ); ?>">返回赛事列表</a></p>
            <?php if ( ! post_password_required() ) : ?>
                <p class="event-reader__category"><?php echo esc_html( implode( ' · ', $event['categories'] ) ); ?></p>
            <?php endif; ?>
            <h1><?php the_title(); ?></h1>
            <?php if ( ! post_password_required() && has_excerpt() ) : ?><p class="event-reader__intro"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
            <?php if ( ! post_password_required() && has_post_thumbnail() ) : ?><div class="event-reader__cover"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
            <div class="event-reader__body">
                <?php the_content(); ?>
                <?php wp_link_pages(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
