<?php
/**
 * Redirects from the old taum.org.
 *
 * The old site held this domain from 2001 to 2026 and leaves 46 indexed URLs
 * behind: Google results, other organizations' links, printed flyers, older
 * email signatures. Six of those paths happen to exist on the new site. The
 * rest would 404 from the moment the domain moves, so they are mapped here.
 *
 * Captured from the old site's own sitemaps before cutover, while it was still
 * reachable. The full inventory and the reasoning for each mapping is in
 * redirect-map.md.
 *
 * Two deliberate choices, both worth keeping:
 *
 * Only a 404 is redirected. A rule can never shadow real content, so if Abby
 * later publishes a page at one of these paths the redirect stops firing on
 * its own with nothing to remember. It also makes the prefix fallbacks safe:
 * a real event resolves normally, so only dead ones fall through to /news/.
 *
 * Priority 1, ahead of redirect_canonical at 10. Given a 404 WordPress
 * guesses at near-matching permalinks, which would send
 * /the-furniture-program/ wherever its fuzzy search happened to land. These
 * destinations are known, so they go first.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exact old path to new path. Keys are lower case and end in a slash; the
 * handler normalizes the request to match.
 */
function taum_old_paths() {
	return array(
		// Pages whose content moved or was renamed.
		'/about/our-team/'                           => '/about/',
		'/the-furniture-program/'                    => '/furniture/',
		'/troy-damien-center/'                       => '/damien-center/',
		'/galleries/'                                => '/gallery/',
		'/campus-ministry-at-russell-sage-college/'   => '/chaplaincy/',

		// Four separate MLK pages on the old site, now one.
		'/mlk-scholarship/'                          => '/mlk/',
		'/mlk-scholarships-and-events/'              => '/mlk/',
		'/rev-dr-martin-luther-king-jr-events-2021/'  => '/mlk/',
		'/mlk-2019-gallery/'                         => '/gallery/',

		// Events that still exist, under their new slugs.
		'/crop-hunger-walk/'                         => '/events/crop-hunger-walk/',
		'/events/forty-flames-for-forty-years-2/'    => '/events/forty-flames-for-forty-years/',
		'/feast-5-28-2026/'                          => '/events/feast-dining-for-a-cause/',

		// Asking for money, by another name.
		'/annual-dinner-payment-options/'             => '/donate/',

		// Three different listings plus a blog, all now /news/.
		'/calendar/'                                 => '/news/',
		'/recent-events/'                            => '/news/',
		'/blog-2/'                                   => '/news/',

		/*
		 * Still to decide, and deliberately not guessed. Each of these was a
		 * real page with real content and none has an obvious home on the new
		 * site. Sending a visitor to an approximation is worse than the 404
		 * page, which at least offers them the right doors. Waiting on Abby:
		 *
		 *   /festival-of-music-chocolate/   annual event? may deserve a page
		 *   /ten-thousand-villages/         still a partnership?
		 *   /annual-report-2022/            is there a current report to link?
		 *   /celebrating-donna/             Donna is still around, keep it?
		 *   /annual-meeting-2/              one-off, or recurring?
		 */
	);
}

/**
 * Prefix fallbacks, checked after the exact map.
 *
 * /campaigns/ and /campaign_category/ are the old charity theme's demo
 * content, never deleted: "Poor children donation", "Help people with water",
 * categories for africa, desert and water. Seventeen URLs of a theme author's
 * placeholder text, indexed on a Troy nonprofit's domain for nine years. None
 * of it is TAUM's and none of it has a destination, so it goes home.
 *
 * /event/ was The Events Calendar's permalink base. Only one such URL is left
 * in the old sitemap, but nine years of events were published under it and
 * plenty are still linked from elsewhere. The prefix catches all of them.
 *
 * /events/ is the new base too, so a live event is never affected: it
 * resolves, and only a 404 reaches this code.
 */
function taum_old_path_prefixes() {
	return array(
		'/campaigns/'         => '/',
		'/campaign_category/' => '/',
		'/event/'             => '/news/',
		'/events/'            => '/news/',
	);
}

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}

	$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path    = (string) wp_parse_url( $request, PHP_URL_PATH );
	if ( '' === $path ) {
		return;
	}

	// Match forgivingly: the old site's links appear in the wild with and
	// without a trailing slash, and in mixed case in printed material.
	$path = strtolower( trailingslashit( $path ) );

	$target = null;
	$map    = taum_old_paths();

	if ( isset( $map[ $path ] ) ) {
		$target = $map[ $path ];
	} else {
		foreach ( taum_old_path_prefixes() as $prefix => $destination ) {
			if ( 0 === strpos( $path, $prefix ) ) {
				$target = $destination;
				break;
			}
		}
	}

	if ( null === $target ) {
		return;
	}

	// A destination that has itself gone missing would otherwise loop.
	if ( untrailingslashit( $target ) === untrailingslashit( $path ) ) {
		return;
	}

	$url   = home_url( $target );
	$query = (string) wp_parse_url( $request, PHP_URL_QUERY );
	if ( '' !== $query ) {
		// Campaign parameters on an inbound search result are worth keeping,
		// so whoever reads the stats can see the redirect earned the visit.
		$url .= '?' . $query;
	}

	wp_safe_redirect( esc_url_raw( $url ), 301 );
	exit;
}, 1 );
