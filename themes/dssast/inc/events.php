<?php
/** Published competition data shared by the homepage and event listings. */
defined( 'ABSPATH' ) || exit;

function dssast_events_url() {
    $page = get_page_by_path( 'events' );
    if ( $page && 'publish' === $page->post_status ) {
        return get_permalink( $page );
    }
    return get_post_type_archive_link( 'dssast_competition' )
        ?: add_query_arg( 'post_type', 'dssast_competition', home_url( '/' ) );
}

function dssast_events_query( $limit = 3, $page = 1, $paginate = false ) {
    if ( ! post_type_exists( 'dssast_competition' ) ) {
        return null;
    }
    return new WP_Query( array(
        'post_type' => 'dssast_competition',
        'post_status' => 'publish',
        'has_password' => false,
        'posts_per_page' => max( 1, min( 24, (int) $limit ) ),
        'paged' => max( 1, (int) $page ),
        'ignore_sticky_posts' => true,
        'no_found_rows' => ! $paginate,
        'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
    ) );
}

function dssast_event_data( $event ) {
    $statuses = function_exists( 'dssast_statuses' ) ? dssast_statuses() : array();
    $status = (string) get_post_meta( $event->ID, 'dssast_status', true );
    $date = (string) get_post_meta( $event->ID, 'dssast_date', true );
    $parsed_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
    $valid_date = $parsed_date && $parsed_date->format( 'Y-m-d' ) === $date;
    $deadline = (string) get_post_meta( $event->ID, 'dssast_registration_end', true );
    $parsed_deadline = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $deadline, wp_timezone() );
    $valid_deadline = $parsed_deadline && $parsed_deadline->format( 'Y-m-d\TH:i' ) === $deadline;
    $terms = get_the_terms( $event->ID, 'dssast_competition_category' );
    return array(
        'title' => get_the_title( $event ),
        'url' => get_permalink( $event ),
        'summary' => wp_trim_words( wp_strip_all_tags( strip_shortcodes( $event->post_excerpt ?: $event->post_content ) ), 65, '…' ),
        'status' => isset( $statuses[$status] ) ? $status : 'unknown',
        'status_label' => $statuses[$status] ?? '信息待更新',
        'date_iso' => $valid_date ? $date : '',
        'date' => $valid_date ? $parsed_date->format( 'Y年n月j日' ) : '日期待公布',
        'deadline' => $valid_deadline ? $parsed_deadline->format( 'Y年n月j日 H:i' ) : '',
        'categories' => is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array(),
    );
}
