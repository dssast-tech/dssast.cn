<?php
/** One published competition; used by the homepage and event directory. */
$event_post = $args['post'] ?? null;
if ( ! $event_post instanceof WP_Post ) {
    return;
}
$event = dssast_event_data( $event_post );
$heading = ( $args['heading'] ?? 'h3' ) === 'h2' ? 'h2' : 'h3';
?>
<article class="event-card">
    <a class="event-card__link" href="<?php echo esc_url( $event['url'] ); ?>" aria-labelledby="event-title-<?php echo esc_attr( $event_post->ID ); ?>">
        <div class="event-card__cover">
            <?php if ( has_post_thumbnail( $event_post ) ) : ?>
                <?php echo get_the_post_thumbnail( $event_post, 'large', array( 'class' => 'event-card__image', 'loading' => 'lazy', 'alt' => '' ) ); ?>
            <?php else : ?>
                <div class="event-card__placeholder" aria-hidden="true">
                    <span>DSSAST · COMPETITIONS</span>
                    <svg viewBox="0 0 96 96" fill="none"><path d="M29 18h38v20c0 17-8 27-19 27S29 55 29 38V18Zm0 6H16v12c0 12 6 18 18 18m33-30h13v12c0 12-6 18-18 18M48 65v14M34 80h28" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            <?php endif; ?>
            <span class="event-card__status event-card__status--<?php echo esc_attr( $event['status'] ); ?>"><?php echo esc_html( $event['status_label'] ); ?></span>
        </div>
        <div class="event-card__body">
            <?php if ( $event['categories'] ) : ?><p class="event-card__category"><?php echo esc_html( implode( ' · ', $event['categories'] ) ); ?></p><?php endif; ?>
            <?php printf( '<%1$s id="event-title-%2$d" class="event-card__title">%3$s</%1$s>', $heading, $event_post->ID, esc_html( $event['title'] ) ); ?>
            <?php if ( $event['summary'] ) : ?><p class="event-card__summary"><?php echo esc_html( $event['summary'] ); ?></p><?php endif; ?>
            <dl class="event-card__meta">
                <div><dt>赛事日期</dt><dd><?php if ( $event['date_iso'] ) : ?><time datetime="<?php echo esc_attr( $event['date_iso'] ); ?>"><?php echo esc_html( $event['date'] ); ?></time><?php else : ?>日期待公布<?php endif; ?></dd></div>
                <?php if ( $event['deadline'] ) : ?><div><dt>报名截止</dt><dd><?php echo esc_html( $event['deadline'] ); ?></dd></div><?php endif; ?>
            </dl>
            <span class="event-card__read">查看赛事介绍</span>
        </div>
    </a>
</article>
