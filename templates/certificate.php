<?php
/**
 * Printable certificate (a full page, outside the theme).
 *
 * Override: yourtheme/ta3lim/certificate.php
 *
 * @package Ta3lim
 * @var array $args cert, student, course, instructor, org, signer, color, url, duration.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_cert = $args['cert'];
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title>
		<?php
		/* translators: 1: student, 2: course */
		echo esc_html( sprintf( __( 'Certificate: %1$s, %2$s', 'ta3lim' ), $args['student'], $args['course'] ) );
		?>
	</title>
	<style>
		@page { size: A4 landscape; margin: 0; }
		* { box-sizing: border-box; }
		body { margin: 0; background: #e8e6e1; font-family: Georgia, "Times New Roman", serif; color: #1f2328; }
		.toolbar { display: flex; gap: 12px; justify-content: center; padding: 16px; font-family: system-ui, sans-serif; }
		.toolbar button, .toolbar a { font: inherit; padding: 10px 18px; border-radius: 8px; border: 0; background: <?php echo esc_html( $args['color'] ); ?>; color: #fff; cursor: pointer; text-decoration: none; }
		.toolbar a { background: #fff; color: #1f2328; }
		.sheet { width: 297mm; height: 210mm; margin: 0 auto 32px; background: #fffdf8; padding: 14mm; box-shadow: 0 10px 40px rgba(0,0,0,.15); }
		.frame { height: 100%; border: 2px solid <?php echo esc_html( $args['color'] ); ?>; outline: 1px solid <?php echo esc_html( $args['color'] ); ?>; outline-offset: -8px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 16mm 24mm; position: relative; }
		.org { letter-spacing: .3em; text-transform: uppercase; font-size: 13px; color: #555; }
		h1 { font-size: 46px; font-weight: normal; margin: 10mm 0 4mm; letter-spacing: .04em; }
		.lead { font-size: 17px; color: #555; margin: 0; }
		.name { font-size: 40px; margin: 6mm 0; font-style: italic; color: <?php echo esc_html( $args['color'] ); ?>; }
		.course { font-size: 24px; margin: 2mm 0 0; }
		.foot { position: absolute; bottom: 14mm; left: 24mm; right: 24mm; display: flex; justify-content: space-between; align-items: flex-end; font-size: 13px; color: #555; }
		.sign { border-top: 1px solid #999; padding-top: 6px; min-width: 60mm; }
		.code { font-family: ui-monospace, monospace; font-size: 11px; text-align: right; }
		@media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; box-shadow: none; } }
		@media screen and (max-width: 1150px) { .sheet { zoom: .6; } }
		@media screen and (max-width: 700px) { .sheet { zoom: .32; } }
	</style>
</head>
<body>
	<div class="toolbar">
		<button type="button" onclick="window.print()"><?php esc_html_e( 'Print or save as PDF', 'ta3lim' ); ?></button>
		<a href="<?php echo esc_url( ta3lim_dashboard_url( 'certificates' ) ); ?>"><?php esc_html_e( 'Back to my certificates', 'ta3lim' ); ?></a>
	</div>
	<main class="sheet">
		<div class="frame">
			<div class="org"><?php echo esc_html( $args['org'] ); ?></div>
			<h1><?php esc_html_e( 'Certificate of completion', 'ta3lim' ); ?></h1>
			<p class="lead"><?php esc_html_e( 'This certifies that', 'ta3lim' ); ?></p>
			<p class="name"><?php echo esc_html( $args['student'] ); ?></p>
			<p class="lead"><?php esc_html_e( 'has successfully completed the course', 'ta3lim' ); ?></p>
			<p class="course"><strong><?php echo esc_html( $args['course'] ); ?></strong></p>
			<?php if ( $args['duration'] ) : ?>
				<p class="lead">
					<?php
					/* translators: %s: duration */
					echo esc_html( sprintf( __( 'Duration: %s', 'ta3lim' ), $args['duration'] ) );
					?>
				</p>
			<?php endif; ?>
			<div class="foot">
				<div class="sign">
					<?php echo esc_html( $args['signer'] ? $args['signer'] : $args['instructor'] ); ?><br>
					<?php echo esc_html( ta3lim_date( $ta3lim_cert->issued_at ) ); ?>
				</div>
				<div class="code">
					<?php
					/* translators: %s: certificate code */
					echo esc_html( sprintf( __( 'Certificate %s', 'ta3lim' ), $ta3lim_cert->code ) );
					?>
					<br><?php echo esc_html( $args['url'] ); ?>
				</div>
			</div>
		</div>
	</main>
</body>
</html>
