<?php
/**
 * Theme supports, menus, and assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'taum', TAUM_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'script', 'style' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	// Pages use the excerpt as the hero lede.
	add_post_type_support( 'page', 'excerpt' );

	register_nav_menus( array(
		'primary' => __( 'Main navigation', 'taum' ),
	) );

	// Hero photos are cropped 4:3 on inner pages; keep a generous source.
	set_post_thumbnail_size( 1600, 1200, false );
	add_image_size( 'taum-hero', 1600, 1200, false );
	add_image_size( 'taum-card', 1100, 733, true );
} );

/**
 * Front-end assets. The stylesheet carries the whole design; the version
 * string is the theme version so browsers refetch on every release.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'taum-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,640;9..144,700&family=Nunito+Sans:wght@400;600;700;800;900&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'taum', TAUM_URI . '/assets/css/styles.css', array( 'taum-fonts' ), TAUM_VERSION );
	wp_enqueue_style( 'taum-wp', TAUM_URI . '/assets/css/wp.css', array( 'taum' ), TAUM_VERSION );

	wp_enqueue_script( 'taum-concierge', TAUM_URI . '/assets/js/concierge.js', array(), TAUM_VERSION, array( 'strategy' => 'defer' ) );

	// The concierge used to carry its own copy of the hours, the phone number
	// and the meal times, and they went stale the first time any of them
	// changed. It reads them from TAUM Info now, same as every page does.
	wp_add_inline_script(
		'taum-concierge',
		'window.TAUM_FACTS=' . wp_json_encode( array(
			'hours'      => taum_opt( 'hours' ),
			'phone'      => taum_opt( 'phone' ),
			'tel'        => taum_tel(),
			'mealMonday' => taum_opt( 'meal_monday' ),
			'mealThu'    => taum_opt( 'meal_thursday' ),
			'address'    => taum_opt( 'address1' ) . ', ' . taum_opt( 'address2' ),
			'office'     => taum_opt( 'email_office' ),
			'director'   => taum_opt( 'email_director' ),
		) ) . ';window.TAUM_KB=' . wp_json_encode( taum_concierge_data() ) . ';',
		'before'
	);

	if ( is_front_page() ) {
		wp_enqueue_script( 'taum-home', TAUM_URI . '/assets/js/home.js', array(), TAUM_VERSION, array( 'strategy' => 'defer' ) );
	}

	// Gallery photos and event flyers open full size. Loaded wherever a
	// gallery block might appear, since Abby can add one to any page, and
	// the script exits on its own when the page has nothing to enlarge.
	if ( ! is_front_page() ) {
		wp_enqueue_script( 'taum-lightbox', TAUM_URI . '/assets/js/lightbox.js', array(), TAUM_VERSION, array( 'strategy' => 'defer' ) );
	}
} );

/**
 * The block editor gets the design stylesheet too, so Abby sees cards and
 * callouts styled while she edits rather than a wall of unstyled text.
 */
add_action( 'enqueue_block_editor_assets', function () {
	wp_enqueue_style( 'taum-editor-fonts', 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Nunito+Sans:wght@400;700;800&display=swap', array(), null );
} );

/**
 * Keep the front end lean: no emoji script, no embed script, no jQuery
 * migrate, no global styles we do not use.
 */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
} );

/**
 * Exactly one highlighted tab in the bar, and at most one highlighted row in
 * the dropdown below it. Never two of either.
 *
 * WordPress marks every ancestor of the current page, so Food lit both "Food"
 * and "Programs" (Food appears in the Programs dropdown as well), and the
 * Community Center lit Programs and Get involved, since it sits under both.
 *
 * The rule for tabs: if the page has a tab of its own, that tab wins and no
 * ancestor is marked. Otherwise the first ancestor in menu order keeps the
 * highlight, so a sub-page still shows which section it belongs to.
 *
 * The rule for dropdown rows is in the second pass below.
 */
