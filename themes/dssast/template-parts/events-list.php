<?php
$page = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$events = dssast_events_query( 12, $page, true );
?>
<main class="events-page">
    <div class="events-page__heading">
        <p class="events-page__eyebrow">COMPETITIONS</p>
        <h1>赛事介绍</h1>
        <p>了解比赛方向、参赛要求与报名安排，找到适合自己的下一次挑战。</p>
    </div>
    <?php if ( $events && $events->have_posts() ) : ?>
        <div class="events-grid">
            <?php foreach ( $events->posts as $event_post ) : ?>
                <?php get_template_part( 'template-parts/event-card', null, array( 'post' => $event_post, 'heading' => 'h2' ) ); ?>
            <?php endforeach; ?>
        </div>
        <?php if ( $events->max_num_pages > 1 ) : ?>
            <nav class="pagination" aria-label="赛事分页"><?php echo paginate_links( array( 'total' => $events->max_num_pages, 'current' => $page, 'prev_text' => '上一页', 'next_text' => '下一页' ) ); ?></nav>
        <?php endif; ?>
    <?php else : ?>
        <p class="events-page__empty">暂无已发布的赛事，后续安排将在这里更新。</p>
    <?php endif; ?>
</main>
