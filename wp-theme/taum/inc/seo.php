<?php
/**
 * Search and AI-search plumbing: meta description, Open Graph, schema.org,
 * llms.txt, and robots.txt. Kept here so it survives content edits.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta description and OG tags. The excerpt doubles as the description on
 * pages; posts fall back to a trimmed body.
 */
add_action( 'wp_head', function () {
	$desc = '';
	if ( is_front_page() ) {
		$desc = 'TAUM is a neighborhood center at ' . taum_opt( 'address1' ) . ' in Troy, NY offering free community meals, groceries, a Free Food Fridge, free furniture, tech job training for teens, and space for neighbors to gather. Open to everyone.';
	} elseif ( is_singular() ) {
		$desc = has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', get_the_ID() ) ), 30, '…' );
	}
	$desc = trim( wp_strip_all_tags( $desc ) );
	// Page intros run long because they are written to be read on the page.
	// Search results cut around 155 characters, so trim on a word boundary
	// rather than letting Google chop mid-sentence.
	if ( mb_strlen( $desc ) > 155 ) {
		$cut  = mb_substr( $desc, 0, 155 );
		$sp   = mb_strrpos( $cut, ' ' );
		$desc = rtrim( $sp ? mb_substr( $cut, 0, $sp ) : $cut, " ,.;:" ) . '…';
	}
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	echo '<meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '">' . "\n";
	echo '<meta property="og:type" content="' . ( is_front_page() ? 'website' : 'article' ) . '">' . "\n";
	if ( is_singular() && has_post_thumbnail() ) {
		echo '<meta property="og:image" content="' . esc_url( get_the_post_thumbnail_url( null, 'large' ) ) . '">' . "\n";
	} elseif ( is_front_page() ) {
		echo '<meta property="og:image" content="' . esc_url( TAUM_URI . '/assets/images/mural-photo-2026-10.jpg' ) . '">' . "\n";
	}
}, 1 );

/**
 * schema.org. Organization on the homepage, FAQPage on the FAQ page (built
 * from the accordion so it never drifts from the visible answers), and
 * Event schedules on the news page for the weekly meals.
 */
