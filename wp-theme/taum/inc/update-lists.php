<?php
/**
 * The events and staff lists on the "Update the site" screen.
 *
 * Split out of update-screen.php to keep that file readable. Both lists follow
 * the same idea as "Your news posts": show what is actually on the site, and
 * offer only the controls that genuinely do something.
 *
 * That last part matters here. Weekly events are ordered by menu_order, so Up
 * and Down are real. Dated events are ordered by their date, so arrows would be
 * a lie: the screen says to change the date instead. Staff order comes from the
 * About page itself, because each person is a block of page HTML, so moving a
 * person rewrites that page rather than touching the photo.
 *
 * @package TAUM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * Events
 * ====================================================================== */

/** Dated events, including ones already past, so she can clear them out. */
function taum_us_dated_events() {
	$all = get_posts( array(
		'post_type'      => 'taum_event',
		'posts_per_page' => -1,
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'meta_key'       => 'taum_event_date',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
	) );
	return array_filter( $all, function ( $p ) {
		return 'weekly' !== get_post_meta( $p->ID, 'taum_event_recurring', true );
	} );
}

/**
 * Move a weekly event. taum_get_events() sorts weekly ones by menu_order
 * ASCENDING, the opposite of the posts list, so normalise 1..n in display
 * order and swap, rather than reusing the posts helper.
 */
function taum_us_move_event( $event_id, $dir ) {
	$events = array_values( taum_get_events( 'weekly' ) );
	$ids    = wp_list_pluck( $events, 'ID' );
	$pos    = array_search( (int) $event_id, array_map( 'intval', $ids ), true );
	if ( false === $pos ) {
		return false;
	}
	$swap = ( 'up' === $dir ) ? $pos - 1 : $pos + 1;
	if ( $swap < 0 || $swap >= count( $ids ) ) {
		return false;
	}
	$order = range( 1, count( $ids ) );
	$tmp            = $order[ $pos ];
	$order[ $pos ]  = $order[ $swap ];
	$order[ $swap ] = $tmp;

	foreach ( $ids as $i => $id ) {
		wp_update_post( array( 'ID' => $id, 'menu_order' => $order[ $i ] ) );
	}
	return true;
}

add_action( 'admin_post_taum_us_event_action', function () {
	$id = isset( $_GET['event'] ) ? absint( $_GET['event'] ) : 0;
	$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';

	taum_us_guard( 'taum_us_event_' . $id );

	if ( ! $id || 'taum_event' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'That event could not be found.', 'taum' ), '', array( 'response' => 404 ) );
	}

	switch ( $do ) {
		case 'up':
		case 'down':
			taum_us_move_event( $id, $do );
			$msg = __( 'Moved.', 'taum' );
			break;
		case 'trash':
			if ( ! current_user_can( 'delete_post', $id ) ) {
				wp_die( esc_html__( 'You are not allowed to remove that event.', 'taum' ), '', array( 'response' => 403 ) );
			}
			wp_trash_post( $id );
			$msg = __( 'Event removed. It is in the Trash for 30 days if you want it back.', 'taum' );
			break;
		default:
			$msg = '';
	}

	do_action( 'litespeed_purge_all' );
	taum_us_back( $msg, 'ok', 'taum-s-events' );
} );

