<?php
/** Anonymous inbox: originals stay private; only separately approved Q&A is displayed. */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
    $caps = array_fill_keys( array( 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts',
        'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts',
        'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options' );
    register_post_type( 'dssast_feedback', array(
        'label' => '科协信箱', 'public' => false, 'publicly_queryable' => false,
        'exclude_from_search' => true, 'show_ui' => false, 'show_in_rest' => false,
        'rewrite' => false, 'query_var' => false, 'supports' => array(),
        'capabilities' => $caps, 'map_meta_cap' => true,
    ) );
    // Runs for existing installations as well as first activation, without resetting content.
    if ( ! get_option( 'dssast_mailbox_page_initialized' ) ) {
        $page = get_page_by_path( 'mailbox' );
        $id = $page ? $page->ID : wp_insert_post( wp_slash( array(
            'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'mailbox',
            'post_title' => '科协信箱', 'post_content' => '[dssast_mailbox]',
        ) ), true );
        if ( $id && ! is_wp_error( $id ) ) {
            update_option( 'dssast_mailbox_page_initialized', $id, false );
        }
    }
} );

function dssast_mailbox_url() {
    $page = get_page_by_path( 'mailbox' );
    return $page ? get_permalink( $page ) : home_url( '/mailbox/' );
}

function dssast_mailbox_input( $key ) {
    return isset( $_POST[$key] ) && is_string( $_POST[$key] )
        ? sanitize_textarea_field( wp_unslash( $_POST[$key] ) ) : '';
}

function dssast_mailbox_length( $value ) {
    return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : preg_match_all( '/./us', $value );
}

function dssast_mailbox_submit() {
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
        wp_die( '请通过信箱表单提交。', '', array( 'response' => 405 ) );
    }
    if ( ! wp_verify_nonce( dssast_mailbox_input( 'dssast_mailbox_nonce' ), 'dssast_mailbox_submit' ) ) {
        wp_die( '页面已过期，请返回刷新后重试。', '', array( 'response' => 403, 'back_link' => true ) );
    }
    $message = dssast_mailbox_input( 'message' );
    $length = dssast_mailbox_length( $message );
    if ( '' !== dssast_mailbox_input( 'website' ) || $length < 5 || $length > 3000 ) {
        wp_die( '请填写 5–3000 字的意见或问题。', '', array( 'response' => 400, 'back_link' => true ) );
    }
    // Short-lived, salted rate-limit key; neither IP nor account identity is saved with a letter.
    $key = 'dssast_mail_' . wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
    if ( get_transient( $key ) ) {
        wp_die( '提交过于频繁，请稍等一分钟再试。', '', array( 'response' => 429, 'back_link' => true ) );
    }
    $id = wp_insert_post( wp_slash( array(
        'post_type' => 'dssast_feedback', 'post_status' => 'pending', 'post_author' => 0,
        'post_title' => wp_html_excerpt( $message, 36, '…' ), 'post_content' => $message,
        'comment_status' => 'closed', 'ping_status' => 'closed',
    ) ), true );
    if ( is_wp_error( $id ) || ! $id ) {
        wp_die( '暂时无法提交，请稍后重试。', '', array( 'response' => 500, 'back_link' => true ) );
    }
    set_transient( $key, 1, MINUTE_IN_SECONDS );
    wp_safe_redirect( add_query_arg( 'mailbox_sent', '1', dssast_mailbox_url() ) . '#write', 303 );
    exit;
}
add_action( 'admin_post_nopriv_dssast_mailbox_submit', 'dssast_mailbox_submit' );
add_action( 'admin_post_dssast_mailbox_submit', 'dssast_mailbox_submit' );