add_filter( 'wp_nav_menu_objects', function ( $items, $args ) {
	if ( empty( $args->theme_location ) || 'primary' !== $args->theme_location ) {
		return $items;
	}

	$ancestor_classes = array(
		'current-menu-ancestor',
		'current-menu-parent',
		'current-page-ancestor',
		'current_page_parent',
		'current_page_ancestor',
	);

	$top_level   = array();
	$has_own_tab = false;
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent !== 0 ) {
			continue;
		}
		$top_level[] = $item;
		if ( array_intersect( array( 'current-menu-item', 'current_page_item' ), (array) $item->classes ) ) {
			$has_own_tab = true;
		}
	}

	$kept = false;
	foreach ( $top_level as $item ) {
		$is_current = (bool) array_intersect( array( 'current-menu-item', 'current_page_item' ), (array) $item->classes );
		$is_ancestor = (bool) array_intersect( $ancestor_classes, (array) $item->classes );
		if ( ! $is_ancestor || $is_current ) {
			continue;
		}
		// Strip when the page has its own tab, or when an earlier ancestor already took it.
		if ( $has_own_tab || $kept ) {
			$item->classes = array_values( array_diff( (array) $item->classes, $ancestor_classes ) );
		} else {
			$kept = true;
		}
	}

	/*
	 * Second pass: the dropdown rows.
	 *
	 * A row whose link is only a fragment of the current page ("/#impact") is
	 * marked current by WordPress on every visit to that page, because the page
	 * part of the URL does match. That lit all six rows of the Home dropdown
	 * at once on the homepage, and both rows of Events on the News page. A
	 * fragment is not a location: nothing on the server knows which section the
	 * visitor is looking at, so no fragment row ever keeps the highlight. The
	 * tab above it already says where they are.
	 *
	 * Among rows that are real page links, the one sitting under the
	 * highlighted tab wins, because Community Center is listed under both
	 * Programs and Get involved and only one of those tabs is lit.
	 *
	 * Clearing ->current matters as much as clearing the classes: the walker
	 * reads that property, not the classes, when it writes aria-current, so
	 * leaving it set announces six current pages to a screen reader.
	 */
	$current_classes = array( 'current-menu-item', 'current_page_item' );
	$drop_highlight  = function ( $item ) use ( $current_classes, $ancestor_classes ) {
		$item->classes = array_values(
			array_diff( (array) $item->classes, $current_classes, $ancestor_classes )
		);
		$item->current = false;
	};

	$lit_tab = 0;
	foreach ( $items as $item ) {
		if ( 0 !== (int) $item->menu_item_parent ) {
			continue;
		}
		if ( array_intersect( array_merge( $current_classes, $ancestor_classes ), (array) $item->classes ) ) {
			$lit_tab = (int) $item->ID;
			break;
		}
	}

	$page_rows = array();
	foreach ( $items as $item ) {
		if ( 0 === (int) $item->menu_item_parent
			|| ! array_intersect( $current_classes, (array) $item->classes ) ) {
			continue;
		}
		if ( false !== strpos( (string) $item->url, '#' ) ) {
			$drop_highlight( $item );
			continue;
		}
		$page_rows[] = $item;
	}

	if ( count( $page_rows ) > 1 ) {
		$winner = $page_rows[0];
		foreach ( $page_rows as $item ) {
			if ( (int) $item->menu_item_parent === $lit_tab ) {
				$winner = $item;
				break;
			}
		}
		foreach ( $page_rows as $item ) {
			if ( $item !== $winner ) {
				$drop_highlight( $item );
			}
		}
	}

	return $items;
}, 10, 2 );

add_filter( 'body_class', function ( $classes ) {
	if ( is_page() ) {
		$classes[] = 'page-' . get_post_field( 'post_name', get_queried_object_id() );
	}
	return $classes;
} );

/**
 * Let editors see the Customizer "TAUM Info" panel, because that is where
 * meal times and phone numbers live and Abby must be able to change them.
 */
add_action( 'admin_menu', function () {
	if ( current_user_can( 'edit_pages' ) && ! current_user_can( 'edit_theme_options' ) ) {
		add_menu_page(
			__( 'Site Info', 'taum' ),
			__( 'Site Info', 'taum' ),
			'edit_pages',
			'customize.php?autofocus[panel]=taum_info',
			'',
			'dashicons-info',
			3
		);
	}
} );

add_filter( 'user_has_cap', function ( $allcaps, $caps, $args ) {
	// Editors may open the Customizer so they can reach TAUM Info. WordPress
	// maps 'customize' onto 'edit_theme_options', so grant that, but only for
	// this one check: a direct 'edit_theme_options' check (menus, theme
	// editor) still fails for them.
	if ( isset( $args[0] ) && 'customize' === $args[0] && ! empty( $allcaps['edit_pages'] ) ) {
		$allcaps['edit_theme_options'] = true;
	}
	return $allcaps;
}, 10, 3 );
