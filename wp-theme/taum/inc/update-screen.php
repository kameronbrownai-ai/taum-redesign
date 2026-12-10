<?php
/**
 * "Update the site": one admin screen holding the jobs Abby actually does.
 *
 * Why this exists. The real WordPress admin spreads her work across Posts,
 * Pages, Events, Media and the Customizer, and never says where a fact appears
 * once changed. She could not find the sticky checkbox, and she could not see
 * the TAUM Info panel at all: its panel and sections default to
 * edit_theme_options, which an Editor does not have, so every site-wide fact
 * has been unreachable for her since launch. This screen is gated on
 * edit_pages, which she does have, and reaches the same theme_mods directly.
 *
 * Everything here is deliberately plain: one page, one form per section, a
 * save button per section, and a note under each field saying where it shows
 * up. No JavaScript is required for any of it to work.
 *
 * @package TAUM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The capability this whole screen runs on. */
function taum_us_cap() {
	return 'edit_pages';
}

/**
 * Where a given fact appears, in her words. Used for the grey note under each
 * field: the single thing the stock admin never tells her.
 */
function taum_us_where( $key ) {
	$map = array(
		'phone'               => 'Every page footer, Contact, and Google results',
		'address1'            => 'Every page footer, Contact, and Google results',
		'address2'            => 'Every page footer, Contact, and Google results',
		'hours'               => 'Contact, Home, and Google results',
		'email_office'        => 'Contact page',
		'email_director'      => 'Contact page',
		'meal_monday'         => 'Home, Food, Contact, and Google results',
		'meal_monday_short'   => 'The short version, used on cards and lists',
		'meal_thursday'       => 'Home, Food, Contact, and Google results',
		'meal_thursday_short' => 'The short version, used on cards and lists',
		'groceries'           => 'Food, Get involved',
		'fridge'              => 'Home, Food',
		'url_donate'          => 'Every Donate button on the site',
		'url_newsletter'      => 'Newsletter sign-up buttons',
		'url_volunteer'       => 'Volunteer buttons',
		'url_garden'          => 'Garden sign-up buttons',
		'url_flames'          => 'The Forty Flames campaign buttons',
		'facebook'            => 'Footer, every page',
		'instagram'           => 'Footer, every page. Leave empty to hide it',
		'hero_title'          => 'The big headline on the homepage',
		'hero_lede'           => 'The paragraph under the homepage headline',
		'campaign_on'         => 'Turns the whole coral band on the homepage on or off',
	);
	return isset( $map[ $key ] ) ? $map[ $key ] : '';
}

/* -------------------------------------------------------------------------
 * The menu
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'Update the site', 'taum' ),
		__( 'Update the site', 'taum' ),
		taum_us_cap(),
		'taum-update',
		'taum_us_render',
		'dashicons-edit',
		2
	);
}, 9 );

/* -------------------------------------------------------------------------
 * Posts in the order they appear
 * ---------------------------------------------------------------------- */

/**
 * All posts in the order the site shows them: pinned first, then menu_order,
 * then newest. Matches taum_home_posts and page-news.
 */
function taum_us_ordered_posts() {
	return get_posts( array(
		'posts_per_page'      => -1,
		'post_status'         => array( 'publish', 'draft', 'pending' ),
		'ignore_sticky_posts' => 1,
		'orderby'             => array( 'menu_order' => 'DESC', 'date' => 'DESC' ),
	) );
}

/**
 * Swap one post with its neighbour.
 *
 * menu_order starts out 0 for everything, so sorting by it alone does nothing
 * useful. Normalise the whole list first, giving each post a descending rank,
 * then swap the two values. This keeps publish dates honest: moving a post up
 * must not silently re-date it.
 */
function taum_us_move( $post_id, $dir ) {
	$posts = taum_us_ordered_posts();
	$n     = count( $posts );

	$ranks = array();
	foreach ( $posts as $i => $p ) {
		$ranks[ $p->ID ] = $n - $i;
	}

	$ids = array_keys( $ranks );
	$pos = array_search( (int) $post_id, $ids, true );
	if ( false === $pos ) {
		return false;
	}
	$swap = ( 'up' === $dir ) ? $pos - 1 : $pos + 1;
	if ( $swap < 0 || $swap >= $n ) {
		return false;
	}

	$other = $ids[ $swap ];
	$tmp                 = $ranks[ $post_id ];
	$ranks[ $post_id ]   = $ranks[ $other ];
	$ranks[ $other ]     = $tmp;

	foreach ( $ranks as $id => $rank ) {
		wp_update_post( array( 'ID' => $id, 'menu_order' => $rank ) );
	}
	return true;
}

/* -------------------------------------------------------------------------
 * Handlers
 * ---------------------------------------------------------------------- */

/**
 * Send her back to the section she was working in, not to the top of a long
 * page. Landing back at section 1 after clicking something in section 3 reads
 * as "nothing happened", which is the opposite of what we want. The notice is
 * sticky, so the confirmation is still on screen wherever she lands.
 */
function taum_us_back( $msg = '', $type = 'ok', $anchor = '' ) {
	$url = add_query_arg(
		array( 'page' => 'taum-update', 'taum_msg' => rawurlencode( $msg ), 'taum_type' => $type ),
		admin_url( 'admin.php' )
	);
	if ( $anchor ) {
		$url .= '#' . $anchor;
	}
	wp_safe_redirect( $url );
	exit;
}