add_shortcode( 'dssast_mailbox', function () {
    $page = isset( $_GET['mailbox_page'] ) && is_string( $_GET['mailbox_page'] ) ? max( 1, absint( $_GET['mailbox_page'] ) ) : 1;
    $query = new WP_Query( array(
        'post_type' => 'dssast_feedback', 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => 10, 'paged' => $page, 'orderby' => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
        'meta_query' => array(
            array( 'key' => '_dssast_public_question', 'value' => '', 'compare' => '!=' ),
            array( 'key' => '_dssast_answer', 'value' => '', 'compare' => '!=' ),
        ),
        'update_post_term_cache' => false,
    ) );
    ob_start(); ?>
    <div class="mailbox">
        <div class="mailbox-intro">
            <p class="mailbox-eyebrow">DSSAST · 科协信箱</p>
            <h1>你的声音，我们认真听。</h1>
            <p>关于活动、赛事、学习资源，或是对科协工作的建议，都可以在这里告诉我们。</p>
            <a class="mailbox-link" href="#answers">查看公开答复</a>
        </div>
        <div class="mailbox-layout">
            <section class="mailbox-compose" id="write" aria-labelledby="mailbox-write-title">
                <h2 id="mailbox-write-title">写一封匿名来信</h2>
                <p>无需登录，不收集姓名和联系方式。来信仅后台管理员可见，经整理并答复后，可选登为公开问答。</p>
                <?php if ( isset( $_GET['mailbox_sent'] ) && '1' === $_GET['mailbox_sent'] ) : ?>
                    <div class="mailbox-notice" role="status">来信已收到，感谢你的建议。我们会认真阅读，并选择有代表性的问题公开答复。</div>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="dssast_mailbox_submit">
                    <?php wp_nonce_field( 'dssast_mailbox_submit', 'dssast_mailbox_nonce', false ); ?>
                    <div class="mailbox-trap" aria-hidden="true"><label>请留空<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <label for="mailbox-message">意见或问题 <span>必填</span></label>
                    <textarea id="mailbox-message" name="message" rows="9" minlength="5" maxlength="3000" required placeholder="你希望我们改进什么？也可以分享一个新的想法。"></textarea>
                    <p class="mailbox-help">5–3000 字。请勿填写学号、电话等个人信息。</p>
                    <button type="submit">提交匿名来信</button>
                </form>
            </section>
            <section class="mailbox-answers" id="answers" aria-labelledby="mailbox-answers-title">
                <div class="mailbox-section-title"><h2 id="mailbox-answers-title">公开问答</h2><span>已答复并公开 <?php echo esc_html( $query->found_posts ); ?> 条</span></div>
                <p class="mailbox-help">这里展示经管理员答复并确认公开的问题，按最近更新时间排列。</p>
                <?php foreach ( $query->posts as $letter ) : ?>
                    <div class="mailbox-qa">
                        <h3><span>问</span><?php echo esc_html( get_post_meta( $letter->ID, '_dssast_public_question', true ) ); ?></h3>
                        <div class="mailbox-answer"><span>答</span><div><?php echo wpautop( esc_html( get_post_meta( $letter->ID, '_dssast_answer', true ) ) ); ?></div></div>
                        <p class="mailbox-answered-by">笃实书院学生科协 · <time datetime="<?php echo esc_attr( get_post_modified_time( DATE_W3C, false, $letter ) ); ?>"><?php echo esc_html( get_post_modified_time( 'Y年n月j日', false, $letter ) ); ?></time></p>
                    </div>
                <?php endforeach; ?>
                <?php if ( ! $query->posts ) : ?>
                    <div class="mailbox-empty"><h3>期待第一封来信</h3><p>暂时还没有公开答复。你可以先留下问题或建议。</p></div>
                <?php endif; ?>
                <?php if ( $query->max_num_pages > 1 ) : ?>
                    <nav class="mailbox-pagination" aria-label="公开问答分页"><?php echo paginate_links( array(
                        'base' => add_query_arg( 'mailbox_page', '%#%', dssast_mailbox_url() ), 'format' => '',
                        'current' => $page, 'total' => $query->max_num_pages, 'prev_text' => '上一页', 'next_text' => '下一页', 'add_fragment' => '#answers',
                    ) ); ?></nav>
                <?php endif; ?>
            </section>
        </div>
    </div>
    <?php return ob_get_clean();
} );

function dssast_mailbox_admin_url( $args = array() ) {
    return add_query_arg( array_merge( array( 'page' => 'dssast-mailbox' ), $args ), admin_url( 'admin.php' ) );
}

add_action( 'admin_menu', function () {
    $hook = add_menu_page( '科协信箱', '科协信箱', 'manage_options', 'dssast-mailbox', 'dssast_mailbox_admin', 'dashicons-email-alt', 31 );
    add_action( 'load-' . $hook, 'dssast_enqueue_admin_style' );
} );