add_action( 'wp_head', function () {
	$graph = array();

	if ( is_front_page() ) {
		$graph[] = array(
			'@type'         => 'NonprofitOrganization',
			'name'          => 'Troy Area United Ministries',
			'alternateName' => 'TAUM',
			'url'           => home_url( '/' ),
			// Google reads this for the knowledge panel and for the mark beside
			// a search result, so it wants the logo, not a photograph.
			'logo'          => taum_logo_url(),
			'foundingDate'  => '1986',
			'description'   => html_entity_decode( wp_strip_all_tags( taum_opt( 'hero_lede' ) ), ENT_QUOTES, 'UTF-8' ),
			'address'       => taum_schema_address(),
			'telephone'     => '+1-' . preg_replace( '/(\d{3})(\d{3})(\d{4})/', '$1-$2-$3', taum_opt( 'phone_raw' ) ),
			'email'         => taum_opt( 'email_office' ),
			'areaServed'    => 'Rensselaer County, NY',
			// Local search answers "are they open now" from this. Left out
			// entirely rather than guessed if the sentence cannot be read.
			'openingHours'  => taum_schema_opening_hours(),
			'sameAs'        => array_filter( array( taum_opt( 'facebook' ), taum_opt( 'instagram' ) ) ),
			'knowsAbout'    => array( 'free food Troy NY', 'food pantry', 'free furniture', 'community fridge', 'youth job training', 'MLK scholarship' ),
		);
		$graph[0] = array_filter( $graph[0], function ( $v ) { return null !== $v && array() !== $v; } );
	}

	if ( is_page( 'faq' ) ) {
		$content = get_post_field( 'post_content', get_the_ID() );
		$content = do_shortcode( $content );
		if ( preg_match_all( '#<summary>(.*?)</summary>\s*<div class="a">(.*?)</div>#s', $content, $m, PREG_SET_ORDER ) ) {
			$qs = array();
			foreach ( $m as $pair ) {
				$qs[] = array(
					'@type'          => 'Question',
					'name'           => trim( html_entity_decode( wp_strip_all_tags( $pair[1] ), ENT_QUOTES, 'UTF-8' ) ),
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => trim( html_entity_decode( wp_strip_all_tags( $pair[2] ), ENT_QUOTES, 'UTF-8' ) ) ),
				);
			}
			if ( $qs ) {
				$graph[] = array( '@type' => 'FAQPage', 'mainEntity' => $qs );
			}
		}
	}

	if ( is_page( 'news' ) ) {
		$days = array( 'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday' );
		foreach ( taum_get_events( 'weekly' ) as $ev ) {
			$day = get_post_meta( $ev->ID, 'taum_event_day_label', true );
			if ( ! isset( $days[ $day ] ) ) {
				continue;
			}
			// Abby, 20 October: a published time needs an end as well as a
			// start. That applies to the machine-readable copy too, which is
			// what a voice assistant reads out when someone asks when dinner
			// is. The times come from the event's own meta, so they stay in
			// step with the page rather than being typed again here.
			$schedule = array(
				'@type'            => 'Schedule',
				'byDay'            => 'https://schema.org/' . $days[ $day ],
				'repeatFrequency'  => 'P1W',
				'scheduleTimezone' => 'America/New_York',
			);
			$range = taum_schema_time_range( get_post_meta( $ev->ID, 'taum_event_time', true ) );
			if ( $range ) {
				$schedule['startTime'] = $range[0];
				$schedule['endTime']   = $range[1];
			}

			$event = array(
				'@type'               => 'Event',
				// get_the_title() comes back HTML-escaped, so an ampersand in
				// a title reached Google as the literal text "&#038;".
				'name'                => html_entity_decode( get_the_title( $ev ), ENT_QUOTES, 'UTF-8' ) . ' at TAUM',
				'description'         => html_entity_decode( wp_strip_all_tags( $ev->post_content ), ENT_QUOTES, 'UTF-8' ),
				'eventSchedule'       => $schedule,
				'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
				'isAccessibleForFree' => true,
				'location'            => array( '@type' => 'Place', 'name' => 'Troy Area United Ministries', 'address' => taum_schema_address() ),
				'organizer'           => array( '@type' => 'NonprofitOrganization', 'name' => 'Troy Area United Ministries', 'url' => home_url( '/' ) ),
			);

			// Search Console, 7 November: "Missing field startDate" on both
			// meals. Google's Event documentation requires startDate on the
			// event itself and does not mention eventSchedule at all, so the
			// recurrence on its own was never going to satisfy it. The
			// schedule stays, because it is the truthful description of a
			// weekly meal, and the next occurrence is added alongside it.
			$next = taum_schema_next_weekly( $days[ $day ], $range );
			if ( $next ) {
				$event['startDate'] = $next[0];
				if ( $next[1] ) {
					$event['endDate'] = $next[1];
				}
			}

			$graph[] = $event;
		}
	}

	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
}, 5 );

/**
 * "5:45 to 6:30 pm" -> array( '17:45', '18:30' ). Null when it cannot be read.
 *
 * These strings are written for people, by Abby, in the Customizer and in the
 * event meta, so the parser has to be careful rather than clever: it returns
 * null on anything it is not sure of, and the caller then leaves the property
 * out. Wrong structured data is worse than none, because a search engine will
 * publish it as a fact about when a hungry neighbor should turn up.
 */
function taum_schema_time_range( $text ) {
	if ( ! preg_match_all( '/(\d{1,2})(?::(\d{2}))?\s*(am|pm)?/i', (string) $text, $m, PREG_SET_ORDER ) ) {
		return null;
	}
	$times = array();
	foreach ( $m as $t ) {
		if ( '' === $t[0] || ! isset( $t[1] ) || '' === $t[1] ) {
			continue;
		}
		$times[] = array(
			'h'   => (int) $t[1],
			'min' => isset( $t[2] ) && '' !== $t[2] ? (int) $t[2] : 0,
			'ap'  => isset( $t[3] ) && '' !== $t[3] ? strtolower( $t[3] ) : '',
		);
	}
	if ( 2 !== count( $times ) ) {
		return null;
	}

	// One meridiem for the pair is normal English: "12 to 1 pm". Borrow it.
	$ap = $times[0]['ap'] ? $times[0]['ap'] : $times[1]['ap'];
	if ( ! $ap ) {
		return null;
	}

	$out = array();
	foreach ( $times as $t ) {
		$h  = $t['h'];
		$mk = $t['ap'] ? $t['ap'] : $ap;
		if ( $h < 1 || $h > 12 || $t['min'] > 59 ) {
			return null;
		}
		if ( 'pm' === $mk && 12 !== $h ) {
			$h += 12;
		}
		if ( 'am' === $mk && 12 === $h ) {
			$h = 0;
		}
		$out[] = sprintf( '%02d:%02d', $h, $t['min'] );
	}
	// An end before its start means the sentence was not what we assumed.
	return $out[0] < $out[1] ? $out : null;
}

