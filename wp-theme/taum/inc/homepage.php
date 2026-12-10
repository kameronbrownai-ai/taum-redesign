<?php
/**
 * "On homepage" column in the Posts list.
 *
 * WordPress hides the sticky checkbox three clicks deep: open the post, find
 * the Status row, click the word "Published", then tick "Sticky". Abby could
 * not find it, and there is no reason she should have to.
 *
 * The homepage shows two posts (taum_home_posts): pinned ones first, then the
 * newest to fill the gap. So the honest message is that posting is usually
 * enough, and pinning is only for holding something in place. This column says
 * that out loud instead of making her reason about it.
 *
 * It also answers the question the core checkbox cannot: a post can be pinned
 * and still not be on the homepage, because two newer pinned posts are ahead
 * of it. That is the state that makes people think the site is broken.
 *
 * @package TAUM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Give every new post a menu_order above all the others.
 *
 * The homepage and News page sort by menu_order first, so the Up and Down
 * buttons can reorder without re-dating anything. WordPress defaults
 * menu_order to 0, which would sort every new post to the BOTTOM the moment
 * any post has been moved, so a fresh post would never reach the homepage.
 * Assign max+1 on publish so "newest first" stays true by default.
 *
 * Written with $wpdb rather than wp_update_post so saving a post does not
 * recurse through this hook.
 */
add_action( 'wp_insert_post', function ( $post_id, $post ) {
	if ( 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( 0 !== (int) $post->menu_order ) {
		return;
	}

	global $wpdb;
	$max = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT MAX(menu_order) FROM {$wpdb->posts} WHERE post_type = %s AND post_status != %s",
		'post',
		'trash'
	) );
	$wpdb->update( $wpdb->posts, array( 'menu_order' => $max + 1 ), array( 'ID' => $post_id ) );
	clean_post_cache( $post_id );
}, 10, 2 );

/**
 * IDs of the posts actually on the homepage right now.
 */
function taum_home_post_ids() {
	return wp_list_pluck( taum_home_posts(), 'ID' );
}

add_filter( 'manage_post_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['taum_home'] = __( 'On homepage', 'taum' );
		}
	}
	// If there is no title column for some reason, still show ours.
	if ( ! isset( $out['taum_home'] ) ) {
		$out['taum_home'] = __( 'On homepage', 'taum' );
	}
	return $out;
} );

add_action( 'manage_post_posts_custom_column', function ( $col, $post_id ) {
	if ( 'taum_home' !== $col ) {
		return;
	}

	static $live = null;
	if ( null === $live ) {
		$live = taum_home_post_ids();
	}

	$pinned     = is_sticky( $post_id );
	$on_home    = in_array( (int) $post_id, array_map( 'intval', $live ), true );
	$can_toggle = current_user_can( 'edit_post', $post_id );

	if ( $on_home && $pinned ) {
		$state = '<span style="color:#00701f;font-weight:600;">&#10003; ' . esc_html__( 'Yes, pinned here', 'taum' ) . '</span>';
	} elseif ( $on_home ) {
		$state = '<span style="color:#00701f;font-weight:600;">&#10003; ' . esc_html__( 'Yes', 'taum' ) . '</span>'
			. '<br><span style="color:#646970;">' . esc_html__( 'because it is recent', 'taum' ) . '</span>';
	} elseif ( $pinned ) {
		$state = '<span style="color:#b32d2e;font-weight:600;">&#10007; ' . esc_html__( 'No', 'taum' ) . '</span>'
			. '<br><span style="color:#b32d2e;">' . esc_html__( 'pinned, but two newer pinned posts are ahead of it', 'taum' ) . '</span>';
	} else {
		$state = '<span style="color:#646970;">&#10007; ' . esc_html__( 'No', 'taum' ) . '</span>';
	}

	echo wp_kses_post( $state );

	if ( ! $can_toggle ) {
		return;
	}

	$url = wp_nonce_url(
		admin_url( 'admin-post.php?action=taum_toggle_home&post=' . (int) $post_id ),
		'taum_home_' . (int) $post_id
	);

	$label = $pinned
		? __( 'Unpin', 'taum' )
		: __( 'Pin to homepage', 'taum' );

	printf(
		'<br><a href="%s" style="font-size:12px;">%s</a>',
		esc_url( $url ),
		esc_html( $label )
	);
}, 10, 2 );

/**
 * Pin or unpin, then send her back to the list.
 *
 * The homepage is cached, so a pin that does not show for an hour reads as a
 * bug. Purge it here rather than making anyone wait.
 */
add_action( 'admin_post_taum_toggle_home', function () {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

	if ( ! $post_id || 'post' !== get_post_type( $post_id ) ) {
		wp_die( esc_html__( 'That post could not be found.', 'taum' ), '', array( 'response' => 404 ) );
	}
	check_admin_referer( 'taum_home_' . $post_id );
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You are not allowed to change that post.', 'taum' ), '', array( 'response' => 403 ) );
	}

	if ( is_sticky( $post_id ) ) {
		unstick_post( $post_id );
		$msg = 'unpinned';
	} else {
		stick_post( $post_id );
		$msg = 'pinned';
	}

	do_action( 'litespeed_purge_url', home_url( '/' ) );

	$back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php' );
	wp_safe_redirect( add_query_arg( 'taum_home_done', $msg, $back ) );
	exit;
} );

/**
 * One sentence above the list, so the rule is on screen instead of in a PDF.
 */
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-post' !== $screen->id ) {
		return;
	}

	if ( isset( $_GET['taum_home_done'] ) ) {
		$done = sanitize_key( wp_unslash( $_GET['taum_home_done'] ) );
		$text = 'pinned' === $done
			? __( 'Pinned. Check the homepage: it shows two posts, and pinned ones come first.', 'taum' )
			: __( 'Unpinned. The homepage will fall back to your two newest posts.', 'taum' );
		printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $text ) );
	}

	printf(
		'<div class="notice notice-info"><p><strong>%s</strong> %s</p></div>',
		esc_html__( 'About the homepage:', 'taum' ),
		esc_html__( 'it shows your two newest posts by itself, so you usually do not need to do anything. Pin a post only when you want it to stay there even after newer ones are published. Two pinned posts fill the space completely.', 'taum' )
	);
} );
