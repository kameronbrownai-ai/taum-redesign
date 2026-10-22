<?php
/**
 * Headshot slots for the staff on the About page.
 *
 * Abby is gathering photographs and will add them herself. Each card's initials
 * disc becomes [taum_headshot], which keeps drawing the initials until a photo
 * with that person's name exists in the media library, and then draws the
 * photo. So she uploads a file called abby-norton-levering.jpg and she is done:
 * no HTML to edit, no deploy, and nothing broken in the meantime.
 *
 * Darren is here too. He is the Sage chaplain rather than TAUM staff, but he is
 * on this list and a visitor reads the list, not the payroll.
 *
 *   wp eval-file ../import/staff-headshots.php
 */
if ( ! defined( 'ABSPATH' ) ) { die( 'Run via wp eval-file.' ); }

$staff = array(
	'AN' => 'abby-norton-levering',
	'TB' => 'tyara-burnett',
	'BH' => 'barbara-healey',
	'LM' => 'lynn-malatesta',
	'DG' => 'darren-gundrum',
	'JD' => 'james-davis',
	'DK' => 'david-kassover',
);

$about = get_page_by_path( 'about' );
if ( ! $about ) { WP_CLI::error( 'About page not found.' ); }

$content = $about->post_content;
$done    = 0;

foreach ( $staff as $initials => $name ) {
	$tag = '[taum_headshot name="' . $name . '" initials="' . $initials . '"]';
	if ( false !== strpos( $content, $tag ) ) {
		WP_CLI::log( "  $name: already has a slot" );
		continue;
	}
	$old = '<div class="avatar">' . $initials . '</div>';
	if ( false === strpos( $content, $old ) ) {
		WP_CLI::warning( "  $name: no \"$initials\" disc on the page, check by hand" );
		continue;
	}
	$content = str_replace( $old, $tag, $content );
	$done++;
	WP_CLI::log( "  $name: headshot slot added" );
}

if ( $done ) {
	$r = wp_update_post( wp_slash( array( 'ID' => $about->ID, 'post_content' => $content ) ), true );
	if ( is_wp_error( $r ) ) { WP_CLI::error( $r->get_error_message() ); }
}

WP_CLI::success( "Done ($done slots)." );