function taum_us_guard( $nonce_action ) {
	if ( ! current_user_can( taum_us_cap() ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'taum' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( $nonce_action );
}

/** Save one section of the site-wide facts. */
add_action( 'admin_post_taum_us_options', function () {
	taum_us_guard( 'taum_us_options' );

	$section = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	$fields  = taum_option_fields();
	$saved   = 0;

	foreach ( $fields as $key => $f ) {
		list( $label, $default, $type, $sec ) = $f;
		if ( $sec !== $section ) {
			continue;
		}
		$field = 'taum_' . $key;

		if ( 'checkbox' === $type ) {
			set_theme_mod( $field, empty( $_POST[ $field ] ) ? '' : '1' );
			$saved++;
			continue;
		}
		if ( ! isset( $_POST[ $field ] ) ) {
			continue;
		}
		$raw = wp_unslash( $_POST[ $field ] );
		switch ( $type ) {
			case 'url':      $val = esc_url_raw( $raw );        break;
			case 'email':    $val = sanitize_email( $raw );     break;
			case 'textarea': $val = wp_kses_post( $raw );       break;
			default:         $val = sanitize_text_field( $raw );
		}
		set_theme_mod( $field, $val );
		$saved++;
	}

	do_action( 'litespeed_purge_all' );
	taum_us_back( sprintf( _n( '%d thing saved.', '%d things saved.', $saved, 'taum' ), $saved ),
		'ok', 'taum-s-' . $section );
} );

/** Post a news item. */
add_action( 'admin_post_taum_us_news', function () {
	taum_us_guard( 'taum_us_news' );

	$title = isset( $_POST['taum_title'] ) ? sanitize_text_field( wp_unslash( $_POST['taum_title'] ) ) : '';
	$body  = isset( $_POST['taum_body'] ) ? wp_kses_post( wp_unslash( $_POST['taum_body'] ) ) : '';

	if ( '' === trim( $title ) ) {
		taum_us_back( __( 'A post needs a headline. Nothing was saved.', 'taum' ), 'warn', 'taum-s-news' );
	}

	$paras   = array_filter( array_map( 'trim', preg_split( "/\n\s*\n/", $body ) ) );
	$content = '';
	foreach ( $paras as $p ) {
		$content .= '<p>' . str_replace( "\n", '<br />', $p ) . "</p>\n";
	}

	$post_id = wp_insert_post( array(
		'post_type'    => 'post',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_content' => $content,
	), true );

	if ( is_wp_error( $post_id ) ) {
		taum_us_back( __( 'Something went wrong and the post was not created.', 'taum' ), 'warn' );
	}

	if ( ! empty( $_FILES['taum_photo']['name'] ) ) {
		$att = taum_us_upload( 'taum_photo', $post_id );
		if ( $att ) {
			set_post_thumbnail( $post_id, $att );
		}
	}

	$choice = isset( $_POST['taum_home_choice'] ) ? sanitize_key( wp_unslash( $_POST['taum_home_choice'] ) ) : 'normal';

	if ( 'pin' === $choice ) {
		stick_post( $post_id );
		$where = __( 'Posted. It is pinned to the homepage, and on the News page.', 'taum' );
	} elseif ( 'off' === $choice ) {
		update_post_meta( $post_id, 'taum_home_exclude', '1' );
		$where = __( 'Posted. It is on the News page and has its own page, and stays off the homepage.', 'taum' );
	} else {
		$home = wp_list_pluck( taum_home_posts(), 'ID' );
		$where = in_array( (int) $post_id, array_map( 'intval', $home ), true )
			? __( 'Posted. It is on the homepage and the News page now.', 'taum' )
			: __( 'Posted, and it is on the News page. It is not on the homepage yet, because both spots are pinned. Unpin one in "Your news posts" below.', 'taum' );
	}

	do_action( 'litespeed_purge_all' );
	taum_us_back( $where, 'ok', 'taum-s-posts' );
} );

/** Trash, pin, unpin, move. */
add_action( 'admin_post_taum_us_post_action', function () {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$do      = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';

	taum_us_guard( 'taum_us_post_' . $post_id );

	if ( ! $post_id || 'post' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'That post could not be found.', 'taum' ), '', array( 'response' => 404 ) );
	}

	switch ( $do ) {
		case 'pin':
			stick_post( $post_id );
			$msg = __( 'Pinned to the homepage.', 'taum' );
			break;
		case 'unpin':
			unstick_post( $post_id );
			$msg = __( 'Unpinned. The homepage falls back to your newest posts.', 'taum' );
			break;
		case 'home_off':
			unstick_post( $post_id );
			update_post_meta( $post_id, 'taum_home_exclude', '1' );
			$msg = __( 'Kept off the homepage. It is still on the News page.', 'taum' );
			break;
		case 'home_on':
			delete_post_meta( $post_id, 'taum_home_exclude' );
			$msg = __( 'It can appear on the homepage again.', 'taum' );
			break;
		case 'up':
		case 'down':
			taum_us_move( $post_id, $do );
			$msg = __( 'Moved.', 'taum' );
			break;
		case 'trash':
			if ( ! current_user_can( 'delete_post', $post_id ) ) {
				wp_die( esc_html__( 'You are not allowed to remove that post.', 'taum' ), '', array( 'response' => 403 ) );
			}
			unstick_post( $post_id );
			wp_trash_post( $post_id );
			$msg = __( 'Removed. It is in the Trash for 30 days if you want it back.', 'taum' );
			break;
		default:
			$msg = '';
	}

	do_action( 'litespeed_purge_all' );
	taum_us_back( $msg, 'ok', 'taum-s-posts' );
} );

