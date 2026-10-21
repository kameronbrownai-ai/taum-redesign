<?php
/**
 * Abby, 20 October, gathering the whole TAUM staff's read of the draft site.
 * Lynn started the document, Abby added to it, and every programme lead was
 * asked to check their own page. This applies all of it in one pass.
 *
 * The themes, in her order:
 *
 *   Food        every time needs an end as well as a start, Thursday lunch is
 *               "fresh" rather than "hot" because it is sometimes cold, and
 *               the Free Food Fridge copy is hers, not mine.
 *   Furniture   donations go to Tyara on x204 or by text to the cell number,
 *               requests go to the main number, and agencies calling about a
 *               client should ask for a referral form.
 *   Building    there are no smaller meeting rooms. Only the community room
 *               (the great room) and the kitchen.
 *   Booking     "Ask about a room" went to Contact and Contact went back to
 *               the Community Center. Both now reach Abby, until the use
 *               policy and the application form exist.
 *   Garden      that campaign's season has passed; take the giving links off.
 *   Compass     Community Compass belongs in Programs, menu and page.
 *   Events      the Thanksgiving Feast has a place and two sign-up links.
 *   Flyers      she sent six; they go on their programmes and in the gallery.
 *
 *   wp eval-file ../import/oct21-staff-feedback.php
 */
if ( ! defined( 'ABSPATH' ) ) { die( 'Run via wp eval-file.' ); }

$changes = 0;

/**
 * Replace exact strings in a page, saying what happened to each one. An empty
 * $new is a deletion, and strpos( $c, '' ) returns 0, so the "already applied"
 * check has to skip those or every deletion reports itself as done.
 */
function taum_patch( $slug, $pairs, $type = 'page' ) {
	global $changes;
	$pg = 'page' === $type ? get_page_by_path( $slug ) : get_page_by_path( $slug, OBJECT, $type );
	if ( ! $pg ) { WP_CLI::warning( "  $slug: not found" ); return; }
	$c = $pg->post_content;
	$n = 0;
	foreach ( $pairs as $label => $pair ) {
		list( $old, $new ) = $pair;
		if ( '' !== $new && false !== strpos( $c, $new ) ) {
			WP_CLI::log( "  $slug / $label: already applied" );
			continue;
		}
		if ( false === strpos( $c, $old ) ) {
			WP_CLI::warning( "  $slug / $label: text not found, check by hand" );
			continue;
		}
		$c = str_replace( $old, $new, $c );
		$n++;
		WP_CLI::log( "  $slug / $label" );
	}
	if ( $n ) {
		$r = wp_update_post( wp_slash( array( 'ID' => $pg->ID, 'post_content' => $c ) ), true );
		if ( is_wp_error( $r ) ) { WP_CLI::error( $r->get_error_message() ); }
		$changes += $n;
	}
}

/**
 * The excerpt is the hero intro and the concierge's summary of a page, so a
 * fact left there outlives the same fact in the body. The concierge was still
 * offering "smaller meeting rooms" after the body had stopped.
 */
function taum_patch_excerpt( $slug, $old, $new ) {
	$pg = get_page_by_path( $slug );
	if ( ! $pg ) { WP_CLI::warning( "  $slug: not found" ); return; }
	if ( false !== strpos( $pg->post_excerpt, $new ) ) { WP_CLI::log( "  $slug intro: already applied" ); return; }
	if ( false === strpos( $pg->post_excerpt, $old ) ) { WP_CLI::warning( "  $slug intro: text not found" ); return; }
	wp_update_post( wp_slash( array( 'ID' => $pg->ID, 'post_excerpt' => str_replace( $old, $new, $pg->post_excerpt ) ) ) );
	WP_CLI::log( "  $slug intro updated" );
}

/* ------------------------------------------------------------------ Food */

taum_patch( 'food', array(
	// Thursday lunch is sometimes hot and sometimes cold. Her word is "fresh".
	'both meals are described as fresh, not hot' => array(
		'<p>Two hot meals every week, cooked in our kitchen and open to everyone:</p>',
		'<p>Two fresh meals every week, cooked in our kitchen and open to everyone:</p>',
	),
	'the Thursday line in "When to come" matches' => array(
		'<strong>[taum meal_thursday_short]</strong> for a hot meal and groceries.',
		'<strong>[taum meal_thursday_short]</strong> for a fresh meal and groceries.',
	),
	// Abby's own words for the fridge, with her en dash turned into a comma.
	'the Free Food Fridge copy is hers' => array(
		'Take what you need, leave what you can. On days we are not serving a meal we try to keep prepared food in the fridge, along with fresh produce and dairy from neighbors and local partners.',
		"You're invited to take what you need and share what you have. The whole community takes responsibility for filling the fridge. Ready-to-eat foods, grab-and-go lunches, groceries, local produce from neighborhood gardens, it's all welcome!",
	),
) );

