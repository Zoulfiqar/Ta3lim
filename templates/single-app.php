<?php
/**
 * A course, lesson, quiz or assignment in the full screen frame, when the site
 * turns it on (filter ta3lim_app_singles): no theme header, footer or page title.
 * The course shows its title in its own head; the steps show it above their content.
 *
 * Override: yourtheme/ta3lim/single-app.php
 *
 * @package Ta3lim
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="ta3lim-appbar">
	<a class="ta3lim-appbar__home" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php
		$ta3lim_logo = get_theme_mod( 'custom_logo' );
		if ( $ta3lim_logo ) {
			echo wp_get_attachment_image( $ta3lim_logo, 'thumbnail', false, array( 'class' => 'ta3lim-appbar__logo', 'alt' => '' ) );
		}
		?>
		<span class="ta3lim-appbar__name"><?php bloginfo( 'name' ); ?></span>
	</a>
	<?php
	/** This action is documented in templates/page-app.php */
	do_action( 'ta3lim_app_bar' );
	?>
</header>
<main class="ta3lim-app__main" id="main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<?php if ( 'ta3lim_course' !== get_post_type() && ! Ta3lim\Reel::active( get_the_ID() ) ) : // These two carry their own title. ?>
			<h1 class="ta3lim-app__title"><?php the_title(); ?></h1>
		<?php endif; ?>
		<div class="ta3lim-app__content"><?php the_content(); ?></div>
		<?php
	endwhile;
	?>
</main>
<?php wp_footer(); ?>
</body>
</html>
