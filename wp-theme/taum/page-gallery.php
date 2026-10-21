<?php
/**
 * Gallery. The page's own photo gallery, then the flyers.
 *
 * Three groups, in the order someone actually wants them: what is coming up,
 * the ones that are always true (the fridge, the furniture programme, the
 * wishlist), and then the archive. Nothing to maintain: a flyer moves itself
 * from "Coming up" to "Already happened" the day after its event.
 *
 * Abby, 20 October: the Flyers link used to land on a page with no flyers
 * section at all, because the section only ever listed past events and there
 * were none with a flyer attached yet.
 */
get_header();

while ( have_posts() ) : the_post();
	taum_page_hero();
	?>
	<section>
	 <div class="wrap page-body">
	  <?php the_content(); ?>
	 </div>
	</section>

	<?php
	$upcoming = taum_event_flyers( 'upcoming' );
	$standing = taum_standing_flyers();
	$past     = taum_event_flyers( 'past' );
	if ( $upcoming || $standing || $past ) :
		?>
	<section class="section-tint" id="flyers">
	 <div class="wrap">
	  <h2><?php esc_html_e( 'Flyers', 'taum' ); ?></h2>
	  <p style="max-width:56ch;color:var(--indigo-soft);margin-top:10px;"><?php esc_html_e( 'Print one, pin one up, pass one on. Every flyer here downloads full size.', 'taum' ); ?></p>
	  <?php
		taum_flyer_group( __( 'Coming up', 'taum' ), $upcoming );
		taum_flyer_group( __( 'Always on', 'taum' ), $standing, false );
		taum_flyer_group( __( 'Already happened', 'taum' ), $past );
		?>
	 </div>
	</section>
	<?php endif; ?>
	<?php
endwhile;
get_footer();
