<?php
/**
 * [taum key] prints a site fact from the TAUM Info panel, so page copy like
 * "Meals are served [taum meal_monday]" stays correct when the time changes.
 *
 * [taum tel ext="204"] prints a tap-to-call link with the extension.
 * [taum year] prints the current year.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Excerpts carry shortcodes too: they become the hero intro on every page and
 * the tile descriptions on the homepage. Without this, a [taum phone] in an
 * excerpt prints literally. Runs after wp_trim_excerpt.
 */
add_filter( 'get_the_excerpt', 'do_shortcode', 11 );

add_shortcode( 'taum', function ( $atts ) {
	$atts = shortcode_atts( array( 0 => '', 'ext' => '', 'label' => '' ), $atts );
	$key  = $atts[0];

	if ( 'year' === $key ) {
		return wp_date( 'Y' );
	}
	if ( 'tel' === $key ) {
		$label = $atts['label'] ? $atts['label'] : taum_opt( 'phone' ) . ( $atts['ext'] ? ' ext. ' . $atts['ext'] : '' );
		return '<a href="' . esc_attr( taum_tel( $atts['ext'] ) ) . '">' . esc_html( $label ) . '</a>';
	}
	// A "_raw" suffix returns the bare value, for use inside an attribute such as
	// a mailto: href, where the linked version would nest a tag inside a tag.
	if ( substr( $key, -4 ) === '_raw' ) {
		return esc_attr( taum_opt( substr( $key, 0, -4 ) ) );
	}
	if ( 'email_office' === $key || 'email_director' === $key ) {
		$e = taum_opt( $key );
		return '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>';
	}
	return esc_html( taum_opt( $key ) );
} );

/**
 * [taum_volunteer_form] embeds the Little Green Light volunteer sign-up.
 *
 * Abby sent the embed code on 13 October. It lives here rather than in the
 * page body for two reasons: WordPress strips script tags from content saved
 * by anyone without unfiltered_html, which is every editor account on this
 * site, and keeping it in the theme means a stray keystroke in the editor
 * cannot break the form.
 *
 * The script URL is the form URL with .js on the end, which is how LGL builds
 * them, so the "Volunteer form" field in TAUM Info drives both the embed and
 * the fallback link and there is no second copy to keep in step.
 *
 * It loads only on pages that use the shortcode, not site-wide.
 */
add_shortcode( 'taum_volunteer_form', function () {
	$url = taum_opt( 'url_volunteer' );
	if ( ! $url ) {
		return '';
	}

	ob_start();
	?>
	<div class="lgl-form" id="volunteer-form">
	 <script type="text/javascript" src="<?php echo esc_url( $url . '.js' ); ?>"></script>
	 <noscript>
	  <p><?php
		  printf(
			  /* translators: %s: link to the volunteer form */
			  esc_html__( 'The sign-up form needs JavaScript. %s, or call the office and we will take your details over the phone.', 'taum' ),
			  '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Open the form in a new page', 'taum' ) . '</a>'
		  );
		  ?></p>
	 </noscript>
	</div>
	<?php
	return ob_get_clean();
} );

/**
 * [taum_flyer name="flyer-fill-the-free-food-fridge"] drops a program flyer
 * into a page, with a download link under it.
 *
 * Abby, 16 October: people should be able to take a copy of a flyer off the
 * website. It takes a name or an id rather than a pasted URL so the markup
 * survives the move to taum.org, and so Abby can swap this year's flyer for
 * next year's by replacing the image in the media library.
 */
add_shortcode( 'taum_flyer', function ( $atts ) {
	$atts = shortcode_atts( array( 'name' => '', 'id' => 0, 'label' => '' ), $atts );

	$id = (int) $atts['id'];
	if ( ! $id && $atts['name'] ) {
		$found = get_posts( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'name'           => sanitize_title( $atts['name'] ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		) );
		$id = $found ? (int) $found[0] : 0;
	}
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return '';
	}

	$title = $atts['label'] ? $atts['label'] : get_the_title( $id );
	$file  = wp_get_attachment_url( $id );

	ob_start();
	?>
	<figure class="page-flyer">
	 <?php echo wp_get_attachment_image( $id, 'medium_large', false, array( 'alt' => sprintf( esc_attr__( 'Flyer: %s', 'taum' ), $title ) ) ); ?>
	 <figcaption>
	  <?php echo esc_html( $title ); ?>
	  <a class="flyer-dl" href="<?php echo esc_url( $file ); ?>" download>
	   <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 4v10m0 0 4-4m-4 4-4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 18h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
	   <?php esc_html_e( 'Download', 'taum' ); ?><span class="screen-reader-text"> <?php echo esc_html( $title ); ?></span>
	  </a>
	 </figcaption>
	</figure>
	<?php
	return ob_get_clean();
} );

/**
 * [taum_headshot name="abby-norton-levering" initials="AN"] is a staff photo
 * slot on the About page.
 *
 * Abby is collecting headshots and does not have them yet, so until a photo
 * exists this draws the initials disc the page has always had. The moment she
 * uploads a picture named after the person, it appears, with no HTML to edit
 * and nothing for us to deploy: WordPress makes the attachment slug out of the
 * filename, so abby-norton-levering.jpg is all it takes. The title is checked
 * too, in case she renames it in the media library rather than before upload.
 */
add_shortcode( 'taum_headshot', function ( $atts ) {
	$atts = shortcode_atts( array( 'name' => '', 'initials' => '', 'alt' => '' ), $atts );
	$slug = sanitize_title( $atts['name'] );

	$found = $slug ? get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image',
		'name'           => $slug,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) ) : array();

	if ( ! $found && $slug ) {
		$found = get_posts( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'title'          => str_replace( '-', ' ', $slug ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		) );
	}

	if ( $found ) {
		$alt = $atts['alt'] ? $atts['alt'] : ucwords( str_replace( '-', ' ', $slug ) );
		return '<div class="avatar has-photo">'
			. wp_get_attachment_image( (int) $found[0], 'thumbnail', false, array( 'alt' => $alt, 'loading' => 'lazy' ) )
			. '</div>';
	}

	return '<div class="avatar">' . esc_html( $atts['initials'] ) . '</div>';
} );