taum_patch_excerpt(
	'food',
	'Whether you need a hot meal, groceries to cook at home,',
	'Whether you need a fresh meal, groceries to cook at home,'
);

taum_patch( 'damien-center', array(
	'a fresh meal, not a hot one' => array(
		'<h3>🍽️ A seat at the table</h3><p>A hot meal and good company,',
		'<h3>🍽️ A seat at the table</h3><p>A fresh meal and good company,',
	),
) );

/* ------------------------------------------------------------- Furniture */

taum_patch( 'furniture', array(
	'donors can text photos instead of calling' => array(
		'<p style="margin-top: 12px;"><strong>Call Tyara Burnett, Program Director:<br>[taum tel ext="204"]</strong></p>',
		'<p style="margin-top: 12px;"><strong>Call Tyara Burnett, Program Director:<br>[taum tel ext="204"]</strong></p>' . "\n" .
		'<p style="margin-top: 12px;">Or send photos of the furniture, with your name and the best way to reach you, to <strong><a href="sms:+18383043982">(838) 304-3982</a></strong>. That line takes texts only, not calls.</p>',
	),
	'we work with you rather than not turning you away' => array(
		'If you do not have a caseworker, call us anyway. We will not turn you away at the phone, and we will help you find the right door.',
		'If you do not have a caseworker, call us anyway. We will work with you to find the right door.',
	),
	// New from the staff meeting: agencies were calling the programme
	// extension and getting a voicemail about pickups.
	'agencies know to ask for a referral form' => array(
		"\n" . '</div>' . "\n" . '<!-- /wp:html -->' . "\n\n" . '<!-- wp:html -->' . "\n" . '<div class="yes-no">',
		"\n" . '<p style="margin-top: 12px;"><strong>Referring a client?</strong> If you work at an agency, shelter, or congregation, call our main number, [taum phone], and ask us to send you a referral form.</p>' . "\n" . '</div>' . "\n" . '<!-- /wp:html -->' . "\n\n" . '<!-- wp:html -->' . "\n" . '<div class="yes-no">',
	),
) );

/* -------------------------------------------------------- Tech for Teens */

taum_patch( 'tech-for-teens', array(
	'the programme runs 9 to 3, not mornings' => array(
		'<div class="v">Five weeks each summer, July to August, weekday mornings</div>',
		'<div class="v">Five weeks each summer, July to August, weekdays 9 am to 3 pm</div>',
	),
) );

/* ---------------------------------------------------- Using the building */

taum_patch( 'community-center', array(
	// Until the use policy and the application form exist, the button that
	// says "ask about a room" has to reach a person who can answer.
	'"Ask about a room" reaches Abby, not the contact page' => array(
		'<a class="btn" href="/contact/">Ask about a room</a>',
		'<a class="btn" href="mailto:[taum email_director_raw]?subject=Using%20the%20TAUM%20building">Ask about a room</a>',
	),
	'two kinds of space, not three' => array(
		'Three kinds of space, all on one floor at 392 Second Street.',
		'Two kinds of space, both on one floor at 392 Second Street.',
	),
	'there are no smaller meeting rooms' => array(
		"\n" . '   <div class="card">' . "\n" .
		'    <h3>Smaller meeting rooms</h3>' . "\n" .
		'    <p>Rooms for a handful of people rather than a crowd, where a conversation stays private.</p>' . "\n" .
		'    <p style="margin-top:10px;color:var(--indigo-soft);">Good for a committee, a support group, tutoring, an interview, a quiet hour.</p>' . "\n" .
		'   </div>',
		'',
	),
	'the banner names Abby, who handles building use' => array(
		"<p>Tell us what you're planning, roughly how many people, and when. Lynn will walk you through what's available.</p>",
		"<p>Tell us what you're planning, roughly how many people, and when. Abby will walk you through what's available.</p>",
	),
	'the banner button reaches Abby too' => array(
		'<a class="btn" href="/contact/">Get in touch</a>',
		'<a class="btn" href="mailto:[taum email_director_raw]?subject=Using%20the%20TAUM%20building">Email Abby</a>',
	),
	'the contact line names Abby for building use' => array(
		'<p><strong>Contact:</strong> Lynn Malatesta, Office Manager · [taum phone] · [taum email_office]</p>',
		'<p><strong>Contact:</strong> Rev. Abby Norton-Levering, Executive Director · [taum email_director] · [taum phone] x202</p>',
	),
) );

