<?php
/** Idempotent local setup; never clears posts or imports demonstration content. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

foreach ( array( 'news' => '新闻', 'announcements' => '公告' ) as $slug => $name ) {
    if ( ! get_term_by( 'slug', $slug, 'category' ) ) {
        wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
    }
}

$mounted_plugins = json_decode( base64_decode( DSSAST_PLAYGROUND_PLUGINS ), true, flags: JSON_THROW_ON_ERROR );
$plugins_to_activate = array_filter(
    array_keys( get_plugins() ),
    static fn( $plugin ) => in_array( explode( '/', $plugin, 2 )[0], $mounted_plugins, true )
);
$result = activate_plugins( $plugins_to_activate );
if ( is_wp_error( $result ) ) {
    throw new RuntimeException( $result->get_error_message() );
}

if ( ! get_option( 'dssast_local_site_initialized' ) ) {
    update_option( 'blog_public', '0' );
    update_option( 'permalink_structure', '/%postname%/' );
    $pages = array(
        'news' => array( '新闻', '[dssast_news category="news"]' ),
        'announcements' => array( '公告', '[dssast_news category="announcements"]' ),
        'events' => array( '赛事', '[dssast_competitions]' ),
        'notes' => array( '笔记', '[dssast_notes]' ),
        'note-submit' => array( '笔记投稿', '[dssast_note_submit]' ),
    );
    foreach ( $pages as $slug => $page ) {
        if ( ! get_page_by_path( $slug ) ) {
            $id = wp_insert_post( array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_name' => $slug,
                'post_title' => $page[0],
                'post_content' => $page[1],
            ), true );
            if ( is_wp_error( $id ) ) {
                throw new RuntimeException( $id->get_error_message() );
            }
        }
    }
    flush_rewrite_rules( false );
    update_option( 'dssast_local_site_initialized', true );
}
