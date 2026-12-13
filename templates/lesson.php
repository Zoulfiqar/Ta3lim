<?php
/**
 * Lesson page.
 *
 * Override: yourtheme/ta3lim/lesson.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Frontend::lesson().
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_lesson    = $args['lesson'];
$ta3lim_course_id = (int) $args['course_id'];

if ( ! $ta3lim_course_id ) {
	echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

echo ta3lim_template( 'learning-start', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! $args['access'] || $args['locked'] ) {
	echo ta3lim_template( 'learning-end', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$ta3lim_video = get_post_meta( $ta3lim_lesson->ID, '_ta3lim_video', true );
if ( $ta3lim_video ) {
	echo ta3lim_video_html( $ta3lim_video ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
?>
<div class="ta3lim-lesson__content"><?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the post content. ?></div>

<?php
$ta3lim_files = array_filter( array_map( 'absint', (array) get_post_meta( $ta3lim_lesson->ID, '_ta3lim_files', true ) ) );
if ( $ta3lim_files ) :
	?>
	<section class="ta3lim-box ta3lim-attachments">
		<h2><?php esc_html_e( 'Files', 'ta3lim' ); ?></h2>
		<ul class="ta3lim-files">
			<?php foreach ( $ta3lim_files as $ta3lim_file ) : ?>
				<?php $ta3lim_url = wp_get_attachment_url( $ta3lim_file ); ?>
				<?php if ( $ta3lim_url ) : ?>
					<li>
						<a href="<?php echo esc_url( $ta3lim_url ); ?>" download><?php echo esc_html( get_the_title( $ta3lim_file ) ); ?></a>
						<span class="ta3lim-muted"><?php echo esc_html( size_format( (int) @filesize( (string) get_attached_file( $ta3lim_file ) ) ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors ?></span>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<div class="ta3lim-lesson__actions">
	<?php if ( $args['complete'] ) : ?>
		<p class="ta3lim-badge ta3lim-badge--success"><?php esc_html_e( 'Lesson completed', 'ta3lim' ); ?></p>
	<?php elseif ( $args['enrolled'] ) : ?>
		<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
			<?php echo ta3lim_form_fields( 'ta3lim_complete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input type="hidden" name="item_id" value="<?php echo (int) $ta3lim_lesson->ID; ?>">
			<button type="submit" class="ta3lim-button"><?php esc_html_e( 'Mark as complete and continue', 'ta3lim' ); ?></button>
		</form>
	<?php elseif ( ! ta3lim_can_manage_course( $ta3lim_course_id ) ) : ?>
		<a class="ta3lim-button" href="<?php echo esc_url( get_permalink( $ta3lim_course_id ) ); ?>"><?php esc_html_e( 'Enroll to follow your progress', 'ta3lim' ); ?></a>
	<?php endif; ?>
</div>
<?php
echo ta3lim_template( 'discussion', array( 'post_id' => $ta3lim_lesson->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo ta3lim_template( 'learning-end', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