/**
 * The next time a weekly event happens, as ISO-8601 in the site's own timezone.
 *
 * Returns array( start, end ), where end is null when the time sentence in the
 * event meta could not be read. In that case start is a plain date, which
 * Google accepts, rather than a time this would have had to guess at.
 *
 * Nothing here invents history. It does not claim when the meals began, only
 * when the next one is, which is the question a search result is answering.
 */
function taum_schema_next_weekly( $weekday, $range = null ) {
	$numbers = array(
		'Monday' => 1, 'Tuesday' => 2, 'Wednesday' => 3, 'Thursday' => 4,
		'Friday' => 5, 'Saturday' => 6, 'Sunday' => 7,
	);
	if ( ! isset( $numbers[ $weekday ] ) ) {
		return null;
	}

	$now   = new DateTimeImmutable( 'now', wp_timezone() );
	$ahead = ( $numbers[ $weekday ] - (int) $now->format( 'N' ) + 7 ) % 7;
	$day   = $now->setTime( 0, 0, 0 )->modify( '+' . $ahead . ' days' );

	if ( ! $range ) {
		return array( $day->format( 'Y-m-d' ), null );
	}

	list( $start_h, $start_m ) = array_map( 'intval', explode( ':', $range[0] ) );
	list( $end_h, $end_m )     = array_map( 'intval', explode( ':', $range[1] ) );
	$start = $day->setTime( $start_h, $start_m );
	$end   = $day->setTime( $end_h, $end_m );

	// Today, but already over: the next one is a week out, not this morning.
	if ( 0 === $ahead && $end < $now ) {
		$start = $start->modify( '+7 days' );
		$end   = $end->modify( '+7 days' );
	}

	return array( $start->format( 'c' ), $end->format( 'c' ) );
}

/**
 * Keep that date honest.
 *
 * A weekly event now carries a real date, and a cached page freezes it.
 * LiteSpeed was serving /news/ from a copy four days old when this was
 * written, which would have published a meal that had already happened. One
 * page rebuilt each night costs nothing and keeps the next occurrence true.
 *
 * WP-Cron only runs when somebody visits, so on a quiet week this can lag by a
 * day. That is still well inside the window where the date is in the future.
 */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'taum_refresh_news_schema' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'taum_refresh_news_schema' );
	}
} );

add_action( 'taum_refresh_news_schema', function () {
	do_action( 'litespeed_purge_url', home_url( '/news/' ) );
} );

/**
 * The office hours as schema.org wants them: "Mo,We,Th 10:00-16:00".
 * Null when the sentence in TAUM Info is not one this can read.
 */
function taum_schema_opening_hours() {
	$hours = taum_opt( 'hours' );
	$map   = array(
		'monday' => 'Mo', 'tuesday' => 'Tu', 'wednesday' => 'We', 'thursday' => 'Th',
		'friday' => 'Fr', 'saturday' => 'Sa', 'sunday' => 'Su',
	);
	$days = array();
	if ( preg_match_all( '/(monday|tuesday|wednesday|thursday|friday|saturday|sunday)/i', $hours, $m ) ) {
		foreach ( $m[1] as $d ) {
			$days[] = $map[ strtolower( $d ) ];
		}
	}
	$days = array_values( array_unique( $days ) );
	// "Monday to Friday" is a range, not two days, and this does not read ranges.
	if ( ! $days || preg_match( '/\b(to|through|\-)\b/i', substr( $hours, 0, (int) strpos( strtolower( $hours ), ',' ) ?: 0 ) ) ) {
		return null;
	}
	$range = taum_schema_time_range( substr( $hours, strrpos( $hours, ',' ) !== false ? strrpos( $hours, ',' ) : 0 ) );
	if ( ! $range ) {
		return null;
	}
	return implode( ',', $days ) . ' ' . $range[0] . '-' . $range[1];
}

