<?php
/**
 * Plugin Name: Members Only Shortcodes
 * Description: Embed separately stored members-only content in public pages.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: members-only-shortcodes
 * Domain Path: /languages
 */

namespace CarlosMR\cmr_members;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    // WordPress 6.8+ discovers Domain Path. Older standalone ZIPs need an es_ES fallback.
    if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) || 'es_ES' !== determine_locale() ) return;
    if ( is_textdomain_loaded( 'members-only-shortcodes' ) || is_readable( WP_LANG_DIR . '/plugins/members-only-shortcodes-es_ES.mo' ) ) return;
    load_textdomain( 'members-only-shortcodes', __DIR__ . '/languages/members-only-shortcodes-es_ES.mo' );
}, 0 );

const TYPE = 'cmr_member_text';

add_action( 'init', static function () {
    register_post_type( TYPE, array(
        'label' => __('Members content', 'members-only-shortcodes'),
        'public' => false, 'publicly_queryable' => false, 'show_in_rest' => false,
        'exclude_from_search' => true, 'show_ui' => true, 'rewrite' => false, 'query_var' => false,
        'menu_icon' => 'dashicons-lock', 'supports' => array( 'title', 'editor', 'revisions' ),
        'map_meta_cap' => false,
        'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'read' ), 'manage_options' ),
    ) );
} );

add_filter( 'manage_cmr_member_text_posts_columns', static function ( $cols ) {
    $cols['cmr_code'] = 'Shortcode';
    return $cols;
} );
add_action( 'manage_cmr_member_text_posts_custom_column', static function ( $column, $id ) {
    if ( 'cmr_code' === $column ) echo '<code>[cmr_members id="' . absint( $id ) . '"]</code>';
}, 10, 2 );

function audiences() {
    $choices = array( 'admins' => __('Administrators', 'members-only-shortcodes'), 'all' => __('All signed-in users', 'members-only-shortcodes') );
    foreach ( wp_roles()->roles as $key => $role ) $choices['role_' . $key] = translate_user_role( $role['name'] );
    return $choices;
}

add_action( 'add_meta_boxes_cmr_member_text', static function () {
    add_meta_box( 'cmr_audience', __('Audience', 'members-only-shortcodes'), static function ( $post ) {
        wp_nonce_field( 'cmr_audience', 'cmr_audience_nonce' );
        $current = get_post_meta( $post->ID, '_cmr_audience', true );
        echo '<select name="cmr_audience" aria-label="' . esc_attr( __('Audience', 'members-only-shortcodes') ) . '">';
        foreach ( audiences() as $key => $label ) echo '<option value="' . esc_attr( $key ) . '"' . selected( $key, $current, false ) . '>' . esc_html( $label ) . '</option>';
        echo '</select>';
    }, TYPE, 'side' );
} );

add_action( 'save_post_cmr_member_text', static function ( $id ) {
    if ( ! current_user_can( 'manage_options' ) || wp_is_post_autosave( $id ) || empty( $_POST['cmr_audience_nonce'] ) ) return;
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cmr_audience_nonce'] ) ), 'cmr_audience' ) ) return;
    $key = sanitize_key( $_POST['cmr_audience'] ?? '' );
    update_post_meta( $id, '_cmr_audience', isset( audiences()[$key] ) ? $key : 'admins' );
} );

add_shortcode( 'cmr_members', static function ( $atts ) {
    $id = absint( $atts['id'] ?? 0 );
    if ( ! $id || TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) return '';
    // Interoperability flag used by page caches. Also exclude the host page at the CDN.
    if ( ! defined( 'DONOTCACHEPAGE' ) ) define( 'DONOTCACHEPAGE', true );
    if ( ! headers_sent() ) nocache_headers();
    if ( is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return '';
    if ( ! is_user_logged_in() ) return '<a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html( __('Sign in to view', 'members-only-shortcodes') ) . '</a>';
    $key = get_post_meta( $id, '_cmr_audience', true );
    $roles = array_map( static function ( $role ) { return 'role_' . $role; }, wp_get_current_user()->roles );
    if ( ! current_user_can( 'manage_options' ) && 'all' !== $key && ! in_array( $key, $roles, true ) ) return esc_html( __('Access restricted.', 'members-only-shortcodes') );
    return wp_kses_post( wpautop( get_post_field( 'post_content', $id, 'raw' ) ) );
} );
