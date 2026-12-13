<?php
/**
 * A course category address showing its path, full screen, when no page holds
 * [ta3lim_path] for it. Same frame as the "Ta3lim: full screen" pages.
 *
 * Override: yourtheme/ta3lim/path-archive.php
 *
 * @package Ta3lim
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_term = get_queried_object();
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
	<div class="ta3lim-app__content">
		<?php echo \Ta3lim\Path::shortcode( array( 'category' => (int) $ta3lim_term->term_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in templates/path.php ?>
	</div>
</main>
<?php wp_footer(); ?>
</body>
</html>