taum_patch_excerpt(
	'community-center',
	'392 Second Street has a community room, a working kitchen, and smaller meeting rooms, and they are available to the neighborhood. Fifty dollars an hour for businesses, a donation for nonprofits and community groups. Tell us what you are planning and we will tell you which room fits.',
	'392 Second Street has a community room and a working kitchen, and both are available to the neighborhood. Fifty dollars an hour for businesses, a donation for nonprofits and community groups. Tell us what you are planning and we will tell you which one fits.'
);

taum_patch( 'contact', array(
	'the building callout drops the meeting rooms' => array(
		'<p>The community room, the kitchen and the smaller meeting rooms are available to the neighborhood.',
		'<p>The community room and the kitchen are available to the neighborhood.',
	),
	// This button used to go to the Community Center page, whose own button
	// came back here. Abby found the loop.
	'the building button reaches Abby instead of looping' => array(
		'<p style="margin-top:14px;"><a class="btn small" href="/community-center/">About the space and how to book it</a></p>',
		'<p style="margin-top:14px;"><a class="btn small" href="mailto:[taum email_director_raw]?subject=Using%20the%20TAUM%20building">Ask Abby about the space</a></p>' . "\n" .
		'   <p style="margin-top:10px;font-size:.92rem;color:var(--indigo-soft);">Or read more about <a href="/community-center/">the rooms and what they cost</a>.</p>',
	),
) );

/* ---------------------------------------------------------- The garden */

taum_patch( 'donate', array(
	'the garden campaign button comes off' => array(
		"\n" . '    <a class="btn ghost" href="https://secure.lglforms.com/form_engine/s/Kr1X6bDWzYn2WsP_7ufiYw">Give to the garden campaign</a>',
		'',
	),
	'and the garden campaign line under Give money' => array(
		"\n" . '     <li><strong>Current campaign:</strong> Growing and serving, the 2026 garden expansion</li>',
		'',
	),
) );

/* ------------------------------------------------------- Programme flyers */

/**
 * Put a flyer in a page, in one place only.
 *
 * Inside a callout the flyer floats into the margin, and a float can only move
 * sideways, never up past what came before it. Dropped in at the bottom it
 * floated into a dead corner with the text stranded above, so it has to be the
 * first thing in the box. The function strips the tag from wherever it already
 * is before placing it, which is what makes a second run a no-op rather than a
 * second flyer.
 */
function taum_place_flyer( $slug, $name, $after, $indent = '   ' ) {
	global $changes;
	$pg = get_page_by_path( $slug );
	if ( ! $pg ) { WP_CLI::warning( "  $slug: not found" ); return; }

	$tag  = '[taum_flyer name="' . $name . '"]';
	$want = $after . "\n" . $indent . $tag;

	$c = preg_replace( '/\n?[ \t]*' . preg_quote( $tag, '/' ) . '/', '', $pg->post_content );
	if ( false === strpos( $c, $after ) ) {
		WP_CLI::warning( "  $slug / $name: nothing to anchor to, check by hand" );
		return;
	}
	$c = str_replace( $after, $want, $c );

	if ( $c === $pg->post_content ) {
		WP_CLI::log( "  $slug / $name: already in place" );
		return;
	}
	wp_update_post( wp_slash( array( 'ID' => $pg->ID, 'post_content' => $c ) ) );
	WP_CLI::log( "  $slug / $name: placed" );
	$changes++;
}

taum_place_flyer( 'food', 'flyer-fill-the-free-food-fridge', '<h3>Want to help keep the fridge full?</h3>' );
taum_place_flyer( 'furniture', 'flyer-donate-furniture', '<h3>Keep the truck rolling</h3>', '' );
// The wishlist sits in a card rather than a callout, so it stacks under the
// list instead of floating, and belongs at the end of what you can give.
taum_place_flyer( 'donate', 'flyer-taum-wishlist', '<li><strong>Food:</strong> unexpired, labeled food for the pantry and Free Food Fridge, anytime</li>' . "\n" . '    </ul>', '    ' );

taum_patch( 'growing-and-serving-help-our-garden-grow', array(
	'the garden post keeps the crew link, drops the giving link' => array(
		'<a class="btn small" href="https://secure.lglforms.com/form_engine/s/Kr1X6bDWzYn2WsP_7ufiYw">Support the garden</a> ',
		'',
	),
), 'post' );

/* ------------------------------------------------------------- Events */