function taum_schema_address() {
	$parts = array_map( 'trim', explode( ',', taum_opt( 'address2' ) ) );
	$state_zip = isset( $parts[1] ) ? preg_split( '/\s+/', trim( $parts[1] ) ) : array( 'NY', '' );
	return array(
		'@type'           => 'PostalAddress',
		'streetAddress'   => taum_opt( 'address1' ),
		'addressLocality' => $parts[0],
		'addressRegion'   => $state_zip[0],
		'postalCode'      => isset( $state_zip[1] ) ? $state_zip[1] : '',
		'addressCountry'  => 'US',
	);
}

/**
 * /llms.txt for AI crawlers. Served from the theme so it deploys with it.
 */
add_action( 'init', function () {
	add_rewrite_rule( '^llms\.txt$', 'index.php?taum_llms=1', 'top' );
} );
add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'taum_llms';
	return $vars;
} );
// Do not force a trailing slash onto /llms.txt.
add_filter( 'redirect_canonical', function ( $redirect, $requested ) {
	return false !== strpos( $requested, '/llms.txt' ) ? false : $redirect;
}, 10, 2 );
/**
 * Fill the {{...}} tokens in llms.txt from live site data.
 *
 * The curated prose stays in the file, but every fact Abby can change now
 * comes from the site itself. Before this, the phone number, address, office
 * hours, meal times and staff names were frozen copies: she could correct a
 * meal time on the website and ChatGPT would go on giving people the old one,
 * with nothing to show anything was wrong. The "Update the site" screen makes
 * those edits easy, which makes a frozen copy actively dangerous.
 *
 * {{opt:key}} pulls any TAUM Info field. {{weekly_events}} and {{staff}} are
 * built from the events and the About page.
 */
function taum_llms_fill( $text ) {
	$text = preg_replace_callback( '/\{\{opt:([a-z0-9_]+)\}\}/', function ( $m ) {
		return wp_strip_all_tags( (string) taum_opt( $m[1] ) );
	}, $text );

	if ( false !== strpos( $text, '{{weekly_events}}' ) ) {
		$lines = array();
		foreach ( taum_get_events( 'weekly' ) as $ev ) {
			// Plain text, not HTML: the_title filters turn "&" into "&#038;".
			$lines[] = '  - ' . html_entity_decode( get_the_title( $ev ), ENT_QUOTES, 'UTF-8' ) . ': '
				. trim( get_post_meta( $ev->ID, 'taum_event_day_label', true ) . ' '
				. get_post_meta( $ev->ID, 'taum_event_time', true ) );
		}
		$text = str_replace( '{{weekly_events}}', implode( "\n", $lines ), $text );
	}

	if ( false !== strpos( $text, '{{staff}}' ) && function_exists( 'taum_us_staff' ) ) {
		$lines = array();
		foreach ( taum_us_staff() as $p ) {
			$lines[] = html_entity_decode( '  - ' . $p['name'] . ( $p['role'] ? ', ' . $p['role'] : '' ), ENT_QUOTES, 'UTF-8' );
		}
		$text = str_replace( '{{staff}}', implode( "\n", $lines ), $text );
	}

	return $text;
}

add_action( 'template_redirect', function () {
	if ( get_query_var( 'taum_llms' ) ) {
		header( 'Content-Type: text/plain; charset=utf-8' );
		// The server caches .txt for a week. That was fine when this file was
		// frozen prose; now that it carries live meal times, hours and staff,
		// a week-stale copy is exactly the thing this change exists to stop.
		header( 'Cache-Control: public, max-age=3600' );
		$file = TAUM_DIR . '/llms.txt';
		if ( ! file_exists( $file ) ) {
			exit;
		}
		$text = taum_llms_fill( file_get_contents( $file ) );
		echo str_replace( 'https://taum.org', untrailingslashit( home_url() ), $text );
		exit;
	}
} );

/**
 * Redirects for pages that have been renamed, so an address someone already
 * has in hand keeps working. Stored as an option rather than hardcoded, since
 * the importer adds to it when it moves a page.
 */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$map = get_option( 'taum_redirects', array() );
	if ( ! $map ) {
		return;
	}
	$path = trailingslashit( wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) );
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
}, 1 );

/**
 * robots.txt: explicitly welcome the AI crawlers.
 */
add_filter( 'robots_txt', function ( $output ) {
	foreach ( array( 'GPTBot', 'ClaudeBot', 'Claude-Web', 'PerplexityBot', 'Google-Extended' ) as $bot ) {
		$output .= "\nUser-agent: $bot\nAllow: /\n";
	}
	return $output;
}, 20 );
