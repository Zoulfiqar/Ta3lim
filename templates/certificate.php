<?php
/**
 * Printable certificate (a full page, outside the theme).
 *
 * Its look comes from Ta3lim > Certificate.
 *
 * Override: yourtheme/ta3lim/certificate.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Certificate_Design::build(): design, texts, student,
 *                  course, date, duration, instructor, code, url, org, signer,
 *                  signer_title, font, name_font, background, logo, signature,
 *                  color, cert, and preview in the editor.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_d        = $args['design'];
$ta3lim_portrait = 'portrait' === $ta3lim_d['orientation'];
$ta3lim_w        = $ta3lim_portrait ? '210mm' : '297mm';
$ta3lim_h        = $ta3lim_portrait ? '297mm' : '210mm';
$ta3lim_preview  = ! empty( $args['preview'] );

/**
 * A font stack for the <style> element. esc_html() would turn its quotes into
 * entities, which CSS does not read; only the stacks of
 * Certificate_Design::fonts() are let through (a theme override cannot inject).
 *
 * @param string $stack Stack.
 * @return string
 */
$ta3lim_css_font = static function ( $stack ) {
	$known = wp_list_pluck( Ta3lim\Certificate_Design::fonts(), 1 );
	return in_array( $stack, $known, true ) ? $stack : 'serif';
};

/**
 * A text of the design, with its line breaks.
 *
 * @param string $text Text.
 */