/** Add an event. */
add_action( 'admin_post_taum_us_event', function () {
	taum_us_guard( 'taum_us_event' );

	$title = isset( $_POST['ev_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ev_title'] ) ) : '';
	if ( '' === trim( $title ) ) {
		taum_us_back( __( 'An event needs a name. Nothing was saved.', 'taum' ), 'warn', 'taum-s-event' );
	}

	$weekly = ! empty( $_POST['ev_weekly'] );
	$date   = isset( $_POST['ev_date'] ) ? sanitize_text_field( wp_unslash( $_POST['ev_date'] ) ) : '';

	if ( ! $weekly && '' === $date ) {
		taum_us_back( __( 'A one-off event needs a date, or tick "happens every week". Nothing was saved.', 'taum' ), 'warn', 'taum-s-event' );
	}

	$post_id = wp_insert_post( array(
		'post_type'    => 'taum_event',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_content' => isset( $_POST['ev_body'] ) ? wp_kses_post( wp_unslash( $_POST['ev_body'] ) ) : '',
	), true );

	if ( is_wp_error( $post_id ) ) {
		taum_us_back( __( 'Something went wrong and the event was not created.', 'taum' ), 'warn' );
	}

	$meta = array(
		'taum_event_date'      => $date,
		'taum_event_time'      => isset( $_POST['ev_time'] ) ? sanitize_text_field( wp_unslash( $_POST['ev_time'] ) ) : '',
		'taum_event_place'     => isset( $_POST['ev_place'] ) ? sanitize_text_field( wp_unslash( $_POST['ev_place'] ) ) : '',
		'taum_event_day_label' => isset( $_POST['ev_day'] ) ? sanitize_text_field( wp_unslash( $_POST['ev_day'] ) ) : '',
		'taum_event_url'       => isset( $_POST['ev_url'] ) ? esc_url_raw( wp_unslash( $_POST['ev_url'] ) ) : '',
		// Must be the literal string 'weekly': taum_get_events() matches on that
		// exact value. Storing '1' here made the event match neither the weekly
		// query nor the upcoming one, so it vanished from the site completely.
		'taum_event_recurring' => $weekly ? 'weekly' : '',
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $post_id, $k, $v );
	}

	do_action( 'litespeed_purge_all' );
	taum_us_back( __( 'Event added.', 'taum' ), 'ok', 'taum-s-event' );
} );

/** Staff headshot. */
add_action( 'admin_post_taum_us_headshot', function () {
	taum_us_guard( 'taum_us_headshot' );

	$name = isset( $_POST['hs_name'] ) ? sanitize_text_field( wp_unslash( $_POST['hs_name'] ) ) : '';
	if ( '' === trim( $name ) || empty( $_FILES['hs_photo']['name'] ) ) {
		taum_us_back( __( 'A headshot needs both a photo and a name. Nothing was saved.', 'taum' ), 'warn', 'taum-s-headshot' );
	}

	$att = taum_us_upload( 'hs_photo', 0, sanitize_title( $name ) );
	if ( ! $att ) {
		taum_us_back( __( 'That photo could not be saved. Try a JPG or PNG.', 'taum' ), 'warn' );
	}

	wp_update_post( array( 'ID' => $att, 'post_title' => $name ) );
	update_post_meta( $att, '_wp_attachment_image_alt', $name );

	do_action( 'litespeed_purge_all' );
	taum_us_back( sprintf( __( 'Photo saved for %s.', 'taum' ), $name ), 'ok', 'taum-s-headshot' );
} );

/**
 * Take one uploaded file into the Media library.
 *
 * $rename lets the headshot land as barbara-healey.jpg, which is how the
 * About page finds it.
 */
function taum_us_upload( $field, $parent = 0, $rename = '' ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	if ( $rename && ! empty( $_FILES[ $field ]['name'] ) ) {
		$ext = strtolower( pathinfo( sanitize_file_name( $_FILES[ $field ]['name'] ), PATHINFO_EXTENSION ) );
		if ( $ext ) {
			$_FILES[ $field ]['name'] = $rename . '.' . $ext;
		}
	}

	$att = media_handle_upload( $field, $parent );
	return is_wp_error( $att ) ? 0 : $att;
}

/* -------------------------------------------------------------------------
 * Rendering
 * ---------------------------------------------------------------------- */