$feast = get_posts( array( 'post_type' => 'taum_event', 'name' => 'osgood-community-thanksgiving-feast', 'posts_per_page' => 1 ) );
if ( $feast ) {
	$id = $feast[0]->ID;
	update_post_meta( $id, 'taum_event_place', '392 Second Street, Troy' );
	update_post_meta( $id, 'taum_event_url', 'https://docs.google.com/forms/d/e/1FAIpQLSfWbtGJfP98LnSaDNHzkc-7hAnclECK_6kpqGjJ3rCcigG5Mw/viewform' );
	update_post_meta( $id, 'taum_event_url_label', 'Sign up to come' );
	// The event has one link field and there are two sign-ups, so the second
	// one, for people bringing food, lives in the description.
	$body = 'A full Thanksgiving dinner, open to the whole neighborhood. Everyone is welcome, whatever brought you here and whoever you are coming with.' . "\n\n" .
		'Bringing a dish? <a href="https://www.signupgenius.com/go/10C0B4DAFAA2EA0FECE9-65877434-taum" rel="noopener">Sign up to bring food to the Feast</a>.';
	if ( $feast[0]->post_content !== $body ) {
		wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $body ) ) );
		WP_CLI::log( '  Thanksgiving Feast: place, sign-up link, and the bring-food link' );
		$changes++;
	} else {
		WP_CLI::log( '  Thanksgiving Feast: already applied' );
	}
}

// The two weekly meals, with end times.
$weekly = array(
	'community-meal'            => array( '5:45 to 6:30 pm', null ),
	'community-meal-groceries'  => array( '12 to 1 pm', 'Lunch from 12 to 1, or until the food is gone, with groceries going out the same day. Bring a bag if you have one, and we\'ll help you carry it if you don\'t.' ),
);
foreach ( $weekly as $slug => $pair ) {
	list( $time, $body ) = $pair;
	$ev = get_posts( array( 'post_type' => 'taum_event', 'name' => $slug, 'posts_per_page' => 1 ) );
	if ( ! $ev ) { WP_CLI::warning( "  event $slug: not found" ); continue; }
	update_post_meta( $ev[0]->ID, 'taum_event_time', $time );
	if ( $body && $ev[0]->post_content !== $body ) {
		wp_update_post( wp_slash( array( 'ID' => $ev[0]->ID, 'post_content' => $body ) ) );
	}
	WP_CLI::log( "  event $slug: time is now $time" );
	$changes++;
}

/* ------------------------------------------------- Flyers, and the menu */

/* The standing flyers: true all year, so they belong to no event date. The
   number is the order they appear in on the gallery page. */
$standing = array(
	'flyer-fill-the-free-food-fridge' => array( 1, 'Fill the Free Food Fridge' ),
	'flyer-donate-furniture'          => array( 2, 'Donate furniture' ),
	'flyer-taum-wishlist'             => array( 3, 'The TAUM wishlist' ),
);
foreach ( $standing as $name => $pair ) {
	list( $order, $title ) = $pair;
	$att = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'name' => $name, 'posts_per_page' => 1 ) );
	if ( ! $att ) { WP_CLI::warning( "  flyer $name: not in the media library yet" ); continue; }
	update_post_meta( $att[0]->ID, 'taum_standing_flyer', $order );
	if ( $att[0]->post_title !== $title ) {
		wp_update_post( wp_slash( array( 'ID' => $att[0]->ID, 'post_title' => $title ) ) );
	}
	WP_CLI::log( "  flyer $name: on the gallery page as \"$title\"" );
	$changes++;
}

/* Community Compass joins the Programs menu. Repoint an existing item or add
   one, never both, and clear any duplicate left by an earlier run. */
$loc = get_nav_menu_locations();
$compass = get_page_by_path( 'community-compass' );
if ( ! empty( $loc['primary'] ) && $compass ) {
	$items   = wp_get_nav_menu_items( $loc['primary'] );
	$programs = 0;
	$mine     = array();
	foreach ( $items as $it ) {
		if ( 0 === (int) $it->menu_item_parent && 'Programs' === $it->title ) { $programs = $it->ID; }
		if ( (int) $it->object_id === $compass->ID && 'page' === $it->object ) { $mine[] = $it; }
	}
	if ( $programs ) {
		if ( $mine ) {
			$keep = array_shift( $mine );
			wp_update_nav_menu_item( $loc['primary'], $keep->ID, array(
				'menu-item-title'     => 'Community Compass',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $compass->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-parent-id' => $programs,
				'menu-item-status'    => 'publish',
			) );
			foreach ( $mine as $dupe ) { wp_delete_post( $dupe->ID, true ); }
			WP_CLI::log( '  menu: Community Compass is under Programs' );
		} else {
			wp_update_nav_menu_item( $loc['primary'], 0, array(
				'menu-item-title'     => 'Community Compass',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $compass->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-parent-id' => $programs,
				'menu-item-status'    => 'publish',
			) );
			WP_CLI::log( '  menu: Community Compass added under Programs' );
		}
		$changes++;
	}
}

WP_CLI::success( "Done ($changes changes)." );
