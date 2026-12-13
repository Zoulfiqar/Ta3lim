<?php
/**
 * Questions and answers of a course or a step.
 *
 * Override: yourtheme/ta3lim/discussion.php
 *
 * @package Ta3lim
 * @var array $args post_id.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_post_id = (int) $args['post_id'];
if ( ! Ta3lim\Discussions::can_use( get_current_user_id(), $ta3lim_post_id ) ) {
	return;
}
$ta3lim_thread = Ta3lim\Discussions::thread( $ta3lim_post_id );
$ta3lim_course = Ta3lim\Discussions::course_of( $ta3lim_post_id );
$ta3lim_teach  = ta3lim_course_instructors( $ta3lim_course );

$ta3lim_message = static function ( $comment ) use ( $ta3lim_teach ) {
	$author = (int) $comment->user_id;
	?>
	<div class="ta3lim-message">
		<?php echo get_avatar( $author, 36 ); ?>
		<div>
			<p class="ta3lim-message__head">
				<strong><?php echo esc_html( $comment->comment_author ); ?></strong>
				<?php if ( in_array( $author, $ta3lim_teach, true ) ) : ?>
					<span class="ta3lim-tag"><?php esc_html_e( 'Instructor', 'ta3lim' ); ?></span>
				<?php endif; ?>
				<span class="ta3lim-muted"><?php echo esc_html( ta3lim_date( $comment->comment_date_gmt ) ); ?></span>
			</p>
			<div class="ta3lim-message__text"><?php echo wp_kses_post( wpautop( esc_html( $comment->comment_content ) ) ); ?></div>
		</div>
	</div>
	<?php
};
?>
<section class="ta3lim-discussion" id="ta3lim-discussion">
	<h2><?php esc_html_e( 'Questions and answers', 'ta3lim' ); ?></h2>
	<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" class="ta3lim-form">
		<?php echo ta3lim_form_fields( 'ta3lim_discussion' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="post_id" value="<?php echo (int) $ta3lim_post_id; ?>">
		<label for="ta3lim-ask"><?php esc_html_e( 'Ask a question', 'ta3lim' ); ?></label>
		<textarea id="ta3lim-ask" class="ta3lim-input" name="message" rows="3" maxlength="5000" required></textarea>
		<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Send', 'ta3lim' ); ?></button>
	</form>

	<?php if ( ! $ta3lim_thread ) : ?>
		<p class="ta3lim-muted"><?php esc_html_e( 'No questions yet. Be the first to ask.', 'ta3lim' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $ta3lim_thread as $ta3lim_q ) : ?>
		<article class="ta3lim-question" id="ta3lim-q-<?php echo (int) $ta3lim_q['question']->comment_ID; ?>">
			<?php $ta3lim_message( $ta3lim_q['question'] ); ?>
			<?php if ( $ta3lim_q['answers'] ) : ?>
				<div class="ta3lim-question__answers">
					<?php array_map( $ta3lim_message, $ta3lim_q['answers'] ); ?>
				</div>
			<?php endif; ?>
			<details class="ta3lim-question__reply">
				<summary><?php esc_html_e( 'Reply', 'ta3lim' ); ?></summary>
				<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" class="ta3lim-form">
					<?php echo ta3lim_form_fields( 'ta3lim_discussion' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="post_id" value="<?php echo (int) $ta3lim_post_id; ?>">
					<input type="hidden" name="parent" value="<?php echo (int) $ta3lim_q['question']->comment_ID; ?>">
					<label class="screen-reader-text" for="ta3lim-reply-<?php echo (int) $ta3lim_q['question']->comment_ID; ?>"><?php esc_html_e( 'Your answer', 'ta3lim' ); ?></label>
					<textarea id="ta3lim-reply-<?php echo (int) $ta3lim_q['question']->comment_ID; ?>" class="ta3lim-input" name="message" rows="2" maxlength="5000" required></textarea>
					<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Send', 'ta3lim' ); ?></button>
				</form>
			</details>
		</article>
	<?php endforeach; ?>
</section>
