<?php
/**
 * Frame of the student records: the page under the slim bar of the full screen
 * pages, without the theme's header and footer.
 *
 * Override: yourtheme/ta3lim/students-app.php
 *
 * @package Ta3lim
 * @var string $ta3lim_html The list or the record.
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : // A block theme only writes it in its own templates. ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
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
	<?php do_action( 'ta3lim_app_bar' ); ?>
</header>
<main class="ta3lim-app__main" id="main">
	<?php echo $ta3lim_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by our templates, escaped there. ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