function taum_us_field( $key, $f ) {
	list( $label, $default, $type, $section ) = $f;
	$name  = 'taum_' . $key;
	$value = taum_opt( $key );
	$where = taum_us_where( $key );
	?>
	<div class="taum-f<?php echo 'textarea' === $type ? ' taum-f-wide' : ''; ?>">
		<?php if ( 'checkbox' === $type ) : ?>
			<label class="taum-chk">
				<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, '1' ); ?>>
				<span><?php echo esc_html( $label ); ?></span>
			</label>
		<?php else : ?>
			<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php if ( 'textarea' === $type ) : ?>
				<textarea id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="3"><?php echo esc_textarea( $value ); ?></textarea>
			<?php else : ?>
				<input type="text" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>"
				       value="<?php echo esc_attr( $value ); ?>" class="regular-text">
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $where ) : ?>
			<p class="taum-where"><strong><?php esc_html_e( 'Shows on', 'taum' ); ?></strong> <?php echo esc_html( $where ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * "Where this will show up", on the Post news form.
 *
 * A post on this site has exactly three destinations and no others: its own
 * page, the News page, and two slots on the homepage. There is no choosing an
 * arbitrary page or block, so this does not pretend otherwise. What it does
 * instead is state the two automatic destinations as facts, and make the one
 * real decision, the homepage, an explicit choice.
 *
 * The important part is the warning. Both homepage slots are currently held by
 * pinned posts, which means a new post silently does not appear there. That is
 * invisible in stock WordPress and is the single thing most likely to make her
 * think posting did not work, so it is computed live and offered with a fix.
 */
function taum_us_destination() {
	$news_url = get_permalink( get_page_by_path( 'news' ) );
	$home     = taum_home_posts();
	$pinned   = array_filter( $home, function ( $p ) { return is_sticky( $p->ID ); } );
	$full     = count( $pinned ) >= 2;
	?>
	<div class="taum-dest">
		<h3><?php esc_html_e( 'Where this will show up', 'taum' ); ?></h3>

		<ul class="taum-dest-list">
			<li>
				<span class="taum-tick">&#10003;</span>
				<div>
					<strong><?php esc_html_e( 'Its own page', 'taum' ); ?></strong>
					<span class="taum-meta"><?php
						/* translators: %s: the site address. */
						printf( esc_html__( 'at %s followed by the headline. This is the link you can send people.', 'taum' ),
							esc_html( untrailingslashit( home_url() ) ) . '/' );
					?></span>
				</div>
			</li>
			<li>
				<span class="taum-tick">&#10003;</span>
				<div>
					<strong><?php esc_html_e( 'The News page', 'taum' ); ?></strong>
					<span class="taum-meta"><?php esc_html_e( 'at the top of "From around the building". The six most recent show there.', 'taum' ); ?>
					<?php if ( $news_url ) : ?>
						<a href="<?php echo esc_url( $news_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Look at it', 'taum' ); ?></a>
					<?php endif; ?>
					</span>
				</div>
			</li>
		</ul>

		<p class="taum-dest-q"><strong><?php esc_html_e( 'And the homepage?', 'taum' ); ?></strong>
			<span class="taum-meta"><?php esc_html_e( '"What\'s growing at TAUM" has room for two.', 'taum' ); ?></span></p>

		<?php if ( $full ) : ?>
			<div class="taum-warn">
				<p><strong><?php esc_html_e( 'Heads up:', 'taum' ); ?></strong>
				<?php esc_html_e( 'both homepage spots are currently pinned, so a new post will not appear there until you unpin one. Right now the homepage shows:', 'taum' ); ?></p>
				<ul>
					<?php foreach ( $home as $p ) :
						$unpin = wp_nonce_url(
							admin_url( 'admin-post.php?action=taum_us_post_action&do=unpin&post=' . $p->ID ),
							'taum_us_post_' . $p->ID
						); ?>
						<li>
							<?php echo esc_html( get_the_title( $p ) ); ?>
							<?php if ( is_sticky( $p->ID ) ) : ?>
								&nbsp;<a href="<?php echo esc_url( $unpin ); ?>"><?php esc_html_e( 'Unpin this one', 'taum' ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div class="taum-choices">
			<label class="taum-choice">
				<input type="radio" name="taum_home_choice" value="normal" checked>
				<span>
					<strong><?php esc_html_e( 'Put it on the homepage', 'taum' ); ?></strong>
					<em><?php
						echo $full
							? esc_html__( 'It will take a spot as soon as you unpin one of the two above.', 'taum' )
							: esc_html__( 'It goes straight on, and stays until two newer posts push it off.', 'taum' );
					?></em>
				</span>
			</label>

			<label class="taum-choice">
				<input type="radio" name="taum_home_choice" value="pin">
				<span>
					<strong><?php esc_html_e( 'Put it there and keep it there', 'taum' ); ?></strong>
					<em><?php esc_html_e( 'Newer posts will not push it off. Use this for something that matters for a while.', 'taum' ); ?></em>
				</span>
			</label>

			<label class="taum-choice">
				<input type="radio" name="taum_home_choice" value="off">
				<span>
					<strong><?php esc_html_e( 'Keep it off the homepage', 'taum' ); ?></strong>
					<em><?php esc_html_e( 'It still gets its own page and still appears on the News page. Good for smaller notices.', 'taum' ); ?></em>
				</span>
			</label>
		</div>
	</div>
	<?php
}

function taum_us_options_section( $section, $num, $title, $hint = '' ) {
	$fields = array_filter( taum_option_fields(), function ( $f ) use ( $section ) {
		return $f[3] === $section;
	} );
	if ( ! $fields ) {
		return;
	}
	?>
	<div class="taum-card" id="taum-s-<?php echo esc_attr( $section ); ?>">
		<div class="taum-head">
			<span class="taum-n"><?php echo esc_html( $num ); ?></span>
			<h2><?php echo esc_html( $title ); ?></h2>
			<?php if ( $hint ) : ?><span class="taum-hint"><?php echo esc_html( $hint ); ?></span><?php endif; ?>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="taum-body">
			<input type="hidden" name="action" value="taum_us_options">
			<input type="hidden" name="section" value="<?php echo esc_attr( $section ); ?>">
			<?php wp_nonce_field( 'taum_us_options' ); ?>
			<div class="taum-row">
				<?php foreach ( $fields as $key => $f ) { taum_us_field( $key, $f ); } ?>
			</div>
			<p class="taum-act">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save this section', 'taum' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}

function taum_us_render() {
	if ( ! current_user_can( taum_us_cap() ) ) {
		wp_die( esc_html__( 'You are not allowed to see this page.', 'taum' ) );
	}

	$home = wp_list_pluck( taum_home_posts(), 'ID' );
	$home = array_map( 'intval', $home );
	?>
	<div class="wrap taum-update">
		<h1><?php esc_html_e( 'Update the site', 'taum' ); ?></h1>
		<p class="taum-sub">
			<?php esc_html_e( 'Everything you normally need, on one page. Change what you need, then click the save button in that section. Nothing else on this page moves.', 'taum' ); ?>
		</p>

		<?php if ( isset( $_GET['taum_msg'] ) && '' !== $_GET['taum_msg'] ) :
			$type = isset( $_GET['taum_type'] ) && 'warn' === $_GET['taum_type'] ? 'warning' : 'success'; ?>
			<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
				<p><?php echo esc_html( rawurldecode( wp_unslash( $_GET['taum_msg'] ) ) ); ?></p>
			</div>
		<?php endif; ?>

		<?php taum_us_options_section( 'food', 1, __( 'Meal and grocery times', 'taum' ), __( 'Changing these updates every page at once', 'taum' ) ); ?>

		<!-- Post news -->
		<div class="taum-card" id="taum-s-news">
			<div class="taum-head">
				<span class="taum-n">2</span>
				<h2><?php esc_html_e( 'Post news', 'taum' ); ?></h2>
				<span class="taum-hint"><?php esc_html_e( 'Your two newest posts show on the homepage by themselves', 'taum' ); ?></span>
			</div>
			<form method="post" enctype="multipart/form-data"
			      action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="taum-body">
				<input type="hidden" name="action" value="taum_us_news">
				<?php wp_nonce_field( 'taum_us_news' ); ?>
				<div class="taum-row">
					<div class="taum-f taum-f-wide">
						<label for="taum_title"><?php esc_html_e( 'Headline', 'taum' ); ?></label>
						<input type="text" id="taum_title" name="taum_title" class="large-text"
						       placeholder="<?php esc_attr_e( 'Sixteen teens finished Tech for Teens this summer', 'taum' ); ?>">
					</div>
					<div class="taum-f taum-f-wide">
						<label for="taum_body"><?php esc_html_e( 'What happened', 'taum' ); ?></label>
						<textarea id="taum_body" name="taum_body" rows="5"
						          placeholder="<?php esc_attr_e( 'A few sentences is plenty. Write it the way you would tell someone in the hallway. Leave a blank line between paragraphs.', 'taum' ); ?>"></textarea>
					</div>
					<div class="taum-f">
						<label for="taum_photo"><?php esc_html_e( 'Photo, if you have one', 'taum' ); ?></label>
						<input type="file" id="taum_photo" name="taum_photo" accept="image/*">
						<p class="taum-where"><strong><?php esc_html_e( 'Optional', 'taum' ); ?></strong> <?php esc_html_e( 'the post works fine without one', 'taum' ); ?></p>
					</div>
				</div>

				<?php taum_us_destination(); ?>

				<p class="taum-act">
					<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Post it', 'taum' ); ?></button>
					<span class="taum-note"><?php esc_html_e( 'Goes live right away. You can edit or remove it afterwards.', 'taum' ); ?></span>
				</p>
			</form>
		</div>

		<!-- Manage posts -->
		<div class="taum-card" id="taum-s-posts">
			<div class="taum-head">
				<span class="taum-n">3</span>
				<h2><?php esc_html_e( 'Your news posts', 'taum' ); ?></h2>
				<span class="taum-hint"><?php esc_html_e( 'Reorder, pin, or remove', 'taum' ); ?></span>
			</div>
			<div class="taum-body">
				<?php
				$posts = taum_us_ordered_posts();
				if ( ! $posts ) :
					?><p><?php esc_html_e( 'No posts yet. Write one above.', 'taum' ); ?></p><?php
				else :
					?>
					<table class="taum-posts">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Post', 'taum' ); ?></th>
								<th><?php esc_html_e( 'On homepage', 'taum' ); ?></th>
								<th><?php esc_html_e( 'Order', 'taum' ); ?></th>
								<th><?php esc_html_e( 'Remove', 'taum' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $posts as $i => $p ) :
							$pinned = is_sticky( $p->ID );
							$on     = in_array( (int) $p->ID, $home, true );
							$link   = function ( $do ) use ( $p ) {
								return wp_nonce_url(
									admin_url( 'admin-post.php?action=taum_us_post_action&do=' . $do . '&post=' . $p->ID ),
									'taum_us_post_' . $p->ID
								);
							};
							?>
							<tr>
								<td>
									<strong><?php echo esc_html( get_the_title( $p ) ); ?></strong>
									<div class="taum-meta">
										<?php echo esc_html( get_the_date( 'j M Y', $p ) ); ?>
										<?php if ( 'publish' !== $p->post_status ) : ?>
											&middot; <em><?php echo esc_html( $p->post_status ); ?></em>
										<?php endif; ?>
										&middot; <a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php esc_html_e( 'Edit words', 'taum' ); ?></a>
									</div>
								</td>
								<td>
									<?php $kept_off = '1' === get_post_meta( $p->ID, 'taum_home_exclude', true ); ?>
									<?php
									// Each line stands alone. Run together they read as one
									// sentence: "No two newer posts are ahead of it" says the
									// opposite of what is meant.
									if ( $kept_off ) : ?>
										<span class="taum-off"><?php esc_html_e( 'No', 'taum' ); ?></span>
										<span class="taum-meta"><?php esc_html_e( 'You chose to keep it off.', 'taum' ); ?></span>
									<?php elseif ( $on && $pinned ) : ?>
										<span class="taum-yes"><?php esc_html_e( 'Yes, pinned', 'taum' ); ?></span>
									<?php elseif ( $on ) : ?>
										<span class="taum-yes"><?php esc_html_e( 'Yes', 'taum' ); ?></span>
										<span class="taum-meta"><?php esc_html_e( 'It is one of the two most recent.', 'taum' ); ?></span>
									<?php elseif ( $pinned ) : ?>
										<span class="taum-no"><?php esc_html_e( 'No', 'taum' ); ?></span>
										<span class="taum-meta"><?php esc_html_e( 'It is pinned, but two newer pinned posts are ahead of it.', 'taum' ); ?></span>
									<?php else : ?>
										<span class="taum-off"><?php esc_html_e( 'No', 'taum' ); ?></span>
										<span class="taum-meta"><?php esc_html_e( 'Two newer posts are ahead of it.', 'taum' ); ?></span>
									<?php endif; ?>
									<div>
										<?php if ( $kept_off ) : ?>
											<a href="<?php echo esc_url( $link( 'home_on' ) ); ?>"><?php esc_html_e( 'Allow it on the homepage', 'taum' ); ?></a>
										<?php else : ?>
											<a href="<?php echo esc_url( $link( $pinned ? 'unpin' : 'pin' ) ); ?>">
												<?php echo $pinned ? esc_html__( 'Unpin', 'taum' ) : esc_html__( 'Pin here', 'taum' ); ?>
											</a>
											&middot;
											<a href="<?php echo esc_url( $link( 'home_off' ) ); ?>"><?php esc_html_e( 'Keep off', 'taum' ); ?></a>
										<?php endif; ?>
									</div>
								</td>
								<td class="taum-move">
									<?php if ( $i > 0 ) : ?>
										<a href="<?php echo esc_url( $link( 'up' ) ); ?>" title="<?php esc_attr_e( 'Move up', 'taum' ); ?>">&uarr; <?php esc_html_e( 'Up', 'taum' ); ?></a>
									<?php endif; ?>
									<?php if ( $i < count( $posts ) - 1 ) : ?>
										<a href="<?php echo esc_url( $link( 'down' ) ); ?>" title="<?php esc_attr_e( 'Move down', 'taum' ); ?>">&darr; <?php esc_html_e( 'Down', 'taum' ); ?></a>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( current_user_can( 'delete_post', $p->ID ) ) : ?>
										<a class="taum-trash" href="<?php echo esc_url( $link( 'trash' ) ); ?>"
										   onclick="return confirm('<?php echo esc_js( __( 'Remove this post from the site? It stays in the Trash for 30 days if you want it back.', 'taum' ) ); ?>');">
											<?php esc_html_e( 'Remove', 'taum' ); ?>
										</a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p class="taum-note">
						<?php esc_html_e( 'Removing puts a post in the Trash, it does not destroy it. The homepage shows two posts: pinned ones first, then whatever is at the top of this list.', 'taum' ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<?php taum_us_options_section( 'contact', 4, __( 'Contact and hours', 'taum' ) ); ?>
		<?php taum_us_options_section( 'stats', 5, __( 'Impact numbers', 'taum' ), __( 'The four big figures on the homepage', 'taum' ) ); ?>

		<!-- Event -->
		<div class="taum-card" id="taum-s-event">
			<div class="taum-head">
				<span class="taum-n">6</span>
				<h2><?php esc_html_e( 'Add an event', 'taum' ); ?></h2>
				<span class="taum-hint"><?php esc_html_e( 'Events take themselves off the site the day after they happen', 'taum' ); ?></span>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="taum-body">
				<input type="hidden" name="action" value="taum_us_event">
				<?php wp_nonce_field( 'taum_us_event' ); ?>
				<div class="taum-row">
					<div class="taum-f taum-f-wide">
						<label for="ev_title"><?php esc_html_e( 'What is it called', 'taum' ); ?></label>
						<input type="text" id="ev_title" name="ev_title" class="large-text">
					</div>
					<div class="taum-f">
						<label for="ev_date"><?php esc_html_e( 'Date', 'taum' ); ?></label>
						<input type="date" id="ev_date" name="ev_date">
						<p class="taum-where"><strong><?php esc_html_e( 'Skip this', 'taum' ); ?></strong> <?php esc_html_e( 'if it happens every week', 'taum' ); ?></p>
					</div>
					<div class="taum-f">
						<label for="ev_time"><?php esc_html_e( 'Time', 'taum' ); ?></label>
						<input type="text" id="ev_time" name="ev_time" placeholder="<?php esc_attr_e( '5:45 to 6:30 pm', 'taum' ); ?>">
					</div>
					<div class="taum-f">
						<label for="ev_place"><?php esc_html_e( 'Where', 'taum' ); ?></label>
						<input type="text" id="ev_place" name="ev_place" placeholder="<?php esc_attr_e( 'The community room', 'taum' ); ?>">
					</div>
					<div class="taum-f">
						<label for="ev_url"><?php esc_html_e( 'Sign-up link, if there is one', 'taum' ); ?></label>
						<input type="text" id="ev_url" name="ev_url" placeholder="https://">
					</div>
					<div class="taum-f taum-f-wide">
						<label class="taum-chk">
							<input type="checkbox" name="ev_weekly" value="1" id="ev_weekly">
							<span><?php esc_html_e( 'This happens every week', 'taum' ); ?></span>
						</label>
					</div>
					<div class="taum-f">
						<label for="ev_day"><?php esc_html_e( 'Which day, if weekly', 'taum' ); ?></label>
						<input type="text" id="ev_day" name="ev_day" placeholder="<?php esc_attr_e( 'Thursdays', 'taum' ); ?>">
					</div>
					<div class="taum-f taum-f-wide">
						<label for="ev_body"><?php esc_html_e( 'Anything else people should know', 'taum' ); ?></label>
						<textarea id="ev_body" name="ev_body" rows="3"></textarea>
					</div>
				</div>
				<p class="taum-act">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Add the event', 'taum' ); ?></button>
				</p>
			</form>
		</div>

		<?php taum_us_render_events( 7 ); ?>

		<!-- Headshot -->
		<div class="taum-card" id="taum-s-headshot">
			<div class="taum-head">
				<span class="taum-n">8</span>
				<h2><?php esc_html_e( 'Add a staff headshot', 'taum' ); ?></h2>
				<span class="taum-hint"><?php esc_html_e( 'It appears on the About page by itself', 'taum' ); ?></span>
			</div>
			<form method="post" enctype="multipart/form-data"
			      action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="taum-body">
				<input type="hidden" name="action" value="taum_us_headshot">
				<?php wp_nonce_field( 'taum_us_headshot' ); ?>
				<div class="taum-row">
					<div class="taum-f">
						<label for="hs_name"><?php esc_html_e( "The person's name", 'taum' ); ?></label>
						<input type="text" id="hs_name" name="hs_name" class="regular-text" placeholder="<?php esc_attr_e( 'Barbara Healey', 'taum' ); ?>">
						<p class="taum-where"><strong><?php esc_html_e( 'Spell it', 'taum' ); ?></strong> <?php esc_html_e( 'exactly as it appears on the About page', 'taum' ); ?></p>
					</div>
					<div class="taum-f">
						<label for="hs_photo"><?php esc_html_e( 'The photo', 'taum' ); ?></label>
						<input type="file" id="hs_photo" name="hs_photo" accept="image/*">
						<p class="taum-where"><strong><?php esc_html_e( 'No need', 'taum' ); ?></strong> <?php esc_html_e( 'to rename the file, this does it for you', 'taum' ); ?></p>
					</div>
				</div>
				<p class="taum-act">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save the photo', 'taum' ); ?></button>
				</p>
			</form>
		</div>

		<?php taum_us_render_staff( 9 ); ?>

		<?php
		taum_us_options_section( 'campaign', 10, __( 'The 40th anniversary block', 'taum' ), __( 'The coral band on the homepage. It has an off switch.', 'taum' ) );
		taum_us_options_section( 'home', 11, __( 'The homepage headline', 'taum' ) );
		taum_us_options_section( 'links', 12, __( 'Forms and links', 'taum' ), __( 'Change a link here and every button pointing at it follows', 'taum' ) );
		?>

		<div class="taum-foot">
			<p><strong><?php esc_html_e( 'Not finding something?', 'taum' ); ?></strong>
			<?php esc_html_e( 'The words on a page live under Pages. Everything else is here. If you are stuck, nothing on this page can break the site, and anything you change can be changed back.', 'taum' ); ?></p>
		</div>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Styles. Small enough to inline, and only on this screen.
 * ---------------------------------------------------------------------- */

add_action( 'admin_head', function () {
	$screen = get_current_screen();
	if ( ! $screen || false === strpos( $screen->id, 'taum-update' ) ) {
		return;
	}
	?>
	<style>
		.taum-update{max-width:1120px}
		/* Core sets .notice to position:relative and wins without !important.
		   Sticky keeps the confirmation on screen after we jump to a section. */
		body.toplevel_page_taum-update .wrap .notice{position:sticky !important;top:46px;z-index:20;
			box-shadow:0 2px 8px rgba(0,0,0,.09)}
		.taum-card{scroll-margin-top:60px}
		.taum-update h1{margin-bottom:4px}
		.taum-sub{color:#646970;font-size:14px;max-width:660px;margin:0 0 20px}
		.taum-card{background:#fff;border:1px solid #c3c4c7;border-radius:4px;margin-bottom:14px;
			box-shadow:0 1px 1px rgba(0,0,0,.04)}
		.taum-head{display:flex;align-items:center;gap:10px;padding:13px 16px;border-bottom:1px solid #e4e5e7}
		.taum-head h2{margin:0;font-size:15.5px}
		.taum-n{width:23px;height:23px;flex:none;border-radius:50%;background:#2A3060;color:#fff;
			font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center}
		.taum-hint{margin-left:auto;color:#646970;font-size:12.5px}
		.taum-body{padding:6px 16px 16px}
		.taum-row{display:flex;gap:18px;flex-wrap:wrap}
		.taum-f{flex:1 1 280px;min-width:0;margin-top:12px}
		.taum-f-wide{flex:1 1 100%}
		.taum-f label{display:block;font-weight:600;font-size:13px;margin-bottom:3px}
		.taum-f input[type=text],.taum-f input[type=date],.taum-f textarea{width:100%}
		.taum-f textarea{font-size:14px}
		.taum-chk{display:flex;align-items:flex-start;gap:7px;font-weight:400!important;margin-top:4px}
		.taum-chk input{margin-top:3px}
		.taum-where{font-size:11.8px;color:#646970;margin:4px 0 0}
		.taum-where strong{color:#7C8C3F}
		.taum-act{margin:18px 0 0;padding-top:13px;border-top:1px solid #f0f0f1;display:flex;
			align-items:center;gap:12px;flex-wrap:wrap}
		.taum-note{color:#646970;font-size:12.8px;margin:0}
		.taum-dest{margin-top:18px;background:#fafbfc;border:1px solid #e0e2e6;border-radius:5px;padding:14px 16px}
		.taum-dest h3{margin:0 0 9px;font-size:13.5px;text-transform:uppercase;letter-spacing:.05em;color:#2A3060}
		.taum-dest-list{margin:0;padding:0;list-style:none}
		.taum-dest-list li{display:flex;gap:9px;align-items:flex-start;margin-bottom:7px}
		.taum-tick{color:#7C8C3F;font-weight:700;flex:none;line-height:1.5}
		.taum-dest-list strong{display:block;font-size:13.5px}
		.taum-dest-list .taum-meta{display:block;margin-top:1px}
		.taum-dest-q{margin:13px 0 8px;font-size:13.5px}
		.taum-warn{background:#fdf1ec;border-left:4px solid #F0765C;border-radius:3px;padding:10px 13px;margin-bottom:11px}
		.taum-warn p{margin:0 0 5px;font-size:13px}
		.taum-warn ul{margin:0;padding-left:19px;font-size:13px}
		.taum-warn li{margin-bottom:2px}
		.taum-choices{display:flex;flex-direction:column;gap:7px}
		.taum-choice{display:flex;gap:9px;align-items:flex-start;background:#fff;border:1px solid #dcdfe3;
			border-radius:4px;padding:9px 12px;cursor:pointer}
		.taum-choice:hover{border-color:#2271b1}
		.taum-choice input{margin:3px 0 0}
		.taum-choice strong{display:block;font-size:13.5px}
		.taum-choice em{display:block;font-style:normal;color:#646970;font-size:12.3px;margin-top:1px}
		.taum-sub2{font-size:12.5px;text-transform:uppercase;letter-spacing:.05em;color:#2A3060;
			margin:12px 0 0;font-weight:700}
		.taum-sub2 .taum-meta{display:block;text-transform:none;letter-spacing:0;font-weight:400}
		.taum-initials{display:flex;align-items:center;justify-content:center;width:44px;height:44px;
			border-radius:50%;background:#DCF2F8;color:#2A3060;font-weight:700;font-size:14px}
		.taum-posts{width:100%;border-collapse:collapse;margin-top:10px}
		.taum-posts th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em;
			color:#646970;border-bottom:1px solid #e4e5e7;padding:7px 10px 7px 0}
		.taum-posts td{padding:11px 10px 11px 0;border-bottom:1px solid #f0f0f1;vertical-align:top;font-size:13.5px}
		.taum-meta{color:#646970;font-size:12px;margin-top:2px}
		.taum-posts td .taum-meta{display:block;line-height:1.3}
		.taum-yes{color:#00701f;font-weight:600}
		.taum-no{color:#b32d2e;font-weight:600}
		.taum-off{color:#646970}
		.taum-move a{display:inline-block;margin-right:9px;text-decoration:none}
		.taum-trash{color:#b32d2e}
		.taum-foot{background:#DCF2F8;border:1px solid #7AD4E8;border-radius:4px;padding:12px 16px;
			font-size:13.4px;color:#2A3060;margin-top:18px}
		.taum-foot p{margin:0}
		@media (max-width:782px){ .taum-hint{display:none} }
	</style>
	<?php
} );