function taum_us_render_events( $num ) {
	$weekly = array_values( taum_get_events( 'weekly' ) );
	$dated  = array_values( taum_us_dated_events() );
	$today  = wp_date( 'Y-m-d' );
	?>
	<div class="taum-card" id="taum-s-events">
		<div class="taum-head">
			<span class="taum-n"><?php echo esc_html( $num ); ?></span>
			<h2><?php esc_html_e( 'Your events', 'taum' ); ?></h2>
			<span class="taum-hint"><?php esc_html_e( 'Reorder or remove', 'taum' ); ?></span>
		</div>
		<div class="taum-body">

			<h3 class="taum-sub2"><?php esc_html_e( 'Every week', 'taum' ); ?>
				<span class="taum-meta"><?php esc_html_e( 'These never expire. This is the order they appear in on the News page.', 'taum' ); ?></span>
			</h3>

			<?php if ( ! $weekly ) : ?>
				<p class="taum-note"><?php esc_html_e( 'No weekly events yet.', 'taum' ); ?></p>
			<?php else : ?>
				<table class="taum-posts">
					<tbody>
					<?php foreach ( $weekly as $i => $ev ) :
						$link = function ( $do ) use ( $ev ) {
							return wp_nonce_url(
								admin_url( 'admin-post.php?action=taum_us_event_action&do=' . $do . '&event=' . $ev->ID ),
								'taum_us_event_' . $ev->ID
							);
						}; ?>
						<tr>
							<td>
								<strong><?php echo esc_html( get_the_title( $ev ) ); ?></strong>
								<span class="taum-meta">
									<?php
									$day  = get_post_meta( $ev->ID, 'taum_event_day_label', true );
									$time = get_post_meta( $ev->ID, 'taum_event_time', true );
									echo esc_html( trim( $day . ' ' . $time ) );
									?>
									&middot; <a href="<?php echo esc_url( get_edit_post_link( $ev->ID ) ); ?>"><?php esc_html_e( 'Edit details', 'taum' ); ?></a>
								</span>
							</td>
							<td class="taum-move">
								<?php if ( $i > 0 ) : ?>
									<a href="<?php echo esc_url( $link( 'up' ) ); ?>">&uarr; <?php esc_html_e( 'Up', 'taum' ); ?></a>
								<?php endif; ?>
								<?php if ( $i < count( $weekly ) - 1 ) : ?>
									<a href="<?php echo esc_url( $link( 'down' ) ); ?>">&darr; <?php esc_html_e( 'Down', 'taum' ); ?></a>
								<?php endif; ?>
							</td>
							<td>
								<a class="taum-trash" href="<?php echo esc_url( $link( 'trash' ) ); ?>"
								   onclick="return confirm('<?php echo esc_js( __( 'Remove this weekly event from the site? It stays in the Trash for 30 days.', 'taum' ) ); ?>');">
									<?php esc_html_e( 'Remove', 'taum' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h3 class="taum-sub2" style="margin-top:18px"><?php esc_html_e( 'One-off events', 'taum' ); ?>
				<span class="taum-meta"><?php esc_html_e( 'Listed by date, soonest first. To move one, change its date.', 'taum' ); ?></span>
			</h3>

			<?php if ( ! $dated ) : ?>
				<p class="taum-note"><?php esc_html_e( 'Nothing scheduled.', 'taum' ); ?></p>
			<?php else : ?>
				<table class="taum-posts">
					<tbody>
					<?php foreach ( $dated as $ev ) :
						$date = get_post_meta( $ev->ID, 'taum_event_date', true );
						$past = $date && $date < $today;
						$link = function ( $do ) use ( $ev ) {
							return wp_nonce_url(
								admin_url( 'admin-post.php?action=taum_us_event_action&do=' . $do . '&event=' . $ev->ID ),
								'taum_us_event_' . $ev->ID
							);
						}; ?>
						<tr>
							<td>
								<strong><?php echo esc_html( get_the_title( $ev ) ); ?></strong>
								<span class="taum-meta">
									<?php
									if ( $date ) {
										echo esc_html( wp_date( 'j M Y', strtotime( $date ) ) );
									} else {
										esc_html_e( 'No date set', 'taum' );
									}
									?>
									&middot; <a href="<?php echo esc_url( get_edit_post_link( $ev->ID ) ); ?>"><?php esc_html_e( 'Edit details', 'taum' ); ?></a>
								</span>
							</td>
							<td>
								<?php if ( $past ) : ?>
									<span class="taum-off"><?php esc_html_e( 'Already happened', 'taum' ); ?></span>
									<span class="taum-meta"><?php esc_html_e( 'It came off the site by itself.', 'taum' ); ?></span>
								<?php elseif ( ! $date ) : ?>
									<span class="taum-no"><?php esc_html_e( 'Not showing', 'taum' ); ?></span>
									<span class="taum-meta"><?php esc_html_e( 'It needs a date.', 'taum' ); ?></span>
								<?php else : ?>
									<span class="taum-yes"><?php esc_html_e( 'On the News page', 'taum' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<a class="taum-trash" href="<?php echo esc_url( $link( 'trash' ) ); ?>"
								   onclick="return confirm('<?php echo esc_js( __( 'Remove this event? It stays in the Trash for 30 days.', 'taum' ) ); ?>');">
									<?php esc_html_e( 'Remove', 'taum' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="taum-note">
					<?php esc_html_e( 'Events that have already happened take themselves off the site. You only need to remove one here if you want it gone for good.', 'taum' ); ?>
				</p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/* =========================================================================
 * Staff on the About page
 * ====================================================================== */

/**
 * Each staff member is a <div class="person"> block inside the About page.
 * Those blocks carry the name, the role, the bio and the [taum_headshot]
 * slot, so the order of people on the page is the order of these blocks.
 *
 * A regex cannot find the end of one, because each block contains a nested
 * <div class="role">. Scan forward balancing div tags instead.
 *
 * @return array of array( start, length, html )
 */
function taum_us_person_blocks( $html ) {
	$out    = array();
	$offset = 0;
	$open   = '<div class="person">';

	while ( false !== ( $start = strpos( $html, $open, $offset ) ) ) {
		$depth = 1;
		$i     = $start + strlen( $open );
		$len   = strlen( $html );

		while ( $depth > 0 && $i < $len ) {
			$next_open  = strpos( $html, '<div', $i );
			$next_close = strpos( $html, '</div>', $i );
			if ( false === $next_close ) {
				break;
			}
			if ( false !== $next_open && $next_open < $next_close ) {
				$depth++;
				$i = $next_open + 4;
			} else {
				$depth--;
				$i = $next_close + 6;
			}
		}
		if ( 0 !== $depth ) {
			break; // malformed, leave the page alone
		}
		$out[]  = array( $start, $i - $start, substr( $html, $start, $i - $start ) );
		$offset = $i;
	}
	return $out;
}

/** The About page, or null if it is not where we expect. */
function taum_us_about_page() {
	$p = get_page_by_path( 'about' );
	return ( $p && 'page' === $p->post_type ) ? $p : null;
}

/** Name, role and headshot slug for each person, in page order. */
function taum_us_staff() {
	$about = taum_us_about_page();
	if ( ! $about ) {
		return array();
	}
	$people = array();
	foreach ( taum_us_person_blocks( $about->post_content ) as $i => $block ) {
		$html = $block[2];
		preg_match( '/<strong>(.*?)<\/strong>/s', $html, $m_name );
		preg_match( '/<div class="role">(.*?)<\/div>/s', $html, $m_role );
		preg_match( '/\[taum_headshot[^\]]*name="([^"]*)"/', $html, $m_slug );
		// The shortcode already carries the right initials. Deriving them from
		// the name gives "RA" for "Rev. Abby Norton-Levering".
		preg_match( '/\[taum_headshot[^\]]*initials="([^"]*)"/', $html, $m_ini );

		$slug  = isset( $m_slug[1] ) ? sanitize_title( $m_slug[1] ) : '';
		$photo = 0;
		if ( $slug ) {
			$found = get_posts( array(
				'post_type' => 'attachment', 'post_status' => 'inherit',
				'post_mime_type' => 'image', 'name' => $slug,
				'posts_per_page' => 1, 'fields' => 'ids',
			) );
			$photo = $found ? (int) $found[0] : 0;
		}
		$people[] = array(
			'index' => $i,
			'name'  => isset( $m_name[1] ) ? wp_strip_all_tags( $m_name[1] ) : __( '(no name)', 'taum' ),
			'role'  => isset( $m_role[1] ) ? wp_strip_all_tags( $m_role[1] ) : '',
			'slug'     => $slug,
			'photo'    => $photo,
			'initials' => isset( $m_ini[1] ) ? strtoupper( substr( wp_strip_all_tags( $m_ini[1] ), 0, 3 ) ) : '',
		);
	}
	return $people;
}

/**
 * Swap two person blocks in the About page.
 *
 * This rewrites page content, so it goes through wp_update_post to keep a
 * revision. If she does not like the result she can restore the page the same
 * way she undoes any other mistake.
 */
function taum_us_move_staff( $index, $dir ) {
	$about = taum_us_about_page();
	if ( ! $about ) {
		return false;
	}
	$blocks = taum_us_person_blocks( $about->post_content );
	$swap   = ( 'up' === $dir ) ? $index - 1 : $index + 1;
	if ( ! isset( $blocks[ $index ], $blocks[ $swap ] ) ) {
		return false;
	}

	$a = min( $index, $swap );
	$b = max( $index, $swap );
	$content = $about->post_content;

	// Replace the later one first, so the earlier offset stays valid.
	$content = substr_replace( $content, $blocks[ $a ][2], $blocks[ $b ][0], $blocks[ $b ][1] );
	$content = substr_replace( $content, $blocks[ $b ][2], $blocks[ $a ][0], $blocks[ $a ][1] );

	wp_update_post( array( 'ID' => $about->ID, 'post_content' => $content ) );
	return true;
}

/** Remove a person's block from the About page entirely. */
function taum_us_remove_staff( $index ) {
	$about = taum_us_about_page();
	if ( ! $about ) {
		return false;
	}
	$blocks = taum_us_person_blocks( $about->post_content );
	if ( ! isset( $blocks[ $index ] ) ) {
		return false;
	}
	$content = substr_replace( $about->post_content, '', $blocks[ $index ][0], $blocks[ $index ][1] );
	wp_update_post( array( 'ID' => $about->ID, 'post_content' => $content ) );
	return true;
}

add_action( 'admin_post_taum_us_staff_action', function () {
	$index = isset( $_GET['i'] ) ? absint( $_GET['i'] ) : -1;
	$do    = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';

	taum_us_guard( 'taum_us_staff_' . $index );

	$about = taum_us_about_page();
	if ( ! $about || ! current_user_can( 'edit_post', $about->ID ) ) {
		wp_die( esc_html__( 'You are not allowed to change the About page.', 'taum' ), '', array( 'response' => 403 ) );
	}

	switch ( $do ) {
		case 'up':
		case 'down':
			$msg = taum_us_move_staff( $index, $do )
				? __( 'Moved on the About page.', 'taum' )
				: __( 'That person could not be moved.', 'taum' );
			break;
		case 'rmphoto':
			$people = taum_us_staff();
			$msg    = __( 'That photo could not be found.', 'taum' );
			if ( isset( $people[ $index ] ) && $people[ $index ]['photo'] ) {
				if ( ! current_user_can( 'delete_post', $people[ $index ]['photo'] ) ) {
					wp_die( esc_html__( 'You are not allowed to remove that photo.', 'taum' ), '', array( 'response' => 403 ) );
				}
				wp_delete_attachment( $people[ $index ]['photo'], true );
				$msg = __( 'Photo removed. Their initials show instead, and you can upload a new photo any time.', 'taum' );
			}
			break;
		case 'rmperson':
			$msg = taum_us_remove_staff( $index )
				? __( 'Taken off the About page. Undo it with Revisions on that page if that was not what you wanted.', 'taum' )
				: __( 'That person could not be removed.', 'taum' );
			break;
		default:
			$msg = '';
	}

	do_action( 'litespeed_purge_all' );
	taum_us_back( $msg, 'ok', 'taum-s-staff' );
} );

function taum_us_render_staff( $num ) {
	$people = taum_us_staff();
	$about  = taum_us_about_page();
	?>
	<div class="taum-card" id="taum-s-staff">
		<div class="taum-head">
			<span class="taum-n"><?php echo esc_html( $num ); ?></span>
			<h2><?php esc_html_e( 'Staff on the About page', 'taum' ); ?></h2>
			<span class="taum-hint"><?php esc_html_e( 'Reorder, swap a photo, or take someone off', 'taum' ); ?></span>
		</div>
		<div class="taum-body">
			<?php if ( ! $people ) : ?>
				<p class="taum-note"><?php esc_html_e( 'No staff blocks found on the About page.', 'taum' ); ?></p>
			<?php else : ?>
				<table class="taum-posts">
					<tbody>
					<?php foreach ( $people as $p ) :
						$link = function ( $do ) use ( $p ) {
							return wp_nonce_url(
								admin_url( 'admin-post.php?action=taum_us_staff_action&do=' . $do . '&i=' . $p['index'] ),
								'taum_us_staff_' . $p['index']
							);
						}; ?>
						<tr>
							<td style="width:52px">
								<?php if ( $p['photo'] ) : ?>
									<?php echo wp_get_attachment_image( $p['photo'], array( 44, 44 ), false, array(
										'style' => 'width:44px;height:44px;object-fit:cover;border-radius:50%;display:block',
									) ); ?>
								<?php else : ?>
									<span class="taum-initials"><?php echo esc_html( $p['initials'] ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<strong><?php echo esc_html( $p['name'] ); ?></strong>
								<span class="taum-meta"><?php echo esc_html( $p['role'] ); ?></span>
							</td>
							<td>
								<?php if ( $p['photo'] ) : ?>
									<span class="taum-yes"><?php esc_html_e( 'Has a photo', 'taum' ); ?></span>
									<div><a class="taum-trash" href="<?php echo esc_url( $link( 'rmphoto' ) ); ?>"
										onclick="return confirm('<?php echo esc_js( __( 'Remove this photo? Their initials will show instead. You can upload a new one any time.', 'taum' ) ); ?>');"><?php esc_html_e( 'Remove photo', 'taum' ); ?></a></div>
								<?php else : ?>
									<span class="taum-off"><?php esc_html_e( 'Initials only', 'taum' ); ?></span>
									<span class="taum-meta"><?php
										/* translators: %s: the filename the photo should have. */
										printf( esc_html__( 'Upload one above named %s', 'taum' ), esc_html( $p['slug'] ) );
									?></span>
								<?php endif; ?>
							</td>
							<td class="taum-move">
								<?php if ( $p['index'] > 0 ) : ?>
									<a href="<?php echo esc_url( $link( 'up' ) ); ?>">&uarr; <?php esc_html_e( 'Up', 'taum' ); ?></a>
								<?php endif; ?>
								<?php if ( $p['index'] < count( $people ) - 1 ) : ?>
									<a href="<?php echo esc_url( $link( 'down' ) ); ?>">&darr; <?php esc_html_e( 'Down', 'taum' ); ?></a>
								<?php endif; ?>
							</td>
							<td>
								<a class="taum-trash" href="<?php echo esc_url( $link( 'rmperson' ) ); ?>"
								   onclick="return confirm('<?php echo esc_js( __( 'Take this person off the About page completely, including their write-up? You can undo it with Revisions on the About page.', 'taum' ) ); ?>');">
									<?php esc_html_e( 'Take off page', 'taum' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="taum-note">
					<?php esc_html_e( 'This is the order people appear on the About page. To change someone\'s write-up or job title, use the link below.', 'taum' ); ?>
					<?php if ( $about ) : ?>
						<a href="<?php echo esc_url( get_edit_post_link( $about->ID ) ); ?>"><?php esc_html_e( 'Edit the About page', 'taum' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
