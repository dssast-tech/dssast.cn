<?php
get_header();
?>
<main class="mailbox-page">
    <?php if ( shortcode_exists( 'dssast_mailbox' ) ) : ?>
        <?php echo do_shortcode( '[dssast_mailbox]' ); ?>
    <?php else : ?>
        <p data-empty>科协信箱暂未开放。</p>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
