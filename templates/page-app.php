<?php
/**
 * Page template "Ta3lim: full screen": the page under a slim bar, without the
 * theme's header and footer.
 *
 * Override: yourtheme/ta3lim/page-app.php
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
	/**
	 * Room for more in the bar of the full screen pages (a streak, an account link…).
	 */
	do_action( 'ta3lim_app_bar' );
	?>
</header>
<main class="ta3lim-app__main" id="main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<?php if ( ! has_shortcode( get_the_content(), 'ta3lim_path' ) ) : // A path shows its own title. ?>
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
