<?php
/**
 * Frame of a quiz being taken: the questions, and nothing that leads elsewhere.
 * What themes and plugins add to the page is hidden by the class ta3lim-in-quiz.
 *
 * Override: yourtheme/ta3lim/quiz-app.php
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
	<span class="ta3lim-appbar__home"><span class="ta3lim-appbar__name"><?php bloginfo( 'name' ); ?></span></span>
	<button type="button" class="ta3lim-appbar__quit" data-ta3lim-quit hidden><?php esc_html_e( 'Leave the quiz', 'ta3lim' ); ?></button>
</header>
<main class="ta3lim-app__main" id="main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<h1 class="ta3lim-app__title"><?php the_title(); ?></h1>
		<div class="ta3lim-app__content"><?php the_content(); ?></div>
		<?php
	endwhile;
	?>
</main>
<?php wp_footer(); ?>
</body>
</html>
