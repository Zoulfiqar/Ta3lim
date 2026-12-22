<?php
/**
 * Printable copy of a quiz attempt (a full page, outside the theme).
 *
 * Override: yourtheme/ta3lim/quiz-copy.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Quiz_Copy::data().
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_color  = sanitize_hex_color( ta3lim_option( 'brand_color' ) );
$ta3lim_states = array(
	'passed'  => __( 'Passed', 'ta3lim' ),
	'failed'  => __( 'Not passed', 'ta3lim' ),
	'pending' => __( 'To grade', 'ta3lim' ),
);

/**
 * Points without useless decimals.
 *
 * @param float $n Number.
 * @return string
 */
$ta3lim_number = static function ( $n ) {
	return number_format_i18n( $n, floor( $n ) == $n ? 0 : 1 ); // phpcs:ignore Universal.Operators.StrictComparisons
};
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $args['student'] . ' - ' . $args['quiz'] ); ?></title>
	<style>
		@page { size: A4 portrait; margin: 14mm; }
		* { box-sizing: border-box; }
		:root { --accent: <?php echo esc_html( $ta3lim_color ? $ta3lim_color : '#2547B5' ); ?>; --mark: #8a6a00; --ink: #1f2328; --soft: #f4f4f2; --line: #d9d7d0; --font: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; --title: var(--font); }
		body { margin: 0; background: #e8e6e1; color: var(--ink); font: 15px/1.5 var(--font); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
		.toolbar { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; justify-content: center; padding: 16px; }
		.toolbar button { min-height: 48px; padding: 0 24px; border: 0; border-radius: 999px; background: var(--accent); color: #fff; font: 700 16px var(--font); cursor: pointer; }
		.toolbar button:focus-visible { outline: 3px solid var(--ink); outline-offset: 2px; }
		.toolbar p { margin: 0; font-size: 13px; }
		.sheet { max-width: 210mm; margin: 0 auto 32px; padding: clamp(18px, 5vw, 14mm); background: #fff; }
		header { padding-bottom: 16px; border-bottom: 3px solid var(--accent); }
		.school { margin: 0; font-size: 13px; }
		h1 { margin: 4px 0 2px; font: 700 24px/1.2 var(--title); color: var(--accent); overflow-wrap: anywhere; }
		.quiz { margin: 0; font-size: 16px; font-weight: 600; }
		.facts { display: flex; flex-wrap: wrap; gap: 4px 28px; margin: 14px 0 0; }
		.facts div { display: grid; }
		.facts dt { font-size: 12px; }
		.facts dd { margin: 0; font-weight: 700; }
		.flag { margin: 14px 0 0; padding: 8px 12px; border-left: 4px solid var(--mark); background: #fbf6e6; }
		ol.questions { list-style: none; margin: 0; padding: 0; counter-reset: q; }
		.questions > li { counter-increment: q; padding: 16px 0; border-bottom: 1px solid var(--line); break-inside: avoid; }
		.top { display: flex; justify-content: space-between; gap: 16px; font-weight: 700; }
		.top > div { flex: 1; min-width: 0; }
		.top > div::before { content: counter(q) ". "; float: left; margin-inline-end: .35em; }
		.top p { margin: 0; }
		.top img, .questions img { max-width: 100%; height: auto; }
		.points { flex: none; text-align: right; color: var(--accent); }
		.points small { display: block; font-size: 12px; }
		.is-wrong .points, .is-open .points { color: var(--mark); }
		.choices { list-style: none; margin: 10px 0 0; padding: 0; display: grid; gap: 4px; }
		.choices li { display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 10px; padding: 6px 10px; border: 1px solid var(--line); border-radius: 8px; }
		.choices .is-picked { border: 2px solid var(--ink); font-weight: 600; }
		.choices small { font-size: 12px; font-weight: 700; }
		.choices .right { color: var(--accent); }
		.box { margin: 10px 0 0; }
		.box strong { display: block; font-size: 12px; }
		.box p { margin: 2px 0 0; padding: 8px 10px; border-radius: 8px; background: var(--soft); white-space: pre-line; overflow-wrap: anywhere; }
		@media print { body { background: #fff; } .toolbar { display: none; } .sheet { max-width: none; margin: 0; padding: 0; } }
	</style>
	<?php
	/**
	 * End of the head of a printable copy, for the colours and fonts of a site.
	 */
	do_action( 'ta3lim_quiz_copy_head' );
	?>
</head>
<body>
	<div class="toolbar">
		<button type="button" onclick="window.print()"><?php esc_html_e( 'Save as PDF or print', 'ta3lim' ); ?></button>
		<p><?php esc_html_e( 'In the window that opens, choose “Save as PDF”.', 'ta3lim' ); ?></p>
	</div>
	<main class="sheet">
		<header>
			<p class="school"><?php bloginfo( 'name' ); ?></p>
			<h1 dir="auto"><?php echo esc_html( $args['student'] ); ?></h1>
			<p class="quiz" dir="auto"><?php echo esc_html( $args['course'] ? $args['course'] . ' : ' . $args['quiz'] : $args['quiz'] ); ?></p>
			<dl class="facts">
				<div><dt><?php esc_html_e( 'Handed in on', 'ta3lim' ); ?></dt><dd><?php echo esc_html( $args['date'] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Time spent', 'ta3lim' ); ?></dt><dd><?php echo esc_html( Ta3lim\Activity::words( $args['seconds'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Score', 'ta3lim' ); ?></dt><dd><?php echo esc_html( $ta3lim_number( $args['score'] ) . ' / ' . $ta3lim_number( $args['max'] ) . ' (' . $args['percent'] . ' %)' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Result', 'ta3lim' ); ?></dt><dd><?php echo esc_html( isset( $ta3lim_states[ $args['status'] ] ) ? $ta3lim_states[ $args['status'] ] : '' ); ?></dd></div>
			</dl>
			<?php if ( $args['left'] ) : ?>
				<p class="flag"><?php esc_html_e( 'The student left the quiz before the end: the answers given until then were handed in.', 'ta3lim' ); ?></p>
			<?php elseif ( $args['timed_out'] ) : ?>
				<p class="flag"><?php esc_html_e( 'The time ran out: the answers given until then were handed in.', 'ta3lim' ); ?></p>
			<?php endif; ?>
		</header>
		<ol class="questions">
			<?php foreach ( $args['questions'] as $ta3lim_q ) : ?>
				<li class="<?php echo null === $ta3lim_q['correct'] ? 'is-open' : ( $ta3lim_q['correct'] ? 'is-right' : 'is-wrong' ); ?>">
					<div class="top">
						<div dir="auto"><?php echo wp_kses_post( wpautop( $ta3lim_q['text'] ) ); ?></div>
						<span class="points">
							<?php echo esc_html( $ta3lim_number( $ta3lim_q['points'] ) . ' / ' . $ta3lim_number( $ta3lim_q['max'] ) ); ?>
							<small><?php echo esc_html( null === $ta3lim_q['correct'] ? __( 'To grade', 'ta3lim' ) : ( $ta3lim_q['correct'] ? __( 'Right', 'ta3lim' ) : ( $ta3lim_q['points'] > 0 ? __( 'Partly right', 'ta3lim' ) : ( $ta3lim_q['given'] ? __( 'Wrong', 'ta3lim' ) : __( 'No answer', 'ta3lim' ) ) ) ) ); ?></small>
						</span>
					</div>
					<?php if ( $ta3lim_q['choices'] ) : ?>
						<ul class="choices">
							<?php foreach ( $ta3lim_q['choices'] as $ta3lim_c ) : ?>
								<li class="<?php echo $ta3lim_c['picked'] ? 'is-picked' : ''; ?>">
									<span dir="auto"><?php echo esc_html( $ta3lim_c['text'] ); ?></span>
									<?php if ( $ta3lim_c['picked'] ) : ?>
										<small><?php esc_html_e( 'Answer given', 'ta3lim' ); ?></small>
									<?php endif; ?>
									<?php if ( $ta3lim_c['right'] ) : ?>
										<small class="right"><?php esc_html_e( 'Right answer', 'ta3lim' ); ?></small>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<div class="box">
							<strong><?php esc_html_e( 'Answer given', 'ta3lim' ); ?></strong>
							<p dir="auto"><?php echo esc_html( $ta3lim_q['given'] ? implode( "\n", $ta3lim_q['given'] ) : __( 'No answer', 'ta3lim' ) ); ?></p>
						</div>
						<?php if ( ! $ta3lim_q['correct'] && $ta3lim_q['right'] ) : ?>
							<div class="box">
								<strong><?php esc_html_e( 'Right answer', 'ta3lim' ); ?></strong>
								<p dir="auto"><?php echo esc_html( implode( "\n", $ta3lim_q['right'] ) ); ?></p>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</main>
</body>
</html>