$ta3lim_lines = static function ( $text ) {
	echo nl2br( esc_html( $text ) );
};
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
		@page { size: A4 <?php echo $ta3lim_portrait ? 'portrait' : 'landscape'; ?>; margin: 0; }
		* { box-sizing: border-box; }
		:root { --accent: <?php echo esc_html( $ta3lim_d['accent'] ); ?>; --ink: <?php echo esc_html( $ta3lim_d['ink'] ); ?>; --paper: <?php echo esc_html( $ta3lim_d['paper'] ); ?>; }
		body { margin: 0; background: #e8e6e1; font-family: <?php echo $ta3lim_css_font( $args['font'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a stack from Certificate_Design::fonts(). ?>; color: var(--ink); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
		.toolbar { display: flex; gap: 12px; justify-content: center; padding: 16px; font-family: system-ui, sans-serif; }
		.toolbar button, .toolbar a { font: inherit; padding: 10px 18px; border-radius: 8px; border: 0; background: var(--accent); color: #fff; cursor: pointer; text-decoration: none; }
		.toolbar a { background: #fff; color: #1f2328; }
		.sheet { position: relative; width: <?php echo esc_html( $ta3lim_w ); ?>; height: <?php echo esc_html( $ta3lim_h ); ?>; margin: 0 auto 32px; background: var(--paper); box-shadow: 0 10px 40px rgba(0,0,0,.15); overflow: hidden; }
		.bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
		.frame { position: absolute; inset: 12mm; display: flex; flex-direction: column; justify-content: center; padding: 14mm 22mm 34mm; }
		.logo { max-height: 22mm; max-width: 60mm; object-fit: contain; }
		.org { letter-spacing: .25em; text-transform: uppercase; font-size: 13px; opacity: .75; }
		h1 { font-size: 44px; font-weight: normal; margin: 8mm 0 4mm; letter-spacing: .03em; line-height: 1.15; }
		.lead { font-size: 17px; opacity: .8; margin: 0; line-height: 1.5; }
		.name { font-family: <?php echo $ta3lim_css_font( $args['name_font'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a stack from Certificate_Design::fonts(). ?>; font-size: 42px; margin: 5mm 0; color: var(--accent); line-height: 1.2; }
		.course { font-size: 24px; margin: 2mm 0 3mm; font-weight: bold; }
		.foot { position: absolute; bottom: 12mm; left: 22mm; right: 22mm; display: flex; justify-content: space-between; align-items: flex-end; gap: 10mm; font-size: 13px; }
		.sign { min-width: 60mm; }
		.sign img { display: block; max-height: 18mm; max-width: 60mm; object-fit: contain; margin-bottom: 1mm; }
		.sign__line { border-top: 1px solid currentColor; padding-top: 6px; opacity: .85; }
		.code { font-family: ui-monospace, monospace; font-size: 11px; text-align: right; opacity: .75; word-break: break-all; }
		/* Classic: double frame, centered. */
		.is-classic .frame { align-items: center; text-align: center; }
		.is-classic.has-frame .frame { border: 2px solid var(--accent); outline: 1px solid var(--accent); outline-offset: -8px; }
		/* Modern: a colored band on the left, aligned left. */
		.is-modern .band { position: absolute; top: 0; bottom: 0; left: 0; width: 18mm; background: var(--accent); }
		.is-modern .frame { left: 30mm; align-items: flex-start; text-align: left; }
		.is-modern.has-frame .frame { border-bottom: 3px solid var(--accent); }
		.is-modern .foot { left: 52mm; right: 34mm; }
		/* The frame has its line 12mm from the edge: signature and code stay above it. */
		.has-frame .foot { bottom: 18mm; }
		.has-frame .frame { padding-bottom: 42mm; }
		.is-modern h1 { font-size: 50px; font-weight: bold; }
		/* Simple: no frame, a thin line. */
		.is-simple .frame { align-items: center; text-align: center; }
		.is-simple h1 { font-size: 38px; }
		.is-simple h1::after { content: ""; display: block; width: 40mm; height: 2px; margin: 5mm auto 0; background: var(--accent); }
		.is-simple.has-frame .frame { border: 1px solid var(--accent); }
		.portrait h1 { font-size: 38px; }
		.portrait .frame { padding: 20mm 16mm 40mm; }
		@media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; box-shadow: none; } }
		@media screen and (max-width: 1150px) { .sheet { zoom: <?php echo $ta3lim_portrait ? '.8' : '.6'; ?>; } }
		@media screen and (max-width: 700px) { .sheet { zoom: <?php echo $ta3lim_portrait ? '.45' : '.32'; ?>; } }
		<?php if ( $ta3lim_preview ) : ?>
		body { background: #f0f0f1; }
		.sheet { margin: 0 auto; zoom: 1 !important; transform-origin: top left; }
		<?php endif; ?>
	</style>
</head>
<body>
	<?php if ( ! $ta3lim_preview ) : ?>
		<div class="toolbar">
			<button type="button" onclick="window.print()"><?php esc_html_e( 'Print or save as PDF', 'ta3lim' ); ?></button>
			<a href="<?php echo esc_url( ta3lim_dashboard_url( 'certificates' ) ); ?>"><?php esc_html_e( 'Back to my certificates', 'ta3lim' ); ?></a>
		</div>
	<?php endif; ?>
	<main class="sheet is-<?php echo esc_attr( $ta3lim_d['layout'] ); ?><?php echo $ta3lim_d['frame'] ? ' has-frame' : ''; ?><?php echo $ta3lim_portrait ? ' portrait' : ''; ?>">
		<?php if ( $args['background'] ) : ?>
			<img class="bg" src="<?php echo esc_url( $args['background'] ); ?>" alt="">
		<?php endif; ?>
		<?php if ( 'modern' === $ta3lim_d['layout'] ) : ?>
			<div class="band"></div>
		<?php endif; ?>
		<div class="frame">
			<?php if ( $args['logo'] ) : ?>
				<img class="logo" src="<?php echo esc_url( $args['logo'] ); ?>" alt="<?php echo esc_attr( $args['org'] ); ?>">
			<?php endif; ?>
			<div class="org"><?php echo esc_html( $args['org'] ); ?></div>
			<h1><?php echo esc_html( $args['texts']['title'] ); ?></h1>
			<p class="lead"><?php $ta3lim_lines( $args['texts']['intro'] ); ?></p>
			<p class="name"><?php echo esc_html( $args['student'] ); ?></p>
			<p class="lead"><?php $ta3lim_lines( $args['texts']['body'] ); ?></p>
			<p class="course"><?php echo esc_html( $args['course'] ); ?></p>
			<?php if ( $args['duration'] ) : ?>
				<p class="lead">
					<?php
					/* translators: %s: duration */
					echo esc_html( sprintf( __( 'Duration: %s', 'ta3lim' ), $args['duration'] ) );
					?>
				</p>
			<?php endif; ?>
			<?php if ( '' !== $args['texts']['footer'] ) : ?>
				<p class="lead"><?php $ta3lim_lines( $args['texts']['footer'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="foot">
			<div class="sign">
				<?php if ( $args['signature'] ) : ?>
					<img src="<?php echo esc_url( $args['signature'] ); ?>" alt="">
				<?php endif; ?>
				<div class="sign__line">
					<?php echo esc_html( $args['signer'] ); ?>
					<?php if ( '' !== $args['signer_title'] ) : ?>
						<br><?php echo esc_html( $args['signer_title'] ); ?>
					<?php endif; ?>
					<br><?php echo esc_html( $args['date'] ); ?>
				</div>
			</div>
			<div class="code">
				<?php
				/* translators: %s: certificate code */
				echo esc_html( sprintf( __( 'Certificate %s', 'ta3lim' ), $args['code'] ) );
				?>
				<br><?php echo esc_html( $args['url'] ); ?>
			</div>
		</div>
	</main>
</body>
</html>