function dssast_mailbox_admin() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $id = isset( $_GET['letter'] ) && is_string( $_GET['letter'] ) ? absint( $_GET['letter'] ) : 0;
    $letter = $id ? get_post( $id ) : null;
    ?>
    <div class="wrap dssast-admin">
        <h1>科协信箱</h1><hr class="wp-header-end">
        <?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success"><p>操作已保存。</p></div><?php endif; ?>
        <?php if ( $id ) :
            if ( ! $letter || 'dssast_feedback' !== $letter->post_type || 'trash' === $letter->post_status ) {
                echo '<p>来信不存在或已移入回收站。</p></div>'; return;
            } ?>
            <p><a href="<?php echo esc_url( dssast_mailbox_admin_url() ); ?>">返回来信列表</a></p>
            <div class="dssast-mailbox-panel">
                <h2>匿名来信原文</h2>
                <p class="description">收到于 <?php echo esc_html( get_the_date( 'Y-m-d H:i', $letter ) ); ?>。原文仅用于后台处理，前台只展示下方整理后的问题和答复。</p>
                <div class="dssast-mailbox-original"><?php echo esc_html( $letter->post_content ); ?></div>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="dssast_mailbox_manage">
                    <input type="hidden" name="letter" value="<?php echo esc_attr( $id ); ?>">
                    <?php wp_nonce_field( 'dssast_mailbox_manage_' . $id ); ?>
                    <div class="dssast-fields">
                        <div class="dssast-field dssast-field-wide"><label for="public-question">整理后的公开问题</label><textarea id="public-question" name="public_question" rows="4" maxlength="3000"><?php echo esc_textarea( get_post_meta( $id, '_dssast_public_question', true ) ); ?></textarea><p class="description">公开前请去除姓名、联系方式等个人信息。</p></div>
                        <div class="dssast-field dssast-field-wide"><label for="mailbox-answer">科协答复</label><textarea id="mailbox-answer" name="answer" rows="7" maxlength="10000"><?php echo esc_textarea( get_post_meta( $id, '_dssast_answer', true ) ); ?></textarea></div>
                    </div>
                    <label class="dssast-review-choice"><input type="checkbox" name="make_public" value="1" <?php checked( 'publish', $letter->post_status ); ?>> 在前台公开这条问答（必须填写整理后的问题和答复）</label>
                    <p class="description">不勾选可保存内部答复；取消勾选并保存，将撤下已公开问答。</p>
                    <p><button class="button button-primary" name="operation" value="save" type="submit">保存答复与公开设置</button></p>
                </form>
            </div>
        <?php else :
            $tabs = array( 'all' => '全部来信', 'pending' => '待处理', 'private' => '已答复未公开', 'publish' => '已公开', 'trash' => '回收站' );
            $filter = isset( $_GET['status'] ) && is_string( $_GET['status'] ) && isset( $tabs[$_GET['status']] ) ? $_GET['status'] : 'all';
            $page = isset( $_GET['paged'] ) && is_string( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
            $query = new WP_Query( array( 'post_type' => 'dssast_feedback',
                'post_status' => 'all' === $filter ? array( 'pending', 'private', 'publish' ) : $filter,
                'posts_per_page' => 20, 'paged' => $page, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'update_post_term_cache' => false ) ); ?>
            <div class="dssast-list-toolbar"><a href="<?php echo esc_url( admin_url( 'admin.php?page=dssast-management' ) ); ?>">内容管理</a><p>匿名来信默认不公开。处理后可保存内部答复，或选择公开整理后的问答。</p></div>
            <nav class="dssast-tabs" aria-label="信箱筛选"><?php foreach ( $tabs as $key => $label ) : ?><a href="<?php echo esc_url( dssast_mailbox_admin_url( array( 'status' => $key ) ) ); ?>" <?php if ( $key === $filter ) { echo 'aria-current="page"'; } ?>><?php echo esc_html( $label ); ?></a><?php endforeach; ?></nav>
            <div class="dssast-list-panel"><div class="dssast-table-scroll"><table class="dssast-table">
                <thead><tr><th>来信摘要</th><th>状态</th><th>收到时间</th><th>操作</th></tr></thead><tbody>
                <?php foreach ( $query->posts as $item ) : ?>
                    <tr><th scope="row"><?php echo esc_html( $item->post_title ); ?></th><td><?php echo esc_html( $tabs[$item->post_status] ?? $item->post_status ); ?></td><td><?php echo esc_html( get_the_date( 'Y-m-d H:i', $item ) ); ?></td><td>
                        <?php if ( 'trash' !== $item->post_status ) : ?><a href="<?php echo esc_url( dssast_mailbox_admin_url( array( 'letter' => $item->ID ) ) ); ?>">查看与答复</a><?php endif; ?>
                        <form class="dssast-mailbox-action" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <input type="hidden" name="action" value="dssast_mailbox_manage"><input type="hidden" name="letter" value="<?php echo esc_attr( $item->ID ); ?>">
                            <?php wp_nonce_field( 'dssast_mailbox_manage_' . $item->ID ); ?>
                            <button class="button-link" type="submit" name="operation" value="<?php echo 'trash' === $item->post_status ? 'restore' : 'trash'; ?>"><?php echo 'trash' === $item->post_status ? '恢复为待处理' : '移入回收站'; ?></button>
                        </form>
                    </td></tr>
                <?php endforeach; ?>
                <?php if ( ! $query->posts ) : ?><tr><td colspan="4">暂无来信。</td></tr><?php endif; ?>
                </tbody></table></div></div>
            <?php if ( $query->max_num_pages > 1 ) : ?><div class="tablenav"><div class="tablenav-pages"><?php echo paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', dssast_mailbox_admin_url( array( 'status' => $filter ) ) ), 'format' => '', 'current' => $page, 'total' => $query->max_num_pages, 'prev_text' => '上一页', 'next_text' => '下一页' ) ); ?></div></div><?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}

add_action( 'admin_post_dssast_mailbox_manage', function () {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( '无权管理信箱。', '', array( 'response' => 403 ) ); }
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( '请求方式不正确。', '', array( 'response' => 405 ) ); }
    $id = absint( dssast_mailbox_input( 'letter' ) );
    check_admin_referer( 'dssast_mailbox_manage_' . $id );
    $post = get_post( $id );
    if ( ! $post || 'dssast_feedback' !== $post->post_type ) { wp_die( '来信不存在。', '', array( 'response' => 404 ) ); }
    $operation = dssast_mailbox_input( 'operation' );
    $args = array( 'saved' => '1' );
    if ( 'trash' === $operation && 'trash' !== $post->post_status ) {
        $result = wp_trash_post( $id );
    } elseif ( 'restore' === $operation && 'trash' === $post->post_status ) {
        // Restored letters always need review before being made public again.
        $result = wp_untrash_post( $id );
        if ( $result ) { $result = wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ), true ); }
    } elseif ( 'save' === $operation && 'trash' !== $post->post_status ) {
        $question = dssast_mailbox_input( 'public_question' );
        $answer = dssast_mailbox_input( 'answer' );
        $public = '1' === dssast_mailbox_input( 'make_public' );
        if ( ( $public && ( '' === $question || '' === $answer ) ) || dssast_mailbox_length( $question ) > 3000 || dssast_mailbox_length( $answer ) > 10000 ) {
            wp_die( '公开问答必须填写问题和答复；问题最多 3000 字，答复最多 10000 字。', '', array( 'response' => 400, 'back_link' => true ) );
        }
        // Withdraw first, so old published state cannot expose intermediate edits.
        $result = wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ), true );
        if ( ! is_wp_error( $result ) && $result ) {
            update_post_meta( $id, '_dssast_public_question', wp_slash( $question ) );
            update_post_meta( $id, '_dssast_answer', wp_slash( $answer ) );
            $result = wp_update_post( array( 'ID' => $id, 'post_status' => $public ? 'publish' : ( '' !== $answer ? 'private' : 'pending' ) ), true );
        }
        $args['letter'] = $id;
    } else { wp_die( '无效操作。', '', array( 'response' => 400 ) ); }
    if ( ! $result || is_wp_error( $result ) ) { wp_die( '保存失败，请重试。', '', array( 'response' => 500, 'back_link' => true ) ); }
    wp_safe_redirect( dssast_mailbox_admin_url( $args ), 303 );
    exit;
} );
